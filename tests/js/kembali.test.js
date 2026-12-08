import { afterEach, describe, expect, it } from 'vitest'
import { dengarkanKembali, pasangPenanganKembali } from '../../resources/js/ujian/kembali.js'

// Jendela tiruan. Pendengar kedua meniru Inertia, yang terdaftar sesudah
// app.js memanggil dengarkanKembali.
function siapkan() {
    const win = new EventTarget()
    const inertia = []

    dengarkanKembali(win)
    win.addEventListener('popstate', (peristiwa) => inertia.push(peristiwa.state))

    return { win, inertia }
}

function kembali(win, state) {
    const peristiwa = new Event('popstate')
    peristiwa.state = state
    win.dispatchEvent(peristiwa)
}

afterEach(() => pasangPenanganKembali(null))

describe('tombol kembali di layar ujian', () => {
    it('hanya ditangani layar ujian, Inertia tidak ikut', () => {
        const { win, inertia } = siapkan()
        const diterima = []

        pasangPenanganKembali((peristiwa) => diterima.push(peristiwa.state))
        kembali(win, { nomor: 3 })

        expect(diterima).toEqual([{ nomor: 3 }])
        expect(inertia).toEqual([])
    })

    it('di halaman lain tetap sampai ke Inertia', () => {
        const { win, inertia } = siapkan()

        kembali(win, { page: 'x' })
        pasangPenanganKembali(() => {})
        pasangPenanganKembali(null)
        kembali(win, { page: 'y' })

        expect(inertia).toEqual([{ page: 'x' }, { page: 'y' }])
    })
})
