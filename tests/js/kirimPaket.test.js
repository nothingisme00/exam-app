import { describe, expect, it } from 'vitest'
import { alasanBelumKirim } from '../../resources/js/soal/kirimPaket.js'

// Tombol Kirim paket guru. Yang dijaga: tombol tidak pernah hidup untuk paket
// yang pasti ditolak BobotOtomatis::periksa di server.
const pg = (lain = {}) => ({ jenis: 'pg', bobot: 1, stimulus_id: null, tetap: false, ...lain })
const banyak = (jumlah, lain) => Array.from({ length: jumlah }, () => pg(lain))

describe('alasanBelumKirim', () => {
    it('paket kosong belum bisa dikirim', () => {
        expect(alasanBelumKirim([], {})).toBe('Belum ada soal')
    })

    it('menunggu target operator', () => {
        expect(alasanBelumKirim(banyak(12), { jumlah_soal_ditulis: 30 })).toBe('Baru 12 dari 30 soal')
    })

    it('tanpa target cukup satu soal', () => {
        expect(alasanBelumKirim(banyak(1), { jumlah_soal_ditulis: null })).toBeNull()
    })

    it('soal kurang dari yang dikerjakan siswa walaupun target kosong', () => {
        expect(alasanBelumKirim(banyak(20), { jumlah_soal_ditulis: null, jumlah_soal_dikerjakan: 25 }))
            .toBe('Baru 20 soal, siswa mengerjakan 25')
    })

    it('soal yang tidak diacak melebihi yang dikerjakan', () => {
        const alasan = alasanBelumKirim(banyak(30, { tetap: true }), { jumlah_soal_ditulis: 30, jumlah_soal_dikerjakan: 25 })

        expect(alasan).toContain('ada 30, siswa hanya mengerjakan 25')
    })

    it('soal cerita dan esai ikut dihitung selalu ikut', () => {
        const soal = [...banyak(20, { stimulus_id: 4 }), ...banyak(3, { jenis: 'esai', bobot: 10 }), ...banyak(7)]

        expect(alasanBelumKirim(soal, { jumlah_soal_ditulis: 30, jumlah_soal_dikerjakan: 22 })).toContain('ada 23')
        expect(alasanBelumKirim(soal, { jumlah_soal_ditulis: 30, jumlah_soal_dikerjakan: 23 })).toBeNull()
    })

    it('tanpa pengacak semua soal ikut, jadi soal cerita tidak pernah melebihi', () => {
        expect(alasanBelumKirim(banyak(10, { stimulus_id: 1 }), { jumlah_soal_ditulis: 10, jumlah_soal_dikerjakan: null })).toBeNull()
    })

    it('esai yang menghabiskan nilai menahan kirim', () => {
        const soal = [...banyak(10, { jenis: 'esai', bobot: 10 }), pg()]

        expect(alasanBelumKirim(soal, { jumlah_soal_ditulis: 11 })).toBe('Esai terlalu banyak, kurangi supaya soal lain bernilai')
    })

    it('soal yang sedang ditulis menahan kirim paling akhir', () => {
        expect(alasanBelumKirim(banyak(2), {}, true)).toBe('Simpan dulu soal yang sedang ditulis')
    })
})
