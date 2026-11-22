// Pop up paket dikembalikan operator, keputusan pemilik produk 22 November
// 2026: muncul sekali di halaman mana saja. Kuncinya nomor paket dan jam
// pengembaliannya, jadi pengembalian kedua untuk paket yang sama muncul lagi.
// Diingat per perangkat. Penyimpanan dibungkus try seperti bilah.js, dan gagal
// mengingat paling jauh membuat pop up-nya muncul lagi.
const KUNCI = 'paket-dikembalikan-dilihat'

function bacaDilihat() {
    try {
        const isi = JSON.parse(localStorage.getItem(KUNCI) ?? '[]')

        return Array.isArray(isi) ? isi : []
    } catch {
        return []
    }
}

// Paket pertama yang belum dilihat, atau null.
export function belumDilihat(daftar) {
    const dilihat = bacaDilihat()

    return (daftar ?? []).find((satu) => ! dilihat.includes(satu.kunci)) ?? null
}

// Kunci paket yang sudah tidak dikembalikan ikut dibuang, supaya daftarnya
// tidak tumbuh selamanya.
export function tandaiDilihat(paket, daftar) {
    const masih = (daftar ?? []).map((satu) => satu.kunci)

    try {
        localStorage.setItem(KUNCI, JSON.stringify([...new Set([...bacaDilihat().filter((satu) => masih.includes(satu)), paket.kunci])]))
    } catch {
        // Lihat catatan di atas.
    }
}
