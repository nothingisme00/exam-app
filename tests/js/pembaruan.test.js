import { beforeEach, describe, expect, it } from 'vitest'
import { HALAMAN_UMUM, JEDA_PERIKSA_DETIK, bacaDitutup, isiKartu, perluTampil, tandaiDitutup } from '../../resources/js/pembaruan.js'

const catatan = { id: '2026-11-19', versi: '1.0', tanggal: '19 November 2026', halaman: [{ ikon: 'gambar', judul: 'Gambar di pilihan', isi: ['Pilihan bisa bergambar'] }] }

// Kartu Ada yang baru, 19 November 2026. Muncul tiap versi baru terpasang,
// dan catatan yang sudah dibaca di perangkat ini tidak diulang.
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

    it('tampil dengan catatannya, lalu tidak tampil lagi sesudah ditutup', () => {
        const pembaruan = { versi: 'a1', catatan }

        expect(perluTampil(pembaruan)).toBe(true)
        expect(isiKartu(pembaruan)).toEqual({ versi: '1.0', tanggal: '19 November 2026', halaman: catatan.halaman })

        tandaiDitutup(pembaruan)

        expect(perluTampil(pembaruan)).toBe(false)
    })

    // Ini yang dulu salah: perubahan tanpa catatan baru tidak pernah dikabarkan.
    it('versi baru tetap tampil walaupun catatannya sama, dengan kalimat umum', () => {
        tandaiDitutup({ versi: 'a1', catatan })
        const baru = { versi: 'b2', dipasang: '21 November 2026', catatan }

        expect(perluTampil(baru)).toBe(true)
        expect(isiKartu(baru)).toEqual({ versi: '1.0', tanggal: '21 November 2026', halaman: [HALAMAN_UMUM] })
    })

    it('catatan baru tampil dengan halamannya', () => {
        tandaiDitutup({ versi: 'a1', catatan })
        const baru = { versi: 'b2', catatan: { ...catatan, id: '2026-11-19-2', halaman: [{ judul: 'Kotak baru', isi: '' }] } }

        expect(isiKartu(baru).halaman).toEqual([{ judul: 'Kotak baru', isi: '' }])
    })

    it('versi baru tanpa catatan sama sekali tampil dengan kalimat umum', () => {
        expect(isiKartu({ versi: 'c3', catatan: null }).halaman).toEqual([HALAMAN_UMUM])
    })

    // Sebelum versi dibaca dari hasil bangun, yang tersimpan hanya id catatan.
    it('isi lama berupa teks dibaca sebagai catatan yang sudah dibaca', () => {
        localStorage.setItem('pembaruan-ditutup', '2026-11-19')

        expect(bacaDitutup()).toEqual({ versi: null, catatan: '2026-11-19' })
        expect(perluTampil({ versi: 'a1', catatan })).toBe(true)
        expect(isiKartu({ versi: 'a1', catatan }).halaman).toEqual([HALAMAN_UMUM])
    })

    it('tidak tampil tanpa pembaruan', () => {
        expect(perluTampil(null)).toBe(false)
        expect(perluTampil({ versi: null })).toBe(false)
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

        expect(() => tandaiDitutup({ versi: 'a1', catatan })).not.toThrow()
        expect(perluTampil({ versi: 'a1', catatan })).toBe(true)
    })

    it('memeriksa tiap satu menit', () => {
        expect(JEDA_PERIKSA_DETIK).toBe(60)
    })
})
