import { describe, expect, it } from 'vitest'
import { daftarNomor } from '../../resources/js/soal/nomor.js'

const keadaan = (daftar) => daftar.map((satu) => satu.keadaan)

describe('papan nomor soal guru', () => {
    it('memisahkan yang tersimpan, sedang ditulis, dan belum', () => {
        const daftar = daftarNomor(12, 30)

        expect(daftar).toHaveLength(30)
        expect(daftar[0]).toEqual({ nomor: 1, keadaan: 'ditulis' })
        expect(keadaan(daftar.slice(0, 12)).every((satu) => satu === 'ditulis')).toBe(true)
        expect(daftar[12]).toEqual({ nomor: 13, keadaan: 'sedang' })
        expect(keadaan(daftar.slice(13)).every((satu) => satu === 'belum')).toBe(true)
    })

    it('nomor satu sedang ditulis kalau paketnya masih kosong', () => {
        expect(daftarNomor(0, 30)[0]).toEqual({ nomor: 1, keadaan: 'sedang' })
    })

    // Target tercapai tetapi formulirnya tetap ada. Nomor berikutnya harus
    // tetap terlihat, kalau tidak guru mengira soal ke-31 tidak tersimpan.
    it('memanjang satu kotak begitu target tercapai', () => {
        const daftar = daftarNomor(30, 30)

        expect(daftar).toHaveLength(31)
        expect(daftar[30]).toEqual({ nomor: 31, keadaan: 'sedang' })
    })

    it('ikut memanjang kalau soal melebihi target', () => {
        const daftar = daftarNomor(35, 30)

        expect(daftar).toHaveLength(36)
        expect(keadaan(daftar)).not.toContain('belum')
    })
})
