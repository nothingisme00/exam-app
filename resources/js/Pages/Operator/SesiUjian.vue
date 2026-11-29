<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import KartuPopup from '../../Komponen/KartuPopup.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import LinkBersama from '../../Komponen/LinkBersama.vue'
import Utama from '../../Layouts/Utama.vue'
import { jumlahTanpaPengawas, lamaWaktu, susunJadwalHari, ujianDiSesi } from '../../jadwal.js'
import { tanya } from '../../tanya.js'

const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    daftar: { type: Array, required: true },
    hariIni: { type: String, required: true },
    linkBersama: { type: String, default: null },
    pakaiPengawas: { type: Boolean, default: true },
})

const terbuka = ref(false)
const cari = ref('')
const tanpaPengawas = ref(false)

// Dikelompokkan per hari lalu per sesi, keputusan pemilik produk 27 November
// 2026, karena satu hari bisa puluhan ruang dan dulu tiap baris mengulang
// sesi, jam, dan mapel yang sama.
const hari = computed(() => susunJadwalHari(props.daftar, { cari: cari.value, tanpaPengawas: tanpaPengawas.value }))
const kosongPengawas = computed(() => jumlahTanpaPengawas(props.daftar))
const menyaring = computed(() => cari.value.trim() !== '' || tanpaPengawas.value)

// Angka kolom kanan dari yang sedang tampil, jadi ikut cari dan penyaring.
// Ruang dan siswa dihitung sekali walaupun muncul di beberapa hari.
const ringkasan = computed(() => [
    ['Hari', hari.value.length],
    ['Ruang', new Set(hari.value.flatMap((satu) => satu.namaRuang)).size],
    ['Siswa', new Set(hari.value.flatMap((satu) => satu.idSiswa)).size],
])

// Kolom Kelas, Ruang, Siswa, Pengawas, Keadaan begitu kartu sesinya 768
// piksel, bukan layarnya, karena di 1024 dengan bilah samping terbuka
// kartunya lebih sempit. Dipakai kepala kolom dan tiap baris. Ditulis utuh
// supaya Tailwind menemukannya.
const kolomBaris = computed(() => (props.pakaiPengawas
    ? '@3xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_3.5rem_minmax(0,11.5rem)_9rem]'
    : '@3xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_3.5rem_9rem]'))

// Satu kartu per hari dan semuanya mulai terlipat, termasuk hari ini,
// keputusan pemilik produk 29 November 2026. Selama mencari atau menyaring
// hari yang cocok terbuka sendiri, dan pilihan lipatnya dimulai lagi supaya
// ruang yang cocok tidak tersembunyi. Tidak diingat antarhalaman.
const lipat = ref({})

// Baris mapel di tabel jenjang, mulai terlipat dengan aturan yang sama,
// keputusan pemilik produk 29 November 2026. Kunci sesinya sudah memuat
// jenjang dan jam mulai.
const lipatMapel = ref({})

watch([cari, tanpaPengawas], () => {
    lipat.value = {}
    lipatMapel.value = {}
})

const hariDibuka = (satu) => lipat.value[satu.tanggal] ?? menyaring.value

function alih(satu) {
    lipat.value[satu.tanggal] = ! hariDibuka(satu)
}

const kunciMapel = (sesi, ujian) => sesi.kunci + '|' + (ujian.mapel ?? '')
const mapelDibuka = (sesi, ujian) => lipatMapel.value[kunciMapel(sesi, ujian)] ?? menyaring.value

function alihMapel(sesi, ujian) {
    lipatMapel.value[kunciMapel(sesi, ujian)] = ! mapelDibuka(sesi, ujian)
}

// Sel sesi dan Batalkan merentang semua baris sesinya mulai lebar 768: satu
// baris per mapel ditambah daftar ruang yang sedang terbuka, jadi daftar ruang
// duduk tepat di bawah mapelnya.
const rentangSesi = (sesi) => ({
    gridRowEnd: 'span ' + (sesi.ujian.length + sesi.ujian.filter((ujian) => mapelDibuka(sesi, ujian)).length),
})

const lewat = (satu) => satu.tanggal < props.hariIni
const angka = (nilai) => nilai.toLocaleString('id-ID')

// Kartu hari yang terlipat menulis jam mulai tiap sesinya kalau lebih dari
// satu, misalnya 07:30 dan 10:15.
function daftarJam(satu) {
    const jam = satu.sesi.map((sesi) => sesi.jam.split(' - ')[0])

    return jam.length > 1 ? jam.slice(0, -1).join(', ') + ' dan ' + jam.at(-1) : jam[0]
}

// Sesi yang semua ruangnya ditutup tidak ditawari Batalkan. Alasan tolak
// lainnya, misalnya ruang yang sedang berjalan, ditulis server sebagai pesan
// kuning.
const bolehBatal = (sesi) => sesi.ruang.some((jadwal) => jadwal.status !== 'ditutup' && jadwal.paket.length)

// "2 mapel paralel" di sel sesi, tanpa menghitung ruang yang belum ada siswanya.
const jumlahMapel = (sesi) => sesi.ujian.filter((ujian) => ujian.mapel).length

// Mapel yang diujikan bersamaan, misalnya Agama Islam dan Agama Kristen,
// mendapat satu warna titik per hari dari `warna` di susunJadwalHari, dipakai
// kepala kartu, keterangan warna tabel, baris mapel, dan tulisan Bersama.
// Keputusan pemilik produk 29 November 2026. Empat warna pertama sama dengan
// warna sesi di Jadwalkan ujian, tanpa hijau dan merah, dan nama mapelnya
// selalu tertulis. Mapel yang tidak paralel tanpa titik.
const TITIK = ['bg-merek-700', 'bg-orange-500', 'bg-cyan-600', 'bg-slate-500', 'bg-violet-600', 'bg-pink-500']

const titikMapel = (satu, mapel) => (mapel in satu.warna ? TITIK[satu.warna[mapel] % TITIK.length] : null)

// Nama jadwal tidak ditanyakan, server menulisnya dari ruang dan jam.
// Pengawas juga tidak dipilih di sini. Ia dipasang lewat link pengawas di
// halaman rinci jadwal, karena pengawas bisa orang luar yang tidak punya akun.
const isian = useForm({
    ruangan: '',
    jadwal_mulai: '',
    jadwal_selesai: '',
})

const LENCANA = {
    terjadwal: { warna: 'netral', kata: 'Terjadwal' },
    berjalan: { warna: 'hijau', kata: 'Sedang berjalan' },
    // Jeda sejam sesudah jam selesai sebelum ruang ditutup sendiri.
    waktu_habis: { warna: 'kuning', kata: 'Waktu habis' },
    ditutup: { warna: 'biru', kata: 'Ditutup' },
}

const lencana = (jadwal) => LENCANA[jadwal.waktu_habis ? 'waktu_habis' : jadwal.status]

function simpan() {
    isian.post('/operator/sesi')
}

// Batalkan ujian yang terlanjur dijadwalkan, di semua ruangnya sekaligus.
// Keputusan pemilik produk 27 November 2026. Kelompok yang berisi lebih dari
// satu paket, misalnya Agama Islam dan Agama Kristen di ruang yang sama,
// menanyakan paket mana dulu. Dari tabel jenjang hanya paket jenjang itu.
const pilihBatal = ref(null)

function mulaiBatal(sesi, tingkat) {
    const ujian = ujianDiSesi(props.daftar, sesi, tingkat)

    if (ujian.length === 1) {
        batalkan(sesi, ujian[0])
    } else {
        pilihBatal.value = { sesi, ujian }
    }
}

async function batalkan(sesi, ujian) {
    // Kartu pilihan ditutup dulu supaya tidak ada dua kartu bertumpuk.
    pilihBatal.value = null

    const isi = 'Batalkan ' + ujian.nama + ' jam ' + sesi.jam + '? '
        + angka(ujian.siswa) + ' siswa keluar dari ' + angka(ujian.ruang) + ' ruang. Ruang yang jadi kosong ikut dihapus.'

    if (await tanya(isi, { tombol: 'Batalkan ujian', batal: 'Kembali', bahaya: true })) {
        router.post('/operator/sesi/batalkan', { paket_id: ujian.id, jadwal_mulai: sesi.mulai }, { preserveScroll: true })
    }
}
</script>

<template>
    <!-- Selebar layar dengan kolom kanan, keputusan pemilik produk 29 November
         2026, karena di monitor 1920 separuh layar dulu kosong. -->
    <Utama judul="Jadwal ujian" lebar="max-w-none">
        <!-- Jalur kedua di samping jalur utama. Jadwal susulan untuk ruang
             campuran dan ujian susulan, yang pesertanya dipilih sendiri. Di HP
             tulisannya dipendekkan supaya sebaris dengan Jadwalkan ujian. -->
        <template v-if="tahunAjaran" #aksi>
            <button v-if="! terbuka" type="button" class="tombol tombol-sekunder tombol-kecil" title="Jadwal susulan" @click="terbuka = true">
                <span class="sm:hidden">Susulan</span>
                <span class="max-sm:hidden">Jadwal susulan</span>
            </button>
            <Link href="/operator/sesi/jadwalkan" class="tombol tombol-utama tombol-kecil">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Jadwalkan ujian
            </Link>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <!-- Dua kolom diukur dari lebar wadah, bukan layar, supaya bilah samping
             yang terbuka ikut dihitung. Kolom kanan ditulis lebih dulu, jadi di
             bawah 1152 piksel ia duduk di atas daftar, lalu dipindah ke kolom
             kedua. Grid sengaja tanpa items-start, supaya kolom kanan setinggi
             daftar dan bagian yang menempel bisa ikut turun sampai bawah. -->
        <div v-else class="@container">
            <div class="grid gap-8 @6xl:grid-cols-[minmax(0,1fr)_18rem] @6xl:gap-x-12">
                <aside class="min-w-0 space-y-4 @6xl:col-start-2 @6xl:row-start-1" aria-label="Ringkasan dan penyaring">
                    <!-- Selalu tampil, supaya linknya bisa dikirim ke grup WA
                         pengawas sebelum minggu ujian. Tidak menempel, jadi
                         ia tergulir pergi lebih dulu. -->
                    <LinkBersama
                        v-if="pakaiPengawas"
                        :link="linkBersama"
                        keterangan="Satu link untuk semua hari. Pengawas memilih ruangnya sendiri di hari ujian."
                    />

                    <!-- Mode pengawas dimatikan di Pengaturan, 27 November 2026. -->
                    <div
                        v-else
                        class="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-xl border border-merek-200 bg-merek-50 px-4 py-3"
                    >
                        <p class="min-w-0 grow basis-48 text-base text-merek-800">Mode pengawas mati. Ruang terbuka sendiri 10 menit sebelum mulai.</p>
                        <Link href="/operator/pengaturan#pengawas" class="tombol tombol-sekunder tombol-kecil">Ubah</Link>
                    </div>

                    <div v-if="daftar.length" class="space-y-4 @6xl:sticky @6xl:top-24">
                        <section class="kartu hidden @6xl:block">
                            <h2 class="text-base font-semibold">Ringkasan</h2>
                            <dl class="mt-3 grid grid-cols-3 gap-2">
                                <div v-for="[label, nilai] in ringkasan" :key="label" class="rounded-xl bg-slate-50 px-3 py-2">
                                    <dt class="text-sm text-slate-600">{{ label }}</dt>
                                    <dd class="text-xl font-bold tabular-nums">{{ angka(nilai) }}</dd>
                                </div>
                            </dl>
                        </section>

                        <!-- Di HP kotak cari selebar layar dan penyaringnya di
                             baris berikutnya. Di kolom kanan keduanya bertumpuk. -->
                        <div class="flex flex-wrap items-center gap-2 @6xl:flex-col @6xl:items-stretch">
                            <label for="cari-ruang" class="sr-only">Cari kelas, ruang, atau mapel</label>
                            <input
                                id="cari-ruang"
                                v-model="cari"
                                type="search"
                                class="isian @xl:w-72"
                                placeholder="Cari kelas, ruang, atau mapel"
                            >
                            <!-- Pola tombol penyaring berangka SaringKeadaan. Ruang
                                 yang sudah ditutup tidak dihitung, karena tidak
                                 butuh pengawas lagi. Tanpa pengawas tidak ada yang
                                 dicari. -->
                            <button
                                v-if="pakaiPengawas"
                                type="button"
                                class="tombol tombol-kecil"
                                :class="tanpaPengawas ? 'tombol-utama' : 'tombol-sekunder'"
                                :aria-pressed="tanpaPengawas"
                                @click="tanpaPengawas = ! tanpaPengawas"
                            >
                                Belum ada pengawas
                                <span class="font-bold tabular-nums">{{ kosongPengawas }}</span>
                            </button>
                        </div>
                    </div>
                </aside>

                <div class="min-w-0 space-y-4 @6xl:col-start-1 @6xl:row-start-1">
                    <form v-if="terbuka" class="kartu space-y-4" @submit.prevent="simpan">
                        <h2 class="text-lg font-semibold">Jadwal susulan atau ruang campuran</h2>

                        <div class="grid gap-4 sm:grid-cols-3">
                            <Isian v-model="isian.ruangan" label="Ruangan" :kesalahan="isian.errors.ruangan" />

                            <Isian v-slot="{ id }" v-model="isian.jadwal_mulai" label="Mulai" :kesalahan="isian.errors.jadwal_mulai">
                                <input :id="id" v-model="isian.jadwal_mulai" type="datetime-local" class="isian mt-2">
                            </Isian>

                            <Isian v-slot="{ id }" v-model="isian.jadwal_selesai" label="Selesai" :kesalahan="isian.errors.jadwal_selesai">
                                <input :id="id" v-model="isian.jadwal_selesai" type="datetime-local" class="isian mt-2">
                            </Isian>
                        </div>

                        <div class="flex flex-col gap-2 sm:flex-row">
                            <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                                Buat lalu pilih siswa
                            </button>
                            <button type="button" class="tombol tombol-sekunder" @click="terbuka = false">Batal</button>
                        </div>
                    </form>

                    <Kosong v-if="daftar.length === 0" judul="Belum ada ujian terjadwal" ikon="sesi">
                        <template #aksi>
                            <Link href="/operator/sesi/jadwalkan" class="tombol tombol-utama">Jadwalkan ujian</Link>
                        </template>
                    </Kosong>

                    <p v-else-if="hari.length === 0" class="text-base text-slate-600">Tidak ada ruang yang cocok.</p>

                    <!-- Satu kartu per hari, semuanya mulai terlipat, keputusan
                         pemilik produk 29 November 2026. Kepala kartu yang
                         terlipat sudah menyebut jam, mapel, jumlah, dan ruang
                         tanpa pengawas, jadi hari bisa dinilai tanpa dibuka.
                         Isinya v-if supaya garis pemisah .daftar tidak dobel di
                         dasar kartu yang terlipat. -->
                    <section v-for="satu in hari" :key="satu.tanggal" class="daftar @container">
                        <h2>
                            <button
                                type="button"
                                class="flex w-full items-center gap-3 p-3 text-left transition-colors hover:bg-slate-50 @md:gap-4 @md:p-4 @3xl:px-5"
                                :aria-expanded="hariDibuka(satu)"
                                :aria-controls="'isi-' + satu.tanggal"
                                @click="alih(satu)"
                            >
                                <!-- Kalender kecil supaya hari terbaca sekilas. -->
                                <span
                                    class="flex w-14 shrink-0 flex-col items-center rounded-xl py-1.5 leading-tight"
                                    :class="lewat(satu) ? 'bg-slate-100 text-slate-600' : 'bg-merek-50 text-merek-700'"
                                    aria-hidden="true"
                                >
                                    <span class="text-sm font-semibold">{{ satu.ubin.hari }}</span>
                                    <span class="text-2xl font-bold tabular-nums">{{ satu.ubin.tanggal }}</span>
                                    <span class="text-sm">{{ satu.ubin.bulan }}</span>
                                </span>

                                <span class="min-w-0 grow">
                                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <!-- Di kartu sempit HP sedikit lebih kecil, supaya
                                             nama hari dan tanggal muat satu baris. -->
                                        <span class="text-base font-bold @md:text-lg" :class="lewat(satu) ? 'text-slate-600' : 'text-slate-900'">{{ satu.hari }}</span>
                                        <Lencana v-if="satu.tanggal === hariIni" warna="biru">Hari ini</Lencana>
                                        <Lencana v-if="satu.berjalan" warna="hijau">Sedang berjalan</Lencana>
                                        <Lencana v-else-if="satu.selesai">Selesai</Lencana>
                                    </span>

                                    <!-- Satu jam: jam dan mapelnya. Lebih dari satu:
                                         jumlah sesi dan jam mulainya. -->
                                    <span v-if="satu.sesi.length === 1" class="mt-0.5 flex flex-wrap items-center gap-x-3 text-base font-normal text-slate-800">
                                        <span class="font-semibold whitespace-nowrap">{{ satu.sesi[0].jam }}</span>
                                        <template v-if="satu.sesi[0].mapel.length > 1">
                                            <span v-for="mapel in satu.sesi[0].mapel" :key="mapel" class="inline-flex min-w-0 items-center gap-1.5 wrap-break-word">
                                                <span v-if="titikMapel(satu, mapel)" class="size-2.5 shrink-0 rounded-full" :class="titikMapel(satu, mapel)" aria-hidden="true" />
                                                {{ mapel }}
                                            </span>
                                        </template>
                                        <span v-else class="wrap-break-word">{{ satu.sesi[0].mapel[0] ?? 'Belum ada siswa' }}</span>
                                    </span>
                                    <span v-else class="mt-0.5 block text-base font-normal text-slate-800">
                                        <span class="font-semibold">{{ satu.sesi.length }} sesi</span> · {{ daftarJam(satu) }}
                                    </span>

                                    <span class="mt-0.5 block text-sm font-normal text-slate-600">
                                        <span class="whitespace-nowrap">{{ angka(satu.ruang) }} ruang</span> ·
                                        <span class="whitespace-nowrap">{{ angka(satu.siswa) }} siswa</span>
                                        <template v-if="pakaiPengawas && satu.tanpaPengawas">
                                            · <span class="font-medium whitespace-nowrap text-amber-700">{{ angka(satu.tanpaPengawas) }} belum ada pengawas</span>
                                        </template>
                                    </span>
                                </span>

                                <Ikon
                                    nama="panah"
                                    :kelas="'h-5 w-5 shrink-0 text-slate-500 transition-transform motion-reduce:transition-none' + (hariDibuka(satu) ? ' rotate-90' : '')"
                                />
                            </button>
                        </h2>

                        <div v-if="hariDibuka(satu)" :id="'isi-' + satu.tanggal">
                            <!-- Semua ruang hari itu dicetak sekaligus sebelum
                                 ujian, keputusan pemilik produk 22 November 2026.
                                 Batalkan ada di tiap baris sesi. -->
                            <div class="flex flex-wrap items-center justify-end gap-2 px-4 py-3 @3xl:px-5">
                                <a
                                    :href="'/pengawas/daftar-hadir/' + satu.tanggal"
                                    target="_blank"
                                    class="tombol tombol-sekunder tombol-kecil"
                                >
                                    <Ikon nama="cetak" kelas="h-5 w-5" />
                                    Cetak daftar hadir
                                </a>
                            </div>

                            <!-- Satu tabel per jenjang mengikuti contoh desain
                                 pemilik produk 29 November 2026, seperti jadwal
                                 UAS yang diumumkan sekolah per jenjang. -->
                            <section
                                v-for="tabel in satu.jenjang"
                                :key="tabel.nama"
                                class="border-t border-slate-200"
                                :aria-label="'Jadwal ' + tabel.nama"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-2 px-4 py-3 @3xl:px-5">
                                    <div class="min-w-0">
                                        <h3 class="text-base font-semibold">{{ tabel.nama }}</h3>
                                        <p class="text-sm text-slate-600">
                                            <span class="whitespace-nowrap">{{ angka(tabel.sesi.length) }} sesi</span> ·
                                            <span class="whitespace-nowrap">{{ tabel.jam }}</span> ·
                                            <span class="whitespace-nowrap">{{ angka(tabel.ruang) }} ruang</span> ·
                                            <span class="whitespace-nowrap">{{ angka(tabel.siswa) }} siswa</span>
                                            <template v-if="pakaiPengawas && tabel.tanpaPengawas">
                                                · <span class="font-medium whitespace-nowrap text-amber-700">{{ angka(tabel.tanpaPengawas) }} belum ada pengawas</span>
                                            </template>
                                        </p>
                                    </div>
                                    <!-- Keterangan warna mapel yang diujikan bersamaan. -->
                                    <ul v-if="tabel.paralel.length" class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-700">
                                        <li v-for="mapel in tabel.paralel" :key="mapel" class="inline-flex items-center gap-1.5">
                                            <span class="size-2.5 shrink-0 rounded-full" :class="titikMapel(satu, mapel)" aria-hidden="true" />
                                            {{ mapel }}
                                        </li>
                                    </ul>
                                </div>

                                <!-- Judul kolom huruf biasa, bukan kapital seperti
                                     di contoh, sesuai Gaya Berwarna. Templat
                                     kolomnya kembar dengan baris sesi. -->
                                <div
                                    aria-hidden="true"
                                    class="hidden border-t border-slate-200 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-600 @3xl:grid @3xl:grid-cols-[12rem_minmax(0,1fr)_4.5rem_4.5rem_1.25rem_7rem] @3xl:gap-x-4"
                                >
                                    <span>Sesi dan waktu</span>
                                    <span>Mata pelajaran</span>
                                    <span class="text-right">Ruang</span>
                                    <span class="text-right">Siswa</span>
                                </div>

                                <ul class="divide-y divide-slate-100 border-t border-slate-100">
                                    <template v-for="sesi in tabel.sesi" :key="sesi.kunci">
                                        <!-- Jeda di antara dua sesi yang berjarak. -->
                                        <li v-if="sesi.jeda" class="flex items-center gap-2 bg-slate-50 px-4 py-2 text-sm text-slate-600 @3xl:px-5">
                                            <Ikon nama="sesi" kelas="h-4 w-4 shrink-0" />
                                            Jeda {{ lamaWaktu(sesi.jeda.menit) }} · {{ sesi.jeda.jam }}
                                        </li>

                                        <!-- Mulai lebar 768 satu baris grid: sel sesi
                                             dan Batalkan merentang semua baris mapel
                                             dan daftar ruangnya. Di HP pembungkusnya
                                             sebaris, lalu mapel bertumpuk. -->
                                        <li class="px-4 py-3 @3xl:grid @3xl:grid-cols-[12rem_minmax(0,1fr)_4.5rem_4.5rem_1.25rem_7rem] @3xl:gap-x-4 @3xl:px-5">
                                            <div class="flex items-start justify-between gap-3 @3xl:contents">
                                                <div class="min-w-0 @3xl:col-start-1 @3xl:row-start-1" :style="rentangSesi(sesi)">
                                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                                        <span v-if="sesi.nomor_sesi" class="rounded-lg bg-merek-50 px-2 py-0.5 text-sm font-semibold whitespace-nowrap text-merek-700">
                                                            Sesi {{ sesi.nomor_sesi }}
                                                        </span>
                                                        <span class="text-base font-semibold whitespace-nowrap tabular-nums">{{ sesi.jam }}</span>
                                                    </div>
                                                    <p class="mt-1 text-sm text-slate-600">
                                                        {{ lamaWaktu(sesi.menit) }}<template v-if="jumlahMapel(sesi) > 1"> · {{ jumlahMapel(sesi) }} mapel paralel</template>
                                                    </p>
                                                </div>
                                                <!-- Sekunder seperti contoh desain, karena
                                                     kartu tanyanya sudah merah. -->
                                                <div class="shrink-0 @3xl:col-start-6 @3xl:row-start-1 @3xl:justify-self-end" :style="rentangSesi(sesi)">
                                                    <button
                                                        v-if="bolehBatal(sesi)"
                                                        type="button"
                                                        class="tombol tombol-sekunder tombol-kecil"
                                                        @click="mulaiBatal(sesi, tabel.tingkat)"
                                                    >
                                                        Batalkan
                                                    </button>
                                                </div>
                                            </div>

                                            <template v-for="(ujian, urutUjian) in sesi.ujian" :key="ujian.mapel ?? ''">
                                                <button
                                                    type="button"
                                                    class="mt-2 flex min-h-11 w-full items-center gap-3 rounded-lg px-2 py-1.5 text-left transition-colors hover:bg-slate-50 @3xl:col-span-4 @3xl:col-start-2 @3xl:-mx-2 @3xl:mt-0 @3xl:grid @3xl:w-auto @3xl:grid-cols-[minmax(0,1fr)_4.5rem_4.5rem_1.25rem] @3xl:gap-x-4"
                                                    :aria-expanded="mapelDibuka(sesi, ujian)"
                                                    :aria-controls="'ruang-' + sesi.kunci + '-' + urutUjian"
                                                    @click="alihMapel(sesi, ujian)"
                                                >
                                                    <span class="flex min-w-0 grow items-start gap-2">
                                                        <span
                                                            class="mt-2 size-2.5 shrink-0 rounded-full"
                                                            :class="titikMapel(satu, ujian.mapel) ?? 'invisible'"
                                                            aria-hidden="true"
                                                        />
                                                        <span class="min-w-0">
                                                            <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                                                <span class="text-base wrap-break-word" :class="ujian.mapel ? 'text-slate-900' : 'text-slate-600'">{{ ujian.mapel ?? 'Belum ada siswa' }}</span>
                                                                <Lencana v-if="ujian.berjalan" warna="hijau">Sedang berjalan</Lencana>
                                                                <Lencana v-else-if="ujian.selesai">Selesai</Lencana>
                                                            </span>
                                                            <span class="block text-sm text-slate-600 @3xl:hidden">
                                                                <span class="whitespace-nowrap">{{ angka(ujian.ruang.length) }} ruang</span>
                                                                <template v-if="ujian.mapel"> · <span class="whitespace-nowrap">{{ angka(ujian.siswa) }} siswa</span></template>
                                                            </span>
                                                            <span v-if="pakaiPengawas && ujian.tanpaPengawas" class="block text-sm font-medium text-amber-700">
                                                                {{ angka(ujian.tanpaPengawas) }} belum ada pengawas
                                                            </span>
                                                        </span>
                                                    </span>
                                                    <span class="hidden text-right text-base tabular-nums @3xl:block">{{ angka(ujian.ruang.length) }}</span>
                                                    <span class="hidden text-right text-base tabular-nums @3xl:block">{{ ujian.mapel ? angka(ujian.siswa) : '' }}</span>
                                                    <Ikon
                                                        nama="panah"
                                                        :kelas="'h-5 w-5 shrink-0 text-slate-500 transition-transform motion-reduce:transition-none' + (mapelDibuka(sesi, ujian) ? ' rotate-90' : '')"
                                                    />
                                                </button>

                                                <!-- Ruangnya tepat di bawah baris mapel,
                                                     dengan kelas dan siswa isi itu saja.
                                                     Kotaknya @container sendiri, jadi
                                                     kolomnya mengikuti lebar kotak. -->
                                                <div
                                                    v-if="mapelDibuka(sesi, ujian)"
                                                    :id="'ruang-' + sesi.kunci + '-' + urutUjian"
                                                    class="@container mt-2 mb-2 overflow-hidden rounded-xl border border-slate-200 @3xl:col-span-4 @3xl:col-start-2"
                                                >
                                                    <ul class="divide-y divide-slate-100">
                                                        <!-- Kepala kolom Kelas, Ruang, Siswa, keputusan
                                                             pemilik produk 28 November 2026. Templat
                                                             kolomnya kembar dengan kolomBaris. -->
                                                        <li aria-hidden="true" class="hidden bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-600 @3xl:flex @3xl:gap-3">
                                                            <span class="grid min-w-0 grow gap-x-4" :class="kolomBaris">
                                                                <span>Kelas</span>
                                                                <span>Ruang</span>
                                                                <span class="text-right">Siswa</span>
                                                                <span v-if="pakaiPengawas">Pengawas</span>
                                                                <span>Keadaan</span>
                                                            </span>
                                                            <span class="w-5 shrink-0" />
                                                        </li>
                                                        <li v-for="jadwal in ujian.ruang" :key="jadwal.id">
                                                            <Link
                                                                :href="'/operator/sesi/' + jadwal.id"
                                                                class="flex min-h-14 items-center gap-3 px-4 py-3 transition-colors hover:bg-slate-50"
                                                            >
                                                                <!-- Di kotak sempit dua baris: kelas dan
                                                                     keadaan, lalu ruang, siswa, dan
                                                                     pengawas. Mulai 768 piksel kedua
                                                                     pembungkusnya contents dan tiap
                                                                     isinya ditaruh di kolomnya. -->
                                                                <span class="grid min-w-0 grow gap-y-1 @3xl:items-center @3xl:gap-x-4" :class="kolomBaris">
                                                                    <span class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 @3xl:contents">
                                                                        <span class="min-w-0 @3xl:col-start-1 @3xl:row-start-1">
                                                                            <template v-if="jadwal.kelas.length">
                                                                                <span v-for="kelas in jadwal.kelas" :key="kelas.nama" class="block text-base font-semibold wrap-break-word">
                                                                                    {{ kelas.nama }}<span v-if="jadwal.kelas.length > 1" class="font-normal text-slate-600"> · {{ kelas.siswa }}</span>
                                                                                </span>
                                                                            </template>
                                                                            <span v-else class="block text-base text-slate-600">{{ ujian.mapel ? 'Belum ada kelas' : 'Belum ada siswa' }}</span>
                                                                            <!-- Ruang campur menyebut isi lain di
                                                                                 ruang yang sama, misalnya Bersama Islam
                                                                                 XII 30, karena token dan pengawasnya
                                                                                 satu. -->
                                                                            <span v-if="jadwal.bersama.length" class="mt-1 flex flex-wrap gap-x-3 text-sm text-slate-700">
                                                                                <span>Bersama</span>
                                                                                <span v-for="lain in jadwal.bersama" :key="lain.label" class="inline-flex items-center gap-1.5 whitespace-nowrap">
                                                                                    <span v-if="titikMapel(satu, lain.mapel)" class="size-2 shrink-0 rounded-full" :class="titikMapel(satu, lain.mapel)" aria-hidden="true" />
                                                                                    {{ lain.label }} <span class="font-semibold tabular-nums">{{ lain.siswa }}</span>
                                                                                </span>
                                                                            </span>
                                                                        </span>
                                                                        <Lencana class="@3xl:row-start-1 @3xl:justify-self-start" :class="pakaiPengawas ? '@3xl:col-start-5' : '@3xl:col-start-4'" :warna="lencana(jadwal).warna">{{ lencana(jadwal).kata }}</Lencana>
                                                                    </span>
                                                                    <span class="flex min-w-0 flex-wrap gap-x-1 text-base text-slate-600 @3xl:contents">
                                                                        <span class="min-w-0 wrap-break-word @3xl:col-start-2 @3xl:row-start-1 @3xl:text-slate-900"><span v-if="! jadwal.ruangan.toLowerCase().startsWith('ruang')" class="@3xl:hidden">Ruang </span>{{ jadwal.ruangan }}<span class="@3xl:hidden"> ·</span></span>
                                                                        <span class="whitespace-nowrap @3xl:col-start-3 @3xl:row-start-1 @3xl:text-right @3xl:tabular-nums">{{ jadwal.siswa }}<span class="@3xl:hidden"> siswa</span><span v-if="pakaiPengawas" class="@3xl:hidden"> ·</span></span>
                                                                        <!-- Ruang yang belum dijaga kuning, supaya
                                                                             terlihat sekilas. Ruang yang ditutup
                                                                             tidak butuh pengawas lagi. -->
                                                                        <span
                                                                            v-if="pakaiPengawas"
                                                                            class="min-w-0 @3xl:col-start-4 @3xl:row-start-1 @3xl:truncate"
                                                                            :class="! jadwal.pengawas && jadwal.status !== 'ditutup' ? 'font-medium text-amber-700' : ''"
                                                                        >{{ jadwal.pengawas ?? 'Belum ada pengawas' }}</span>
                                                                    </span>
                                                                </span>
                                                                <Ikon nama="panah" kelas="h-5 w-5 shrink-0 text-slate-400" />
                                                            </Link>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </template>
                                        </li>
                                    </template>
                                </ul>
                            </section>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        <KartuPopup v-if="pilihBatal" @tutup="pilihBatal = null">
            <template #judul>
                <h2 class="text-lg font-semibold">Batalkan ujian mana?</h2>
                <p class="mt-1 text-base text-slate-600">{{ pilihBatal.sesi.jam }}</p>
            </template>

            <ul class="daftar mt-4">
                <li v-for="ujian in pilihBatal.ujian" :key="ujian.id" class="flex items-center gap-3 px-4 py-3">
                    <span class="min-w-0 grow">
                        <span class="block text-base font-semibold wrap-break-word">{{ ujian.nama }}</span>
                        <span class="block text-base text-slate-600">
                            <span class="whitespace-nowrap">{{ angka(ujian.siswa) }} siswa</span> ·
                            <span class="whitespace-nowrap">{{ angka(ujian.ruang) }} ruang</span>
                        </span>
                    </span>
                    <button type="button" class="tombol tombol-bahaya tombol-kecil shrink-0" @click="batalkan(pilihBatal.sesi, ujian)">
                        Batalkan
                    </button>
                </li>
            </ul>

            <template #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="pilihBatal = null">Kembali</button>
            </template>
        </KartuPopup>
    </Utama>
</template>
