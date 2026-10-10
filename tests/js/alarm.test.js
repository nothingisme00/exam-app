import { describe, expect, it, vi } from 'vitest'
import { LAJU, buatAlarm, buatPemantauKunci, sirene, tanda } from '../../resources/js/alarm.js'

// Suaranya sendiri tidak bisa didengar di sini, jadi yang diuji bentuk
// berkasnya, lamanya, dan aturan kapan boleh berbunyi.

function bacaKepala(berkas) {
    const baca = new DataView(berkas.buffer)
    const teks = (awal, panjang) => String.fromCharCode(...berkas.slice(awal, awal + panjang))

    return {
        riff: teks(0, 4),
        wave: teks(8, 4),
        laju: baca.getUint32(24, true),
        bit: baca.getUint16(34, true),
        data: baca.getUint32(40, true),
    }
}

function lingkunganTiruan({ tolak = false } = {}) {
    const pemutar = []

    class AudioTiruan {
        constructor(alamat) {
            this.alamat = alamat
            this.diputar = []
            this.dijeda = 0
            pemutar.push(this)
        }

        play() {
            this.diputar.push({ bisu: this.muted, volume: this.volume, dari: this.currentTime })

            return tolak ? Promise.reject(new Error('NotAllowedError')) : Promise.resolve()
        }

        pause() {
            this.dijeda += 1
        }
    }

    return {
        pemutar,
        Audio: AudioTiruan,
        Blob: class {
            constructor(isi) {
                this.isi = isi
            }
        },
        URL: { createObjectURL: vi.fn(() => 'blob:alarm') },
    }
}

describe('berkas suara', () => {
    it('sirene berupa WAV 8 kHz 8 bit tepat enam detik', () => {
        const kepala = bacaKepala(sirene())

        expect(kepala).toEqual({ riff: 'RIFF', wave: 'WAVE', laju: LAJU, bit: 8, data: LAJU * 6 })
    })

    // Lamanya wajib di berkasnya, bukan di pengatur waktu yang bisa dibekukan
    // Chrome saat halaman di latar.
    it('lama sirene ikut berkasnya', () => {
        expect(bacaKepala(sirene(3)).data).toBe(LAJU * 3)
    })

    it('sirene memakai amplitudo penuh', () => {
        const sampel = sirene().slice(44)

        expect(Math.min(...sampel.slice(0, 1000))).toBe(0)
        expect(Math.max(...sampel.slice(0, 1000))).toBe(255)
    })

    it('tanda pengawas sekitar satu detik', () => {
        const detik = bacaKepala(tanda()).data / LAJU

        expect(detik).toBeGreaterThan(0.5)
        expect(detik).toBeLessThan(1.5)
    })
})

describe('pemutar alarm', () => {
    it('tidak berbunyi sebelum disiapkan di ketukan', () => {
        const lingkungan = lingkunganTiruan()
        const alarm = buatAlarm(sirene, lingkungan)

        expect(alarm.bunyikan()).toBe(false)
        expect(lingkungan.pemutar).toHaveLength(0)
    })

    it('disiapkan bisu lalu berbunyi keras dari awal', async () => {
        const lingkungan = lingkunganTiruan()
        const alarm = buatAlarm(sirene, lingkungan)

        expect(await alarm.siapkan()).toBe(true)
        expect(alarm.bunyikan()).toBe(true)

        const [pemutar] = lingkungan.pemutar

        expect(pemutar.diputar).toEqual([
            { bisu: true, volume: 1, dari: 0 },
            { bisu: false, volume: 1, dari: 0 },
        ])
        expect(pemutar.dijeda).toBe(1)
    })

    it('browser yang menolak suara tidak membuat apapun berhenti', async () => {
        const alarm = buatAlarm(sirene, lingkunganTiruan({ tolak: true }))

        expect(await alarm.siapkan()).toBe(false)
        expect(alarm.bunyikan()).toBe(false)
        expect(() => alarm.hentikan()).not.toThrow()
    })

    it('browser tanpa Audio dilewati tanpa suara', async () => {
        const alarm = buatAlarm(sirene, {})

        expect(await alarm.siapkan()).toBe(false)
        expect(() => alarm.hentikan()).not.toThrow()
    })
})

describe('tanda di papan pantau', () => {
    it('hanya berbunyi untuk siswa yang baru terkunci', () => {
        const pantau = buatPemantauKunci()

        // Yang sudah terkunci saat papan dibuka tidak dibunyikan.
        expect(pantau.periksa([{ id: 1, terkunci: true }, { id: 2, terkunci: false }])).toBe(false)
        expect(pantau.periksa([{ id: 1, terkunci: true }, { id: 2, terkunci: false }])).toBe(false)
        expect(pantau.periksa([{ id: 1, terkunci: true }, { id: 2, terkunci: true }])).toBe(true)
        expect(pantau.periksa([{ id: 1, terkunci: false }, { id: 2, terkunci: true }])).toBe(false)
        expect(pantau.periksa([{ id: 1, terkunci: true }, { id: 2, terkunci: true }])).toBe(true)
    })
})
