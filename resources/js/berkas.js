// Pilihan berkas Excel di tiga layar impor: soal guru, siswa, dan akun guru.
// Semua berkas dikirim dalam satu kiriman, jadi batasnya dihitung bersama.
export const BATAS_BERKAS = 3

// post_max_size dan client_max_body_size di server 20 MB. Dua MB disisakan
// untuk gambar yang ikut dikirim di impor soal dan pembungkus kiriman. Kiriman
// yang lewat batas server ditolak sebelum sampai ke aplikasi, tanpa pesan yang
// bisa dibaca orang.
export const BATAS_KIRIMAN = 18 * 1024 * 1024

// Berkas yang diseret ke halaman tidak disaring atribut accept.
export function tambahBerkas(lama, baru) {
    const excel = baru.filter((satu) => /\.xlsx?$/i.test(satu.name))
    const hasil = [...lama]

    for (const satu of excel) {
        if (! hasil.some((ada) => ada.name === satu.name && ada.size === satu.size)) {
            hasil.push(satu)
        }
    }

    let pesan = excel.length < baru.length ? 'Hanya berkas Excel berakhiran xlsx yang bisa dibaca.' : ''

    if (hasil.length > BATAS_BERKAS) {
        pesan = 'Paling banyak ' + BATAS_BERKAS + ' berkas sekali unggah.'
    }

    return { berkas: hasil.slice(0, BATAS_BERKAS), pesan }
}

export const melebihiKiriman = (berkas) => berkas.reduce((jumlah, satu) => jumlah + satu.size, 0) > BATAS_KIRIMAN

export function ukuran(byte) {
    return byte < 1024 * 1024
        ? Math.ceil(byte / 1024) + ' KB'
        : (byte / 1024 / 1024).toFixed(1).replace('.', ',') + ' MB'
}

// Kesalahan berkas datang per berkas, misalnya berkas.2.
export function pesanSalah(errors, nama) {
    return Object.entries(errors).find(([kunci]) => kunci === nama || kunci.startsWith(nama + '.'))?.[1] ?? ''
}
