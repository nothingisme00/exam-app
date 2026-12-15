import { describe, expect, it, vi } from 'vitest'
import { nextTick, ref } from 'vue'
import { pakaiHalaman, potong } from '../../resources/js/halaman.js'

// Sama dengan tema.test.js: cukup reaktivitas dan watch.
vi.mock('vue', () => import('@vue/runtime-core'))

// Nomor halaman bersama semua daftar panjang, 15 Desember 2026.
describe('nomor halaman daftar', () => {
    const daftar = Array.from({ length: 45 }, (_, urut) => urut + 1)

    it('memotong daftar per halaman', () => {
        expect(potong(daftar, 1, 20)).toEqual(daftar.slice(0, 20))
        expect(potong(daftar, 3, 20)).toEqual([41, 42, 43, 44, 45])
    })

    it('halaman yang lewat ujung jatuh ke halaman terakhir', () => {
        expect(potong(daftar, 9, 20)).toEqual([41, 42, 43, 44, 45])
        expect(potong([], 2, 20)).toEqual([])
    })

    it('kembali ke halaman 1 begitu isi daftar berganti', async () => {
        const sumber = ref(daftar)
        const { halaman, per, awal, tampil, jumlahHalaman } = pakaiHalaman(sumber)

        expect([per.value, jumlahHalaman.value]).toEqual([20, 3])
        halaman.value = 3
        expect([awal.value, tampil.value.length]).toEqual([40, 5])

        sumber.value = daftar.slice(0, 10)
        await nextTick()
        expect([halaman.value, jumlahHalaman.value, tampil.value.length]).toEqual([1, 1, 10])
    })

    it('mengganti jumlah per halaman juga kembali ke halaman 1', async () => {
        const { halaman, per, jumlahHalaman } = pakaiHalaman(ref(daftar))

        halaman.value = 2
        per.value = 50
        await nextTick()
        expect([halaman.value, jumlahHalaman.value]).toEqual([1, 1])
    })
})
