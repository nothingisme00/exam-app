import { describe, expect, it } from 'vitest'
import { susunBulan } from '../../resources/js/kalender.js'

// Kalender di kolom kanan beranda staf. Minggu dimulai hari Senin seperti
// kalender sekolah, dan tanggal dirangkai dari angka supaya tidak bergeser
// karena zona waktu perangkat.
describe('susun satu bulan kalender', () => {
    it('Oktober 2026 mulai hari Kamis, jadi tiga kotak pertama kosong', () => {
        const minggu = susunBulan(2026, 9)

        expect(minggu[0].slice(0, 4)).toEqual([null, null, null, { tanggal: '2026-10-01', hari: 1 }])
        expect(minggu.flat().filter(Boolean)).toHaveLength(31)
        expect(minggu.every((satu) => satu.length === 7)).toBe(true)
    })

    it('Februari tahun kabisat berisi 29 hari', () => {
        const hari = susunBulan(2028, 1).flat().filter(Boolean)

        expect(hari).toHaveLength(29)
        expect(hari.at(-1).tanggal).toBe('2028-02-29')
    })

    it('bulan yang dimulai hari Minggu mengisi enam kotak kosong', () => {
        // 1 November 2026 jatuh hari Minggu.
        expect(susunBulan(2026, 10)[0].filter((satu) => satu === null)).toHaveLength(6)
    })
})
