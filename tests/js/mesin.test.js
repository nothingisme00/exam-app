import { beforeEach, describe, expect, it, vi } from 'vitest'
import { PAKET, balasanSinkron, bersihkanBasis, buatJaringan } from './bantuan.js'

// Mesin ujian berjalan seluruhnya di perangkat siswa, jadi tidak bisa dijaga
// tes Laravel. Yang diuji di sini justru keadaan tidak ideal, karena keadaan
// itulah yang paling sering terjadi di jaringan sekolah.

let jaringan
let buatMesin
let penyimpanan

async function siapkan() {
    await bersihkanBasis()
    vi.resetModules()

    jaringan = buatJaringan()
    penyimpanan = await import('../../resources/js/ujian/penyimpanan.js')
    buatMesin = (await import('../../resources/js/ujian/mesin.js')).buatMesin
}

async function mesinBerjalan() {
    jaringan.aturBalasan('/api/ujian/mulai', PAKET)

    const mesin = buatMesin()

    await mesin.mulai('482913')
    await mesin.muatDariPerangkat()

    return mesin
}

describe('mesin ujian', () => {
    beforeEach(async () => {
        await siapkan()
    })

    it('menyimpan paket ke perangkat saat mulai', async () => {
        const mesin = await mesinBerjalan()

        expect(jaringan.panggilan[0].alamat).toBe('/api/ujian/mulai')
        expect(jaringan.panggilan[0].isi).toEqual({ token: '482913' })

        const tersimpan = await penyimpanan.bacaSoal()

        expect(tersimpan).toHaveLength(2)
        expect(mesin.keadaan.soal.map((satu) => satu.id)).toEqual([101, 102])
    })

    // Pembatas Laravel membalas tanpa kode. Tanpa kode tersendiri, siswa yang
    // salah mengetik token sepuluh kali mengira jaringannya terputus.
    it('menebak token terlalu sering diberi kode tersendiri', async () => {
        jaringan.aturBalasan('/api/ujian/mulai', { message: 'Too Many Attempts.' }, 429)

        const hasil = await buatMesin().mulai('000000')

        expect(hasil.kode).toBe('terlalu_sering')
    })

    it('menyimpan jawaban di perangkat lebih dulu dengan nomor versi yang naik', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })
        await mesin.jawab(101, { pilihan_ids: [9012] })

        const tersimpan = await penyimpanan.bacaJawaban()

        expect(tersimpan).toHaveLength(1)
        expect(tersimpan[0].pilihan_ids).toEqual([9012])
        expect(tersimpan[0].versi_lokal).toBe(2)
        expect(mesin.keadaan.tertunda).toBe(1)
    })

    it('mengirim hanya perubahan yang belum terkirim', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101]))
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.tertunda).toBe(0)

        await mesin.jawab(102, { teks: 'Setengah kali alas kali tinggi.' })
        await mesin.sinkronSekarang()

        const terakhir = jaringan.panggilan.at(-1)

        expect(terakhir.alamat).toBe('/api/ujian/sinkron')
        expect(terakhir.isi.perubahan).toHaveLength(1)
        expect(terakhir.isi.perubahan[0].soal_id).toBe(102)
        expect(terakhir.kepala['X-Token-Sesi']).toBe('token-perangkat-ini')
    })

    it('tidak menghapus jawaban lokal sebelum server mengonfirmasi', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })

        // Server hanya mengakui soal lain, jadi yang ini tetap tertunda.
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([999]))
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.tertunda).toBe(1)

        const tersimpan = await penyimpanan.bacaJawaban()

        expect(tersimpan[0].pilihan_ids).toEqual([9011])
    })

    it('jaringan mati tidak menghilangkan jawaban dan tidak melempar galat', async () => {
        const mesin = await mesinBerjalan()

        jaringan.matikan()

        await mesin.jawab(101, { pilihan_ids: [9011] })
        await mesin.jawab(102, { teks: 'Jawaban esai saat jaringan mati.' })

        await expect(mesin.sinkronSekarang()).resolves.toBe(false)

        expect(mesin.keadaan.tertunda).toBe(2)
        expect(mesin.keadaan.kodeBerhenti).toBeNull()

        const tersimpan = await penyimpanan.bacaJawaban()

        expect(tersimpan).toHaveLength(2)
    })

    it('jawaban menyusul terkirim begitu jaringan pulih', async () => {
        const mesin = await mesinBerjalan()

        jaringan.matikan()
        await mesin.jawab(101, { pilihan_ids: [9011] })
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.tertunda).toBe(1)

        jaringan.hidupkan()
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101]))
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.tertunda).toBe(0)
    })

    // Siswa memilih A lalu cepat menggantinya ke B selagi kiriman A masih di
    // jalan. Server hanya menerima A, jadi B wajib tetap menunggu giliran
    // kirim. Dulu B ikut ditandai terkirim, layar menyebut Tersimpan, dan
    // nilainya dihitung dari A tanpa ada yang sadar.
    it('jawaban yang diganti selagi kiriman di jalan tetap menunggu giliran kirim', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101]))

        const fetchAsli = globalThis.fetch
        let lepaskan

        globalThis.fetch = vi.fn((alamat, pengaturan) => new Promise((selesai) => {
            lepaskan = () => selesai(fetchAsli(alamat, pengaturan))
        }))

        const kiriman = mesin.sinkronSekarang()

        await mesin.jawab(101, { pilihan_ids: [9012] })
        lepaskan()
        await kiriman

        globalThis.fetch = fetchAsli

        expect(mesin.keadaan.tertunda).toBe(1)

        const tersimpan = await penyimpanan.bacaJawaban()

        expect(tersimpan[0].terkirim).toBe(1)
        expect(tersimpan[0].versi_lokal).toBe(2)

        await mesin.sinkronSekarang()

        expect(jaringan.panggilan.at(-1).isi.perubahan).toEqual([
            expect.objectContaining({ soal_id: 101, pilihan_ids: [9012], versi_lokal: 2 }),
        ])
        expect(mesin.keadaan.tertunda).toBe(0)
    })

    // Satu balasan yang tidak bisa diterapkan, misalnya penyimpanan perangkat
    // yang menolak menulis, tidak boleh menghentikan denyut. Kalau berhenti,
    // jawaban berikutnya tidak pernah terkirim dan tidak ada yang sadar.
    it('denyut tetap berjalan sesudah satu kiriman gagal diterapkan', async () => {
        const mesin = await mesinBerjalan()

        // IndexedDB tiruan memakai setImmediate sungguhan, jadi ditunggu di
        // luar jam palsu.
        const tuntaskan = async () => {
            for (let i = 0; i < 50; i++) {
                await new Promise((selesai) => setImmediate(selesai))
            }
        }

        await mesin.jawab(101, { pilihan_ids: [9011] })
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron('bukan daftar'))

        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })

        try {
            mesin.nyalakan()
            await tuntaskan()

            // Putaran denyut pertama melempar galat saat menerapkan balasan.
            await vi.advanceTimersByTimeAsync(20000)
            await tuntaskan()

            jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101]))
            await vi.advanceTimersByTimeAsync(20000)
            await tuntaskan()

            expect(mesin.keadaan.tertunda).toBe(0)
        } finally {
            mesin.matikan()
            vi.useRealTimers()
        }
    })

    // PRD bagian 9.5. Perangkat baru melanjutkan jawaban dan nomor versinya
    // dari server. Kalau mulai lagi dari versi satu, server mengabaikan
    // setiap jawaban yang diganti di sana tanpa ada yang sadar.
    it('melanjutkan jawaban dari server saat pindah perangkat', async () => {
        jaringan.aturBalasan('/api/ujian/mulai', {
            ...PAKET,
            jawaban: [{ soal_id: 101, pilihan_ids: [9011], teks: null, ragu: true, versi_lokal: 5 }],
        })

        const mesin = buatMesin()

        await mesin.mulai('482913')
        await mesin.muatDariPerangkat()

        expect(mesin.keadaan.jawaban.get(101).pilihan_ids).toEqual([9011])
        expect(mesin.keadaan.jawaban.get(101).ragu).toBe(true)
        expect(mesin.keadaan.tertunda).toBe(0)

        await mesin.jawab(101, { pilihan_ids: [9012] })
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101]))
        await mesin.sinkronSekarang()

        expect(jaringan.panggilan.at(-1).isi.perubahan[0].versi_lokal).toBe(6)
    })

    // Aturan 7: jawaban lokal tidak dihapus sebelum server mengonfirmasi.
    // Masuk lagi lewat token di perangkat yang sama tidak boleh membuangnya.
    it('tidak membuang jawaban yang belum terkirim saat masuk lagi di perangkat yang sama', async () => {
        const mesin = await mesinBerjalan()

        jaringan.matikan()
        await mesin.jawab(102, { teks: 'Ditulis saat jaringan mati.' })
        jaringan.hidupkan()

        const lagi = buatMesin()

        await lagi.mulai('482913')
        await lagi.muatDariPerangkat()

        expect(lagi.keadaan.jawaban.get(102).teks).toBe('Ditulis saat jaringan mati.')
        expect(lagi.keadaan.tertunda).toBe(1)
    })

    it('jawaban server yang lebih baru mengalahkan salinan lama di perangkat', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101]))
        await mesin.sinkronSekarang()

        // Sementara itu siswa sempat mengganti jawabannya di perangkat lain.
        jaringan.aturBalasan('/api/ujian/mulai', {
            ...PAKET,
            jawaban: [{ soal_id: 101, pilihan_ids: [9012], teks: null, ragu: false, versi_lokal: 4 }],
        })

        const lagi = buatMesin()

        await lagi.mulai('482913')
        await lagi.muatDariPerangkat()

        expect(lagi.keadaan.jawaban.get(101).pilihan_ids).toEqual([9012])
        expect(lagi.keadaan.tertunda).toBe(0)
    })

    // Pengawas bisa mengumpulkan atas nama siswa. Perangkat yang masih
    // terbuka harus berhenti, bukan terus mengirim diam diam sehingga siswa
    // mengira jawabannya masih diterima.
    it('berhenti kalau ujiannya sudah dikumpulkan dari luar', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })
        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'sudah_dikumpulkan' }, 422)
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.kodeBerhenti).toBe('sudah_dikumpulkan')

        const sebelum = jaringan.panggilan.length

        await mesin.sinkronSekarang()

        expect(jaringan.panggilan).toHaveLength(sebelum)
    })
})
