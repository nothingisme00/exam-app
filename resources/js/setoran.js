// Pengurutan dan penyaringan papan setoran soal. Ditaruh di sini, bukan di
// dalam komponennya, supaya bisa diuji sendiri. Datanya puluhan baris saja,
// jadi semuanya dikerjakan di layar tanpa bertanya lagi ke server.

// Belum setor paling atas, karena itu yang harus ditindaklanjuti.
const URUTAN_STATUS = { belum: 0, sebagian: 1, sudah: 2 }

const ANGKA = ['jumlah_soal', 'minimal', 'kurang', 'tingkat_angka']

export function saring(tagihan, { status = 'semua', jenis = 'semua', jenjang = 'semua', cari = '' } = {}) {
    const kata = cari.trim().toLowerCase()

    return tagihan.filter((satu) => {
        if (status !== 'semua' && satu.status !== status) {
            return false
        }

        if (jenis !== 'semua' && satu.jenis_ujian !== jenis) {
            return false
        }

        if (jenjang !== 'semua' && satu.tingkat_angka !== jenjang) {
            return false
        }

        if (kata === '') {
            return true
        }

        return [satu.guru, satu.mapel, satu.paket, satu.tingkat]
            .some((isi) => String(isi ?? '').toLowerCase().includes(kata))
    })
}

// Perkiraan kertas kalau ujiannya dicetak. Sejak 21 November 2026 lebih akurat
// atas permintaan pemilik produk: lembar soal dari soal yang dikerjakan siswa,
// bukan soal terkumpul, karena soal pengacak hanya ada di aplikasi. Kosong
// berarti semua soal target. Jadi angkanya utuh sejak operator mengisi target.
// Tiap siswa mendapat satu lembar jawaban, ditambah satu lembar tiap 5 esai.
// Esai dibaca dari soal yang sudah ada, jadi bagian itu naik seiring guru
// menyetor. Terhemat dihitung dari siswa yang sudah mengumpulkan.
//
// Dipakai Setoran soal (baris bertarget `minimal`, hanya totalnya) dan beranda
// operator (baris bertarget `target`). Paket tanpa target dilewati.
export const SOAL_PER_LEMBAR = 10
export const ESAI_PER_LEMBAR = 5
export const LEMBAR_PER_RIM = 500

export function hitungKertas(daftar) {
    const hasil = { soal: 0, jawaban: 0, total: 0, terhemat: 0, perJenis: {} }

    for (const satu of daftar) {
        const target = satu.minimal ?? satu.target

        if (! target) {
            continue
        }

        const soal = Math.ceil(Math.min(satu.dikerjakan ?? target, target) / SOAL_PER_LEMBAR)
        const jawaban = 1 + Math.ceil((satu.esai ?? 0) / ESAI_PER_LEMBAR)
        const siswa = satu.siswa ?? 0

        hasil.soal += soal * siswa
        hasil.jawaban += jawaban * siswa
        // Dibatasi siswa sasaran, supaya peserta dari kelas lain yang
        // ditempatkan operator tidak membuat persennya lewat 100.
        hasil.terhemat += (soal + jawaban) * Math.min(satu.selesai ?? 0, siswa)
        hasil.perJenis[satu.jenis_ujian] = (hasil.perJenis[satu.jenis_ujian] ?? 0) + (soal + jawaban) * siswa
    }

    hasil.total = hasil.soal + hasil.jawaban

    return hasil
}

// Angka di atas tabel, dihitung dari baris yang sudah disaring jenis ujiannya.
// Soal yang melebihi target tidak ikut dihitung, sama dengan BerandaOperator,
// supaya satu paket yang kelebihan tidak menutupi paket lain yang masih kosong.
export function ringkas(tagihan) {
    const jumlah = { semua: tagihan.length, belum: 0, sebagian: 0, sudah: 0 }

    for (const satu of tagihan) {
        jumlah[satu.status]++
    }

    return {
        terkumpul: tagihan.reduce((total, satu) => total + Math.min(satu.jumlah_soal, satu.minimal), 0),
        target: tagihan.reduce((total, satu) => total + satu.minimal, 0),
        jumlah,
    }
}

export function urutkan(tagihan, kolom, naik = true) {
    const arah = naik ? 1 : -1

    return [...tagihan].sort((a, b) => banding(a, b, kolom) * arah)
}

function banding(a, b, kolom) {
    if (kolom === 'status') {
        return URUTAN_STATUS[a.status] - URUTAN_STATUS[b.status]
    }

    if (ANGKA.includes(kolom)) {
        return (a[kolom] ?? 0) - (b[kolom] ?? 0)
    }

    return String(a[kolom] ?? '').localeCompare(String(b[kolom] ?? ''), 'id')
}

// Durasi paket satu jenjang menurut ketentuan jenis ujiannya, kembaran
// PeriodeSetoran::durasiUntuk. Jenjang yang tidak tertulis ikut durasi umum.
export function durasiUntuk(ketentuan, tingkat) {
    return ketentuan?.durasi_per_tingkat?.[tingkat] ?? ketentuan?.durasi_menit ?? null
}

const ROMAWI = { 7: 'VII', 8: 'VIII', 9: 'IX', 10: 'X', 11: 'XI', 12: 'XII', 13: 'XIII' }

// Sama dengan PaketUjian::namaTingkat.
export function namaJenjang(tingkat) {
    return 'Kelas ' + (ROMAWI[tingkat] ?? tingkat)
}

// Isi kotak Durasi di baris ketentuan, misalnya "45 menit" atau
// "45 menit · XI 30". Jenjang yang sama dengan durasi umum tidak ditulis.
export function tulisDurasi(ketentuan) {
    const umum = ketentuan?.durasi_menit
    const beda = Object.entries(ketentuan?.durasi_per_tingkat ?? {})
        .filter(([, menit]) => menit !== umum)
        .sort(([a], [b]) => a - b)
        .map(([tingkat, menit]) => `${ROMAWI[tingkat] ?? tingkat} ${menit}`)

    return [umum ? umum + ' menit' : null, ...beda].filter(Boolean)
}
