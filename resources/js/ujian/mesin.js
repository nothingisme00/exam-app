import { kirim } from './kirim.js'
import {
    bacaJawaban,
    bacaSesi,
    bacaSoal,
    bersihkan,
    buangSoal,
    perbaruiSesi,
    simpanJawaban,
    simpanPaket,
    tandaiTerkirim,
} from './penyimpanan.js'

// Mesin ujian tahan putus. Seluruh pengerjaan berjalan di perangkat, dan
// server hanya disentuh saat mulai, saat sinkronisasi berkala, dan saat
// mengumpulkan. Di antara ketiganya jaringan boleh mati selama apapun.

// Denyut hanya memeriksa di perangkat dan baru mengirim kalau ada jawaban
// baru, hitungan keluar baru, atau sudah waktunya mengabari. Jadi jawaban
// sampai di papan pantau dalam beberapa detik, dan HP yang menjawab terus
// paling banyak mengirim 12 kali semenit, di bawah pembatas sinkron 20 di
// routes/web.php. Dulu 20 detik, diturunkan 18 November 2026 atas permintaan
// pemilik produk supaya siswa dan pengawas lebih cepat sinkron.
const JEDA_SINKRON_DETIK = 5
const JEDA_GAGAL_DETIK = [5, 10, 20, 40]

// Tiap jeda ditambah acakan, tidak pernah dikurangi. Saat jaringan sekolah
// pulih, ratusan HP yang terputus bersamaan tidak mencoba ulang pada detik
// yang sama, melainkan tersebar seperti antrean.
const ACAKAN_SINKRON = 0.2
const ACAKAN_GAGAL = 0.5

// Kalau tidak ada jawaban yang berubah, HP tetap mengabari server tiap 10
// detik. Tanpa itu siswa yang lama berpikir di satu soal tertulis terputus di
// papan pantau, dan balasan untuk tombol pengawas seperti Kumpulkan sekarang
// atau Izinkan masuk ulang baru sampai di HP siswa yang diam semenit
// kemudian. Dulu 60 detik, diturunkan 18 November 2026. Kiriman kosong ini
// ringan, tetapi untuk lima sekolah serentak uji beban tests/beban wajib
// diulang.
const KABAR_DIAM_DETIK = 10

// Selama terkunci karena keluar halaman, HP bertanya ke server tiap 4 detik
// apakah pengawas sudah menekan Izinkan lanjut, supaya siswa tidak perlu
// memuat ulang. Pembatas sinkron 20 kali semenit per akun di routes/web.php,
// jadi sekitar 15 kali semenit masih aman. Kalau salah satunya diubah, takar
// ulang. Dulu 10 detik, diturunkan 18 November 2026.
const JEDA_TERKUNCI_DETIK = 4

// Kiriman yang tidak berbalas dalam waktu ini dianggap jaringan putus, supaya
// tidak menahan kiriman berikutnya. Mengumpulkan lebih longgar karena di
// 00:00 semua HP sekolah mengumpulkan bersamaan. Mulai sengaja tanpa batas:
// mulai yang dibatalkan padahal sudah diterima server dibalas sesi_pindah
// saat diulang, dan siswa harus memanggil pengawas.
const BATAS_SINKRON_MS = 20000
const BATAS_KUMPULKAN_MS = 60000

// Pengawas bisa mengumpulkan atas nama siswa. Tanpa sudah_dikumpulkan di
// sini, perangkat yang masih terbuka terus mencoba kirim diam diam dan siswa
// mengira jawabannya masih diterima.
export const KODE_BERHENTI = ['sesi_pindah', 'waktu_habis', 'sudah_dikumpulkan']

// Untuk tiap soal dipakai yang nomor versinya lebih besar. Jawaban dari
// server sudah pasti terkirim, sedangkan jawaban lokal yang belum terkirim
// tetap menunggu giliran kirim.
function gabungkan(dariServer, lokal) {
    const hasil = new Map(dariServer.map((satu) => [satu.soal_id, { ...satu, terkirim: satu.versi_lokal }]))

    lokal.forEach((satu) => {
        const diServer = hasil.get(satu.soal_id)

        if (! diServer || satu.versi_lokal > diServer.versi_lokal) {
            hasil.set(satu.soal_id, satu)
        }
    })

    return [...hasil.values()]
}

// acak disuntikkan supaya tes bisa memastikan panjang jedanya.
export function buatMesin({ acak = Math.random } = {}) {
    const keadaan = {
        sesi: null,
        soal: [],
        jawaban: new Map(),
        selisihJam: 0,
        tertunda: 0,
        kodeBerhenti: null,
        // Pengawas sudah mengizinkan, tapi HP tidak bisa masuk sendiri. Layar
        // terkunci lalu meminta token ruang. Tidak disimpan di perangkat.
        perluToken: false,
        // Akunnya sudah dikeluarkan, misalnya kata sandinya diganti operator.
        // Layar meminta siswa masuk lagi. Tidak disimpan di perangkat.
        perluMasuk: false,
        // Server sudah menerima kumpulan. Bisa datang dari tombol siswa atau
        // dari denyut sesudah waktu habis, jadi layar membaca tanda ini.
        selesai: false,
    }

    let pendengar = () => {}
    let patokanMonoton = null
    let sisaSaatPatokan = null
    let denyut = null
    let gagalBerturut = 0
    let sedangKirim = false
    let kontakTerakhir = null
    let keluarTerkirim = 0
    let kirimanSinkron = null
    let hentikanSinkron = null
    let kumpulanBerjalan = null

    // Detik halaman ujian berjalan di HP ini dengan hitung mundur di atas nol
    // sejak kabar terakhir yang diterima server, dihitung jam monoton supaya
    // jam HP yang diubah tidak berpengaruh. Dikirim saat masuk lagi, supaya
    // Buka kembali tidak mengembalikan waktu yang tetap dipakai mengerjakan
    // tanpa sinyal. Waktu saat HP mati tidak terhitung, karena halamannya
    // tidak berjalan. Keputusan pemilik produk 30 November 2026.
    let luringTersimpan = 0
    let luringAsal = null

    function kabarkan() {
        pendengar({ ...keadaan, jawaban: new Map(keadaan.jawaban) })
    }

    // Satu pintu kiriman mesin. Akun yang sudah dikeluarkan dibalas
    // perlu_masuk, dan layar meminta siswa masuk lagi tanpa membuang soal
    // maupun jawaban. Begitu ada kiriman yang diterima lagi, misalnya siswa
    // sudah masuk dari tab lain, tandanya padam sendiri.
    async function kirimMesin(alamat, isi, kepala, lain) {
        const hasil = await kirim(alamat, isi, kepala, lain)

        if (hasil.berhasil || hasil.kode === 'perlu_masuk') {
            keadaan.perluMasuk = ! hasil.berhasil
        }

        return hasil
    }

    // Jam dinding perangkat bisa diubah siswa kapan saja. Karena itu hitung
    // mundur berjalan di atas jam monoton yang tidak bisa disetel, dan jam
    // dinding hanya dipakai sebagai titik awal saat halaman baru dimuat.
    function jamMonoton() {
        return typeof performance !== 'undefined' && performance.now
            ? performance.now()
            : Date.now()
    }

    function pasangJam(waktuServer) {
        if (waktuServer) {
            keadaan.selisihJam = Date.parse(waktuServer) - Date.now()
        }
    }

    function setelPatokan(waktuServer) {
        if (! keadaan.sesi?.waktu_selesai) {
            return
        }

        const sekarangDiServer = waktuServer
            ? Date.parse(waktuServer)
            : Date.now() + keadaan.selisihJam

        patokanMonoton = jamMonoton()
        sisaSaatPatokan = Math.max(
            0,
            Math.round((Date.parse(keadaan.sesi.waktu_selesai) - sekarangDiServer) / 1000),
        )
    }

    // Ketiga kode berhenti hanya bisa dilanjutkan lewat mulai, yang memuat ulang
    // paketnya dari server, jadi teks soal di perangkat ini tidak berguna lagi.
    // Hitungan waktu tanpa sinyal tetap disimpan untuk mulai itu.
    async function berhenti(kode) {
        keadaan.kodeBerhenti = kode
        await bekukanLuring()
        await buangSoal().catch(() => {})
    }

    // Pengawas sudah mencabut token HP ini. Layar meminta token ruang, dan
    // selama itu siswa tidak bisa mengerjakan.
    async function mintaToken() {
        keadaan.perluToken = true
        await bekukanLuring()
    }

    function luringDetik() {
        if (luringAsal === null) {
            return luringTersimpan
        }

        const lewat = Math.round((jamMonoton() - luringAsal.jam) / 1000)

        return luringTersimpan + Math.max(0, Math.min(lewat, luringAsal.sisa))
    }

    // Berhenti sendiri di 00:00 lewat sisa waktu saat mulai dihitung, karena
    // sesudahnya siswa tidak bisa mengerjakan lagi.
    function hitungLuring(dari) {
        luringTersimpan = dari
        luringAsal = { jam: jamMonoton(), sisa: sisaDetik() ?? 0 }
    }

    async function bekukanLuring() {
        luringTersimpan = luringDetik()
        luringAsal = null
        await perbaruiSesi({ luring_detik: luringTersimpan }).catch(() => {})
    }

    function perluKabar() {
        return kontakTerakhir === null || jamMonoton() - kontakTerakhir >= KABAR_DIAM_DETIK * 1000
    }

    function jumlahKeluar() {
        return keadaan.sesi?.jumlah_keluar ?? 0
    }

    function terkunci() {
        return keadaan.sesi?.terkunci === true
    }

    // Izinkan lanjut dari pengawas mengosongkan token perangkat di server,
    // jadi kiriman berikutnya dibalas token_salah. HP yang terkunci lalu masuk
    // lagi sendiri lewat token ruang yang diingatnya. Sebelum pengawas
    // mengizinkan, server menolak masuk ini dengan sesi_pindah.
    //
    // HP tidak bisa masuk sendiri kalau token ruangnya tidak diingat, yaitu
    // siswa yang mulai sebelum 12 November 2026, atau kalau tokennya sudah
    // berganti karena operator membuka lagi ruang yang ditutup. Layar lalu
    // meminta siswa mengetik token ruang lewat bukaDenganToken, dan denyut
    // berhenti mencoba supaya pembatas mulai tidak habis oleh token basi.
    async function bukaKunci(token = keadaan.sesi.token_ruang) {
        if (token === undefined) {
            await mintaToken()
            kabarkan()

            return { berhasil: false, kode: null }
        }

        const hasil = await mesin.mulai(token, keadaan.sesi.peserta_id)

        if (! hasil.berhasil) {
            if (hasil.kode === 'token_salah') {
                await mintaToken()
                kabarkan()

                return hasil
            }

            gagalBerturut += 1

            // Untuk HP yang terkunci, sesi_pindah berarti belum diizinkan atau
            // ada HP lain yang lebih dulu masuk. HP ini tetap di layar terkunci
            // dan mencoba lagi di denyut berikutnya. Dulu mesinnya berhenti
            // total dan hanya memuat ulang yang menolong. HP yang tidak
            // terkunci dan dikalahkan HP lain tetap berhenti.
            if (KODE_BERHENTI.includes(hasil.kode) && ! (hasil.kode === 'sesi_pindah' && terkunci())) {
                await berhenti(hasil.kode)
            }

            kabarkan()

            return hasil
        }

        gagalBerturut = 0
        keadaan.perluToken = false
        await mesin.muatDariPerangkat(keadaan.sesi.siswa_id)

        // Jeda yang sudah memanjang selama jaringan mati tidak ditunggu lagi,
        // supaya kabar pertama dengan token baru langsung sampai di papan
        // pantau.
        if (denyut !== null) {
            jadwalkan()
        }

        return hasil
    }

    function hitungTertunda() {
        keadaan.tertunda = [...keadaan.jawaban.values()]
            .filter((satu) => satu.terkirim !== satu.versi_lokal).length
    }

    function sisaDetik() {
        if (sisaSaatPatokan === null) {
            return null
        }

        const lewat = Math.round((jamMonoton() - patokanMonoton) / 1000)

        return Math.max(0, sisaSaatPatokan - lewat)
    }

    function antrian() {
        return [...keadaan.jawaban.values()]
            .filter((satu) => satu.terkirim !== satu.versi_lokal)
            .map((satu) => ({
                soal_id: satu.soal_id,
                pilihan_ids: satu.pilihan_ids,
                teks: satu.teks,
                ragu: satu.ragu,
                versi_lokal: satu.versi_lokal,
            }))
    }

    async function terapkanBalasan(isi, dikirim) {
        pasangJam(isi.waktu_server)

        if (isi.waktu_selesai && isi.waktu_selesai !== keadaan.sesi.waktu_selesai) {
            keadaan.sesi.waktu_selesai = isi.waktu_selesai
            await perbaruiSesi({ waktu_selesai: isi.waktu_selesai })
        }

        // Setiap sinkronisasi yang berhasil menyetel ulang patokannya, jadi
        // selisih jam yang meleset terkoreksi sendiri paling lama 10 detik.
        // Hitungan waktu tanpa sinyal mulai lagi dari kabar ini.
        setelPatokan(isi.waktu_server)
        hitungLuring(0)
        await perbaruiSesi({
            selisih_jam: keadaan.selisihJam,
            luring_detik: 0,
            ...(isi.waktu_server ? { kabar_server: isi.waktu_server } : {}),
        })

        if (isi.status && isi.status !== keadaan.sesi.status) {
            keadaan.sesi.status = isi.status
            await perbaruiSesi({ status: isi.status })
        }

        // Muat ulang lewat browser mengirim kabar keluar yang pasti sampai,
        // tetapi tulisan kunci di perangkat bisa hilang selagi halamannya
        // dibongkar. HP menyusul dari server, tanpa menaikkan hitungan keluar.
        // Server yang menulis false tidak membuka kunci, karena bisa saja kabar
        // keluarnya belum sampai.
        if (isi.terkunci === true && ! terkunci()) {
            keadaan.sesi.terkunci = true
            await perbaruiSesi({ terkunci: true })

            if (denyut !== null) {
                jadwalkan()
            }
        }

        // Yang ditandai terkirim adalah versi yang benar benar dikirim, bukan
        // versi sekarang. Jawaban yang diganti selagi kiriman masih di jalan
        // sudah naik versinya dan harus menunggu giliran kirim berikutnya.
        const versiDikirim = new Map(dikirim.map((satu) => [satu.soal_id, satu.versi_lokal]))
        const diterima = (isi.diterima ?? [])
            .filter((soalId) => versiDikirim.has(soalId))
            .map((soalId) => ({ soal_id: soalId, versi_lokal: versiDikirim.get(soalId) }))

        if (diterima.length) {
            await tandaiTerkirim(diterima)

            diterima.forEach(({ soal_id: soalId, versi_lokal: versi }) => {
                const satu = keadaan.jawaban.get(soalId)

                if (satu) {
                    keadaan.jawaban.set(soalId, { ...satu, terkirim: versi })
                }
            })
        }
    }

    async function sinkron({ paksa = false } = {}) {
        // Selama meminta token ruang, token HP ini sudah dicabut. Kiriman
        // dengan token lama yang masih di jalan saat siswa mengetik token
        // dibalas sesi_pindah begitu mulai berhasil, lalu ujiannya berhenti.
        // Ditemukan lewat browse 30 November 2026.
        if (sedangKirim || keadaan.kodeBerhenti || keadaan.perluToken) {
            return false
        }

        const perubahan = antrian()
        const keluar = jumlahKeluar()

        if (perubahan.length === 0 && keluar === keluarTerkirim && ! paksa && ! perluKabar() && ! terkunci()) {
            return true
        }

        sedangKirim = true

        // Disimpan supaya tombol Muat ulang bisa membatalkan kiriman yang
        // menggantung lalu langsung mengirim lagi.
        const pengendali = new AbortController()
        hentikanSinkron = () => pengendali.abort()
        kirimanSinkron = kirimMesin('/api/ujian/sinkron', { perubahan, keluar }, {
            'X-Token-Sesi': keadaan.sesi.token_sesi,
        }, { batasMs: BATAS_SINKRON_MS, signal: pengendali.signal })

        const hasil = await kirimanSinkron

        sedangKirim = false

        if (! hasil.berhasil) {
            if (hasil.kode === 'token_salah' && terkunci()) {
                return keadaan.perluToken ? false : (await bukaKunci()).berhasil
            }

            // Token perangkat dicabut selagi HP ini tidak terkunci, yaitu
            // pengawas menekan Izinkan masuk ulang atau Buka kembali untuk
            // siswa yang tertulis terputus lalu HP-nya tersambung lagi. Tidak
            // masuk sendiri, karena siswanya mungkin sudah pindah ke HP lain.
            // Layar meminta token ruang. Dulu HP ini mencoba mengirim selamanya
            // dan jawabannya tidak pernah dinilai.
            if (hasil.kode === 'token_salah') {
                await mintaToken()
            }

            gagalBerturut += 1

            if (KODE_BERHENTI.includes(hasil.kode)) {
                await berhenti(hasil.kode)
            }

            // Biasanya jaringan mati. Hitungan waktu tanpa sinyal disimpan
            // tiap percobaan, supaya HP yang ditutup paksa tidak kehilangannya.
            if (! keadaan.perluToken && ! keadaan.kodeBerhenti) {
                await perbaruiSesi({ luring_detik: luringDetik() }).catch(() => {})
            }

            hitungTertunda()
            kabarkan()

            return false
        }

        gagalBerturut = 0
        kontakTerakhir = jamMonoton()
        keluarTerkirim = keluar
        await terapkanBalasan(hasil.isi ?? {}, perubahan)
        hitungTertunda()
        kabarkan()

        return true
    }

    // Satu kumpulan pada satu waktu. Di 00:00 hitung mundur di halaman dan
    // denyut mesin sama sama mengumpulkan, tepat saat semua HP sekolah
    // mengumpulkan bersamaan. Yang kedua menunggu balasan yang pertama.
    function kumpulkan() {
        if (! kumpulanBerjalan) {
            kumpulanBerjalan = kirimKumpulan().finally(() => {
                kumpulanBerjalan = null
            })
        }

        return kumpulanBerjalan
    }

    // Urutannya tidak boleh dibalik. Kirim dulu, tunggu konfirmasi, baru
    // layar selesai muncul dan data lokal dihapus.
    async function kirimKumpulan() {
        // Sama dengan sinkron. Denyut mengumpulkan lagi sesudah token ruang
        // diketik dan HP masuk dengan token baru.
        if (keadaan.perluToken) {
            return { berhasil: false, kode: 'token_salah' }
        }

        const hasil = await kirimMesin('/api/ujian/kumpulkan', { perubahan: antrian(), keluar: jumlahKeluar() }, {
            'X-Token-Sesi': keadaan.sesi.token_sesi,
        }, { batasMs: BATAS_KUMPULKAN_MS })

        if (! hasil.berhasil) {
            // Waktu habis sesudah pengawas mengizinkan tapi sebelum HP sempat
            // masuk lagi. Masuk lagi lalu mengumpulkan di putaran berikutnya.
            if (hasil.kode === 'token_salah' && terkunci()) {
                if (! keadaan.perluToken) {
                    await bukaKunci()
                }

                return hasil
            }

            if (hasil.kode === 'token_salah') {
                await mintaToken()
            }

            gagalBerturut += 1

            if (KODE_BERHENTI.includes(hasil.kode)) {
                await berhenti(hasil.kode)
            }

            if (! keadaan.perluToken && ! keadaan.kodeBerhenti) {
                await perbaruiSesi({ luring_detik: luringDetik() }).catch(() => {})
            }

            kabarkan()

            return hasil
        }

        clearTimeout(denyut)
        gagalBerturut = 0
        await bersihkan()
        keadaan.selesai = true
        kabarkan()

        return hasil
    }

    // Waktu habis berarti mengumpulkan, bukan sekadar mengirim. Dulu hanya
    // dicoba sekali di detik nol, jadi waktu habis saat jaringan mati
    // meninggalkan jawaban menit terakhir di HP tanpa ada yang tahu.
    // Keputusan pemilik produk 16 Oktober 2026.
    function putaran() {
        return sisaDetik() === 0 ? kumpulkan() : sinkron()
    }

    // Saat jaringan sekolah pulih, lima ratus perangkat mencoba mengirim pada
    // detik yang sama. Jeda yang makin panjang menahan gelombang itu, termasuk
    // coba ulang mengumpulkan sesudah waktu habis.
    //
    // HP yang terkunci tidak ikut jeda yang memanjang. Selama siswa di
    // aplikasi lain kirimannya bisa gagal, dan dulu jedanya lalu sampai 40
    // detik lebih, jadi sesudah pengawas mengizinkan siswa menunggu hampir
    // semenit dan memuat ulang sendiri. HP yang terkunci hanya sedikit, jadi
    // tidak ikut membentuk gelombang.
    function jadwalkan() {
        clearTimeout(denyut)

        const dasar = terkunci()
            ? JEDA_TERKUNCI_DETIK
            : gagalBerturut === 0
                ? JEDA_SINKRON_DETIK
                : JEDA_GAGAL_DETIK[Math.min(gagalBerturut - 1, JEDA_GAGAL_DETIK.length - 1)]
        const jeda = dasar * (1 + acak() * (gagalBerturut === 0 ? ACAKAN_SINKRON : ACAKAN_GAGAL))

        // Galat apapun di satu putaran, misalnya penyimpanan perangkat yang
        // menolak menulis, tidak boleh memutus denyut. Kalau putus, jawaban
        // berikutnya tidak pernah terkirim dan tidak ada yang sadar.
        denyut = setTimeout(async () => {
            await putaran().catch(() => false)

            if (! keadaan.selesai && ! keadaan.kodeBerhenti) {
                jadwalkan()
            }
        }, jeda * 1000)
    }

    const mesin = {
        keadaan,
        sisaDetik,

        dengarkan(fungsi) {
            pendengar = fungsi
        },

        // tujuan adalah nomor ujian yang dipilih siswa, supaya siswa dari rumah
        // yang punya dua ujian sehari tidak masuk ke ujian yang salah.
        async mulai(token, tujuan) {
            const lama = await bacaSesi().catch(() => null)
            const masihDiHalaman = keadaan.sesi !== null && keadaan.sesi.peserta_id === lama?.peserta_id

            // Catatan untuk Buka kembali: berapa lama ujian tetap berjalan di
            // HP ini tanpa sinyal, kapan server terakhir menerima kabarnya, dan
            // batas waktu yang diketahui HP saat itu. Server hanya memakainya
            // kalau nomor pesertanya sama.
            //
            // Hitungan keluar sengaja tidak ikut sejak 30 November 2026. Dulu
            // dicatat di sini tanpa mengunci, jadi keluar saat jaringan mati
            // atau di layar Ketik token ruang tidak pernah membuat alarm
            // pengawas berbunyi.
            const hasil = await kirimMesin('/api/ujian/mulai', {
                token,
                tujuan,
                ...(lama?.peserta_id ? {
                    peserta_id: lama.peserta_id,
                    luring_detik: Math.max(lama.luring_detik ?? 0, masihDiHalaman ? luringDetik() : 0),
                    waktu_selesai: lama.waktu_selesai,
                    kabar_server: lama.kabar_server,
                } : {}),
            })

            if (! hasil.berhasil) {
                return hasil
            }

            const { jawaban: dariServer = [], ...paket } = hasil.isi
            const sama = lama?.peserta_id === paket.peserta_id
            const keluarDiPerangkat = sama ? lama.jumlah_keluar ?? 0 : 0

            // Masuk lagi lewat token di perangkat yang sama tidak boleh
            // membuang jawaban yang belum sempat terkirim. Milik peserta lain,
            // misalnya siswa sebelumnya di PC lab yang sama, tetap dibuang.
            const lokal = sama ? await bacaJawaban() : []

            // Selisih jam ikut disimpan sejak awal. Tanpa itu, halaman yang
            // dimuat ulang tidak punya acuan jam server dan sisa waktunya
            // akan dihitung dari waktu mulai, bukan dari sekarang.
            await simpanPaket(
                {
                    ...paket,
                    selisih_jam: Date.parse(paket.waktu_server) - Date.now(),
                    // Diingat supaya HP yang terkunci karena keluar halaman
                    // bisa masuk lagi sendiri sesudah pengawas mengizinkan.
                    // Kosong untuk siswa dari rumah.
                    token_ruang: token,
                    // Hitungan di perangkat ini bisa lebih besar dari server
                    // kalau kiriman terakhirnya belum sempat sampai. HP lalu
                    // tetap terkunci, dan sinkron berikutnya melaporkannya
                    // supaya server mengunci dan pengawas dikabari.
                    terkunci: keluarDiPerangkat > (paket.jumlah_keluar ?? 0),
                    jumlah_keluar: Math.max(paket.jumlah_keluar ?? 0, keluarDiPerangkat),
                    luring_detik: 0,
                    kabar_server: paket.waktu_server,
                },
                gabungkan(dariServer, lokal),
            )

            return hasil
        },

        async muatDariPerangkat(siswaId) {
            const sesi = await bacaSesi()

            if (! sesi) {
                return false
            }

            // PC lab dipakai bergantian. Data siswa lain dibuang, sama seperti
            // saat masuk lewat token, termasuk data lama yang belum mencatat
            // pemiliknya. Dulu siswa sesudahnya bisa membuka soal dan jawaban
            // siswa sebelumnya di sini. Audit 9 Oktober 2026.
            if (sesi.siswa_id !== siswaId) {
                await bersihkan()

                return false
            }

            const soal = await bacaSoal()

            // Soalnya sudah dibuang karena ujiannya berhenti. Lanjutnya lewat
            // token, yang memuat ulang paket dari server.
            if (soal.length === 0) {
                return false
            }

            keadaan.sesi = sesi
            keadaan.soal = soal
            keadaan.jawaban = new Map((await bacaJawaban()).map((satu) => [satu.soal_id, satu]))

            // Urutan acak sudah ditetapkan server dan disimpan apa adanya.
            const urutan = new Map(sesi.soal.map((satu, nomor) => [satu.id, nomor]))
            keadaan.soal.sort((a, b) => urutan.get(a.id) - urutan.get(b.id))

            // Sesudah halaman dimuat ulang, jam monoton mulai lagi dari nol.
            // Titik awalnya diambil dari jam dinding yang dikoreksi selisih
            // terakhir yang tersimpan, lalu dipertajam sinkronisasi pertama.
            keadaan.selisihJam = sesi.selisih_jam ?? 0
            setelPatokan(null)
            hitungLuring(sesi.luring_detik ?? 0)

            // Halaman yang baru dibuka dianggap belum berkabar, jadi denyut
            // pertama langsung bertanya ke server tanpa ditunggu. Chrome yang
            // ditutup paksa sesudah siswa pindah aplikasi bisa kehilangan
            // tulisan kunci di perangkat, padahal kabar keluarnya sudah sampai.
            // Dulu kabar pertama baru 10 detik kemudian, dan selama itu soal
            // tampil dan bisa dijawab. Laporan 21 November 2026.
            kontakTerakhir = null
            hitungTertunda()
            kabarkan()

            return true
        },

        async jawab(soalId, isi) {
            const lama = keadaan.jawaban.get(soalId) ?? {
                soal_id: soalId,
                pilihan_ids: [],
                teks: null,
                ragu: false,
                versi_lokal: 0,
                terkirim: 0,
            }

            const baru = { ...lama, ...isi, versi_lokal: lama.versi_lokal + 1 }

            keadaan.jawaban.set(soalId, baru)
            hitungTertunda()
            kabarkan()

            await simpanJawaban(baru)
        },

        // Halaman ujian ditinggalkan, misalnya pindah ke aplikasi lain atau
        // lepas layar penuh. Sejak 12 November 2026 layar soal terkunci sampai
        // pengawas menekan Izinkan lanjut, keputusan sadar pemilik produk
        // walaupun telepon masuk dan layar yang mati sendiri ikut terhitung.
        // Keluar lagi selama terkunci tidak dihitung, supaya alarm pengawas
        // tidak berbunyi berulang. Pengawas dikabari saat itu juga.
        async catatKeluar() {
            if (! keadaan.sesi || keadaan.kodeBerhenti || terkunci()) {
                return
            }

            keadaan.sesi.jumlah_keluar = jumlahKeluar() + 1
            keadaan.sesi.terkunci = true

            // Wajib berangkat sebelum await apapun. Chrome Android membekukan
            // halaman begitu siswa pindah aplikasi, jadi kabar yang menunggu
            // penyimpanan perangkat dulu baru terkirim saat siswa kembali.
            // keepalive membuatnya tetap sampai walaupun halamannya beku.
            // Tanpa jawaban, jadi aman berjalan bersama sinkron yang masih di
            // jalan, karena server mengambil hitungan keluar terbesar. Kalau
            // gagal, denyut terkunci tetap membawa hitungannya.
            const keluar = keadaan.sesi.jumlah_keluar

            kirimMesin('/api/ujian/sinkron', { perubahan: [], keluar }, {
                'X-Token-Sesi': keadaan.sesi.token_sesi,
            }, { keepalive: true }).then((hasil) => {
                if (hasil.berhasil) {
                    kontakTerakhir = jamMonoton()
                    keluarTerkirim = Math.max(keluarTerkirim, keluar)
                }
            })

            await perbaruiSesi({ jumlah_keluar: keadaan.sesi.jumlah_keluar, terkunci: true })
            kabarkan()

            // Denyut yang sudah terjadwal masih memakai jeda biasa. Dijadwal
            // ulang supaya pertanyaan pertama ke server ikut jeda terkunci.
            if (denyut !== null) {
                jadwalkan()
            }
        },

        kumpulkan,

        nyalakan() {
            jadwalkan()
            sinkron().catch(() => false)
        },

        matikan() {
            clearTimeout(denyut)
            denyut = null
        },

        sinkronSekarang: () => sinkron({ paksa: true }),

        // Tombol Muat ulang di bilah atas layar soal, keputusan pemilik produk
        // 19 November 2026. Halamannya tidak dimuat ulang, karena muat ulang
        // lewat browser terhitung keluar halaman. Kiriman yang menggantung
        // dibatalkan, lalu jawaban langsung dikirim.
        async muatUlang() {
            if (sedangKirim) {
                hentikanSinkron()
                await kirimanSinkron
            }

            return sinkron({ paksa: true })
        },

        bukaDenganToken: (token) => bukaKunci(token),
    }

    return mesin
}
