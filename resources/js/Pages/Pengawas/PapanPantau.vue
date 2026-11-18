<script setup>
import { Link, router, usePage } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import AlarmWajib from '../../Komponen/AlarmWajib.vue'
import BarisPeserta, { KEADAAN } from '../../Komponen/BarisPeserta.vue'
import Ikon from '../../Komponen/Ikon.vue'
import KepalaDaftarPeserta from '../../Komponen/KepalaDaftarPeserta.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { bunyikan, hentikanBunyi, siapkanBunyi } from '../../bunyi.js'
import { kelompokkanHadir } from '../../hadir.js'
import { catatanKeluar, JEDA_PANTAU_DETIK, keluarBaru, perluSegarPenuh } from '../../keluarHalaman.js'
import { notifikasiDidukung, nyalakanNotifikasi } from '../../notifikasi.js'
import { segarBerkala } from '../../segar.js'
import { tanya } from '../../tanya.js'
import { ambil } from '../../ujian/kirim.js'

const props = defineProps({
    sesi: { type: Object, required: true },
    // Operator boleh membuka lagi ruang yang sudah ditutup.
    bisaBukaLagi: { type: Boolean, default: false },
    alasanBukaKembali: { type: Array, required: true },
    // Kosong kalau kunci notifikasi belum diisi di .env server.
    kunciNotifikasi: { type: String, default: null },
})

const peserta = ref([])
const ringkasan = ref({ terputus: 0, belum_masuk: 0, mengerjakan: 0, selesai: 0 })

// Ikut penyegaran berkala, karena operator bisa membuka atau menutup ruang
// ini dari kantor selagi halaman pengawas terbuka. Ikut props juga sesudah
// tombol di halaman ini ditekan.
const token = ref(props.sesi.token)
const status = ref(props.sesi.status)

watch(() => props.sesi, (baru) => {
    token.value = baru.token
    status.value = baru.status
})

const memuat = ref(true)
const catatanGagal = ref('')

// Mulai kosong sejak 16 November 2026, keputusan pemilik produk, supaya
// pengawas melihat sendiri tiap siswa yang duduk di ruangan. Peserta yang
// ditambah operator di tengah penyegaran ikut belum dicentang.
const hadir = ref([])
const sedangMembuka = ref(false)

const perluDaftarHadir = computed(() => ! token.value && status.value === 'terjadwal')
// Dihitung dari peserta, supaya siswa yang dikeluarkan operator tidak ikut.
const jumlahHadir = computed(() => peserta.value.filter((satu) => hadir.value.includes(satu.id)).length)
const persenHadir = computed(() => (peserta.value.length ? Math.round(jumlahHadir.value / peserta.value.length * 100) : 0))

const jadwal = computed(() => props.sesi.mulai + ' sampai ' + props.sesi.selesai)
const alamatCetak = computed(() => '/pengawas/sesi/' + props.sesi.id + '/daftar-hadir')

// Angka ringkasan sekaligus penyaring, supaya pengawas langsung sampai ke
// siswa yang terputus tanpa menyisir seluruh daftar. Ketuk lagi untuk
// kembali ke semua.
const saring = ref(null)
const tampil = computed(() => (saring.value
    ? peserta.value.filter((orang) => orang.keadaan === saring.value)
    : peserta.value))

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
    if (peristiwa.data?.jenis === 'keluar' && peristiwa.data.sesi === props.sesi.id) {
        segarkan()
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

async function denyutPantau() {
    putaranKe += 1

    const ringkas = await ambil('/api/pengawas/sesi/' + props.sesi.id + '/pantau?ringkas=1')

    if (perluSegarPenuh(putaranKe, ringkas.berhasil ? ringkas.isi.penanda : null, penandaLama)) {
        await segarkan()
    }
}

async function segarkan() {
    const hasil = await ambil('/api/pengawas/sesi/' + props.sesi.id + '/pantau')

    memuat.value = false

    // Pengawas dari link ditolak begitu linknya diganti operator atau jam
    // tugasnya lewat. Itu bukan soal jaringan, jadi kalimatnya dibedakan.
    if (! hasil.berhasil) {
        catatanGagal.value = hasil.status === 403
            ? 'Link Anda sudah tidak berlaku. Minta link baru ke operator.'
            : 'Belum tersambung. Periksa jaringan.'

        return
    }

    catatanGagal.value = ''
    penandaLama = hasil.isi.penanda
    catatKeluarBaru(hasil.isi.peserta)
    peserta.value = hasil.isi.peserta
    ringkasan.value = hasil.isi.ringkasan
    token.value = hasil.isi.sesi.token
    status.value = hasil.isi.sesi.status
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
const sebutKelas = computed(() => new Set(peserta.value.map((orang) => orang.kelas)).size > 1)

const hadirDi = (kelompok) => kelompok.peserta.filter((orang) => hadir.value.includes(orang.id)).length

function alihKelompok(kelompok) {
    const ids = kelompok.peserta.map((orang) => orang.id)
    const lain = hadir.value.filter((id) => ! ids.includes(id))

    hadir.value = hadirDi(kelompok) === ids.length ? lain : [...lain, ...ids]
}

// Token baru terbit sesudah daftar hadir disimpan. Token bisa dipotret lalu
// dikirim ke teman di rumah, jadi yang tidak dicentang ditolak walaupun
// tahu tokennya. Server tetap menerima yang tidak hadir.
async function bukaSesi() {
    const tidakHadir = peserta.value.filter((orang) => ! hadir.value.includes(orang.id)).map((orang) => orang.id)

    if (tidakHadir.length > 0
        && ! await tanya(tidakHadir.length + ' siswa belum dicentang dan tidak bisa masuk. Buka sesi?', { tombol: 'Buka sesi' })) {
        return
    }

    router.post('/pengawas/sesi/' + props.sesi.id + '/buka', { tidak_hadir: tidakHadir }, {
        preserveScroll: true,
        onStart: () => (sedangMembuka.value = true),
        onFinish: () => (sedangMembuka.value = false),
        onSuccess: segarkan,
    })
}

// Daftar hadir yang lama tetap dipakai, jadi siswa yang tidak dicentang
// tetap tidak bisa masuk lewat token baru.
async function bukaLagi() {
    if (await tanya('Buka lagi ' + props.sesi.ruangan + '? Token baru terbit dan siswa yang hadir bisa masuk lagi.', { tombol: 'Buka lagi' })) {
        router.post('/pengawas/sesi/' + props.sesi.id + '/buka', {}, { preserveScroll: true, onSuccess: segarkan })
    }
}

async function tutupSesi() {
    // Siswa yang waktunya habis dan ikut dikumpulkan sudah disebut pesan
    // hijau sesudahnya, jadi tidak diulang di sini.
    if (await tanya('Tutup sesi ini? Siswa tidak bisa masuk lagi.', { tombol: 'Tutup sesi', bahaya: true })) {
        router.post('/pengawas/sesi/' + props.sesi.id + '/tutup')
    }
}

// Layar HP pengawas ditahan menyala, karena papan yang tersembunyi tidak
// menyegar dan tidak bisa berbunyi. Hanya jalan lewat https, dan browser
// melepasnya sendiri setiap halaman tersembunyi. Sama dengan layar ujian.
let penahanLayar = null

async function tahanLayar() {
    if (! navigator.wakeLock || document.visibilityState !== 'visible') {
        return
    }

    try {
        penahanLayar = await navigator.wakeLock.request('screen')
    } catch {
        // Ditolak, misalnya baterai hemat daya. Papan tetap jalan.
    }
}

onMounted(() => {
    segarkan()
    hentikan = segarBerkala(denyutPantau, JEDA_PANTAU_DETIK)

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
    hentikanBunyi()
    document.removeEventListener('visibilitychange', tahanLayar)
    document.removeEventListener('visibilitychange', periksaIzin)
    navigator.serviceWorker?.removeEventListener('message', saatKabarPush)
    penahanLayar?.release().catch(() => {})
})
</script>

<template>
    <!-- Pengawas dari link tanpa celah aksi. Ia tidak punya menu, jadi di HP
         celah itu tetap di bilah atas yang menempel dan dulu membuatnya
         setinggi 140 piksel. Cetak daftar hadir pindah ke kartu token. -->
    <Utama :judul="sesi.nama" :keterangan="sesi.ruangan + ' · ' + jadwal" lebar="max-w-7xl">
        <template v-if="! dariLink" #aksi>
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

        <p
            v-if="catatanGagal"
            class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
        >
            {{ catatanGagal }}
        </p>

        <section v-if="perluDaftarHadir" class="mx-auto max-w-2xl" aria-labelledby="judul-hadir">
            <div class="flex min-h-11 items-center justify-between gap-3">
                <h2 id="judul-hadir" class="judul-kelompok">Daftar hadir</h2>
                <!-- Tautan biasa, karena tujuannya halaman cetak di luar Inertia. -->
                <a :href="alamatCetak" target="_blank" class="tombol tombol-sekunder tombol-kecil">
                    <Ikon nama="cetak" kelas="h-5 w-5" />
                    Cetak
                </a>
            </div>

            <!-- Ruang dan jam tidak diulang di sini, sudah di bilah atas. -->
            <div class="kartu mt-3">
                <p class="text-base">
                    <span class="text-2xl font-bold text-merek-800 tabular-nums">{{ jumlahHadir }}</span>
                    <span class="text-slate-600"> dari {{ peserta.length }} hadir</span>
                </p>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-merek-700 transition-[width]" :style="{ width: persenHadir + '%' }" />
                </div>
                <p class="mt-3 text-sm text-slate-600">Centang siswa yang ada di ruangan. Token terbit sesudah ini.</p>
            </div>

            <p v-if="memuat" class="mt-4 text-base text-slate-600">Memuat daftar siswa.</p>

            <!-- Di ruang gabungan tiap mapel punya Centang semua sendiri, jadi
                 baris seisi ruang disembunyikan supaya tombolnya tidak dobel. -->
            <div v-else-if="peserta.length > 0 && kelompokHadir.length === 1" class="mt-4 flex min-h-11 items-center justify-between gap-3">
                <p class="text-base font-semibold">
                    Siswa <span class="font-medium text-slate-600 tabular-nums">{{ peserta.length }}</span>
                </p>
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="alihSemua">
                    {{ semuaHadir ? 'Hapus semua centang' : 'Centang semua' }}
                </button>
            </div>

            <template v-if="! memuat">
                <div v-for="kelompok in kelompokHadir" :key="kelompok.mapel" class="mt-2">
                    <div v-if="kelompokHadir.length > 1" class="mt-6 flex min-h-11 items-center justify-between gap-3">
                        <h3 class="min-w-0 text-base font-semibold">
                            {{ kelompok.mapel }}
                            <span class="font-medium whitespace-nowrap text-slate-600 tabular-nums">{{ hadirDi(kelompok) }} dari {{ kelompok.peserta.length }}</span>
                        </h3>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil shrink-0" @click="alihKelompok(kelompok)">
                            {{ hadirDi(kelompok) === kelompok.peserta.length ? 'Hapus centang' : 'Centang semua' }}
                        </button>
                    </div>

                    <!-- Tiap siswa satu kartu terpisah, sama dengan daftar sesudah dibuka. -->
                    <ul class="mt-2 space-y-2">
                        <li v-for="orang in kelompok.peserta" :key="orang.id">
                            <label
                                class="flex min-h-14 cursor-pointer items-center gap-3 rounded-2xl border-2 px-4 py-2"
                                :class="hadir.includes(orang.id) ? 'border-merek-200 bg-merek-50' : 'border-slate-200/80 bg-white'"
                            >
                                <input
                                    type="checkbox"
                                    class="h-6 w-6 shrink-0 accent-merek-700"
                                    :checked="hadir.includes(orang.id)"
                                    @change="alih(orang.id)"
                                >
                                <span class="min-w-0 grow">
                                    <span class="block truncate text-base font-medium">{{ orang.nama }}</span>
                                    <span v-if="sebutKelas" class="block truncate text-sm text-slate-600">{{ orang.kelas }}</span>
                                </span>
                                <span class="shrink-0 text-sm text-slate-600">{{ orang.identitas }}</span>
                            </label>
                        </li>
                    </ul>
                </div>
            </template>
        </section>

        <!-- Empat bagian berjudul, pilihan pemilik produk 9 Oktober 2026:
             Token, Keadaan siswa, Daftar siswa, Akhiri ujian. Urutan DOM sama
             dengan urutan di HP. Mulai 1280 piksel dua bagian pertama
             menempel di kolom kiri, dan Tutup sesi tetap di bawah daftar,
             jauh dari tombol penyaring. -->
        <div v-else class="space-y-8 xl:grid xl:grid-cols-[18rem_minmax(0,1fr)] xl:items-start xl:gap-6 xl:space-y-0">
            <div class="space-y-8 xl:sticky xl:top-24">
                <section v-if="token" aria-labelledby="judul-token">
                    <div class="flex min-h-11 items-center justify-between gap-3">
                        <h2 id="judul-token" class="judul-kelompok">Token</h2>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil px-3.5" @click="layarToken.showModal()">
                            <Ikon nama="perbesar" kelas="h-5 w-5" />
                            Perbesar
                        </button>
                    </div>

                    <div class="kartu mt-3">
                        <!-- Huruf Inter dengan angka sama lebar, bukan mono. Mono
                             selebar 330 piksel dan angka terakhirnya terpotong di HP. -->
                        <p class="text-5xl font-bold tracking-[0.08em] tabular-nums">{{ token }}</p>
                        <p class="mt-2 text-sm text-slate-600">{{ sesi.ruangan }}</p>
                        <p class="text-sm text-slate-600">{{ sesi.jam_mulai }} sampai {{ sesi.selesai }}</p>
                    </div>
                </section>

                <Kosong v-else judul="Sesi sudah ditutup" ikon="sesi">
                    <template v-if="bisaBukaLagi" #aksi>
                        <button type="button" class="tombol tombol-utama tombol-kecil" @click="bukaLagi">Buka lagi</button>
                    </template>
                </Kosong>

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
                        {{ saring ? 'Tidak ada siswa ' + KEADAAN[saring].kata.toLowerCase() + '.' : 'Tidak ada siswa.' }}
                    </p>

                    <ul v-else class="mt-3 space-y-2 @container">
                        <KepalaDaftarPeserta />
                        <BarisPeserta
                            v-for="orang in tampil"
                            :key="orang.id"
                            :orang="orang"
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
                        <button v-if="status === 'berjalan'" type="button" class="tombol tombol-bahaya" @click="tutupSesi">
                            Tutup sesi
                        </button>
                    </div>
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

        <!-- Sejajar dengan daftar hadir yang max-w-2xl di tengah, bukan selebar
             halaman, kalau tidak tombolnya terlempar jauh ke kiri di laptop. -->
        <template v-if="perluDaftarHadir" #kaki>
            <div class="mx-auto max-w-2xl">
                <button
                    type="button"
                    class="tombol tombol-utama w-full sm:w-auto"
                    :disabled="memuat || sedangMembuka || jumlahHadir === 0"
                    @click="bukaSesi"
                >
                    Buka sesi · {{ jumlahHadir }} dari {{ peserta.length }} hadir
                </button>
            </div>
        </template>
    </Utama>
</template>
