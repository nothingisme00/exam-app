import { createApp, h } from 'vue'
import { createInertiaApp, router, usePage } from '@inertiajs/vue3'
import { tandaiMemuat } from './memuat.js'
import { ikutiMerek } from './merek.js'

// Huruf disimpan di server sendiri, bukan Google Fonts, supaya ikut masuk
// /build/ yang disimpan service worker dan tetap tampil saat jaringan mati.
// Browser hanya mengunduh potongan latin berkat unicode-range.
import '@fontsource-variable/inter'

// Judul tab tidak diatur lewat Head di halaman manapun. Nama aplikasi dan
// warna sekolah ditulis server di halaman pertama, lalu diikuti di sini
// setiap kali prop merek berganti.
ikutiMerek(() => usePage().props?.merek)

tandaiMemuat(router)

// Tiap halaman jadi potongan sendiri, jadi HP siswa tidak ikut mengunduh
// layar operator dan guru. Potongan yang pernah dibuka disimpan service
// worker, jadi halaman ujian tetap terbuka saat jaringan mati.
//
// Garis memuat bawaan Inertia dimatikan karena tandanya sudah pop up
// Mohon tunggu dari memuat.js.
createInertiaApp({
    progress: false,
    resolve: (nama) => {
        const halaman = import.meta.glob('./Pages/**/*.vue')

        return halaman[`./Pages/${nama}.vue`]()
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el)
    },
})

// Hanya melayani layar ujian siswa supaya halamannya tetap terbuka saat
// jaringan mati. Halaman lain tidak disentuh sama sekali.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/pekerja-ujian.js').catch(() => {
            // Perangkat lama yang menolak service worker tetap bisa ujian,
            // hanya saja memuat ulang halaman saat offline tidak berhasil.
        })
    })
}
