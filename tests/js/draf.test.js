import { beforeEach, describe, expect, it } from 'vitest'
import { bacaDraf, buangSemuaDraf, dariDataUrl, simpanDraf } from '../../resources/js/soal/draf.js'

// Soal yang sedang ditulis guru disimpan di perangkat, supaya tidak hilang
// kalau halamannya tertutup saat jaringan sekolah mati.
describe('draf soal di perangkat guru', () => {
    beforeEach(() => {
        globalThis.localStorage = {
            isi: {},
            batas: Infinity,
            get length() {
                return Object.keys(this.isi).length
            },
            key(urut) {
                return Object.keys(this.isi)[urut] ?? null
            },
            getItem(kunci) {
                return this.isi[kunci] ?? null
            },
            setItem(kunci, nilai) {
                if (String(nilai).length > this.batas) {
                    throw new Error('QuotaExceededError')
                }

                this.isi[kunci] = String(nilai)
            },
            removeItem(kunci) {
                delete this.isi[kunci]
            },
        }
    })

    const soal = { jenis: 'pg', teks: 'Ibu kota Indonesia?', pilihan: ['Jakarta', 'Bandung'], kunci: 0, gambar: 'data:image/webp;base64,' + 'A'.repeat(400) }

    it('mengembalikan soal yang disimpan, per paket', () => {
        simpanDraf(7, soal)

        expect(bacaDraf(7)).toEqual(soal)
        expect(bacaDraf(8)).toBeNull()
    })

    it('formulir yang kosong menghapus drafnya', () => {
        simpanDraf(7, soal)
        simpanDraf(7, null)

        expect(bacaDraf(7)).toBeNull()
    })

    // Jendela penyamaran dan penyimpanan situs yang dimatikan menolak akses.
    it('penyimpanan yang menolak tidak menghentikan halaman', () => {
        globalThis.localStorage = {
            getItem() { throw new Error('ditolak') },
            setItem() { throw new Error('ditolak') },
            removeItem() { throw new Error('ditolak') },
            get length() { throw new Error('ditolak') },
        }

        expect(() => simpanDraf(7, soal)).not.toThrow()
        expect(() => simpanDraf(7, null)).not.toThrow()
        expect(() => buangSemuaDraf()).not.toThrow()
        expect(bacaDraf(7)).toBeNull()
    })

    it('penyimpanan penuh tetap menyelamatkan tulisannya tanpa gambar', () => {
        localStorage.batas = 300

        simpanDraf(7, soal)

        expect(bacaDraf(7)).toEqual({ ...soal, gambar: null, gambar_pilihan: null })
    })

    // Gambar pilihan, 19 November 2026, ikut dibuang kalau penyimpanan penuh.
    it('penyimpanan penuh ikut membuang gambar pilihan', () => {
        localStorage.batas = 300

        simpanDraf(7, { ...soal, gambar: null, gambar_pilihan: ['data:image/webp;base64,' + 'B'.repeat(400), null] })

        expect(bacaDraf(7).gambar_pilihan).toBeNull()
        expect(bacaDraf(7).pilihan).toEqual(['Jakarta', 'Bandung'])
    })

    it('Keluar hanya membuang draf soal', () => {
        localStorage.setItem('papan-rumus', '1')
        localStorage.setItem('bilah-tertutup', '0')
        simpanDraf(7, soal)
        simpanDraf(9, soal)

        buangSemuaDraf()

        expect(Object.keys(localStorage.isi)).toEqual(['papan-rumus', 'bilah-tertutup'])
    })

    it('gambar kembali jadi berkas yang sama', async () => {
        const asli = new Uint8Array([82, 73, 70, 70, 0, 255, 17])
        const url = 'data:image/webp;base64,' + btoa(String.fromCharCode(...asli))

        const berkas = dariDataUrl(url)

        expect(berkas.type).toBe('image/webp')
        expect(berkas.name).toBe('gambar.webp')
        expect(new Uint8Array(await berkas.arrayBuffer())).toEqual(asli)
    })
})
