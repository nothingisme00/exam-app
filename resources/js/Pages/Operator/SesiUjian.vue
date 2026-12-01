<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import KartuPopup from '../../Komponen/KartuPopup.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import LinkBersama from '../../Komponen/LinkBersama.vue'
import SelJadwal from '../../Komponen/SelJadwal.vue'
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
// Ruang dan siswa dihitung sekali walaupun muncul di beberapa hari.
const ringkasan = computed(() => [
    ['Hari', hari.value.length],
    ['Ruang', new Set(hari.value.flatMap((satu) => satu.namaRuang)).size],
    ['Siswa', new Set(hari.value.flatMap((satu) => satu.idSiswa)).size],
])

// Satu kartu per hari dan semuanya mulai terlipat, termasuk hari ini,
// keputusan pemilik produk 29 November 2026. Selama mencari atau menyaring
// hari yang cocok terbuka sendiri, dan pilihan lipatnya dimulai lagi supaya
// ruang yang cocok tidak tersembunyi. Tidak diingat antarhalaman.
const lipat = ref({})

// Satu jenjang tampil sekali lewat tombol X, XI, XII di tiap kartu hari,
// keputusan pemilik produk 29 November 2026 yang menggantikan pita biru per
// jenjang. Kuncinya tanggal, isinya nama tabel. Jenjang yang belum dipilih
// atau sudah tersaring keluar jatuh ke jenjang pertama.
const jenjangDipilih = ref({})

watch([cari, tanpaPengawas], () => {
    lipat.value = {}
    jenjangDipilih.value = {}
})

const tabelTampil = (satu) => satu.jenjang.find((tabel) => tabel.nama === jenjangDipilih.value[satu.tanggal]) ?? satu.jenjang[0]

const hariDibuka = (satu) => lipat.value[satu.tanggal] ?? menyaring.value

function alih(satu) {
    lipat.value[satu.tanggal] = ! hariDibuka(satu)
}

const lewat = (satu) => satu.tanggal < props.hariIni
const angka = (nilai) => nilai.toLocaleString('id-ID')

// Kartu hari yang terlipat menulis jam mulainya kalau lebih dari satu,
// misalnya 07:30 dan 10:15. Kata Sesi tidak dipakai lagi di layar sejak 29
// November 2026, jamnya saja, keputusan pemilik produk.
function daftarJam(satu) {
    const jam = satu.sesi.map((sesi) => sesi.jam.split(' - ')[0])

    return jam.length > 1 ? jam.slice(0, -1).join(', ') + ' dan ' + jam.at(-1) : jam[0]
}

// Jam yang semua ruangnya ditutup tidak ditawari Batalkan. Alasan tolak
// lainnya, misalnya ruang yang sedang berjalan, ditulis server sebagai pesan
// kuning.
const bolehBatal = (sesi) => sesi.ruang.some((jadwal) => jadwal.status !== 'ditutup' && jadwal.paket.length)

const jamMulai = (sesi) => sesi.jam.split(' - ')[0]

// Kolom tabel kelas kali jam: satu kolom kelas, lalu satu kolom per jam.
const kolomTabel = (tabel) => ({ gridTemplateColumns: 'minmax(8rem, 11rem) repeat(' + tabel.sesi.length + ', minmax(0, 1fr))' })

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

function simpan() {
    isian.post('/operator/sesi')
}

// Batalkan ujian yang terlanjur dijadwalkan, di semua ruangnya sekaligus.
// Keputusan pemilik produk 27 November 2026. Kelompok yang berisi lebih dari
// satu paket, misalnya Agama Islam dan Agama Kristen di ruang yang sama,
// menanyakan paket mana dulu. Dari tabel jenjang hanya paket jenjang itu.
//
// Sejak 29 November 2026 satu tombol Batalkan ujian untuk jenjang yang sedang
// tampil, bukan di tiap kolom jam, supaya tabelnya rapat. Kartunya mengelompokkan
// ujian per jam, dan langsung ke kartu tanya kalau hanya satu.
const pilihBatal = ref(null)

function mulaiBatal(tabel) {
    const kelompok = tabel.sesi
        .filter(bolehBatal)
        .map((sesi) => ({ sesi, ujian: ujianDiSesi(props.daftar, sesi, tabel.tingkat) }))
        .filter((satu) => satu.ujian.length)

    if (kelompok.length === 1 && kelompok[0].ujian.length === 1) {
        batalkan(kelompok[0].sesi, kelompok[0].ujian[0])
    } else {
        pilihBatal.value = { judul: tabel.nama, kelompok }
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
                                         jam mulai semuanya. -->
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
                                        Mulai pukul <span class="font-semibold">{{ daftarJam(satu) }}</span>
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

                        <div v-if="hariDibuka(satu)" :id="'isi-' + satu.tanggal" class="space-y-3 px-4 pb-4 @3xl:px-5 @3xl:pb-5">
                            <!-- Satu jenjang tampil sekali lewat tombol X, XI,
                                 XII, keputusan pemilik produk 29 November 2026,
                                 menggantikan pita biru per jenjang yang dinilai
                                 kuno. Tombolnya meniru tombol jenjang Jadwalkan
                                 ujian. -->
                            <div v-if="satu.jenjang.length > 1" class="flex flex-wrap gap-2 pt-1" role="group" aria-label="Jenjang">
                                <button
                                    v-for="tabel in satu.jenjang"
                                    :key="tabel.nama"
                                    type="button"
                                    class="tombol grow basis-0 px-2 sm:grow-0 sm:basis-auto sm:px-5"
                                    :class="tabelTampil(satu).nama === tabel.nama ? 'tombol-utama' : 'tombol-sekunder'"
                                    :aria-pressed="tabelTampil(satu).nama === tabel.nama"
                                    @click="jenjangDipilih[satu.tanggal] = tabel.nama"
                                >
                                    <span v-if="tabel.nama.startsWith('Kelas ')"><span class="sr-only sm:not-sr-only">Kelas </span>{{ tabel.nama.replace('Kelas ', '') }}</span>
                                    <span v-else>{{ tabel.nama }}</span>
                                    <span class="text-sm font-normal opacity-80">{{ angka(tabel.siswa) }}</span>
                                </button>
                            </div>

                            <template v-for="tabel in [tabelTampil(satu)]" :key="tabel.nama">
                                <!-- Ringkasan jenjang yang tampil, lalu Cetak
                                     daftar hadir semua ruang hari itu (22 November
                                     2026) dan Batalkan ujian jenjang ini. -->
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-2" :class="satu.jenjang.length > 1 ? '' : 'pt-1'">
                                    <p class="mr-auto text-sm text-slate-600">
                                        <span v-if="satu.jenjang.length === 1" class="font-semibold text-slate-900">{{ tabel.nama }} · </span>
                                        <span class="whitespace-nowrap tabular-nums">{{ tabel.jam }}</span> ·
                                        <span class="whitespace-nowrap">{{ angka(tabel.ruang) }} ruang</span> ·
                                        <span class="whitespace-nowrap">{{ angka(tabel.siswa) }} siswa</span>
                                        <!-- Titiknya sama dengan titik di sel ruang
                                             yang belum ada pengawasnya. -->
                                        <template v-if="pakaiPengawas && tabel.tanpaPengawas">
                                            · <span class="inline-flex items-center gap-1.5 font-medium whitespace-nowrap text-amber-700"><span class="size-2.5 rounded-full bg-amber-500" aria-hidden="true" />{{ angka(tabel.tanpaPengawas) }} belum ada pengawas</span>
                                        </template>
                                    </p>
                                    <div class="flex flex-wrap gap-2">
                                        <!-- Membuka tab jenjang yang sedang dilihat
                                             di halaman cetak, 1 Desember 2026. -->
                                        <a
                                            :href="'/pengawas/daftar-hadir/' + satu.tanggal + (satu.jenjang.length > 1 ? '?jenjang=' + (tabel.tingkat ?? 'lainnya') : '')"
                                            target="_blank"
                                            class="tombol tombol-sekunder tombol-kecil"
                                        >
                                            <Ikon nama="cetak" kelas="h-5 w-5" />
                                            Cetak daftar hadir
                                        </a>
                                        <!-- Absen pengawas satu hari semua ruang,
                                             1 Desember 2026. Tanpa jenjang. -->
                                        <a
                                            v-if="pakaiPengawas"
                                            :href="'/pengawas/absen-pengawas/' + satu.tanggal"
                                            target="_blank"
                                            class="tombol tombol-sekunder tombol-kecil"
                                        >
                                            <Ikon nama="cetak" kelas="h-5 w-5" />
                                            Cetak absen pengawas
                                        </a>
                                        <button
                                            v-if="tabel.sesi.some(bolehBatal)"
                                            type="button"
                                            class="tombol tombol-sekunder tombol-kecil"
                                            @click="mulaiBatal(tabel)"
                                        >
                                            Batalkan ujian
                                        </button>
                                    </div>
                                </div>

                                <!-- Tiap kelas satu baris dan tiap jam mulai satu
                                     kolom, seperti jadwal ujian yang ditempel di
                                     papan sekolah. Di kartu hari yang sempit tiap
                                     kelas jadi satu kartu. -->
                                <section class="overflow-hidden rounded-xl border border-slate-200" :aria-label="'Jadwal ' + tabel.nama">
                                    <!-- Keterangan warna mapel yang diujikan bersamaan. -->
                                    <ul v-if="tabel.paralel.length" class="flex flex-wrap gap-x-4 gap-y-1 border-b border-slate-200 px-4 py-2 text-sm text-slate-700">
                                        <li v-for="mapel in tabel.paralel" :key="mapel" class="inline-flex items-center gap-1.5">
                                            <span class="size-2.5 shrink-0 rounded-full" :class="titikMapel(satu, mapel)" aria-hidden="true" />
                                            {{ mapel }}
                                        </li>
                                    </ul>

                                    <!-- Mulai 768 piksel: tabel. Templat kolomnya
                                         dari kolomTabel, satu kolom per jam. Kepala
                                         kolom jam satu baris, rentang dan lamanya,
                                         tanpa jeda, keputusan pemilik produk 29
                                         November 2026. -->
                                    <div role="table" :aria-label="'Jadwal ' + tabel.nama" class="hidden @3xl:grid" :style="kolomTabel(tabel)">
                                        <div role="row" class="contents">
                                            <!-- Kepala beraksen warna sekolah, permintaan
                                                 pemilik produk 29 November 2026. -->
                                            <span role="columnheader" class="flex items-center border-b border-merek-100 bg-merek-50 px-3 py-2 text-base font-semibold text-merek-700">Kelas</span>
                                            <span
                                                v-for="sesi in tabel.sesi"
                                                :key="sesi.kunci"
                                                role="columnheader"
                                                class="border-b border-l border-merek-100 bg-merek-50 px-3 py-2"
                                            >
                                                <span class="block text-base font-semibold whitespace-nowrap text-merek-800 tabular-nums">{{ sesi.jam }}</span>
                                                <span class="block text-sm text-merek-700">{{ sesi.menit }} menit</span>
                                            </span>
                                        </div>
                                        <div v-for="(baris, urut) in tabel.kelas" :key="baris.nama ?? ''" role="row" class="contents">
                                            <!-- Rata atas, supaya tetap sejajar dengan baris
                                                 pertama sel yang dibuka. -->
                                            <span role="rowheader" class="px-3 pt-0.5" :class="urut ? 'border-t border-slate-200' : ''">
                                                <span class="flex min-h-11 flex-col justify-center py-1 leading-tight wrap-break-word">
                                                    <span class="text-base font-semibold" :class="baris.nama ? '' : 'text-slate-600'">{{ baris.nama ?? 'Tanpa kelas' }}</span>
                                                    <span class="text-sm text-slate-600">{{ angka(baris.siswa) }} siswa</span>
                                                </span>
                                            </span>
                                            <span
                                                v-for="sesi in tabel.sesi"
                                                :key="sesi.kunci"
                                                role="cell"
                                                class="min-w-0 border-l border-slate-200 p-0.5"
                                                :class="urut ? 'border-t' : ''"
                                            >
                                                <SelJadwal
                                                    v-if="baris.sel[sesi.mulai]"
                                                    :isi="baris.sel[sesi.mulai]"
                                                    :titik="(mapel) => titikMapel(satu, mapel)"
                                                    :pakai-pengawas="pakaiPengawas"
                                                />
                                                <span v-else class="flex min-h-11 items-center px-2 text-base text-slate-400">–</span>
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Di bawah 768 piksel tiap kelas satu kartu
                                         berisi jam yang ada ujiannya saja. -->
                                    <ul class="divide-y divide-slate-200 @3xl:hidden">
                                        <li v-for="baris in tabel.kelas" :key="baris.nama ?? ''" class="px-2 py-2">
                                            <p class="px-1 leading-tight wrap-break-word">
                                                <span class="block text-base font-semibold" :class="baris.nama ? '' : 'text-slate-600'">{{ baris.nama ?? 'Tanpa kelas' }}</span>
                                                <span class="block text-sm text-slate-600">{{ angka(baris.siswa) }} siswa</span>
                                            </p>
                                            <ul>
                                                <template v-for="sesi in tabel.sesi" :key="sesi.kunci">
                                                    <li v-if="baris.sel[sesi.mulai]" class="flex items-start gap-1">
                                                        <span class="flex min-h-11 w-13 shrink-0 items-center px-1 text-sm font-semibold tabular-nums">{{ jamMulai(sesi) }}</span>
                                                        <SelJadwal
                                                            class="min-w-0 grow"
                                                            :isi="baris.sel[sesi.mulai]"
                                                            :titik="(mapel) => titikMapel(satu, mapel)"
                                                            :pakai-pengawas="pakaiPengawas"
                                                        />
                                                    </li>
                                                </template>
                                            </ul>
                                        </li>
                                    </ul>
                                </section>
                            </template>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        <KartuPopup v-if="pilihBatal" @tutup="pilihBatal = null">
            <template #judul>
                <h2 class="text-lg font-semibold">Batalkan ujian mana?</h2>
                <p class="mt-1 text-base text-slate-600">{{ pilihBatal.judul }}</p>
            </template>

            <div v-for="kelompok in pilihBatal.kelompok" :key="kelompok.sesi.kunci" class="mt-4">
                <h3 class="text-base font-semibold tabular-nums">Pukul {{ kelompok.sesi.jam }}</h3>
                <ul class="daftar mt-2">
                    <li v-for="ujian in kelompok.ujian" :key="ujian.id" class="flex items-center gap-3 px-4 py-3">
                        <span class="min-w-0 grow">
                            <span class="block text-base font-semibold wrap-break-word">{{ ujian.nama }}</span>
                            <span class="block text-base text-slate-600">
                                <span class="whitespace-nowrap">{{ angka(ujian.siswa) }} siswa</span> ·
                                <span class="whitespace-nowrap">{{ angka(ujian.ruang) }} ruang</span>
                            </span>
                        </span>
                        <button type="button" class="tombol tombol-bahaya tombol-kecil shrink-0" @click="batalkan(kelompok.sesi, ujian)">
                            Batalkan
                        </button>
                    </li>
                </ul>
            </div>

            <template #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="pilihBatal = null">Kembali</button>
            </template>
        </KartuPopup>
    </Utama>
</template>
