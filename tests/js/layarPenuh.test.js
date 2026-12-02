import { describe, expect, it } from 'vitest'
import { dengarkan, diIphone, didukung, minta, sedangPenuh } from '../../resources/js/ujian/layarPenuh.js'

// Dokumen tiruan secukupnya. Peristiwa disimpan per nama supaya tes bisa
// memicunya sendiri.
function dokumen({ biasa = false, webkit = false, tolak = false } = {}) {
    const pendengar = {}
    const dok = {
        fullscreenElement: null,
        webkitFullscreenElement: null,
        documentElement: {},
        addEventListener: (nama, fungsi) => (pendengar[nama] ??= []).push(fungsi),
        removeEventListener: (nama, fungsi) => {
            pendengar[nama] = (pendengar[nama] ?? []).filter((satu) => satu !== fungsi)
        },
        picu: (nama) => (pendengar[nama] ?? []).forEach((fungsi) => fungsi()),
        pendengar,
    }

    if (biasa) {
        dok.onfullscreenchange = null
        dok.documentElement.requestFullscreen = () => {
            if (tolak) {
                return Promise.reject(new Error('ditolak'))
            }

            dok.fullscreenElement = dok.documentElement

            return Promise.resolve()
        }
    }

    if (webkit) {
        dok.documentElement.webkitRequestFullscreen = () => {
            if (tolak) {
                dok.picu('webkitfullscreenerror')

                return
            }

            dok.webkitFullscreenElement = dok.documentElement
            dok.picu('webkitfullscreenchange')
        }
    }

    return dok
}

describe('layar penuh', () => {
    it('tidak didukung tanpa kedua bentuk', () => {
        expect(didukung(dokumen())).toBe(false)
        expect(didukung(dokumen({ biasa: true }))).toBe(true)
        expect(didukung(dokumen({ webkit: true }))).toBe(true)
    })

    // iPhone tidak pernah memakai layar penuh, keputusan pemilik produk 2
    // Desember 2026. iPad melapor sebagai Macintosh dan tetap memakainya.
    it('iPhone dikenali lewat namanya', () => {
        const ua = (teks) => ({ userAgent: teks })

        expect(diIphone(ua('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15'))).toBe(true)
        expect(diIphone(ua('Mozilla/5.0 (iPod touch; CPU iPhone OS 15_0 like Mac OS X)'))).toBe(true)
        expect(diIphone(ua('Mozilla/5.0 (Linux; Android 11; SM-A125F) Chrome/120.0'))).toBe(false)
        expect(diIphone(ua('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Version/18.0 Safari/605.1.15'))).toBe(false)
        expect(diIphone(ua('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0'))).toBe(false)
    })

    it('meminta lewat bentuk biasa', async () => {
        const dok = dokumen({ biasa: true })

        expect(await minta(dok)).toBe(true)
        expect(sedangPenuh(dok)).toBe(true)
    })

    it('penolakan browser terbaca false, bukan galat', async () => {
        expect(await minta(dokumen({ biasa: true, tolak: true }))).toBe(false)
        expect(await minta(dokumen({ webkit: true, tolak: true }))).toBe(false)
        expect(await minta(dokumen())).toBe(false)
    })

    // Chrome lama hanya mengenal awalan webkit, yang tidak mengembalikan
    // promise.
    it('meminta lewat awalan webkit', async () => {
        const dok = dokumen({ webkit: true })

        expect(await minta(dok)).toBe(true)
        expect(sedangPenuh(dok)).toBe(true)
        expect(dok.pendengar.webkitfullscreenchange).toHaveLength(0)
    })

    it('hanya mendengar satu peristiwa supaya tidak terbaca dua kali', () => {
        const dok = dokumen({ biasa: true, webkit: true })
        const terbaca = []
        const lepas = dengarkan((penuh) => terbaca.push(penuh), dok)

        dok.picu('fullscreenchange')
        dok.picu('webkitfullscreenchange')

        expect(terbaca).toEqual([false])

        lepas()
        dok.picu('fullscreenchange')

        expect(terbaca).toEqual([false])
    })

    it('browser lama mendengar peristiwa webkit', () => {
        const dok = dokumen({ webkit: true })
        const terbaca = []

        dengarkan((penuh) => terbaca.push(penuh), dok)
        dok.picu('webkitfullscreenchange')

        expect(terbaca).toEqual([false])
    })
})
