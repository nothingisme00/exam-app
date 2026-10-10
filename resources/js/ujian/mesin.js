import { kirim } from './kirim.js'
import { cocokKode } from './kunci.js'
import {
    bacaJawaban,
    bacaSesi,
    bacaSoal,
    bersihkan,
    perbaruiSesi,
    simpanJawaban,
    simpanPaket,
    tandaiTerkirim,
} from './penyimpanan.js'

// Mesin ujian tahan putus. Seluruh pengerjaan berjalan di perangkat, dan
// server hanya disentuh saat mulai, saat sinkronisasi berkala, dan saat
// mengumpulkan. Di antara ketiganya jaringan boleh mati selama apapun.

const JEDA_SINKRON_DETIK = 20
const JEDA_GAGAL_DETIK = [5, 10, 20, 40]

// Tiap jeda ditambah acakan, tidak pernah dikurangi. Saat jaringan sekolah
// pulih, ratusan HP yang terputus bersamaan tidak mencoba ulang pada detik
// yang sama, melainkan tersebar seperti antrean.
const ACAKAN_SINKRON = 0.2
const ACAKAN_GAGAL = 0.5

// Kalau tidak ada jawaban yang berubah, HP tetap mengabari server sekali
// tiap sekitar satu menit. Tanpa itu siswa yang lama berpikir di satu soal
// tertulis terputus di papan pantau, yang batasnya dua menit.
const KABAR_DIAM_DETIK = 60

// Selama terkunci, HP bertanya lebih sering supaya Buka kunci dari pengawas
// cepat sampai. Tidak boleh di bawah sepuluh, karena pembatas kiriman
// throttle:10,1,sinkron menolak lebih dari sepuluh per menit.
const JEDA_TERKUNCI_DETIK = 10

// Lama keluar dibatasi sama dengan KunciLayar::BATAS_DETIK di server.
const BATAS_DETIK_KELUAR = 86400

// Hitungan keluar dan kunci layar yang dilaporkan ke server. Semuanya hanya
// pernah naik. Nama tutup sengaja bukan kunci, lihat KunciLayar di server.
const LAPORAN_KOSONG = { keluar: 0, detik_keluar: 0, tutup_ke: 0, dibuka_ke: 0, buka_kode: 0 }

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
    }

    let pendengar = () => {}
    let patokanMonoton = null
    let sisaSaatPatokan = null
    let denyut = null
    let gagalBerturut = 0
    let menyala = false
    let sedangKirim = false
    let kontakTerakhir = null
    let laporanTerkirim = JSON.stringify(LAPORAN_KOSONG)

    function kabarkan() {
        pendengar({ ...keadaan, terkunci: terkunci(), jawaban: new Map(keadaan.jawaban) })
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

    function perluKabar() {
        return kontakTerakhir === null || jamMonoton() - kontakTerakhir >= KABAR_DIAM_DETIK * 1000
    }

    function jumlahKeluar() {
        return keadaan.sesi?.jumlah_keluar ?? 0
    }

    // Kunci layar 10 Oktober 2026. Server yang menyalakan lewat tutup_aktif,
    // jadi perangkat yang menerima paket tanpa isian itu tidak pernah
    // terkunci. Siswa dari rumah dan sakelar sekolah yang mati juga begitu.
    function terkunci() {
        const sesi = keadaan.sesi

        return Boolean(sesi?.tutup_aktif) && (sesi.tutup_ke ?? 0) > (sesi.dibuka_ke ?? 0)
    }

    function laporan() {
        const sesi = keadaan.sesi ?? {}

        return {
            keluar: sesi.jumlah_keluar ?? 0,
            detik_keluar: sesi.detik_keluar ?? 0,
            tutup_ke: sesi.tutup_ke ?? 0,
            dibuka_ke: sesi.dibuka_ke ?? 0,
            buka_kode: sesi.buka_kode ?? 0,
        }
    }

    function simpanHitungan() {
        const sesi = keadaan.sesi

        return perbaruiSesi({
            jumlah_keluar: sesi.jumlah_keluar ?? 0,
            detik_keluar: sesi.detik_keluar ?? 0,
            tutup_ke: sesi.tutup_ke ?? 0,
            dibuka_ke: sesi.dibuka_ke ?? 0,
            buka_kode: sesi.buka_kode ?? 0,
        })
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
        // selisih jam yang meleset terkoreksi sendiri paling lama 20 detik.
        setelPatokan(isi.waktu_server)
        await perbaruiSesi({ selisih_jam: keadaan.selisihJam })

        if (isi.status && isi.status !== keadaan.sesi.status) {
            keadaan.sesi.status = isi.status
            await perbaruiSesi({ status: isi.status })
        }

        // Sakelar sekolah yang dimatikan operator membuka kunci di kiriman
        // berikutnya, dan Buka kunci dari pengawas sampai lewat dibuka_ke.
        // Kunci yang dibuka di perangkat ini lewat kode tidak pernah mundur.
        const kunci = {}

        if (typeof isi.tutup_aktif === 'boolean' && isi.tutup_aktif !== Boolean(keadaan.sesi.tutup_aktif)) {
            kunci.tutup_aktif = keadaan.sesi.tutup_aktif = isi.tutup_aktif
        }

        if (Number.isInteger(isi.dibuka_ke) && isi.dibuka_ke > (keadaan.sesi.dibuka_ke ?? 0)) {
            kunci.dibuka_ke = keadaan.sesi.dibuka_ke = isi.dibuka_ke
        }

        if (Object.keys(kunci).length) {
            await perbaruiSesi(kunci)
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
        if (sedangKirim || keadaan.kodeBerhenti) {
            return false
        }

        const perubahan = antrian()
        const isiLaporan = laporan()
        const tandaLaporan = JSON.stringify(isiLaporan)

        // Selama terkunci HP tetap bertanya, karena hanya lewat balasan inilah
        // Buka kunci dari pengawas sampai.
        if (perubahan.length === 0 && tandaLaporan === laporanTerkirim && ! paksa && ! perluKabar() && ! terkunci()) {
            return true
        }

        sedangKirim = true

        const hasil = await kirim('/api/ujian/sinkron', { perubahan, ...isiLaporan }, {
            'X-Token-Sesi': keadaan.sesi.token_sesi,
        })

        sedangKirim = false

        if (! hasil.berhasil) {
            gagalBerturut += 1

            if (KODE_BERHENTI.includes(hasil.kode)) {
                keadaan.kodeBerhenti = hasil.kode
            }

            hitungTertunda()
            kabarkan()

            return false
        }

        gagalBerturut = 0
        kontakTerakhir = jamMonoton()
        laporanTerkirim = tandaLaporan
        await terapkanBalasan(hasil.isi ?? {}, perubahan)
        hitungTertunda()
        kabarkan()

        return true
    }

    // Saat jaringan sekolah pulih, lima ratus perangkat mencoba mengirim pada
    // detik yang sama. Jeda yang makin panjang menahan gelombang itu.
    function jadwalkan() {
        clearTimeout(denyut)

        const dasar = gagalBerturut === 0
            ? (terkunci() ? JEDA_TERKUNCI_DETIK : JEDA_SINKRON_DETIK)
            : JEDA_GAGAL_DETIK[Math.min(gagalBerturut - 1, JEDA_GAGAL_DETIK.length - 1)]
        const jeda = dasar * (1 + acak() * (gagalBerturut === 0 ? ACAKAN_SINKRON : ACAKAN_GAGAL))

        // Galat apapun di satu putaran, misalnya penyimpanan perangkat yang
        // menolak menulis, tidak boleh memutus denyut. Kalau putus, jawaban
        // berikutnya tidak pernah terkirim dan tidak ada yang sadar.
        denyut = setTimeout(async () => {
            await sinkron().catch(() => false)
            jadwalkan()
        }, jeda * 1000)
    }

    // Kabar keluar halaman dikirim saat itu juga, supaya papan pantau tahu
    // selagi siswanya masih di aplikasi lain. keepalive membuatnya tetap
    // sampai walaupun halamannya dibekukan. Isinya hanya laporan, tanpa
    // jawaban, karena keepalive dibatasi 64 KB. Gagal tidak dihitung sebagai
    // jaringan putus, karena kiriman berkala tetap membawa laporan yang sama.
    async function kabarKeluar() {
        if (keadaan.kodeBerhenti || ! keadaan.sesi?.token_sesi) {
            return
        }

        const isiLaporan = laporan()
        const hasil = await kirim(
            '/api/ujian/sinkron',
            { perubahan: [], ...isiLaporan },
            { 'X-Token-Sesi': keadaan.sesi.token_sesi },
            { keepalive: true },
        )

        if (! hasil.berhasil) {
            if (KODE_BERHENTI.includes(hasil.kode)) {
                keadaan.kodeBerhenti = hasil.kode
                kabarkan()
            }

            return
        }

        kontakTerakhir = jamMonoton()
        laporanTerkirim = JSON.stringify(isiLaporan)
        await terapkanBalasan(hasil.isi ?? {}, [])
        kabarkan()
    }

    return {
        keadaan,
        sisaDetik,

        get terkunci() {
            return terkunci()
        },

        dengarkan(fungsi) {
            pendengar = fungsi
        },

        async mulai(token) {
            const hasil = await kirim('/api/ujian/mulai', { token })

            if (! hasil.berhasil) {
                return hasil
            }

            const { jawaban: dariServer = [], ...paket } = hasil.isi

            // Masuk lagi lewat token di perangkat yang sama tidak boleh
            // membuang jawaban yang belum sempat terkirim. Milik peserta lain,
            // misalnya siswa sebelumnya di PC lab yang sama, tetap dibuang.
            const lama = await bacaSesi().catch(() => null)
            const sama = lama?.peserta_id === paket.peserta_id
            const lokal = sama ? await bacaJawaban() : []

            // Hitungan di perangkat ini bisa lebih besar dari server kalau
            // kiriman terakhirnya belum sempat sampai.
            const terbesar = (nama) => Math.max(paket[nama] ?? 0, sama ? lama[nama] ?? 0 : 0)

            // Selisih jam ikut disimpan sejak awal. Tanpa itu, halaman yang
            // dimuat ulang tidak punya acuan jam server dan sisa waktunya
            // akan dihitung dari waktu mulai, bukan dari sekarang.
            await simpanPaket(
                {
                    ...paket,
                    selisih_jam: Date.parse(paket.waktu_server) - Date.now(),
                    jumlah_keluar: terbesar('jumlah_keluar'),
                    detik_keluar: terbesar('detik_keluar'),
                    tutup_ke: terbesar('tutup_ke'),
                    dibuka_ke: terbesar('dibuka_ke'),
                    buka_kode: terbesar('buka_kode'),
                },
                gabungkan(dariServer, lokal),
            )

            return hasil
        },

        async muatDariPerangkat() {
            const sesi = await bacaSesi()

            if (! sesi) {
                return false
            }

            keadaan.sesi = sesi
            keadaan.soal = await bacaSoal()
            keadaan.jawaban = new Map((await bacaJawaban()).map((satu) => [satu.soal_id, satu]))

            // Urutan acak sudah ditetapkan server dan disimpan apa adanya.
            const urutan = new Map(sesi.soal.map((satu, nomor) => [satu.id, nomor]))
            keadaan.soal.sort((a, b) => urutan.get(a.id) - urutan.get(b.id))

            // Sesudah halaman dimuat ulang, jam monoton mulai lagi dari nol.
            // Titik awalnya diambil dari jam dinding yang dikoreksi selisih
            // terakhir yang tersimpan, lalu dipertajam sinkronisasi pertama.
            keadaan.selisihJam = sesi.selisih_jam ?? 0
            setelPatokan(null)

            // Memuat ulang halaman tidak menghubungi server, PRD 9.5. Kabar
            // pertama baru dikirim semenit kemudian kalau HP tetap diam.
            kontakTerakhir = jamMonoton()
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

        // PRD 12: halaman ujian mulai ditinggalkan, misalnya pindah ke
        // aplikasi lain. Sejak 10 Oktober 2026 perangkatnya ikut terkunci
        // kalau server menyalakan kunci layar.
        //
        // Sinkron, karena layar memutuskan sirene dan menulis tanda pergi
        // dari hasilnya di penanganan peristiwa itu juga. Kabar ke server
        // dan penyimpanannya menyusul.
        mulaiKeluar() {
            if (! keadaan.sesi || keadaan.kodeBerhenti) {
                return null
            }

            const sesi = keadaan.sesi
            const dikunci = Boolean(sesi.tutup_aktif)

            sesi.jumlah_keluar = jumlahKeluar() + 1

            // Keluar lagi selagi masih terkunci tetap satu kunci. Denyut yang
            // sudah terjadwal 20 detik dijadwal ulang ke jeda terkunci,
            // kalau tidak Buka kunci dari pengawas baru sampai sesudahnya.
            if (dikunci && ! terkunci()) {
                sesi.tutup_ke = (sesi.tutup_ke ?? 0) + 1

                if (menyala) {
                    jadwalkan()
                }
            }

            kabarkan()
            kabarKeluar().catch(() => {})
            simpanHitungan().catch(() => {})

            return { keluar: sesi.jumlah_keluar, tutupKe: sesi.tutup_ke ?? 0, berbunyi: dikunci }
        },

        // Halaman ujian dipegang lagi. Lamanya ditambahkan, lalu langsung
        // dikirim supaya pengawas melihat siswa ini terkunci.
        async selesaiKeluar(detik) {
            if (! keadaan.sesi) {
                return
            }

            const sesi = keadaan.sesi

            sesi.detik_keluar = Math.min((sesi.detik_keluar ?? 0) + Math.max(0, Math.round(detik)), BATAS_DETIK_KELUAR)
            kabarkan()
            await simpanHitungan()

            if (! keadaan.kodeBerhenti) {
                await sinkron({ paksa: true }).catch(() => false)
            }
        },

        // Kejadian yang sudah dihitung sebelum halamannya ditutup. Tanda
        // pergi di localStorage ditulis sinkron, sedangkan IndexedDB bisa
        // belum sempat menyimpan hitungannya.
        async pastikanHitungan({ keluar = 0, tutupKe = 0 } = {}) {
            if (! keadaan.sesi) {
                return
            }

            const sesi = keadaan.sesi

            sesi.jumlah_keluar = Math.max(jumlahKeluar(), keluar)
            sesi.tutup_ke = Math.max(sesi.tutup_ke ?? 0, tutupKe)
            kabarkan()
            await simpanHitungan()
        },

        // Kode cadangan dari pengawas saat jaringan putus. Jumlahnya ikut
        // dilaporkan dan tampil di papan pantau serta rekap nilai.
        async bukaDenganKode(kode) {
            if (! terkunci() || ! cocokKode(kode, keadaan.sesi.peserta_id, keadaan.sesi.kode_buka_sidik)) {
                return false
            }

            keadaan.sesi.dibuka_ke = keadaan.sesi.tutup_ke
            keadaan.sesi.buka_kode = (keadaan.sesi.buka_kode ?? 0) + 1
            kabarkan()
            await simpanHitungan()
            sinkron({ paksa: true }).catch(() => false)

            return true
        },

        // Urutannya tidak boleh dibalik. Kirim dulu, tunggu konfirmasi, baru
        // layar selesai muncul dan data lokal dihapus.
        async kumpulkan() {
            const hasil = await kirim('/api/ujian/kumpulkan', { perubahan: antrian(), ...laporan() }, {
                'X-Token-Sesi': keadaan.sesi.token_sesi,
            })

            if (! hasil.berhasil) {
                if (KODE_BERHENTI.includes(hasil.kode)) {
                    keadaan.kodeBerhenti = hasil.kode
                    kabarkan()
                }

                return hasil
            }

            clearTimeout(denyut)
            await bersihkan()

            return hasil
        },

        nyalakan() {
            menyala = true
            jadwalkan()
            sinkron().catch(() => false)
        },

        matikan() {
            menyala = false
            clearTimeout(denyut)
        },

        sinkronSekarang: () => sinkron({ paksa: true }),
    }
}
