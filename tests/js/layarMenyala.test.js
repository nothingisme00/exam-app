import { describe, expect, it, vi } from 'vitest'
import { buatPenahanLayar } from '../../resources/js/ujian/layarMenyala.js'

// Layar yang mati sendiri terhitung keluar halaman dan mengunci soal, jadi
// layar HP siswa ditahan menyala selama ujian. Dulu diminta sekali saja, dan
// HP yang menolak atau melepasnya di tengah ujian tidak pernah diminta lagi.
// Permintaan pemilik produk 30 November 2026.

function penahanTiruan() {
    const penahan = new EventTarget()

    penahan.released = false
    penahan.release = vi.fn(async () => {
        penahan.released = true
        penahan.dispatchEvent(new Event('release'))
    })

    return penahan
}

function siapkan({ ditolak = false, adaFitur = true } = {}) {
    const dibuat = []
    const nav = adaFitur
        ? {
            wakeLock: {
                request: vi.fn(async () => {
                    if (ditolak) {
                        throw new DOMException('Hemat daya', 'NotAllowedError')
                    }

                    const satu = penahanTiruan()
                    dibuat.push(satu)

                    return satu
                }),
            },
        }
        : {}
    const dok = { visibilityState: 'visible' }
    const waktu = { sekarang: 0 }
    const berubah = []

    const penahan = buatPenahanLayar({
        nav,
        dok,
        jam: () => waktu.sekarang,
        saatBerubah: (nilai) => berubah.push(nilai),
    })

    return { penahan, nav, dok, waktu, dibuat, berubah }
}

describe('layar HP tetap menyala', () => {
    it('meminta penahan sekali selama masih dipegang', async () => {
        const { penahan, nav } = siapkan()

        await penahan.tahan()
        await penahan.tahan()

        expect(nav.wakeLock.request).toHaveBeenCalledTimes(1)
        expect(nav.wakeLock.request).toHaveBeenCalledWith('screen')
        expect(penahan.bisaMenyala()).toBe(true)
    })

    it('tidak meminta selama halaman tersembunyi', async () => {
        const { penahan, nav, dok } = siapkan()

        dok.visibilityState = 'hidden'
        await penahan.tahan()

        expect(nav.wakeLock.request).not.toHaveBeenCalled()
    })

    // Misalnya hemat baterai menyala di tengah ujian, atau halaman sempat
    // tersembunyi. Dulu layarnya lalu bisa mati sendiri dan mengunci soal.
    it('meminta lagi sesudah HP melepasnya', async () => {
        const { penahan, nav, dibuat } = siapkan()

        await penahan.tahan()
        await dibuat[0].release()
        await penahan.tahan()

        expect(nav.wakeLock.request).toHaveBeenCalledTimes(2)
    })

    it('sesudah ditolak mencoba lagi tiap 10 detik dan memberi tahu', async () => {
        const kasus = siapkan({ ditolak: true })
        const { penahan, nav, waktu, berubah } = kasus

        await penahan.tahan()

        expect(penahan.bisaMenyala()).toBe(false)
        expect(berubah).toEqual([false])

        waktu.sekarang = 5000
        await penahan.tahan()

        expect(nav.wakeLock.request).toHaveBeenCalledTimes(1)

        // Hemat baterai dimatikan siswa.
        nav.wakeLock.request.mockImplementation(async () => penahanTiruan())
        waktu.sekarang = 10000
        await penahan.tahan()

        expect(nav.wakeLock.request).toHaveBeenCalledTimes(2)
        expect(penahan.bisaMenyala()).toBe(true)
        expect(berubah).toEqual([false, true])
    })

    // Alamat http dan peramban yang sangat lama tidak punya fiturnya sama
    // sekali. Siswanya diberi tahu di kartu Mulai mengerjakan.
    it('tanpa fitur penahan layar menyebut layarnya bisa mati', async () => {
        const { penahan, berubah } = siapkan({ adaFitur: false })

        expect(penahan.bisaMenyala()).toBe(false)

        await penahan.tahan()

        expect(penahan.bisaMenyala()).toBe(false)
        expect(berubah).toEqual([])
    })

    it('melepas penahan saat halaman ditinggalkan', async () => {
        const { penahan, dibuat } = siapkan()

        await penahan.tahan()
        penahan.lepas()

        expect(dibuat[0].release).toHaveBeenCalled()
    })
})

// Cadangan video untuk HP yang tidak punya atau menolak Wake Lock, misalnya
// alamat http, Chrome lama, dan hemat baterai. Keputusan pemilik produk 2
// Desember 2026: layar mati tetap mengunci, jadi layarnya dijaga supaya tidak
// mati sendiri. Sejak 4 Desember 2026 memakai klip dan cara NoSleep.js.
function dokumenTiruan({ adaVideo = true, tolakPutar = null } = {}) {
    const dibuat = []
    const dok = {
        visibilityState: 'visible',
        createElement(nama) {
            if (nama === 'source') {
                return {}
            }

            const pendengar = {}
            const video = {
                paused: true,
                anak: [],
                atribut: {},
                duration: 1,
                currentTime: 0,
                setAttribute: (kunci, nilai) => (video.atribut[kunci] = nilai),
                appendChild: (anak) => video.anak.push(anak),
                addEventListener: (nama, fungsi) => (pendengar[nama] = fungsi),
                picu: (nama) => pendengar[nama]?.(),
                play: vi.fn(async () => {
                    if (tolakPutar) {
                        throw new DOMException('Ditolak', tolakPutar)
                    }

                    video.paused = false
                }),
                pause: vi.fn(() => (video.paused = true)),
            }

            if (adaVideo) {
                video.canPlayType = () => 'maybe'
            }

            dibuat.push(video)

            return video
        },
    }

    return { dok, dibuat }
}

function siapkanVideo({ nav = {}, ...pilihan } = {}) {
    const { dok, dibuat } = dokumenTiruan(pilihan)
    const berubah = []
    const waktu = { sekarang: 0 }
    const penahan = buatPenahanLayar({ nav, dok, jam: () => waktu.sekarang, saatBerubah: (nilai) => berubah.push(nilai) })

    // Elemen pertama hanya dibuat untuk memeriksa canPlayType.
    const video = () => dibuat.slice(1)

    return { penahan, dok, video, berubah, waktu }
}

const ditolakHematDaya = () => ({ wakeLock: { request: vi.fn(async () => { throw new DOMException('Hemat daya', 'NotAllowedError') }) } })

describe('cadangan video kalau Wake Lock tidak ada', () => {
    it('memutar klip webm dan mp4 yang tidak bisu', async () => {
        const { penahan, video, berubah } = siapkanVideo()

        expect(penahan.bisaMenyala()).toBe(true)

        await penahan.tahan()

        const [satu] = video()

        expect(video()).toHaveLength(1)
        expect(satu.anak.map((sumber) => sumber.type)).toEqual(['video/webm', 'video/mp4'])
        expect(satu.anak[0].src).toContain('data:video/webm;base64,')
        expect(satu.anak[1].src).toContain('data:video/mp4;base64,')
        expect(satu.muted).toBeUndefined()
        expect(satu.atribut).toHaveProperty('playsinline')
        expect(satu.paused).toBe(false)
        expect(penahan.bisaMenyala()).toBe(true)
        expect(berubah).toEqual([])
    })

    it('klip sedetik diulang lewat loop, yang lebih panjang dilompatkan', async () => {
        const { penahan, video } = siapkanVideo()

        await penahan.tahan()

        const [satu] = video()

        satu.picu('loadedmetadata')
        expect(satu.atribut).toHaveProperty('loop')
    })

    it('dibuat sekali dan diputar lagi kalau berhenti', async () => {
        const { penahan, video } = siapkanVideo()

        await penahan.tahan()
        video()[0].paused = true
        await penahan.tahan()

        expect(video()).toHaveLength(1)
        expect(video()[0].play).toHaveBeenCalledTimes(2)
        expect(video()[0].paused).toBe(false)
    })

    it('dipakai juga kalau Wake Lock ditolak', async () => {
        const nav = ditolakHematDaya()
        const { penahan, video } = siapkanVideo({ nav })

        await penahan.tahan()

        expect(nav.wakeLock.request).toHaveBeenCalledTimes(1)
        expect(video()[0].paused).toBe(false)
        expect(penahan.bisaMenyala()).toBe(true)
    })

    it('dihentikan begitu Wake Lock berhasil', async () => {
        const nav = ditolakHematDaya()
        const { penahan, video, waktu } = siapkanVideo({ nav })

        await penahan.tahan()
        nav.wakeLock.request.mockImplementation(async () => penahanTiruan())
        waktu.sekarang = 10000
        await penahan.tahan()

        expect(video()[0].pause).toHaveBeenCalled()
        expect(penahan.bisaMenyala()).toBe(true)
    })

    it('Wake Lock yang berhasil tidak membuat video', async () => {
        const nav = { wakeLock: { request: vi.fn(async () => penahanTiruan()) } }
        const { penahan, video } = siapkanVideo({ nav })

        await penahan.tahan()

        expect(video()).toHaveLength(0)
    })

    // Video bersuara baru boleh diputar sesudah halaman disentuh. Sebelum
    // Mulai mengerjakan diketuk, kartu tidak boleh menyebut layarnya bisa mati.
    it('ditolak karena belum disentuh tidak menyebut layarnya bisa mati', async () => {
        const { penahan, video, berubah } = siapkanVideo({ tolakPutar: 'NotAllowedError' })

        await penahan.tahan()

        expect(penahan.bisaMenyala()).toBe(true)
        expect(berubah).toEqual([])

        video()[0].play.mockImplementation(async () => (video()[0].paused = false))
        await penahan.tahan()

        expect(video()[0].paused).toBe(false)
    })

    it('klip yang tidak bisa diputar menyebut layarnya bisa mati', async () => {
        const { penahan, berubah } = siapkanVideo({ tolakPutar: 'NotSupportedError' })

        await penahan.tahan()

        expect(penahan.bisaMenyala()).toBe(false)
        expect(berubah).toEqual([false])
    })

    it('peramban tanpa video tetap menyebut layarnya bisa mati', async () => {
        const { penahan, video } = siapkanVideo({ adaVideo: false })

        expect(penahan.bisaMenyala()).toBe(false)

        await penahan.tahan()

        expect(video()).toHaveLength(0)
    })

    it('dihentikan saat halaman ditinggalkan', async () => {
        const { penahan, video } = siapkanVideo()

        await penahan.tahan()
        penahan.lepas()

        expect(video()[0].pause).toHaveBeenCalled()
    })

    it('tidak diputar selama halaman tersembunyi', async () => {
        const { penahan, dok, video } = siapkanVideo()

        dok.visibilityState = 'hidden'
        await penahan.tahan()

        expect(video()).toHaveLength(0)
    })
})
