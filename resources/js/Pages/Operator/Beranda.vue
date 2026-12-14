<script setup>
import { Link } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import BatangSoal from '../../Komponen/BatangSoal.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import Lencana from '../../Komponen/Lencana.vue'
import RingkasanBeranda from '../../Komponen/RingkasanBeranda.vue'
import Utama from '../../Layouts/Utama.vue'
import { lencanaPaket, nomorHalaman, perJenjang, persenBulat, saringPaket, saringTabelBeranda, STATUS } from '../../beranda.js'
import { sebutUjian } from '../../sebutan.js'
import { hitungKertas, LEMBAR_PER_RIM } from '../../setoran.js'

// Dasbor ringkas mengikuti rancangan Opsi A pilihan pemilik produk 14
// Desember 2026. Tiap angka tetap bisa ditindaklanjuti: empat kartu angka
// menuju halamannya, grafik menyaring tabel Paket soal, dan tiap langkah alur
// menuju pekerjaannya. Susunannya dari App\Support\BerandaOperator.
const props = defineProps({
    // Dipakai langkah pertama alur kerja di server. Tetap dideklarasikan
    // supaya tidak jatuh jadi atribut HTML di Utama.
    kurangDataInduk: { type: String, default: null },
    alamatDataInduk: { type: String, default: null },
    alur: { type: Array, required: true },
    periode: { type: Object, default: null },
    ringkasan: { type: Object, required: true },
    perluTindakan: { type: Array, required: true },
    paket: { type: Array, required: true },
    langganan: { type: Object, required: true },
    namaUjian: { type: Object, required: true },
})

const angka = (nilai) => nilai.toLocaleString('id-ID')

// Langkah sekarang adalah yang pertama belum selesai. Kalau semua yang punya
// status sudah selesai, sorotannya jatuh ke nilai dan rapor.
const langkahSekarang = computed(() => {
    const belum = props.alur.findIndex((satu) => satu.selesai === false)

    return belum >= 0 ? belum : props.alur.findIndex((satu) => satu.selesai === null)
})
const sekarang = computed(() => props.alur[langkahSekarang.value])
const jumlahSelesai = computed(() => props.alur.filter((satu) => satu.selesai === true).length)

const keteranganTenggat = computed(() => {
    const sisa = props.periode?.sisa_hari

    return sisa > 0 ? 'sisa ' + sisa + ' hari' : sisa === 0 ? 'hari ini' : 'lewat ' + -sisa + ' hari'
})

const kalimatLangganan = computed(() => {
    const { sisa_hari: sisa, berlaku_sampai: sampai } = props.langganan

    if (sisa < 0) {
        return 'Langganan sudah habis ' + sampai + '.'
    }

    return 'Langganan berakhir ' + (sisa === 0 ? 'hari ini, ' : sisa === 1 ? 'besok, ' : '') + sampai + '. Perpanjang sebelum masa aktif habis.'
})

// Empat kartu angka, masing masing tautan ke halaman tempat angkanya diurus.
const kartuAngka = computed(() => {
    const paket = props.paket
    const persen = persenBulat(props.ringkasan.terkumpul, props.ringkasan.target)
    const disetujui = paket.filter((satu) => ['terkunci', 'selesai'].includes(satu.status)).length
    const terlambat = paket.filter((satu) => satu.terlambat).length
    const kertas = hitungKertas(paket).total
    const jenjang = perJenjang(paket).filter((satu) => satu.kunci).map((satu) => satu.nama.replace(/^Kelas /, ''))

    return [
        {
            judul: 'Soal terkumpul',
            ikon: 'setoran',
            alamat: '/operator/setoran',
            nilai: persen === null ? '-' : persen + '%',
            isi: persen === null ? 'Belum ada target soal' : angka(props.ringkasan.terkumpul) + ' dari ' + angka(props.ringkasan.target) + ' soal',
        },
        {
            judul: 'Paket disetujui',
            ikon: 'centang',
            alamat: '/operator/paket',
            nilai: angka(disetujui),
            dari: angka(paket.length),
            isi: terlambat ? terlambat + ' dikirim terlambat' : 'tidak ada yang terlambat',
            kuning: terlambat > 0,
        },
        {
            judul: 'Peserta ujian',
            ikon: 'siswa',
            alamat: '/operator/sesi',
            nilai: angka(props.ringkasan.siswa),
            isi: jenjang.length ? 'siswa kelas ' + rangkai(jenjang) : 'siswa',
        },
        {
            judul: 'Kertas tidak dicetak',
            ikon: 'cetak',
            alamat: '/operator/setoran',
            nilai: angka(kertas),
            isi: 'lembar · setara ' + (kertas / LEMBAR_PER_RIM).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' rim',
        },
    ]
})

function rangkai(kata) {
    return kata.length < 2 ? kata.join('') : kata.slice(0, -1).join(', ') + ' dan ' + kata.at(-1)
}

// Pilihan dari grafik, { jenis, kunci }. Memilih tidak menggulir sendiri.
// Tombol Lihat di baris pilihan kartu Kemajuan soal yang menggulir ke tabel.
const pilihan = ref(null)
const semuaPaket = ref(null)

function lihatPaket() {
    semuaPaket.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

const namaPilihan = computed(() => {
    const satu = pilihan.value

    if (! satu) {
        return ''
    }

    if (satu.jenis === 'status') {
        return STATUS.find((s) => s.kunci === satu.kunci).nama
    }

    if (satu.jenis === 'ujian') {
        return sebutUjian(satu.kunci)
    }

    return props.paket.find((p) => p.tingkat_angka === satu.kunci)?.jenjang ?? 'Tanpa jenjang'
})

// Tabel Paket soal: saringan grafik, lalu pil dan cari, lalu 10 per halaman.
const PER_HALAMAN = 10
const pil = ref('semua')
const cari = ref('')
const halaman = ref(1)

const dariGrafik = computed(() => saringPaket(props.paket, pilihan.value))
const pilihanPil = computed(() => [
    { kunci: 'semua', nama: 'Semua', jumlah: dariGrafik.value.length },
    { kunci: 'terlambat', nama: 'Terlambat', jumlah: dariGrafik.value.filter((satu) => satu.terlambat).length },
    ...[...new Map(dariGrafik.value.filter((p) => p.tingkat_angka).map((p) => [p.tingkat_angka, p.jenjang]))]
        .sort((a, b) => a[0] - b[0])
        .map(([kunci, nama]) => ({ kunci, nama, jumlah: dariGrafik.value.filter((p) => p.tingkat_angka === kunci).length })),
].filter((satu) => satu.kunci === 'semua' || satu.jumlah > 0))

const tersaring = computed(() => saringTabelBeranda(dariGrafik.value, pil.value, cari.value))
const jumlahHalaman = computed(() => Math.max(1, Math.ceil(tersaring.value.length / PER_HALAMAN)))
const tampil = computed(() => tersaring.value.slice((halaman.value - 1) * PER_HALAMAN, halaman.value * PER_HALAMAN))

watch([pilihan, pil, cari], () => { halaman.value = 1 })

// Pil yang isinya hilang karena saringan grafik kembali ke Semua.
watch(pilihanPil, (daftar) => {
    if (! daftar.some((satu) => satu.kunci === pil.value)) {
        pil.value = 'semua'
    }
})

// Satu jenis ujian di semua paket ditulis di judul tabel, seperti rancangan.
const ujianTabel = computed(() => {
    const jenis = [...new Set(props.paket.map((satu) => satu.jenis_ujian))]

    return jenis.length === 1 ? props.namaUjian[jenis[0]] ?? sebutUjian(jenis[0]) : ''
})

// Jenis ujian ikut ditulis kalau paketnya campur UTS dan UAS, kalau tidak
// dua baris Matematika Kelas XII tidak terbedakan.
const bawahMapel = (satu) => [ujianTabel.value ? null : sebutUjian(satu.jenis_ujian), satu.jenjang, satu.jurusan].filter(Boolean).join(' · ')
const status = lencanaPaket
</script>

<template>
    <Utama judul="Beranda operator" lebar="max-w-7xl">
        <template #atas>
            <template v-if="periode">
                <Link
                    href="/operator/setoran"
                    class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-merek-50 px-3 text-sm font-semibold text-merek-700 hover:bg-merek-100"
                >
                    <Ikon nama="tahun" kelas="h-4 w-4 shrink-0" />
                    {{ namaUjian[periode.jenis_ujian] ?? sebutUjian(periode.jenis_ujian) }}
                </Link>
                <span
                    class="inline-flex items-center gap-1.5 text-sm font-medium"
                    :class="periode.sisa_hari < 0 ? 'text-red-700' : 'text-slate-600'"
                >
                    <Ikon nama="sesi" kelas="h-4 w-4 shrink-0" />
                    Tenggat soal {{ periode.tenggat }} · {{ keteranganTenggat }}
                </span>
            </template>
            <Link
                v-else
                href="/operator/setoran"
                class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-amber-50 px-3 text-sm font-semibold text-amber-900 hover:bg-amber-100"
            >
                <Ikon nama="sesi" kelas="h-4 w-4 shrink-0" />
                Tetapkan tenggat
            </Link>
        </template>

        <div class="space-y-5">
            <div
                v-if="langganan.sisa_hari !== null && langganan.sisa_hari <= langganan.ambang_hari"
                class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-amber-900"
                role="status"
            >
                <Ikon nama="peringatan" kelas="h-5 w-5 shrink-0" />
                <p class="min-w-0 grow text-base">{{ kalimatLangganan }}</p>
                <Link href="/operator/pengaturan#langganan" class="tombol tombol-sekunder tombol-kecil">
                    {{ langganan.bisa_bayar ? 'Bayar langganan' : 'Lihat langganan' }}
                </Link>
            </div>

            <!-- Alur kerja, permintaan pemilik produk 12 November 2026. Sejak
                 14 Desember 2026 mendatar seperti rancangan Opsi A, dan tiap
                 langkah satu tautan ke pekerjaannya. Menurun di kartu sempit. -->
            <section class="kartu @container">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold">Alur kerja ujian</h2>
                        <p class="text-sm text-slate-600">
                            {{ jumlahSelesai }} dari {{ alur.length }} tahap selesai · sekarang di tahap
                            <span class="font-semibold text-slate-900">{{ sekarang.judul }}</span>
                        </p>
                    </div>
                    <Link :href="sekarang.alamat" class="tombol tombol-utama tombol-kecil">
                        Buka {{ sekarang.judul.toLowerCase() }}
                        <Ikon nama="lanjut" kelas="h-4 w-4" />
                    </Link>
                </div>

                <ol class="mt-4 grid gap-1 @3xl:grid-cols-6 @3xl:gap-0">
                    <li v-for="(langkah, urut) in alur" :key="langkah.judul">
                        <Link
                            :href="langkah.alamat"
                            class="flex h-full gap-3 rounded-xl p-2 hover:bg-slate-50 @3xl:flex-col @3xl:gap-2.5"
                            :aria-current="urut === langkahSekarang ? 'step' : undefined"
                        >
                            <span class="flex items-center gap-2">
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold"
                                    :class="langkah.selesai
                                        ? 'bg-emerald-100 text-emerald-700'
                                        : urut === langkahSekarang ? 'bg-merek-700 text-white' : 'bg-slate-100 text-slate-600'"
                                >
                                    <Ikon v-if="langkah.selesai" nama="centang" kelas="h-4 w-4" />
                                    <template v-else>{{ urut + 1 }}</template>
                                    <span v-if="langkah.selesai" class="sr-only">Selesai</span>
                                </span>
                                <span
                                    v-if="urut < alur.length - 1"
                                    class="hidden h-0.5 grow rounded-full @3xl:block"
                                    :class="langkah.selesai ? 'bg-emerald-300' : 'bg-slate-200'"
                                    aria-hidden="true"
                                />
                            </span>

                            <span class="min-w-0 @3xl:pr-2">
                                <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span class="font-semibold text-slate-900">{{ langkah.judul }}</span>
                                    <Lencana v-if="urut === langkahSekarang" warna="biru" class="px-2 py-0.5 text-xs">
                                        {{ langkah.selesai === null ? 'Berjalan' : 'Sekarang' }}
                                    </Lencana>
                                </span>
                                <span class="block text-sm text-slate-500">{{ langkah.kalimat }}</span>
                                <span
                                    v-if="langkah.keterangan"
                                    class="block text-sm"
                                    :class="urut === langkahSekarang ? 'text-amber-800' : 'text-slate-500'"
                                >
                                    {{ langkah.keterangan }}
                                </span>
                            </span>
                        </Link>
                    </li>
                </ol>
            </section>

            <Kosong v-if="! paket.length" judul="Belum ada paket" ikon="paket">
                Paket dibuat oleh guru.

                <template #aksi>
                    <Link href="/operator/staf" class="tombol tombol-utama">Buka daftar guru</Link>
                </template>
            </Kosong>

            <section v-if="perluTindakan.length">
                <h2 class="judul-kelompok">Perlu tindakan</h2>

                <ul class="mt-3 divide-y divide-amber-200 overflow-hidden rounded-2xl border border-amber-200 bg-amber-50/40">
                    <li v-for="satu in perluTindakan" :key="satu.id" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                        <div class="min-w-0 grow">
                            <p class="text-base font-semibold">{{ satu.nama }}</p>
                            <p class="meta">
                                <span>{{ satu.mapel }}</span>
                                <span v-if="satu.guru">{{ satu.guru }}</span>
                            </p>
                        </div>
                        <span class="text-base text-amber-900">{{ satu.alasan }}</span>
                        <Link
                            :href="satu.alamat"
                            class="tombol tombol-kecil"
                            :class="['Periksa', 'Jadwalkan'].includes(satu.tombol) ? 'tombol-utama' : 'tombol-sekunder'"
                        >
                            {{ satu.tombol }}
                        </Link>
                    </li>
                </ul>
            </section>

            <template v-if="paket.length">
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-5">
                    <Link
                        v-for="satu in kartuAngka"
                        :key="satu.judul"
                        :href="satu.alamat"
                        class="kartu block min-w-0 transition-colors hover:border-merek-200"
                    >
                        <span class="flex items-center justify-between gap-2">
                            <span class="text-sm font-medium text-slate-600">{{ satu.judul }}</span>
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-merek-50 text-merek-700">
                                <Ikon :nama="satu.ikon" kelas="h-5 w-5" />
                            </span>
                        </span>
                        <span class="mt-2 block text-2xl leading-tight font-bold tracking-tight text-slate-900 tabular-nums sm:text-3xl">
                            {{ satu.nilai }}<span v-if="satu.dari" class="text-lg text-slate-400 sm:text-xl">/{{ satu.dari }}</span>
                        </span>
                        <span class="mt-1 block text-sm" :class="satu.kuning ? 'font-medium text-amber-800' : 'text-slate-500'">
                            {{ satu.isi }}
                        </span>
                    </Link>
                </div>

                <RingkasanBeranda
                    :paket="paket"
                    :ringkasan="ringkasan"
                    :pilihan="pilihan"
                    @pilih="pilihan = $event"
                    @lihat="lihatPaket"
                />

                <div ref="semuaPaket" class="scroll-mt-24">
                    <KotakDaftar judul="Paket soal" :jumlah="tersaring.length" satuan="paket">
                        <template #alat>
                            <span v-if="ujianTabel" class="self-center text-sm text-slate-600">{{ ujianTabel }}</span>
                            <label class="sr-only" for="cari-paket">Cari mapel atau guru</label>
                            <input
                                id="cari-paket"
                                v-model="cari"
                                type="search"
                                class="isian min-w-0 grow @4xl:w-64 @4xl:grow-0"
                                placeholder="Cari mapel atau guru"
                            >
                            <Link href="/operator/paket" class="tombol tombol-sekunder tombol-kecil">Daftar lengkap</Link>
                        </template>

                        <div class="flex flex-wrap gap-2 border-b border-slate-200 px-4 py-3 sm:px-5">
                            <button
                                v-for="satu in pilihanPil"
                                :key="satu.kunci"
                                type="button"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-full border px-3.5 text-sm font-medium sm:min-h-9"
                                :class="pil === satu.kunci
                                    ? 'border-merek-700 bg-merek-700 text-white'
                                    : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                                :aria-pressed="pil === satu.kunci"
                                @click="pil = satu.kunci"
                            >
                                {{ satu.nama }}
                                <span class="tabular-nums" :class="pil === satu.kunci ? 'text-white/80' : 'text-slate-500'">{{ satu.jumlah }}</span>
                            </button>

                            <button
                                v-if="pilihan"
                                type="button"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-merek-200 bg-merek-50 px-3.5 text-sm font-medium text-merek-700 sm:min-h-9"
                                :aria-label="'Lepas saringan ' + namaPilihan"
                                @click="pilihan = null"
                            >
                                {{ namaPilihan }}
                                <Ikon nama="tutup" kelas="h-4 w-4" />
                            </button>
                        </div>

                        <p v-if="! tersaring.length" class="px-4 py-8 text-center text-base text-slate-600 sm:px-5">
                            Tidak ada paket yang cocok.
                        </p>

                        <!-- Kartu di kotak sempit, tabel mulai 768 piksel lebar
                             kotak. Judul kolom kapital seperti rancangan, hanya
                             di tabel ini. -->
                        <ul v-if="tersaring.length" class="divide-y divide-slate-100 @3xl:hidden">
                            <li v-for="satu in tampil" :key="satu.id">
                                <Link :href="'/operator/paket/' + satu.id" class="block px-4 py-3 hover:bg-slate-50 sm:px-5">
                                    <span class="flex items-start justify-between gap-3">
                                        <span class="min-w-0">
                                            <span class="block font-semibold text-slate-900">{{ satu.mapel }}</span>
                                            <span class="block text-sm text-slate-500">{{ [bawahMapel(satu), satu.guru].filter(Boolean).join(' · ') }}</span>
                                        </span>
                                        <Ikon nama="lanjut" kelas="mt-0.5 h-5 w-5 shrink-0 text-slate-400" />
                                    </span>
                                    <span class="mt-2 flex flex-wrap items-center gap-2">
                                        <Lencana :warna="status(satu).warna" :centang="status(satu).centang">{{ status(satu).nama }}</Lencana>
                                        <Lencana v-if="satu.terlambat" warna="merah">Terlambat</Lencana>
                                    </span>
                                    <span v-if="satu.target" class="mt-2 flex items-center gap-3 text-sm text-slate-600 tabular-nums">
                                        <BatangSoal :jumlah="satu.jumlah_soal" :target="satu.target" class="grow" />
                                        {{ satu.jumlah_soal }}/{{ satu.target }} soal · {{ satu.jumlah_peserta }} peserta
                                    </span>
                                </Link>
                            </li>
                        </ul>

                        <table v-if="tersaring.length" class="hidden w-full @3xl:table">
                            <thead>
                                <tr class="kepala-tabel text-xs tracking-[.06em] uppercase">
                                    <th scope="col">Paket</th>
                                    <th scope="col">Guru</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Soal</th>
                                    <th scope="col" class="text-right">Peserta</th>
                                    <th scope="col"><span class="sr-only">Buka</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="satu in tampil" :key="satu.id" class="hover:bg-slate-50">
                                    <td class="py-3 pr-3 pl-5">
                                        <p class="font-semibold text-slate-900">{{ satu.mapel }}</p>
                                        <p class="text-sm text-slate-500">{{ bawahMapel(satu) }}</p>
                                    </td>
                                    <td class="px-3 py-3 text-slate-700">{{ satu.guru ?? '-' }}</td>
                                    <td class="px-3 py-3">
                                        <span class="flex flex-wrap gap-1.5">
                                            <Lencana :warna="status(satu).warna" :centang="status(satu).centang">{{ status(satu).nama }}</Lencana>
                                            <Lencana v-if="satu.terlambat" warna="merah">Terlambat</Lencana>
                                        </span>
                                    </td>
                                    <td class="px-3 py-3">
                                        <span v-if="satu.target" class="flex items-center gap-2 text-sm whitespace-nowrap text-slate-700 tabular-nums">
                                            {{ satu.jumlah_soal }}/{{ satu.target }}
                                            <BatangSoal :jumlah="satu.jumlah_soal" :target="satu.target" class="w-14" />
                                        </span>
                                        <span v-else class="text-sm text-slate-500">{{ satu.jumlah_soal }} soal</span>
                                    </td>
                                    <td class="px-3 py-3 text-right text-slate-700 tabular-nums">{{ satu.jumlah_peserta }}</td>
                                    <td class="py-3 pr-5 pl-3 text-right">
                                        <Link :href="'/operator/paket/' + satu.id" class="tombol tombol-sekunder tombol-kecil">Lihat</Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <div
                            v-if="tersaring.length"
                            class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 sm:px-5"
                        >
                            <p class="text-sm text-slate-600">Menampilkan {{ tampil.length }} dari {{ tersaring.length }} paket</p>

                            <nav v-if="jumlahHalaman > 1" class="flex items-center gap-1" aria-label="Halaman tabel paket">
                                <button
                                    type="button"
                                    class="flex size-10 items-center justify-center rounded-tombol text-slate-600 hover:bg-slate-100 disabled:opacity-40 disabled:hover:bg-transparent"
                                    :disabled="halaman === 1"
                                    aria-label="Halaman sebelumnya"
                                    @click="halaman--"
                                >
                                    <Ikon nama="kembali" kelas="h-4 w-4" />
                                </button>
                                <template v-for="(nomor, urut) in nomorHalaman(halaman, jumlahHalaman)" :key="urut">
                                    <span v-if="nomor === null" class="px-1 text-slate-400" aria-hidden="true">…</span>
                                    <button
                                        v-else
                                        type="button"
                                        class="flex size-10 items-center justify-center rounded-tombol text-sm tabular-nums"
                                        :class="nomor === halaman ? 'bg-merek-700 font-semibold text-white' : 'text-slate-700 hover:bg-slate-100'"
                                        :aria-current="nomor === halaman ? 'page' : undefined"
                                        @click="halaman = nomor"
                                    >
                                        {{ nomor }}
                                    </button>
                                </template>
                                <button
                                    type="button"
                                    class="flex size-10 items-center justify-center rounded-tombol text-slate-600 hover:bg-slate-100 disabled:opacity-40 disabled:hover:bg-transparent"
                                    :disabled="halaman === jumlahHalaman"
                                    aria-label="Halaman berikutnya"
                                    @click="halaman++"
                                >
                                    <Ikon nama="lanjut" kelas="h-4 w-4" />
                                </button>
                            </nav>
                        </div>
                    </KotakDaftar>
                </div>
            </template>
        </div>
    </Utama>
</template>
