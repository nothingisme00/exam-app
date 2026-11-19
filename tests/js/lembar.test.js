import { describe, expect, it } from 'vitest'
import { gantiJenis, hapusPilihan, lembarDariSoal, lembarKosong, pilihanKembar, pilihanTerisi, tahanPosisi, tandaiKunci, yangKurang } from '../../resources/js/soal/lembar.js'

// Lembar soal yang diisi guru. Logikanya ditaruh di berkas sendiri supaya
// bisa diuji tanpa membuka halaman, karena kesalahan di sini membuat kunci
// jawaban menunjuk pilihan yang salah dan itu baru ketahuan setelah ujian.
describe('lembar soal', () => {
    // Menghapus satu pilihan menggeser nomor pilihan di bawahnya. Tanpa
    // penggeseran kunci, jawaban benar diam diam pindah ke pilihan lain.
    it('menggeser kunci saat pilihan di atasnya dihapus', () => {
        const lembar = lembarKosong()
        lembar.pilihan = ['54', '56', '63', '48']
        lembar.kunci = 2

        hapusPilihan(lembar, 0)

        expect(lembar.pilihan).toEqual(['56', '63', '48'])
        expect(lembar.kunci).toBe(1)
    })

    // Pilihan ganda kompleks menyimpan lebih dari satu kunci, jadi seluruh
    // nomor di bawah yang dihapus ikut turun satu.
    it('menggeser semua kunci pilihan ganda kompleks', () => {
        const lembar = lembarKosong('pgk')
        lembar.pilihan = ['A', 'B', 'C', 'D']
        lembar.kunci = [0, 2, 3]

        hapusPilihan(lembar, 2)

        expect(lembar.kunci).toEqual([0, 2])
    })

    // Kunci pilihan ganda berbentuk satu angka dan kunci pilihan ganda
    // kompleks berbentuk daftar. Kalau tidak dibuang waktu jenisnya berganti,
    // bentuk lamanya ikut terkirim ke server dan soalnya ditolak.
    it('membuang kunci lama waktu jenis soal berganti', () => {
        const lembar = lembarKosong()
        lembar.kunci = 1

        gantiJenis(lembar, 'pgk')
        expect(lembar.kunci).toEqual([])

        gantiJenis(lembar, 'esai')
        expect(lembar.kunci).toBe(null)
    })

    // Menandai kunci pilihan ganda kompleks harus bisa dibatalkan, dan
    // urutannya dijaga naik supaya kunci yang sama tidak pernah terkirim
    // dalam dua susunan berbeda.
    it('menandai dan membatalkan kunci pilihan ganda kompleks', () => {
        const lembar = lembarKosong('pgk')
        lembar.kunci = []

        tandaiKunci(lembar, 2)
        tandaiKunci(lembar, 0)
        expect(lembar.kunci).toEqual([0, 2])

        tandaiKunci(lembar, 2)
        expect(lembar.kunci).toEqual([0])
    })

    // Gembok pilihan harus ikut bergeser saat pilihan di atasnya dihapus,
    // kalau tidak pilihan lain yang tertahan dan "Semua benar" ikut teracak.
    it('menahan pilihan dan menggeser tandanya saat pilihan dihapus', () => {
        const lembar = lembarKosong()
        lembar.pilihan = ['1', '2', '3', 'Semua benar']

        tahanPosisi(lembar, 3)
        expect(lembar.tetap).toEqual([3])

        hapusPilihan(lembar, 0)
        expect(lembar.tetap).toEqual([2])

        hapusPilihan(lembar, 2)
        expect(lembar.tetap).toEqual([])

        tahanPosisi(lembar, 1)
        tahanPosisi(lembar, 1)
        expect(lembar.tetap).toEqual([])
    })

    // Tombol simpan menyebut satu hal yang masih kurang, berurutan dari atas
    // ke bawah seperti urutan isian di layar.
    it('menyebut hal pertama yang masih kurang', () => {
        const lembar = lembarKosong()
        expect(yangKurang(lembar)).toBe('Tulis soalnya')

        lembar.teks = 'Berapa 7 x 8?'
        lembar.pilihan = ['54', '', '', '']
        expect(yangKurang(lembar)).toBe('Isi minimal dua pilihan')

        lembar.pilihan = ['54', '56', '', '']
        expect(yangKurang(lembar)).toBe('Pilih jawaban benar')

        lembar.kunci = 2
        expect(yangKurang(lembar)).toBe('Jawaban benar masih kosong')

        lembar.kunci = 1
        expect(yangKurang(lembar)).toBe(null)
    })

    // Skor tertinggi esai tidak ditanyakan sejak 12 Oktober 2026, karena
    // skornya diberi guru sesudah ujian. Esai cukup pertanyaannya.
    it('memeriksa kunci pilihan ganda kompleks dan esai tanpa skor', () => {
        const pgk = { ...lembarKosong('pgk'), teks: 'Pilih bilangan genap', pilihan: ['2', '3', '4'], kunci: [] }
        expect(yangKurang(pgk)).toBe('Pilih jawaban benar')
        pgk.kunci = [0, 2]
        expect(yangKurang(pgk)).toBe(null)

        const esai = lembarKosong('esai')
        expect(yangKurang(esai)).toBe('Tulis soalnya')
        esai.teks = 'Jelaskan'
        expect(yangKurang(esai)).toBe(null)
        expect(esai).not.toHaveProperty('bobot')
    })

    // Soal tersimpan yang diketuk di papan nomor kembali ke formulir. Kunci
    // dan gembok ditulis sebagai nomor pilihan, jadi salah baca di sini
    // membuat kunci pindah ke pilihan lain begitu guru menekan simpan.
    it('mengembalikan soal tersimpan jadi lembar', () => {
        const pilihan = [
            { teks: '2', benar: true, tetap: false },
            { teks: '4', benar: false, tetap: false },
            { teks: '5', benar: true, tetap: false },
            { teks: 'Semua benar', benar: false, tetap: true },
        ]

        const pg = lembarDariSoal({ id: 7, jenis: 'pg', teks: 'Bilangan prima?', pilihan: pilihan.map((satu, urut) => ({ ...satu, benar: urut === 2 })), stimulus_id: 3 })
        expect(pg).toMatchObject({ jenis: 'pg', teks: 'Bilangan prima?', pilihan: ['2', '4', '5', 'Semua benar'], kunci: 2, tetap: [3], stimulus_id: 3 })
        expect(yangKurang(pg)).toBe(null)

        const pgk = lembarDariSoal({ id: 8, jenis: 'pgk', teks: 'Pilih yang prima', pilihan, stimulus_id: null })
        expect(pgk.kunci).toEqual([0, 2])

        // Esai yang diganti jadi pilihan ganda langsung punya lima pilihan.
        const esai = lembarDariSoal({ id: 9, jenis: 'esai', teks: 'Jelaskan', pilihan: [], stimulus_id: null })
        expect(esai).toMatchObject({ kunci: null, tetap: [], pilihan: ['', '', '', '', ''] })
    })

    // PG kategori, keputusan pemilik produk 16 November 2026. Pilihannya
    // selalu Benar dan Salah dari server, jadi lembar cukup menyimpan kunci
    // 0 Benar atau 1 Salah.
    it('PG kategori cukup pernyataan dan kunci Benar atau Salah', () => {
        const lembar = lembarKosong()
        lembar.kunci = 2
        gantiJenis(lembar, 'kategori')
        expect(lembar.kunci).toBe(null)

        lembar.teks = 'Danau Toba ada di Sumatera Utara.'
        expect(yangKurang(lembar)).toBe('Pilih Benar atau Salah')
        tandaiKunci(lembar, 1)
        expect(yangKurang(lembar)).toBe(null)

        const tersimpan = lembarDariSoal({
            id: 4,
            jenis: 'kategori',
            teks: 'Medan ibu kota Aceh.',
            pilihan: [{ teks: 'Benar', benar: false, tetap: true }, { teks: 'Salah', benar: true, tetap: true }],
            stimulus_id: null,
        })

        // Pilihan kosong, supaya diganti jadi PG tidak membawa Benar dan Salah.
        expect(tersimpan).toMatchObject({ jenis: 'kategori', kunci: 1, tetap: [], pilihan: ['', '', '', '', ''] })
    })

    // Keputusan pemilik produk 3 Oktober 2026: langsung A sampai E, sama
    // dengan template Excel. Yang dikosongkan dibuang saat disimpan.
    it('lembar baru berisi lima pilihan A sampai E', () => {
        expect(lembarKosong().pilihan).toEqual(['', '', '', '', ''])
        expect(lembarKosong('pgk').pilihan).toHaveLength(5)
    })
})

// Dua pilihan yang isinya sama menahan simpan, 19 November 2026. Kembar
// dengan SoalDalamPaket::pilihanKembar.
describe('pilihan kembar', () => {
    it('ditemukan tanpa peduli huruf besar dan spasi berlebih', () => {
        expect(pilihanKembar(['50', '60', ' 60 ', '70'])).toEqual([1, 2])
        expect(pilihanKembar(['Ibu  pergi', 'ibu pergi'])).toEqual([0, 1])
        expect(pilihanKembar(['50', '60', '', ''])).toBeNull()
    })

    it('menahan simpan dengan menyebut hurufnya', () => {
        const lembar = { ...lembarKosong('pg'), teks: 'Soal', pilihan: ['50', '60', '70', '60', ''], kunci: 0 }

        expect(yangKurang(lembar)).toBe('Pilihan B dan D sama')
    })
})

// Gambar di pilihan jawaban, keputusan pemilik produk 19 November 2026.
describe('gambar pilihan', () => {
    it('ikut bergeser saat pilihan di atasnya dihapus', () => {
        const lembar = { ...lembarKosong('pg'), pilihan: ['a', 'b', 'c', 'd', 'e'] }
        const berkas = { nama: 'segitiga.webp' }
        lembar.gambar_pilihan_baru[3] = berkas
        lembar.gambar_pilihan_lama[4] = 'soal/lama.webp'

        hapusPilihan(lembar, 1)

        expect(lembar.gambar_pilihan_baru).toEqual([null, null, berkas, null])
        expect(lembar.gambar_pilihan_lama).toEqual([null, null, null, 'soal/lama.webp'])
    })

    it('membuat pilihan tanpa tulisan terhitung terisi dan boleh jadi kunci', () => {
        const lembar = { ...lembarKosong('pg'), teks: 'Bangun mana yang segitiga?', pilihan: ['Lingkaran', '', '', '', ''], kunci: 1 }

        expect(pilihanTerisi(lembar, 1)).toBe(false)
        expect(yangKurang(lembar)).not.toBeNull()

        lembar.gambar_pilihan_lama[1] = 'soal/segitiga.webp'

        expect(pilihanTerisi(lembar, 1)).toBe(true)
        expect(yangKurang(lembar)).toBeNull()
    })
})
