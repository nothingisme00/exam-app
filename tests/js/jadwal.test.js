import { describe, expect, it } from 'vitest'
import {
    bagianKelas,
    bagiKelas,
    batasBagian,
    gabungDengan,
    jamBerikutnya,
    jumlahTanpaPengawas,
    kelompokPaket,
    lamaWaktu,
    papanSesi,
    rencanaBagi,
    riwayatBaru,
    ruangLuar,
    ruangPerJenjang,
    susunanDiJam,
    susunanTerakhir,
    susunJadwal,
    susunJadwalHari,
    susunRuang,
    rekapSusulan,
    siswaSusulan,
    lamaSusulan,
    tambahMenit,
    titikMapel,
    tujuanPindah,
    ujianDiSesi,
} from '../../resources/js/jadwal.js'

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

// Satu kelas dibagi ke dua ruang menurut absen, keputusan pemilik produk 27
// November 2026: absen 1 sampai batas di ruang pertama, sisanya ruang kedua.
describe('bagi satu kelas ke dua ruang', () => {
    const siswa = (...urut) => urut.map((angka) => ({ id: 100 + angka, urut: angka }))
    const laykes = { id: 12, nama: 'X LAYKES A', jumlah: 4, siswa: siswa(1, 2, 3, 4) }

    it('kelas yang tidak dibagi tetap satu bagian berkunci nomor kelasnya', () => {
        expect(bagianKelas([laykes], {})).toEqual([
            { id: '12', kelasId: 12, nama: 'X LAYKES A', label: 'X LAYKES A', absen: null, siswa: laykes.siswa },
        ])
    })

    it('absen 1 sampai batas di ruang pertama, sisanya di ruang kedua', () => {
        const [pertama, kedua] = bagianKelas([laykes], { 12: 2 })

        expect(pertama).toMatchObject({ id: '12', kelasId: 12, nama: 'X LAYKES A', label: 'X LAYKES A (1)', absen: '1-2' })
        expect(kedua).toMatchObject({ id: '12:2', kelasId: 12, nama: 'X LAYKES A (2)', label: 'X LAYKES A (2)', absen: '3-4' })
        expect(pertama.siswa.map((satu) => satu.urut)).toEqual([1, 2])
        expect(kedua.siswa.map((satu) => satu.urut)).toEqual([3, 4])
    })

    // Siswa Kristen absen 30 tetap di ruang kedua bersama teman sekelasnya
    // yang ujian Agama Islam di jam yang sama.
    it('siswa paket agama dipilah menurut absen seisi kelas, bukan separuh siswanya', () => {
        const kristen = { id: 12, nama: 'X LAYKES A', jumlah: 36, siswa: siswa(5, 30) }
        const [pertama, kedua] = bagianKelas([kristen], { 12: 18 })

        expect(pertama.siswa.map((satu) => satu.urut)).toEqual([5])
        expect(kedua.siswa.map((satu) => satu.urut)).toEqual([30])
        expect([pertama.absen, kedua.absen]).toEqual(['1-18', '19-36'])
    })

    it('batas kosong berarti separuh, dan batas di luar jangkauan dirapikan', () => {
        const ganjil = { ...laykes, jumlah: 5, siswa: siswa(1, 2, 3, 4, 5) }

        expect(batasBagian(ganjil, '')).toBe(3)
        expect(batasBagian(ganjil, 99)).toBe(4)
        expect(batasBagian(ganjil, -2)).toBe(1)
        expect(batasBagian(ganjil, undefined)).toBeNull()
        expect(bagianKelas([ganjil], { 12: 4 }).map((satu) => satu.absen)).toEqual(['1-4', '5'])
    })

    it('kelas satu siswa tidak bisa dibagi', () => {
        const sendiri = { id: 7, nama: 'X SPA', jumlah: 1, siswa: siswa(1) }

        expect(batasBagian(sendiri, 1)).toBeNull()
        expect(bagianKelas([sendiri], { 7: 1 }).map((satu) => satu.id)).toEqual(['7'])
    })

    it('satu kelas di dua ruang jadi dua jadwal pada jam yang sama', () => {
        const hasil = susunJadwal({
            kelas: bagianKelas([laykes], { 12: 2 }),
            siswaId: [101, 102, 103, 104],
            ruang: { 12: 'X Lay. Kes A', '12:2': 'X Lay. Kes B' },
            sesiKelas: {},
            jam: ['2026-12-01T07:30'],
        })

        expect(hasil.map((satu) => [satu.ruangan, satu.jadwal_mulai, satu.siswa_id])).toEqual([
            ['X Lay. Kes A', '2026-12-01T07:30', [101, 102]],
            ['X Lay. Kes B', '2026-12-01T07:30', [103, 104]],
        ])
    })

    it('bagian kedua mendapat ruangnya sendiri bernama kelasnya dengan (2)', () => {
        const bagian = bagianKelas([laykes], { 12: 2 }).map((satu) => ({ id: satu.id, nama: satu.nama, jumlah: satu.siswa.length }))

        expect(susunRuang({ kelas: bagian, rumah: {}, nama: {} }).map((satu) => [satu.id, satu.nama])).toEqual([
            ['12', 'X LAYKES A'],
            ['12:2', 'X LAYKES A (2)'],
        ])
    })
})

// Susunan ruang dari jadwal terakhir tiap kelas, keputusan pemilik produk 28
// November 2026, supaya kelas yang sudah diatur ruangnya tidak diatur lagi.
describe('susunan ruang dari jadwal terakhir', () => {
    const kelas = (id, nama, jumlah) => ({ id, nama, jumlah, siswa: Array.from({ length: jumlah }, (_, i) => ({ id: id * 100 + i + 1, urut: i + 1 })) })
    const ruangSiswa = (k, dari, sampai, ruang) => Object.fromEntries(k.siswa.filter((s) => s.urut >= dari && s.urut <= sampai).map((s) => [s.id, ruang]))

    it('kelas utuh kembali ke ruang terakhirnya beserta namanya', () => {
        const a = kelas(1, 'X DKV', 4)

        expect(susunanTerakhir([a], ruangSiswa(a, 1, 4, 'Lab 1'))).toEqual({ rumah: { 1: '1' }, nama: { 1: 'Lab 1' }, batas: {} })
    })

    it('kelas yang dibagi dua ruang tetap dibagi di absen yang sama', () => {
        const a = kelas(12, 'X LAYKES A', 6)
        const ruang = { ...ruangSiswa(a, 1, 3, 'X LAYKES A'), ...ruangSiswa(a, 4, 6, 'X LAYKES B') }

        expect(susunanTerakhir([a], ruang)).toEqual({
            rumah: { 12: '12', '12:2': '12:2' },
            nama: { '12:2': 'X LAYKES B' },
            batas: { 12: 3 },
        })
    })

    // Audit 29 November 2026: siswa yang duduk di ruang lain tanpa urutan absen,
    // misalnya diatur sendiri di rincian jadwal, tidak membagi kelasnya.
    it('siswa yang tercecer di ruang lain tidak membagi kelasnya', () => {
        const a = kelas(1, 'X DKV', 6)
        const ruang = { ...ruangSiswa(a, 1, 6, 'X DKV'), ...ruangSiswa(a, 3, 3, 'Lab 1') }

        expect(susunanTerakhir([a], ruang)).toEqual({ rumah: { 1: '1' }, nama: {}, batas: {} })
    })

    it('kelas yang tercecer duduk di ruang yang paling banyak siswanya', () => {
        const a = kelas(1, 'X DKV', 6)
        const ruang = { ...ruangSiswa(a, 1, 6, 'Lab 2'), ...ruangSiswa(a, 2, 2, 'X DKV'), ...ruangSiswa(a, 5, 5, 'X DKV') }

        expect(susunanTerakhir([a], ruang)).toEqual({ rumah: { 1: '1' }, nama: { 1: 'Lab 2' }, batas: {} })
    })

    // X SPA duduk di ruang X DKV kemarin. Pemilik ruangnya kelas bernama sama,
    // dan nama gabungan tidak dicatat sebagai nama yang diganti.
    it('kelas yang seruang tergabung lagi dengan pemilik bernama kelas itu', () => {
        const spa = kelas(2, 'X SPA', 2)
        const dkv = kelas(3, 'X DKV', 2)
        const ruang = { ...ruangSiswa(spa, 1, 2, 'X DKV + X SPA'), ...ruangSiswa(dkv, 1, 2, 'X DKV + X SPA') }

        expect(susunanTerakhir([spa, dkv], ruang)).toEqual({ rumah: { 2: '2', 3: '2' }, nama: { 2: 'X DKV + X SPA' }, batas: {} })
        expect(susunanTerakhir([spa, dkv], { ...ruangSiswa(spa, 1, 2, 'X DKV'), ...ruangSiswa(dkv, 1, 2, 'X DKV') }))
            .toEqual({ rumah: { 2: '3', 3: '3' }, nama: {}, batas: {} })
    })

    // Paket Agama Kristen tanpa siswa X DKV: X SPA tetap di ruang X DKV.
    it('pemilik ruang yang tidak ikut paket tidak memindahkan teman seruangnya', () => {
        const spa = kelas(2, 'X SPA', 2)

        expect(susunanTerakhir([spa], ruangSiswa(spa, 1, 2, 'X DKV'))).toEqual({ rumah: { 2: '2' }, nama: { 2: 'X DKV' }, batas: {} })
    })

    it('kelas tanpa riwayat jadwal memakai ruangnya sendiri', () => {
        expect(susunanTerakhir([kelas(5, 'XI TLM', 3)], {})).toEqual({ rumah: {}, nama: {}, batas: {} })
    })
})

// Satu ruang berisi dua jenjang yang duduk berselang, keputusan pemilik produk
// 28 November 2026. Ruang jenjang lain disimpan di rumah sebagai ruang:<nama>.
describe('ruang di luar paket', () => {
    const kelas = [
        { id: '12', nama: 'X DKV (1)', jumlah: 15 },
        { id: '12:2', nama: 'X DKV (2)', jumlah: 15 },
        { id: '13', nama: 'X TLM', jumlah: 20 },
    ]

    it('bernama aslinya, nama ganti diabaikan, dan paling akhir', () => {
        const ruang = susunRuang({ kelas, rumah: { '12:2': 'ruang:XI DKV', 13: 'ruang:XI DKV' }, nama: { 'ruang:XI DKV': 'Lab 1' } })

        expect(ruang).toEqual([
            { id: '12', nama: 'X DKV (1)', bawaan: 'X DKV (1)', kelas: ['12'], jumlah: 15 },
            { id: 'ruang:XI DKV', nama: 'XI DKV', bawaan: 'XI DKV', kelas: ['12:2', '13'], jumlah: 35, luar: true },
        ])
    })

    it('dikirim dengan nama aslinya supaya server menumpang jadwal yang ada', () => {
        const hasil = susunJadwal({
            kelas: [
                { nama: 'X DKV (1)', id: '12', siswa: [{ id: 1 }] },
                { nama: 'X DKV (2)', id: '12:2', siswa: [{ id: 2 }] },
            ],
            siswaId: [1, 2],
            ruang: { 12: 'X DKV', '12:2': 'XI DKV' },
            sesiKelas: {},
            jam: ['2026-12-07T07:30'],
        })

        expect(hasil.map((satu) => [satu.ruangan, satu.siswa_id])).toEqual([['X DKV', [1]], ['XI DKV', [2]]])
    })

    const ada = [
        { ruangan: 'X DKV', mulai: '2026-12-07T07:30', siswa: 15, mapel: ['Matematika'] },
        { ruangan: 'Lab Komputer', mulai: '2026-12-07T07:30', siswa: 20, mapel: ['Matematika', 'Agama Kristen'] },
        { ruangan: 'X TLM', mulai: '2026-12-07T10:00', siswa: 25, mapel: ['Matematika'] },
    ]
    const kelasLain = [{ nama: 'X DKV', tingkat: 10 }, { nama: 'X TLM', tingkat: 10 }, { nama: 'XII DKV', tingkat: 12 }]

    it('menawarkan ruang yang sudah dijadwalkan di jam itu lalu ruang kelas lain tanpa nama ganda', () => {
        expect(ruangLuar({ ada, kelasLain, jam: '2026-12-07T07:30', sendiri: ['XI DKV', 'Lab Komputer'] })).toEqual({
            dijadwalkan: [{ id: 'ruang:X DKV', nama: 'X DKV' }],
            kelas: [{ id: 'ruang:X TLM', nama: 'X TLM', tingkat: 10 }, { id: 'ruang:XII DKV', nama: 'XII DKV', tingkat: 12 }],
        })
    })


    it('ruang kelas lain dipilah per jenjang, tanpa jenjang di Lainnya paling akhir', () => {
        const lain = [
            { id: 'ruang:XI DKV', nama: 'XI DKV', tingkat: 11 },
            { id: 'ruang:Aula', nama: 'Aula', tingkat: null },
            { id: 'ruang:X TLM', nama: 'X TLM', tingkat: 10 },
            { id: 'ruang:XI SPA', nama: 'XI SPA', tingkat: 11 },
        ]

        expect(ruangPerJenjang(lain).map((satu) => [satu.nama, satu.ruang.map((ruang) => ruang.nama)])).toEqual([
            ['X', ['X TLM']],
            ['XI', ['XI DKV', 'XI SPA']],
            ['Lainnya', ['Aula']],
        ])
    })
    it('papan satu sesi: ruang terisi, ruang kosong, dan jadwal yang ada', () => {
        const bagian = [
            { id: '12', nama: 'X DKV', label: 'X DKV (1)', jumlah: 15 },
            { id: '12:2', nama: 'X DKV (2)', label: 'X DKV (2)', jumlah: 15 },
            { id: '13', nama: 'X TLM', label: 'X TLM', jumlah: 20 },
            { id: '14', nama: 'X SPA', label: 'X SPA', jumlah: 10 },
        ]
        const papan = papanSesi({
            bagian,
            rumah: { '12:2': 'ruang:XI DKV', 13: 'ruang:Lab Komputer', 14: '12' },
            nama: { 14: 'Ruang Seni' },
            sesiKelas: {},
            sesi: 0,
            ada,
            jam: '2026-12-07T07:30',
            kelasLain,
        })

        expect(papan.terisi.map((satu) => [satu.nama, satu.kartu.map((kartu) => kartu.label), satu.gabung])).toEqual([
            ['X DKV + X SPA', ['X DKV (1)', 'X SPA'], null],
            ['XI DKV', ['X DKV (2)'], null],
            ['Lab Komputer', ['X TLM'], '20 siswa Matematika, Agama Kristen'],
        ])
        // Nama ganti ruang kosong tetap dipakai.
        expect(papan.kosong).toEqual([{ id: '12:2', nama: 'X DKV (2)' }, { id: '13', nama: 'X TLM' }, { id: '14', nama: 'Ruang Seni' }])
        // Jadwal X DKV yang ada bernama lain dari ruang gabungan paket ini,
        // jadi ditawarkan. Lab Komputer sudah terisi, jadi tidak diulang.
        expect(papan.dijadwalkan).toEqual([{ id: 'ruang:X DKV', nama: 'X DKV', isi: '15 siswa Matematika' }])
        // X DKV dan X TLM sudah ada di atas, jadi tidak diulang.
        expect(papan.lain).toEqual([{ id: 'ruang:XII DKV', nama: 'XII DKV', tingkat: 12 }])
        expect(papan.belum).toEqual([])

        const tujuan = tujuanPindah(papan)

        expect(tujuan.ujian.map((satu) => [satu.nama, satu.kelas, satu.isi])).toEqual([
            ['X DKV + X SPA', ['12', '14'], '25 siswa'],
            ['XI DKV', ['12:2'], '15 siswa'],
            ['Lab Komputer', ['13'], '20 siswa'],
            ['X DKV (2)', [], 'Kosong'],
            ['X TLM', [], 'Kosong'],
            ['Ruang Seni', [], 'Kosong'],
        ])
        expect(tujuan.dijadwalkan).toEqual([{ id: 'ruang:X DKV', nama: 'X DKV', kelas: [], isi: '15 siswa Matematika' }])
        expect(tujuan.jenjang.map((satu) => [satu.nama, satu.ruang.map((ruang) => ruang.id)])).toEqual([['XII', ['ruang:XII DKV']]])
    })

    // x di pil kelas menulis null, dan kelas itu tertulis Belum dapat ruang.
    it('kelas yang dikeluarkan belum dapat ruang dan tidak membuat ruang', () => {
        const bagian = [
            { id: '1', nama: 'X DKV', label: 'X DKV', jumlah: 30 },
            { id: '2', nama: 'X TLM', label: 'X TLM', jumlah: 25 },
        ]
        const papan = papanSesi({ bagian, rumah: { 2: null }, nama: {}, sesiKelas: {}, sesi: 0, ada: [], jam: '2026-12-07T07:30' })

        expect(papan.belum.map((satu) => satu.label)).toEqual(['X TLM'])
        expect(papan.terisi.map((satu) => satu.nama)).toEqual(['X DKV'])
        expect(papan.kosong.map((satu) => satu.nama)).toEqual(['X TLM'])
    })

    it('urungkan lalu ulangi kembali ke keadaan semula, perubahan baru mengosongkan Ulangi', () => {
        const riwayat = riwayatBaru(2)
        let sekarang = { rumah: { 1: '1' } }

        riwayat.simpan(sekarang)
        sekarang = { rumah: { 1: null } }
        sekarang = riwayat.urungkan(sekarang)
        expect(sekarang).toEqual({ rumah: { 1: '1' } })
        expect(riwayat.bisaUlangi).toBe(true)

        sekarang = riwayat.ulangi(sekarang)
        expect(sekarang).toEqual({ rumah: { 1: null } })

        riwayat.simpan(sekarang)
        riwayat.urungkan({ rumah: {} })
        riwayat.simpan({ rumah: { 1: '2' } })
        expect(riwayat.bisaUlangi).toBe(false)

        // Batas 2 langkah membuang yang paling lama.
        riwayat.simpan({ a: 1 })
        riwayat.simpan({ a: 2 })
        expect(riwayat.urungkan({})).toEqual({ a: 2 })
        expect(riwayat.urungkan({})).toEqual({ a: 1 })
        expect(riwayat.urungkan({})).toBeNull()
        expect(riwayat.bisaUrungkan).toBe(false)
    })

    it('papan dua sesi: tiap sesi hanya kartunya sendiri dan nama ruangnya dari kelas sesi itu', () => {
        const bagian = [
            { id: '1', nama: 'X DKV', label: 'X DKV', jumlah: 30 },
            { id: '2', nama: 'X TLM', label: 'X TLM', jumlah: 25 },
        ]
        const susun = (sesi, jam) => papanSesi({ bagian, rumah: { 2: '1' }, nama: {}, sesiKelas: { 2: 1 }, sesi, ada, jam, kelasLain })

        const pagi = susun(0, '2026-12-07T07:30')
        const siang = susun(1, '2026-12-07T10:00')

        expect(pagi.terisi.map((satu) => [satu.nama, satu.kartu.map((kartu) => kartu.label)])).toEqual([['X DKV', ['X DKV']]])
        expect(pagi.kosong.map((satu) => satu.nama)).toEqual(['X TLM'])
        expect(pagi.dijadwalkan.map((satu) => [satu.nama, satu.isi])).toEqual([['Lab Komputer', '20 siswa Matematika, Agama Kristen']])

        expect(siang.terisi.map((satu) => [satu.nama, satu.kartu.map((kartu) => kartu.label)])).toEqual([['X DKV', ['X TLM']]])
        // Jadwal X TLM 10:00 bernama sama dengan ruang kosong X TLM, jadi tidak diulang.
        expect(siang.dijadwalkan).toEqual([])
        expect(siang.lain.map((satu) => satu.nama)).toEqual(['XII DKV'])
    })

    it('menyebut jadwal yang akan ditumpangi', () => {
        expect(gabungDengan(ada, 'Lab Komputer', '2026-12-07T07:30')).toBe('20 siswa Matematika, Agama Kristen')
        expect(gabungDengan(ada, 'X TLM', '2026-12-07T07:30')).toBeNull()
    })
})

// Daftar Jadwal ujian operator dikelompokkan per hari lalu per sesi, pilihan
// pemilik produk 27 November 2026, karena satu hari bisa puluhan ruang.
describe('susun daftar jadwal per hari dan sesi', () => {
    const ruang = (id, tanggal, jam, ruangan, mapel, lain = {}) => ({
        id,
        tanggal,
        hari: tanggal === '2026-12-03' ? 'Kamis, 3 Desember 2026' : 'Jumat, 4 Desember 2026',
        nomor_sesi: 1,
        jam,
        mulai: tanggal + ' ' + jam.slice(0, 5),
        ruangan,
        mapel,
        status: 'terjadwal',
        pengawas: null,
        jumlah_peserta: 20,
        ...lain,
    })

    const daftar = [
        ruang(1, '2026-12-03', '07:30 - 09:00', 'X DKV', ['Matematika'], { status: 'ditutup' }),
        ruang(2, '2026-12-04', '07:30 - 09:00', 'X FARMASI A', ['Agama Islam']),
        ruang(3, '2026-12-04', '07:30 - 09:00', 'X FARMASI B', ['Agama Kristen'], { pengawas: 'Bu Rina' }),
        ruang(4, '2026-12-04', '07:30 - 09:00', 'X LAYKES A', ['Agama Islam'], { jumlah_peserta: 30 }),
        ruang(5, '2026-12-04', '10:15 - 11:00', 'X LAYKES B', [], { nomor_sesi: 2, jumlah_peserta: 0 }),
    ]

    // Satu kelompok per jam mulai sejak 29 November 2026. Dulu ruang Agama Islam
    // dan Agama Kristen di jam yang sama jadi dua kotak Sesi 1.
    it('hari dan sesi mengikuti urutan server, satu kelompok per jam mulai', () => {
        const hari = susunJadwalHari(daftar)

        expect(hari.map((satu) => satu.tanggal)).toEqual(['2026-12-03', '2026-12-04'])
        expect(hari[1].sesi.map((satu) => [satu.jam, satu.mapel, satu.ruang.map((r) => r.id)])).toEqual([
            ['07:30 - 09:00', ['Agama Islam', 'Agama Kristen'], [2, 3, 4]],
            ['10:15 - 11:00', [], [5]],
        ])
    })

    it('ruang yang selesai lebih awal di jam mulai yang sama tetap satu kelompok', () => {
        const sesi = susunJadwalHari([
            ruang(1, '2026-12-04', '07:30 - 08:30', 'X TKJ', ['Agama Kristen']),
            ruang(2, '2026-12-04', '07:30 - 09:00', 'X DKV', ['Agama Islam', 'Agama Kristen']),
            ruang(3, '2026-12-04', '07:30 - 08:45', 'X SPA', ['Agama Islam']),
        ])[0].sesi

        expect(sesi.map((satu) => [satu.jam, satu.mapel, satu.ruang.length])).toEqual([
            ['07:30 - 09:00', ['Agama Islam', 'Agama Kristen'], 3],
        ])
    })

    it('menghitung ruang per hari lewat namanya dan siswa per sesi', () => {
        const jumat = susunJadwalHari(daftar)[1]

        expect(jumat.ruang).toBe(4)
        expect(jumat.sesi[0].siswa).toBe(70)
    })

    it('menghitung ruang tanpa pengawas per sesi, ruang yang ditutup tidak', () => {
        const hari = susunJadwalHari(daftar)

        expect(hari[0].sesi[0].tanpaPengawas).toBe(0)
        expect(hari[1].sesi.map((satu) => satu.tanpaPengawas)).toEqual([2, 1])
    })

    // Kartu per hari yang terlipat, keputusan pemilik produk 29 November 2026.
    it('kartu hari membawa kalender kecil dan keadaannya', () => {
        const [kamis, jumat] = susunJadwalHari([
            ...daftar,
            ruang(6, '2026-12-04', '10:15 - 11:00', 'Lab', ['Matematika'], { status: 'berjalan' }),
        ])

        expect(kamis.ubin).toEqual({ hari: 'Kam', tanggal: '3', bulan: 'Des' })
        expect([kamis.tanpaPengawas, kamis.berjalan, kamis.selesai]).toEqual([0, false, true])
        expect([jumat.tanpaPengawas, jumat.berjalan, jumat.selesai]).toEqual([4, true, false])
    })

    it('ruang yang waktunya habis tidak dihitung sedang berjalan', () => {
        const [hari] = susunJadwalHari([ruang(1, '2026-12-04', '07:30 - 09:00', 'Lab', ['Matematika'], { status: 'berjalan', waktu_habis: true })])

        expect(hari.berjalan).toBe(false)
    })

    it('sesi selesai kalau semua ruangnya ditutup', () => {
        const hari = susunJadwalHari(daftar)

        expect(hari[0].sesi[0].selesai).toBe(true)
        expect(hari[1].sesi[0].selesai).toBe(false)
    })

    it('cari mencocokkan ruang atau mapel tanpa peduli huruf besar', () => {
        expect(susunJadwalHari(daftar, { cari: 'laykes' }).flatMap((h) => h.sesi.flatMap((s) => s.ruang.map((r) => r.id)))).toEqual([4, 5])
        expect(susunJadwalHari(daftar, { cari: 'kristen' }).flatMap((h) => h.sesi.flatMap((s) => s.ruang.map((r) => r.id)))).toEqual([3])
    })

    it('cari mencocokkan nama kelas, dan ruang di satu sesi urut kelas pertamanya', () => {
        const campur = [
            ruang(6, '2026-12-05', '07:30 - 09:00', 'Lab 1', ['Matematika'], { kelas: [{ nama: 'XI TLM', siswa: 20 }] }),
            ruang(7, '2026-12-05', '07:30 - 09:00', 'Aula', ['Matematika'], { kelas: [] }),
            ruang(8, '2026-12-05', '07:30 - 09:00', 'X DKV', ['Matematika'], { kelas: [{ nama: 'XI DKV', siswa: 15 }, { nama: 'X DKV', siswa: 15 }] }),
            ruang(9, '2026-12-05', '07:30 - 09:00', 'Lab 2', ['Matematika'], { kelas: [{ nama: 'X TLM 10', siswa: 10 }] }),
            ruang(10, '2026-12-05', '07:30 - 09:00', 'Lab 3', ['Matematika'], { kelas: [{ nama: 'X TLM 9', siswa: 10 }] }),
        ]

        const urut = susunJadwalHari(campur)[0].sesi[0].ruang

        expect(urut.map((r) => r.id)).toEqual([8, 10, 9, 6, 7])
        expect(urut[0].kelas.map((k) => k.nama)).toEqual(['X DKV', 'XI DKV'])
        expect(susunJadwalHari(campur, { cari: 'xi dkv' }).flatMap((h) => h.sesi.flatMap((s) => s.ruang.map((r) => r.id)))).toEqual([8])
    })

    it('penyaring tanpa pengawas melewati ruang yang sudah ditutup dan membuang hari kosong', () => {
        const hari = susunJadwalHari(daftar, { tanpaPengawas: true })

        expect(hari.map((satu) => satu.tanggal)).toEqual(['2026-12-04'])
        expect(hari[0].sesi.flatMap((s) => s.ruang.map((r) => r.id))).toEqual([2, 4, 5])
        expect(jumlahTanpaPengawas(daftar)).toBe(3)
    })
})

// Isi hari satu tabel per jenjang mengikuti contoh desain pemilik produk, 29
// November 2026: baris sesi, mapel paralel bertitik, dan jeda antarsesi.
describe('tabel sesi per jenjang', () => {
    // Nomor siswa sungguhan, supaya siswa yang ikut beberapa sesi bisa
    // dihitung sekali. X FARMASI A nomor 1-20, X FARMASI B 21-45, X TLM 46-47,
    // XII DKV 101-130.
    const nomor = (dari, sampai) => Array.from({ length: sampai - dari + 1 }, (_, urut) => dari + urut)
    const isi = (mapel, tingkat, siswaId, kelas, label = mapel) => ({
        mapel, label, tingkat, siswa: siswaId.length, siswa_id: siswaId, kelas: [{ nama: kelas, siswa: siswaId.length }],
    })
    const ruang = (id, nomor, jam, ruangan, daftarIsi, lain = {}) => ({
        id,
        tanggal: '2026-12-04',
        hari: 'Jumat, 4 Desember 2026',
        nomor_sesi: nomor,
        jam,
        mulai: '2026-12-04 ' + jam.slice(0, 5),
        ruangan,
        mapel: [...new Set(daftarIsi.map((satu) => satu.mapel))],
        isi: daftarIsi,
        kelas: daftarIsi.flatMap((satu) => satu.kelas),
        status: 'terjadwal',
        pengawas: 'Bu Rina',
        jumlah_peserta: daftarIsi.reduce((jumlah, satu) => jumlah + satu.siswa, 0),
        ...lain,
    })

    const daftar = [
        ruang(1, 1, '07:45 - 08:30', 'X FARMASI A', [
            isi('Agama Islam', 10, nomor(1, 17), 'X FARMASI A', 'Islam'),
            isi('Agama Kristen', 10, nomor(18, 20), 'X FARMASI A', 'Kristen'),
        ]),
        ruang(2, 1, '07:45 - 08:30', 'X FARMASI B', [isi('Agama Islam', 10, nomor(21, 40), 'X FARMASI B', 'Islam')], { pengawas: null }),
        ruang(3, 1, '07:45 - 08:30', 'Lab Agama', [isi('Agama Kristen', 10, nomor(41, 45), 'X FARMASI B', 'Kristen')]),
        ruang(4, 2, '08:30 - 09:15', 'X FARMASI A', [isi('Bahasa Indonesia', 10, nomor(1, 20), 'X FARMASI A')]),
        ruang(5, 3, '09:30 - 10:15', 'X FARMASI A', [isi('Matematika', 10, nomor(1, 20), 'X FARMASI A')]),
        // Ruang campur dua jenjang yang duduk berselang.
        ruang(6, 4, '10:30 - 12:00', 'XII DKV', [
            isi('Agama Islam', 10, nomor(46, 47), 'X TLM', 'Islam'),
            isi('Agama Islam', 12, nomor(101, 130), 'XII DKV', 'Islam'),
        ]),
        ruang(7, 1, '07:45 - 08:30', 'Aula', [], { pengawas: null }),
    ]

    const [hari] = susunJadwalHari(daftar)
    const tabel = (nama, cari = '') => susunJadwalHari(daftar, { cari })[0].jenjang.find((satu) => satu.nama === nama)

    it('satu tabel per jenjang urut jenjang, Lainnya paling akhir', () => {
        expect(hari.jenjang.map((satu) => [satu.tingkat, satu.nama])).toEqual([[10, 'Kelas X'], [12, 'Kelas XII'], [null, 'Lainnya']])
    })

    it('sesi berisi nomor, jam dari ruang jenjang itu, lama, dan jeda', () => {
        expect(tabel('Kelas X').sesi.map((satu) => [satu.nomor_sesi, satu.jam, satu.menit, satu.jeda])).toEqual([
            [1, '07:45 - 08:30', 45, null],
            [2, '08:30 - 09:15', 45, null],
            [3, '09:30 - 10:15', 45, { menit: 15, jam: '09:15 - 09:30' }],
            [4, '10:30 - 12:00', 90, { menit: 15, jam: '10:15 - 10:30' }],
        ])
        expect(tabel('Kelas XII').sesi.map((satu) => [satu.nomor_sesi, satu.jam])).toEqual([[4, '10:30 - 12:00']])
    })

    // Tabel kelas kali jam, keputusan pemilik produk 29 November 2026, supaya
    // jadwal tiap kelas terbaca tanpa membuka mapel satu per satu.
    it('satu baris per kelas, sel berkunci jam mulai berisi mapel dan ruangnya', () => {
        const baris = tabel('Kelas X').kelas
        const sel = (nama, mulai) => baris.find((satu) => satu.nama === nama).sel[mulai]?.map((isi) => [isi.mapel, isi.ruangan, isi.siswa])

        expect(baris.map((satu) => [satu.nama, satu.siswa])).toEqual([['X FARMASI A', 20], ['X FARMASI B', 25], ['X TLM', 2]])
        expect(sel('X FARMASI A', '2026-12-04 07:45')).toEqual([['Agama Islam', 'X FARMASI A', 17], ['Agama Kristen', 'X FARMASI A', 3]])
        // Kelas yang agamanya duduk di dua ruang.
        expect(sel('X FARMASI B', '2026-12-04 07:45')).toEqual([['Agama Islam', 'X FARMASI B', 20], ['Agama Kristen', 'Lab Agama', 5]])
        expect(sel('X FARMASI A', '2026-12-04 09:30')).toEqual([['Matematika', 'X FARMASI A', 20]])
        expect(sel('X FARMASI B', '2026-12-04 08:30')).toBeUndefined()
        expect(sel('X TLM', '2026-12-04 10:30')).toEqual([['Agama Islam', 'XII DKV', 2]])
        expect(baris[1].sel['2026-12-04 07:45'][0]).toMatchObject({ id: 2, tanpaPengawas: true, status: 'terjadwal' })
        // Ruang tanpa siswa satu baris tanpa nama di tabel Lainnya.
        expect(tabel('Lainnya').kelas.map((satu) => [satu.nama, Object.keys(satu.sel)])).toEqual([[null, ['2026-12-04 07:45']]])
    })

    // Beranda Pengawasan operator memakai tabel yang sama dengan token dan
    // angka keadaan tiap ruang, 2 Desember 2026. Jadwal ujian tidak
    // mengirimnya.
    it('isi sel membawa pengawas, token, dan angka keadaan ruangnya', () => {
        const pantau = daftar.map((satu) => (satu.id === 1 ? { ...satu, token: '482915', ringkasan: { terputus: 1 }, terkunci: 2 } : satu))
        const [isi] = susunJadwalHari(pantau)[0].jenjang[0].kelas[0].sel['2026-12-04 07:45']

        expect(isi).toMatchObject({ id: 1, pengawas: 'Bu Rina', token: '482915', ringkasan: { terputus: 1 }, terkunci: 2 })
        expect(tabel('Kelas X').kelas[1].sel['2026-12-04 07:45'][0]).toMatchObject({ pengawas: null, token: null, ringkasan: {}, terkunci: 0 })
    })

    it('titik mapel hanya untuk mapel paralel', () => {
        expect(titikMapel(hari, 'Agama Islam')).toBe('bg-merek-700')
        expect(titikMapel(hari, 'Agama Kristen')).toBe('bg-orange-500')
        expect(titikMapel(hari, 'Matematika')).toBeNull()
    })

    it('mapel paralel dan peta warna satu untuk sehari', () => {
        const sesi = tabel('Kelas X').sesi[0]

        expect(sesi.ujian.map((satu) => [satu.mapel, satu.ruang.map((r) => r.id)])).toEqual([['Agama Islam', [1, 2]], ['Agama Kristen', [1, 3]]])
        expect(tabel('Kelas X').paralel).toEqual(['Agama Islam', 'Agama Kristen'])
        expect(tabel('Kelas XII').paralel).toEqual([])
        expect(hari.warna).toEqual({ 'Agama Islam': 0, 'Agama Kristen': 1 })
    })

    it('ruang campur dua jenjang muncul di kedua tabel dengan siswa dan bersamanya sendiri', () => {
        const diX = tabel('Kelas X').sesi[3].ujian[0].ruang[0]
        const diXii = tabel('Kelas XII').sesi[0].ujian[0].ruang[0]

        expect([diX.id, diX.siswa, diX.kelas]).toEqual([6, 2, [{ nama: 'X TLM', siswa: 2 }]])
        expect(diX.bersama).toEqual([{ mapel: 'Agama Islam', label: 'Islam XII', siswa: 30 }])
        expect(diXii.bersama).toEqual([{ mapel: 'Agama Islam', label: 'Islam X', siswa: 2 }])
        expect(tabel('Kelas X').sesi[0].ujian[1].ruang[0].bersama).toEqual([{ mapel: 'Agama Islam', label: 'Islam', siswa: 17 }])
    })

    // Dulu tiap ruang di tiap sesi dihitung sendiri, jadi Kelas X yang 8 ruang
    // dan 144 siswa tertulis 40 ruang dan 719 siswa.
    it('ruang dihitung lewat namanya dan siswa dihitung orangnya', () => {
        const x = tabel('Kelas X')

        expect([x.ruang, x.siswa]).toEqual([4, 47])
        expect([tabel('Kelas XII').ruang, tabel('Kelas XII').siswa]).toEqual([1, 30])
        expect([hari.ruang, hari.siswa]).toEqual([5, 77])
        expect([hari.namaRuang.length, hari.idSiswa.length]).toEqual([5, 77])
    })

    it('menghitung ruang, siswa, dan pengawas per tabel dan per mapel', () => {
        const x = tabel('Kelas X')

        expect([x.tanpaPengawas, x.jam]).toEqual([1, '07:45 - 12:00'])
        expect([x.sesi[0].ruang.length, x.sesi[0].ujian[0].siswa, x.sesi[0].ujian[0].tanpaPengawas]).toEqual([3, 37, 1])
        expect(tabel('Lainnya').sesi[0].ujian.map((satu) => [satu.mapel, satu.ruang.map((r) => r.id)])).toEqual([[null, [7]]])
    })

    it('cari dicocokkan per ruang, mapel, dan jenjang', () => {
        expect(susunJadwalHari(daftar, { cari: 'kristen' })[0].jenjang.map((satu) => satu.nama)).toEqual(['Kelas X'])
        expect(tabel('Kelas X', 'kristen').sesi[0].ujian.map((satu) => [satu.mapel, satu.ruang.map((r) => r.id)])).toEqual([['Agama Kristen', [1, 3]]])
        expect(susunJadwalHari(daftar, { cari: 'x tlm' })[0].jenjang.map((satu) => [satu.nama, satu.sesi.map((s) => s.nomor_sesi)])).toEqual([['Kelas X', [4]]])
    })

    it('lama ditulis dalam jam dan menit', () => {
        expect([lamaWaktu(15), lamaWaktu(60), lamaWaktu(90), lamaWaktu(120)]).toEqual(['15 menit', '1 jam', '1 jam 30 menit', '2 jam'])
    })
})

// Batalkan ujian di daftar Jadwal ujian, keputusan pemilik produk 27 November
// 2026. Satu butir per paket, dihitung dari semua ruang pada jam itu.
describe('ujian yang bisa dibatalkan dari satu sesi', () => {
    const ruang = (id, mulai, ruangan, paket) => ({ id, mulai, ruangan, paket })
    const mtkX = { id: 7, nama: 'UAS - Matematika - Kelas X', siswa: 30 }

    const daftar = [
        ruang(1, '2026-12-04 07:30', 'X DKV', [mtkX]),
        ruang(2, '2026-12-04 07:30', 'X FARMASI A', [mtkX, { id: 9, nama: 'UAS - Agama Kristen - Kelas X', siswa: 4 }]),
        ruang(3, '2026-12-04 07:30', 'XI DKV', [{ id: 8, nama: 'UAS - Matematika - Kelas XI', siswa: 25 }]),
        ruang(4, '2026-12-05 07:30', 'X DKV', [mtkX]),
    ]

    it('menjumlah siswa dan ruang paket itu di semua ruang pada jam yang sama', () => {
        const sesi = { mulai: '2026-12-04 07:30', ruang: [daftar[0]] }

        expect(ujianDiSesi(daftar, sesi)).toEqual([{ id: 7, nama: 'UAS - Matematika - Kelas X', siswa: 60, ruang: 2 }])
    })

    it('ruang berisi dua paket menawarkan keduanya', () => {
        const sesi = { mulai: '2026-12-04 07:30', ruang: [daftar[1]] }

        expect(ujianDiSesi(daftar, sesi).map((satu) => [satu.id, satu.ruang])).toEqual([[7, 2], [9, 1]])
    })

    // Tabel per jenjang sejak 29 November 2026. Ruang campur dua jenjang
    // hanya menawarkan paket jenjang tabelnya, atau paket tanpa jenjang.
    it('tabel jenjang hanya menawarkan paket jenjang itu', () => {
        const campur = ruang(5, '2026-12-04 07:30', 'Aula', [
            { ...mtkX, tingkat: 10 },
            { id: 8, nama: 'UAS - Matematika - Kelas XI', siswa: 25, tingkat: 11 },
            { id: 6, nama: 'Paket lama', siswa: 2, tingkat: null },
        ])
        const sesi = { mulai: '2026-12-04 07:30', ruang: [campur] }

        expect(ujianDiSesi([campur], sesi, 11).map((satu) => satu.id)).toEqual([8, 6])
        expect(ujianDiSesi([campur], sesi, null).map((satu) => satu.id)).toEqual([7, 8, 6])
    })
})

// Langkah Ujian di Jadwalkan ujian, satu jenjang sekali tampil (27 November
// 2026).
describe('kelompok paket per jenjang', () => {
    const paket = (id, mapel, tingkat, siswa, sudah = [], nama = 'UAS ' + mapel) => ({
        id,
        nama,
        mapel,
        tingkat_angka: tingkat,
        tingkat: tingkat ? 'Kelas ' + { 7: 'VII', 9: 'IX', 10: 'X', 11: 'XI' }[tingkat] : null,
        kelas: siswa.length ? [{ id: id * 10, siswa: siswa.map((satu) => ({ id: satu })) }] : [],
        sudah_dijadwalkan: sudah,
    })

    it('urut jenjang lewat angka dan paket tanpa jenjang paling akhir', () => {
        const kelompok = kelompokPaket([
            paket(1, 'Fisika', null, [1]),
            paket(2, 'Kimia', 9, [2]),
            paket(3, 'Biologi', 7, [3]),
        ])

        expect(kelompok.map((satu) => satu.nama)).toEqual(['Kelas VII', 'Kelas IX', 'Lainnya'])
        expect(kelompok.at(-1).kunci).toBeNull()
    })

    it('paket yang siswanya sudah dijadwalkan semua turun ke bawah', () => {
        const [kelas] = kelompokPaket([
            paket(1, 'Agama', 10, [1, 2], [1, 2]),
            paket(2, 'Biologi', 10, [3, 4], [3]),
            paket(3, 'Kimia', 10, [5]),
        ])

        expect(kelas.paket.map((satu) => satu.mapel)).toEqual(['Biologi', 'Kimia', 'Agama'])
        expect(kelas.paket.map((satu) => [satu.jumlah_siswa, satu.terjadwal, satu.penuh]))
            .toEqual([[2, 1, false], [1, 0, false], [2, 2, true]])
    })

    it('siswa dari ujian mapel lain di sudah_dijadwalkan tidak terhitung', () => {
        const [kelas] = kelompokPaket([paket(1, 'Kimia', 10, [1, 2], [2, 99])])

        expect(kelas.paket[0].terjadwal).toBe(1)
    })

    it('paket tanpa kelas tidak pernah terjadwal', () => {
        const [kelas] = kelompokPaket([paket(1, 'Kimia', 10, [])])

        expect(kelas.paket[0].penuh).toBe(false)
    })

    it('judul nama paket hanya untuk mapel yang ada dua di jenjang itu', () => {
        const kelompok = kelompokPaket([
            paket(1, 'Kimia', 10, [1], [], 'UTS Kimia X'),
            paket(2, 'Kimia', 10, [1], [], 'UAS Kimia X'),
            paket(3, 'Fisika', 10, [1]),
            paket(4, 'Kimia', 11, [5]),
        ])

        expect(kelompok[0].paket.map((satu) => satu.judul)).toEqual(['UTS Kimia X', 'UAS Kimia X', 'Fisika'])
        expect(kelompok[1].paket[0].judul).toBe('Kimia')
    })

    it('mapel kembar beda jurusan berjudul mapel dan jurusannya', () => {
        const [kelas] = kelompokPaket([
            { ...paket(1, 'DPK', 10, [1], [], 'UAS - DPK - Kelas X DKV'), jurusan: 'DKV' },
            { ...paket(2, 'DPK', 10, [2], [], 'UAS - DPK - Kelas X TLM'), jurusan: 'TLM' },
            { ...paket(3, 'DPK', 10, [3], [], 'UTS - DPK - Kelas X TLM'), jurusan: 'TLM' },
        ])

        expect(kelas.paket.map((satu) => satu.judul))
            .toEqual(['DPK · DKV', 'UAS - DPK - Kelas X TLM', 'UTS - DPK - Kelas X TLM'])
    })

    it('tiap jenjang dipilah Umum, Jurusan, Agama tanpa kategori kosong', () => {
        const [kelas] = kelompokPaket([
            { ...paket(1, 'Agama Islam', 10, [1]), agama: 'Islam' },
            paket(2, 'Matematika', 10, [2]),
            { ...paket(3, 'DPK', 10, [3]), jurusan: 'DKV' },
            paket(4, 'Fisika', 10, [4], [4]),
            paket(5, 'Biologi', 10, [5]),
        ])

        expect(kelas.kategori.map((satu) => [satu.kunci, satu.paket.map((butir) => butir.id)]))
            .toEqual([['umum', [2, 5, 4]], ['jurusan', [3]], ['agama', [1]]])

        const [polos] = kelompokPaket([paket(1, 'Kimia', 10, [1])])

        expect(polos.kategori.map((satu) => satu.kunci)).toEqual(['umum'])
    })
})

describe('bagi kelas yang sudah terlanjur dijadwalkan', () => {
    const bagi = {
        jadwal: [
            {
                id: 1, mulai: '2026-11-30T07:30', hari: 'Senin, 30 November', jam: '07:30 - 09:00',
                siswa: [
                    { kelas_id: 7, absen: 1, mapel: 'Matematika' },
                    { kelas_id: 7, absen: 3, mapel: 'Matematika' },
                    { kelas_id: 8, absen: 3, mapel: 'Matematika' },
                ],
            },
            {
                id: 2, mulai: '2026-12-01T07:30', hari: 'Selasa, 1 Desember', jam: '07:30 - 09:00',
                siswa: [
                    { kelas_id: 7, absen: 3, mapel: 'Agama Kristen' },
                    { kelas_id: 7, absen: 4, mapel: 'Agama Islam' },
                ],
            },
            {
                id: 3, mulai: '2026-12-02T07:30', hari: 'Rabu, 2 Desember', jam: '07:30 - 09:00',
                siswa: [{ kelas_id: 7, absen: 1, mapel: 'IPA' }],
            },
        ],
        ada: [{ ruangan: 'Lab 1', mulai: '2026-12-01T07:30', siswa: 20, mapel: ['Fisika'] }],
    }

    it('hanya jadwal yang berisi absen sesudah batas dari kelas itu', () => {
        expect(rencanaBagi(bagi, 7, 2, 'Lab 2')).toEqual([
            { id: 1, hari: 'Senin, 30 November', jam: '07:30 - 09:00', mapel: ['Matematika'], pindah: 1, gabung: 0 },
            { id: 2, hari: 'Selasa, 1 Desember', jam: '07:30 - 09:00', mapel: ['Agama Islam', 'Agama Kristen'], pindah: 2, gabung: 0 },
        ])
    })

    it('menyebut isi ruang tujuan yang sudah dijadwalkan di jam yang sama', () => {
        const hasil = rencanaBagi(bagi, 7, 2, ' Lab 1 ')

        expect(hasil.map((satu) => satu.gabung)).toEqual([0, 20])
    })

    it('kosong kalau tidak ada yang pindah', () => {
        expect(rencanaBagi(bagi, 7, 4, 'Lab 2')).toEqual([])
    })
})

// Siswa yang ujiannya lain di jam yang sama, misalnya Agama Kristen, ikut ruang
// tempat kelasnya ditempatkan operator, keputusan pemilik produk 1 Desember
// 2026. Ruang kelas di jam itu adalah jadwal yang berisi paling sedikit
// seperempat kelasnya.
describe('siswa ujian lain ikut ruang kelasnya di jam itu', () => {
    const jam = '2026-12-07T07:45'
    const jadwal = (ruangan, kelas, mulai = jam) => ({ ruangan, mulai, siswa: 0, mapel: [], kelas })
    const farmasi = { id: 1, nama: 'XI FARMASI A', jumlah: 30 }

    it('kelas utuh ikut ruang tempat teman sekelasnya duduk', () => {
        const ada = [jadwal('X TLM', [{ id: 1, siswa: 28, dari: 1, sampai: 30 }])]

        expect(susunanDiJam([farmasi], ada, jam)).toEqual({ rumah: { 1: 'ruang:X TLM' }, batas: {} })
    })

    it('kelas yang dibagi dua ruang ikut terbagi di absen yang sama', () => {
        const ada = [
            jadwal('X LAYKES B', [{ id: 1, siswa: 14, dari: 16, sampai: 30 }]),
            jadwal('X LAYKES A', [{ id: 1, siswa: 14, dari: 1, sampai: 15 }]),
        ]

        expect(susunanDiJam([farmasi], ada, jam)).toEqual({
            rumah: { 1: 'ruang:X LAYKES A', '1:2': 'ruang:X LAYKES B' },
            batas: { 1: 15 },
        })
    })

    // Rina yang terlanjur dijadwalkan di ruang lain bukan tempat kelasnya.
    it('kelompok kecil di bawah seperempat kelas tidak dihitung', () => {
        const ada = [
            jadwal('XI FARMASI A', [{ id: 1, siswa: 2, dari: 3, sampai: 25 }, { id: 2, siswa: 30, dari: 1, sampai: 30 }]),
            jadwal('X TLM', [{ id: 1, siswa: 28, dari: 1, sampai: 30 }]),
        ]

        expect(susunanDiJam([farmasi], ada, jam)).toEqual({ rumah: { 1: 'ruang:X TLM' }, batas: {} })
    })

    it('dua ruang yang absennya bertumpuk tidak membagi kelas, ikut yang terbanyak', () => {
        const ada = [
            jadwal('Lab 1', [{ id: 1, siswa: 10, dari: 2, sampai: 29 }]),
            jadwal('X TLM', [{ id: 1, siswa: 18, dari: 1, sampai: 30 }]),
        ]

        expect(susunanDiJam([farmasi], ada, jam)).toEqual({ rumah: { 1: 'ruang:X TLM' }, batas: {} })
    })

    it('jam lain dan kelas yang tidak duduk di mana pun tidak masuk hasil', () => {
        const ada = [jadwal('X TLM', [{ id: 1, siswa: 28, dari: 1, sampai: 30 }], '2026-12-07T10:00')]

        expect(susunanDiJam([farmasi, { id: 2, nama: 'XI LAYKES A', jumlah: 30 }], ada, jam)).toEqual({ rumah: {}, batas: {} })
    })

    // Kelas yang ikut ruang lain meninggalkan ruangnya sendiri kosong. Ruang
    // kosong yang namanya sama dengan ruang terisi tidak ditawarkan lagi.
    it('ruang kosong yang namanya sama dengan ruang terisi tidak ditulis dua kali', () => {
        const papan = papanSesi({
            bagian: [
                { id: '1', nama: 'XI FARMASI A', label: 'XI FARMASI A', jumlah: 2 },
                { id: '2', nama: 'XI LAYKES A', label: 'XI LAYKES A', jumlah: 1 },
            ],
            rumah: { 1: 'ruang:X TLM', 2: 'ruang:XI FARMASI A' },
            nama: {},
            sesiKelas: {},
            sesi: 0,
            ada: [],
            jam,
        })

        expect(papan.terisi.map((satu) => satu.nama)).toEqual(['X TLM', 'XI FARMASI A'])
        expect(papan.kosong.map((satu) => satu.nama)).toEqual(['XI LAYKES A'])
    })
})
// Jadwal susulan per jenjang dan berurutan per siswa, keputusan pemilik
// produk 7 Desember 2026.
describe('jadwal susulan', () => {
    const orang = (id, nama, kelas, tidakDatang = true) => ({ id, nama, kelas, tidak_datang: tidakDatang })
    const paket = (id, mapel, tingkat, siswa, nama = 'UAS ' + mapel) => ({
        id,
        nama,
        mapel,
        tingkat_angka: tingkat,
        tingkat: tingkat ? 'Kelas ' + { 10: 'X', 11: 'XI' }[tingkat] : null,
        jenis_ujian: nama.split(' ')[0],
        tidak_datang: siswa.filter((satu) => satu.tidak_datang).length,
        siswa,
    })

    it('rekap WhatsApp per siswa dengan mapel menjorok, siswa urut kelas lalu nama', () => {
        const daftar = [
            paket(1, 'Agama Islam', 10, [orang(5, 'Zahra', 'X LAYKES B'), orang(4, 'Mujahid', 'X DKV'), orang(6, 'Ani', 'X DKV', false)]),
            paket(2, 'Matematika', 10, [orang(5, 'Zahra', 'X LAYKES B')]),
            paket(3, 'Fisika', 11, [orang(7, 'Budi', 'XI 1')]),
        ]

        expect(rekapSusulan(daftar, 10, (jenis) => jenis === 'UAS' ? 'PAS' : jenis)).toBe([
            '*SISWA BELUM UJIAN PAS - KELAS X*',
            '',
            '1. *Mujahid* - X DKV',
            '     • Agama Islam',
            '2. *Zahra* - X LAYKES B',
            '     • Agama Islam',
            '     • Matematika',
            '',
            'Jumlah: 2 siswa, 2 ujian',
        ].join('\n'))
    })

    it('rekap tanpa sebutan kalau jenis ujiannya campur, kosong kalau tidak ada yang belum ujian', () => {
        const daftar = [
            paket(1, 'Kimia', 10, [orang(1, 'Budi', 'X 1')], 'UTS Kimia X'),
            paket(2, 'Kimia', 10, [orang(1, 'Budi', 'X 1')], 'UAS Kimia X'),
            paket(3, 'Sejarah', null, [orang(2, 'Ani', 'X 1', false)]),
        ]

        expect(rekapSusulan(daftar, 10).split('\n')).toEqual([
            '*SISWA BELUM UJIAN - KELAS X*',
            '',
            '1. *Budi* - X 1',
            '     • UTS Kimia X',
            '     • UAS Kimia X',
            '',
            'Jumlah: 1 siswa, 2 ujian',
        ])
        expect(rekapSusulan(daftar, null)).toBeNull()
    })

    it('satu baris per siswa, ujiannya menurut urutan paket, urut kelas lalu nama', () => {
        const baris = siswaSusulan([
            paket(1, 'Agama Islam', 10, [orang(5, 'Cut Zahra', 'X LAYKES B'), orang(4, 'Mujahid', 'X DKV')]),
            paket(2, 'Matematika', 10, [orang(5, 'Cut Zahra', 'X LAYKES B'), orang(6, 'Ani', 'X LAYKES B', false)]),
        ])

        expect(baris.map((satu) => [satu.nama, satu.tidakDatang, satu.ujian.map((butir) => [butir.judul, butir.tidak_datang])])).toEqual([
            ['Mujahid', true, [['Agama Islam', true]]],
            ['Ani', false, [['Matematika', false]]],
            ['Cut Zahra', true, [['Agama Islam', true], ['Matematika', true]]],
        ])
        expect(baris[0].jenjang).toBe('Kelas X')
    })

    it('ujian tanpa siswa tidak datang tidak ikut, kelas berangka dibaca angka', () => {
        const baris = siswaSusulan([
            paket(1, 'Fisika', 10, [orang(1, 'Budi', 'X 10'), orang(2, 'Ani', 'X 9')]),
            paket(2, 'Sejarah', 10, [orang(3, 'Citra', 'X 1', false)]),
        ])

        expect(baris.map((satu) => satu.kelas)).toEqual(['X 9', 'X 10'])
    })

    it('judul nama paket kalau mapelnya kembar di jenjang itu', () => {
        const [satu] = siswaSusulan([
            paket(1, 'Kimia', 10, [orang(1, 'Budi', 'X 1')], 'UTS Kimia X'),
            paket(2, 'Kimia', 10, [orang(1, 'Budi', 'X 1')], 'UAS Kimia X'),
            paket(3, 'Kimia', 11, [orang(2, 'Ani', 'XI 1')]),
        ])

        expect(satu.ujian.map((butir) => butir.judul)).toEqual(['UTS Kimia X', 'UAS Kimia X'])
    })
    it('lama susulan menyebut siswa terlama dan ujian terakhir yang paling lambat dimulai', () => {
        const { terlama, mulaiTerakhir } = lamaSusulan([
            { nama: 'Budi', durasi: [90] },
            { nama: 'Siti', durasi: [90, 45] },
            { nama: 'Rina', durasi: [60, 60, 30] },
        ])

        expect(terlama).toEqual({ nama: 'Rina', jumlah: 3, menit: 150 })
        expect(mulaiTerakhir).toEqual({ nama: 'Rina', menit: 120 })
        expect(lamaSusulan([])).toEqual({ terlama: null, mulaiTerakhir: null })
    })

    it('tambah menit disusun dari angka, bukan jam UTC', () => {
        expect(tambahMenit('2026-12-08T23:30', 45)).toBe('2026-12-09T00:15')
        expect(tambahMenit('', 45)).toBe('')
    })
})
