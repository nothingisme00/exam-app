import { describe, expect, it } from 'vitest'
import { alasanBelumKirim, hitungSelaluIkut } from '../../resources/js/soal/kirimPaket.js'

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

    // Kasus foto pemilik produk 20 November 2026: guru menahan semua soal
    // supaya urutan jenisnya tetap, padahal paketnya punya 5 pengacak.
    it('soal yang tidak diacak melebihi yang dikerjakan', () => {
        expect(alasanBelumKirim(banyak(30, { tetap: true }), { jumlah_soal_ditulis: 30, jumlah_soal_dikerjakan: 25 }))
            .toBe('30 soal tidak diacak, siswa hanya mengerjakan 25. Kosongkan nomor 5 soal di Pilih soal yang tidak diacak')
    })

    it('soal cerita dan esai ikut dihitung selalu ikut', () => {
        const soal = [...banyak(20, { stimulus_id: 4 }), ...banyak(3, { jenis: 'esai', bobot: 10 }), ...banyak(7)]

        expect(alasanBelumKirim(soal, { jumlah_soal_ditulis: 30, jumlah_soal_dikerjakan: 22 }))
            .toBe('3 esai dan 20 soal cerita selalu dikerjakan, siswa hanya mengerjakan 22. Kurangi 1')
        expect(alasanBelumKirim(soal, { jumlah_soal_ditulis: 30, jumlah_soal_dikerjakan: 23 })).toBeNull()
    })

    it('soal cerita yang juga ditahan dihitung sekali', () => {
        const soal = [...banyak(4, { stimulus_id: 1, tetap: true }), pg({ tetap: true }), ...banyak(5)]

        expect(hitungSelaluIkut(soal)).toEqual({ esai: 0, cerita: 4, tidakDiacak: 1, jumlah: 5 })
    })

    it('tanpa pengacak semua soal ikut, jadi soal cerita tidak pernah melebihi', () => {
        expect(alasanBelumKirim(banyak(10, { stimulus_id: 1 }), { jumlah_soal_ditulis: 10, jumlah_soal_dikerjakan: null })).toBeNull()
    })

    it('esai yang menghabiskan nilai menahan kirim', () => {
        const soal = [...banyak(10, { jenis: 'esai', bobot: 10 }), pg()]

        expect(alasanBelumKirim(soal, { jumlah_soal_ditulis: 11 })).toBe('Esai terlalu banyak, kurangi supaya soal lain bernilai')
    })

    // Tipe soal dari operator, 22 November 2026. Kembar dengan ajukan.
    it('tiap tipe yang dicentang wajib ada satu soal', () => {
        expect(alasanBelumKirim(banyak(2), { jumlah_soal_ditulis: 2, jenis_soal_boleh: ['pg', 'esai'] }, false, 'UAS'))
            .toBe('Belum ada soal Esai')
        expect(alasanBelumKirim([pg(), pg({ jenis: 'esai', bobot: 10 })], { jumlah_soal_ditulis: 2, jenis_soal_boleh: ['pg', 'esai'] })).toBeNull()
    })

    it('tipe terlarang hasil salin menyebut berapa yang dibuang', () => {
        const soal = [pg(), pg({ jenis: 'pgk' }), pg({ jenis: 'pgk' })]

        expect(alasanBelumKirim(soal, { jumlah_soal_ditulis: 3, jenis_soal_boleh: ['pg'] }, false, 'PAS'))
            .toBe('Ketentuan PAS tanpa PG kompleks, buang 2 soal')
    })

    it('paket tanpa ketentuan tipe boleh semua tipe', () => {
        expect(alasanBelumKirim([pg({ jenis: 'kategori' })], { jenis_soal_boleh: null })).toBeNull()
    })

    it('soal yang sedang ditulis menahan kirim paling akhir', () => {
        expect(alasanBelumKirim(banyak(2), {}, true)).toBe('Simpan dulu soal yang sedang ditulis')
    })
})
