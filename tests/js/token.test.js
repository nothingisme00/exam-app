import { describe, expect, it } from 'vitest'
import { teksToken } from '../../resources/js/token.js'

// Salin semua token di beranda Pengawasan untuk grup WA guru, sekolah yang
// mematikan mode pengawas, 27 November 2026.
describe('teks salin semua token', () => {
    const ruang = (ruangan, nomor, mulai, token, lain = {}) => ({
        ruangan, nomor_sesi: nomor, mulai, token, status: 'berjalan', waktu_habis: false, ...lain,
    })

    it('dikelompokkan per sesi lalu urut nama ruang', () => {
        const teks = teksToken([
            ruang('XI DKV', 2, '10:00', '774102'),
            ruang('X TKJ 10', 1, '07:30', '109283'),
            ruang('X TKJ 2', 1, '07:30', '482913'),
        ], 'Jumat, 27 November 2026')

        expect(teks).toBe([
            'Token ujian Jumat, 27 November 2026',
            '',
            'Sesi 1 · 07:30',
            'X TKJ 2: 482913',
            'X TKJ 10: 109283',
            '',
            'Sesi 2 · 10:00',
            'XI DKV: 774102',
        ].join('\n'))
    })

    it('hanya ruang yang berjalan, belum waktu habis, dan bukan ulangan harian', () => {
        const teks = teksToken([
            ruang('X DKV', 1, '07:30', '482913'),
            ruang('X TKJ', 1, '07:30', null, { status: 'terjadwal' }),
            ruang('X SPA', 1, '07:30', '135790', { waktu_habis: true }),
            ruang('X TLM', 1, '07:30', null, { status: 'ditutup' }),
            ruang('XII DKV 1', null, '08:00', '246801'),
        ], 'Jumat, 27 November 2026')

        expect(teks).toContain('X DKV: 482913')
        expect(teks).not.toContain('X TKJ')
        expect(teks).not.toContain('X SPA')
        expect(teks).not.toContain('X TLM')
        expect(teks).not.toContain('XII DKV 1')
    })

    it('kosong kalau belum ada token yang terbit', () => {
        expect(teksToken([ruang('X DKV', 1, '07:30', null, { status: 'terjadwal' })], 'Jumat')).toBeNull()
        expect(teksToken([], 'Jumat')).toBeNull()
    })

    it('tidak mengubah urutan daftar milik halaman', () => {
        const daftar = [ruang('X TKJ', 1, '07:30', '1'), ruang('X DKV', 1, '07:30', '2')]

        teksToken(daftar, 'Jumat')

        expect(daftar.map((satu) => satu.ruangan)).toEqual(['X TKJ', 'X DKV'])
    })
})
