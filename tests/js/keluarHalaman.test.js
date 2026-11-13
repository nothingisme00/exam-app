import { describe, expect, it } from 'vitest'
import { catatanKeluar, keluarBaru, perluSegarPenuh, PUTARAN_PENUH } from '../../resources/js/keluarHalaman.js'

describe('keluar halaman di papan pantau', () => {
    it('muat pertama tidak dianggap baru', () => {
        expect(keluarBaru(null, [{ id: 1, jumlah_keluar: 3 }])).toEqual([])
    })

    it('hanya siswa yang hitungannya naik', () => {
        const lama = catatanKeluar([
            { id: 1, jumlah_keluar: 2 },
            { id: 2, jumlah_keluar: 0 },
            { id: 3, jumlah_keluar: null },
        ])

        expect(keluarBaru(lama, [
            { id: 1, jumlah_keluar: 2 },
            { id: 2, jumlah_keluar: 1 },
            { id: 3, jumlah_keluar: 1 },
        ])).toEqual([2, 3])
    })

    // Siswa yang ditambahkan operator di tengah ujian dan sudah pernah keluar
    // halaman ikut terbaca.
    it('siswa baru di daftar yang sudah keluar ikut terbaca', () => {
        const lama = catatanKeluar([{ id: 1, jumlah_keluar: 0 }])

        expect(keluarBaru(lama, [{ id: 1, jumlah_keluar: 0 }, { id: 9, jumlah_keluar: 1 }])).toEqual([9])
        expect(keluarBaru(lama, [{ id: 9, jumlah_keluar: 0 }])).toEqual([])
    })

    // Tanya ringkas tiap 5 detik. Daftar lengkap hanya kalau penandanya
    // berubah, gagal dibaca, atau tiap putaran keenam.
    it('daftar lengkap hanya kalau ada yang berubah', () => {
        expect(perluSegarPenuh(1, 'a', 'a')).toBe(false)
        expect(perluSegarPenuh(2, 'b', 'a')).toBe(true)
        expect(perluSegarPenuh(3, null, 'a')).toBe(true)
        expect(perluSegarPenuh(PUTARAN_PENUH, 'a', 'a')).toBe(true)
    })
})
