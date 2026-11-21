import { describe, expect, it } from 'vitest'
import { bagiKelas, jamBerikutnya, susunJadwal } from '../../resources/js/jadwal.js'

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

// Ruang per kelas sejak 21 November 2026, keputusan pemilik produk: siswa
// kebanyakan ujian di kelasnya sendiri, kadang dua kelas kecil digabung.
// Satu butir kiriman berarti satu ruang pada satu jam.
describe('susun jadwal per ruang', () => {
    const kelas = [
        { id: 1, nama: 'XI DKV', siswa: [{ id: 11 }, { id: 12 }] },
        { id: 2, nama: 'XI LAYKES A', siswa: [{ id: 21 }] },
        { id: 3, nama: 'XI LAYKES B', siswa: [{ id: 31 }] },
    ]
    const semua = [11, 12, 21, 31]

    it('tiap kelas di ruangnya sendiri', () => {
        const hasil = susunJadwal({
            kelas,
            siswaId: semua,
            ruang: { 1: 'XI DKV', 2: 'XI LAYKES A', 3: 'XI LAYKES B' },
            sesiKelas: {},
            jam: ['2026-12-01T07:30'],
        })

        expect(hasil).toEqual([
            { ruangan: 'XI DKV', jadwal_mulai: '2026-12-01T07:30', siswa_id: [11, 12], kelas: ['XI DKV'] },
            { ruangan: 'XI LAYKES A', jadwal_mulai: '2026-12-01T07:30', siswa_id: [21], kelas: ['XI LAYKES A'] },
            { ruangan: 'XI LAYKES B', jadwal_mulai: '2026-12-01T07:30', siswa_id: [31], kelas: ['XI LAYKES B'] },
        ])
    })

    it('dua kelas dengan ruang sama di jam sama jadi satu ruang', () => {
        const hasil = susunJadwal({
            kelas,
            siswaId: semua,
            ruang: { 1: 'XI DKV', 2: 'XI LAYKES', 3: '  XI   LAYKES ' },
            sesiKelas: {},
            jam: ['2026-12-01T07:30'],
        })

        expect(hasil.map((satu) => [satu.ruangan, satu.siswa_id])).toEqual([
            ['XI DKV', [11, 12]],
            ['XI LAYKES', [21, 31]],
        ])
        expect(hasil[1].kelas).toEqual(['XI LAYKES A', 'XI LAYKES B'])
    })

    it('ruang sama di sesi berbeda tetap dua jadwal', () => {
        const hasil = susunJadwal({
            kelas,
            siswaId: semua,
            ruang: { 1: 'Lab 1', 2: 'Lab 1', 3: 'Lab 1' },
            sesiKelas: { 1: 0, 2: 1, 3: 1 },
            jam: ['2026-12-01T07:30', '2026-12-01T09:30'],
        })

        expect(hasil.map((satu) => [satu.jadwal_mulai, satu.siswa_id])).toEqual([
            ['2026-12-01T07:30', [11, 12]],
            ['2026-12-01T09:30', [21, 31]],
        ])
    })

    it('kelas tanpa siswa tercentang dilewati', () => {
        const hasil = susunJadwal({
            kelas,
            siswaId: [12, 21],
            ruang: { 1: 'XI DKV', 2: 'XI LAYKES A', 3: 'XI LAYKES B' },
            sesiKelas: {},
            jam: ['2026-12-01T07:30'],
        })

        expect(hasil.map((satu) => [satu.ruangan, satu.siswa_id])).toEqual([
            ['XI DKV', [12]],
            ['XI LAYKES A', [21]],
        ])
    })

    it('ruang yang belum ditulis tetap dikirim kosong', () => {
        const hasil = susunJadwal({
            kelas: [kelas[0]],
            siswaId: semua,
            ruang: {},
            sesiKelas: {},
            jam: ['2026-12-01T07:30'],
        })

        expect(hasil[0].ruangan).toBe('')
    })
})
