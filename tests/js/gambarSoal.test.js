import { afterEach, describe, expect, it, vi } from 'vitest'
import { simpanGambarSoal } from '../../resources/js/ujian/penyimpanan.js'

// PRD 9.1: paket disimpan di perangkat beserta gambarnya. Dulu gambar baru
// tersimpan saat soalnya tampil, jadi siswa yang masih di soal 5 saat wifi
// mati melihat gambar rusak di soal 15.
describe('gambar soal diambil sejak awal', () => {
    const jaringanAsli = globalThis.fetch

    afterEach(() => {
        globalThis.fetch = jaringanAsli
    })

    const soal = [
        {
            id: 1,
            gambar: '/storage/soal/a.webp',
            stimulus: { teks: 'Cerita', gambar: '/storage/soal/cerita.webp' },
            pilihan: [{ id: 11, teks: 'A', gambar: '/storage/soal/p1.webp' }, { id: 12, teks: 'B', gambar: null }],
        },
        {
            id: 2,
            gambar: null,
            stimulus: { teks: 'Cerita', gambar: '/storage/soal/cerita.webp' },
            pilihan: [],
        },
        { id: 3, gambar: '/storage/soal/a.webp', stimulus: null, pilihan: [] },
    ]

    it('meminta tiap gambar sekali, satu per satu', async () => {
        const urutan = []
        let berjalan = 0

        globalThis.fetch = vi.fn(async (alamat) => {
            berjalan += 1
            expect(berjalan).toBe(1)
            urutan.push(alamat)
            await new Promise((selesai) => setTimeout(selesai, 1))
            berjalan -= 1

            return { ok: true }
        })

        await simpanGambarSoal(soal)

        expect(urutan).toEqual(['/storage/soal/a.webp', '/storage/soal/cerita.webp', '/storage/soal/p1.webp'])
    })

    it('satu gambar gagal tidak menghentikan yang lain', async () => {
        globalThis.fetch = vi.fn(async (alamat) => {
            if (alamat.endsWith('a.webp')) {
                throw new TypeError('Failed to fetch')
            }

            return { ok: true }
        })

        await expect(simpanGambarSoal(soal)).resolves.toBeUndefined()
        expect(globalThis.fetch).toHaveBeenCalledTimes(3)
    })
})
