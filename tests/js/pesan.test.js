import { describe, expect, it } from 'vitest'
import {
    LANGKAH_TERKUNCI,
    PESAN_KODE,
    PESAN_PERLU_TOKEN,
    PESAN_SANDI_BERUBAH,
    PESAN_SEMUA_TERSIMPAN,
    PESAN_TERKUNCI,
    PESAN_TERTUNDA,
    PESAN_WAKTU_HABIS,
    bentukWaktu,
    pesanKumpulkanNanti,
    pesanTertinggal,
    pesanTertinggalDiBeranda,
    terjemahkan,
} from '../../resources/js/ujian/pesan.js'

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
        ]

        semua.forEach((kalimat) => {
            TERLARANG.forEach((kata) => {
                expect(kalimat.toLowerCase()).not.toContain(kata)
            })
        })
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
