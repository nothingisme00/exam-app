import { beforeEach, describe, expect, it, vi } from 'vitest'

// Konteks suara tiruan. Keadaannya bisa dijatuhkan ke suspended seperti
// sesudah HP pengawas terkunci lalu dibuka lagi.
class KonteksPalsu {
    static terakhir = null

    constructor() {
        this.state = 'suspended'
        this.currentTime = 0
        this.destination = {}
        this.nada = []
        KonteksPalsu.terakhir = this
    }

    resume() {
        this.state = 'running'
        this.onstatechange?.()

        return Promise.resolve()
    }

    createOscillator() {
        const nada = {
            frequency: { setValueAtTime: vi.fn() },
            connect: vi.fn(),
            start: vi.fn(),
            stop: vi.fn(),
        }

        this.nada.push(nada)

        return nada
    }

    createGain() {
        return { gain: { value: 0 }, connect: vi.fn() }
    }
}

let bunyi

beforeEach(async () => {
    vi.resetModules()
    globalThis.window = { AudioContext: KonteksPalsu }
    bunyi = await import('../../resources/js/bunyi.js')
})

describe('bunyi papan pantau', () => {
    it('belum pernah disentuh berarti belum siap dan diam', () => {
        expect(bunyi.bunyiSiap()).toBe(false)
        bunyi.bunyikan()

        expect(KonteksPalsu.terakhir).toBeNull()
    })

    it('ketukan menyiapkan suara', async () => {
        await expect(bunyi.siapkanBunyi()).resolves.toBe(true)
        expect(bunyi.bunyiSiap()).toBe(true)
    })

    // Dulu sirenenya diam saja tanpa kabar kalau konteksnya jatuh.
    it('konteks yang jatuh sesudah HP terkunci dibangunkan lalu berbunyi', async () => {
        await bunyi.siapkanBunyi()
        const konteks = KonteksPalsu.terakhir

        konteks.state = 'suspended'
        bunyi.bunyikan()
        await Promise.resolve()
        await Promise.resolve()

        expect(konteks.state).toBe('running')
        expect(konteks.nada).toHaveLength(1)
        expect(konteks.nada[0].start).toHaveBeenCalled()
    })
})
