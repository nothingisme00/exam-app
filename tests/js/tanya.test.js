import { describe, expect, it, vi } from 'vitest'
import { jawabPertanyaan, pertanyaan, tanya } from '../../resources/js/tanya.js'

// Vue lengkap menolak dimuat di atas dokumen palsu dari persiapan.js. Yang
// dipakai tanya.js hanya ref, jadi cukup bagian reaktifnya.
vi.mock('vue', () => import('@vue/reactivity'))

// Pengganti confirm(). Kalau jawabannya tertukar, tombol Batal ikut
// menghapus data, jadi arah jawabannya dijaga di sini.
describe('kartu konfirmasi', () => {
    it('membuka kartu dengan tulisan tombol dari pemanggil', () => {
        tanya('Hapus kelas X?', { tombol: 'Hapus', bahaya: true })

        expect(pertanyaan.value).toMatchObject({ isi: 'Hapus kelas X?', tombol: 'Hapus', bahaya: true })
        jawabPertanyaan(false)
    })

    it('menjawab ya lalu menutup kartu', async () => {
        const jawaban = tanya('Kunci paket ini?')
        jawabPertanyaan(true)

        expect(await jawaban).toBe(true)
        expect(pertanyaan.value).toBeNull()
    })

    it('menjawab tidak saat dibatalkan', async () => {
        const jawaban = tanya('Hapus kelas X?')
        jawabPertanyaan(false)

        expect(await jawaban).toBe(false)
        expect(pertanyaan.value).toBeNull()
    })
})
