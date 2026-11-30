import { describe, expect, it } from 'vitest'
import { urutkanRuang } from '../../resources/js/urutRuang.js'

// Urutan server: kelas terkecil, ruang tanpa jenjang paling akhir.
const RUANG = [
    { nama: 'X DKV', tingkat: 10, keadaan: 'ditutup', perhatian: [0, 0] },
    { nama: 'X TLM', tingkat: 10, keadaan: 'berjalan', perhatian: [2, 0] },
    { nama: 'XI DKV', tingkat: 11, keadaan: 'terjadwal', perhatian: [0, 1] },
    { nama: 'XII DKV', tingkat: 12, keadaan: 'waktu_habis', perhatian: [2, 1] },
    { nama: 'Lab 1', tingkat: null, keadaan: 'berjalan', perhatian: [0, 0] },
]

const nama = (daftar) => daftar.map((satu) => satu.nama)
const urut = (cara) => nama(urutkanRuang(RUANG, cara, (satu) => satu))

describe('urutkanRuang', () => {
    it('kelas terkecil memakai urutan server apa adanya', () => {
        expect(urut('kelas')).toEqual(['X DKV', 'X TLM', 'XI DKV', 'XII DKV', 'Lab 1'])
    })

    it('kelas terbesar membalik jenjang, nama tetap urut, tanpa jenjang tetap paling akhir', () => {
        expect(urut('kelas-besar')).toEqual(['XII DKV', 'XI DKV', 'X DKV', 'X TLM', 'Lab 1'])
    })

    it('keadaan ruang: berjalan, waktu habis, belum dibuka, ditutup', () => {
        expect(urut('keadaan')).toEqual(['X TLM', 'Lab 1', 'XII DKV', 'XI DKV', 'X DKV'])
    })

    it('perlu perhatian membandingkan angka pertama dulu, lalu angka kedua', () => {
        expect(urut('perhatian')).toEqual(['XII DKV', 'X TLM', 'XI DKV', 'X DKV', 'Lab 1'])
    })

    it('pilihan yang tidak dikenal memakai urutan server', () => {
        expect(urut('lain')).toEqual(nama(RUANG))
    })
})
