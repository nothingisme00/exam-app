import { describe, expect, it } from 'vitest'
import {
    akhir, buangTerkirim, harian, hitung, kalimat, keNilai, nilaiHarian, saringAngka, tambahAntrean,
} from '../../resources/js/nilai.js'

// Contoh yang sama dipakai tests/Unit/NilaiRaporTest.php, karena rumusnya
// kembar dengan App\Support\NilaiRapor.
const BOBOT = { harian: 40, uts: 30, uas: 30 }

const ATURAN = {
    bobot: BOBOT,
    batas_atas: 85,
    batas_bawah: 70,
    kalimat_atas: 'Sangat baik.',
    kalimat_tengah: 'Baik.',
    kalimat_bawah: 'Perlu bimbingan.',
}

// Keputusan pemilik produk: kolom kosong dihitung nol, jadi Andi yang punya
// empat dari enam nilai dibagi enam.
describe('nilai harian', () => {
    it('membagi dengan jumlah kolom, bukan jumlah yang terisi', () => {
        expect(harian([80, 70, 90, 60], 6)).toBe(50)
    })

    it('kosong kalau buku belum punya kolom', () => {
        expect(harian([], 0)).toBeNull()
    })
})

describe('nilai akhir', () => {
    it('rata rata berbobot', () => {
        expect(akhir(BOBOT, { harian: 75, uts: 80, uas: 90 }, 'akhir')).toBe(81)
    })

    // Kirim dengan UAS kosong tetap boleh, bagiannya tidak ikut dihitung.
    it('bagian yang kosong tidak ikut dihitung', () => {
        expect(akhir(BOBOT, { harian: 75, uts: 80, uas: null }, 'akhir')).toBe(77)
    })

    it('tengah semester hanya harian dan UTS', () => {
        expect(akhir(BOBOT, { harian: 75, uts: 80, uas: 90 }, 'tengah')).toBe(77)
    })

    it('kosong kalau tidak ada yang terisi', () => {
        expect(akhir(BOBOT, { harian: null, uts: null, uas: null }, 'akhir')).toBeNull()
    })

    it('dibulatkan', () => {
        expect(akhir(BOBOT, { harian: 50, uts: 81, uas: 82 }, 'akhir')).toBe(69)
    })
})

describe('kalimat capaian', () => {
    it('dipilih dari rentang nilai', () => {
        expect(kalimat(ATURAN, 85, null)).toBe('Sangat baik.')
        expect(kalimat(ATURAN, 70, null)).toBe('Baik.')
        expect(kalimat(ATURAN, 69, null)).toBe('Perlu bimbingan.')
    })

    it('kalimat pengganti menang', () => {
        expect(kalimat(ATURAN, 90, 'Rajin sekali.')).toBe('Rajin sekali.')
    })

    it('kosong kalau nilainya kosong', () => {
        expect(kalimat(ATURAN, null, null)).toBeNull()
    })
})

describe('hitung satu siswa', () => {
    // Angka pengganti remedial menang atas nilai dari ujian.
    it('memakai angka pengganti UTS', () => {
        const baris = {
            harian: { 1: 80, 2: 70 },
            uts: { aplikasi: 40, ganti: 75 },
            uas: { aplikasi: 90, ganti: null },
            deskripsi: null,
        }

        expect(hitung(ATURAN, baris, 2, 'akhir')).toEqual({ nilai: 80, deskripsi: 'Baik.' })
    })

    // Kolom ulangan harian memakai angka pengganti guru, kalau kosong angka
    // dari ulangannya, kalau kosong juga nol. Harian (80 + 60 + 90 + 0) / 4.
    it('memakai nilai ulangan harian', () => {
        const baris = {
            harian: { 1: 80, 3: 90 },
            ulangan: { 2: { aplikasi: 60, menunggu: false }, 3: { aplikasi: 40, menunggu: false } },
            uts: { aplikasi: 80, ganti: null },
            uas: { aplikasi: 90, ganti: null },
            deskripsi: null,
        }

        expect(nilaiHarian(baris)).toEqual({ 1: 80, 2: 60, 3: 90 })
        expect(hitung(ATURAN, baris, 4, 'akhir')).toEqual({ nilai: 74, deskripsi: 'Baik.' })
    })

    // Larik kosong dari PHP sampai ke layar sebagai [], bukan {}.
    it('aman kalau belum ada ulangan', () => {
        expect(nilaiHarian({ harian: [], ulangan: [] })).toEqual({})
    })
})

describe('isian angka', () => {
    it('membuang selain angka dan membatasi 100', () => {
        expect(saringAngka('8a5')).toBe('85')
        expect(saringAngka('855')).toBe('100')
        expect(saringAngka('')).toBe('')
    })

    it('kosong berarti dihapus', () => {
        expect(keNilai('')).toBeNull()
        expect(keNilai('0')).toBe(0)
    })
})

// Angka yang diketik ulang selagi kiriman di jalan tidak boleh ikut dibuang.
describe('antrean simpan', () => {
    it('siswa dan kolom yang sama cukup sekali dengan angka terakhir', () => {
        let antrean = tambahAntrean([], { siswa_id: 1, kolom: '5', nilai: 7 })
        antrean = tambahAntrean(antrean, { siswa_id: 1, kolom: '5', nilai: 70 })

        expect(antrean).toEqual([{ siswa_id: 1, kolom: '5', nilai: 70 }])
    })

    it('yang diketik ulang selagi dikirim tetap menunggu', () => {
        const dikirim = [{ siswa_id: 1, kolom: '5', nilai: 70 }, { siswa_id: 2, kolom: '5', nilai: 80 }]
        const sekarang = [{ siswa_id: 1, kolom: '5', nilai: 75 }, { siswa_id: 2, kolom: '5', nilai: 80 }]

        expect(buangTerkirim(sekarang, dikirim)).toEqual([{ siswa_id: 1, kolom: '5', nilai: 75 }])
    })
})
