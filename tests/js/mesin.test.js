import { beforeEach, describe, expect, it, vi } from 'vitest'
import { PAKET, balasanSinkron, bersihkanBasis, buatJaringan } from './bantuan.js'
import { sidikKode } from '../../resources/js/ujian/kunci.js'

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

async function mesinBerjalan(opsi = {}) {
    jaringan.aturBalasan('/api/ujian/mulai', PAKET)

    const mesin = buatMesin(opsi)

    await mesin.mulai('482913')
    await mesin.muatDariPerangkat()

    return mesin
}

// IndexedDB tiruan memakai setImmediate sungguhan, jadi ditunggu di luar jam
// palsu.
async function tuntaskan() {
    for (let i = 0; i < 50; i++) {
        await new Promise((selesai) => setImmediate(selesai))
    }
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
        const mesin = await mesinBerjalan({ acak: () => 0 })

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

    // Perangkat hanya mengirim kalau ada jawaban berubah, padahal papan pantau
    // menyebut siswa terputus sesudah dua menit tanpa kabar. Siswa yang lama
    // berpikir di satu soal dulu ikut tertulis terputus.
    it('mengabari server sekitar tiap semenit walau tidak ada jawaban yang berubah', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        const mesin = await mesinBerjalan({ acak: () => 0 })
        const kiriman = () => jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/sinkron')

        try {
            jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([]))
            mesin.nyalakan()
            await tuntaskan()

            await vi.advanceTimersByTimeAsync(40000)
            await tuntaskan()

            expect(kiriman()).toHaveLength(0)

            await vi.advanceTimersByTimeAsync(20000)
            await tuntaskan()

            expect(kiriman()).toHaveLength(1)
            expect(kiriman()[0].isi.perubahan).toEqual([])

            // Kabar berikutnya baru semenit sesudah kabar terakhir.
            await vi.advanceTimersByTimeAsync(40000)
            await tuntaskan()

            expect(kiriman()).toHaveLength(1)
        } finally {
            mesin.matikan()
            vi.useRealTimers()
        }
    })

    // Saat jaringan sekolah pulih, ratusan HP yang terputus bersamaan dulu
    // mencoba ulang pada detik yang sama. Acakan hanya menambah jeda, tidak
    // pernah menguranginya.
    it('jeda kirim dan coba ulang ditambah acakan', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        const mesin = await mesinBerjalan({ acak: () => 1 })
        const percobaan = () => globalThis.fetch.mock.calls
            .filter(([alamat]) => alamat === '/api/ujian/sinkron').length

        try {
            mesin.nyalakan()
            await tuntaskan()

            jaringan.matikan()
            await mesin.jawab(101, { pilihan_ids: [9011] })

            // Denyut biasa 20 detik jadi paling lama 24 detik.
            await vi.advanceTimersByTimeAsync(23900)
            await tuntaskan()

            expect(percobaan()).toBe(0)

            await vi.advanceTimersByTimeAsync(100)
            await tuntaskan()

            expect(percobaan()).toBe(1)

            // Coba ulang pertama 5 detik jadi paling lama 7,5 detik.
            await vi.advanceTimersByTimeAsync(7400)
            await tuntaskan()

            expect(percobaan()).toBe(1)

            await vi.advanceTimersByTimeAsync(100)
            await tuntaskan()

            expect(percobaan()).toBe(2)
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

    // PRD 12: halaman ujian yang ditinggalkan dicatat lalu ditampilkan ke
    // pengawas. Paling berguna untuk siswa yang mengerjakan dari rumah tanpa
    // pengawas.
    it('mencatat halaman yang ditinggalkan di perangkat', async () => {
        const mesin = await mesinBerjalan()

        mesin.mulaiKeluar()
        mesin.mulaiKeluar()
        await tuntaskan()

        expect(mesin.keadaan.sesi.jumlah_keluar).toBe(2)
        expect((await penyimpanan.bacaSesi()).jumlah_keluar).toBe(2)
    })

    it('jumlah keluar yang baru ikut terkirim walau tidak ada jawaban yang berubah', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        const mesin = await mesinBerjalan({ acak: () => 0 })
        const kiriman = () => jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/sinkron')

        try {
            jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([]))
            mesin.nyalakan()
            await tuntaskan()

            mesin.mulaiKeluar()
            await tuntaskan()

            // Langsung dikirim, tanpa menunggu denyut berikutnya.
            expect(kiriman()).toHaveLength(1)
            expect(kiriman()[0].isi.keluar).toBe(1)

            // Sudah diterima server, jadi tidak dikirim lagi sebelum semenit.
            await vi.advanceTimersByTimeAsync(20000)
            await tuntaskan()

            expect(kiriman()).toHaveLength(1)
        } finally {
            mesin.matikan()
            vi.useRealTimers()
        }
    })

    it('mengumpulkan membawa jumlah keluar', async () => {
        const mesin = await mesinBerjalan()

        mesin.mulaiKeluar()
        await tuntaskan()
        jaringan.aturBalasan('/api/ujian/kumpulkan', balasanSinkron([], { status: 'dikumpulkan' }))
        await mesin.kumpulkan()

        expect(jaringan.panggilan.at(-1).isi.keluar).toBe(1)
    })

    // Masuk lagi di perangkat yang sama tidak boleh kehilangan hitungan yang
    // belum terkirim, dan perangkat baru melanjutkan hitungan dari server.
    it('masuk lagi memakai jumlah keluar terbesar dari server dan perangkat', async () => {
        const mesin = await mesinBerjalan()

        jaringan.matikan()
        mesin.mulaiKeluar()
        mesin.mulaiKeluar()
        mesin.mulaiKeluar()
        await tuntaskan()
        jaringan.hidupkan()

        jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET, jumlah_keluar: 1 })

        const lagi = buatMesin()

        await lagi.mulai('482913')
        await lagi.muatDariPerangkat()

        expect(lagi.keadaan.sesi.jumlah_keluar).toBe(3)
    })

    it('perangkat baru melanjutkan jumlah keluar dari server', async () => {
        jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET, jumlah_keluar: 4 })

        const mesin = buatMesin()

        await mesin.mulai('482913')
        await mesin.muatDariPerangkat()
        mesin.mulaiKeluar()
        await tuntaskan()

        expect(mesin.keadaan.sesi.jumlah_keluar).toBe(5)
    })
})

// Kunci layar 10 Oktober 2026. Server menyalakannya lewat tutup_aktif, dan
// kodenya hanya dikirim sebagai sidik.
describe('kunci layar', () => {
    const PAKET_TERKUNCI = { ...PAKET, tutup_aktif: true, kode_buka_sidik: sidikKode(7, '482913') }

    beforeEach(async () => {
        await siapkan()
    })

    async function mesinTerkunci(opsi = {}, paket = PAKET_TERKUNCI) {
        jaringan.aturBalasan('/api/ujian/mulai', paket)

        const mesin = buatMesin(opsi)

        await mesin.mulai('482913')
        await mesin.muatDariPerangkat()

        return mesin
    }

    const kiriman = () => jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/sinkron')

    it('keluar halaman mengunci dan langsung mengabari server lewat keepalive', async () => {
        const mesin = await mesinTerkunci()

        const hasil = mesin.mulaiKeluar()

        expect(hasil).toEqual({ keluar: 1, tutupKe: 1, berbunyi: true })
        expect(mesin.terkunci).toBe(true)

        await tuntaskan()

        expect(kiriman()).toHaveLength(1)
        expect(kiriman()[0].isi).toEqual({
            perubahan: [], keluar: 1, detik_keluar: 0, tutup_ke: 1, dibuka_ke: 0, buka_kode: 0,
        })
        expect(globalThis.fetch.mock.calls.at(-1)[1].keepalive).toBe(true)
        expect((await penyimpanan.bacaSesi()).tutup_ke).toBe(1)
    })

    // Paket dari server lama, siswa dari rumah, dan sakelar sekolah yang
    // mati semuanya berarti tutup_aktif tidak menyala.
    it('tanpa tutup_aktif hanya dihitung, tanpa kunci dan tanpa sirene', async () => {
        const mesin = await mesinTerkunci({}, PAKET)

        expect(mesin.mulaiKeluar()).toEqual({ keluar: 1, tutupKe: 0, berbunyi: false })
        expect(mesin.terkunci).toBe(false)
    })

    it('keluar lagi selagi masih terkunci tetap satu kunci', async () => {
        const mesin = await mesinTerkunci()

        mesin.mulaiKeluar()
        expect(mesin.mulaiKeluar()).toEqual({ keluar: 2, tutupKe: 1, berbunyi: true })
    })

    it('Buka kunci dari pengawas sampai lewat balasan sinkron', async () => {
        const mesin = await mesinTerkunci()

        mesin.mulaiKeluar()
        await tuntaskan()

        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([], { dibuka_ke: 1, tutup_aktif: true }))
        await mesin.sinkronSekarang()

        expect(mesin.terkunci).toBe(false)
        expect((await penyimpanan.bacaSesi()).dibuka_ke).toBe(1)
    })

    it('keluar lagi sesudah dibuka mengunci lagi', async () => {
        const mesin = await mesinTerkunci()

        mesin.mulaiKeluar()
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([], { dibuka_ke: 1, tutup_aktif: true }))
        await mesin.sinkronSekarang()

        expect(mesin.mulaiKeluar().tutupKe).toBe(2)
        expect(mesin.terkunci).toBe(true)
    })

    // Balasan lama yang tiba belakangan tidak boleh mengunci lagi.
    it('dibuka_ke dari server tidak pernah mundur', async () => {
        const mesin = await mesinTerkunci()

        mesin.mulaiKeluar()
        await mesin.bukaDenganKode('482913')

        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([], { dibuka_ke: 0, tutup_aktif: true }))
        await mesin.sinkronSekarang()

        expect(mesin.terkunci).toBe(false)
    })

    it('sakelar sekolah yang dimatikan membuka kunci di kiriman berikutnya', async () => {
        const mesin = await mesinTerkunci()

        mesin.mulaiKeluar()
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([], { dibuka_ke: 0, tutup_aktif: false }))
        await mesin.sinkronSekarang()

        expect(mesin.terkunci).toBe(false)
        expect(mesin.mulaiKeluar().berbunyi).toBe(false)
    })

    it('kode pengawas membuka kunci saat jaringan putus dan jumlahnya dilaporkan', async () => {
        const mesin = await mesinTerkunci()

        jaringan.matikan()
        mesin.mulaiKeluar()

        expect(await mesin.bukaDenganKode('111111')).toBe(false)
        expect(mesin.terkunci).toBe(true)

        expect(await mesin.bukaDenganKode('482913')).toBe(true)
        expect(mesin.terkunci).toBe(false)

        await tuntaskan()
        jaringan.hidupkan()
        await mesin.sinkronSekarang()

        expect(kiriman().at(-1).isi).toMatchObject({ tutup_ke: 1, dibuka_ke: 1, buka_kode: 1 })
    })

    it('kode tidak berbuat apa apa kalau tidak sedang terkunci', async () => {
        const mesin = await mesinTerkunci()

        expect(await mesin.bukaDenganKode('482913')).toBe(false)
        expect(mesin.keadaan.sesi.buka_kode ?? 0).toBe(0)
    })

    it('lama keluar ditambahkan saat kembali lalu langsung dikirim', async () => {
        const mesin = await mesinTerkunci()

        mesin.mulaiKeluar()
        await tuntaskan()
        await mesin.selesaiKeluar(42)

        expect(kiriman().at(-1).isi.detik_keluar).toBe(42)
        expect((await penyimpanan.bacaSesi()).detik_keluar).toBe(42)
    })

    // Tanda pergi di localStorage bisa lebih baru dari IndexedDB yang belum
    // sempat menyimpan sebelum Chrome ditutup.
    it('tanda pergi memastikan hitungan yang belum tersimpan', async () => {
        const mesin = await mesinTerkunci()

        await mesin.pastikanHitungan({ keluar: 2, tutupKe: 1 })

        expect(mesin.keadaan.sesi.jumlah_keluar).toBe(2)
        expect(mesin.terkunci).toBe(true)
    })

    it('selama terkunci HP bertanya tiap sepuluh detik, bukan dua puluh', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        const mesin = await mesinTerkunci({ acak: () => 0 })

        try {
            jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([], { dibuka_ke: 0, tutup_aktif: true }))
            mesin.mulaiKeluar()
            await tuntaskan()
            mesin.nyalakan()
            await tuntaskan()

            const sebelum = kiriman().length

            await vi.advanceTimersByTimeAsync(10000)
            await tuntaskan()
            await vi.advanceTimersByTimeAsync(10000)
            await tuntaskan()

            expect(kiriman().length - sebelum).toBe(2)
        } finally {
            mesin.matikan()
            vi.useRealTimers()
        }
    })

    // Ditemukan saat dicoba di Chromium: denyut yang sudah terjadwal 20 detik
    // sebelum terkunci membuat Buka kunci baru sampai 16 detik kemudian.
    it('terkunci di tengah denyut langsung pindah ke jeda sepuluh detik', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        const mesin = await mesinTerkunci({ acak: () => 0 })

        try {
            jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([], { dibuka_ke: 0, tutup_aktif: true }))
            mesin.nyalakan()
            await tuntaskan()
            await vi.advanceTimersByTimeAsync(5000)

            mesin.mulaiKeluar()
            await tuntaskan()

            const sebelum = kiriman().length

            await vi.advanceTimersByTimeAsync(10000)
            await tuntaskan()

            expect(kiriman().length - sebelum).toBe(1)
        } finally {
            mesin.matikan()
            vi.useRealTimers()
        }
    })

    it('masuk lagi memakai hitungan kunci terbesar dari server dan perangkat', async () => {
        const mesin = await mesinTerkunci()

        jaringan.matikan()
        mesin.mulaiKeluar()
        await tuntaskan()
        jaringan.hidupkan()

        jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET_TERKUNCI, tutup_ke: 0, dibuka_ke: 0 })

        const lagi = buatMesin()

        await lagi.mulai('482913')
        await lagi.muatDariPerangkat()

        expect(lagi.terkunci).toBe(true)
    })

    it('mengumpulkan membawa seluruh laporan', async () => {
        const mesin = await mesinTerkunci()

        mesin.mulaiKeluar()
        await tuntaskan()
        jaringan.aturBalasan('/api/ujian/kumpulkan', balasanSinkron([], { status: 'dikumpulkan' }))
        await mesin.kumpulkan()

        expect(jaringan.panggilan.at(-1).isi).toMatchObject({ keluar: 1, tutup_ke: 1, dibuka_ke: 0 })
    })
})
