import { describe, expect, it } from 'vitest'
import { daftarNomor, pesanTarget } from '../../resources/js/soal/nomor.js'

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

    // Soal berhenti di target sejak 21 November 2026, jadi nomor 31 tidak ada.
    it('berhenti di target tanpa nomor yang sedang ditulis', () => {
        const daftar = daftarNomor(30, 30)

        expect(daftar).toHaveLength(30)
        expect(keadaan(daftar).every((satu) => satu === 'ditulis')).toBe(true)
    })

    // Target diturunkan operator sesudah soalnya ditulis. Semua soal yang
    // ada tetap bisa diketuk untuk diubah.
    it('menampilkan semua soal kalau sudah melebihi target', () => {
        const daftar = daftarNomor(35, 30)

        expect(daftar).toHaveLength(35)
        expect(keadaan(daftar).every((satu) => satu === 'ditulis')).toBe(true)
    })

    it('tanpa target cukup sampai nomor yang sedang ditulis', () => {
        const daftar = daftarNomor(4, 0)

        expect(daftar).toHaveLength(5)
        expect(daftar[4]).toEqual({ nomor: 5, keadaan: 'sedang' })
    })
})

describe('batas target', () => {
    it('membolehkan selama masih muat', () => {
        expect(pesanTarget(29, 30, 30)).toBeNull()
        expect(pesanTarget(25, 30, 30)).toBeNull()
    })

    it('menolak soal sesudah target tercapai', () => {
        expect(pesanTarget(30, 31, 30)).toBe('Target 30 soal sudah tercapai')
    })

    it('menyebut sisa dan kelebihannya', () => {
        expect(pesanTarget(27, 32, 30)).toBe('Paket tinggal 3 soal lagi, kurangi 2')
    })

    it('paket tanpa target tidak dibatasi', () => {
        expect(pesanTarget(30, 31, null)).toBeNull()
    })

    it('paket yang sudah lebih tetap tidak bisa bertambah', () => {
        expect(pesanTarget(35, 35, 30)).toBeNull()
        expect(pesanTarget(35, 36, 30)).toBe('Target 30 soal sudah tercapai')
    })
})
