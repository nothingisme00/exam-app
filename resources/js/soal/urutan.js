// Urutan soal di daftar soal guru. Server selalu mengirim soal satu cerita
// bersebelahan, jadi tiap cerita dibaca sebagai satu blok. Soal lepas jadi
// blok sendiri. Aturannya sama dengan App\Support\UrutanSoal, supaya nomor
// di layar guru sama dengan nomor yang dilihat siswa.
export function susunBlok(soal) {
    const blok = []

    soal.forEach((satu, urut) => {
        const akhir = blok.at(-1)

        if (satu.stimulus_id && akhir?.cerita === satu.stimulus_id) {
            akhir.soal.push(satu)

            return
        }

        blok.push({ cerita: satu.stimulus_id || null, mulai: urut, soal: [satu] })
    })

    return blok
}

// Soal lepas yang digeser melompati satu cerita utuh, bukan masuk ke
// tengahnya.
export function geserBlok(soal, nomor, arah) {
    const blok = susunBlok(soal)
    const tujuan = nomor + arah

    if (tujuan < 0 || tujuan >= blok.length) {
        return soal
    }

    ;[blok[nomor], blok[tujuan]] = [blok[tujuan], blok[nomor]]

    return blok.flatMap((satu) => satu.soal)
}

export function geserDalamBlok(soal, urut, arah) {
    const tujuan = urut + arah
    const cerita = soal[urut].stimulus_id

    if (! cerita || soal[tujuan]?.stimulus_id !== cerita) {
        return soal
    }

    const salinan = [...soal]
    ;[salinan[urut], salinan[tujuan]] = [salinan[tujuan], salinan[urut]]

    return salinan
}

// Soal yang tidak diacak dipilih guru lewat kartu AturTidakDiacak, lengkap
// dengan nomor tampilnya. Server menahan soal itu di nomornya lewat
// UrutanSoal::acak, jadi nomor di daftar guru sama dengan nomor yang dilihat
// siswa. Keputusan pemilik produk 3 Oktober 2026.
//
// Blok cerita ditahan kalau salah satu soalnya ditahan, sama dengan server.
// Soal yang baru ditulis ke cerita yang ditahan jadi ikut tertahan.
export const ditahan = (blok) => blok.soal.some((satu) => satu.tetap)

// Menyusun ulang seluruh paket dari kartu Soal yang tidak diacak. `nomor`
// berisi nomor tujuan tiap soal atau cerita yang dicentang, dengan id soal
// pertamanya sebagai kunci. Disusun sekaligus, bukan dipindah satu per satu,
// karena memindah satu soal menggeser nomor soal yang sudah dipindah lebih
// dulu.
//
// Soal yang tidak dicentang mengisi nomor yang kosong menurut urutan
// sekarang. Kalau soal berikutnya tidak muat sebelum nomor tujuan, misalnya
// cerita tiga soal di depan nomor 2, soal yang muat didahulukan. Urutannya
// boleh berubah karena soal itu memang diacak untuk siswa. Kalau tetap tidak
// bisa, soal yang dicentang ditaruh di nomor pertama sesudahnya, dan kartu
// menampilkan nomor jadinya sebelum disimpan.
export function susunTetap(soal, nomor) {
    const kunci = (blok) => blok.soal[0].id
    const dicentang = (blok) => kunci(blok) in nomor

    const blok = susunBlok(soal)
    const tetap = blok.filter(dicentang).sort((a, b) => nomor[kunci(a)] - nomor[kunci(b)])
    const bebas = blok.filter((satu) => ! dicentang(satu))
    const hasil = []
    let terisi = 0

    while (tetap.length || bebas.length) {
        const tujuan = tetap.length ? nomor[kunci(tetap[0])] : Infinity
        let ambil

        if (tetap.length && (terisi >= tujuan - 1 || ! bebas.length)) {
            ambil = tetap.shift()
        } else {
            const muat = bebas.findIndex((satu) => terisi + satu.soal.length <= tujuan - 1)
            ambil = bebas.splice(muat === -1 ? 0 : muat, 1)[0]
        }

        hasil.push(ambil)
        terisi += ambil.soal.length
    }

    return hasil.flatMap((satu) => satu.soal.map((butir) => ({ ...butir, tetap: dicentang(satu) })))
}
