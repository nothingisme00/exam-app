<script setup>
import { router, usePage } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import TeksRumus from '../../Komponen/TeksRumus.vue'
import { buatPenjaga } from '../../ujian/fokus.js'
import { pasangPenanganKembali } from '../../ujian/kembali.js'
import { buatPenahanLayar } from '../../ujian/layarMenyala.js'
import * as layarPenuh from '../../ujian/layarPenuh.js'
import { buatMesin } from '../../ujian/mesin.js'
import { simpanGambarSoal } from '../../ujian/penyimpanan.js'
import {
    bentukWaktu,
    langkahTerkunci,
    mintaTolong,
    PESAN_LAYAR_BISA_MATI,
    PESAN_SEBELUM_MULAI,
    PESAN_SEBELUM_MULAI_TANPA_LAYAR_PENUH,
    PESAN_SEMUA_TERSIMPAN,
    PESAN_TERKUNCI,
    PESAN_WAKTU_HABIS,
    pesanKumpulkanNanti,
    pesanPerluToken,
    pesanSandiBerubah,
    pesanTertinggal,
    terjemahkan,
} from '../../ujian/pesan.js'

// Jam berganti kuning sekali di lima menit terakhir, bukan merah, karena
// merah tidak pernah muncul di layar siswa. PRD 11.3.
const AMBANG_MENIPIS_DETIK = 5 * 60

// Tombol Kumpulkan baru hidup di 10 menit terakhir, keputusan pemilik produk
// 19 November 2026, supaya siswa yang selesai cepat tidak meninggalkan
// ruangan. Pengumpulan otomatis di 00:00 dan Kumpulkan sekarang milik
// pengawas tidak terpengaruh.
const MENIT_KUMPULKAN = 10

// Huruf mengikuti urutan tampil yang sudah diacak server, seperti lembar
// jawaban. Bukan urutan tulisan guru, jadi tidak membocorkan apapun.
const HURUF = 'ABCDEFGH'

// Isi perangkat hanya dibuka untuk pemiliknya, karena PC lab dipakai
// bergantian.
const props = defineProps({
    siswaId: { type: Number, required: true },
    nama: { type: String, required: true },
    kelas: { type: String, default: null },
    // Sekolah yang mematikan mode pengawas, 27 November 2026: tidak ada
    // pengawas di ruangan, dan yang membuka layar terkunci adalah operator.
    // Ulangan harian tetap memakai pengawas, yaitu gurunya.
    pakaiPengawas: { type: Boolean, default: true },
})

// Isi petak pola terpotong di tepinya, jadi petaknya harus muat nama
// terpanjang. 11 piksel per huruf sudah lebih lebar dari huruf kapital Inter
// 16 piksel tebal, karena nama di data sekolah sering ditulis kapital semua.
const lebarTandaAir = Math.max(props.nama.length, props.kelas?.length ?? 0) * 11 + 64

const mesin = buatMesin()
// Layar penuh untuk sementara tidak dipakai di perangkat manapun, 3 Desember
// 2026, lewat layarPenuh.DIPAKAI. iPhone memang tidak pernah layar penuh.
const layarPenuhAda = layarPenuh.DIPAKAI && ! layarPenuh.diIphone() && layarPenuh.didukung()

// Jendela melayang, layar dibelah dua, dan layar notifikasi tetap mengunci di
// semua perangkat selain iPhone, walaupun tanpa layar penuh. Di iPhone soal
// hanya terkunci lewat visibilitychange: pindah aplikasi, pindah tab, atau
// kunci layar. Penjaga tiap detik dan blur tidak dipakai di sana, karena
// Safari mengunci siswa yang hanya membaca, 2 Desember 2026.
const jagaJendela = ! layarPenuh.diIphone()
const penjaga = buatPenjaga({ aktif: jagaJendela })

const siap = ref(false)
const kosong = ref(false)
const nomor = ref(0)
const sisa = ref(null)
const papan = ref(false)
const gambarBesar = ref(null)
const konfirmasi = ref(false)
const sedangKumpul = ref(false)
const catatanKumpul = ref('')
const isi = ref({ soal: [], jawaban: new Map(), tertunda: 0, kodeBerhenti: null })

let detak = null
let sudahOtomatis = false

const soalSekarang = computed(() => isi.value.soal[nomor.value] ?? null)
const jumlah = computed(() => isi.value.soal.length)
const belumTerjawab = computed(() => isi.value.soal.filter((satu) => ! terisi(satu.id)).length)
const waktuMenipis = computed(() => sisa.value !== null && sisa.value <= AMBANG_MENIPIS_DETIK)
const bolehKumpulkan = computed(() => sisa.value !== null && sisa.value <= MENIT_KUMPULKAN * 60)
const soalTerakhir = computed(() => nomor.value === jumlah.value - 1)
// Sesudah 00:00 soal tidak bisa diubah lagi, dan mesin terus mencoba
// mengumpulkan sampai diterima atau ditolak.
// Kecuali HP yang sedang meminta token ruang, karena tanpa token itu
// kumpulannya ditolak terus dan layar ini tidak punya jalan keluar.
const waktuHabis = computed(() => sisa.value === 0 && ! isi.value.kodeBerhenti && ! isi.value.perluToken)

// Hitungan keterangan papan nomor, mengikuti warna kotaknya. Ragu menang atas
// terisi, sama dengan warnaPapan.
const hitunganPapan = computed(() => {
    const ragu = isi.value.soal.filter((satu) => jawabanDari(satu.id).ragu).length
    const terisiSaja = isi.value.soal.filter((satu) => ! jawabanDari(satu.id).ragu && terisi(satu.id)).length

    return { ragu, terisi: terisiSaja, kosong: jumlah.value - ragu - terisiSaja }
})

function jawabanDari(soalId) {
    return isi.value.jawaban.get(soalId) ?? { pilihan_ids: [], teks: null, ragu: false }
}

function terisi(soalId) {
    const satu = jawabanDari(soalId)

    return satu.pilihan_ids.length > 0 || Boolean(satu.teks && satu.teks.trim())
}

function warnaPapan(soal) {
    if (jawabanDari(soal.id).ragu) {
        return 'border-amber-500 bg-amber-100 text-amber-900'
    }

    return terisi(soal.id)
        ? 'border-emerald-600 bg-emerald-100 text-emerald-900'
        : 'border-slate-300 bg-white text-slate-700'
}

function dipilih(soalId, pilihanId) {
    return jawabanDari(soalId).pilihan_ids.includes(pilihanId)
}

function pilih(soal, pilihanId) {
    const sekarang = jawabanDari(soal.id).pilihan_ids

    const baru = soal.jenis === 'pgk'
        ? (sekarang.includes(pilihanId)
            ? sekarang.filter((satu) => satu !== pilihanId)
            : [...sekarang, pilihanId])
        : [pilihanId]

    mesin.jawab(soal.id, { pilihan_ids: baru })
}

function tulisEsai(soal, teks) {
    mesin.jawab(soal.id, { teks })
}

function tandaiRagu(soal) {
    mesin.jawab(soal.id, { ragu: ! jawabanDari(soal.id).ragu })
}

// Tidak ada konfirmasi saat pindah soal. Siswa pindah soal ratusan kali.
// Tiap pindah menambah satu entri riwayat dari ketukan, sebagai tabungan untuk
// tombol kembali di bawah.
function keSoal(tujuan) {
    if (tujuan < 0 || tujuan >= jumlah.value) {
        return
    }

    nomor.value = tujuan
    papan.value = false
    history.pushState({ nomor: tujuan }, '')
    window.scrollTo(0, 0)
}

// Tombol kembali dan geser tepi layar tidak memindah soal, keputusan pemilik
// produk 8 Desember 2026. Di HP Android menggeser dari tepi kanan atau kiri
// sama dengan tombol kembali, dan dulu tombol kembali memundurkan satu soal.
// Siswa susulan yang menggeser untuk ke soal berikutnya justru mundur terus,
// terjebak di soal 1 selama 14 menit, dan nilainya 4,5. Pindah soal hanya
// lewat Sebelumnya, Berikutnya, dan Nomor soal.
//
// Entri yang ditambah di sini bisa dilompati Chrome karena bukan dari ketukan,
// jadi yang menahan siswa di halaman ini adalah entri dari ketukan keSoal dan
// Mulai mengerjakan. Kalau habis, siswa keluar dari halaman, terhitung keluar
// halaman, dan beranda mengembalikannya ke layar terkunci.
function tanganiKembali() {
    history.pushState({ nomor: nomor.value }, '')

    // Kembali menutup lapisan yang terbuka. Konfirmasi yang sedang mengirim
    // dibiarkan.
    papan.value = false
    gambarBesar.value = null

    if (! sedangKumpul.value) {
        konfirmasi.value = false
    }
}

async function kumpulkan() {
    sedangKumpul.value = true
    catatanKumpul.value = ''

    const hasil = await mesin.kumpulkan()

    sedangKumpul.value = false

    if (! hasil.berhasil) {
        catatanKumpul.value = hasil.kode
            ? terjemahkan(hasil.kode, props.pakaiPengawas)
            : 'Jawaban Anda sudah aman tersimpan di perangkat dan sedang dikirim. Coba sekali lagi.'
    }
}

function detik() {
    sisa.value = mesin.sisaDetik()

    // Waktu habis berarti langsung dikumpulkan, tanpa menunggu siswa menekan
    // apapun. Kalau tidak, jawabannya tidak pernah sampai ke server.
    if (sisa.value === 0 && ! sudahOtomatis && ! isi.value.kodeBerhenti) {
        sudahOtomatis = true
        kumpulkan()
    }

    if (penjaga(soalTampil.value)) {
        catatKeluar()
    }

    penahanLayar.tahan()
}

// Halaman ujian yang ditinggalkan, misalnya pindah ke aplikasi lain, lepas dari
// layar penuh, atau dilepas padahal masih terlihat, dicatat untuk pengawas dan
// mengunci layar soal sampai pengawas mengizinkan. Pindah aplikasi bisa
// memicu beberapa sekaligus, jadi kejadian kedua dalam 2 detik diabaikan.
let keluarTerakhir = -Infinity

const terkunci = computed(() => isi.value.sesi?.terkunci === true)

// Layar yang mati sendiri ikut mengunci, jadi layarnya ditahan tetap menyala
// selama halaman ujian terbuka. Diminta lagi tiap detik di detik() kalau HP
// sempat menolak atau melepasnya, misalnya mode hemat baterai. HP yang tetap
// tidak bisa diberi tahu di kartu Mulai mengerjakan. Permintaan pemilik produk
// 30 November 2026. Sejak 2 Desember 2026 HP tanpa Wake Lock, termasuk alamat
// http, memutar video kecil tanpa suara sebagai cadangan, lihat layarMenyala.js.
// Layar yang dimatikan lewat tombol daya tetap mengunci.
const penahanLayar = buatPenahanLayar({ saatBerubah: (nilai) => (layarBisaMenyala.value = nilai) })
const layarBisaMenyala = ref(penahanLayar.bisaMenyala())

// Layar Masuk lagi tidak menghitung keluar halaman. Tombolnya sendiri
// meninggalkan halaman ini, dan hitungan yang terbawa akan mengunci siswa
// begitu ia masuk lagi.
function catatKeluar() {
    if (isi.value.selesai || isi.value.perluMasuk || keluarAkun.value || waktuHabis.value || performance.now() - keluarTerakhir < 2000) {
        return
    }

    keluarTerakhir = performance.now()

    // Lapisan yang terbuka ikut ditutup, kalau tidak papan nomor atau kartu
    // Kumpulkan masih menunggu begitu pengawas mengizinkan lanjut.
    papan.value = false
    gambarBesar.value = null

    if (! sedangKumpul.value) {
        konfirmasi.value = false
    }

    mesin.catatKeluar().catch(() => {})
}

function saatTersembunyi() {
    if (document.visibilityState === 'hidden') {
        catatKeluar()
    } else {
        penahanLayar.tahan()
    }
}

// Layar penuh diminta lewat ketukan di halaman ini, bukan tombol Mulai ujian
// di beranda, karena layar penuh lepas setiap halaman berganti. Kalau browser
// menolak, kartunya tidak muncul lagi supaya siswa tidak terjebak.
// layarPenuhAda ditulis di atas, karena penjaga juga membacanya.
const sedangPenuh = ref(layarPenuh.sedangPenuh())
const pernahPenuh = ref(false)
const layarPenuhDitolak = ref(false)
const perluLayarPenuh = computed(() => layarPenuhAda && ! sedangPenuh.value && ! layarPenuhDitolak.value)

// Kartu Mulai mengerjakan tampil di semua HP sampai tombolnya ditekan,
// keputusan pemilik produk 22 November 2026, supaya Android dan iPhone sama.
// Dulu hanya di HP yang bisa layar penuh, jadi iPhone langsung ke soal.
const dimulai = ref(false)
const tampilKartuMulai = computed(() => ! dimulai.value || perluLayarPenuh.value)

// Sama dengan cabang soal di template. Pemicu keluar halaman yang ditambah 30
// November 2026 hanya berlaku di sini, karena kartu Mulai dan layar terkunci
// tidak berisi soal yang bisa dicontek.
const soalTampil = computed(() => siap.value
    && ! isi.value.kodeBerhenti
    && ! isi.value.perluMasuk
    && ! waktuHabis.value
    && ! terkunci.value
    && ! isi.value.perluToken
    && ! tampilKartuMulai.value)

// Jendela melayang, layar dibelah dua, Gemini, atau Alt+Tab di PC lab
// membiarkan halaman ujian tetap terlihat, jadi tidak memicu visibilitychange.
// Yang tidak memberi peristiwa ini ditangkap penjaga tiap detik di detik().
// Tanpa layar penuh, mengetuk bilah alamat browser juga mengunci, karena di
// sana siswa bisa mencari di Google tanpa meninggalkan halaman. Tidak didengar
// di iPhone: layar notifikasi dan pusat kontrol tidak mengunci di sana,
// keputusan pemilik produk 2 Desember 2026.
function saatDilepas() {
    if (soalTampil.value) {
        catatKeluar()
    }
}

// Teks soal tidak bisa disalin, ditekan lama, atau diseret, keputusan pemilik
// produk 30 November 2026. Menekan lama gambar dulu menawarkan Google Lens,
// dan klik kanan di PC lab menawarkan pencarian Google. Kotak token di layar
// terkunci tetap bisa ditempel.
const PERISTIWA_SALIN = ['copy', 'cut', 'contextmenu', 'dragstart']

function tolakSalin(peristiwa) {
    if (! peristiwa.target.closest?.('input')) {
        peristiwa.preventDefault()
    }
}

// iPhone langsung ke soal tanpa layar penuh. Layar penuh semu yang menggulir
// halaman sedikit supaya bilah alamat terlipat sudah dibuang 2 Desember 2026.
function mulaiMengerjakan() {
    dimulai.value = true
    penahanLayar.tahan()
    history.pushState({ nomor: nomor.value }, '')

    if (layarPenuhAda) {
        mintaLayarPenuh()
    }
}

// Siswa yang masuk dengan akun temannya bisa keluar sebelum menjawab apapun,
// permintaan pemilik produk 22 November 2026. Waktu akun itu tetap berjalan
// sejak token diketik, dan pemiliknya masuk lewat Izinkan masuk ulang dari
// pengawas. Isi perangkat tidak dibuang: siswa berikutnya yang masuk membuat
// beranda membuangnya, dan pemilik yang salah tekan cukup Lanjutkan ujian.
//
// Hanya sebelum pernah keluar halaman. Setiap jalan dari soal kembali ke
// kartu ini melewati keluar halaman, jadi tombolnya tinggal di kartu pertama
// sebelum soal tampil. Dulu siswa bisa membaca semua soal tanpa menjawab,
// keluar layar penuh, minta dibuka pengawas, lalu keluar akun tanpa terkunci
// dan mencari jawabannya. Pemeriksaan kecurangan 30 November 2026.
const bolehKeluarAkun = computed(() => jumlah.value > 0
    && belumTerjawab.value === jumlah.value
    && (isi.value.sesi?.jumlah_keluar ?? 0) === 0)
const keluarAkun = ref(false)
const halaman = usePage()

function keluarDariAkun() {
    keluarAkun.value = true
    mesin.matikan()
    router.post('/keluar', {}, {
        onNetworkError: () => false,
        onHttpException: () => false,
        // Masih di layar ujian berarti keluarnya gagal, misalnya jaringan
        // putus, atau 419 yang dialihkan kembali ke sini. Ujian berjalan lagi
        // seperti sebelum tombol ditekan. Dulu tertinggal mati, jadi pindah
        // aplikasi tidak lagi mengunci dan jawaban tidak terkirim. Audit 25
        // November 2026.
        onFinish: () => {
            if (halaman.component === 'Siswa/Ujian') {
                keluarAkun.value = false
                mesin.nyalakan()
            }
        },
    })
}

let lepasLayarPenuh = null

// Pengawas sudah mengizinkan tetapi HP tidak bisa masuk sendiri, karena token
// ruangnya tidak diingat atau sudah berganti. Siswa mengetiknya dari papan
// tulis, sama dengan saat mulai.
const tokenLanjut = ref('')
const catatanToken = ref('')
const sedangLanjut = ref(false)

async function lanjutDenganToken() {
    sedangLanjut.value = true
    catatanToken.value = ''

    const hasil = await mesin.bukaDenganToken(tokenLanjut.value).catch(() => ({ berhasil: false, kode: null }))

    sedangLanjut.value = false

    if (! hasil.berhasil) {
        catatanToken.value = terjemahkan(hasil.kode, props.pakaiPengawas)
    }
}

// Tombol Muat ulang di bilah atas, keputusan pemilik produk 19 November 2026.
// Halamannya tidak dimuat ulang, karena muat ulang lewat browser terhitung
// keluar halaman dan melepas layar penuh. Isi soal digambar ulang supaya
// gambar yang gagal dimuat diminta lagi, lalu jawaban langsung dikirim.
const muatKe = ref(0)
const sedangMuat = ref(false)

async function muatUlang() {
    muatKe.value += 1
    sedangMuat.value = true
    await mesin.muatUlang().catch(() => false)
    sedangMuat.value = false
}

// Menarik layar ke bawah di Chrome Android memuat ulang halaman, dan muat
// ulang terhitung keluar halaman: soal terkunci dan alarm pengawas berbunyi.
// Dimatikan selama halaman ujian terbuka.
function aturTarikSegarkan(nilai) {
    document.documentElement.style.overscrollBehaviorY = nilai
    document.body.style.overscrollBehaviorY = nilai
}

async function mintaLayarPenuh() {
    if (! await layarPenuh.minta()) {
        layarPenuhDitolak.value = true
    }
}

function saatLayarPenuhBerubah(penuh) {
    sedangPenuh.value = penuh

    if (penuh) {
        pernahPenuh.value = true
    } else if (document.visibilityState === 'visible') {
        catatKeluar()
    }
}

onMounted(async () => {
    // Kumpulan yang diterima bisa datang dari tombol siswa atau dari denyut
    // mesin sesudah waktu habis, jadi pindahnya di sini, bukan di kumpulkan.
    mesin.dengarkan((keadaan) => {
        isi.value = keadaan

        if (keadaan.selesai) {
            window.location.href = '/siswa/selesai'
        }
    })

    const ada = await mesin.muatDariPerangkat(props.siswaId).catch(() => false)

    if (! ada) {
        kosong.value = true

        return
    }

    siap.value = true
    simpanGambarSoal(isi.value.soal)
    aturTarikSegarkan('contain')
    detik()
    detak = setInterval(detik, 1000)
    mesin.nyalakan()

    pasangPenanganKembali(tanganiKembali)
    if (jagaJendela) {
        window.addEventListener('blur', saatDilepas)
    }

    document.addEventListener('visibilitychange', saatTersembunyi)
    PERISTIWA_SALIN.forEach((nama) => document.addEventListener(nama, tolakSalin))
    lepasLayarPenuh = layarPenuhAda ? layarPenuh.dengarkan(saatLayarPenuhBerubah) : null
    penahanLayar.tahan()
})

onUnmounted(() => {
    clearInterval(detak)
    mesin.matikan()
    pasangPenanganKembali(null)
    window.removeEventListener('blur', saatDilepas)
    document.removeEventListener('visibilitychange', saatTersembunyi)
    PERISTIWA_SALIN.forEach((nama) => document.removeEventListener(nama, tolakSalin))
    lepasLayarPenuh?.()
    penahanLayar.lepas()
    aturTarikSegarkan('')
})
</script>

<template>
    <!-- Kelas rapi hanya di kartu keadaan dan kotak Kumpulkan sekarang,
         keputusan pemilik produk 28 November 2026. Soal, pilihan, papan
         nomor, dan bilah bawah tetap token @theme supaya layar soal tenang. -->
    <!-- Teks tidak bisa dipilih, diterjemahkan Chrome, atau dicetak, 30
         November 2026. Soal Bahasa Inggris dulu bisa diterjemahkan di tempat
         tanpa keluar halaman. -->
    <div
        class="tanpa-salin min-h-screen bg-white print:hidden"
        translate="no"
    >
        <div v-if="kosong" class="rapi mx-auto max-w-lg px-4 py-16 text-center">
            <h1 class="text-2xl font-semibold">Belum ada ujian di perangkat ini</h1>
            <p class="mt-2 text-base text-slate-600">
                {{ pakaiPengawas ? 'Kembali ke daftar ujian lalu masukkan token dari pengawas.' : 'Kembali ke daftar ujian lalu masukkan token ruang.' }}
            </p>
            <a href="/siswa" class="tombol tombol-utama mt-6 inline-flex">Kembali ke daftar ujian</a>
        </div>

        <!-- Waktu habis yang ditolak server tanpa jawaban yang tertinggal.
             Tidak ada yang perlu dikerjakan pengawas, jadi tidak disuruh
             memanggilnya. -->
        <div v-else-if="isi.kodeBerhenti === 'waktu_habis' && isi.tertunda === 0" class="rapi mx-auto max-w-lg px-4 py-16 text-center">
            <h1 class="text-2xl font-semibold">Waktu habis</h1>
            <p class="mt-2 text-base text-slate-600">{{ PESAN_SEMUA_TERSIMPAN }}</p>
            <a href="/siswa" class="tombol tombol-utama mt-6 inline-flex">Kembali ke daftar ujian</a>
        </div>

        <div v-else-if="isi.kodeBerhenti" class="rapi mx-auto max-w-lg px-4 py-16 text-center">
            <h1 class="text-2xl font-semibold">Pengerjaan dihentikan</h1>
            <p class="mt-2 text-base text-slate-600">{{ terjemahkan(isi.kodeBerhenti, pakaiPengawas) }}</p>
            <!-- Jawaban yang masih di HP baru terkirim lewat token sesudah
                 pengawas menekan Buka kembali, jadi jumlahnya disebut. -->
            <p v-if="isi.tertunda > 0" class="mt-2 text-base font-semibold text-amber-900">
                {{ pesanTertinggal(isi.tertunda, pakaiPengawas) }}
            </p>
            <a
                v-if="isi.kodeBerhenti === 'sudah_dikumpulkan'"
                href="/siswa"
                class="tombol tombol-utama mt-6 inline-flex"
            >
                Kembali ke daftar ujian
            </a>
            <p v-else-if="isi.tertunda === 0" class="mt-2 text-base text-slate-600">
                Jawaban Anda tetap tersimpan. {{ mintaTolong(pakaiPengawas) }}.
            </p>
        </div>

        <!-- Akunnya dikeluarkan, misalnya kata sandinya diganti operator.
             Soal dan jawaban tetap di perangkat. Daftar ujian mengalihkan ke
             halaman masuk, lalu menawarkan Lanjutkan ujian. -->
        <div v-else-if="isi.perluMasuk" class="rapi mx-auto max-w-lg px-4 py-16 text-center">
            <h1 class="text-2xl font-semibold">Masuk lagi</h1>
            <p class="mt-2 text-base text-slate-600">{{ terjemahkan('perlu_masuk') }}</p>
            <p class="mt-2 text-base text-slate-600">{{ pesanSandiBerubah(pakaiPengawas) }}</p>
            <a href="/siswa" class="tombol tombol-utama mt-6 inline-flex">Masuk lagi</a>
        </div>

        <div v-else-if="siap && waktuHabis" class="rapi mx-auto max-w-lg px-4 py-16 text-center">
            <h1 class="text-2xl font-semibold">Waktu habis</h1>
            <p class="mt-2 text-base text-slate-600">{{ PESAN_WAKTU_HABIS }}</p>
        </div>

        <!-- Terbuka sendiri sesudah pengawas menekan Izinkan lanjut, jadi
             tidak ada tombol. Soal dan tanda air tidak digambar. -->
        <!-- Tanpa merah dan tanpa gerak, karena layar ujian dijaga tenang.
             Nama dan kelas besar supaya pengawas yang mendekat langsung tahu
             siapa yang dicarinya di papan pantau. -->
        <!-- Dipakai juga HP yang tokennya dicabut pengawas selagi tidak
             terkunci, misalnya Izinkan masuk ulang untuk siswa yang tertulis
             terputus lalu tersambung lagi. Isinya tinggal isian token ruang. -->
        <div v-else-if="siap && (terkunci || isi.perluToken)" class="rapi mx-auto flex min-h-screen max-w-lg flex-col px-4 py-6">
            <div class="flex items-center justify-between gap-3">
                <p class="text-base font-semibold text-slate-600">{{ terkunci ? 'Soal dikunci' : 'Lanjutkan ujian' }}</p>
                <p
                    class="rounded-md px-2 py-0.5 font-mono text-lg font-semibold tabular-nums"
                    :class="waktuMenipis ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-900'"
                >
                    {{ bentukWaktu(sisa) }}
                </p>
            </div>

            <div class="mt-10 text-center">
                <span class="mx-auto flex size-20 items-center justify-center rounded-full bg-merek-50">
                    <Ikon nama="gembok" kelas="h-10 w-10 text-merek-700" />
                </span>
                <h1 class="mt-5 text-2xl font-semibold">{{ terkunci ? mintaTolong(pakaiPengawas) : 'Ketik token ruang' }}</h1>
                <p v-if="terkunci" class="mt-2 text-base text-slate-600">{{ PESAN_TERKUNCI }}</p>
            </div>

            <div class="mt-6 rounded-xl bg-merek-700 px-4 py-3 text-center text-white">
                <p class="text-lg font-semibold">{{ nama }}</p>
                <p v-if="kelas" class="text-base text-merek-100">{{ kelas }}</p>
            </div>

            <form v-if="isi.perluToken" class="kartu mt-4" @submit.prevent="lanjutDenganToken">
                <label for="token-lanjut" class="block text-base">{{ pesanPerluToken(pakaiPengawas) }}</label>
                <input
                    id="token-lanjut"
                    v-model="tokenLanjut"
                    type="text"
                    inputmode="numeric"
                    autocomplete="off"
                    maxlength="6"
                    class="isian mt-3 text-center text-2xl font-semibold tracking-[0.3em] tabular-nums"
                    @input="tokenLanjut = tokenLanjut.replace(/\D/g, '')"
                >
                <p v-if="catatanToken" class="mt-2 text-base text-amber-900">{{ catatanToken }}</p>
                <button type="submit" class="tombol tombol-utama mt-3 w-full" :disabled="tokenLanjut.length !== 6 || sedangLanjut">
                    Lanjutkan
                </button>
            </form>

            <ol v-else class="kartu mt-4 space-y-4">
                <li v-for="(langkah, urut) in langkahTerkunci(pakaiPengawas)" :key="urut" class="flex items-start gap-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-merek-50 text-base font-semibold text-merek-800">
                        {{ urut + 1 }}
                    </span>
                    <span class="pt-1 text-base">{{ langkah }}</span>
                </li>
            </ol>

            <p class="mt-auto flex items-center justify-center gap-2 pt-6 text-base text-slate-600">
                <span
                    class="block h-3 w-3 shrink-0 rounded-full"
                    :class="isi.tertunda === 0 ? 'bg-emerald-600' : 'bg-amber-500'"
                    aria-hidden="true"
                ></span>
                {{ jumlah - belumTerjawab }} dari {{ jumlah }} soal terjawab ·
                {{ isi.tertunda === 0 ? 'Tersimpan' : 'Sedang dikirim' }}
            </p>
        </div>

        <!-- Soal dan tanda air tidak digambar selama kartu ini tampil. Nama
             dan kelas tertulis supaya siswa yang memakai kartu temannya sadar
             sebelum menjawab. -->
        <div v-else-if="siap && tampilKartuMulai" class="rapi mx-auto max-w-lg px-4 py-16 text-center">
            <p
                class="inline-block rounded-md px-2 py-0.5 font-mono text-lg font-semibold tabular-nums"
                :class="waktuMenipis ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-900'"
            >
                {{ bentukWaktu(sisa) }}
            </p>
            <h1 class="mt-4 text-2xl font-semibold">
                {{ ! layarPenuhAda ? 'Siap mengerjakan' : pernahPenuh ? 'Layar penuh terlepas' : 'Ujian dikerjakan di layar penuh' }}
            </h1>
            <p class="mt-2 text-base text-slate-600">Jawaban Anda tetap tersimpan.</p>
            <p class="mt-2 text-base text-slate-600">
                {{ jagaJendela ? PESAN_SEBELUM_MULAI : PESAN_SEBELUM_MULAI_TANPA_LAYAR_PENUH }}
            </p>
            <p v-if="! layarBisaMenyala" class="mt-2 text-base font-semibold text-amber-900">{{ PESAN_LAYAR_BISA_MATI }}</p>

            <div class="mt-6 rounded-xl bg-merek-700 px-4 py-3 text-white">
                <p class="text-lg font-semibold">{{ nama }}</p>
                <p v-if="kelas" class="text-base text-merek-100">{{ kelas }}</p>
            </div>

            <!-- Mati selama keluar akun masih di jalan, supaya soal tidak bisa
                 dibuka selama kunci keluar halaman berhenti. -->
            <button type="button" class="tombol tombol-utama mt-6 w-full" :disabled="keluarAkun" @click="mulaiMengerjakan">
                {{ pernahPenuh ? 'Kembali ke layar penuh' : 'Mulai mengerjakan' }}
            </button>
            <button
                v-if="bolehKeluarAkun"
                type="button"
                class="tombol tombol-sekunder mt-3 w-full"
                :disabled="keluarAkun"
                @click="keluarDariAkun"
            >
                Bukan akun saya, keluar
            </button>
        </div>

        <template v-else-if="siap">
            <!-- Empat hal sejak 19 November 2026: nomor soal, sisa waktu,
                 titik tersimpan, dan tombol Muat ulang. -->
            <header class="sticky top-0 z-10 border-b border-slate-200 bg-white">
                <div class="mx-auto flex max-w-2xl items-center gap-2 px-4 py-2 sm:gap-3">
                    <p class="grow text-base font-semibold">
                        Soal {{ nomor + 1 }} dari {{ jumlah }}
                    </p>

                    <p
                        class="rounded-md px-2 py-0.5 font-mono text-lg font-semibold tabular-nums"
                        :class="waktuMenipis ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-900'"
                    >
                        {{ bentukWaktu(sisa) }}
                    </p>

                    <span class="flex items-center gap-1">
                        <span
                            class="block h-3 w-3 rounded-full"
                            :class="isi.tertunda === 0 ? 'bg-emerald-600' : 'bg-amber-500'"
                            aria-hidden="true"
                        ></span>
                        <span class="text-base leading-tight text-slate-600">
                            {{ isi.tertunda === 0 ? 'Tersimpan' : 'Sedang dikirim' }}
                        </span>
                    </span>

                    <button
                        type="button"
                        class="flex size-11 shrink-0 items-center justify-center rounded-tombol border border-slate-300 bg-white text-slate-700 disabled:opacity-50"
                        aria-label="Muat ulang"
                        title="Muat ulang"
                        :disabled="sedangMuat"
                        @click="muatUlang"
                    >
                        <Ikon nama="ulang" kelas="h-5 w-5" />
                    </button>
                </div>
            </header>

            <!-- Kuncinya naik tiap Muat ulang, jadi isi soal dan gambarnya
                 digambar ulang. -->
            <main v-if="soalSekarang" :key="muatKe" class="mx-auto max-w-2xl px-4 pb-40 pt-6">
                <!-- Soal cerita. Bacaannya diulang di tiap soal kelompoknya,
                     supaya siswa tidak perlu kembali ke soal sebelumnya. -->
                <div
                    v-if="soalSekarang.stimulus"
                    class="mb-5 rounded-xl border border-slate-200 bg-slate-50 p-4"
                >
                    <p class="whitespace-pre-line wrap-break-word text-lg leading-relaxed"><TeksRumus :teks="soalSekarang.stimulus.teks" /></p>
                    <button
                        v-if="soalSekarang.stimulus.gambar"
                        type="button"
                        class="mt-3 block w-full"
                        @click="gambarBesar = soalSekarang.stimulus.gambar"
                    >
                        <img
                            :src="soalSekarang.stimulus.gambar"
                            alt="Gambar bacaan, ketuk untuk memperbesar"
                            class="mx-auto block max-h-[60vh] max-w-full rounded-xl border border-slate-200"
                        >
                    </button>
                </div>

                <!-- Alamat, rumus, atau nama berkas tanpa spasi dipatahkan.
                     Tanpa itu tulisannya melebar keluar layar HP, dan ujungnya
                     tidak terlihat karena batang gulir disembunyikan. -->
                <p class="whitespace-pre-line wrap-break-word text-lg leading-relaxed"><TeksRumus :teks="soalSekarang.teks" /></p>

                <button
                    v-if="soalSekarang.gambar"
                    type="button"
                    class="mt-4 block w-full"
                    @click="gambarBesar = soalSekarang.gambar"
                >
                    <img
                        :src="soalSekarang.gambar"
                        alt="Gambar soal, ketuk untuk memperbesar"
                        class="mx-auto block max-h-[60vh] max-w-full rounded-xl border border-slate-200"
                    >
                    <span class="mt-1 block text-base text-slate-600">Ketuk gambar untuk memperbesar</span>
                </button>

                <div v-if="soalSekarang.jenis === 'esai'" class="mt-6">
                    <label for="esai" class="block text-base font-medium">Jawaban Anda</label>
                    <!-- Sama dengan PenerimaJawaban::BATAS_TEKS. Server memotong
                         di angka yang sama, jadi siswa tidak pernah kehilangan
                         tulisan yang sempat dia ketik di sini. -->
                    <!-- Jawaban dari luar tidak bisa ditempel atau diseret
                         masuk, 30 November 2026. Tempel lewat papan klip
                         Gboard tidak memicu paste dan tetap lolos. -->
                    <textarea
                        id="esai"
                        rows="8"
                        maxlength="5000"
                        class="isian mt-2 text-lg leading-relaxed"
                        :value="jawabanDari(soalSekarang.id).teks ?? ''"
                        @input="tulisEsai(soalSekarang, $event.target.value)"
                        @paste.prevent
                        @drop.prevent
                    ></textarea>
                </div>

                <template v-else>
                    <!-- Di atas pilihan, supaya terbaca sebelum memilih. -->
                    <p v-if="soalSekarang.jenis === 'pgk'" class="mt-6 text-base text-slate-600">
                        Jawaban benar bisa lebih dari satu.
                    </p>

                    <!-- Terpilih bergaris dua piksel lewat ring, supaya tata
                         letaknya tidak bergeser satu piksel. Pilihan ganda
                         tetap lingkaran dan pilihan ganda kompleks tetap kotak. -->
                    <ul class="space-y-3" :class="soalSekarang.jenis === 'pgk' ? 'mt-3' : 'mt-6'">
                        <li v-for="(pilihan, urut) in soalSekarang.pilihan" :key="pilihan.id" class="relative">
                            <button
                                type="button"
                                class="flex min-h-14 w-full items-center gap-3 rounded-xl border px-4 py-3 text-left text-lg leading-relaxed transition-colors duration-150 motion-reduce:transition-none"
                                :class="[
                                    dipilih(soalSekarang.id, pilihan.id)
                                        ? 'border-merek-700 bg-merek-50 ring-1 ring-merek-700'
                                        : 'border-slate-300 bg-white',
                                    { 'pr-14': pilihan.gambar },
                                ]"
                                :aria-pressed="dipilih(soalSekarang.id, pilihan.id)"
                                @click="pilih(soalSekarang, pilihan.id)"
                            >
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center border-2 text-base font-semibold"
                                    :class="[
                                        soalSekarang.jenis === 'pgk' ? 'rounded-md' : 'rounded-full',
                                        dipilih(soalSekarang.id, pilihan.id)
                                            ? 'border-merek-700 bg-merek-700 text-white'
                                            : 'border-slate-400 text-slate-700',
                                    ]"
                                    aria-hidden="true"
                                >{{ HURUF[urut] }}</span>
                                <span class="min-w-0 grow wrap-break-word">
                                    <TeksRumus v-if="pilihan.teks" :teks="pilihan.teks" />
                                    <img
                                        v-if="pilihan.gambar"
                                        :src="pilihan.gambar"
                                        :alt="'Gambar pilihan ' + HURUF[urut]"
                                        class="block max-h-48 rounded-lg border border-slate-200"
                                        :class="{ 'mt-2': pilihan.teks }"
                                    >
                                </span>
                            </button>
                            <!-- Gambar pilihan, 19 November 2026. Mengetuk pilihannya
                                 memilih, jadi memperbesar lewat tombol sendiri di
                                 pojok, bukan di dalam tombol pilihan. -->
                            <button
                                v-if="pilihan.gambar"
                                type="button"
                                class="absolute top-1.5 right-1.5 flex size-11 items-center justify-center rounded-tombol text-slate-600"
                                :aria-label="'Perbesar gambar pilihan ' + HURUF[urut]"
                                @click="gambarBesar = pilihan.gambar"
                            >
                                <Ikon nama="perbesar" kelas="h-5 w-5" />
                            </button>
                        </li>
                    </ul>
                </template>

                <!-- PRD 11.3: tombol Kumpulkan di papan nomor dan di akhir
                     soal terakhir, jauh dari Berikutnya, selalu lewat
                     konfirmasi. -->
                <div v-if="soalTerakhir" class="mt-8 border-t border-slate-200 pt-6">
                    <button type="button" class="tombol tombol-utama w-full" :disabled="! bolehKumpulkan" @click="konfirmasi = true">
                        Kumpulkan jawaban
                    </button>
                    <p v-if="! bolehKumpulkan" class="mt-2 text-center text-base text-slate-600">
                        {{ pesanKumpulkanNanti(MENIT_KUMPULKAN) }}
                    </p>
                </div>
            </main>

            <!-- Dua baris: pindah soal di atas, Ragu dan Nomor soal di bawah.
                 Tiga tombol sebaris tidak muat ditambah ikon di HP 360
                 piksel. Tombol Kumpulkan tetap hanya di papan nomor. -->
            <nav class="fixed inset-x-0 bottom-0 border-t border-slate-200 bg-white">
                <div class="mx-auto grid max-w-2xl grid-cols-2 gap-2 px-4 pt-3">
                    <button
                        type="button"
                        class="tombol tombol-sekunder px-3"
                        :disabled="nomor === 0"
                        @click="keSoal(nomor - 1)"
                    >
                        <Ikon nama="kembali" kelas="h-5 w-5 shrink-0" />
                        Sebelumnya
                    </button>

                    <button
                        type="button"
                        class="tombol tombol-utama px-3"
                        :disabled="nomor === jumlah - 1"
                        @click="keSoal(nomor + 1)"
                    >
                        Berikutnya
                        <Ikon nama="panah" kelas="h-5 w-5 shrink-0" />
                    </button>
                </div>

                <div class="mx-auto grid max-w-2xl grid-cols-[auto_1fr] gap-2 px-4 py-3">
                    <button
                        type="button"
                        class="tombol px-4"
                        :class="jawabanDari(soalSekarang.id).ragu
                            ? 'border border-amber-500 bg-amber-100 text-amber-900'
                            : 'tombol-sekunder'"
                        :aria-pressed="jawabanDari(soalSekarang.id).ragu"
                        @click="tandaiRagu(soalSekarang)"
                    >
                        <Ikon nama="bendera" kelas="h-5 w-5 shrink-0" />
                        Ragu
                    </button>

                    <button type="button" class="tombol tombol-sekunder px-4" @click="papan = true">
                        Nomor soal
                        <span class="rounded-md bg-slate-100 px-1.5 tabular-nums">{{ jumlah - belumTerjawab }}/{{ jumlah }}</span>
                    </button>
                </div>
            </nav>

            <div v-if="papan" class="fixed inset-0 z-20 flex items-end bg-slate-900/40" @click.self="papan = false">
                <div class="max-h-[85vh] w-full overflow-y-auto rounded-t-2xl bg-white p-4">
                    <div class="flex items-center gap-3">
                        <h2 class="grow text-lg font-semibold">Nomor soal</h2>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="papan = false">
                            Tutup
                        </button>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-3 text-base text-slate-600">
                        <span class="flex items-center gap-2">
                            <span class="block h-4 w-4 rounded border border-emerald-600 bg-emerald-100"></span>
                            Terisi {{ hitunganPapan.terisi }}
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="block h-4 w-4 rounded border border-slate-300 bg-white"></span>
                            Kosong {{ hitunganPapan.kosong }}
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="block h-4 w-4 rounded border border-amber-500 bg-amber-100"></span>
                            Ditandai ragu {{ hitunganPapan.ragu }}
                        </span>
                    </div>

                    <ul class="mt-4 grid grid-cols-5 gap-2 min-[360px]:grid-cols-6 sm:grid-cols-8">
                        <li v-for="(satu, urut) in isi.soal" :key="satu.id">
                            <button
                                type="button"
                                class="h-12 w-full rounded-lg border text-base font-semibold tabular-nums"
                                :class="[warnaPapan(satu), urut === nomor ? 'ring-2 ring-merek-700' : '']"
                                @click="keSoal(urut)"
                            >
                                {{ urut + 1 }}
                            </button>
                        </li>
                    </ul>

                    <div class="mt-6 border-t border-slate-200 pt-4">
                        <button type="button" class="tombol tombol-utama w-full" :disabled="! bolehKumpulkan" @click="konfirmasi = true">
                            Kumpulkan jawaban
                        </button>
                        <p v-if="! bolehKumpulkan" class="mt-2 text-center text-base text-slate-600">
                            {{ pesanKumpulkanNanti(MENIT_KUMPULKAN) }}
                        </p>
                    </div>
                </div>
            </div>

            <div v-if="konfirmasi" class="fixed inset-0 z-30 flex items-center justify-center bg-slate-900/50 p-4">
                <div class="rapi w-full max-w-sm rounded-2xl bg-white p-6">
                    <h2 class="text-lg font-semibold">Kumpulkan sekarang</h2>

                    <p class="mt-2 text-base">
                        <template v-if="belumTerjawab > 0">
                            Masih ada {{ belumTerjawab }} soal yang belum Anda jawab.
                        </template>
                        <template v-else>
                            Semua soal sudah Anda jawab.
                        </template>
                    </p>

                    <p class="mt-1 text-base text-slate-600">
                        Sesudah dikumpulkan, jawaban tidak bisa diubah lagi.
                    </p>

                    <p v-if="catatanKumpul" class="mt-3 text-base text-amber-900">{{ catatanKumpul }}</p>

                    <div class="mt-4 space-y-2">
                        <button
                            type="button"
                            class="tombol tombol-utama w-full"
                            :disabled="sedangKumpul"
                            @click="kumpulkan"
                        >
                            {{ sedangKumpul ? 'Sedang mengirim jawaban' : 'Ya, kumpulkan' }}
                        </button>
                        <button
                            type="button"
                            class="tombol tombol-sekunder w-full"
                            :disabled="sedangKumpul"
                            @click="konfirmasi = false"
                        >
                            Periksa lagi
                        </button>
                    </div>
                </div>
            </div>

            <!-- Seukuran aslinya, paling sedikit selebar layar, dan bisa
                 digeser. Dulu dibatasi selebar layar, jadi di HP sama besar
                 dengan di soal dan tidak membesar sama sekali, padahal PRD
                 11.2 mewajibkannya untuk DKV. Gambarnya tidak boleh
                 menyusut, kalau tidak flex memampatkannya lagi. -->
            <div
                v-if="gambarBesar"
                class="fixed inset-0 z-40 flex overflow-auto bg-slate-900/90 p-4"
                @click="gambarBesar = null"
            >
                <img :src="gambarBesar" alt="Gambar soal diperbesar" class="m-auto max-w-none min-w-[min(100%,48rem)] shrink-0">
                <button type="button" class="tombol tombol-sekunder tombol-kecil fixed top-4 right-4">Tutup</button>
            </div>

            <!-- Tanda air nama dan kelas, supaya foto soal yang tersebar
                 menunjuk pemotretnya. Di atas semua lapisan termasuk gambar
                 diperbesar, dan ketukan tembus. Warnanya lewat atribut, bukan
                 kelas Tailwind berpengubah tembus, karena kelas itu memakai
                 color-mix yang belum dikenal Chrome lama. -->
            <svg class="pointer-events-none fixed inset-0 z-50 h-full w-full" aria-hidden="true">
                <defs>
                    <pattern
                        id="tanda-air"
                        patternUnits="userSpaceOnUse"
                        :width="lebarTandaAir"
                        height="120"
                        patternTransform="rotate(-30)"
                    >
                        <g fill="#0f172a" fill-opacity="0.07" text-anchor="middle">
                            <text :x="lebarTandaAir / 2" y="50" font-size="16" font-weight="600">{{ nama }}</text>
                            <text v-if="kelas" :x="lebarTandaAir / 2" y="72" font-size="14">{{ kelas }}</text>
                        </g>
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#tanda-air)" />
            </svg>
        </template>

        <div v-else class="rapi mx-auto max-w-lg px-4 py-16 text-center">
            <p class="text-base text-slate-600">Sedang menyiapkan soal.</p>
        </div>
    </div>
</template>
