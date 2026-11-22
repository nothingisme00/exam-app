import { describe, expect, it } from 'vitest'
import { pesanTolakTipe, tipeBoleh, tipeKurang, tulisTipe } from '../../resources/js/soal/tipe.js'

// Kembar dengan App\Support\TipeSoal, kalimatnya sama tanpa titik.
describe('tipe soal dari operator', () => {
    it('kosong berarti semua tipe boleh, urutannya tetap', () => {
        expect(tipeBoleh(null)).toEqual(['pg', 'pgk', 'kategori', 'esai'])
        expect(tipeBoleh(['esai', 'pg'])).toEqual(['pg', 'esai'])
    })

    it('menyebut tipe terlarang dengan sebutan ujian sekolah', () => {
        expect(pesanTolakTipe(['pg'], ['pg', 'esai', 'pgk'], 'PAS')).toBe('Ketentuan PAS tanpa PG kompleks dan Esai')
        expect(pesanTolakTipe(null, ['esai'], 'PAS')).toBeNull()
    })

    it('tipe yang belum punya soal', () => {
        expect(tipeKurang(['pg', 'pgk', 'esai'], ['pg'])).toBe('Belum ada soal PG kompleks dan Esai')
        expect(tipeKurang(null, [])).toBeNull()
    })

    it('baris ketentuan operator', () => {
        expect(tulisTipe(['pg', 'kategori', 'esai'])).toBe('Pilihan ganda, PG kategori dan Esai')
        expect(tulisTipe(null)).toBe('Semua')
    })
})
