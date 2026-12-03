// Ingatan buka tutup bilah samping, disimpan per perangkat. Sejak 1 Oktober
// 2026 perilakunya sama di semua ukuran layar: tampil penuh atau tersembunyi
// seluruhnya, dan keadaan itu yang diingat.
//
// Tanpa ini bilahnya terbuka lagi setiap kali orang berpindah halaman, karena
// tiap halaman Inertia memasang ulang tata letaknya.
//
// Seluruh akses dibungkus try karena penyimpanan browser bisa ditolak, misalnya
// di jendela penyamaran atau kalau penyimpanan situs dimatikan. Gagal mengingat
// bukan alasan untuk membuat halaman berhenti.

const KUNCI = 'bilah-tertutup'

// Kalau belum pernah disimpan, bilahnya tertutup di layar sempit. Di sana
// bilah yang terbuka menutupi seluruh halaman, dan orang yang baru pertama
// masuk dari HP akan mengira halamannya hanya berisi menu.
export function bacaBilahTertutup(layarLebar = true) {
    try {
        const tersimpan = localStorage.getItem(KUNCI)

        return tersimpan === null ? ! layarLebar : tersimpan === '1'
    } catch {
        return ! layarLebar
    }
}

export function simpanBilahTertutup(tertutup) {
    try {
        localStorage.setItem(KUNCI, tertutup ? '1' : '0')
    } catch {
        // Diabaikan dengan sengaja. Bilahnya tetap bisa dibuka tutup, hanya
        // tidak diingat sampai halaman berikutnya.
    }
}

// Letak atas pil butir aktif dalam piksel, supaya pil di halaman baru bisa
// meluncur dari menu lama. Cukup selama tab terbuka, jadi sessionStorage.
const KUNCI_PIL = 'bilah-pil'

export function bacaPil() {
    try {
        const tersimpan = sessionStorage.getItem(KUNCI_PIL)

        return tersimpan === null ? null : Number(tersimpan)
    } catch {
        return null
    }
}

export function simpanPil(atas) {
    try {
        sessionStorage.setItem(KUNCI_PIL, String(atas))
    } catch {
        // Diabaikan. Pilnya hanya tidak meluncur di halaman berikutnya.
    }
}

// Kelompok menu yang dibuka atau dilipat, berkunci judulnya, 3 Desember 2026.
// Kelompok yang belum pernah dipilih mengikuti halaman yang sedang dibuka.
const KUNCI_KELOMPOK = 'bilah-kelompok'

export function bacaKelompokBuka() {
    try {
        const isi = JSON.parse(localStorage.getItem(KUNCI_KELOMPOK) ?? '{}')

        return isi && typeof isi === 'object' && ! Array.isArray(isi) ? isi : {}
    } catch {
        return {}
    }
}

export function simpanKelompokBuka(peta) {
    try {
        localStorage.setItem(KUNCI_KELOMPOK, JSON.stringify(peta))
    } catch {
        // Diabaikan. Lipatannya hanya tidak diingat di halaman berikutnya.
    }
}
