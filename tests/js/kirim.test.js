import { afterEach, describe, expect, it, vi } from 'vitest'
import { ambil, kirim } from '../../resources/js/ujian/kirim.js'

// Kiriman yang tidak pernah dibalas, misalnya wifi sekolah yang tersendat di
// tengah jalan. Hanya selesai kalau dibatalkan.
function fetchMenggantung() {
    return vi.fn((alamat, pengaturan) => new Promise((selesai, gagal) => {
        pengaturan.signal?.addEventListener('abort', () => gagal(new Error('dibatalkan')))
    }))
}

describe('kirim', () => {
    afterEach(() => {
        vi.useRealTimers()
    })

    it('kiriman yang menggantung dianggap jaringan putus sesudah batasnya', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })
        globalThis.fetch = fetchMenggantung()

        const hasil = kirim('/api/ujian/sinkron', {}, {}, { batasMs: 20000 })

        await vi.advanceTimersByTimeAsync(20000)

        await expect(hasil).resolves.toEqual({ berhasil: false, kode: null, status: 0, isi: {} })
    })

    // Papan pantau pengawas bertanya tiap 5 detik. Tanya yang menggantung dulu
    // menghentikan papan dan sirenenya tanpa kabar apapun.
    it('tanya yang menggantung dianggap jaringan putus sesudah batasnya', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })
        globalThis.fetch = fetchMenggantung()

        const hasil = ambil('/api/pengawas/sesi/1/pantau', { batasMs: 15000 })

        await vi.advanceTimersByTimeAsync(15000)

        await expect(hasil).resolves.toEqual({ berhasil: false, kode: null, status: 0, isi: {} })
    })

    // Mulai yang dibatalkan padahal sudah diterima server dibalas sesi_pindah
    // saat diulang, jadi tanpa batas kiriman ditunggu sampai selesai.
    it('tanpa batas kiriman ditunggu sampai selesai', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })
        globalThis.fetch = fetchMenggantung()

        let selesai = false

        kirim('/api/ujian/mulai', { token: '482913' }).then(() => {
            selesai = true
        })

        await vi.advanceTimersByTimeAsync(10 * 60 * 1000)

        expect(selesai).toBe(false)
    })

    it('kiriman bisa dibatalkan dari luar', async () => {
        globalThis.fetch = fetchMenggantung()

        const pengendali = new AbortController()
        const hasil = kirim('/api/ujian/sinkron', {}, {}, { signal: pengendali.signal })

        pengendali.abort()

        await expect(hasil).resolves.toMatchObject({ berhasil: false, kode: null })
    })

    // 401 untuk akun yang dikeluarkan, 419 untuk sesi yang kedaluwarsa.
    // Keduanya tanpa kode, dan dulu terbaca jaringan putus selamanya.
    it('akun yang sudah dikeluarkan diberi kode perlu masuk', async () => {
        for (const status of [401, 419]) {
            globalThis.fetch = vi.fn(async () => ({ ok: false, status, json: async () => ({ message: 'Unauthenticated.' }) }))

            const hasil = await kirim('/api/ujian/sinkron')

            expect(hasil.kode).toBe('perlu_masuk')
        }
    })
})
