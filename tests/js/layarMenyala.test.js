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

// Cadangan video tanpa suara untuk HP yang tidak punya atau menolak Wake
// Lock, misalnya alamat http, Chrome lama, dan hemat baterai. Keputusan
// pemilik produk 2 Desember 2026: layar mati tetap mengunci, jadi layarnya
// dijaga supaya tidak mati sendiri.
function dokumenTiruan({ adaSiaran = true, tolakPutar = false } = {}) {
    const terpasang = []
    const dok = {
        visibilityState: 'visible',
        body: { appendChild: (elemen) => terpasang.push(elemen) },
        createElement(nama) {
            if (nama === 'canvas') {
                const gambar = []
                const kanvas = {
                    getContext: () => ({ fillRect: () => gambar.push(1) }),
                    gambar,
                }

                if (adaSiaran) {
                    kanvas.captureStream = vi.fn(() => ({ siaran: true }))
                }

                return kanvas
            }

            const video = {
                paused: true,
                style: {},
                setAttribute: vi.fn(),
                play: vi.fn(async () => {
                    if (tolakPutar) {
                        throw new DOMException('Ditolak', 'NotAllowedError')
                    }

                    video.paused = false
                }),
                pause: vi.fn(() => (video.paused = true)),
                remove: vi.fn(() => terpasang.splice(terpasang.indexOf(video), 1)),
            }

            return video
        },
    }

    return { dok, terpasang }
}

function siapkanVideo({ nav = {}, ...pilihan } = {}) {
    const { dok, terpasang } = dokumenTiruan(pilihan)
    const berubah = []
    const waktu = { sekarang: 0 }
    const penahan = buatPenahanLayar({ nav, dok, jam: () => waktu.sekarang, saatBerubah: (nilai) => berubah.push(nilai) })

    return { penahan, dok, terpasang, berubah, waktu }
}

describe('cadangan video kalau Wake Lock tidak ada', () => {
    it('memutar video dari kanvas di pojok halaman', async () => {
        const { penahan, terpasang, berubah } = siapkanVideo()

        expect(penahan.bisaMenyala()).toBe(true)

        await penahan.tahan()

        expect(terpasang).toHaveLength(1)
        expect(terpasang[0].srcObject).toEqual({ siaran: true })
        expect(terpasang[0].muted).toBe(true)
        expect(terpasang[0].style.cssText).toContain('pointer-events:none')
        expect(terpasang[0].paused).toBe(false)
        expect(penahan.bisaMenyala()).toBe(true)
        expect(berubah).toEqual([])
    })

    it('dipasang sekali dan diputar lagi kalau berhenti', async () => {
        const { penahan, terpasang } = siapkanVideo()

        await penahan.tahan()
        terpasang[0].paused = true
        await penahan.tahan()

        expect(terpasang).toHaveLength(1)
        expect(terpasang[0].play).toHaveBeenCalledTimes(2)
        expect(terpasang[0].paused).toBe(false)
    })

    it('dipakai juga kalau Wake Lock ditolak', async () => {
        const nav = { wakeLock: { request: vi.fn(async () => { throw new DOMException('Hemat daya', 'NotAllowedError') }) } }
        const { penahan, terpasang } = siapkanVideo({ nav })

        await penahan.tahan()

        expect(nav.wakeLock.request).toHaveBeenCalledTimes(1)
        expect(terpasang).toHaveLength(1)
        expect(penahan.bisaMenyala()).toBe(true)
    })

    it('dibuang begitu Wake Lock berhasil', async () => {
        const nav = { wakeLock: { request: vi.fn(async () => { throw new DOMException('Hemat daya', 'NotAllowedError') }) } }
        const { penahan, terpasang, waktu } = siapkanVideo({ nav })

        await penahan.tahan()
        nav.wakeLock.request.mockImplementation(async () => penahanTiruan())
        waktu.sekarang = 10000
        await penahan.tahan()

        expect(terpasang).toHaveLength(0)
        expect(penahan.bisaMenyala()).toBe(true)
    })

    it('Wake Lock yang berhasil tidak membuat video', async () => {
        const nav = { wakeLock: { request: vi.fn(async () => penahanTiruan()) } }
        const { penahan, terpasang } = siapkanVideo({ nav })

        await penahan.tahan()

        expect(terpasang).toHaveLength(0)
    })

    it('video yang ditolak diputar menyebut layarnya bisa mati', async () => {
        const { penahan, berubah } = siapkanVideo({ tolakPutar: true })

        await penahan.tahan()

        expect(penahan.bisaMenyala()).toBe(false)
        expect(berubah).toEqual([false])
    })

    it('peramban tanpa siaran kanvas tetap menyebut layarnya bisa mati', async () => {
        const { penahan, terpasang } = siapkanVideo({ adaSiaran: false })

        expect(penahan.bisaMenyala()).toBe(false)

        await penahan.tahan()

        expect(terpasang).toHaveLength(0)
    })

    it('dibuang saat halaman ditinggalkan', async () => {
        const { penahan, terpasang } = siapkanVideo()

        await penahan.tahan()
        penahan.lepas()

        expect(terpasang).toHaveLength(0)
    })

    it('tidak diputar selama halaman tersembunyi', async () => {
        const { penahan, dok, terpasang } = siapkanVideo()

        dok.visibilityState = 'hidden'
        await penahan.tahan()

        expect(terpasang).toHaveLength(0)
    })
})
