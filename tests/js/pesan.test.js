import { describe, expect, it } from 'vitest'
import {
    LANGKAH_TERKUNCI,
    PESAN_KODE,
    PESAN_KODE_TANPA_PENGAWAS,
    PESAN_LAYAR_BISA_MATI,
    PESAN_PERLU_TOKEN,
    PESAN_SANDI_BERUBAH,
    PESAN_SEBELUM_MULAI,
    PESAN_SEMUA_TERSIMPAN,
    PESAN_TERKUNCI,
    PESAN_TERTUNDA,
    PESAN_WAKTU_HABIS,
    bentukWaktu,
    langkahTerkunci,
    mintaTolong,
    pesanKumpulkanNanti,
    pesanPerluToken,
    pesanSandiBerubah,
    pesanTertinggal,
    pesanTertinggalDiBeranda,
    terjemahkan,
} from '../../resources/js/ujian/pesan.js'

// Kalimat untuk ruang di sekolah yang mematikan mode pengawas, 27 November
// 2026. Dipakai dua tes di bawah.
const TANPA_PENGAWAS = [
    ...Object.keys(PESAN_KODE).map((kode) => terjemahkan(kode, false)),
    ...langkahTerkunci(false),
    pesanPerluToken(false),
    pesanSandiBerubah(false),
    pesanTertinggal(3, false),
    pesanTertinggalDiBeranda(3, false),
    mintaTolong(false),
    // Dipakai kedua mode, jadi juga tidak boleh menyebut pengawas.
    PESAN_SEBELUM_MULAI,
    PESAN_LAYAR_BISA_MATI,
]

// Satu siswa yang melihat kata gagal akan membuat satu ruangan ikut panik
// dalam waktu kurang dari satu menit. Aturan ini dijaga tes supaya tidak
// tergelincir saat kalimatnya diperbaiki nanti.
describe('kalimat untuk layar siswa', () => {
    const TERLARANG = ['gagal', 'error', 'galat', 'invalid', 'failed']

    it('tidak pernah memakai kata gagal atau error', () => {
        const semua = [
            ...Object.values(PESAN_KODE),
            PESAN_TERKUNCI,
            PESAN_PERLU_TOKEN,
            ...LANGKAH_TERKUNCI,
            PESAN_TERTUNDA,
            PESAN_WAKTU_HABIS,
            PESAN_SEMUA_TERSIMPAN,
            PESAN_SANDI_BERUBAH,
            pesanTertinggal(3),
            pesanTertinggalDiBeranda(3),
            pesanKumpulkanNanti(10),
            terjemahkan('entah apa'),
            ...TANPA_PENGAWAS,
        ]

        semua.forEach((kalimat) => {
            TERLARANG.forEach((kata) => {
                expect(kalimat.toLowerCase()).not.toContain(kata)
            })
        })
    })

    // Di ruang tanpa pengawas tidak ada yang bisa dipanggil sebagai pengawas,
    // dan yang membuka layar terkunci adalah operator.
    it('ruang tanpa pengawas tidak pernah menyebut pengawas', () => {
        TANPA_PENGAWAS.forEach((kalimat) => expect(kalimat.toLowerCase()).not.toContain('pengawas'))

        expect(langkahTerkunci(false).join(' ')).toContain('Operator menekan Izinkan lanjut')
        expect(Object.keys(PESAN_KODE)).toEqual(expect.arrayContaining(Object.keys(PESAN_KODE_TANPA_PENGAWAS)))
    })

    // Bawaan tetap kalimat lama, supaya sekolah yang memakai pengawas tidak
    // berubah satu huruf pun.
    it('bawaannya tetap kalimat dengan pengawas', () => {
        expect(langkahTerkunci()).toEqual(LANGKAH_TERKUNCI)
        expect(pesanPerluToken()).toBe(PESAN_PERLU_TOKEN)
        expect(pesanSandiBerubah()).toBe(PESAN_SANDI_BERUBAH)
        expect(terjemahkan('belum_hadir')).toBe(PESAN_KODE.belum_hadir)
        expect(pesanTertinggal(3)).toBe('Ada 3 jawaban yang belum terkirim. Panggil pengawas.')
        expect(pesanTertinggalDiBeranda(3)).toContain('Panggil pengawas sebelum memulai ujian lain.')
    })

    it('kode yang tidak dikenal tetap menghasilkan kalimat yang menenangkan', () => {
        const kalimat = terjemahkan('kode_yang_belum_ada')

        expect(kalimat).toContain('tetap aman di perangkat')
    })

    it('setiap kode penolakan dari PRD punya kalimatnya', () => {
        const KODE = [
            'token_salah',
            'sesi_belum_dibuka',
            'di_luar_jadwal',
            'bukan_peserta',
            'belum_hadir',
            'sesi_pindah',
            'sudah_dikumpulkan',
            'waktu_habis',
            'terlalu_sering',
            'perlu_masuk',
        ]

        KODE.forEach((kode) => expect(PESAN_KODE[kode]).toBeTruthy())
    })

    it('hitung mundur ditulis menit dan detik dua angka', () => {
        expect(bentukWaktu(5400)).toBe('90:00')
        expect(bentukWaktu(65)).toBe('01:05')
        expect(bentukWaktu(0)).toBe('00:00')
        expect(bentukWaktu(null)).toBe('--:--')
    })
})
