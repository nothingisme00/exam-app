export const PALING_SEDIKIT = 2

// Lembar baru langsung berisi pilihan A sampai E atas permintaan pemilik
// produk 3 Oktober 2026, sama dengan template Excel. Pilihan yang dibiarkan
// kosong dibuang saat disimpan, jadi soal empat pilihan tetap bisa ditulis.
//
// Gambar pilihan sejak 19 November 2026, dua larik sejajar dengan pilihan:
// berkas baru, dan nama gambar lama yang dipertahankan saat mengubah soal.
export function lembarKosong(jenis = 'pg') {
    return {
        jenis,
        teks: '',
        pilihan: ['', '', '', '', ''],
        kunci: null,
        tetap: [],
        stimulus_id: null,
        gambar: null,
        gambar_pilihan_baru: [null, null, null, null, null],
        gambar_pilihan_lama: [null, null, null, null, null],
    }
}

// Pilihan terisi kalau bertulisan atau bergambar.
export function pilihanTerisi(lembar, nomor) {
    return Boolean((lembar.pilihan[nomor] ?? '').trim() || lembar.gambar_pilihan_baru?.[nomor] || lembar.gambar_pilihan_lama?.[nomor])
}

// Soal tersimpan dikembalikan jadi lembar supaya bisa diubah. Pilihannya
// sudah urut huruf dari server, jadi kunci dan gembok dibaca dari urutannya.
// Esai diberi lima pilihan kosong supaya bisa langsung diganti jadi PG. PG
// kategori juga, karena Benar dan Salah ditulis server sendiri.
export function lembarDariSoal(soal) {
    const nomor = (syarat) => soal.pilihan.flatMap((satu, urut) => (syarat(satu) ? [urut] : []))
    const kunci = nomor((satu) => satu.benar)
    const tanpaPilihan = soal.jenis === 'kategori' || ! soal.pilihan.length

    return {
        ...lembarKosong(soal.jenis),
        teks: soal.teks,
        pilihan: tanpaPilihan ? lembarKosong().pilihan : soal.pilihan.map((satu) => satu.teks),
        gambar_pilihan_baru: tanpaPilihan ? lembarKosong().gambar_pilihan_baru : soal.pilihan.map(() => null),
        gambar_pilihan_lama: tanpaPilihan ? lembarKosong().gambar_pilihan_lama : soal.pilihan.map((satu) => satu.gambar_nama ?? null),
        kunci: soal.jenis === 'pgk' ? kunci : (kunci[0] ?? null),
        tetap: soal.jenis === 'kategori' ? [] : nomor((satu) => satu.tetap),
        stimulus_id: soal.stimulus_id,
    }
}

export function hapusPilihan(lembar, nomor) {
    if (lembar.pilihan.length <= PALING_SEDIKIT) {
        return
    }

    lembar.pilihan.splice(nomor, 1)
    lembar.gambar_pilihan_baru?.splice(nomor, 1)
    lembar.gambar_pilihan_lama?.splice(nomor, 1)

    // Pilihan yang ditahan ikut bergeser seperti kunci, kalau tidak gemboknya
    // diam diam pindah ke pilihan lain. Gambarnya juga, di atas.
    lembar.tetap = geserNomor(lembar.tetap ?? [], nomor)

    if (Array.isArray(lembar.kunci)) {
        lembar.kunci = lembar.kunci
            .filter((satu) => satu !== nomor)
            .map((satu) => (satu > nomor ? satu - 1 : satu))

        return
    }

    if (lembar.kunci === nomor) {
        lembar.kunci = null
    } else if (lembar.kunci > nomor) {
        lembar.kunci -= 1
    }
}

export function gantiJenis(lembar, jenis) {
    lembar.jenis = jenis
    lembar.kunci = jenis === 'pgk' ? [] : null
}

export function tandaiKunci(lembar, nomor) {
    if (! Array.isArray(lembar.kunci)) {
        lembar.kunci = nomor

        return
    }

    lembar.kunci = lembar.kunci.includes(nomor)
        ? lembar.kunci.filter((satu) => satu !== nomor)
        : [...lembar.kunci, nomor].sort((a, b) => a - b)
}

export function kunciTerpilih(lembar, nomor) {
    return Array.isArray(lembar.kunci) ? lembar.kunci.includes(nomor) : lembar.kunci === nomor
}

// Dua pilihan yang isinya sama, permintaan pemilik produk 19 November 2026.
// Dibandingkan tanpa peduli huruf besar dan spasi berlebih, dan pilihan
// kosong dilewati. Kembarannya SoalDalamPaket::pilihanKembar.
export function pilihanKembar(pilihan) {
    const rata = pilihan.map((teks) => teks.trim().replace(/\s+/g, ' ').toLowerCase())

    for (let satu = 0; satu < rata.length; satu++) {
        const dua = rata.indexOf(rata[satu], satu + 1)

        if (rata[satu] && dua !== -1) {
            return [satu, dua]
        }
    }

    return null
}

// Hal pertama yang masih kurang, ditampilkan di tombol simpan supaya guru
// tahu apa yang harus diisi tanpa menunggu ditolak server. Aturannya sama
// dengan SoalDalamPaket::periksa, yang tetap jadi penjaga terakhir.
export function yangKurang(lembar) {
    if (! lembar.teks.trim()) {
        return 'Tulis soalnya'
    }

    // Esai cukup pertanyaannya. Skornya diberi guru sesudah ujian.
    if (lembar.jenis === 'esai') {
        return null
    }

    // Pilihannya selalu Benar dan Salah, jadi cukup kuncinya. 0 Benar, 1 Salah.
    if (lembar.jenis === 'kategori') {
        return lembar.kunci === 0 || lembar.kunci === 1 ? null : 'Pilih Benar atau Salah'
    }

    if (lembar.pilihan.filter((teks, nomor) => pilihanTerisi(lembar, nomor)).length < PALING_SEDIKIT) {
        return 'Isi minimal dua pilihan'
    }

    const kembar = pilihanKembar(lembar.pilihan)

    if (kembar) {
        return 'Pilihan ' + 'ABCDE'[kembar[0]] + ' dan ' + 'ABCDE'[kembar[1]] + ' sama'
    }

    const kunci = Array.isArray(lembar.kunci) ? lembar.kunci : (lembar.kunci === null ? [] : [lembar.kunci])

    if (kunci.length === 0) {
        return 'Pilih jawaban benar'
    }

    if (kunci.some((nomor) => ! pilihanTerisi(lembar, nomor))) {
        return 'Jawaban benar masih kosong'
    }

    return null
}

// Menahan satu pilihan di posisinya, misalnya "Semua jawaban benar" di E.
// Pilihan lain tetap diacak di layar siswa.
export function tahanPosisi(lembar, nomor) {
    const sudah = lembar.tetap ?? []

    lembar.tetap = sudah.includes(nomor)
        ? sudah.filter((satu) => satu !== nomor)
        : [...sudah, nomor].sort((a, b) => a - b)
}

function geserNomor(daftar, dihapus) {
    return daftar
        .filter((satu) => satu !== dihapus)
        .map((satu) => (satu > dihapus ? satu - 1 : satu))
}
