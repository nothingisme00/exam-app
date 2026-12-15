import { createApp, h } from 'vue'
import { createInertiaApp, router, usePage } from '@inertiajs/vue3'
import { siapkanBunyi } from './bunyi.js'
import { tandaiMemuat } from './memuat.js'
import { ikutiMerek } from './merek.js'
import { ikutiTema } from './tema.js'
import { dengarkanKembali } from './ujian/kembali.js'

// Huruf disimpan di server sendiri, bukan Google Fonts, supaya ikut masuk
// /build/ yang disimpan service worker dan tetap tampil saat jaringan mati.
// Browser hanya mengunduh potongan latin berkat unicode-range.
import '@fontsource-variable/inter'

// Judul tab tidak diatur lewat Head di halaman manapun. Nama aplikasi dan
// warna sekolah ditulis server di halaman pertama, lalu diikuti di sini
// setiap kali prop merek berganti.
ikutiMerek(() => usePage().props?.merek)

// Mode gelap hanya untuk staf. Halaman pertama ditulis app.blade.php, sesudah
// itu diikuti di sini supaya keluar akun kembali terang.
ikutiTema(() => usePage().props?.pengguna)

tandaiMemuat(router)

// Alarm papan pantau selalu siap tanpa tombol maupun kotak izin, keputusan
// pemilik produk 18 November 2026. Browser menolak suara sebelum halaman
// diketuk, jadi setiap ketukan di halaman pengawas mana pun menyiapkannya,
// termasuk Masuk sebagai pengawas di link /p/ dan /j/. Konteks suaranya hidup
// terus selama pindah halaman Inertia, jadi alarm sudah siap begitu papan
// pantau terbuka. Halaman siswa tidak ikut, supaya HP siswa tidak membuat
// konteks suara.
//
// Fase tangkap, supaya tetap jalan walau tombolnya menghentikan peristiwa.
// Wajib click, bukan pointerdown, karena Chrome di layar sentuh baru
// menganggap ketukan sebagai izin bunyi saat jari diangkat.
function siapkanAlarm() {
    if (/^\/(p|j|pengawas)(\/|$)/.test(window.location.pathname)) {
        siapkanBunyi()
    }
}

document.addEventListener('click', siapkanAlarm, true)
document.addEventListener('keydown', siapkanAlarm, true)

// Halaman yang dipulihkan tombol kembali dari tembolok browser (bfcache) tidak
// bertanya ke server maupun memasang ulang komponen. Siswa yang layar soalnya
// dikunci dulu bisa kembali ke halaman masuk atau beranda lama lewat jalan
// ini. Dimuat ulang, supaya server dan beranda siswa mengembalikannya ke layar
// terkunci. Laporan pemilik produk 18 November 2026.
window.addEventListener('pageshow', (peristiwa) => {
    if (peristiwa.persisted) {
        window.location.reload()
    }
})

// Wajib sebelum createInertiaApp, lihat ujian/kembali.js.
dengarkanKembali()

// Tiap halaman jadi potongan sendiri, jadi HP siswa tidak ikut mengunduh
// layar operator dan guru. Potongan yang pernah dibuka disimpan service
// worker, jadi halaman ujian tetap terbuka saat jaringan mati.
//
// Garis memuat bawaan Inertia dimatikan karena tandanya sudah pop up
// Mohon tunggu dari memuat.js.
createInertiaApp({
    progress: false,
    // Pindah halaman halus lewat View Transitions sejak 15 Desember 2026,
    // keputusan pemilik produk. Hanya kunjungan GET penuh: simpan formulir,
    // muat ulang sebagian seperti papan pantau, dan layar pengerjaan soal siswa
    // tidak ikut. Beranda dan layar selesai siswa ikut sejak 15 Desember 2026.
    // Chrome tanpa startViewTransition berganti langsung seperti dulu.
    defaults: {
        visitOptions: (alamat, pilihan) => ({
            viewTransition: (pilihan.method ?? 'get') === 'get'
                && ! pilihan.preserveState
                && ! pilihan.only?.length
                && ! new URL(alamat, window.location.href).pathname.startsWith('/siswa/ujian'),
        }),
    },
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
