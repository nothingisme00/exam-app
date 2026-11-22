import { beforeEach, describe, expect, it } from 'vitest'
import { belumDilihat, tandaiDilihat } from '../../resources/js/dikembalikan.js'

// Pop up paket dikembalikan muncul sekali per pengembalian di perangkat ini.
describe('pop up paket dikembalikan', () => {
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

    const uas = { id: 4, kunci: '4:100' }
    const uts = { id: 7, kunci: '7:200' }

    it('berurutan, sekali per paket', () => {
        expect(belumDilihat([uas, uts])).toBe(uas)

        tandaiDilihat(uas, [uas, uts])
        expect(belumDilihat([uas, uts])).toBe(uts)

        tandaiDilihat(uts, [uas, uts])
        expect(belumDilihat([uas, uts])).toBeNull()
    })

    // Kuncinya memuat jam pengembalian, jadi pengembalian kedua muncul lagi.
    it('pengembalian kedua untuk paket yang sama muncul lagi', () => {
        tandaiDilihat(uas, [uas])

        expect(belumDilihat([{ id: 4, kunci: '4:300' }])).toEqual({ id: 4, kunci: '4:300' })
    })

    it('paket yang sudah tidak dikembalikan dibuang dari ingatan', () => {
        tandaiDilihat(uas, [uas])
        tandaiDilihat(uts, [uts])

        expect(JSON.parse(localStorage.getItem('paket-dikembalikan-dilihat'))).toEqual(['7:200'])
    })

    it('penyimpanan yang ditolak tidak menghentikan halaman', () => {
        globalThis.localStorage = { getItem: () => { throw new Error('ditolak') }, setItem: () => { throw new Error('ditolak') } }

        expect(belumDilihat([uas])).toBe(uas)
        expect(() => tandaiDilihat(uas, [uas])).not.toThrow()
    })
})
