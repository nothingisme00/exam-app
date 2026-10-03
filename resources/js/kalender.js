// Satu bulan kalender untuk kolom kanan beranda staf, dipotong per minggu
// mulai hari Senin. Kotak sebelum tanggal 1 dan sesudah akhir bulan berisi
// null. Bulan dihitung dari nol seperti Date, jadi Oktober adalah 9.
//
// Tanggal dirangkai dari angka, bukan toISOString, karena toISOString
// memakai UTC dan di WIB tanggal 1 bisa terbaca tanggal 30 bulan lalu.
export function tulisTanggal(tahun, bulan, hari) {
    return tahun + '-' + String(bulan + 1).padStart(2, '0') + '-' + String(hari).padStart(2, '0')
}

export function susunBulan(tahun, bulan) {
    const jumlahHari = new Date(tahun, bulan + 1, 0).getDate()
    // getDay memberi Minggu = 0, jadi digeser supaya Senin = 0.
    const kosongDepan = (new Date(tahun, bulan, 1).getDay() + 6) % 7

    const kotak = [
        ...Array(kosongDepan).fill(null),
        ...Array.from({ length: jumlahHari }, (_, i) => ({ tanggal: tulisTanggal(tahun, bulan, i + 1), hari: i + 1 })),
    ]

    while (kotak.length % 7 !== 0) {
        kotak.push(null)
    }

    return Array.from({ length: kotak.length / 7 }, (_, i) => kotak.slice(i * 7, i * 7 + 7))
}
