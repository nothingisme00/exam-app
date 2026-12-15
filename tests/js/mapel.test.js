import { describe, expect, it } from 'vitest'
import { diJenjang, jumlahCocok, kelasCocok, kelompokMapel, kelompokkanMapel, namaPaket, ringkasKelompok, sasaranKelompok, sasaranMapel } from '../../resources/js/mapel.js'

// Kembaran SasaranMapel::jumlahCocok di server.
describe('jumlahCocok', () => {
    const ringkas = { jumlah: 32, jurusan: { DKV: 12, TLM: 20 }, agama: { Islam: 28, Kristen: 4 } }

    it('mapel umum seluruh kelas', () => {
        expect(jumlahCocok(ringkas, { jurusan: null, agama: null })).toBe(32)
    })

    it('mapel jurusan dan agama hanya yang cocok', () => {
        expect(jumlahCocok(ringkas, { jurusan: 'DKV', agama: null })).toBe(12)
        expect(jumlahCocok(ringkas, { jurusan: null, agama: 'Kristen' })).toBe(4)
        expect(jumlahCocok(ringkas, { jurusan: null, agama: 'Hindu' })).toBe(0)
    })

    // Larik kosong dari PHP tiba sebagai [], bukan {}.
    it('kelas kosong', () => {
        expect(jumlahCocok({ jumlah: 0, jurusan: [], agama: [] }, { jurusan: 'DKV', agama: null })).toBe(0)
    })

    it('menyebut sasarannya', () => {
        expect(sasaranMapel({ jurusan: 'DKV', agama: null })).toBe('DKV')
        expect(sasaranMapel({ jurusan: null, agama: 'Islam' })).toBe('Islam')
        expect(sasaranMapel({ jurusan: null, agama: null })).toBeNull()
    })
})

describe('kelompokkanMapel', () => {
    it('polos kalau semua mapel umum', () => {
        expect(kelompokkanMapel([{ id: 1, nama: 'Matematika', jurusan: null, agama: null }])).toBeNull()
    })

    it('memilah umum, jurusan, lalu agama', () => {
        const hasil = kelompokkanMapel([
            { id: 1, nama: 'Matematika', jurusan: null, agama: null },
            { id: 2, nama: 'Desain Grafis', jurusan: 'DKV', agama: null },
            { id: 3, nama: 'Agama Kristen', jurusan: null, agama: 'Kristen' },
            { id: 4, nama: 'Agama Islam', jurusan: null, agama: 'Islam' },
        ])

        expect(hasil.map((kelompok) => kelompok.judul)).toEqual(['Umum', 'DKV', 'Agama'])
        expect(hasil[2].mapel.map((satu) => satu.id)).toEqual([3, 4])
    })

    it('mapel agama saja tetap dipilah', () => {
        const hasil = kelompokkanMapel([
            { id: 1, nama: 'Matematika', jurusan: null },
            { id: 2, nama: 'Agama Islam', jurusan: null, agama: 'Islam' },
        ])

        expect(hasil.map((kelompok) => kelompok.judul)).toEqual(['Umum', 'Agama'])
    })
})

// Kelas X sekolah pemilik produk: tiap kelas satu jurusan, Farmasi dua kelas.
const kelasX = {
    tingkat: 10,
    nama: 'Kelas X',
    kelas: [
        { id: 1, nama: 'X DKV', ringkas: { jumlah: 30, jurusan: { DKV: 30 }, agama: { Islam: 28, Kristen: 2 } } },
        { id: 2, nama: 'X FARMASI A', ringkas: { jumlah: 36, jurusan: { FARMASI: 36 }, agama: { Islam: 36 } } },
        { id: 3, nama: 'X FARMASI B', ringkas: { jumlah: 35, jurusan: { FARMASI: 35 }, agama: { Islam: 33, Kristen: 2 } } },
        { id: 4, nama: 'X SPA', ringkas: { jumlah: 20, jurusan: { SPA: 20 }, agama: { Islam: 20 } } },
        { id: 5, nama: 'X TLM', ringkas: { jumlah: 25, jurusan: { TLM: 25 }, agama: { Islam: 25 } } },
    ],
}

const matematika = { nama: 'Matematika', jurusan: null, agama: null }
const dpkFarmasi = { nama: 'Dasar Program Keahlian', jurusan: 'FARMASI', agama: null }

// Kembaran Mapel::diJenjang di server.
describe('diJenjang', () => {
    it('tanpa jenjang berarti semua', () => {
        expect(diJenjang({ tingkat: null }, 11)).toBe(true)
        expect(diJenjang(null, 11)).toBe(true)
        expect(diJenjang({ tingkat: [10, 11] }, 11)).toBe(true)
        expect(diJenjang({ tingkat: [10] }, 11)).toBe(false)
    })
})

describe('kelasCocok', () => {
    it('mapel umum semua kelas, mapel jurusan hanya kelas yang punya siswanya', () => {
        expect(kelasCocok(kelasX, matematika).map((kelas) => kelas.id)).toEqual([1, 2, 3, 4, 5])
        expect(kelasCocok(kelasX, dpkFarmasi).map((kelas) => [kelas.id, kelas.cocok])).toEqual([[2, 36], [3, 35]])
        expect(kelasCocok(null, matematika)).toEqual([])
    })

    // Mapel berjenjang, keputusan pemilik produk 15 Desember 2026.
    it('kosong kalau mapelnya bukan untuk jenjang itu', () => {
        expect(kelasCocok(kelasX, { ...matematika, tingkat: [11, 12] })).toEqual([])
        expect(kelasCocok(kelasX, { ...matematika, tingkat: [10] })).toHaveLength(5)
        expect(kelasCocok(kelasX, { ...matematika, tingkat: null })).toHaveLength(5)
    })
})

// Angka di kartu Mapel untuk di Paket baru.
describe('ringkasKelompok', () => {
    it('umum seluruh jenjang, jurusan hanya kelas yang punya siswanya', () => {
        expect(ringkasKelompok(kelasX, 'Umum')).toEqual({ kelas: 5, siswa: 146 })
        expect(ringkasKelompok(kelasX, 'FARMASI')).toEqual({ kelas: 2, siswa: 71 })
        expect(ringkasKelompok(kelasX, 'TKJ')).toEqual({ kelas: 0, siswa: 0 })
    })

    it('kosong sebelum jenjang dipilih dan untuk agama', () => {
        expect(ringkasKelompok(null, 'Umum')).toBeNull()
        expect(ringkasKelompok(kelasX, 'Agama')).toBeNull()
    })
})

// Jurusan yang sudah diketuk langsung menyaring kelas walaupun mapelnya belum
// dipilih, permintaan pemilik produk 15 Desember 2026.
describe('sasaranKelompok', () => {
    it('jurusan menyaring kelas dan namanya, umum dan agama tidak', () => {
        const farmasi = sasaranKelompok('FARMASI')

        expect(kelasCocok(kelasX, farmasi).map((kelas) => kelas.nama)).toEqual(['X FARMASI A', 'X FARMASI B'])
        expect(namaPaket('UAS', farmasi, kelasX, [2, 3])).toBe('UAS - Kelas X FARMASI')
        expect(sasaranKelompok('Umum')).toBeNull()
        expect(sasaranKelompok('Agama')).toBeNull()
        expect(sasaranKelompok(null)).toBeNull()
    })
})

// Kembaran PaketUjian::namaUsulan, keputusan pemilik produk 28 November 2026.
describe('namaPaket', () => {
    it('semua kelas jenjangnya cukup Kelas X', () => {
        expect(namaPaket('UAS', matematika, kelasX, [1, 2, 3, 4, 5])).toBe('UAS - Matematika - Kelas X')
    })

    it('sebagian kelas menulis nama kelasnya', () => {
        expect(namaPaket('UAS', matematika, kelasX, [4, 1])).toBe('UAS - Matematika - X DKV + X SPA')
        expect(namaPaket('UAS', matematika, kelasX, [1, 2, 3])).toBe('UAS - Matematika - X DKV + X FARMASI A + X FARMASI B')
    })

    it('lebih dari tiga kelas ditulis dua lalu sisanya', () => {
        expect(namaPaket('UAS', matematika, kelasX, [1, 2, 3, 4])).toBe('UAS - Matematika - X DKV + X FARMASI A + 2 kelas lain')
    })

    it('mapel jurusan untuk semua kelas jurusannya menulis jurusan', () => {
        expect(namaPaket('UAS', dpkFarmasi, kelasX, [2, 3])).toBe('UAS - Dasar Program Keahlian - Kelas X FARMASI')
    })

    it('mapel jurusan untuk sebagian kelas jurusannya menulis nama kelas', () => {
        expect(namaPaket('UAS', dpkFarmasi, kelasX, [3])).toBe('UAS - Dasar Program Keahlian - X FARMASI B')
    })

    it('sasaran yang sudah ada di nama mapel tidak ditulis dua kali', () => {
        expect(namaPaket('UAS', { nama: 'DPK Farmasi', jurusan: 'FARMASI', agama: null }, kelasX, [2, 3])).toBe('UAS - DPK Farmasi - Kelas X')
        expect(namaPaket('UTS', { nama: 'Agama Kristen', jurusan: null, agama: 'Kristen' }, kelasX, [1, 3])).toBe('UTS - Agama Kristen - Kelas X')
    })

    it('mapel agama ikut aturan yang sama', () => {
        expect(namaPaket('UTS', { nama: 'Pendidikan Agama', jurusan: null, agama: 'Kristen' }, kelasX, [1, 3])).toBe('UTS - Pendidikan Agama - Kelas X Kristen')
    })

    it('belum ada kelas atau jenjang', () => {
        expect(namaPaket('UAS', matematika, kelasX, [])).toBe('UAS - Matematika - Kelas X')
        expect(namaPaket('UAS', matematika, null, [])).toBe('UAS - Matematika')
        expect(namaPaket('UAS', null, null, [])).toBe('UAS')
    })

    // Kelas yang dicentang lalu tersaring mapel tidak ikut dihitung.
    it('kelas yang tidak cocok diabaikan', () => {
        expect(namaPaket('UAS', dpkFarmasi, kelasX, [1, 2, 3])).toBe('UAS - Dasar Program Keahlian - Kelas X FARMASI')
    })
})

// Tombol Mapel untuk di PilihMapel memakai judul yang sama dengan
// kelompokkanMapel.
describe('kelompokMapel', () => {
    it('umum, jurusan, dan agama', () => {
        expect(kelompokMapel({ jurusan: null, agama: null })).toBe('Umum')
        expect(kelompokMapel({ jurusan: 'DKV', agama: null })).toBe('DKV')
        expect(kelompokMapel({ jurusan: null, agama: 'Kristen' })).toBe('Agama')
    })

    it('judulnya ada di kelompokkanMapel', () => {
        const mapel = [
            { id: 1, jurusan: null, agama: null },
            { id: 2, jurusan: 'DKV', agama: null },
            { id: 3, jurusan: null, agama: 'Islam' },
        ]
        const judul = kelompokkanMapel(mapel).map((satu) => satu.judul)

        mapel.forEach((satu) => expect(judul).toContain(kelompokMapel(satu)))
    })
})
