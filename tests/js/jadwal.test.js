import { describe, expect, it } from 'vitest'
import { bagiKelas, jamBerikutnya } from '../../resources/js/jadwal.js'

// Siswa satu paket dibagi ke beberapa sesi di ruang yang sama, keputusan
// pemilik produk 16 November 2026.
describe('jam mulai sesi berikutnya', () => {
    it('jam selesai sesi sebelumnya ditambah jeda 30 menit', () => {
        expect(jamBerikutnya('2026-12-01T07:30', 90)).toBe('2026-12-01T09:30')
    })

    it('lewat tengah malam pindah ke hari berikutnya', () => {
        expect(jamBerikutnya('2026-12-31T22:30', 90)).toBe('2027-01-01T00:30')
    })

    it('isian yang belum lengkap tidak menghasilkan jam', () => {
        expect(jamBerikutnya('', 90)).toBe('')
    })
})

// Kelas utuh tidak pernah dipotong, pilihan pemilik produk. Kelas terbesar
// ditaruh lebih dulu di sesi yang paling sepi, supaya jumlahnya seimbang.
describe('bagi kelas ke beberapa sesi', () => {
    it('satu sesi berarti semua kelas di sesi pertama', () => {
        expect(bagiKelas([{ id: 1, jumlah: 30 }, { id: 2, jumlah: 20 }], 1)).toEqual({ 1: 0, 2: 0 })
    })

    it('dua sesi menyeimbangkan jumlah siswa', () => {
        const kelas = [{ id: 1, jumlah: 30 }, { id: 2, jumlah: 20 }, { id: 3, jumlah: 15 }]

        expect(bagiKelas(kelas, 2)).toEqual({ 1: 0, 2: 1, 3: 1 })
    })

    it('sesi lebih banyak dari kelas membiarkan sesi terakhir kosong', () => {
        expect(bagiKelas([{ id: 1, jumlah: 10 }], 3)).toEqual({ 1: 0 })
    })
})
