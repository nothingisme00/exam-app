import { beforeEach, describe, expect, it } from 'vitest'
import { bacaBilahTertutup, bacaKelompokBuka, bacaPil, simpanBilahTertutup, simpanKelompokBuka, simpanPil } from '../../resources/js/bilah.js'

// Keadaan bilah samping diingat per perangkat. Tanpa ini bilahnya terbuka
// lagi setiap kali orang berpindah halaman, dan menutupnya jadi sia sia.
describe('ingatan bilah samping', () => {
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

    it('mengingat bilah yang ditutup', () => {
        simpanBilahTertutup(true)

        expect(bacaBilahTertutup()).toBe(true)
    })

    // Bilah yang terbuka di HP menutupi seluruh halaman, jadi orang yang
    // baru pertama masuk dari HP mulai dengan bilah tertutup.
    it('belum pernah disimpan berarti terbuka di layar lebar dan tertutup di HP', () => {
        expect(bacaBilahTertutup(true)).toBe(false)
        expect(bacaBilahTertutup(false)).toBe(true)
    })

    // Sesudah orang memilih, pilihannya yang dipakai di ukuran layar apapun.
    it('pilihan yang tersimpan menang atas ukuran layar', () => {
        simpanBilahTertutup(false)
        expect(bacaBilahTertutup(false)).toBe(false)

        simpanBilahTertutup(true)
        expect(bacaBilahTertutup(true)).toBe(true)
    })

    // Penyimpanan browser bisa ditolak di jendela penyamaran. Gagal mengingat
    // tidak boleh membuat halaman berhenti.
    it('penyimpanan yang ditolak tidak melempar galat', () => {
        globalThis.localStorage = {
            getItem() {
                throw new Error('ditolak')
            },
            setItem() {
                throw new Error('ditolak')
            },
        }

        expect(() => simpanBilahTertutup(true)).not.toThrow()
        expect(bacaBilahTertutup(true)).toBe(false)
        expect(bacaBilahTertutup(false)).toBe(true)
    })
})

// Pil butir aktif meluncur dari menu lama ke menu baru. Letak lamanya harus
// diingat, karena tiap halaman memasang ulang bilahnya.
describe('ingatan letak pil bilah samping', () => {
    beforeEach(() => {
        globalThis.sessionStorage = {
            isi: {},
            getItem(kunci) {
                return this.isi[kunci] ?? null
            },
            setItem(kunci, nilai) {
                this.isi[kunci] = String(nilai)
            },
        }
    })

    it('mengingat letak pil terakhir', () => {
        simpanPil(132)

        expect(bacaPil()).toBe(132)
    })

    it('belum pernah disimpan berarti tidak ada letak lama', () => {
        expect(bacaPil()).toBe(null)
    })

    it('penyimpanan yang ditolak tidak melempar galat', () => {
        globalThis.sessionStorage = {
            getItem() {
                throw new Error('ditolak')
            },
            setItem() {
                throw new Error('ditolak')
            },
        }

        expect(() => simpanPil(132)).not.toThrow()
        expect(bacaPil()).toBe(null)
    })
})

// Kelompok menu yang dilipat diingat per perangkat, 3 Desember 2026.
describe('ingatan kelompok menu', () => {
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

    it('mengingat kelompok yang dibuka dan dilipat', () => {
        expect(bacaKelompokBuka()).toEqual({})

        simpanKelompokBuka({ 'Data induk': true, Lainnya: false })

        expect(bacaKelompokBuka()).toEqual({ 'Data induk': true, Lainnya: false })
    })

    it('isi yang rusak dianggap belum pernah dipilih', () => {
        localStorage.setItem('bilah-kelompok', '[1,2')
        expect(bacaKelompokBuka()).toEqual({})

        localStorage.setItem('bilah-kelompok', '[1,2]')
        expect(bacaKelompokBuka()).toEqual({})
    })

    it('penyimpanan yang ditolak tidak melempar galat', () => {
        globalThis.localStorage = {
            getItem() {
                throw new Error('ditolak')
            },
            setItem() {
                throw new Error('ditolak')
            },
        }

        expect(() => simpanKelompokBuka({ Lainnya: true })).not.toThrow()
        expect(bacaKelompokBuka()).toEqual({})
    })
})
