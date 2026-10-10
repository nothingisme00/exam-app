import { createHash } from 'node:crypto'
import { afterEach, beforeEach, describe, expect, it } from 'vitest'
import {
    BATAS_LIRIK_DETIK,
    ambilTanda,
    buatPengamat,
    cocokKode,
    hapusTanda,
    nilaiTanda,
    sha256,
    sidikKode,
    tulisKeluar,
    tulisTanda,
} from '../../resources/js/ujian/kunci.js'

// Kunci layar 10 Oktober 2026. Yang diuji di sini kapan siswa disebut keluar,
// karena salah hitung berarti siswa yang tidak berbuat apa apa terkunci di
// depan seisi ruang, atau siswa yang membuka Google tidak tercatat sama sekali.

function penyimpanTiruan() {
    const isi = new Map()

    return {
        getItem: (kunci) => (isi.has(kunci) ? isi.get(kunci) : null),
        setItem: (kunci, nilai) => isi.set(kunci, String(nilai)),
        removeItem: (kunci) => isi.delete(kunci),
    }
}

function jamTiruan() {
    const jam = { sekarang: 1_000_000, tertunda: [] }

    jam.baca = () => jam.sekarang
    jam.tunda = (fungsi, ms) => {
        const penanda = { fungsi, pada: jam.sekarang + ms }

        jam.tertunda.push(penanda)

        return penanda
    }
    jam.batal = (penanda) => {
        jam.tertunda = jam.tertunda.filter((satu) => satu !== penanda)
    }
    jam.maju = (detik) => {
        jam.sekarang += detik * 1000
        jam.tertunda.filter((satu) => satu.pada <= jam.sekarang).forEach((satu) => {
            jam.batal(satu)
            satu.fungsi()
        })
    }

    return jam
}

function pengamatUji({ boleh = () => true } = {}) {
    const jam = jamTiruan()
    const catatan = { keluar: 0, kembali: [] }

    const pengamat = buatPengamat({
        boleh,
        pesertaId: () => 7,
        jam: jam.baca,
        tunda: jam.tunda,
        batal: jam.batal,
        saatKeluar: () => {
            catatan.keluar += 1

            return { keluar: catatan.keluar, tutupKe: catatan.keluar }
        },
        saatKembali: (detik) => catatan.kembali.push(detik),
    })

    return { pengamat, jam, catatan }
}

describe('sidik kode buka', () => {
    it('sha256 sama dengan bawaan Node untuk berbagai panjang', () => {
        for (const teks of ['', 'abc', '7:482913', 'x'.repeat(55), 'x'.repeat(56), 'x'.repeat(130), 'Ibu ü 日本']) {
            expect(sha256(teks)).toBe(createHash('sha256').update(teks).digest('hex'))
        }
    })

    // Vektor yang sama diuji di KunciLayarTest, supaya sidik dari server
    // dan dari perangkat tidak pernah berbeda pendapat.
    it('sidik kode sama dengan KunciLayar::sidik di server', () => {
        expect(sidikKode(7, '482913')).toBe('055b23271ebba8ad148c347823bce475d9c4917a756c5bd738d97466dd12f83c')
    })

    it('mencocokkan kode enam angka dan membuang selain angka', () => {
        const sidik = sidikKode(7, '482913')

        expect(cocokKode('482913', 7, sidik)).toBe(true)
        expect(cocokKode(' 482 913 ', 7, sidik)).toBe(true)
        expect(cocokKode('482914', 7, sidik)).toBe(false)
        expect(cocokKode('482913', 8, sidik)).toBe(false)
        expect(cocokKode('48291', 7, sidik)).toBe(false)
        expect(cocokKode('482913', 7, null)).toBe(false)
    })

    it('kalimat lama keluar sama dengan KunciLayar::tulisKeluar', () => {
        expect(tulisKeluar(0, 0)).toBeNull()
        expect(tulisKeluar(2, 45)).toBe('Keluar halaman 2 kali, 45 detik')
        expect(tulisKeluar(3, 250)).toBe('Keluar halaman 3 kali, 4 menit')
    })
})

describe('pengamat kejadian keluar', () => {
    beforeEach(() => {
        globalThis.localStorage = penyimpanTiruan()
    })

    afterEach(() => {
        delete globalThis.localStorage
    })

    it('pindah aplikasi langsung dihitung tanpa menunggu kembali', () => {
        const { pengamat, catatan } = pengamatUji()

        pengamat.tersembunyi()

        expect(catatan.keluar).toBe(1)
        expect(catatan.kembali).toEqual([])
    })

    it('blur lalu hidden yang beruntun tetap satu kejadian', () => {
        const { pengamat, jam, catatan } = pengamatUji()

        pengamat.hilangFokus()
        jam.maju(1)
        pengamat.tersembunyi()
        jam.maju(10)
        pengamat.kembali()

        expect(catatan.keluar).toBe(1)
        expect(catatan.kembali).toEqual([11])
    })

    it('fokus hilang di bawah tiga detik dianggap tersenggol', () => {
        const { pengamat, jam, catatan } = pengamatUji()

        pengamat.hilangFokus()
        jam.maju(BATAS_LIRIK_DETIK - 1)
        pengamat.kembali()
        jam.maju(10)

        expect(catatan.keluar).toBe(0)
        expect(catatan.kembali).toEqual([])
    })

    it('layar terbagi lebih dari tiga detik dihitung selagi masih di luar', () => {
        const { pengamat, jam, catatan } = pengamatUji()

        pengamat.hilangFokus()
        jam.maju(BATAS_LIRIK_DETIK)

        expect(catatan.keluar).toBe(1)

        jam.maju(20)
        pengamat.kembali()

        expect(catatan.kembali).toEqual([23])
    })

    it('tidak menghitung apapun selama tidak boleh, misalnya sedang mengumpulkan', () => {
        const { pengamat, catatan } = pengamatUji({ boleh: () => false })

        pengamat.tersembunyi()
        pengamat.kembali()

        expect(catatan.keluar).toBe(0)
    })

    // pagehide terpicu sebelum hidden. Muat ulang tidak boleh membunyikan
    // sirene di depan seisi ruang.
    it('muat ulang lewat pagehide tidak dihitung di halaman ini', () => {
        const { pengamat, catatan } = pengamatUji()

        pengamat.pergi()
        pengamat.tersembunyi()

        expect(catatan.keluar).toBe(0)
        expect(JSON.parse(globalThis.localStorage.getItem('ujian-pergi')).dihitung).toBe(false)
    })

    it('kepergian yang dihitung meninggalkan tanda berisi hitungannya', () => {
        const { pengamat } = pengamatUji()

        pengamat.tersembunyi()

        expect(ambilTanda(7)).toEqual({ peserta: 7, waktu: 1_000_000, dihitung: true, keluar: 1, tutupKe: 1 })
    })

    it('kembali menghapus tandanya', () => {
        const { pengamat } = pengamatUji()

        pengamat.tersembunyi()
        pengamat.kembali()

        expect(ambilTanda(7)).toBeNull()
    })

    it('halaman yang dipulihkan dari tembolok mulai menghitung lagi', () => {
        const { pengamat, catatan } = pengamatUji()

        pengamat.pergi()
        pengamat.muncul()
        pengamat.tersembunyi()

        expect(catatan.keluar).toBe(1)
    })
})

describe('tanda pergi saat halaman dimuat', () => {
    beforeEach(() => {
        globalThis.localStorage = penyimpanTiruan()
    })

    afterEach(() => {
        delete globalThis.localStorage
    })

    it('tanda milik siswa lain di PC lab dibuang', () => {
        tulisTanda({ peserta: 9, waktu: 1, dihitung: false })

        expect(ambilTanda(7)).toBeNull()
        expect(globalThis.localStorage.getItem('ujian-pergi')).toBeNull()
    })

    it('muat ulang cepat bukan kejadian keluar', () => {
        expect(nilaiTanda({ waktu: 0, dihitung: false }, 5000)).toBeNull()
    })

    it('pergi lebih dari lima detik lewat muat ulang jadi kejadian baru', () => {
        expect(nilaiTanda({ waktu: 0, dihitung: false }, 40000)).toEqual({ jenis: 'baru', detik: 40 })
    })

    it('kejadian yang sudah dihitung tinggal ditambah lamanya', () => {
        expect(nilaiTanda({ waktu: 0, dihitung: true, keluar: 3, tutupKe: 2 }, 90000))
            .toEqual({ jenis: 'lanjut', detik: 90, keluar: 3, tutupKe: 2 })
    })

    it('penyimpanan yang ditolak tidak menghentikan apapun', () => {
        globalThis.localStorage = {
            getItem: () => {
                throw new Error('ditolak')
            },
            setItem: () => {
                throw new Error('ditolak')
            },
            removeItem: () => {
                throw new Error('ditolak')
            },
        }

        expect(() => tulisTanda({ peserta: 7, waktu: 1 })).not.toThrow()
        expect(() => hapusTanda()).not.toThrow()
        expect(ambilTanda(7)).toBeNull()
    })
})
