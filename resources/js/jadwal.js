// Siswa satu paket dibagi ke beberapa sesi di ruang yang sama, keputusan
// pemilik produk 16 November 2026. Logikanya di sini supaya bisa diuji.

const JEDA_MENIT = 30

const dua = (angka) => String(angka).padStart(2, '0')

// Isian datetime-local berbentuk 2026-12-01T07:30 dan dibaca sebagai jam
// perangkat. Disusun ulang dari angka, bukan toISOString, karena UTC
// menggeser jamnya tujuh jam di WIB.
export function jamBerikutnya(mulai, durasiMenit) {
    const waktu = new Date(mulai)

    if (! mulai || Number.isNaN(waktu.getTime())) {
        return ''
    }

    waktu.setMinutes(waktu.getMinutes() + durasiMenit + JEDA_MENIT)

    return `${waktu.getFullYear()}-${dua(waktu.getMonth() + 1)}-${dua(waktu.getDate())}T${dua(waktu.getHours())}:${dua(waktu.getMinutes())}`
}

// Kelas utuh tidak pernah dipotong. Kelas terbesar lebih dulu masuk sesi yang
// paling sepi, dan kalau sama sepinya sesi yang lebih awal. Hasilnya nomor
// sesi (mulai 0) untuk tiap kelas.
export function bagiKelas(kelas, jumlahSesi) {
    const isi = Array(jumlahSesi).fill(0)
    const hasil = {}

    for (const satu of [...kelas].sort((a, b) => b.jumlah - a.jumlah)) {
        const tujuan = isi.indexOf(Math.min(...isi))

        hasil[satu.id] = tujuan
        isi[tujuan] += satu.jumlah
    }

    return hasil
}
