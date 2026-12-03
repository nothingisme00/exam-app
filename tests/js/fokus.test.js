import { describe, expect, it } from 'vitest'
import { buatPenjaga } from '../../resources/js/ujian/fokus.js'

// Jendela dan dokumen tiruan secukupnya. Ukuran, pegangan, dan kotak yang
// dipegang diubah langsung oleh tes.
function tiruan({ lebar = 360, tinggi = 740, rasio = 3, dipegang = true, layar } = {}) {
    const win = { innerWidth: lebar, innerHeight: tinggi, devicePixelRatio: rasio, screen: layar }
    const dok = {
        dipegang,
        activeElement: { tagName: 'BODY' },
        hasFocus() {
            return this.dipegang
        },
    }

    return { win, dok, dilepas: buatPenjaga({ win, dok }) }
}

// Satu panggilan sama dengan satu detik.
function selama(dilepas, detik, soalTampil = true) {
    let hasil = false

    for (let ke = 0; ke < detik; ke++) {
        hasil = dilepas(soalTampil)
    }

    return hasil
}

describe('halaman ujian yang dilepas padahal masih terlihat', () => {
    it('halaman yang tetap dipegang tidak pernah mengunci', () => {
        const { dilepas } = tiruan()

        expect(selama(dilepas, 10)).toBe(false)
    })

    it('dilepas sedetik belum mengunci, dua detik berturut mengunci', () => {
        const { dok, dilepas } = tiruan()

        dilepas(true)
        dok.dipegang = false
        expect(dilepas(true)).toBe(false)

        dok.dipegang = true
        expect(dilepas(true)).toBe(false)

        dok.dipegang = false
        expect(dilepas(true)).toBe(false)
        expect(dilepas(true)).toBe(true)
    })

    // Misalnya WebView di dalam aplikasi lain yang tidak pernah melapor
    // dipegang. Tanpa penjaga ini semua siswanya terkunci begitu mulai.
    it('peramban yang tidak pernah melapor dipegang tidak mengunci', () => {
        const { dilepas } = tiruan({ dipegang: false })

        expect(selama(dilepas, 10)).toBe(false)
    })

    it('layar dibelah dua mengunci', () => {
        const { win, dilepas } = tiruan()

        dilepas(true)
        win.innerHeight = 370
        expect(dilepas(true)).toBe(false)
        expect(dilepas(true)).toBe(true)
    })

    it('Chrome yang dijadikan jendela kecil mengunci', () => {
        const { win, dilepas } = tiruan({ lebar: 1366, tinggi: 768, rasio: 1 })

        dilepas(true)
        win.innerWidth = 800
        win.innerHeight = 600

        expect(selama(dilepas, 2)).toBe(true)
    })

    // Papan ketik HP lama mengecilkan jendela sampai separuh.
    it('jendela yang mengecil selama kotak esai dipegang tidak mengunci', () => {
        const { win, dok, dilepas } = tiruan()

        dilepas(true)
        dok.activeElement = { tagName: 'TEXTAREA' }
        win.innerHeight = 370

        expect(selama(dilepas, 5)).toBe(false)
    })

    it('perbesaran halaman tidak terbaca mengecil', () => {
        const { win, dilepas } = tiruan({ lebar: 1366, tinggi: 768, rasio: 1 })

        dilepas(true)
        win.innerWidth = 1366 / 1.5
        win.innerHeight = 768 / 1.5
        win.devicePixelRatio = 1.5

        expect(selama(dilepas, 5)).toBe(false)
    })

    it('bilah alamat Safari yang muncul lagi tidak terbaca mengecil', () => {
        const { win, dilepas } = tiruan({ lebar: 390, tinggi: 750 })

        dilepas(true)
        win.innerHeight = 664

        expect(selama(dilepas, 5)).toBe(false)
    })

    // Tanpa layar penuh, 3 Desember 2026: bilah alamat dan bilah status
    // memakan bagian besar tinggi layar mendatar, jadi jendela mendatar bisa
    // di bawah 80 persen luas tegak walaupun siswanya hanya memutar HP.
    it('memutar HP ke mendatar tidak terbaca mengecil', () => {
        const layar = { width: 360, height: 780 }
        const { win, dilepas } = tiruan({ lebar: 360, tinggi: 708, layar })

        dilepas(true)
        layar.width = 780
        layar.height = 360
        win.innerWidth = 700
        win.innerHeight = 280

        expect(selama(dilepas, 5)).toBe(false)
    })

    it('layar dibelah dua sesudah diputar mendatar tetap mengunci', () => {
        const layar = { width: 360, height: 780 }
        const { win, dilepas } = tiruan({ lebar: 360, tinggi: 708, layar })

        dilepas(true)
        layar.width = 780
        layar.height = 360
        win.innerWidth = 700
        win.innerHeight = 280
        dilepas(true)
        win.innerWidth = 350

        expect(selama(dilepas, 2)).toBe(true)
    })

    // Arah layar dibaca dari layar fisik, yang tidak ikut berubah saat
    // jendelanya dibelah, walaupun separuh jendela tegak berbentuk mendatar.
    it('layar dibelah dua di arah tegak tetap mengunci', () => {
        const layar = { width: 360, height: 780 }
        const { win, dilepas } = tiruan({ lebar: 360, tinggi: 708, layar })

        dilepas(true)
        win.innerHeight = 340

        expect(selama(dilepas, 2)).toBe(true)
    })

    // Detik pertama sesudah soal muncul belum tentu sudah selebar layar.
    it('selama soal tidak tampil hitungannya tidak berjalan', () => {
        const { dok, dilepas } = tiruan()

        dilepas(true)
        dok.dipegang = false

        expect(selama(dilepas, 5, false)).toBe(false)
        expect(dilepas(true)).toBe(false)
        expect(dilepas(true)).toBe(true)
    })

    it('ukuran terbesar ikut tercatat selama soal belum tampil', () => {
        const { win, dilepas } = tiruan({ tinggi: 640 })

        dilepas(false)
        win.innerHeight = 800
        dilepas(false)
        win.innerHeight = 400

        expect(selama(dilepas, 2)).toBe(true)
    })

    // iPhone tanpa layar penuh, 2 Desember 2026: bilah alamat Safari mengubah
    // tinggi jendela dan pegangannya tidak bisa dipercaya, sedangkan jendela
    // melayang dan layar dibelah dua tidak ada di iPhone.
    it('penjaga yang dimatikan tidak pernah mengunci', () => {
        const win = { innerWidth: 390, innerHeight: 750, devicePixelRatio: 3 }
        const dok = { dipegang: true, activeElement: { tagName: 'BODY' }, hasFocus() { return this.dipegang } }
        const dilepas = buatPenjaga({ win, dok, aktif: false })

        dilepas(true)
        win.innerHeight = 370
        dok.dipegang = false

        expect(selama(dilepas, 10)).toBe(false)
    })
})
