// Layar HP ditahan tetap menyala selama halaman ujian terbuka, karena layar
// yang mati sendiri terhitung keluar halaman dan mengunci soal. Dipakai juga
// papan pantau, yang hanya bisa berbunyi selama layar HP pengawas menyala.
//
// Dulu diminta sekali saja saat halaman terbuka, jadi HP yang menolak atau
// melepasnya di tengah ujian, misalnya mode hemat baterai, tidak pernah
// diminta lagi. Sekarang pemanggil memanggil tahan() berulang, tiap detik di
// layar ujian, dan yang sudah dipegang tidak diminta dua kali. Permintaan
// pemilik produk 30 November 2026.
//
// Cadangan video sejak 2 Desember 2026, keputusan pemilik produk sesudah
// ditanya lagi apakah layar mati boleh tidak mengunci. HP tidak bisa
// membedakan layar mati dari pindah ke WA, jadi aturan kuncinya tetap, dan
// yang ditambah hanya cara supaya layar tidak mati sendiri. Alamat http,
// Chrome lama, dan sebagian HP yang hemat baterainya menyala tidak punya atau
// menolak Wake Lock. Di sana diputar video kecil tanpa suara, cara yang sama
// dengan NoSleep.js, karena Chrome menahan layar selama video diputar.
// Videonya siaran dari kanvas 2 piksel, bukan berkas, jadi tidak ada yang
// diunduh dan tetap jalan saat jaringan mati.
//
// Chrome baru mungkin tidak menahan layar untuk video sekecil ini. Di sana
// Wake Lock biasanya ada, jadi cadangan ini terutama untuk Chrome lama dan
// alamat http, dan wajib dicoba di HP sungguhan.
//
// bisaMenyala() bernilai salah kalau keduanya gagal, supaya siswanya diminta
// mengatur sendiri.

// Sesudah ditolak, dicoba lagi tiap sepuluh detik, bukan tiap detik.
const JEDA_COBA_LAGI_MS = 10000

export function buatPenahanLayar({
    nav = navigator,
    dok = document,
    jam = () => performance.now(),
    saatBerubah = () => {},
} = {}) {
    let penahan = null
    let sedangMinta = false
    let ditolakPada = null
    let video = null
    let kanvas = null
    let warna = 0

    const adaVideo = typeof dok.createElement === 'function'
        && typeof dok.createElement('canvas').captureStream === 'function'

    let bisa = Boolean(nav.wakeLock) || adaVideo

    function ubah(nilai) {
        if (nilai !== bisa) {
            bisa = nilai
            saatBerubah(nilai)
        }
    }

    const videoJalan = () => video !== null && ! video.paused

    async function mintaWakeLock() {
        if (! nav.wakeLock || sedangMinta || penahan) {
            return
        }

        if (ditolakPada !== null && jam() - ditolakPada < JEDA_COBA_LAGI_MS) {
            return
        }

        sedangMinta = true

        try {
            const baru = await nav.wakeLock.request('screen')

            // Dilepas HP, misalnya halaman tersembunyi atau hemat baterai
            // menyala. Panggilan tahan() berikutnya meminta lagi.
            baru.addEventListener('release', () => {
                if (penahan === baru) {
                    penahan = null
                }
            })

            penahan = baru
            ditolakPada = null
            buangVideo()
        } catch {
            ditolakPada = jam()
        } finally {
            sedangMinta = false
        }
    }

    // Dipasang di halaman, bukan disembunyikan, karena Chrome menghentikan
    // video yang tidak terlihat. Dua piksel di pojok kiri bawah, tidak bisa
    // diketuk, dan tidak dibaca pembaca layar.
    function pasangVideo() {
        kanvas = dok.createElement('canvas')
        kanvas.width = 2
        kanvas.height = 2

        video = dok.createElement('video')
        video.muted = true
        video.playsInline = true
        video.setAttribute('muted', '')
        video.setAttribute('playsinline', '')
        video.setAttribute('aria-hidden', 'true')
        video.setAttribute('tabindex', '-1')
        video.style.cssText = 'position:fixed;left:0;bottom:0;width:2px;height:2px;opacity:0.01;pointer-events:none'
        video.srcObject = kanvas.captureStream(1)
        dok.body.appendChild(video)
    }

    // Kanvas digambar ulang tiap panggilan supaya siarannya tidak dianggap
    // diam, lalu video yang berhenti, misalnya sesudah halaman tersembunyi,
    // diputar lagi.
    async function putarVideo() {
        if (! adaVideo) {
            return
        }

        if (video === null) {
            pasangVideo()
        }

        const kuas = kanvas.getContext?.('2d')

        if (kuas) {
            warna = 1 - warna
            kuas.fillStyle = warna ? '#000' : '#010101'
            kuas.fillRect(0, 0, 2, 2)
        }

        if (video.paused) {
            try {
                await video.play()
            } catch {
                // Ditolak peramban. Dicoba lagi di panggilan berikutnya.
            }
        }
    }

    function buangVideo() {
        if (video !== null) {
            video.pause?.()
            video.srcObject = null
            video.remove()
            video = null
            kanvas = null
        }
    }

    async function tahan() {
        if (dok.visibilityState !== 'visible') {
            return
        }

        await mintaWakeLock()

        if (penahan === null) {
            await putarVideo()
        }

        ubah(penahan !== null || videoJalan())
    }

    function lepas() {
        penahan?.release().catch(() => {})
        penahan = null
        buangVideo()
    }

    return { tahan, lepas, bisaMenyala: () => bisa }
}
