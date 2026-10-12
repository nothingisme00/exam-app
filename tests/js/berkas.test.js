import { describe, expect, it } from 'vitest'
import { melebihiKiriman, pesanSalah, tambahBerkas, ukuran } from '../../resources/js/berkas.js'

// Berkas yang diseret ke halaman tidak disaring atribut accept, jadi
// penyaringnya ditulis sendiri dan dijaga di sini.
const berkas = (nama, besar = 100) => new File(['x'.repeat(besar)], nama)

describe('menambah berkas Excel', () => {
    it('membuang yang bukan Excel dan menyebutnya', () => {
        const hasil = tambahBerkas([], [berkas('soal.xlsx'), berkas('foto.jpg'), berkas('LAMA.XLS')])

        expect(hasil.berkas.map((satu) => satu.name)).toEqual(['soal.xlsx', 'LAMA.XLS'])
        expect(hasil.pesan).toContain('Excel')
    })

    it('melewati berkas yang sama persis tanpa pesan', () => {
        const lama = [berkas('soal.xlsx')]
        const hasil = tambahBerkas(lama, [berkas('soal.xlsx'), berkas('soal.xlsx', 200)])

        expect(hasil.berkas).toHaveLength(2)
        expect(hasil.pesan).toBe('')
    })

    it('berhenti di tiga berkas', () => {
        const hasil = tambahBerkas([berkas('a.xlsx')], [berkas('b.xlsx'), berkas('c.xlsx'), berkas('d.xlsx')])

        expect(hasil.berkas.map((satu) => satu.name)).toEqual(['a.xlsx', 'b.xlsx', 'c.xlsx'])
        expect(hasil.pesan).toBe('Paling banyak 3 berkas sekali unggah.')
    })
})

describe('ukuran kiriman', () => {
    it('menolak kiriman yang tidak muat di server', () => {
        const MB = 1024 * 1024

        expect(melebihiKiriman([{ size: 9 * MB }, { size: 9 * MB }])).toBe(false)
        expect(melebihiKiriman([{ size: 9 * MB }, { size: 9 * MB }, { size: 1 }])).toBe(true)
    })

    it('ditulis dalam KB atau MB', () => {
        expect(ukuran(18 * 1024)).toBe('18 KB')
        expect(ukuran(2.1 * 1024 * 1024)).toBe('2,1 MB')
    })
})

describe('pesan salah dari server', () => {
    it('membaca kunci berkas maupun berkas.N', () => {
        expect(pesanSalah({ berkas: 'Pilih dulu' }, 'berkas')).toBe('Pilih dulu')
        expect(pesanSalah({ 'berkas.2': 'Ada berkas' }, 'berkas')).toBe('Ada berkas')
        expect(pesanSalah({ 'berkasku': 'lain' }, 'berkas')).toBe('')
    })
})
