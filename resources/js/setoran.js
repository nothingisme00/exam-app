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
