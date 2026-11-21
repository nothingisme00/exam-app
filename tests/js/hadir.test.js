import { describe, expect, it } from 'vitest'
import { cocokCari, kelompokkanHadir, nomorUrut } from '../../resources/js/hadir.js'

const siswa = (nama, kelas, mapel) => ({ id: nama, nama, kelas, mapel })

describe('daftar hadir per mapel', () => {
    it('ruang satu mapel tetap satu kelompok, urut kelas lalu nama', () => {
        const hasil = kelompokkanHadir([
            siswa('Siti', 'X DKV 2', 'Matematika'),
            siswa('Budi', 'X DKV 10', 'Matematika'),
            siswa('Andi', 'X DKV 2', 'Matematika'),
        ])

        expect(hasil).toHaveLength(1)
        expect(hasil[0].peserta.map((orang) => orang.nama)).toEqual(['Andi', 'Siti', 'Budi'])
    })

    it('ruang dua mapel jadi dua kelompok urut abjad', () => {
        const hasil = kelompokkanHadir([
            siswa('Siti', 'X DKV 1', 'Matematika'),
            siswa('Citra', 'XI TKJ 2', 'Bahasa Inggris'),
        ])

        expect(hasil.map((satu) => satu.mapel)).toEqual(['Bahasa Inggris', 'Matematika'])
    })

    it('dua agama di satu kelas jadi dua kelompok', () => {
        const hasil = kelompokkanHadir([
            siswa('Siti', 'X DKV 1', 'Agama Islam'),
            siswa('Maria', 'X DKV 1', 'Agama Kristen'),
            siswa('Ahmad', 'X DKV 1', 'Agama Islam'),
        ])

        expect(hasil.map((satu) => [satu.mapel, satu.peserta.length])).toEqual([['Agama Islam', 2], ['Agama Kristen', 1]])
    })
})

describe('nomor urut dan cari', () => {
    it('nomor mengikuti kelas lalu nama, bukan urutan kiriman', () => {
        const nomor = nomorUrut([
            siswa('Siti', 'X DKV 1', 'Matematika'),
            siswa('Budi', 'X DKV 2', 'Matematika'),
            siswa('Andi', 'X DKV 1', 'Matematika'),
        ])

        expect([...nomor]).toEqual([['Andi', 1], ['Siti', 2], ['Budi', 3]])
    })

    // Sama dengan lembar cetak, yang mulai dari 1 di tiap mapel.
    it('ruang gabungan mulai dari 1 lagi di tiap mapel', () => {
        const nomor = nomorUrut([
            siswa('Siti', 'X DKV 1', 'Matematika'),
            siswa('Citra', 'XI TKJ 2', 'Bahasa Inggris'),
            siswa('Dewi', 'XI TKJ 2', 'Bahasa Inggris'),
            siswa('Andi', 'X DKV 1', 'Matematika'),
        ])

        expect([...nomor]).toEqual([['Citra', 1], ['Dewi', 2], ['Andi', 1], ['Siti', 2]])
    })

    // Kembar dengan test_urutan_nama_tidak_membedakan_huruf_besar di
    // DaftarHadirTest, supaya nomor papan sama dengan nomor lembar cetak.
    it('huruf besar tidak mengubah urutan nama', () => {
        const nomor = nomorUrut([
            siswa('Siti Rahma', 'XII DKV 1', 'Matematika'),
            siswa('ANDI SAPUTRA', 'XII DKV 1', 'Matematika'),
            siswa('Ahmad Fauzi', 'XII DKV 1', 'Matematika'),
        ])

        expect([...nomor]).toEqual([['Ahmad Fauzi', 1], ['ANDI SAPUTRA', 2], ['Siti Rahma', 3]])
    })

    it('cari membaca nama di mana saja dan awal username', () => {
        const orang = { nama: 'Siti Rahma', identitas: 'hkrt48297' }

        expect(cocokCari(orang, '')).toBe(true)
        expect(cocokCari(orang, ' rahma ')).toBe(true)
        expect(cocokCari(orang, 'HKRT')).toBe(true)
        expect(cocokCari(orang, '48297')).toBe(false)
        expect(cocokCari(orang, 'budi')).toBe(false)
    })
})
