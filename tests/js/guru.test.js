import { describe, expect, it } from 'vitest'
import { pilihanMapel, saring } from '../../resources/js/guru.js'

// Tabel guru di menu Guru milik operator.
const GURU = [
    { nama: 'Budi Santoso', identitas: 'hkrt48297', aktif: true, mapel: ['Matematika', 'Fisika'], wali: ['XII DKV 1'] },
    { nama: 'Ani Lestari', identitas: 'pqmn23456', aktif: true, mapel: ['Bahasa Indonesia'], wali: [] },
    { nama: 'Candra', identitas: 'wxyz34567', aktif: false, mapel: [], wali: [] },
]

const nama = (daftar) => daftar.map((satu) => satu.nama)

describe('menyaring tabel guru', () => {
    it('tanpa penyaring semuanya ikut', () => {
        expect(saring(GURU)).toHaveLength(3)
    })

    it('wali kelas dan bukan wali kelas', () => {
        expect(nama(saring(GURU, { wali: 'ya' }))).toEqual(['Budi Santoso'])
        expect(nama(saring(GURU, { wali: 'bukan' }))).toEqual(['Ani Lestari', 'Candra'])
    })

    it('mata pelajaran', () => {
        expect(nama(saring(GURU, { mapel: 'Fisika' }))).toEqual(['Budi Santoso'])
    })

    it('status akun', () => {
        expect(nama(saring(GURU, { status: 'aktif' }))).toEqual(['Budi Santoso', 'Ani Lestari'])
        expect(nama(saring(GURU, { status: 'tidak' }))).toEqual(['Candra'])
    })

    it('cari nama atau username tanpa peduli huruf besar', () => {
        expect(nama(saring(GURU, { cari: '  ANI ' }))).toEqual(['Ani Lestari'])
        expect(nama(saring(GURU, { cari: 'wxyz' }))).toEqual(['Candra'])
    })

    it('penyaring bisa digabung', () => {
        expect(saring(GURU, { wali: 'bukan', status: 'aktif', mapel: 'Fisika' })).toEqual([])
        expect(nama(saring(GURU, { wali: 'bukan', status: 'aktif' }))).toEqual(['Ani Lestari'])
    })
})

describe('pilihan mapel', () => {
    it('hanya mapel yang muncul, tanpa kembar, urut abjad', () => {
        expect(pilihanMapel([...GURU, { ...GURU[0], nama: 'Dewi' }])).toEqual(['Bahasa Indonesia', 'Fisika', 'Matematika'])
    })
})
