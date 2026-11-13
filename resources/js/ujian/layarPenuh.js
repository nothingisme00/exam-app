// Layar penuh di layar soal siswa. Hanya tirai, bukan kunci, karena siswa
// tetap bisa keluar lewat tombol kembali. Chrome lama di HP siswa memakai
// awalan webkit, dan iPhone tidak mendukungnya sama sekali.

export function didukung(dok = document) {
    const akar = dok.documentElement

    return Boolean(akar.requestFullscreen || akar.webkitRequestFullscreen)
}

export function sedangPenuh(dok = document) {
    return Boolean(dok.fullscreenElement || dok.webkitFullscreenElement)
}

// Wajib dipanggil dari ketukan siswa. Bentuk webkit tidak mengembalikan
// promise, jadi hasilnya dibaca dari peristiwa berikutnya.
export function minta(dok = document) {
    const akar = dok.documentElement

    if (akar.requestFullscreen) {
        return akar.requestFullscreen().then(() => true, () => false)
    }

    if (! akar.webkitRequestFullscreen) {
        return Promise.resolve(false)
    }

    return new Promise((selesai) => {
        const tunggu = setTimeout(() => akhiri(sedangPenuh(dok)), 1000)

        function akhiri(hasil) {
            clearTimeout(tunggu)
            dok.removeEventListener('webkitfullscreenchange', berubah)
            dok.removeEventListener('webkitfullscreenerror', ditolak)
            selesai(hasil)
        }

        const berubah = () => akhiri(sedangPenuh(dok))
        const ditolak = () => akhiri(false)

        dok.addEventListener('webkitfullscreenchange', berubah)
        dok.addEventListener('webkitfullscreenerror', ditolak)
        akar.webkitRequestFullscreen()
    })
}

// Chrome baru mengirim kedua peristiwa sekaligus, jadi hanya satu yang
// didengar supaya satu kali keluar tidak terbaca dua kali.
export function dengarkan(fungsi, dok = document) {
    const nama = 'onfullscreenchange' in dok ? 'fullscreenchange' : 'webkitfullscreenchange'
    const tangani = () => fungsi(sedangPenuh(dok))

    dok.addEventListener(nama, tangani)

    return () => dok.removeEventListener(nama, tangani)
}
