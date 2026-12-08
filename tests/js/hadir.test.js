import { describe, expect, it } from 'vitest'
import { cocokCari, kelompokkanHadir, nomorUrut, pilahMapel, satuPerSiswa } from '../../resources/js/hadir.js'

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

// Nomor ikut baris buku absen seisi kelas yang dikirim server, keputusan
// pemilik produk 30 November 2026, sama dengan lembar cetaknya.
describe('nomor urut dan cari', () => {
    const absen = (nama, kelas, mapel, baris) => ({ ...siswa(nama, kelas, mapel), absen: baris })

    it('nomor adalah absen, dan urutan ikut kelas lalu absen', () => {
        const peserta = [
            absen('Siti', 'X DKV 1', 'Matematika', 4),
            absen('Budi', 'X DKV 2', 'Matematika', 1),
            absen('Andi', 'X DKV 1', 'Matematika', 1),
        ]

        expect([...nomorUrut(peserta)]).toEqual([['Andi', 1], ['Siti', 4], ['Budi', 1]])
        expect(kelompokkanHadir(peserta)[0].peserta.map((orang) => orang.nama)).toEqual(['Andi', 'Siti', 'Budi'])
    })

    // Kelas dibagi di absen 15 dan Budi baris 7 ujian agama lain: lembar Agama
    // Islam tidak bernomor ulang, dan ruang kedua melanjutkan nomornya.
    it('siswa mapel lain meninggalkan celah, nomor tidak diulang dari 1', () => {
        const nomor = nomorUrut([
            absen('Fajar', 'X DKV 1', 'Agama Islam', 6),
            absen('Budi', 'X DKV 1', 'Agama Kristen', 7),
            absen('Gita', 'X DKV 1', 'Agama Islam', 8),
            absen('Sari', 'X DKV 1', 'Agama Islam', 16),
        ])

        expect([...nomor]).toEqual([['Fajar', 6], ['Gita', 8], ['Sari', 16], ['Budi', 7]])
    })

    it('absen sama mengurutkan nama tanpa membedakan huruf besar', () => {
        const hasil = kelompokkanHadir([
            absen('Siti Rahma', 'XII DKV 1', 'Matematika', null),
            absen('ANDI SAPUTRA', 'XII DKV 1', 'Matematika', 2),
            absen('Ahmad Fauzi', 'XII DKV 1', 'Matematika', 2),
        ])

        expect(hasil[0].peserta.map((orang) => orang.nama)).toEqual(['Ahmad Fauzi', 'ANDI SAPUTRA', 'Siti Rahma'])
    })

    it('siswa tanpa kelas tidak bernomor', () => {
        expect(nomorUrut([absen('Siti', '', 'Matematika', null)]).get('Siti')).toBeNull()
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

// Daftar siswa sesudah ruang dibuka dipilah per mapel di ruang campur,
// keputusan pemilik produk 2 Desember 2026.
describe('daftar siswa per mapel di papan pantau', () => {
    it('mapel urut abjad, urutan server di dalamnya tetap', () => {
        const hasil = pilahMapel([
            siswa('Zaki', 'X DKV', 'Agama Kristen'),
            siswa('Rina', 'X DKV', 'Agama Islam'),
            siswa('Andi', 'X DKV', 'Agama Kristen'),
            siswa('Budi', 'X DKV', 'Agama Islam'),
        ])

        expect(hasil.map((satu) => [satu.mapel, satu.peserta.map((orang) => orang.nama)])).toEqual([
            ['Agama Islam', ['Rina', 'Budi']],
            ['Agama Kristen', ['Zaki', 'Andi']],
        ])
    })

    it('ruang satu mapel tetap satu kelompok', () => {
        expect(pilahMapel([siswa('Siti', 'X DKV', 'Matematika'), siswa('Andi', 'X TKJ', 'Matematika')])).toHaveLength(1)
    })
})

describe('satu kartu per siswa susulan', () => {
    const urutan = (ke) => [0, 1, 2].map((i) => ({ mapel: 'M' + i, selesai: i < ke, ini: i === ke }))

    it('siswa susulan disisakan di giliran terakhirnya, siswa lain tidak tersentuh', () => {
        const hasil = satuPerSiswa([
            { id: 1, identitas: 'siti', urutan: urutan(0) },
            { id: 2, identitas: 'budi', urutan: null },
            { id: 3, identitas: 'siti', urutan: urutan(1) },
        ])

        expect(hasil.map((orang) => orang.id)).toEqual([2, 3])
    })
})
