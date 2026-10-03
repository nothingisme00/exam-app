import { watch } from 'vue'

// Warna dan judul tab milik sekolah yang sedang dibuka.
//
// Server menulis keduanya di halaman pertama lewat app.blade.php. Sesudah itu
// masuk, keluar, dan menyimpan warna baru tidak memuat ulang halaman, jadi
// prop merek diawasi dan dipasang lagi setiap kali berganti.
//
// Sengaja bukan peristiwa navigate milik Inertia. Peristiwa itu tidak
// terpicu saat formulir kembali ke alamat yang sama, misalnya sesudah
// operator menyimpan halaman Tampilan sekolah.
export function ikutiMerek(bacaMerek, dokumen = document) {
    watch(bacaMerek, (merek) => merek && pasangMerek(merek, dokumen))
}

export function pasangMerek(merek, dokumen = document) {
    dokumen.documentElement.dataset.warna = merek.warna
    dokumen.title = merek.aplikasi
}
