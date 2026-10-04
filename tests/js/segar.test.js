import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { segarBerkala } from '../../resources/js/segar.js'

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
