<script setup>
import { Link, router, usePage } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import AlarmWajib from '../../Komponen/AlarmWajib.vue'
import BarisPeserta, { KEADAAN } from '../../Komponen/BarisPeserta.vue'
import Ikon from '../../Komponen/Ikon.vue'
import KartuPopup from '../../Komponen/KartuPopup.vue'
import KepalaDaftarPeserta from '../../Komponen/KepalaDaftarPeserta.vue'
import PulihkanRuang from '../../Komponen/PulihkanRuang.vue'
import Utama from '../../Layouts/Utama.vue'
import { bunyikan, hentikanBunyi, siapkanBunyi } from '../../bunyi.js'
import { cocokCari, kelompokkanHadir, nomorUrut, pilahMapel } from '../../hadir.js'
import { catatanKeluar, JEDA_PANTAU_DETIK, keluarBaru, perluSegarPenuh } from '../../keluarHalaman.js'
import { notifikasiDidukung, nyalakanNotifikasi } from '../../notifikasi.js'
import { pesanGagal } from '../../pertolongan.js'
import { segarBerkala } from '../../segar.js'
import { tanya } from '../../tanya.js'
import { ambil, kirim } from '../../ujian/kirim.js'
import { buatPenahanLayar } from '../../ujian/layarMenyala.js'

const props = defineProps({
    sesi: { type: Object, required: true },
    // Operator boleh membuka lagi ruang yang sudah ditutup.
    bisaBukaLagi: { type: Boolean, default: false },
    alasanBukaKembali: { type: Array, required: true },
    // Kosong kalau kunci notifikasi belum diisi di .env server, dan untuk
    // operator, karena kotak alarm hanya untuk pengawas ruang.
    kunciNotifikasi: { type: String, default: null },
    // Halaman link pengawas dari link, kosong untuk guru dan operator.
    alamatLink: { type: String, default: null },
    // Ruang sebelum dan sesudahnya di hari yang sama, { sebelum, sesudah },
    // operator saja, 3 Desember 2026.
    tetangga: { type: Object, default: null },
    // Buka sesi paling cepat 10 menit sebelum jam mulai, lihat BukaRuang.
    bukaMulai: { type: Object, required: true },
    // Mode pengawas dimatikan operator, 27 November 2026: ruang terbuka
    // sendiri pada jam bukaMulai tanpa daftar hadir. Yang melihat papan ini
    // hanya operator.
    pakaiPengawas: { type: Boolean, default: true },
})

const peserta = ref([])
const ringkasan = ref({ terputus: 0, belum_masuk: 0, mengerjakan: 0, selesai: 0 })

// Ikut penyegaran berkala, karena operator bisa membuka atau menutup ruang
// ini dari kantor selagi halaman pengawas terbuka. Ikut props juga sesudah
// tombol di halaman ini ditekan.
const token = ref(props.sesi.token)
const status = ref(props.sesi.status)
// Kosong untuk operator. Jamnya mundur sendiri begitu ada siswa terlambat
// atau dibuka kembali, lewat tanya lengkap.
const tutupMulai = ref(props.sesi.tutup_mulai)

watch(() => props.sesi, (baru) => {
    token.value = baru.token
    status.value = baru.status
    tutupMulai.value = baru.tutup_mulai
})

const memuat = ref(true)
const catatanGagal = ref('')

// Mulai kosong sejak 16 November 2026, keputusan pemilik produk, supaya
// pengawas melihat sendiri tiap siswa yang duduk di ruangan. Peserta yang
// ditambah operator di tengah penyegaran ikut belum dicentang.
const hadir = ref([])
const sedangMembuka = ref(false)

const perluDaftarHadir = computed(() => props.pakaiPengawas && ! token.value && status.value === 'terjadwal')

// Buka sesi mati sampai 10 menit sebelum jam mulai, keputusan pemilik produk
// 21 November 2026. Jam HP dikoreksi selisihnya dengan jam server dari tanya
// lengkap, supaya HP yang jamnya salah tidak menyalakan tombol terlalu awal.
// Server tetap menolaknya kalau begitu.
const sekarang = ref(Date.now())
const selisihJam = ref(0)
const belumWaktunya = computed(() => perluDaftarHadir.value
    && sekarang.value + selisihJam.value < Date.parse(props.bukaMulai.pada))
// Tutup sesi milik pengawas dan guru mati sampai siswa terakhir selesai,
// keputusan pemilik produk 1 Desember 2026, lihat TutupSesi::tutupMulai.
const belumBisaDitutup = computed(() => Boolean(tutupMulai.value)
    && sekarang.value + selisihJam.value < Date.parse(tutupMulai.value.pada))
let detak = null
// Dihitung dari peserta, supaya siswa yang dikeluarkan operator tidak ikut.
const jumlahHadir = computed(() => peserta.value.filter((satu) => hadir.value.includes(satu.id)).length)
const persenHadir = computed(() => (peserta.value.length ? Math.round(jumlahHadir.value / peserta.value.length * 100) : 0))

const jadwal = computed(() => props.sesi.mulai + ' - ' + props.sesi.selesai)
const alamatCetak = computed(() => '/pengawas/sesi/' + props.sesi.id + '/daftar-hadir')

// Angka ringkasan sekaligus penyaring, supaya pengawas langsung sampai ke
// siswa yang terputus tanpa menyisir seluruh daftar. Ketuk lagi untuk
// kembali ke semua.
const saring = ref(null)
const cariSiswa = ref('')
const tampil = computed(() => peserta.value.filter((orang) => (! saring.value || orang.keadaan === saring.value)
    && cocokCari(orang, cariSiswa.value)))

// Nomor tetap sama dengan daftar hadir walaupun urutan tampil berubah.
const nomor = computed(() => nomorUrut(peserta.value))

// Ruang campur, misalnya Agama Islam dan Agama Kristen bersama, dipilah per
// mapel beserta angkanya, keputusan pemilik produk 2 Desember 2026. Angkanya
// dari seluruh siswa mapel itu, bukan yang lolos saringan, dan mapel yang
// kosong sesudah disaring disembunyikan. Ruang satu mapel tetap satu daftar.
const pilahTampil = computed(() => {
    if (kelompokHadir.value.length < 2) {
        return null
    }

    const semua = new Map(pilahMapel(peserta.value).map((satu) => [satu.mapel, satu.peserta]))

    return pilahMapel(tampil.value).map((satu) => {
        const isi = semua.get(satu.mapel) ?? []
        const angka = [
            [isi.filter((orang) => orang.terkunci).length, 'terkunci', true],
            ...Object.entries(KEADAAN).map(([nama, kabar]) => [
                isi.filter((orang) => orang.keadaan === nama).length,
                kabar.kata.toLowerCase(),
                nama === 'terputus',
            ]),
        ].filter(([jumlah]) => jumlah > 0)

        return { ...satu, jumlah: isi.length, angka }
    })
})

// Kartu sesi di atas, keputusan pemilik produk 20 November 2026: mapel dari
// paket siswanya, lalu tiga langkah kerja pengawas. Ruang yang sudah ditutup
// berarti ketiganya selesai.
const namaMapel = computed(() => {
    const mapel = kelompokHadir.value.map((satu) => satu.mapel)

    return mapel.length > 1 ? mapel.slice(0, -1).join(', ') + ' dan ' + mapel.at(-1) : (mapel[0] ?? '')
})

// Tanpa pengawas, langkah pertama dikerjakan aplikasi sendiri.
const LANGKAH = computed(() => [props.pakaiPengawas ? 'Daftar hadir' : 'Terbuka sendiri', 'Ujian berjalan', 'Tutup sesi'])
// Dibaca dari status, bukan perluDaftarHadir, karena ruang tanpa pengawas
// yang belum dibuka tidak punya daftar hadir tetapi masih di langkah pertama.
const langkahKe = computed(() => {
    if (status.value === 'terjadwal') {
        return 1
    }

    return status.value === 'berjalan' ? 2 : 4
})

function kelasSaring(nama) {
    if (saring.value === nama) {
        return 'border-merek-700 bg-merek-50 text-merek-800 ring-1 ring-merek-700 ring-inset'
    }

    // Terputus berwarna begitu ada isinya, karena itulah yang dicari pengawas
    // setiap kali melirik papan.
    return nama === 'terputus' && ringkasan.value.terputus > 0
        ? 'border-red-200 bg-red-50 text-red-800 hover:border-red-300'
        : 'border-slate-200 bg-white hover:border-merek-200'
}

// Token layar penuh untuk disalin ke papan tulis dari depan kelas.
const layarToken = ref(null)

// PRD 11.4: pengawas dari link hanya punya satu halaman ini.
const dariLink = usePage().props.pengguna?.peran === 'pengawas'

let hentikan = null

// Siswa yang hitungan keluar halamannya naik sejak penyegaran sebelumnya
// ditandai di pita merah sampai pengawas menekan Sudah dilihat, dan papan
// berbunyi. Sejak 13 November 2026 alarm selalu nyala tanpa sakelar,
// keputusan pemilik produk. Dulu sakelarnya diingat per perangkat dan sering
// mati sendiri.
const ditandai = ref(new Set())
let keluarLama = null

// Sirene disiapkan oleh pendengar ketukan di app.js, di semua halaman
// pengawas, jadi ketukan Masuk sebagai pengawas di link sudah menyiapkannya.
//
// Supaya alarm tetap sampai saat pengawas membuka aplikasi lain, HP wajib
// mengizinkan notifikasi, dan Chrome hanya mau bertanya dari ketukan. Keputusan
// pemilik produk 18 November 2026: kotak besar AlarmWajib menutupi papan ini
// sampai alarm dinyalakan. Lewat http atau tanpa kunci server, notifikasi
// memang tidak bisa jalan, jadi kotaknya tidak muncul.
const pakaiNotifikasi = Boolean(props.kunciNotifikasi) && notifikasiDidukung()
const izin = ref(pakaiNotifikasi ? Notification.permission : 'granted')
const sedangIzin = ref(false)

// Hanya untuk halaman ini, tidak diingat, jadi kotak muncul lagi setiap papan
// pantau dibuka sampai alarm dinyalakan.
const lanjutTanpaAlarm = ref(false)
const perluAlarm = computed(() => izin.value !== 'granted' && ! lanjutTanpaAlarm.value)

function bacaIzin() {
    if (pakaiNotifikasi) {
        izin.value = Notification.permission
    }
}

// Izin diminta langsung di sini, lalu pendaftarannya jalan di belakang, supaya
// kotak hilang begitu Izinkan ditekan walaupun layanan push lambat menjawab.
async function nyalakanAlarm() {
    siapkanBunyi()
    sedangIzin.value = true
    await Promise.resolve(Notification.requestPermission()).catch(() => {})
    sedangIzin.value = false
    periksaIzin()
}

// Pengawas yang membuka izin lewat pengaturan Chrome lalu kembali. HP yang
// baru diizinkan langsung didaftarkan untuk ruang ini.
function periksaIzin() {
    const tadi = izin.value

    bacaIzin()

    if (tadi !== 'granted' && izin.value === 'granted') {
        nyalakanNotifikasi(props.kunciNotifikasi, props.sesi.id)
    }
}

// Kabar dari pekerja-ujian.js saat notifikasi tiba selagi halaman terbuka.
function saatKabarPush(peristiwa) {
    if (peristiwa.data?.sesi !== props.sesi.id) {
        return
    }

    if (peristiwa.data.jenis === 'keluar') {
        segarkan()
    } else if (peristiwa.data.jenis === 'pesan') {
        denyutPantau()
    }
}

// Pesan operator yang belum dibaca, keputusan pemilik produk 3 Desember 2026.
// Ikut tiap tanya, ringkas maupun lengkap. Kartunya wajib sampai Mengerti
// ditekan, dan pesan yang baru pertama kali tampil berbunyi pendek. Selama
// sirene keluar halaman masih ditandai, sirenenya tidak dipotong.
const pesan = ref([])
const pesanDilihat = new Set()

// Mengerti menyembunyikan kartu sebelum server menjawab, jadi tanya yang
// sudah berangkat sebelum itu tidak boleh memunculkannya lagi.
let dibacaSampai = 0

function terimaPesan(daftar) {
    const baru = (daftar ?? []).filter((satu) => satu.id > dibacaSampai)

    if (baru.some((satu) => ! pesanDilihat.has(satu.id)) && ditandai.value.size === 0) {
        bunyikan(3)
    }

    baru.forEach((satu) => pesanDilihat.add(satu.id))
    pesan.value = baru
}

// Yang ditandai hanya sampai pesan terakhir di kartu, supaya pesan yang tiba
// selagi kartunya terbuka tidak ikut terbaca. Kalau gagal terkirim, pesannya
// muncul lagi di tanya berikutnya.
async function mengerti() {
    const sebelum = dibacaSampai

    dibacaSampai = Math.max(...pesan.value.map((satu) => satu.id))
    pesan.value = []

    if (ditandai.value.size === 0) {
        hentikanBunyi()
    }

    const hasil = await kirim('/pengawas/sesi/' + props.sesi.id + '/pesan/baca', { sampai: dibacaSampai })

    if (! hasil.berhasil) {
        dibacaSampai = sebelum
    }
}

const namaDitandai = computed(() => {
    const nama = peserta.value.filter((orang) => ditandai.value.has(orang.id)).map((orang) => orang.nama)

    return nama.length > 2
        ? nama.slice(0, 2).join(', ') + ', dan ' + (nama.length - 2) + ' siswa lain'
        : nama.join(' dan ')
})

function catatKeluarBaru(daftar) {
    const baru = keluarBaru(keluarLama, daftar)

    keluarLama = catatanKeluar(daftar)

    if (baru.length > 0) {
        ditandai.value = new Set([...ditandai.value, ...baru])
        bunyikan()
    }
}

// Tanya ringkas tiap 5 detik, daftar lengkap hanya kalau ada yang berubah.
let penandaLama = null
let putaranKe = 0

// Tanya yang menggantung di wifi tersendat dihentikan, karena segarBerkala
// baru menjadwalkan putaran berikutnya sesudah yang sebelumnya selesai. Dulu
// satu tanya yang menggantung menghentikan papan dan sirenenya tanpa kabar.
const BATAS_TANYA_MS = 15000

async function denyutPantau() {
    putaranKe += 1

    const ringkas = await ambil('/api/pengawas/sesi/' + props.sesi.id + '/pantau?ringkas=1', { batasMs: BATAS_TANYA_MS })

    if (ringkas.berhasil) {
        terimaPesan(ringkas.isi.pesan)
    }

    if (perluSegarPenuh(putaranKe, ringkas.berhasil ? ringkas.isi.penanda : null, penandaLama)) {
        await segarkan()
    }
}

async function segarkan() {
    const hasil = await ambil('/api/pengawas/sesi/' + props.sesi.id + '/pantau', { batasMs: BATAS_TANYA_MS })

    memuat.value = false

    if (! hasil.berhasil) {
        // Pengawas dari link yang ruangnya ditutup, jam tugasnya habis, atau
        // linknya diganti operator diantar ke halaman linknya, yang menulis
        // sebabnya. Sesi masuk yang habis juga, karena link itu memasukkan
        // lagi HP yang sama. Dulu papan menulis link tidak berlaku walaupun
        // ujiannya memang sudah selesai. Audit 21 November 2026.
        if (props.alamatLink && [401, 403, 419].includes(hasil.status)) {
            window.location.href = props.alamatLink

            return
        }

        catatanGagal.value = [401, 403, 419].includes(hasil.status)
            ? pesanGagal(hasil)
            : 'Belum tersambung. Periksa jaringan.'

        return
    }

    catatanGagal.value = ''
    selisihJam.value = Date.parse(hasil.isi.waktu_server) - Date.now()
    penandaLama = hasil.isi.penanda
    catatKeluarBaru(hasil.isi.peserta)
    terimaPesan(hasil.isi.pesan)
    peserta.value = hasil.isi.peserta
    ringkasan.value = hasil.isi.ringkasan
    token.value = hasil.isi.sesi.token
    status.value = hasil.isi.sesi.status
    tutupMulai.value = hasil.isi.sesi.tutup_mulai
    sekarang.value = Date.now()
}

function alih(id) {
    hadir.value = hadir.value.includes(id)
        ? hadir.value.filter((satu) => satu !== id)
        : [...hadir.value, id]
}

// Centang banyak sekaligus, permintaan pemilik produk 13 November 2026.
const semuaHadir = computed(() => peserta.value.length > 0 && jumlahHadir.value === peserta.value.length)

function alihSemua() {
    hadir.value = semuaHadir.value ? [] : peserta.value.map((orang) => orang.id)
}

// Ruang gabungan dua mapel dipisah per mapel, masing masing dengan hitungan
// dan Centang semua sendiri. Kelas di kartu hanya kalau kelasnya lebih dari
// satu, supaya ruang satu kelas tetap seperti dulu.
const kelompokHadir = computed(() => kelompokkanHadir(peserta.value))

// Cari nama dan saring Belum dicentang, supaya ruang 40 siswa tidak perlu
// digulir habis untuk menemukan yang belum ada.
const cariHadir = ref('')
const hanyaBelum = ref(false)
const belum = computed(() => peserta.value.length - jumlahHadir.value)
const kelompokTampil = computed(() => kelompokHadir.value
    .map((satu) => ({
        ...satu,
        tampil: satu.peserta.filter((orang) => cocokCari(orang, cariHadir.value)
            && (! hanyaBelum.value || ! hadir.value.includes(orang.id))),
    }))
    .filter((satu) => satu.tampil.length > 0))

const sebutKelas = computed(() => new Set(peserta.value.map((orang) => orang.kelas)).size > 1)

const hadirDi = (kelompok) => kelompok.peserta.filter((orang) => hadir.value.includes(orang.id)).length

function alihKelompok(kelompok) {
    const ids = kelompok.peserta.map((orang) => orang.id)
    const lain = hadir.value.filter((id) => ! ids.includes(id))

    hadir.value = hadirDi(kelompok) === ids.length ? lain : [...lain, ...ids]
}

// Token baru terbit sesudah daftar hadir disimpan. Token bisa dipotret lalu
// dikirim ke teman di rumah, jadi yang tidak dicentang ditolak walaupun
// tahu tokennya.
//
// Yang dikirim yang dicentang, bukan yang tidak. Siswa yang ditambah operator
// sesudah penyegaran terakhir, atau selagi kotak tanya terbuka, belum pernah
// dilihat pengawas, jadi ikut tidak hadir. Dulu siswa itu tercatat hadir.
async function bukaSesi() {
    if (belum.value > 0
        && ! await tanya(belum.value + ' siswa belum dicentang dan tidak bisa masuk. Buka sesi?', { tombol: 'Buka sesi' })) {
        return
    }

    router.post('/pengawas/sesi/' + props.sesi.id + '/buka', { hadir: hadir.value }, {
        preserveScroll: true,
        onStart: () => (sedangMembuka.value = true),
        onFinish: () => (sedangMembuka.value = false),
        onSuccess: segarkan,
    })
}

// Ruang yang ditutup dipulihkan operator, keputusan pemilik produk 30
// November 2026. Bentuknya sama dengan App\Support\PulihkanRuang::mode, tetapi
// dibaca dari daftar siswa yang menyegar sendiri, karena status ruang di
// halaman ini juga berganti tanpa memuat ulang. Server tetap yang memutuskan.
const pulihkanTerbuka = ref(false)
const sudahMulai = computed(() => peserta.value.filter((orang) => ['mengerjakan', 'terputus', 'selesai'].includes(orang.keadaan)).length)
const modePulihkan = computed(() => {
    if (sudahMulai.value > 0) {
        return 'buka_lagi'
    }

    return sekarang.value + selisihJam.value <= Date.parse(props.sesi.selesai_pada) ? 'ulang' : null
})

function sesudahPulihkan() {
    pulihkanTerbuka.value = false
    segarkan()
}

async function tutupSesi() {
    // Siswa yang waktunya habis dan ikut dikumpulkan sudah disebut pesan
    // hijau sesudahnya, jadi tidak diulang di sini.
    if (await tanya('Tutup sesi ini? Siswa tidak bisa masuk lagi.', { tombol: 'Tutup sesi', bahaya: true })) {
        router.post('/pengawas/sesi/' + props.sesi.id + '/tutup')
    }
}

// Layar HP pengawas ditahan menyala, karena papan yang tersembunyi tidak
// menyegar dan tidak bisa berbunyi. Modulnya sama dengan layar ujian, dan
// sejak 30 November 2026 diminta lagi tiap 15 detik kalau HP sempat menolak
// atau melepasnya, misalnya mode hemat baterai.
const penahanLayar = buatPenahanLayar()
const tahanLayar = () => penahanLayar.tahan()

onMounted(() => {
    segarkan()
    hentikan = segarBerkala(denyutPantau, JEDA_PANTAU_DETIK)
    detak = setInterval(() => {
        sekarang.value = Date.now()
        tahanLayar()
    }, 15000)

    document.addEventListener('visibilitychange', tahanLayar)
    document.addEventListener('visibilitychange', periksaIzin)
    navigator.serviceWorker?.addEventListener('message', saatKabarPush)
    tahanLayar()

    // HP yang sudah pernah mengizinkan didaftarkan untuk ruang ini tanpa
    // ketukan.
    if (pakaiNotifikasi && izin.value === 'granted') {
        nyalakanNotifikasi(props.kunciNotifikasi, props.sesi.id)
    }
})

onUnmounted(() => {
    hentikan?.()
    clearInterval(detak)
    hentikanBunyi()
    document.removeEventListener('visibilitychange', tahanLayar)
    document.removeEventListener('visibilitychange', periksaIzin)
    navigator.serviceWorker?.removeEventListener('message', saatKabarPush)
    penahanLayar.lepas()
})
</script>

<template>
    <!-- Pengawas dari link tanpa celah aksi. Ia tidak punya menu, jadi di HP
         celah itu tetap di bilah atas yang menempel dan dulu membuatnya
         setinggi 140 piksel. Cetak daftar hadir ada di judul Daftar hadir dan
         di bagian Akhiri ujian. -->
    <!-- Judul cukup nama ruang, karena nama sesi yang panjang terpotong di HP
         tepat di nama ruangnya. Mapel, ujian, dan jam ada di kartu sesi. Bilah
         Buka sesi disembunyikan selama papan ketik terbuka, supaya tidak
         menutupi kotak cari. -->
    <Utama :judul="sesi.ruangan" :keterangan="jadwal" lebar="max-w-7xl" :kaki-saat-mengetik="false">
        <template v-if="! dariLink" #aksi>
            <!-- Pindah ke ruang sebelum dan sesudahnya tanpa kembali ke tabel,
                 keputusan pemilik produk 3 Desember 2026. Operator saja. -->
            <Link
                v-if="tetangga?.sebelum"
                :href="'/pengawas/sesi/' + tetangga.sebelum.id"
                class="tombol tombol-sekunder tombol-kecil px-3"
                :aria-label="'Ruang sebelumnya, ' + tetangga.sebelum.ruangan + ' pukul ' + tetangga.sebelum.jam"
                :title="tetangga.sebelum.ruangan + ' · ' + tetangga.sebelum.jam"
            >
                <Ikon nama="kembali" kelas="h-5 w-5" />
            </Link>
            <Link
                v-if="tetangga?.sesudah"
                :href="'/pengawas/sesi/' + tetangga.sesudah.id"
                class="tombol tombol-sekunder tombol-kecil px-3"
                :aria-label="'Ruang berikutnya, ' + tetangga.sesudah.ruangan + ' pukul ' + tetangga.sesudah.jam"
                :title="tetangga.sesudah.ruangan + ' · ' + tetangga.sesudah.jam"
            >
                <Ikon nama="panah" kelas="h-5 w-5" />
            </Link>
            <Link href="/pengawas" class="tombol tombol-sekunder tombol-kecil">Kembali</Link>
        </template>

        <AlarmWajib
            v-if="perluAlarm"
            :ditolak="izin === 'denied'"
            :sedang="sedangIzin"
            @nyalakan="nyalakanAlarm"
            @periksa="periksaIzin"
            @lanjut="lanjutTanpaAlarm = true"
        />

        <!-- Pesan operator. Sengaja tidak menangani tutup dari KartuPopup,
             jadi Esc dan ketukan di latar tidak menutupnya, sama dengan kotak
             alarm. Muncul sesudah kotak alarm selesai, supaya dua kartu tidak
             bertumpuk. -->
        <KartuPopup v-if="pesan.length && ! perluAlarm">
            <div class="flex flex-col items-center text-center">
                <span class="flex size-16 items-center justify-center rounded-full bg-merek-50 text-merek-700">
                    <Ikon nama="pesan" kelas="h-8 w-8" />
                </span>
                <h2 class="mt-4 text-2xl font-semibold">Pesan dari operator</h2>
            </div>

            <ul class="mt-4 space-y-3">
                <li v-for="satu in pesan" :key="satu.id" class="rounded-xl border border-merek-200 bg-merek-50 px-4 py-3">
                    <p class="text-lg whitespace-pre-line wrap-break-word text-slate-900">{{ satu.isi }}</p>
                    <p class="mt-1 text-sm text-slate-600">Pukul {{ satu.jam }}</p>
                </li>
            </ul>

            <button type="button" class="tombol tombol-utama mt-6 w-full text-lg" @click="mengerti">Mengerti</button>
        </KartuPopup>

        <PulihkanRuang
            v-if="pulihkanTerbuka && modePulihkan"
            :sesi="sesi"
            :mode="modePulihkan"
            :pengawas="sesi.pengawas"
            :sudah-mulai="sudahMulai"
            @tutup="sesudahPulihkan"
        />

        <p
            v-if="catatanGagal"
            class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
        >
            {{ catatanGagal }}
        </p>

        <!-- Kartu sesi selalu paling atas: ujian, mapel, ruang, jam, token
             kalau sudah terbit, lalu tiga langkah kerja pengawas. Menggantikan
             bagian Token terpisah, pilihan pemilik produk 20 November 2026. -->
        <section class="kartu" :class="{ 'mx-auto max-w-2xl': perluDaftarHadir }" aria-label="Sesi ujian">
            <div class="gap-6 sm:flex sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p v-if="sesi.ujian" class="text-sm text-slate-600">{{ sesi.ujian }}</p>
                    <p class="text-xl font-bold text-merek-800">{{ namaMapel || sesi.ruangan }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ sesi.ruangan }} · {{ sesi.mulai }}&nbsp;-&nbsp;{{ sesi.selesai }}</p>
                </div>

                <!-- Huruf Inter dengan angka sama lebar, bukan mono. Mono
                     terlalu lebar dan angka terakhirnya terpotong di HP. -->
                <div
                    v-if="token"
                    class="mt-4 flex flex-wrap items-end justify-between gap-x-3 gap-y-2 rounded-xl bg-merek-50 px-4 py-3 sm:mt-0 sm:shrink-0"
                >
                    <div>
                        <p class="text-sm font-semibold text-merek-800">Token</p>
                        <p class="text-4xl leading-tight font-bold tracking-[0.08em] tabular-nums">{{ token }}</p>
                    </div>
                    <button type="button" class="tombol tombol-sekunder tombol-kecil px-3.5" @click="layarToken.showModal()">
                        <Ikon nama="perbesar" kelas="h-5 w-5" />
                        Perbesar
                    </button>
                </div>

                <div
                    v-else-if="status === 'ditutup'"
                    class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-100 px-4 py-3 sm:mt-0 sm:shrink-0"
                >
                    <p class="text-base font-semibold">Sesi sudah ditutup</p>
                    <button v-if="bisaBukaLagi && modePulihkan" type="button" class="tombol tombol-utama tombol-kecil" @click="pulihkanTerbuka = true">
                        Pulihkan ruang
                    </button>
                    <p v-else-if="bisaBukaLagi" class="text-sm text-slate-600">Jam ujian sudah selesai. Pakai jadwal susulan.</p>
                </div>

                <!-- Token muncul sendiri begitu ruangnya terbuka, karena tanya
                     berkala membaca status dan token lewat penanda. -->
                <div
                    v-else-if="! pakaiPengawas && status === 'terjadwal'"
                    class="mt-4 rounded-xl bg-merek-50 px-4 py-3 sm:mt-0 sm:shrink-0"
                >
                    <p class="text-base font-semibold text-merek-800">Terbuka sendiri pukul {{ bukaMulai.jam }}</p>
                </div>
            </div>

            <ol class="mt-4 grid grid-cols-3 gap-2 border-t border-slate-200 pt-3 sm:max-w-md" aria-label="Langkah">
                <li v-for="(kata, i) in LANGKAH" :key="kata" class="flex flex-col items-start gap-1.5" :aria-current="langkahKe === i + 1 ? 'step' : undefined">
                    <span
                        class="flex size-7 items-center justify-center rounded-full text-sm font-bold"
                        :class="langkahKe > i + 1
                            ? 'bg-emerald-600 text-white'
                            : langkahKe === i + 1 ? 'bg-merek-700 text-white' : 'border-2 border-slate-300 text-slate-600'"
                    >
                        <Ikon v-if="langkahKe > i + 1" nama="centang" kelas="h-4 w-4" />
                        <template v-else>{{ i + 1 }}</template>
                    </span>
                    <span class="text-sm leading-tight" :class="langkahKe === i + 1 ? 'font-semibold text-merek-800' : 'text-slate-600'">
                        {{ kata }}
                        <span v-if="langkahKe > i + 1" class="sr-only">, selesai</span>
                    </span>
                </li>
            </ol>
        </section>

        <section v-if="perluDaftarHadir" class="mx-auto mt-6 max-w-2xl" aria-labelledby="judul-hadir">
            <div class="flex min-h-11 items-center justify-between gap-3">
                <h2 id="judul-hadir" class="judul-kelompok">Daftar hadir</h2>
                <!-- Tautan biasa, karena tujuannya halaman cetak di luar Inertia. -->
                <a :href="alamatCetak" target="_blank" class="tombol tombol-sekunder tombol-kecil">
                    <Ikon nama="cetak" kelas="h-5 w-5" />
                    Cetak
                </a>
            </div>

            <input
                v-model="cariHadir"
                type="search"
                class="isian mt-3"
                placeholder="Cari nama"
                aria-label="Cari nama"
            >

            <!-- Lebar tombol mengikuti tulisannya, bukan dibagi dua sama rata,
                 supaya Belum dicentang tetap sebaris sampai HP 320 piksel. -->
            <div class="mt-2 flex gap-2" role="group" aria-label="Saring daftar hadir">
                <button
                    v-for="[kunci, kata, jumlah] in [[false, 'Semua', peserta.length], [true, 'Belum dicentang', belum]]"
                    :key="kata"
                    type="button"
                    class="tombol tombol-kecil flex-auto justify-between gap-3 px-3 whitespace-nowrap"
                    :class="hanyaBelum === kunci ? 'tombol-utama' : 'tombol-sekunder'"
                    :aria-pressed="hanyaBelum === kunci"
                    @click="hanyaBelum = kunci"
                >
                    {{ kata }}
                    <span class="font-bold tabular-nums">{{ jumlah }}</span>
                </button>
            </div>

            <p v-if="memuat" class="mt-4 text-base text-slate-600">Memuat daftar siswa.</p>

            <!-- Di ruang gabungan tiap mapel punya Centang semua sendiri, jadi
                 baris seisi ruang disembunyikan supaya tombolnya tidak dobel.
                 Selama mencari Centang semua disembunyikan, supaya tidak ikut
                 mencentang siswa yang tidak terlihat. -->
            <div v-else-if="peserta.length > 0 && kelompokHadir.length === 1 && ! cariHadir.trim()" class="mt-3 flex min-h-11 items-center justify-end">
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="alihSemua">
                    {{ semuaHadir ? 'Hapus semua centang' : 'Centang semua' }}
                </button>
            </div>

            <template v-if="! memuat">
                <p v-if="peserta.length > 0 && kelompokTampil.length === 0" class="mt-4 text-base text-slate-600">
                    {{ cariHadir.trim() ? 'Tidak ada siswa yang cocok.' : 'Semua siswa sudah dicentang.' }}
                </p>

                <div v-for="kelompok in kelompokTampil" :key="kelompok.mapel" class="mt-2">
                    <div v-if="kelompokHadir.length > 1" class="mt-6 flex min-h-11 items-center justify-between gap-3">
                        <h3 class="min-w-0 text-base font-semibold">
                            {{ kelompok.mapel }}
                            <span class="font-medium whitespace-nowrap text-slate-600 tabular-nums">{{ hadirDi(kelompok) }} dari {{ kelompok.peserta.length }}</span>
                        </h3>
                        <button v-if="! cariHadir.trim()" type="button" class="tombol tombol-sekunder tombol-kecil shrink-0" @click="alihKelompok(kelompok)">
                            {{ hadirDi(kelompok) === kelompok.peserta.length ? 'Hapus centang' : 'Centang semua' }}
                        </button>
                    </div>

                    <!-- Tiap siswa satu kartu terpisah, sama dengan daftar sesudah
                         dibuka. Bernomor dan tanpa username, karena username tidak
                         dipakai saat mencentang. Kelas hanya di ruang gabungan. -->
                    <ul class="mt-2 space-y-1.5">
                        <li v-for="orang in kelompok.tampil" :key="orang.id">
                            <label
                                class="flex min-h-12 cursor-pointer items-center gap-3 rounded-2xl border-2 py-1.5 pr-4 pl-2.5"
                                :class="hadir.includes(orang.id) ? 'border-merek-200 bg-merek-50' : 'border-slate-200/80 bg-white'"
                            >
                                <span class="w-6 shrink-0 text-right text-sm text-slate-600 tabular-nums">{{ nomor.get(orang.id) }}</span>
                                <input
                                    type="checkbox"
                                    class="h-6 w-6 shrink-0 accent-merek-700"
                                    :checked="hadir.includes(orang.id)"
                                    @change="alih(orang.id)"
                                >
                                <span class="min-w-0 grow text-base font-medium wrap-break-word">{{ orang.nama }}</span>
                                <span v-if="sebutKelas" class="shrink-0 text-sm text-slate-600">{{ orang.kelas }}</span>
                            </label>
                        </li>
                    </ul>
                </div>
            </template>
        </section>

        <!-- Sesudah kartu sesi tiga bagian berjudul: Keadaan siswa, Daftar
             siswa, Akhiri ujian. Urutan DOM sama dengan urutan di HP. Mulai
             1280 piksel Keadaan siswa menempel di kolom kiri, dan Tutup sesi
             tetap di bawah daftar, jauh dari tombol penyaring. -->
        <div v-else class="mt-8 space-y-8 xl:grid xl:grid-cols-[18rem_minmax(0,1fr)] xl:items-start xl:gap-6 xl:space-y-0">
            <div class="space-y-8 xl:sticky xl:top-24">
                <section aria-labelledby="judul-keadaan">
                    <div class="flex min-h-11 items-center">
                        <h2 id="judul-keadaan" class="judul-kelompok">Keadaan siswa</h2>
                    </div>

                    <!-- Satu kartu supaya keempatnya terbaca satu kelompok
                         penyaring. Ketuk lagi untuk kembali ke semua. -->
                    <div
                        role="group"
                        aria-label="Saring menurut keadaan"
                        class="kartu mt-3 grid grid-cols-2 gap-2 p-2 md:grid-cols-4 xl:grid-cols-1"
                    >
                        <button
                            v-for="(kabar, nama) in KEADAAN"
                            :key="nama"
                            type="button"
                            class="flex min-h-13 items-center justify-between gap-2 rounded-tombol border px-3 text-left transition-colors duration-150 motion-reduce:transition-none"
                            :class="kelasSaring(nama)"
                            :aria-pressed="saring === nama"
                            @click="saring = saring === nama ? null : nama"
                        >
                            <span class="text-base leading-tight font-medium">{{ kabar.kata }}</span>
                            <span class="text-xl font-bold tabular-nums">{{ ringkasan[nama] }}</span>
                        </button>
                    </div>
                </section>
            </div>

            <div class="space-y-8">
                <section aria-labelledby="judul-siswa">
                    <div class="flex min-h-11 items-center justify-between gap-3">
                        <h2 id="judul-siswa" class="judul-kelompok">
                            {{ saring ? KEADAAN[saring].kata : 'Daftar siswa' }}
                            <span class="font-medium text-slate-600 tabular-nums">{{ tampil.length }}</span>
                        </h2>
                        <button v-if="saring" type="button" class="tombol tombol-sekunder tombol-kecil" @click="saring = null">Tampilkan semua</button>
                    </div>

                    <input
                        v-model="cariSiswa"
                        type="search"
                        class="isian mt-3"
                        placeholder="Cari nama atau username"
                        aria-label="Cari nama atau username"
                    >

                    <div
                        v-if="namaDitandai"
                        class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3"
                        role="status"
                    >
                        <p class="flex min-w-0 items-center gap-2 text-base font-semibold text-red-800">
                            <Ikon nama="peringatan" kelas="h-5 w-5 shrink-0" />
                            {{ namaDitandai }} baru saja keluar halaman
                        </p>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="ditandai = new Set(); hentikanBunyi()">Sudah dilihat</button>
                    </div>

                    <p v-if="memuat" class="mt-3 text-base text-slate-600">Memuat daftar siswa.</p>

                    <p v-else-if="tampil.length === 0" class="mt-3 text-base text-slate-600">
                        {{ cariSiswa.trim()
                            ? 'Tidak ada siswa yang cocok.'
                            : saring ? 'Tidak ada siswa ' + KEADAAN[saring].kata.toLowerCase() + '.' : 'Tidak ada siswa.' }}
                    </p>

                    <template v-else-if="pilahTampil">
                        <div v-for="kelompok in pilahTampil" :key="kelompok.mapel" class="mt-5">
                            <h3 class="text-base font-semibold">
                                {{ kelompok.mapel }}
                                <span class="font-medium text-slate-600">· {{ kelompok.jumlah }} siswa</span>
                            </h3>
                            <p class="mt-0.5 flex flex-wrap gap-x-3 text-sm text-slate-600">
                                <span
                                    v-for="[jumlah, kata, merah] in kelompok.angka"
                                    :key="kata"
                                    class="whitespace-nowrap"
                                    :class="merah ? 'font-semibold text-red-700' : ''"
                                >
                                    {{ jumlah }} {{ kata }}
                                </span>
                            </p>

                            <ul class="mt-2 space-y-2 @container">
                                <KepalaDaftarPeserta />
                                <BarisPeserta
                                    v-for="orang in kelompok.peserta"
                                    :key="orang.id"
                                    :orang="orang"
                                    :nomor="nomor.get(orang.id)"
                                    :alasan="alasanBukaKembali"
                                    @berubah="segarkan"
                                />
                            </ul>
                        </div>
                    </template>

                    <ul v-else class="mt-3 space-y-2 @container">
                        <KepalaDaftarPeserta />
                        <BarisPeserta
                            v-for="orang in tampil"
                            :key="orang.id"
                            :orang="orang"
                            :nomor="nomor.get(orang.id)"
                            :alasan="alasanBukaKembali"
                            @berubah="segarkan"
                        />
                    </ul>
                </section>

                <section aria-labelledby="judul-akhiri">
                    <div class="flex min-h-11 items-center">
                        <h2 id="judul-akhiri" class="judul-kelompok">Akhiri ujian</h2>
                    </div>

                    <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                        <!-- Tautan biasa, karena tujuannya halaman cetak di luar Inertia. -->
                        <a :href="alamatCetak" target="_blank" class="tombol tombol-sekunder">
                            <Ikon nama="cetak" kelas="h-5 w-5" />
                            Cetak daftar hadir
                        </a>
                        <button
                            v-if="status === 'berjalan'"
                            type="button"
                            class="tombol tombol-bahaya"
                            :disabled="belumBisaDitutup"
                            @click="tutupSesi"
                        >
                            Tutup sesi
                        </button>
                    </div>
                    <p v-if="status === 'berjalan' && belumBisaDitutup" class="mt-2 text-sm text-slate-600">
                        Bisa ditutup mulai {{ tutupMulai.jam }}
                    </p>
                </section>
            </div>
        </div>

        <dialog
            v-if="token"
            ref="layarToken"
            class="m-0 h-full max-h-none w-full max-w-none bg-white p-0"
            aria-labelledby="judul-token-penuh"
        >
            <div class="flex h-full flex-col px-4 py-6 sm:px-6">
                <div class="flex grow flex-col items-center justify-center text-center">
                    <h2 id="judul-token-penuh" class="text-lg font-semibold text-slate-600">Token {{ sesi.ruangan }}</h2>
                    <p class="mt-4 flex flex-wrap justify-center gap-x-[0.4em] gap-y-2 text-[7.5rem] leading-none font-bold tracking-[0.04em] tabular-nums sm:text-[10rem]">
                        <span class="sr-only">{{ token }}</span>
                        <span aria-hidden="true">{{ token.slice(0, 3) }}</span>
                        <span aria-hidden="true">{{ token.slice(3) }}</span>
                    </p>
                    <p class="mt-6 text-base text-slate-600">Berlaku untuk seluruh ruangan sampai {{ sesi.selesai }}</p>
                </div>

                <button type="button" class="tombol tombol-sekunder w-full sm:mx-auto sm:w-auto" @click="layarToken.close()">
                    Kembali ke papan pantau
                </button>
            </div>
        </dialog>

        <!-- Hitungan hadir, batangnya, dan Buka sesi jadi satu bilah, pilihan
             pemilik produk 20 November 2026. Sejajar dengan daftar hadir yang
             max-w-2xl di tengah, kalau tidak tombolnya terlempar jauh ke kiri
             di laptop. -->
        <template v-if="perluDaftarHadir" #kaki>
            <div class="mx-auto flex max-w-2xl items-center gap-4 sm:gap-6">
                <div class="min-w-0 grow">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                        <p class="text-base text-slate-600">
                            <span class="text-2xl font-bold text-merek-800 tabular-nums">{{ jumlahHadir }}</span>
                            dari {{ peserta.length }} hadir
                        </p>
                        <p v-if="belum > 0" class="text-sm text-slate-600 tabular-nums">{{ belum }} belum</p>
                    </div>
                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-200" aria-hidden="true">
                        <div class="h-full rounded-full bg-merek-700 transition-[width]" :style="{ width: persenHadir + '%' }" />
                    </div>
                </div>
                <div class="shrink-0">
                    <button
                        type="button"
                        class="tombol tombol-utama"
                        :disabled="memuat || sedangMembuka || jumlahHadir === 0 || belumWaktunya"
                        @click="bukaSesi"
                    >
                        Buka sesi
                    </button>
                    <p v-if="belumWaktunya" class="mt-1 max-w-32 text-center text-sm text-slate-600 sm:max-w-none">Bisa dibuka mulai {{ bukaMulai.jam }}</p>
                </div>
            </div>
        </template>
    </Utama>
</template>
