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
// yang ditambah hanya cara supaya layar tidak mati sendiri. Chrome lama,
// browser bawaan HP, dan sebagian HP yang hemat baterainya menyala tidak
// punya atau menolak Wake Lock. Di sana diputar video pendek tanpa gambar,
// karena Chrome menahan layar selama video diputar.
//
// Sejak 4 Desember 2026 videonya klip sungguhan milik NoSleep.js
// (videoSenyap.js), tidak bisu, dan tidak dipasang di halaman, sama persis
// dengan cara NoSleep. Dulu siaran kanvas 2 piksel yang bisu, dan layar HP
// siswa tetap padam sendiri, kemungkinan karena Chrome mengabaikan video
// bisu sekecil itu. Video bersuara baru boleh diputar sesudah halaman
// disentuh, jadi yang pertama berhasil biasanya ketukan Mulai mengerjakan.
// Tetap wajib dicoba di HP sungguhan lewat alamat http, yang tanpa Wake Lock.
//
// bisaMenyala() bernilai salah kalau keduanya gagal, supaya siswanya diminta
// mengatur sendiri.

import { MP4, WEBM } from './videoSenyap.js'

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
    let videoDitolak = false

    const adaVideo = typeof dok.createElement === 'function'
        && typeof dok.createElement('video').canPlayType === 'function'

    let bisa = Boolean(nav.wakeLock) || adaVideo

    function ubah(nilai) {
        if (nilai !== bisa) {
            bisa = nilai
            saatBerubah(nilai)
        }
    }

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

    // Tidak dipasang di halaman dan tidak bisu, sama dengan NoSleep. Klip webm
    // diulang lewat loop, klip mp4 yang lebih dari sedetik dilompatkan ke
    // awal sebelum habis, juga seperti NoSleep.
    function buatVideo() {
        const baru = dok.createElement('video')

        baru.setAttribute('playsinline', '')

        for (const [jenis, data] of [['webm', WEBM], ['mp4', MP4]]) {
            const sumber = dok.createElement('source')
            sumber.src = data
            sumber.type = `video/${jenis}`
            baru.appendChild(sumber)
        }

        baru.addEventListener('loadedmetadata', () => {
            if (baru.duration <= 1) {
                baru.setAttribute('loop', '')
            } else {
                baru.addEventListener('timeupdate', () => {
                    if (baru.currentTime > 0.5) {
                        baru.currentTime = Math.random()
                    }
                })
            }
        })

        video = baru
    }

    // Video yang berhenti, misalnya sesudah halaman tersembunyi, diputar
    // lagi. Ditolak karena halaman belum disentuh (NotAllowedError) berarti
    // belum tahu, jadi siswa tidak diberi tahu layarnya bisa mati hanya karena
    // belum mengetuk Mulai mengerjakan.
    async function putarVideo() {
        if (! adaVideo) {
            return
        }

        if (video === null) {
            buatVideo()
        }

        if (! video.paused) {
            return
        }

        try {
            await video.play()
            videoDitolak = false
        } catch (galat) {
            videoDitolak = galat?.name !== 'NotAllowedError'
        }
    }

    function buangVideo() {
        if (video !== null) {
            video.pause?.()
            video = null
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

        ubah(penahan !== null || (adaVideo && ! videoDitolak))
    }

    function lepas() {
        penahan?.release().catch(() => {})
        penahan = null
        buangVideo()
    }

    return { tahan, lepas, bisaMenyala: () => bisa }
}
