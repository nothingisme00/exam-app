import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { JEDA_MS, tandaiMemuat } from '../../resources/js/memuat.js'

// Pop up memuat muncul hanya kalau menunggu cukup lama, dan tidak pernah
// untuk penyegaran latar papan pantau yang berjalan tiap 30 detik.
describe('pop up memuat', () => {
    let penangan
    let akar

    function kirim(nama, visit) {
        penangan[nama]({ detail: { visit } })
    }

    beforeEach(() => {
        vi.useFakeTimers()
        penangan = {}
        akar = { dataset: {} }
        tandaiMemuat({ on: (nama, fungsi) => { penangan[nama] = fungsi } }, akar)
    })

    afterEach(() => {
        vi.useRealTimers()
    })

    it('tidak muncul kalau balasannya datang cepat', () => {
        const visit = { showProgress: true }

        kirim('start', visit)
        vi.advanceTimersByTime(JEDA_MS - 1)
        kirim('finish', visit)
        vi.advanceTimersByTime(JEDA_MS)

        expect('memuat' in akar.dataset).toBe(false)
    })

    it('muncul sesudah jeda lalu hilang begitu halaman tiba', () => {
        const visit = { showProgress: true }

        kirim('start', visit)
        vi.advanceTimersByTime(JEDA_MS)

        expect('memuat' in akar.dataset).toBe(true)

        kirim('finish', visit)

        expect('memuat' in akar.dataset).toBe(false)
    })

    it('tidak muncul untuk muat ulang latar seperti penyegaran papan pantau', () => {
        kirim('start', { showProgress: false })
        vi.advanceTimersByTime(JEDA_MS * 10)

        expect('memuat' in akar.dataset).toBe(false)
    })

    // Klik menu kedua membatalkan kunjungan pertama, dan kabar selesai milik
    // yang pertama baru datang sesudah yang kedua dimulai.
    it('kunjungan lama yang dibatalkan tidak menutup pop up kunjungan baru', () => {
        const lama = { showProgress: true }
        const baru = { showProgress: true }

        kirim('start', lama)
        kirim('start', baru)
        kirim('finish', lama)
        vi.advanceTimersByTime(JEDA_MS)

        expect('memuat' in akar.dataset).toBe(true)

        kirim('finish', baru)

        expect('memuat' in akar.dataset).toBe(false)
    })
})
