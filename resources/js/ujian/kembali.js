// Tombol kembali di layar ujian hanya ditangani layar ujian, Inertia tidak ikut
// membacanya, 8 Desember 2026. Inertia menganggap riwayat milik layar ujian
// hilang dan meminta halamannya lagi ke server tiap kali tombol kembali
// ditekan. Kalau balasannya berbeda dari halaman yang terbuka, riwayatnya
// ditimpa, dan kembali ke riwayat itu membuat Inertia memasang ulang layar
// ujian dari kartu Mulai mengerjakan dan soal 1.
//
// Wajib dipasang app.js sebelum createInertiaApp, supaya pendengar ini
// terdaftar lebih dulu dari milik Inertia dan stopImmediatePropagation
// menahannya di semua versi Chrome.
let penangan = null

export function pasangPenanganKembali(fungsi) {
    penangan = fungsi
}

export function dengarkanKembali(win = window) {
    win.addEventListener('popstate', (peristiwa) => {
        if (! penangan) {
            return
        }

        peristiwa.stopImmediatePropagation()
        penangan(peristiwa)
    })
}
