import { describe, expect, it, vi } from 'vitest'
import { tanyaRilis } from '../../resources/js/rilis.js'
import { jawabPertanyaan, pertanyaan } from '../../resources/js/tanya.js'

vi.mock('vue', () => import('@vue/reactivity'))

const info = (ganti = {}) => ({ siswa: 30, tampilkan_nilai: true, perlu_diperiksa: 0, ...ganti })

// Peringatan kunci salah dulu hanya ada di tab Analisis soal, jadi guru bisa
// merilis nilai yang kuncinya salah tanpa pernah melihatnya.
describe('kartu tanya Rilis nilai', () => {
    it('tanpa soal bermasalah cukup Rilis atau Batal', async () => {
        const jawaban = tanyaRilis('UAS Matematika', info())

        expect(pertanyaan.value).toMatchObject({ tombol: 'Rilis', batal: 'Batal' })
        expect(pertanyaan.value.isi).toContain('siswa langsung bisa melihat nilainya')
        jawabPertanyaan(false)

        expect(await jawaban).toBeNull()
    })

    it('tidak menjanjikan siswa melihat nilai kalau operator tidak mengizinkan', () => {
        tanyaRilis('UAS Matematika', info({ tampilkan_nilai: false }))

        expect(pertanyaan.value.isi).toContain('hanya masuk rekap')
        jawabPertanyaan(false)
    })

    it('menyebut soal yang mungkin salah kunci dan menawarkan Periksa soal', async () => {
        const jawaban = tanyaRilis('UAS Matematika', info({ perlu_diperiksa: 3 }))

        expect(pertanyaan.value).toMatchObject({ tombol: 'Rilis saja', batal: 'Periksa soal' })
        expect(pertanyaan.value.isi).toContain('3 soal di UAS Matematika mungkin salah kunci')
        jawabPertanyaan(true)

        expect(await jawaban).toBe('rilis')
    })

    it('menutup kartu berarti periksa dulu, bukan merilis', async () => {
        const jawaban = tanyaRilis('UAS Matematika', info({ perlu_diperiksa: 1 }))
        jawabPertanyaan(false)

        expect(await jawaban).toBe('periksa')
    })
})
