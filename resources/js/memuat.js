// Pop up Mohon tunggu di app.blade.php, ditampilkan lewat data-memuat di
// <html>. Baru muncul sesudah JEDA_MS supaya layar tidak berkedip di
// jaringan cepat.
//
// Hanya kunjungan yang showProgress-nya menyala. Muat ulang latar seperti
// penyegaran papan pantau tiap 30 detik berjalan async dengan showProgress
// mati, dan pop up di sana membuat layar pengawas berkedip terus.
//
// Kabar selesai dicocokkan dengan kunjungan yang memulainya. Klik menu kedua
// membatalkan kunjungan pertama, dan kabar selesai milik yang pertama baru
// datang sesudah yang kedua dimulai.
export const JEDA_MS = 400

export function tandaiMemuat(router, akar = document.documentElement) {
    let berjalan = null
    let jeda = null

    router.on('start', (kejadian) => {
        if (! kejadian.detail.visit.showProgress) {
            return
        }

        berjalan = kejadian.detail.visit
        clearTimeout(jeda)
        jeda = setTimeout(() => {
            akar.dataset.memuat = ''
        }, JEDA_MS)
    })

    router.on('finish', (kejadian) => {
        if (kejadian.detail.visit !== berjalan) {
            return
        }

        berjalan = null
        clearTimeout(jeda)
        delete akar.dataset.memuat
    })
}
