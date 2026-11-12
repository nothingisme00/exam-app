// Buku nilai guru, PRD bagian 7.11.
//
// Rumusnya kembar dengan App\Support\NilaiRapor, dipakai supaya nilai akhir
// langsung berubah saat guru mengetik. Contoh tesnya sama di
// tests/js/nilai.test.js dan tests/Unit/NilaiRaporTest.php. Kalau satu
// diubah, ubah yang lain. Yang masuk rapor tetap hitungan server saat Kirim.

// Kolom yang kosong dihitung nol, keputusan pemilik produk.
export function harian(nilai, jumlahKolom) {
    return jumlahKolom === 0 ? null : nilai.reduce((jumlah, satu) => jumlah + satu, 0) / jumlahKolom
}

// Rata rata berbobot dari bagian yang terisi. Rapor tengah semester hanya
// memakai harian dan UTS.
export function akhir(bobot, bagian, jenis) {
    const pakai = jenis === 'tengah' ? { ...bobot, uas: 0 } : bobot
    let jumlah = 0
    let pembagi = 0

    for (const kunci of ['harian', 'uts', 'uas']) {
        if (bagian[kunci] === null || pakai[kunci] === 0) continue

        jumlah += pakai[kunci] * bagian[kunci]
        pembagi += pakai[kunci]
    }

    return pembagi === 0 ? null : Math.round(jumlah / pembagi)
}

export function kalimat(aturan, nilai, ganti) {
    if (ganti) return ganti
    if (nilai === null) return null
    if (nilai >= aturan.batas_atas) return aturan.kalimat_atas
    if (nilai >= aturan.batas_bawah) return aturan.kalimat_tengah

    return aturan.kalimat_bawah
}

// Nilai tiap kolom harian satu siswa. Kolom ulangan harian memakai angka
// pengganti guru, kalau kosong angka dari ulangannya. Larik kosong dari PHP
// tiba sebagai [], jadi keduanya dibaca lewat Object.entries.
export function nilaiHarian(baris) {
    const ulangan = Object.entries(baris.ulangan ?? {})
        .filter(([, satu]) => satu.aplikasi !== null)
        .map(([kolom, satu]) => [kolom, satu.aplikasi])

    return { ...Object.fromEntries(ulangan), ...Object.fromEntries(Object.entries(baris.harian)) }
}

export function hitung(aturan, baris, jumlahKolom, jenis) {
    const nilai = akhir(aturan.bobot, {
        harian: harian(Object.values(nilaiHarian(baris)), jumlahKolom),
        uts: baris.uts.ganti ?? baris.uts.aplikasi,
        uas: baris.uas.ganti ?? baris.uas.aplikasi,
    }, jenis)

    return { nilai, deskripsi: kalimat(aturan, nilai, baris.deskripsi) }
}

// Yang diketik guru. Selain angka dibuang, dan lebih dari 100 jadi 100,
// supaya salah ketik 855 tidak ditolak server tanpa guru sadar.
export function saringAngka(teks) {
    const angka = String(teks).replace(/\D/g, '').slice(0, 3)

    return angka === '' ? '' : String(Math.min(Number(angka), 100))
}

// Kosong berarti isian itu dihapus.
export function keNilai(teks) {
    return teks === '' ? null : Number(teks)
}

// Perubahan yang belum terkirim. Siswa dan kolom yang sama cukup dikirim
// sekali dengan angka terakhirnya.
export function tambahAntrean(antrean, perubahan) {
    return [
        ...antrean.filter((satu) => satu.siswa_id !== perubahan.siswa_id || satu.kolom !== perubahan.kolom),
        perubahan,
    ]
}

// Sesudah terkirim, yang dibuang hanya perubahan yang angkanya masih sama
// dengan yang dikirim. Angka yang diketik ulang selagi kiriman di jalan tetap
// menunggu giliran berikutnya.
export function buangTerkirim(antrean, terkirim) {
    return antrean.filter((satu) => ! terkirim.some(
        (kirim) => kirim.siswa_id === satu.siswa_id && kirim.kolom === satu.kolom && kirim.nilai === satu.nilai,
    ))
}

// Antrean disimpan di perangkat supaya angka yang diketik saat jaringan mati
// tidak hilang kalau halamannya tertutup. Awalannya draf- supaya ikut dibuang
// buangSemuaDraf saat Keluar. Dibungkus try seperti soal/draf.js.
const AWALAN = 'draf-nilai-'

export function bacaAntrean(bukuId) {
    try {
        return JSON.parse(localStorage.getItem(AWALAN + bukuId)) ?? []
    } catch {
        return []
    }
}

export function simpanAntrean(bukuId, antrean) {
    try {
        antrean.length
            ? localStorage.setItem(AWALAN + bukuId, JSON.stringify(antrean))
            : localStorage.removeItem(AWALAN + bukuId)
    } catch {
        // Diabaikan. Angkanya hanya tidak kembali kalau halamannya tertutup.
    }
}
