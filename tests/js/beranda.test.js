import { describe, expect, it } from 'vitest'
import { busur, perJenis, perJenjang, perStatus, saringPaket } from '../../resources/js/beranda.js'

// Grafik ringkasan beranda operator, 19 November 2026. Tiap grafik menyaring
// tabel Semua paket, jadi penyaring dan hitungannya wajib sama.
const PAKET = [
    { id: 1, status: 'draf', dikembalikan: false, jenis_ujian: 'UTS', tingkat_angka: 10, jenjang: 'Kelas X', jumlah_soal: 25, target: 20 },
    { id: 2, status: 'draf', dikembalikan: true, jenis_ujian: 'UAS', tingkat_angka: 10, jenjang: 'Kelas X', jumlah_soal: 5, target: 30 },
    { id: 3, status: 'diajukan', dikembalikan: false, jenis_ujian: 'UAS', tingkat_angka: 11, jenjang: 'Kelas XI', jumlah_soal: 30, target: 30 },
    { id: 4, status: 'terkunci', dikembalikan: false, jenis_ujian: 'UAS', tingkat_angka: null, jenjang: null, jumlah_soal: 10, target: null },
]

describe('grafik ringkasan beranda operator', () => {
    it('memisahkan paket dikembalikan dari draf', () => {
        expect(perStatus(PAKET).map((satu) => [satu.kunci, satu.jumlah])).toEqual([
            ['draf', 1], ['dikembalikan', 1], ['diajukan', 1], ['terkunci', 1], ['selesai', 0],
        ])
    })

    // Sama dengan ringkasan beranda: kelebihan soal tidak menutupi paket lain.
    it('soal per jenjang hanya paket bertarget dan tanpa kelebihan', () => {
        expect(perJenjang(PAKET)).toEqual([
            { kunci: 10, nama: 'Kelas X', terkumpul: 25, target: 50 },
            { kunci: 11, nama: 'Kelas XI', terkumpul: 30, target: 30 },
        ])
    })

    it('soal per jenis ujian berurutan UTS lalu UAS', () => {
        expect(perJenis(PAKET, (jenis) => 'P' + jenis).map((satu) => [satu.nama, satu.terkumpul, satu.target])).toEqual([
            ['PUTS', 20, 20],
            ['PUAS', 35, 60],
        ])
    })

    it('klik grafik menyaring tabel menurut status, jenjang, atau jenis ujian', () => {
        expect(saringPaket(PAKET, null)).toHaveLength(4)
        expect(saringPaket(PAKET, { jenis: 'status', kunci: 'dikembalikan' }).map((p) => p.id)).toEqual([2])
        expect(saringPaket(PAKET, { jenis: 'status', kunci: 'draf' }).map((p) => p.id)).toEqual([1])
        expect(saringPaket(PAKET, { jenis: 'jenjang', kunci: 10 }).map((p) => p.id)).toEqual([1, 2])
        expect(saringPaket(PAKET, { jenis: 'ujian', kunci: 'UAS' }).map((p) => p.id)).toEqual([2, 3, 4])
    })

    it('busur setengah lingkaran dari atas ke bawah', () => {
        expect(busur(50, 50, 40, 0, Math.PI)).toBe('M 50.00 10.00 A 40 40 0 0 1 50.00 90.00')
    })
})
