import { describe, expect, it } from 'vitest'
import { jumlahCocok, kelompokkanMapel, sasaranMapel } from '../../resources/js/mapel.js'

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
