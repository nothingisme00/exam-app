// Contoh penilaian PG kompleks untuk guru yang sedang menulis soal. Rumusnya
// kembar dengan PenilaiOtomatis::skorProporsional di server, yaitu benar
// dipilih dibagi (jumlah kunci + salah dipilih): kalau satu diubah, ubah yang
// lain. Yang menilai tetap server.
function pecahan(benar, kunci, salah) {
    const atas = benar
    const bawah = kunci + salah

    if (atas === 0) {
        return '0'
    }
    if (atas === bawah) {
        return 'penuh'
    }

    const fpb = (a, b) => (b ? fpb(b, a % b) : a)
    const bagi = fpb(atas, bawah)

    return atas / bagi + '/' + bawah / bagi
}

// Paling banyak empat contoh dari kunci soal itu sendiri, hanya yang masuk
// akal untuk jumlah kunci dan pilihannya.
export function contohPgk(kunci, pilihan) {
    const salah = pilihan.filter((huruf) => ! kunci.includes(huruf))
    const k = kunci.length
    const baris = [{ pilih: kunci.join(', '), dapat: pecahan(k, k, 0) }]

    if (k > 1) {
        baris.push({ pilih: kunci[0], dapat: pecahan(1, k, 0) })
    }
    if (salah.length) {
        baris.push({ pilih: [...kunci, salah[0]].join(', '), dapat: pecahan(k, k, 1) })
    }
    if (salah.length > 1) {
        baris.push({ pilih: 'Semua pilihan', dapat: pecahan(k, k, salah.length) })
    }

    return baris
}
