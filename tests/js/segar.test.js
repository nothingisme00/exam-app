import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { muatUlang, segarBerkala, segarDenganPenanda } from '../../resources/js/segar.js'

// Layar pengawasan menyegar tiap 30 detik. Yang dijaga di sini adalah
// keadaan server sesak, karena saat itulah penyegaran yang menumpuk paling
// merugikan siswa yang sedang ujian.

describe('penyegaran berkala', () => {
    let hentikan

    beforeEach(() => {
        vi.useFakeTimers()
        document.hidden = false
    })

    afterEach(() => {
        hentikan?.()
        vi.useRealTimers()
        delete document.hidden
    })

    it('menyegar tiap 30 detik', async () => {
        const segarkan = vi.fn(async () => {})

        hentikan = segarBerkala(segarkan)
        await vi.advanceTimersByTimeAsync(90000)

        expect(segarkan).toHaveBeenCalledTimes(3)
    })

    it('tidak menumpuk permintaan selama server lambat membalas', async () => {
        const segarkan = vi.fn(() => new Promise((selesai) => setTimeout(selesai, 70000)))

        hentikan = segarBerkala(segarkan)

        // Dengan setInterval, detik ke-90 sudah tiga permintaan berjalan
        // bersamaan. Di sini yang kedua baru dikirim 30 detik sesudah yang
        // pertama dibalas di detik ke-100.
        await vi.advanceTimersByTimeAsync(120000)

        expect(segarkan).toHaveBeenCalledTimes(1)

        await vi.advanceTimersByTimeAsync(10000)

        expect(segarkan).toHaveBeenCalledTimes(2)
    })

    it('diam selama tab tidak terlihat', async () => {
        const segarkan = vi.fn(async () => {})

        document.hidden = true
        hentikan = segarBerkala(segarkan)
        await vi.advanceTimersByTimeAsync(90000)

        expect(segarkan).not.toHaveBeenCalled()
    })

    it('putaran yang gagal tidak menghentikan penyegaran', async () => {
        const segarkan = vi.fn(async () => {
            throw new Error('jaringan')
        })

        hentikan = segarBerkala(segarkan)
        await vi.advanceTimersByTimeAsync(60000)

        expect(segarkan).toHaveBeenCalledTimes(2)
    })

    it('berhenti begitu halamannya ditinggalkan', async () => {
        const segarkan = vi.fn(async () => {})

        hentikan = segarBerkala(segarkan)
        hentikan()
        await vi.advanceTimersByTimeAsync(90000)

        expect(segarkan).not.toHaveBeenCalled()
    })
})

// Router tiruan: tiap muat ulang membalas penanda saat itu, atau gagal.
function routerTiruan() {
    const router = {
        penanda: 'a',
        gagal: false,
        diminta: [],
        reload({ only, onSuccess, onFinish }) {
            router.diminta.push(only)

            if (! router.gagal) {
                onSuccess({ props: { penanda: router.penanda } })
            }

            onFinish()
        },
    }

    return router
}

describe('segar lewat penanda', () => {
    it('muat ulang mengembalikan props, atau null kalau gagal', async () => {
        const router = routerTiruan()

        expect(await muatUlang(router, ['penanda'])).toEqual({ penanda: 'a' })

        router.gagal = true

        expect(await muatUlang(router, ['penanda'])).toBeNull()
    })

    it('hanya bertanya penanda selama tidak ada yang berubah', async () => {
        const router = routerTiruan()
        const segarkan = segarDenganPenanda(router, ['sesi'], 'a')

        await segarkan()
        await segarkan()

        expect(router.diminta).toEqual([['penanda'], ['penanda']])
    })

    it('memuat daftar lengkap begitu penandanya berubah', async () => {
        const router = routerTiruan()
        const segarkan = segarDenganPenanda(router, ['sesi', 'jadwal'], 'a')

        router.penanda = 'b'
        await segarkan()
        await segarkan()

        expect(router.diminta).toEqual([['penanda'], ['sesi', 'jadwal', 'penanda'], ['penanda']])
    })

    it('tetap lengkap tiap putaran keenam', async () => {
        const router = routerTiruan()
        const segarkan = segarDenganPenanda(router, ['sesi'], 'a')

        for (let i = 0; i < 6; i++) {
            await segarkan()
        }

        expect(router.diminta.filter((only) => only.includes('sesi'))).toHaveLength(1)
        expect(router.diminta.at(-1)).toEqual(['sesi', 'penanda'])
    })

    it('penanda yang gagal dibaca dianggap berubah', async () => {
        const router = routerTiruan()
        const segarkan = segarDenganPenanda(router, ['sesi'], 'a')

        router.gagal = true
        await segarkan()

        expect(router.diminta).toEqual([['penanda'], ['sesi', 'penanda']])
    })
})
