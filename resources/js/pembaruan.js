// Kartu Ada yang baru untuk guru dan operator, keputusan pemilik produk 19
// November 2026. Isinya dari config/pembaruan.php di server.
//
// Ditutup sekali di perangkat ini, lalu tidak muncul lagi sampai ada
// pembaruan baru. Penyimpanan dibungkus try seperti bilah.js, karena bisa
// ditolak di jendela penyamaran, dan gagal mengingat tidak boleh membuat
// halaman berhenti. Akibatnya paling jauh kartunya muncul lagi.
const KUNCI = 'pembaruan-ditutup'

// Lima menit. Pembaruan jarang dan tidak mendesak, dan layar yang terbuka di
// pagi ujian tidak boleh ikut membebani server.
export const JEDA_PERIKSA_DETIK = 300

export function bacaDitutup() {
    try {
        return localStorage.getItem(KUNCI)
    } catch {
        return null
    }
}

export function tandaiDitutup(id) {
    try {
        localStorage.setItem(KUNCI, id)
    } catch {
        // Lihat catatan di atas.
    }
}

export function perluTampil(pembaruan) {
    return Boolean(pembaruan?.id) && pembaruan.id !== bacaDitutup()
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
