import { watch } from 'vue'

// Warna, judul tab, dan ikon tab milik sekolah yang sedang dibuka.
//
// Server menulis warna, judul, dan logo di halaman pertama lewat
// app.blade.php. Sesudah itu masuk, keluar, dan menyimpan tampilan baru tidak
// memuat ulang halaman, jadi prop merek diawasi dan dipasang lagi setiap kali
// berganti. Langsung dipasang sekali juga, karena bulatan huruf untuk sekolah
// tanpa logo hanya bisa digambar di sini.
//
// Sengaja bukan peristiwa navigate milik Inertia. Peristiwa itu tidak
// terpicu saat formulir kembali ke alamat yang sama, misalnya sesudah
// operator menyimpan halaman Tampilan sekolah.
export function ikutiMerek(bacaMerek, dokumen = document) {
    watch(bacaMerek, (merek) => merek && pasangMerek(merek, dokumen), { immediate: true })
}

export function pasangMerek(merek, dokumen = document) {
    dokumen.documentElement.dataset.warna = merek.warna

    dokumen.title = merek.aplikasi

    const ikon = dokumen.querySelector('link[rel="icon"]')

    if (ikon) {
        // Hex palet hanya ada di app.css, jadi dibaca dari sana sesudah
        // data-warna terpasang, bukan disalin ke sini.
        const warna = dokumen.defaultView.getComputedStyle(dokumen.documentElement)
            .getPropertyValue('--color-merek-700').trim()

        ikon.href = ikonTab(merek, warna)
    }
}

// Kata jenjang di depan nama dilewati beserta Negeri atau Swasta, kalau
// tidak semua SMK berhuruf S. SMKS ikut, sejak 4 Desember 2026.
const JENJANG = /^(smk|sma|smp|sd|ma|mts|mi)[ns]?\s+((negeri|swasta)\s+)?/i

// Ubin di kepala bilah samping staf untuk sekolah tanpa logo, mengikuti
// rancangan Opsi A 14 Desember 2026. Huruf pertama sampai tiga kata sesudah
// kata jenjang, jadi SMKS Galang Insan Mandiri jadi GIM.
export function singkatan(nama) {
    return (nama ?? '').trim().replace(JENJANG, '').split(/\s+/)
        .map((kata) => kata.match(/[\p{L}\p{N}]/u)?.[0] ?? '')
        .join('')
        .slice(0, 3)
        .toUpperCase()
}

export function ikonTab(merek, warna) {
    if (merek.logo) {
        return merek.logo
    }

    const huruf = ((merek.nama ?? '').trim().replace(JENJANG, '').match(/[\p{L}\p{N}]/u)?.[0] ?? '').toUpperCase()

    const svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
        + `<circle cx="32" cy="32" r="32" fill="${warna || '#2a62b8'}"/>`
        + '<text x="32" y="44" text-anchor="middle" font-family="Arial,sans-serif" font-size="36" font-weight="700" fill="#fff">'
        + huruf + '</text></svg>'

    return 'data:image/svg+xml,' + encodeURIComponent(svg)
}
