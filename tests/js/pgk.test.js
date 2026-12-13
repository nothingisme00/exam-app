import { describe, expect, it } from 'vitest'
import { contohPgk } from '../../resources/js/soal/pgk.js'

// Contoh buah merah yang sama dengan PenilaianTest: kunci A, C, E dari lima.
describe('contoh penilaian PG kompleks', () => {
    it('menyusun contoh dari kunci soal itu', () => {
        expect(contohPgk(['A', 'C', 'E'], ['A', 'B', 'C', 'D', 'E'])).toEqual([
            { pilih: 'A, C, E', dapat: 'penuh' },
            { pilih: 'A', dapat: '1/3' },
            { pilih: 'A, C, E, B', dapat: '3/4' },
            { pilih: 'Semua pilihan', dapat: '3/5' },
        ])
    })

    it('melewati contoh yang tidak masuk akal', () => {
        expect(contohPgk(['A'], ['A', 'B'])).toEqual([
            { pilih: 'A', dapat: 'penuh' },
            { pilih: 'A, B', dapat: '1/2' },
        ])
        expect(contohPgk(['A', 'B'], ['A', 'B'])).toEqual([
            { pilih: 'A, B', dapat: 'penuh' },
            { pilih: 'A', dapat: '1/2' },
        ])
    })
})
