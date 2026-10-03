import { afterEach, describe, expect, it, vi } from 'vitest'
import { BATAS, kecilkanGambar, LEBAR_MAKSIMAL } from '../../resources/js/gambar.js'

// Node tidak punya gambar maupun kanvas. Yang ditiru hanya ukurannya, dan
// besar hasil kanvas dibuat bergantung mutu supaya penurunan mutu teruji.
function tiruBrowser({ lebar, tinggi, besarPerMutu = () => 1000, rusak = false }) {
    const digambar = []
    const mutuDicoba = []

    vi.stubGlobal('Image', class {
        naturalWidth = lebar
        naturalHeight = tinggi

        decode() {
            return rusak ? Promise.reject(new Error('tidak terbaca')) : Promise.resolve()
        }
    })

    vi.stubGlobal('document', {
        createElement: () => ({
            getContext: () => ({ drawImage: (_, x, y, l, t) => digambar.push([l, t]) }),
            toBlob(selesai, jenis, mutu) {
                mutuDicoba.push(mutu)
                selesai(new Blob([new Uint8Array(besarPerMutu(mutu))], { type: jenis }))
            },
        }),
    })

    return { digambar, mutuDicoba }
}

const foto = (besar = 12_000_000) => new File([new Uint8Array(besar)], 'Grafik1.JPG', { type: 'image/jpeg' })

afterEach(() => vi.unstubAllGlobals())

describe('mengecilkan gambar sebelum dikirim', () => {
    it('mengecilkan foto lebar ke lebar yang dipakai server', async () => {
        const { digambar } = tiruBrowser({ lebar: 4000, tinggi: 3000 })

        const hasil = await kecilkanGambar(foto())

        expect(digambar).toEqual([[LEBAR_MAKSIMAL, 600]])
        expect(hasil.type).toBe('image/webp')
        expect(hasil.size).toBeLessThanOrEqual(BATAS)
    })

    it('tidak memperbesar gambar yang sudah kecil', async () => {
        const { digambar } = tiruBrowser({ lebar: 320, tinggi: 240 })

        await kecilkanGambar(foto(50_000))

        expect(digambar).toEqual([[320, 240]])
    })

    // Impor Excel mencocokkan gambar dengan kolom GAMBAR lewat nama berkasnya.
    it('mempertahankan nama berkas asli', async () => {
        tiruBrowser({ lebar: 4000, tinggi: 3000 })

        expect((await kecilkanGambar(foto())).name).toBe('Grafik1.JPG')
    })

    it('menurunkan mutu sampai di bawah batas', async () => {
        const { mutuDicoba } = tiruBrowser({
            lebar: 800,
            tinggi: 20000,
            besarPerMutu: (mutu) => (mutu > 0.7 ? BATAS * 2 : BATAS - 1),
        })

        const hasil = await kecilkanGambar(foto())

        expect(mutuDicoba).toEqual([0.9, 0.75, 0.6])
        expect(hasil.size).toBeLessThanOrEqual(BATAS)
    })

    // Misalnya HEIC dari iPhone. Server yang memberi pesannya.
    it('mengirim apa adanya kalau browser tidak bisa membacanya', async () => {
        tiruBrowser({ lebar: 0, tinggi: 0, rusak: true })
        const asli = foto()

        expect(await kecilkanGambar(asli)).toBe(asli)
    })
})
