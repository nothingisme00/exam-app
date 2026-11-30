import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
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

async function mesinBerjalan(opsi = {}, paket = PAKET) {
    jaringan.aturBalasan('/api/ujian/mulai', paket)

    const mesin = buatMesin(opsi)

    await mesin.mulai('482913')
    await mesin.muatDariPerangkat(PAKET.siswa_id)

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

    // Siswa dari rumah yang punya dua ujian sehari tidak membawa token
    // pembeda, jadi HP menyebut ujian yang dipilih siswa di beranda.
    it('mulai menyebut ujian yang dipilih siswa', async () => {
        jaringan.aturBalasan('/api/ujian/mulai', PAKET)

        await buatMesin().mulai('', PAKET.peserta_id)

        expect(jaringan.panggilan[0].isi).toEqual({ token: '', tujuan: PAKET.peserta_id })
    })

    // Kata sandi siswa diganti operator di tengah ujian, atau akunnya
    // dimatikan. Dulu HP mengira jaringannya putus dan menulis sedang dikirim
    // selamanya, tanpa siswa tahu harus masuk lagi.
    it('akun yang dikeluarkan meminta masuk lagi tanpa membuang apapun', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })
        jaringan.aturBalasan('/api/ujian/sinkron', { message: 'Unauthenticated.' }, 401)
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.perluMasuk).toBe(true)
        expect(mesin.keadaan.kodeBerhenti).toBeNull()
        expect(await penyimpanan.bacaSoal()).toHaveLength(2)
        expect(await penyimpanan.bacaJawaban()).toHaveLength(1)

        // Sesudah masuk lagi, misalnya dari tab lain, kiriman diterima lagi.
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101]))
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.perluMasuk).toBe(false)
        expect(mesin.keadaan.tertunda).toBe(0)
    })

    // Wifi sekolah yang tersendat bisa membuat satu kiriman tidak pernah
    // dibalas. Dulu kiriman itu menahan semua kiriman berikutnya, dan layar
    // menulis sedang dikirim walaupun jaringannya sudah pulih.
    it('tombol muat ulang membatalkan kiriman yang menggantung lalu langsung mengirim', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })

        const jaringanBiasa = globalThis.fetch
        globalThis.fetch = vi.fn((alamat, pengaturan) => new Promise((selesai, gagal) => {
            pengaturan.signal?.addEventListener('abort', () => gagal(new Error('dibatalkan')))
        }))

        const menggantung = mesin.sinkronSekarang()

        globalThis.fetch = jaringanBiasa
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101]))

        await expect(mesin.muatUlang()).resolves.toBe(true)
        await expect(menggantung).resolves.toBe(false)
        expect(mesin.keadaan.tertunda).toBe(0)
        expect(jaringan.panggilan.at(-1).alamat).toBe('/api/ujian/sinkron')
    })

    it('kiriman yang menggantung dilepas sendiri sesudah batas tunggu', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })

        try {
            const mesin = await mesinBerjalan()

            await mesin.jawab(101, { pilihan_ids: [9011] })

            const jaringanBiasa = globalThis.fetch
            globalThis.fetch = vi.fn((alamat, pengaturan) => new Promise((selesai, gagal) => {
                pengaturan.signal?.addEventListener('abort', () => gagal(new Error('dibatalkan')))
            }))

            const menggantung = mesin.sinkronSekarang()

            globalThis.fetch = jaringanBiasa
            await vi.advanceTimersByTimeAsync(20000)

            await expect(menggantung).resolves.toBe(false)

            jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101]))
            await expect(mesin.sinkronSekarang()).resolves.toBe(true)
        } finally {
            vi.useRealTimers()
        }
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
    // Sejak 18 November 2026 tiap 10 detik, supaya tombol pengawas seperti
    // Kumpulkan sekarang sampai di HP siswa yang sedang diam dalam beberapa
    // detik.
    it('mengabari server tiap 10 detik walau tidak ada jawaban yang berubah', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        const mesin = await mesinBerjalan({ acak: () => 0 })
        const kiriman = () => jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/sinkron')

        try {
            jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([]))
            mesin.nyalakan()
            await tuntaskan()

            // Halaman yang baru dibuka langsung berkabar sekali.
            expect(kiriman()).toHaveLength(1)
            expect(kiriman()[0].isi.perubahan).toEqual([])

            await vi.advanceTimersByTimeAsync(5000)
            await tuntaskan()

            expect(kiriman()).toHaveLength(1)

            await vi.advanceTimersByTimeAsync(5000)
            await tuntaskan()

            expect(kiriman()).toHaveLength(2)
            expect(kiriman()[1].isi.perubahan).toEqual([])

            // Kabar berikutnya baru 10 detik sesudah kabar terakhir.
            await vi.advanceTimersByTimeAsync(5000)
            await tuntaskan()

            expect(kiriman()).toHaveLength(2)

            await vi.advanceTimersByTimeAsync(5000)
            await tuntaskan()

            expect(kiriman()).toHaveLength(3)
        } finally {
            mesin.matikan()
            vi.useRealTimers()
        }
    })

    // Jawaban sampai di papan pantau dalam beberapa detik, bukan menunggu
    // denyut 20 detik. Permintaan pemilik produk 18 November 2026.
    it('jawaban terkirim dalam 5 detik sesudah dipilih', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        const mesin = await mesinBerjalan({ acak: () => 0 })
        const kiriman = () => jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/sinkron')

        try {
            jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101]))
            mesin.nyalakan()
            await tuntaskan()
            const awal = kiriman().length
            await mesin.jawab(101, { pilihan_ids: [9011] })

            await vi.advanceTimersByTimeAsync(5000)
            await tuntaskan()

            expect(kiriman()).toHaveLength(awal + 1)
            expect(kiriman().at(-1).isi.perubahan.map((satu) => satu.soal_id)).toEqual([101])
        } finally {
            mesin.matikan()
            vi.useRealTimers()
        }
    })

    // Siswa yang menjawab cepat tidak mengirim tiap ketukan. Paling banyak
    // sekali tiap 5 detik, jadi 12 kali semenit di bawah pembatas 20.
    it('menjawab terus tidak mengirim lebih dari sekali tiap 5 detik', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        const mesin = await mesinBerjalan({ acak: () => 0 })
        const kiriman = () => jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/sinkron')

        try {
            jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101]))
            mesin.nyalakan()
            await tuntaskan()
            const awal = kiriman().length

            for (let detik = 0; detik < 20; detik++) {
                await mesin.jawab(101, { pilihan_ids: [detik % 2 ? 9011 : 9012] })
                await vi.advanceTimersByTimeAsync(1000)
                await tuntaskan()
            }

            expect(kiriman().length - awal).toBeLessThanOrEqual(4)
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
        const semua = () => globalThis.fetch.mock.calls
            .filter(([alamat]) => alamat === '/api/ujian/sinkron').length
        let awal = 0
        const percobaan = () => semua() - awal

        try {
            mesin.nyalakan()
            await tuntaskan()
            awal = semua()

            jaringan.matikan()
            await mesin.jawab(101, { pilihan_ids: [9011] })

            // Denyut biasa 5 detik jadi paling lama 6 detik.
            await vi.advanceTimersByTimeAsync(5900)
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
        await mesin.muatDariPerangkat(PAKET.siswa_id)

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
        await lagi.muatDariPerangkat(PAKET.siswa_id)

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
        await lagi.muatDariPerangkat(PAKET.siswa_id)

        expect(lagi.keadaan.jawaban.get(101).pilihan_ids).toEqual([9012])
        expect(lagi.keadaan.tertunda).toBe(0)
    })

    // Pengawas bisa mengumpulkan atas nama siswa. Perangkat yang masih
    // terbuka harus berhenti, bukan terus mengirim diam diam sehingga siswa
    // mengira jawabannya masih diterima.
    // Waktu habis tepat saat WiFi ruangan mati. Dulu HP mencoba mengumpulkan
    // sekali saja di detik nol, dan jawaban menit terakhir tertinggal di HP
    // tanpa ada yang tahu. Keputusan pemilik produk 16 Oktober 2026.
    it('waktu habis saat jaringan mati terus mencoba mengumpulkan sampai diterima', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        const mesin = await mesinBerjalan({ acak: () => 0 }, { ...PAKET, waktu_selesai: PAKET.waktu_server })
        const percobaan = () => globalThis.fetch.mock.calls
            .filter(([alamat]) => alamat === '/api/ujian/kumpulkan').length

        try {
            await mesin.jawab(101, { pilihan_ids: [9011] })
            jaringan.matikan()
            mesin.nyalakan()
            await tuntaskan()

            expect(mesin.sisaDetik()).toBe(0)

            await vi.advanceTimersByTimeAsync(5000)
            await tuntaskan()

            expect(percobaan()).toBe(1)

            // Jeda coba ulang ikut makin panjang, supaya ratusan HP yang
            // waktunya habis bersamaan tidak menyerbu server saat pulih.
            await vi.advanceTimersByTimeAsync(10000)
            await tuntaskan()

            expect(percobaan()).toBe(2)
            expect(mesin.keadaan.selesai).toBeFalsy()

            jaringan.hidupkan()
            await vi.advanceTimersByTimeAsync(20000)
            await tuntaskan()

            expect(percobaan()).toBe(3)
            expect(mesin.keadaan.selesai).toBe(true)
            expect(jaringan.panggilan.at(-1).isi.perubahan.map((satu) => satu.soal_id)).toEqual([101])
            expect(await penyimpanan.bacaJawaban()).toEqual([])

            await vi.advanceTimersByTimeAsync(60000)
            await tuntaskan()

            expect(percobaan()).toBe(3)
        } finally {
            mesin.matikan()
            vi.useRealTimers()
        }
    })

    // Jaringan pulih lebih dari semenit sesudah waktu habis. Jawabannya tetap
    // di HP supaya terkirim lewat token sesudah pengawas menekan Buka kembali,
    // dan layar menyebut jumlahnya.
    it('waktu habis yang ditolak server menyisakan jawaban yang belum terkirim', async () => {
        const mesin = await mesinBerjalan({}, { ...PAKET, waktu_selesai: PAKET.waktu_server })

        await mesin.jawab(101, { pilihan_ids: [9011] })
        await mesin.jawab(102, { teks: 'Setengah alas kali tinggi.' })
        jaringan.aturBalasan('/api/ujian/kumpulkan', { kode: 'waktu_habis' }, 422)

        await mesin.kumpulkan()

        expect(mesin.keadaan.kodeBerhenti).toBe('waktu_habis')
        expect(mesin.keadaan.tertunda).toBe(2)
        expect((await penyimpanan.bacaJawaban()).map((satu) => satu.soal_id).sort()).toEqual([101, 102])
    })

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
    // pengawas, tanpa hukuman otomatis. Paling berguna untuk siswa yang
    // mengerjakan dari rumah tanpa pengawas.
    // Sejak 12 November 2026 keluar halaman juga mengunci layar soal sampai
    // pengawas menekan Izinkan lanjut. Keluar lagi selama terkunci tidak
    // dihitung, supaya alarm pengawas tidak berbunyi berulang.
    it('keluar halaman mengunci dan tercatat di perangkat', async () => {
        const mesin = await mesinBerjalan()

        await mesin.catatKeluar()
        await mesin.catatKeluar()

        expect(mesin.keadaan.sesi.jumlah_keluar).toBe(1)
        expect(mesin.keadaan.sesi.terkunci).toBe(true)

        const tersimpan = await penyimpanan.bacaSesi()

        expect(tersimpan.jumlah_keluar).toBe(1)
        expect(tersimpan.terkunci).toBe(true)
    })

    // Muat ulang lewat browser: kabar keluar sampai di server, tetapi tulisan
    // kunci di perangkat hilang selagi halamannya dibongkar. HP menyusul dari
    // balasan server tanpa menaikkan hitungan keluar.
    it('menyusul kunci dari server kalau tulisan di perangkat hilang', async () => {
        const mesin = await mesinBerjalan()

        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([], { terkunci: true }))
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.sesi.terkunci).toBe(true)
        expect(mesin.keadaan.sesi.jumlah_keluar ?? 0).toBe(0)
        expect((await penyimpanan.bacaSesi()).terkunci).toBe(true)
    })

    it('server yang belum tahu tidak membuka kunci di perangkat', async () => {
        const mesin = await mesinBerjalan()

        jaringan.matikan()
        await mesin.catatKeluar()
        jaringan.hidupkan()
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([], { terkunci: false }))
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.sesi.terkunci).toBe(true)
    })

    it('memuat ulang halaman tetap terkunci', async () => {
        const mesin = await mesinBerjalan()

        await mesin.catatKeluar()

        const lagi = buatMesin()

        await lagi.muatDariPerangkat(PAKET.siswa_id)

        expect(lagi.keadaan.sesi.terkunci).toBe(true)
    })

    // Siswa pindah aplikasi lalu menutup paksa Chrome. Kabar keluarnya sampai
    // dan server mengunci, tetapi tulisan kunci di perangkat ikut hilang.
    // Begitu link ujian dibuka lagi, HP langsung bertanya ke server tanpa
    // menunggu jeda, jadi soal tidak sempat dikerjakan. Dulu baru 10 detik
    // kemudian. Laporan 21 November 2026.
    it('dibuka lagi sesudah ditutup paksa langsung menyusul kunci dari server', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        await mesinBerjalan({ acak: () => 0 })

        const lagi = buatMesin({ acak: () => 0 })

        try {
            await lagi.muatDariPerangkat(PAKET.siswa_id)

            expect(lagi.keadaan.sesi.terkunci).not.toBe(true)

            jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([], { terkunci: true }))
            lagi.nyalakan()
            await tuntaskan()

            expect(lagi.keadaan.sesi.terkunci).toBe(true)
            expect(lagi.keadaan.sesi.jumlah_keluar ?? 0).toBe(0)
        } finally {
            lagi.matikan()
            vi.useRealTimers()
        }
    })

    // Pengawas dikabari saat itu juga, bukan menunggu denyut 20 detik.
    it('keluar halaman langsung dikabarkan', async () => {
        const mesin = await mesinBerjalan()

        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([]))
        await mesin.catatKeluar()
        await tuntaskan()

        const kiriman = jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/sinkron')

        expect(kiriman).toHaveLength(1)
        expect(kiriman[0].isi.keluar).toBe(1)
    })

    // Chrome Android membekukan halaman begitu siswa pindah aplikasi. Kalau
    // kabarnya baru dikirim sesudah menunggu penyimpanan perangkat, kabar itu
    // tertahan sampai siswa kembali dan pengawas tidak pernah tahu. Dikirim
    // serentak di penangan peristiwa, dengan keepalive supaya tetap sampai.
    it('kabar keluar berangkat sebelum menunggu penyimpanan perangkat', async () => {
        const mesin = await mesinBerjalan()

        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([]))
        const tunggu = mesin.catatKeluar()

        const kiriman = jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/sinkron')

        expect(kiriman).toHaveLength(1)
        expect(kiriman[0].isi).toEqual({ perubahan: [], keluar: 1 })
        expect(kiriman[0].keepalive).toBe(true)

        await tunggu
    })

    it('kabar keluar tetap berangkat walaupun kiriman lain masih di jalan', async () => {
        const mesin = await mesinBerjalan()

        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101]))
        await mesin.jawab(101, { pilihan_ids: [9011] })

        const fetchAsli = globalThis.fetch
        let lepaskan

        globalThis.fetch = vi.fn((alamat, pengaturan) => {
            if (pengaturan.keepalive) {
                return fetchAsli(alamat, pengaturan)
            }

            return new Promise((selesai) => {
                lepaskan = () => selesai(fetchAsli(alamat, pengaturan))
            })
        })

        const lambat = mesin.sinkronSekarang()

        await mesin.catatKeluar()

        const kabar = globalThis.fetch.mock.calls.filter(([, pengaturan]) => pengaturan.keepalive)

        expect(kabar).toHaveLength(1)
        expect(JSON.parse(kabar[0][1].body).keluar).toBe(1)

        lepaskan()
        await lambat
        globalThis.fetch = fetchAsli
    })

    // Selama terkunci HP bertanya tiap 4 detik apakah pengawas sudah
    // mengizinkan, supaya siswa tidak perlu memuat ulang. Pembatas sinkron 20
    // kali semenit, jadi 15 masih aman.
    it('selama terkunci bertanya ke server tiap 4 detik', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        const mesin = await mesinBerjalan({ acak: () => 0 })
        const kiriman = () => jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/sinkron')

        try {
            // Denyut sudah berjalan dengan jeda 20 detik sebelum siswa keluar.
            jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([]))
            mesin.nyalakan()
            await tuntaskan()
            await mesin.catatKeluar()
            await tuntaskan()
            const awal = kiriman().length

            // Putaran berikutnya baru dijadwalkan sesudah penyimpanan
            // perangkat selesai, yang berjalan di luar jam palsu.
            for (let i = 0; i < 3; i++) {
                await vi.advanceTimersByTimeAsync(4000)
                await tuntaskan()
            }

            expect(kiriman().length - awal).toBe(3)
        } finally {
            mesin.matikan()
            vi.useRealTimers()
        }
    })

    // Selama siswa di aplikasi lain kiriman bisa gagal. Dulu jedanya lalu
    // memanjang sampai 40 detik lebih, dan sesudah pengawas mengizinkan siswa
    // menunggu hampir semenit sampai memuat ulang sendiri. Laporan 18 November
    // 2026. HP yang terkunci hanya sedikit, jadi tidak ikut menahan gelombang.
    it('selama terkunci jedanya tidak memanjang walau kiriman gagal', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        const mesin = await mesinBerjalan({ acak: () => 0 })
        const percobaan = () => globalThis.fetch.mock.calls.filter(([alamat]) => alamat === '/api/ujian/sinkron').length

        try {
            jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([]))
            mesin.nyalakan()
            await tuntaskan()
            await mesin.catatKeluar()
            await tuntaskan()

            jaringan.matikan()

            for (let i = 0; i < 3; i++) {
                await vi.advanceTimersByTimeAsync(4000)
                await tuntaskan()
            }

            const awal = percobaan()

            for (let i = 0; i < 3; i++) {
                await vi.advanceTimersByTimeAsync(4000)
                await tuntaskan()
            }

            expect(percobaan() - awal).toBe(3)
        } finally {
            jaringan.hidupkan()
            mesin.matikan()
            vi.useRealTimers()
        }
    })

    // HP yang terkunci menunggu izin pengawas. sesi_pindah saat ia mencoba masuk
    // berarti belum diizinkan atau ada HP lain yang lebih dulu masuk, jadi HP
    // ini tetap di layar terkunci dan mencoba lagi. Dulu mesinnya berhenti
    // total, dan hanya memuat ulang yang menolong.
    it('sesi_pindah saat membuka kunci tidak menghentikan mesin', async () => {
        const mesin = await mesinBerjalan()

        await mesin.catatKeluar()
        await tuntaskan()

        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'token_salah' }, 409)
        jaringan.aturBalasan('/api/ujian/mulai', { kode: 'sesi_pindah' }, 409)
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.kodeBerhenti).toBeNull()
        expect(mesin.keadaan.sesi.terkunci).toBe(true)

        // Kabar keluarnya sudah sampai, jadi server menyebut hitungan yang sama.
        jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET, token_sesi: 'token-baru', jumlah_keluar: 1 })
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.sesi.terkunci).toBe(false)
    })

    // Izinkan lanjut mengosongkan token perangkat di server, jadi kiriman
    // berikutnya dibalas token_salah. HP yang terkunci lalu masuk lagi sendiri
    // lewat token ruang yang diingatnya, tanpa siswa mengetik apapun.
    it('terbuka sendiri sesudah pengawas mengizinkan dan jawaban tetap dibawa', async () => {
        const mesin = await mesinBerjalan()

        // Kabar keluar tidak membawa jawaban, jadi jawaban ini masih tertunda.
        await mesin.jawab(101, { pilihan_ids: [9011] })
        await mesin.catatKeluar()
        await tuntaskan()

        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'token_salah' }, 409)
        jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET, token_sesi: 'token-baru', jumlah_keluar: 1 })
        await mesin.sinkronSekarang()
        await tuntaskan()

        const masuk = jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/mulai')

        expect(masuk.at(-1).isi).toEqual({
            token: '482913',
            tujuan: PAKET.peserta_id,
            peserta_id: PAKET.peserta_id,
            luring_detik: 0,
            waktu_selesai: PAKET.waktu_selesai,
            kabar_server: PAKET.waktu_server,
        })
        expect(mesin.keadaan.sesi.terkunci).toBe(false)
        expect(mesin.keadaan.sesi.token_sesi).toBe('token-baru')
        expect(mesin.keadaan.jawaban.get(101).pilihan_ids).toEqual([9011])
        expect(mesin.keadaan.tertunda).toBe(1)
    })

    it('belum diizinkan tetap terkunci', async () => {
        const mesin = await mesinBerjalan()

        await mesin.catatKeluar()
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([]))
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.sesi.terkunci).toBe(true)
        expect(jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/mulai')).toHaveLength(1)
    })

    // Siswa yang mulai sebelum token ruang diingat, atau ruang yang dibuka
    // lagi dengan token baru. HP tidak bisa masuk sendiri, jadi layar meminta
    // token ruang, dan denyut tidak mencoba mulai berulang dengan token basi.
    it('tanpa token ruang yang diingat meminta siswa mengetik token', async () => {
        const mesin = await mesinBerjalan()

        await mesin.catatKeluar()
        await tuntaskan()
        await penyimpanan.perbaruiSesi({ token_ruang: undefined })

        const lagi = buatMesin()

        await lagi.muatDariPerangkat(PAKET.siswa_id)
        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'token_salah' }, 409)
        await lagi.sinkronSekarang()
        await lagi.sinkronSekarang()

        const masuk = () => jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/mulai')

        expect(lagi.keadaan.perluToken).toBe(true)
        expect(masuk()).toHaveLength(1)

        jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET, token_sesi: 'token-baru', jumlah_keluar: 1 })
        const hasil = await lagi.bukaDenganToken('363181')

        expect(hasil.berhasil).toBe(true)
        expect(masuk().at(-1).isi).toEqual({
            token: '363181',
            tujuan: PAKET.peserta_id,
            peserta_id: PAKET.peserta_id,
            luring_detik: 0,
            waktu_selesai: PAKET.waktu_selesai,
            kabar_server: PAKET.waktu_server,
        })
        expect(lagi.keadaan.perluToken).toBe(false)
        expect(lagi.keadaan.sesi.terkunci).toBe(false)
        expect(lagi.keadaan.sesi.token_ruang).toBe('363181')
    })

    it('token ruang yang sudah berganti meminta siswa mengetik token baru', async () => {
        const mesin = await mesinBerjalan()

        await mesin.catatKeluar()
        await tuntaskan()

        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'token_salah' }, 409)
        jaringan.aturBalasan('/api/ujian/mulai', { kode: 'token_salah' }, 409)
        await mesin.sinkronSekarang()
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.perluToken).toBe(true)
        expect(mesin.keadaan.kodeBerhenti).toBe(null)
        expect(jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/mulai')).toHaveLength(2)
    })

    it('mengumpulkan membawa jumlah keluar', async () => {
        const mesin = await mesinBerjalan()

        await mesin.catatKeluar()
        jaringan.aturBalasan('/api/ujian/kumpulkan', balasanSinkron([], { status: 'dikumpulkan' }))
        await mesin.kumpulkan()

        expect(jaringan.panggilan.at(-1).isi.keluar).toBe(1)
    })

    // Masuk lagi di perangkat yang sama tidak boleh kehilangan hitungan yang
    // belum terkirim, dan perangkat baru melanjutkan hitungan dari server.
    // Sejak 30 November 2026 hitungan itu tidak lagi dibawa diam diam lewat
    // mulai. HP tetap terkunci dan sinkron berikutnya yang melaporkannya,
    // supaya alarm pengawas berbunyi.
    it('masuk lagi dengan keluar yang belum terlapor tetap terkunci', async () => {
        const mesin = await mesinBerjalan()

        jaringan.matikan()
        await mesin.catatKeluar()
        jaringan.hidupkan()

        jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET, jumlah_keluar: 0 })

        const lagi = buatMesin()

        await lagi.mulai('482913')
        await lagi.muatDariPerangkat(PAKET.siswa_id)

        expect(jaringan.panggilan.at(-1).isi.keluar).toBeUndefined()
        expect(lagi.keadaan.sesi.jumlah_keluar).toBe(1)
        expect(lagi.keadaan.sesi.terkunci).toBe(true)

        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([], { terkunci: true }))
        await lagi.sinkronSekarang()

        expect(jaringan.panggilan.at(-1).isi.keluar).toBe(1)
    })

    it('perangkat baru melanjutkan jumlah keluar dari server', async () => {
        jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET, jumlah_keluar: 4 })

        const mesin = buatMesin()

        await mesin.mulai('482913')
        await mesin.muatDariPerangkat(PAKET.siswa_id)
        await mesin.catatKeluar()

        expect(mesin.keadaan.sesi.jumlah_keluar).toBe(5)
    })
})

// PC lab dipakai bergantian antar sesi, sering dengan paket yang sama. Dulu
// siswa sesudahnya bisa membuka soal dan jawaban siswa sebelumnya lewat kartu
// Ada ujian yang belum selesai, karena halaman ujian memuat isi perangkat
// tanpa memeriksa pemiliknya. Audit 9 Oktober 2026.
describe('perangkat yang dipakai bergantian', () => {
    beforeEach(async () => {
        await siapkan()
    })

    it('mulai menyimpan pemilik paketnya', async () => {
        await mesinBerjalan()

        expect((await penyimpanan.bacaSesi()).siswa_id).toBe(PAKET.siswa_id)
    })

    it('data siswa lain dibuang saat halaman ujian dimuat', async () => {
        const milikSiti = await mesinBerjalan()

        jaringan.matikan()
        await milikSiti.jawab(101, { pilihan_ids: [9011] })

        const milikBudi = buatMesin()

        await expect(milikBudi.muatDariPerangkat(32)).resolves.toBe(false)
        expect(milikBudi.keadaan.soal).toEqual([])
        expect(await penyimpanan.bacaSesi()).toBeNull()
        expect(await penyimpanan.bacaSoal()).toEqual([])
        expect(await penyimpanan.bacaJawaban()).toEqual([])
    })

    // Aturan 7 tetap berlaku: yang belum terkirim tidak dibuang, supaya mulai
    // sesudah Buka kembali masih bisa menggabungkannya.
    it('ujian yang berhenti membuang soal dan jawaban terkirim tapi menyimpan yang belum', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101]))
        await mesin.sinkronSekarang()

        jaringan.matikan()
        await mesin.jawab(102, { teks: 'Belum sempat terkirim.' })
        jaringan.hidupkan()

        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'sudah_dikumpulkan' }, 422)
        await mesin.sinkronSekarang()

        expect(await penyimpanan.bacaSoal()).toEqual([])
        expect((await penyimpanan.bacaSesi()).soal).toEqual([])
        expect((await penyimpanan.bacaJawaban()).map((satu) => satu.soal_id)).toEqual([102])

        // Lanjut di perangkat ini hanya lewat token, yang memuat ulang paketnya.
        await expect(buatMesin().muatDariPerangkat(PAKET.siswa_id)).resolves.toBe(false)
    })

    // Gambar soal disimpan service worker supaya ujian tetap jalan saat
    // jaringan mati. Sejak satu paket bisa dibagi ke beberapa sesi, gambar yang
    // tertinggal bisa dibuka siswa sesi berikutnya di PC lab yang sama lewat
    // alat pengembang sebelum ujiannya mulai. Aset aplikasi tetap disimpan.
    it('gambar soal ikut dibuang bersama teksnya', async () => {
        const GAMBAR = 'https://ujian.test/storage/soal/abc.webp'
        const ASET = 'https://ujian.test/build/assets/app-123.js'
        const isi = new Set([GAMBAR, ASET])

        globalThis.caches = {
            keys: async () => ['ujian-v2'],
            open: async () => ({
                keys: async () => [...isi].map((url) => ({ url })),
                delete: async (permintaan) => isi.delete(permintaan.url),
            }),
        }

        try {
            const mesin = await mesinBerjalan()

            jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'sudah_dikumpulkan' }, 422)
            await mesin.sinkronSekarang()

            expect([...isi]).toEqual([ASET])

            isi.add(GAMBAR)
            await penyimpanan.bersihkan()

            expect([...isi]).toEqual([ASET])
        } finally {
            delete globalThis.caches
        }
    })

    // PC yang mati di tengah ujian tidak pernah menerima kode berhenti, jadi
    // halaman masuk yang membuang soalnya begitu waktunya lewat.
    it('halaman masuk membuang soal hanya kalau waktu ujiannya sudah lewat', async () => {
        await mesinBerjalan()

        await penyimpanan.buangSoalKalauLewat()

        expect(await penyimpanan.bacaSoal()).toHaveLength(2)

        vi.useFakeTimers({ toFake: ['Date'] })

        try {
            vi.setSystemTime(Date.now() + 2 * 60 * 60 * 1000)
            await penyimpanan.buangSoalKalauLewat()
        } finally {
            vi.useRealTimers()
        }

        expect(await penyimpanan.bacaSoal()).toEqual([])
    })
})

// Pengawas menekan Izinkan masuk ulang atau Buka kembali untuk siswa yang
// tertulis terputus, lalu HP-nya ternyata tersambung lagi. Token perangkatnya
// sudah dicabut, dan dulu HP itu mencoba mengirim selamanya sambil menulis
// sedang dikirim, sampai jawabannya tidak pernah dinilai.
describe('token perangkat dicabut selagi HP masih hidup', () => {
    beforeEach(async () => {
        await siapkan()
    })

    const masuk = () => jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/mulai')

    it('meminta token ruang, lalu lanjut dengan jawaban yang belum terkirim', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })
        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'token_salah' }, 422)
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.perluToken).toBe(true)
        expect(mesin.keadaan.kodeBerhenti).toBeNull()
        // Tidak masuk sendiri, karena siswanya mungkin sudah pindah ke HP lain.
        expect(masuk()).toHaveLength(1)

        jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET, token_sesi: 'token-baru' })
        const hasil = await mesin.bukaDenganToken('482913')

        expect(hasil.berhasil).toBe(true)
        expect(mesin.keadaan.perluToken).toBe(false)
        expect(mesin.keadaan.sesi.token_sesi).toBe('token-baru')
        expect(mesin.keadaan.tertunda).toBe(1)
    })

    // Ditemukan lewat browse 30 November 2026. Kiriman dengan token lama yang
    // masih di jalan saat siswa mengetik token ruang dibalas sesi_pindah begitu
    // mulai berhasil, lalu ujiannya berhenti dan siswa harus memanggil pengawas
    // lagi. Selama meminta token, kiriman apapun dengan token lama tidak berguna.
    it('tidak mengirim apa pun selama meminta token ruang', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        const mesin = await mesinBerjalan({ acak: () => 0 })
        const kiriman = () => jaringan.panggilan.filter((satu) => satu.alamat !== '/api/ujian/mulai')

        try {
            jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'token_salah' }, 422)
            mesin.nyalakan()
            await tuntaskan()

            expect(mesin.keadaan.perluToken).toBe(true)

            const awal = kiriman().length

            await vi.advanceTimersByTimeAsync(120000)
            await tuntaskan()
            await mesin.sinkronSekarang()
            await mesin.kumpulkan()

            expect(kiriman()).toHaveLength(awal)
        } finally {
            mesin.matikan()
            vi.useRealTimers()
        }
    })

    // Sesudah jaringan lama mati, jeda coba ulang sudah memanjang sampai 40
    // detik lebih. Begitu token diketik dan HP masuk lagi, kabar pertamanya
    // tidak boleh menunggu sisa jeda itu, supaya papan pantau langsung segar.
    it('sesudah token diketik langsung berkabar tanpa menunggu jeda lama', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })

        const mesin = await mesinBerjalan({ acak: () => 0 })
        const kiriman = () => jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/sinkron')

        try {
            mesin.nyalakan()
            await tuntaskan()
            jaringan.matikan()

            // Bertahap, karena penyimpanan tiruan memakai detak sungguhan dan
            // jeda berikutnya baru dijadwalkan sesudah tulisannya selesai.
            for (let detik = 0; detik < 90; detik += 5) {
                await vi.advanceTimersByTimeAsync(5000)
                await tuntaskan()
            }

            jaringan.hidupkan()

            jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'token_salah' }, 422)
            await mesin.sinkronSekarang()
            jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET, token_sesi: 'token-baru' })
            await mesin.bukaDenganToken('482913')
            await tuntaskan()

            jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([]))
            const awal = kiriman().length

            await vi.advanceTimersByTimeAsync(6000)
            await tuntaskan()

            expect(kiriman().length).toBeGreaterThan(awal)
            expect(kiriman().at(-1).kepala['X-Token-Sesi']).toBe('token-baru')
        } finally {
            mesin.matikan()
            vi.useRealTimers()
        }
    })

    it('mengumpulkan yang ditolak juga meminta token ruang', async () => {
        const mesin = await mesinBerjalan()

        jaringan.aturBalasan('/api/ujian/kumpulkan', { kode: 'token_salah' }, 422)
        await mesin.kumpulkan()

        expect(mesin.keadaan.perluToken).toBe(true)
    })

    it('HP lain sudah mengambil alih menghentikan HP ini', async () => {
        const mesin = await mesinBerjalan()

        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'token_salah' }, 422)
        await mesin.sinkronSekarang()
        jaringan.aturBalasan('/api/ujian/mulai', { kode: 'sesi_pindah' }, 422)
        await mesin.bukaDenganToken('482913')

        expect(mesin.keadaan.kodeBerhenti).toBe('sesi_pindah')
    })

    // Sejak 30 November 2026 mulai tidak membawa hitungan keluar. Yang dibawa
    // catatan untuk Buka kembali, lihat bagian waktu tanpa sinyal di bawah.
    it('masuk lagi tidak membawa hitungan keluar', async () => {
        const mesin = await mesinBerjalan()

        jaringan.matikan()
        await mesin.catatKeluar()
        await tuntaskan()
        jaringan.hidupkan()

        await buatMesin().mulai('482913')

        expect(masuk().at(-1).isi).toEqual({
            token: '482913',
            peserta_id: PAKET.peserta_id,
            luring_detik: 0,
            waktu_selesai: PAKET.waktu_selesai,
            kabar_server: PAKET.waktu_server,
        })
    })

    // Pengawas menekan Izinkan masuk ulang untuk siswa yang tertulis
    // terputus. Selama layar meminta token ruang, keluar halaman dulu tidak
    // pernah mengunci, karena hitungannya hanya terkirim lewat mulai yang
    // mencatatnya tanpa mengunci. Pemeriksaan kecurangan 30 November 2026.
    it('keluar di layar Ketik token ruang tetap terkunci sesudah token diketik', async () => {
        const mesin = await mesinBerjalan()

        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'token_salah' }, 422)
        await mesin.sinkronSekarang()
        await mesin.catatKeluar()
        await tuntaskan()

        expect(mesin.keadaan.perluToken).toBe(true)

        jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET, token_sesi: 'token-baru', jumlah_keluar: 0 })
        await mesin.bukaDenganToken('482913')

        expect(mesin.keadaan.perluToken).toBe(false)
        expect(mesin.keadaan.sesi.terkunci).toBe(true)

        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([], { terkunci: true }))
        await mesin.sinkronSekarang()

        expect(jaringan.panggilan.at(-1).alamat).toBe('/api/ujian/sinkron')
        expect(jaringan.panggilan.at(-1).isi.keluar).toBe(1)
    })
})

// Buka kembali mengembalikan sisa waktu sejak kabar terakhir HP, dengan
// anggapan HP mati sejak itu. Budi yang menyalakan mode pesawat lalu tetap
// mengerjakan sampai waktunya habis dulu mendapat sisa waktu itu lagi. HP
// sekarang mencatat berapa lama ujiannya tetap berjalan tanpa sinyal, supaya
// server tidak mengembalikan waktu yang sudah dipakai. Keputusan pemilik
// produk 30 November 2026.
describe('waktu tanpa sinyal', () => {
    beforeEach(async () => {
        await siapkan()
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout', 'performance'] })
    })

    afterEach(() => {
        vi.useRealTimers()
    })

    const masuk = () => jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/mulai')

    it('dihitung selama jaringan mati dan berhenti begitu HP meminta token', async () => {
        const mesin = await mesinBerjalan({ acak: () => 0 })

        jaringan.matikan()
        await vi.advanceTimersByTimeAsync(60000)
        jaringan.hidupkan()

        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'token_salah' }, 422)
        await mesin.sinkronSekarang()
        await tuntaskan()

        // Selama menunggu token siswa tidak bisa mengerjakan.
        await vi.advanceTimersByTimeAsync(30000)

        jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET, token_sesi: 'token-baru' })
        await mesin.bukaDenganToken('482913')

        expect(masuk().at(-1).isi.luring_detik).toBe(60)
        expect((await penyimpanan.bacaSesi()).luring_detik).toBe(0)
    })

    it('kembali nol sesudah server menerima kabar', async () => {
        const mesin = await mesinBerjalan({ acak: () => 0 })

        jaringan.matikan()
        await vi.advanceTimersByTimeAsync(30000)
        await mesin.sinkronSekarang()
        await tuntaskan()

        expect((await penyimpanan.bacaSesi()).luring_detik).toBe(30)

        jaringan.hidupkan()
        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([]))
        await mesin.sinkronSekarang()
        await tuntaskan()

        const sesi = await penyimpanan.bacaSesi()

        expect(sesi.luring_detik).toBe(0)
        expect(sesi.kabar_server).toBe('2026-12-08T02:05:00+07:00')
    })

    // Sesudah 00:00 siswa tidak bisa mengerjakan lagi, jadi waktu menunggu
    // pengawas tidak ikut dihitung.
    it('berhenti dihitung saat hitung mundur di HP habis', async () => {
        const mesin = await mesinBerjalan({ acak: () => 0 }, { ...PAKET, waktu_selesai: '2026-12-08T02:01:00+07:00' })

        jaringan.matikan()
        await vi.advanceTimersByTimeAsync(300000)
        await mesin.sinkronSekarang()
        await tuntaskan()

        expect((await penyimpanan.bacaSesi()).luring_detik).toBe(60)
    })

    // Jalan Budi: kirimannya ditolak karena waktu habis, layar menyuruh
    // memanggil pengawas, lalu ia masuk lagi dari daftar ujian sesudah Buka
    // kembali.
    it('tetap tersimpan sesudah ujian dihentikan lalu ikut terkirim saat masuk lagi', async () => {
        const mesin = await mesinBerjalan({ acak: () => 0 })

        jaringan.matikan()
        await vi.advanceTimersByTimeAsync(40000)
        jaringan.hidupkan()

        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'waktu_habis' }, 422)
        await mesin.sinkronSekarang()
        await tuntaskan()

        expect(mesin.keadaan.kodeBerhenti).toBe('waktu_habis')

        jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET, token_sesi: 'token-baru' })
        await buatMesin().mulai('482913')

        expect(masuk().at(-1).isi.luring_detik).toBe(40)
    })

    it('berlanjut sesudah halaman dimuat ulang', async () => {
        await mesinBerjalan({ acak: () => 0 })
        await penyimpanan.perbaruiSesi({ luring_detik: 100 })

        const lagi = buatMesin({ acak: () => 0 })

        await lagi.muatDariPerangkat(PAKET.siswa_id)
        await vi.advanceTimersByTimeAsync(20000)

        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'token_salah' }, 422)
        await lagi.sinkronSekarang()
        jaringan.aturBalasan('/api/ujian/mulai', { ...PAKET, token_sesi: 'token-baru' })
        await lagi.bukaDenganToken('482913')

        expect(masuk().at(-1).isi.luring_detik).toBe(120)
    })
})
