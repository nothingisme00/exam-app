// Kotak Urutkan untuk daftar ruang di tab Gladi dan Laporan simulasi serta
// beranda Pengawasan, keputusan pemilik produk 30 November 2026. Bawaannya
// kelas terkecil, yaitu urutan yang sudah dikirim server lewat UrutKelas.
export const URUTAN = [
    { nilai: 'kelas', kata: 'Kelas terkecil' },
    { nilai: 'kelas-besar', kata: 'Kelas terbesar' },
    { nilai: 'keadaan', kata: 'Keadaan ruang' },
    { nilai: 'perhatian', kata: 'Perlu perhatian' },
]

const PERINGKAT_KEADAAN = { berjalan: 0, waktu_habis: 1, terjadwal: 2, ditutup: 3 }

// Tiap larik perhatian dibandingkan berurutan, angka terbesar dulu.
function lebihPerlu(a, b) {
    for (let i = 0; i < a.length; i++) {
        if (a[i] !== b[i]) {
            return b[i] - a[i]
        }
    }

    return 0
}

const BANDING = {
    // Ruang tanpa jenjang, misalnya Lab 1, tetap paling akhir.
    'kelas-besar': (a, b) => (b.tingkat ?? -1) - (a.tingkat ?? -1),
    keadaan: (a, b) => PERINGKAT_KEADAAN[a.keadaan] - PERINGKAT_KEADAAN[b.keadaan],
    perhatian: (a, b) => lebihPerlu(a.perhatian, b.perhatian),
}

// kunci(ruang) mengembalikan { tingkat, keadaan, perhatian }. keadaan salah
// satu berjalan, waktu_habis, terjadwal, ditutup. Pengurutannya stabil, jadi
// ruang yang setara tetap urut kelas terkecil.
export function urutkanRuang(ruang, cara, kunci) {
    const banding = BANDING[cara]

    if (! banding) {
        return ruang
    }

    return ruang
        .map((isi) => ({ isi, kunci: kunci(isi) }))
        .sort((a, b) => banding(a.kunci, b.kunci))
        .map((satu) => satu.isi)
}
