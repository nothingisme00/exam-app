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
