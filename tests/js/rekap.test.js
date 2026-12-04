import { describe, expect, it } from 'vitest'
import { kelompokRekap, rataRata } from '../../resources/js/rekap.js'

// Rekap nilai guru per jenjang dan kelas, 4 Desember 2026.
const siswa = (nama, kelas, tingkat, absen, nilai = 80) => ({
    nama,
    kelas: kelas ?? '',
    kelas_id: kelas ? kelas.length + kelas.charCodeAt(kelas.length - 1) : null,
    tingkat,
    jenjang: tingkat ? 'Kelas ' + { 10: 'X', 11: 'XI', 12: 'XII' }[tingkat] : null,
    absen,
    nilai,
})

describe('kelompokRekap', () => {
    it('mengurutkan jenjang dari yang terkecil dan Lainnya paling akhir', () => {
        const hasil = kelompokRekap([
            siswa('Ani', 'XII DKV 1', 12, 1),
            siswa('Budi', null, null, null),
            siswa('Citra', 'X DKV', 10, 1),
        ])

        expect(hasil.map((satu) => satu.nama)).toEqual(['Kelas X', 'Kelas XII', 'Lainnya'])
    })

    it('mengurutkan kelas bernomor sebagai angka dan Tanpa kelas paling akhir', () => {
        const hasil = kelompokRekap([
            { ...siswa('Ani', 'X TLM 10', 10, 1), kelas_id: 1 },
            { ...siswa('Budi', 'X TLM 2', 10, 1), kelas_id: 2 },
            { ...siswa('Dodi', null, 10, null), kelas_id: null },
        ])

        expect(hasil[0].kelas.map((satu) => satu.nama)).toEqual(['X TLM 2', 'X TLM 10', 'Tanpa kelas'])
    })

    it('mengurutkan siswa menurut absen lalu nama', () => {
        const [jenjang] = kelompokRekap([
            siswa('Zaki', 'X DKV', 10, 1),
            siswa('Ani', 'X DKV', 10, 3),
            siswa('Budi', 'X DKV', 10, null),
            siswa('Agus', 'X DKV', 10, null),
        ])

        expect(jenjang.kelas[0].siswa.map((satu) => satu.nama)).toEqual(['Zaki', 'Ani', 'Agus', 'Budi'])
    })

    it('menghitung jumlah, yang sudah dinilai, dan rata rata per kelas', () => {
        const [jenjang] = kelompokRekap([
            siswa('Ani', 'X DKV', 10, 1, 80),
            siswa('Budi', 'X DKV', 10, 2, null),
            siswa('Citra', 'X DKV', 10, 3, 65),
        ])

        expect(jenjang.jumlah).toBe(3)
        expect(jenjang.kelas[0]).toMatchObject({ jumlah: 3, sudah_dinilai: 2, rata_rata: 72.5 })
    })
})

describe('rataRata', () => {
    it('melewati nilai kosong dan kosong kalau belum ada nilai', () => {
        expect(rataRata([{ nilai: 70 }, { nilai: null }, { nilai: 75.5 }])).toBe(72.75)
        expect(rataRata([{ nilai: null }])).toBeNull()
    })
})
