// Kartu Ada yang baru untuk guru dan operator, keputusan pemilik produk 19
// November 2026. Server mengirim versi (sidik hasil bangun) dan catatan dari
// config/pembaruan.php.
//
// Kartu muncul tiap versi baru, walaupun belum ada catatan baru, karena
// pemilik produk memilih otomatis. Dulu kartu hanya muncul kalau catatannya
// baru, dan perubahan tanpa catatan tidak pernah dikabarkan. Catatan yang
// sudah pernah dibaca di perangkat ini tidak diulang, diganti kalimat umum.
//
// Penyimpanan dibungkus try seperti bilah.js, karena bisa ditolak di jendela
// penyamaran, dan gagal mengingat tidak boleh membuat halaman berhenti.
// Akibatnya paling jauh kartunya muncul lagi.
const KUNCI = 'pembaruan-ditutup'

export const KALIMAT_UMUM = 'Ada perbaikan kecil supaya aplikasi lebih lancar dan rapi.'

export const HALAMAN_UMUM = { ikon: 'lonceng', judul: 'Aplikasi sudah diperbarui', isi: [KALIMAT_UMUM] }

// Satu menit, pilihan pemilik produk 19 November 2026 supaya kartunya cepat
// muncul. Ringan, karena servernya hanya membaca config tanpa query.
export const JEDA_PERIKSA_DETIK = 60

// Isi lama berupa teks tanggal catatan, sebelum versi dibaca dari hasil bangun.
export function bacaDitutup() {
    try {
        const isi = localStorage.getItem(KUNCI)

        if (! isi) {
            return { versi: null, catatan: null }
        }

        if (! isi.startsWith('{')) {
            return { versi: null, catatan: isi }
        }

        const data = JSON.parse(isi)

        return { versi: data.versi ?? null, catatan: data.catatan ?? null }
    } catch {
        return { versi: null, catatan: null }
    }
}

export function tandaiDitutup(pembaruan) {
    try {
        localStorage.setItem(KUNCI, JSON.stringify({
            versi: pembaruan.versi,
            catatan: pembaruan.catatan?.id ?? bacaDitutup().catatan,
        }))
    } catch {
        // Lihat catatan di atas.
    }
}

export function perluTampil(pembaruan) {
    return Boolean(pembaruan?.versi) && pembaruan.versi !== bacaDitutup().versi
}

// Halaman catatan kalau belum pernah dibaca di perangkat ini, selain itu satu
// halaman kalimat umum. Keduanya membawa versi dan tanggal supaya baris
// "Versi 1.3 · 20 November 2026" selalu ada. Kalimat umum memakai versi
// catatan terbaru dan tanggal hasil bangun yang baru terpasang.
export function isiKartu(pembaruan) {
    const catatan = pembaruan.catatan

    if (catatan?.halaman?.length && catatan.id !== bacaDitutup().catatan) {
        return { versi: catatan.versi || null, tanggal: catatan.tanggal, halaman: catatan.halaman }
    }

    return {
        versi: catatan?.versi || null,
        tanggal: pembaruan.dipasang ?? catatan?.tanggal ?? null,
        halaman: [HALAMAN_UMUM],
    }
}

// Lewat fetch biasa, bukan router.reload. Kunjungan Inertia sesudah versi
// baru terpasang memuat ulang halaman sendiri, padahal guru bisa sedang
// mengetik. Gagal dibaca berarti tidak ada kabar baru.
export async function periksaPembaruan() {
    const jawaban = await fetch('/pembaruan', {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    })

    return jawaban.ok ? (await jawaban.json()).pembaruan ?? null : null
}
