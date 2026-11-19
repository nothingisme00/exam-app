import { describe, expect, it } from 'vitest'
import { ditahan, geserBlok, geserDalamBlok, pindahBlok, pindahDalamBlok, susunBlok, susunTetap } from '../../resources/js/soal/urutan.js'

// Soal 1 lepas, soal 2 sampai 4 satu cerita, soal 5 lepas.
const soal = [
    { id: 1, stimulus_id: null, tetap: false },
    { id: 2, stimulus_id: 9, tetap: false },
    { id: 3, stimulus_id: 9, tetap: false },
    { id: 4, stimulus_id: 9, tetap: false },
    { id: 5, stimulus_id: null, tetap: false },
]

const id = (daftar) => daftar.map((satu) => satu.id)

describe('urutan soal guru', () => {
    it('membaca soal satu cerita sebagai satu blok', () => {
        const blok = susunBlok(soal)

        expect(blok.map((satu) => id(satu.soal))).toEqual([[1], [2, 3, 4], [5]])
        expect(blok.map((satu) => satu.mulai)).toEqual([0, 1, 4])
        expect(blok[1].cerita).toBe(9)
    })

    it('soal lepas melompati satu cerita utuh', () => {
        expect(id(geserBlok(soal, 0, 1))).toEqual([2, 3, 4, 1, 5])
        expect(id(geserBlok(soal, 2, -1))).toEqual([1, 5, 2, 3, 4])
    })

    it('cerita digeser utuh', () => {
        expect(id(geserBlok(soal, 1, -1))).toEqual([2, 3, 4, 1, 5])
    })

    it('blok paling ujung tidak bergeser', () => {
        expect(geserBlok(soal, 0, -1)).toBe(soal)
        expect(geserBlok(soal, 2, 1)).toBe(soal)
    })

    it('anggota cerita hanya bergeser di dalam ceritanya', () => {
        expect(id(geserDalamBlok(soal, 2, -1))).toEqual([1, 3, 2, 4, 5])
        expect(geserDalamBlok(soal, 1, -1)).toBe(soal)
        expect(geserDalamBlok(soal, 3, 1)).toBe(soal)
    })

    // Soal baru yang ditulis ke cerita yang sudah ditahan belum bertanda,
    // tapi ceritanya tetap dihitung ditahan seperti di server.
    it('cerita dianggap ditahan kalau satu soalnya ditahan', () => {
        const sebagian = soal.map((satu) => (satu.id === 2 ? { ...satu, tetap: true } : satu))

        expect(ditahan(susunBlok(sebagian)[1])).toBe(true)
        expect(ditahan(susunBlok(soal)[1])).toBe(false)
    })

    const tetap = (daftar) => daftar.filter((satu) => satu.tetap).map((satu) => satu.id)

    it('soal yang dicentang tampil di nomor yang diminta', () => {
        const hasil = susunTetap(soal, { 5: 1 })

        expect(id(hasil)).toEqual([5, 1, 2, 3, 4])
        expect(tetap(hasil)).toEqual([5])
    })

    it('cerita dicentang dan dipindah utuh', () => {
        const hasil = susunTetap(soal, { 2: 3 })

        expect(id(hasil)).toEqual([1, 5, 2, 3, 4])
        expect(tetap(hasil)).toEqual([2, 3, 4])
    })

    // Cerita tiga soal tidak muat sebelum nomor 2, jadi soal lepas yang muat
    // didahulukan dan nomor tujuannya tetap tepat.
    it('soal lepas yang muat didahulukan supaya nomornya tepat', () => {
        const lain = [
            { id: 2, stimulus_id: 9, tetap: false },
            { id: 3, stimulus_id: 9, tetap: false },
            { id: 4, stimulus_id: 9, tetap: false },
            { id: 1, stimulus_id: null, tetap: false },
            { id: 5, stimulus_id: null, tetap: false },
        ]

        expect(id(susunTetap(lain, { 5: 2 }))).toEqual([1, 5, 2, 3, 4])
    })

    it('dua soal yang minta nomor sama ditaruh berurutan', () => {
        expect(id(susunTetap(soal, { 1: 1, 5: 1 }))).toEqual([1, 5, 2, 3, 4])
    })

    it('nomor yang tidak bisa dipakai bergeser ke nomor sesudahnya', () => {
        const lain = [
            { id: 2, stimulus_id: 9, tetap: false },
            { id: 3, stimulus_id: 9, tetap: false },
            { id: 4, stimulus_id: 9, tetap: false },
            { id: 1, stimulus_id: null, tetap: false },
        ]

        expect(id(susunTetap(lain, { 1: 2 }))).toEqual([2, 3, 4, 1])
    })

    it('nomor melewati jumlah soal ditaruh paling akhir', () => {
        expect(id(susunTetap(soal, { 1: 99 }))).toEqual([2, 3, 4, 5, 1])
    })

    it('soal yang tidak dicentang dilepas tandanya', () => {
        const semua = soal.map((satu) => ({ ...satu, tetap: true }))

        expect(tetap(susunTetap(semua, { 5: 5 }))).toEqual([5])
        expect(id(susunTetap(semua, {}))).toEqual([1, 2, 3, 4, 5])
    })
})

// Seret untuk mengurutkan, 19 November 2026. Aturan bloknya sama dengan
// tombol naik dan turun.
describe('seret soal', () => {
    it('blok berpindah ke letak mana saja', () => {
        expect(id(pindahBlok(soal, 0, 2))).toEqual([2, 3, 4, 5, 1])
        expect(id(pindahBlok(soal, 2, 0))).toEqual([5, 1, 2, 3, 4])
        expect(id(pindahBlok(soal, 1, 2))).toEqual([1, 5, 2, 3, 4])
    })

    it('tidak berpindah mengembalikan daftar yang sama', () => {
        expect(pindahBlok(soal, 1, 1)).toBe(soal)
        expect(pindahBlok(soal, 0, 3)).toBe(soal)
    })

    it('anggota cerita hanya berpindah di dalam ceritanya', () => {
        expect(id(pindahDalamBlok(soal, 1, 3))).toEqual([1, 3, 4, 2, 5])
        expect(id(pindahDalamBlok(soal, 3, 1))).toEqual([1, 4, 2, 3, 5])
        expect(pindahDalamBlok(soal, 1, 0)).toBe(soal)
        expect(pindahDalamBlok(soal, 0, 1)).toBe(soal)
    })

    it('tanda tidak diacak ikut soalnya', () => {
        const tetap = soal.map((satu) => ({ ...satu, tetap: satu.id === 1 }))

        expect(pindahBlok(tetap, 0, 2).at(-1)).toEqual({ id: 1, stimulus_id: null, tetap: true })
    })
})
