import { describe, expect, it } from 'vitest'
import { bagiKelas, jamBerikutnya, susunJadwal, susunRuang } from '../../resources/js/jadwal.js'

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

// Ruang berisi kelas, pilihan pemilik produk 21 November 2026. Tiap kelas
// duduk di ruang milik satu kelas, bawaannya ruang kelasnya sendiri, dan nama
// ruangnya bisa diganti. Ruang gabungan bernama gabungan sejak 27 November
// 2026.
describe('susun ruang dari kelas', () => {
    const kelas = [
        { id: 1, nama: 'XI DKV', jumlah: 2 },
        { id: 2, nama: 'XI FARMASI A', jumlah: 18 },
        { id: 3, nama: 'XI SPA', jumlah: 4 },
    ]

    it('bawaannya satu ruang per kelas bernama kelasnya', () => {
        expect(susunRuang({ kelas, rumah: {}, nama: {} })).toEqual([
            { id: 1, nama: 'XI DKV', bawaan: 'XI DKV', kelas: [1], jumlah: 2 },
            { id: 2, nama: 'XI FARMASI A', bawaan: 'XI FARMASI A', kelas: [2], jumlah: 18 },
            { id: 3, nama: 'XI SPA', bawaan: 'XI SPA', kelas: [3], jumlah: 4 },
        ])
    })

    it('kelas yang dipindah ikut ruang kelas lain dan ruangnya bernama gabungan', () => {
        expect(susunRuang({ kelas, rumah: { 3: 1 }, nama: {} })).toEqual([
            { id: 1, nama: 'XI DKV + XI SPA', bawaan: 'XI DKV + XI SPA', kelas: [1, 3], jumlah: 6 },
            { id: 2, nama: 'XI FARMASI A', bawaan: 'XI FARMASI A', kelas: [2], jumlah: 18 },
        ])
    })

    // Kelas pemilik ruang di depan, karena itu ruang tempat siswanya duduk.
    it('nama gabungan diawali kelas pemilik ruangnya', () => {
        const ruang = susunRuang({ kelas, rumah: { 1: 3, 2: 3 }, nama: {} })

        expect(ruang.map((satu) => satu.nama)).toEqual(['XI SPA + XI DKV + XI FARMASI A'])
    })

    it('gabungan lebih dari 50 huruf disebut jumlah kelas lainnya', () => {
        const panjang = [
            { id: 1, nama: 'XII FARMASI A', jumlah: 3 },
            { id: 2, nama: 'XII FARMASI B', jumlah: 3 },
            { id: 3, nama: 'XII FARMASI C', jumlah: 3 },
            { id: 4, nama: 'XII FARMASI D', jumlah: 3 },
        ]

        const ruang = susunRuang({ kelas: panjang, rumah: { 2: 1, 3: 1, 4: 1 }, nama: {} })

        expect(ruang.map((satu) => satu.nama)).toEqual(['XII FARMASI A + 3 kelas lain'])
    })

    it('urutan ruang mengikuti letak kelas pemiliknya', () => {
        expect(susunRuang({ kelas, rumah: { 1: 3 }, nama: {} }).map((ruang) => ruang.id)).toEqual([2, 3])
    })

    it('nama ruang yang diganti dipakai, yang kosong kembali ke nama bawaan', () => {
        const ruang = susunRuang({ kelas, rumah: { 3: 2 }, nama: { 1: '  Lab Komputer ', 2: '   ' } })

        expect(ruang.map((satu) => satu.nama)).toEqual(['Lab Komputer', 'XI FARMASI A + XI SPA'])
    })

    it('nama yang diganti menang atas nama gabungan', () => {
        const ruang = susunRuang({ kelas, rumah: { 3: 1 }, nama: { 1: 'Lab Komputer' } })

        expect(ruang[0]).toMatchObject({ nama: 'Lab Komputer', bawaan: 'XI DKV + XI SPA' })
    })

    // Ruang kelas yang pemiliknya pindah tetap ruang itu, jadi namanya nama
    // kelas pemiliknya walaupun yang duduk di sana kelas lain.
    it('kelas tanpa siswa tercentang tidak membuat ruang', () => {
        const sebagian = [{ ...kelas[0], jumlah: 0 }, kelas[1], kelas[2]]

        expect(susunRuang({ kelas: sebagian, rumah: { 3: 1 }, nama: {} })).toEqual([
            { id: 1, nama: 'XI DKV', bawaan: 'XI DKV', kelas: [3], jumlah: 4 },
            { id: 2, nama: 'XI FARMASI A', bawaan: 'XI FARMASI A', kelas: [2], jumlah: 18 },
        ])
    })
})
