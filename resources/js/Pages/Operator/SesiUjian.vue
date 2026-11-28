<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, nextTick, ref, watch } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import KartuPopup from '../../Komponen/KartuPopup.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import LinkBersama from '../../Komponen/LinkBersama.vue'
import Utama from '../../Layouts/Utama.vue'
import { jumlahTanpaPengawas, susunJadwalHari, ujianDiSesi } from '../../jadwal.js'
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
const ringkasan = computed(() => [
    ['Hari', hari.value.length],
    ['Ruang', hari.value.reduce((jumlah, satu) => jumlah + satu.ruang, 0)],
    ['Siswa', hari.value.reduce((jumlah, satu) => jumlah + satu.siswa, 0)],
])

// Kolom Kelas, Ruang, Siswa, Pengawas, Keadaan begitu kartu sesinya 768
// piksel, bukan layarnya, karena di 1024 dengan bilah samping terbuka
// kartunya lebih sempit. Dipakai kepala kolom dan tiap baris. Ditulis utuh
// supaya Tailwind menemukannya.
const kolomBaris = computed(() => (props.pakaiPengawas
    ? '@3xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_3.5rem_minmax(0,11.5rem)_9rem]'
    : '@3xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_3.5rem_9rem]'))

// Pilihan lipat operator per hari dan per sesi. Bawaannya hari yang sudah
// lewat dan sesi yang semua ruangnya ditutup terlipat. Selama mencari atau
// menyaring semua yang tersisa terbuka, dan pilihan lipatnya dimulai lagi
// supaya ruang yang cocok tidak tersembunyi. Tidak diingat antarhalaman.
const lipat = ref({})

watch([cari, tanpaPengawas], () => {
    lipat.value = {}
})

function dibuka(kunci, bawaan) {
    return lipat.value[kunci] ?? (menyaring.value || bawaan)
}

function alih(kunci, bawaan) {
    lipat.value[kunci] = ! dibuka(kunci, bawaan)
}

const kunciHari = (satu) => 'h:' + satu.tanggal
const hariDibuka = (satu) => dibuka(kunciHari(satu), satu.tanggal >= props.hariIni)
const kunciSesi = (satu, sesi) => 's:' + satu.tanggal + '|' + sesi.kunci
const sesiDibuka = (satu, sesi) => dibuka(kunciSesi(satu, sesi), ! sesi.selesai)

// Lompat ke hari dari kolom kanan. Hari yang terlipat dibuka dulu.
async function lompat(satu) {
    lipat.value[kunciHari(satu)] = true
    await nextTick()

    const halus = ! window.matchMedia?.('(prefers-reduced-motion: reduce)').matches

    document.getElementById('hari-' + satu.tanggal)?.scrollIntoView({ behavior: halus ? 'smooth' : 'auto', block: 'start' })
}

const angka = (nilai) => nilai.toLocaleString('id-ID')

// Sesi yang berisi beberapa mapel, misalnya Agama Islam dan Agama Kristen di
// ruang yang sama, memberi tiap mapel satu warna titik di judul kartu dan di
// baris ruangnya. Keputusan pemilik produk 29 November 2026. Warnanya sama
// dengan warna sesi di Jadwalkan ujian, dan nama mapelnya selalu tertulis.
const TITIK = ['bg-merek-700', 'bg-orange-500', 'bg-cyan-600', 'bg-slate-500']

const titikMapel = (sesi, mapel) => TITIK[sesi.mapel.indexOf(mapel) % TITIK.length]
const isiUrut = (sesi, jadwal) => [...jadwal.isi].sort((a, b) => sesi.mapel.indexOf(a.mapel) - sesi.mapel.indexOf(b.mapel))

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
// menanyakan paket mana dulu.
const pilihBatal = ref(null)

function mulaiBatal(sesi) {
    const ujian = ujianDiSesi(props.daftar, sesi)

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

                        <nav v-if="hari.length > 1" class="hidden @6xl:block" aria-labelledby="judul-lompat">
                            <h2 id="judul-lompat" class="mb-2 text-sm font-semibold text-slate-600">Lompat ke hari</h2>
                            <ul class="daftar">
                                <li v-for="satu in hari" :key="satu.tanggal">
                                    <!-- Jumlah ruang di baris kedua, kalau di
                                         samping nama hari terlipat di kolom 288
                                         piksel. -->
                                    <button
                                        type="button"
                                        class="block min-h-11 w-full px-4 py-2 text-left transition-colors hover:bg-slate-50"
                                        @click="lompat(satu)"
                                    >
                                        <span class="block text-base" :class="satu.tanggal < hariIni ? 'text-slate-600' : 'font-medium'">{{ satu.hari }}</span>
                                        <span class="block text-sm text-slate-600">
                                            <template v-if="satu.tanggal === hariIni"><span class="font-semibold text-merek-700">Hari ini</span> · </template>{{ angka(satu.ruang) }} ruang · {{ angka(satu.siswa) }} siswa
                                        </span>
                                    </button>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </aside>

                <div class="min-w-0 space-y-8 @6xl:col-start-1 @6xl:row-start-1">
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

                    <section v-for="satu in hari" :id="'hari-' + satu.tanggal" :key="satu.tanggal" class="scroll-mt-24">
                        <!-- Semua ruang hari itu dicetak sekaligus sebelum ujian,
                             supaya kertasnya sudah beredar selagi pengawas
                             mencentang. Keputusan pemilik produk 22 November 2026.
                             Judul hari sekaligus tombol lipat, bukan details,
                             karena tombol Cetak duduk di sampingnya. -->
                        <div class="flex min-h-11 items-center justify-between gap-3">
                            <h2 class="judul-kelompok min-w-0" :class="{ 'text-slate-600': satu.tanggal < hariIni }">
                                <button
                                    type="button"
                                    class="flex min-h-11 items-center gap-2 text-left"
                                    :aria-expanded="hariDibuka(satu)"
                                    @click="alih(kunciHari(satu), satu.tanggal >= hariIni)"
                                >
                                    <Ikon
                                        nama="panah"
                                        :kelas="'h-5 w-5 shrink-0 text-slate-500 transition-transform motion-reduce:transition-none' + (hariDibuka(satu) ? ' rotate-90' : '')"
                                    />
                                    {{ satu.hari }}
                                </button>
                            </h2>
                            <!-- Di HP cukup ikon, kalau tidak judul hari beserta
                                 panah lipatnya terlipat dua baris di 360 piksel. -->
                            <a
                                :href="'/pengawas/daftar-hadir/' + satu.tanggal"
                                target="_blank"
                                class="tombol tombol-sekunder tombol-kecil shrink-0"
                                :aria-label="'Cetak daftar hadir ' + satu.hari"
                                title="Cetak daftar hadir"
                            >
                                <Ikon nama="cetak" kelas="h-5 w-5" />
                                <span class="hidden sm:inline">Cetak daftar hadir</span>
                            </a>
                        </div>
                        <!-- Hari ini di baris ini, bukan di samping judul, supaya
                             judul hari tidak terlipat di HP. -->
                        <p class="pl-7 text-base text-slate-600">
                            <template v-if="satu.tanggal === hariIni"><span class="font-semibold text-merek-700">Hari ini</span> · </template>
                            <span class="whitespace-nowrap">{{ angka(satu.ruang) }} ruang</span> ·
                            <span class="whitespace-nowrap">{{ angka(satu.siswa) }} siswa</span>
                        </p>

                        <div v-show="hariDibuka(satu)" class="mt-3 space-y-4">
                            <!-- Satu kartu per sesi: kepala sesi lalu ruangnya.
                                 Isinya v-if, bukan v-show, supaya garis pemisah
                                 daftar tidak dobel di dasar kartu yang terlipat. -->
                            <section v-for="sesi in satu.sesi" :key="sesi.kunci" class="daftar @container">
                                <h3 class="flex flex-wrap items-start gap-x-2 gap-y-1 px-3 py-3 @3xl:px-4">
                                    <button
                                        type="button"
                                        class="flex min-h-11 min-w-0 grow basis-64 items-center gap-3 text-left"
                                        :aria-expanded="sesiDibuka(satu, sesi)"
                                        @click="alih(kunciSesi(satu, sesi), ! sesi.selesai)"
                                    >
                                        <Ikon
                                            nama="panah"
                                            :kelas="'h-5 w-5 shrink-0 text-slate-500 transition-transform motion-reduce:transition-none' + (sesiDibuka(satu, sesi) ? ' rotate-90' : '')"
                                        />
                                        <span
                                            class="flex size-14 shrink-0 flex-col items-center justify-center rounded-xl leading-none"
                                            :class="sesi.selesai ? 'bg-slate-100 text-slate-600' : 'bg-merek-50 text-merek-700'"
                                        >
                                            <template v-if="sesi.nomor_sesi">
                                                <span class="text-sm font-semibold">Sesi</span>
                                                <span class="mt-1 text-xl font-bold tabular-nums">{{ sesi.nomor_sesi }}</span>
                                            </template>
                                            <Ikon v-else nama="sesi" kelas="h-6 w-6" />
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-base font-semibold whitespace-nowrap">{{ sesi.jam }}</span>
                                            <span v-if="sesi.mapel.length > 1" class="flex flex-wrap gap-x-3 text-base font-normal">
                                                <span v-for="mapel in sesi.mapel" :key="mapel" class="inline-flex min-w-0 items-center gap-1.5 wrap-break-word">
                                                    <span class="size-2.5 shrink-0 rounded-full" :class="titikMapel(sesi, mapel)" aria-hidden="true" />
                                                    {{ mapel }}
                                                </span>
                                            </span>
                                            <span v-else class="block text-base font-normal wrap-break-word">{{ sesi.mapel[0] ?? 'Belum ada siswa' }}</span>
                                            <span class="block text-sm font-normal text-slate-600">
                                                <span class="whitespace-nowrap">{{ angka(sesi.ruang.length) }} ruang</span> ·
                                                <span class="whitespace-nowrap">{{ angka(sesi.siswa) }} siswa</span>
                                                <template v-if="pakaiPengawas && sesi.tanpaPengawas">
                                                    · <span class="font-medium whitespace-nowrap text-amber-700">{{ angka(sesi.tanpaPengawas) }} belum ada pengawas</span>
                                                </template>
                                            </span>
                                        </span>
                                    </button>
                                    <!-- Sesi yang semua ruangnya ditutup tidak
                                         ditawari. Alasan tolak lainnya, misalnya
                                         ruang yang sedang berjalan, ditulis server
                                         sebagai pesan kuning. Di kartu sempit ia
                                         turun ke baris kedua. -->
                                    <button
                                        v-if="! sesi.selesai && sesi.ruang.some((jadwal) => jadwal.paket.length)"
                                        type="button"
                                        class="tombol tombol-bahaya tombol-kecil ml-auto shrink-0"
                                        @click="mulaiBatal(sesi)"
                                    >
                                        Batalkan
                                    </button>
                                </h3>

                                <!-- Seluruh baris satu tautan ke rincian ruang,
                                     tanpa tombol Buka di tiap baris. Mulai kartu
                                     768 piksel berkolom seperti tabel. -->
                                <ul v-if="sesiDibuka(satu, sesi)" class="divide-y divide-slate-100">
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
                                    <li v-for="jadwal in sesi.ruang" :key="jadwal.id">
                                        <Link
                                            :href="'/operator/sesi/' + jadwal.id"
                                            class="flex min-h-14 items-center gap-3 px-4 py-3 transition-colors hover:bg-slate-50"
                                        >
                                            <!-- Di kartu sempit dua baris: kelas dan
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
                                                        <span v-else class="block text-base text-slate-600">Belum ada siswa</span>
                                                        <!-- Penanda tiap mapel, misalnya Islam 17 dan
                                                             Kristen 3, hanya kalau sesinya berisi lebih
                                                             dari satu mapel. Warnanya sama dengan titik
                                                             di judul kartu. -->
                                                        <span v-if="sesi.mapel.length > 1 && jadwal.isi.length" class="mt-1 flex flex-wrap gap-x-3 text-sm text-slate-700">
                                                            <span v-for="isi in isiUrut(sesi, jadwal)" :key="isi.mapel" class="inline-flex items-center gap-1.5 whitespace-nowrap">
                                                                <span class="size-2 shrink-0 rounded-full" :class="titikMapel(sesi, isi.mapel)" aria-hidden="true" />
                                                                {{ isi.label }} <span class="font-semibold tabular-nums">{{ isi.siswa }}</span>
                                                            </span>
                                                        </span>
                                                    </span>
                                                    <Lencana class="@3xl:row-start-1 @3xl:justify-self-start" :class="pakaiPengawas ? '@3xl:col-start-5' : '@3xl:col-start-4'" :warna="lencana(jadwal).warna">{{ lencana(jadwal).kata }}</Lencana>
                                                </span>
                                                <span class="flex min-w-0 flex-wrap gap-x-1 text-base text-slate-600 @3xl:contents">
                                                    <span class="min-w-0 wrap-break-word @3xl:col-start-2 @3xl:row-start-1 @3xl:text-slate-900"><span v-if="! jadwal.ruangan.toLowerCase().startsWith('ruang')" class="@3xl:hidden">Ruang </span>{{ jadwal.ruangan }}<span class="@3xl:hidden"> ·</span></span>
                                                    <span class="whitespace-nowrap @3xl:col-start-3 @3xl:row-start-1 @3xl:text-right @3xl:tabular-nums">{{ jadwal.jumlah_peserta }}<span class="@3xl:hidden"> siswa</span><span v-if="pakaiPengawas" class="@3xl:hidden"> ·</span></span>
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
