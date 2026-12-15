import { describe, expect, it } from 'vitest'
import { disetujui, lencanaPaket, melebihiKuota, nomorHalaman, perJenis, perJenjang, persenBulat, perStatus, saringDaftarPaket, saringPaket, saringPaketOperator, saringTabelBeranda, urutkanPaket } from '../../resources/js/beranda.js'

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

    it('paket tanpa jenjang bisa dipilih sendiri', () => {
        expect(saringPaket(PAKET, { jenis: 'jenjang', kunci: null }).map((p) => p.id)).toEqual([4])
    })

    // Math.round dulu menulis 100% untuk soal yang belum lengkap.
    it('persen dibulatkan ke bawah', () => {
        expect(persenBulat(1109, 1110)).toBe(99)
        expect(persenBulat(1110, 1110)).toBe(100)
        expect(persenBulat(0, 0)).toBeNull()
    })
})

// Beranda dan daftar paket guru, 19 November 2026.
describe('daftar paket guru', () => {
    const DAFTAR = [
        { id: 1, nama: 'UAS - Matematika - Kelas X', mapel: 'Matematika', kelas: 'X DKV 1', status: 'draf', dikembalikan: false },
        { id: 2, nama: 'UTS - Fisika - Kelas XI', mapel: 'Fisika', kelas: 'XI TKJ 1', status: 'draf', dikembalikan: true },
        { id: 3, nama: 'UAS - Fisika - Kelas X', mapel: 'Fisika', kelas: 'X DKV 1, X DKV 2', status: 'terkunci', dikembalikan: false },
    ]

    it('lencana dikembalikan merah walaupun statusnya draf', () => {
        expect(lencanaPaket(DAFTAR[0])).toEqual({ nama: 'Draf', warna: 'netral', centang: false })
        expect(lencanaPaket(DAFTAR[1])).toEqual({ nama: 'Dikembalikan', warna: 'merah', centang: false })
        expect(lencanaPaket(DAFTAR[2])).toEqual({ nama: 'Disetujui', warna: 'hijau', centang: true })
    })

    // 23 November 2026. Ulangan harian tidak lewat operator.
    it('ulangan harian yang terkunci tertulis dijadwalkan, bukan disetujui', () => {
        const ulangan = { ...DAFTAR[2], jenis_ujian: 'UH' }

        expect(lencanaPaket(ulangan)).toEqual({ nama: 'Dijadwalkan', warna: 'biru', centang: false })
        expect(disetujui(ulangan)).toBe(false)
        expect(disetujui({ ...DAFTAR[2], jenis_ujian: 'UAS' })).toBe(true)
        expect(disetujui({ ...DAFTAR[2], jenis_ujian: 'UAS', status: 'selesai' })).toBe(true)
        expect(disetujui({ ...DAFTAR[2], jenis_ujian: 'UAS', status: 'diajukan' })).toBe(false)
    })

    it('saring status memisahkan draf dari dikembalikan', () => {
        expect(saringDaftarPaket(DAFTAR, 'semua').map((satu) => satu.id)).toEqual([1, 2, 3])
        expect(saringDaftarPaket(DAFTAR, 'draf').map((satu) => satu.id)).toEqual([1])
        expect(saringDaftarPaket(DAFTAR, 'dikembalikan').map((satu) => satu.id)).toEqual([2])
    })

    it('cari membaca nama, mapel, dan kelas tanpa peduli huruf besar', () => {
        expect(saringDaftarPaket(DAFTAR, 'semua', ' fisika ').map((satu) => satu.id)).toEqual([2, 3])
        expect(saringDaftarPaket(DAFTAR, 'semua', 'dkv 2').map((satu) => satu.id)).toEqual([3])
        expect(saringDaftarPaket(DAFTAR, 'terkunci', 'matematika')).toEqual([])
    })
})

// Tabel Paket soal beranda operator, rancangan Opsi A 14 Desember 2026.
describe('tabel paket beranda operator', () => {
    const PAKET = [
        { id: 1, nama: 'UAS - Matematika - Kelas X', mapel: 'Matematika', guru: 'Budi', tingkat_angka: 10, terlambat: false },
        { id: 2, nama: 'UAS - Fisika - Kelas XI', mapel: 'Fisika', guru: 'Rina', tingkat_angka: 11, terlambat: true },
        { id: 3, nama: 'UAS - Biologi - Kelas X', mapel: 'Biologi', guru: null, tingkat_angka: 10, terlambat: true },
    ]

    it('pil terlambat, jenjang, dan cari mapel atau guru', () => {
        expect(saringTabelBeranda(PAKET).map((p) => p.id)).toEqual([1, 2, 3])
        expect(saringTabelBeranda(PAKET, 'terlambat').map((p) => p.id)).toEqual([2, 3])
        expect(saringTabelBeranda(PAKET, 10).map((p) => p.id)).toEqual([1, 3])
        expect(saringTabelBeranda(PAKET, 'semua', ' rina ').map((p) => p.id)).toEqual([2])
        expect(saringTabelBeranda(PAKET, 10, 'bio').map((p) => p.id)).toEqual([3])
    })

    it('nomor halaman dengan titik tiga', () => {
        expect(nomorHalaman(1, 3)).toEqual([1, 2, 3])
        expect(nomorHalaman(1, 7)).toEqual([1, 2, 3, 4, 5, 6, 7])
        expect(nomorHalaman(1, 10)).toEqual([1, 2, null, 10])
        expect(nomorHalaman(5, 10)).toEqual([1, null, 4, 5, 6, null, 10])
        expect(nomorHalaman(10, 10)).toEqual([1, null, 9, 10])
    })
})

// Halaman Paket soal operator mengikuti gambar pemilik produk 15 Desember 2026:
// satu daftar, urutan Perlu perhatian dulu, dan saring cepat.
describe('daftar paket soal operator', () => {
    const DAFTAR = [
        { id: 1, status: 'terkunci', dikembalikan: false, terlambat: false, jenis_ujian: 'UAS', jenjang: 'Kelas X', mapel: 'Matematika', guru: 'Budi', jumlah_soal: 30, target: 30 },
        { id: 2, status: 'terkunci', dikembalikan: false, terlambat: true, jenis_ujian: 'UAS', jenjang: 'Kelas XI', mapel: 'Bahasa Indonesia', guru: 'Rina', jumlah_soal: 30, target: 30 },
        { id: 3, status: 'diajukan', dikembalikan: false, terlambat: false, jenis_ujian: 'UTS', jenjang: 'Kelas X', mapel: 'Fisika', guru: 'Andi', jumlah_soal: 30, target: 30 },
        { id: 4, status: 'terkunci', dikembalikan: false, terlambat: true, jenis_ujian: 'UAS', jenjang: 'Kelas XII', mapel: 'Agama Islam', guru: 'Fauzi', jumlah_soal: 31, target: 30 },
        { id: 5, status: 'draf', dikembalikan: false, terlambat: false, jenis_ujian: 'UAS', jenjang: null, mapel: 'Biologi', guru: null, jumlah_soal: 3, target: null },
    ]

    it('menandai paket yang soalnya melebihi kuota', () => {
        expect(DAFTAR.filter(melebihiKuota).map((satu) => satu.id)).toEqual([4])
    })

    it('menaruh yang menunggu diperiksa, melebihi kuota, lalu terlambat di atas', () => {
        expect(urutkanPaket(DAFTAR, 'perhatian').map((satu) => satu.id)).toEqual([3, 4, 2, 5, 1])
    })

    it('mengurutkan terbaru dibuat dan nama mapel', () => {
        expect(urutkanPaket(DAFTAR, 'terbaru').map((satu) => satu.id)).toEqual([5, 4, 3, 2, 1])
        expect(urutkanPaket(DAFTAR, 'mapel').map((satu) => satu.id)).toEqual([4, 2, 5, 3, 1])
    })

    it('tidak mengubah urutan asal', () => {
        urutkanPaket(DAFTAR, 'terbaru')

        expect(DAFTAR.map((satu) => satu.id)).toEqual([1, 2, 3, 4, 5])
    })

    it('menyaring status, jenis, jenjang, saring cepat, dan cari sekaligus', () => {
        const saring = (pilihan) => saringPaketOperator(DAFTAR, pilihan).map((satu) => satu.id)

        expect(saring({})).toEqual([1, 2, 3, 4, 5])
        expect(saring({ status: 'terkunci', jenis: 'UAS' })).toEqual([1, 2, 4])
        expect(saring({ jenjang: 'Kelas X' })).toEqual([1, 3])
        expect(saring({ cepat: 'kuota' })).toEqual([4])
        expect(saring({ cepat: 'terlambat', cari: 'rina' })).toEqual([2])
        expect(saring({ cari: 'fauzi' })).toEqual([4])
    })
})
