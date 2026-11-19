import { beforeEach, describe, expect, it } from 'vitest'
import { JEDA_PERIKSA_DETIK, bacaDitutup, perluTampil, tandaiDitutup } from '../../resources/js/pembaruan.js'

// Kartu Ada yang baru, 19 November 2026. Ditutup sekali per perangkat, lalu
// tidak muncul lagi sampai ada pembaruan baru.
describe('kartu pembaruan', () => {
    beforeEach(() => {
        globalThis.localStorage = {
            isi: {},
            getItem(kunci) {
                return this.isi[kunci] ?? null
            },
            setItem(kunci, nilai) {
                this.isi[kunci] = String(nilai)
            },
        }
    })

    it('tampil sampai ditutup, lalu tampil lagi untuk pembaruan baru', () => {
        expect(perluTampil({ id: '2026-11-19' })).toBe(true)

        tandaiDitutup('2026-11-19')

        expect(perluTampil({ id: '2026-11-19' })).toBe(false)
        expect(perluTampil({ id: '2026-11-25' })).toBe(true)
    })

    it('tidak tampil tanpa pembaruan', () => {
        expect(perluTampil(null)).toBe(false)
        expect(perluTampil(undefined)).toBe(false)
    })

    // Jendela penyamaran bisa menolak penyimpanan. Halamannya tidak boleh
    // berhenti, paling jauh kartunya muncul lagi.
    it('penyimpanan yang menolak tidak menghentikan halaman', () => {
        globalThis.localStorage = {
            getItem() {
                throw new Error('ditolak')
            },
            setItem() {
                throw new Error('ditolak')
            },
        }

        expect(() => tandaiDitutup('2026-11-19')).not.toThrow()
        expect(bacaDitutup()).toBeNull()
        expect(perluTampil({ id: '2026-11-19' })).toBe(true)
    })
})

// Diperiksa tiap menit, pilihan pemilik produk, supaya kartu wajib muncul
// cepat tanpa pindah halaman.
it('memeriksa tiap satu menit', () => {
    expect(JEDA_PERIKSA_DETIK).toBe(60)
})
