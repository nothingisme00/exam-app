<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { KEADAAN } from '../../Komponen/BarisPeserta.vue'
import Ikon from '../../Komponen/Ikon.vue'
import IsianCari from '../../Komponen/IsianCari.vue'
import KartuPopup from '../../Komponen/KartuPopup.vue'
import KirimPesan from '../../Komponen/KirimPesan.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import Lencana from '../../Komponen/Lencana.vue'
import LinkBersama from '../../Komponen/LinkBersama.vue'
import PulihkanRuang from '../../Komponen/PulihkanRuang.vue'
import SelPantau from '../../Komponen/SelPantau.vue'
import TabelKelasJam from '../../Komponen/TabelKelasJam.vue'
import Utama from '../../Layouts/Utama.vue'
import { susunJadwalHari, titikMapel } from '../../jadwal.js'
import { salinTeks } from '../../salin.js'
import { JEDA_PANTAU_DETIK } from '../../keluarHalaman.js'
import { segarBerkala, segarDenganPenanda } from '../../segar.js'
import { tanya } from '../../tanya.js'
import { teksToken } from '../../token.js'
import TulisanTetap from '../../Komponen/TulisanTetap.vue'

// Operator melihat semua ruang hari ini dalam tabel kelas kali jam per
// jenjang, keputusan pemilik produk 2 Desember 2026, menggantikan deret kartu
// ruang beserta kotak Urutkan. Guru dan pengawas tetap melihat kartu sesi yang
// dia awasi.
const props = defineProps({
    sesi: { type: Array, required: true },
    // Baris tabel untuk operator, bentuknya sama dengan daftar Jadwal ujian
    // ditambah token dan angka keadaan. Rincian dan tombol tiap ruang dibaca
    // dari `sesi` lewat id.
    jadwal: { type: Array, default: () => [] },
    bisaCari: { type: Boolean, required: true },
    hariIni: { type: String, required: true },
    // Tanggal hari ini Y-m-d untuk alamat cetak.
    tanggal: { type: String, default: '' },
    // Siswa yang tidak dicentang pengawas di ruang yang belum ditutup. Ini
    // laporan pengawas, operator yang memutuskan boleh dari rumah atau tidak.
    tidakHadir: { type: Number, default: 0 },
    // Link pengawas bersama, tempat pengawas mengetik nama lalu memilih
    // ruangnya sendiri. Operator saja.
    linkBersama: { type: String, default: null },
    bisaBuatLink: { type: Boolean, default: false },
    // Mode pengawas dimatikan operator di Pengaturan, 27 November 2026.
    pakaiPengawas: { type: Boolean, default: true },
    // Sidik keadaan semua ruang hari ini, untuk operator.
    penanda: { type: String, default: null },
    // Pesan operator ke pengawas hari ini beserta tanda dibacanya, dan jumlah
    // ruang tujuan Kirim ke semua. 3 Desember 2026.
    pesanPengawas: { type: Array, default: () => [] },
    ruangDijaga: { type: Number, default: 0 },
})

const kata = ref('')

// Tanpa pengawas, token semua ruang dikirim operator ke grup WA guru.
const teksWa = computed(() => teksToken(props.sesi, props.hariIni))
const tersalin = ref(false)

async function salinToken() {
    if (await salinTeks(teksWa.value)) {
        tersalin.value = true
        setTimeout(() => (tersalin.value = false), 2000)
    }
}

function cari() {
    router.get('/pengawas/peserta', { cari: kata.value })
}

// Ruang yang perlu ditolong: ada siswa terkunci atau terputus. Tombolnya
// menyaring tabel ke ruang itu saja, pengganti urutan Perlu perhatian.
const bermasalah = (baris) => baris.terkunci > 0 || (baris.ringkasan.terputus ?? 0) > 0
const jumlahTolong = computed(() => props.jadwal.filter(bermasalah).length)
const hanyaTolong = ref(false)

watch(jumlahTolong, (jumlah) => {
    if (jumlah === 0) {
        hanyaTolong.value = false
    }
})

// Satu hari saja, jadi butir pertama.
const hari = computed(() => susunJadwalHari(hanyaTolong.value ? props.jadwal.filter(bermasalah) : props.jadwal)[0] ?? null)

// Satu jenjang tampil sekali lewat tombol X, XI, XII seperti Jadwal ujian.
// Jenjang yang ada siswa perlu ditolong bertitik merah, dan selama operator
// belum memilih, tab itu yang terbuka. Jenjang yang tersaring keluar jatuh ke
// jenjang pertama.
const jenjangDipilih = ref(null)

const perluTolong = (tabel) => tabel.kelas.some((baris) => Object.values(baris.sel).flat()
    .some((isi) => isi.terkunci > 0 || (isi.ringkasan.terputus ?? 0) > 0))

const tabelTampil = computed(() => hari.value?.jenjang.find((tabel) => tabel.nama === jenjangDipilih.value)
    ?? hari.value?.jenjang.find(perluTolong)
    ?? hari.value?.jenjang[0]
    ?? null)

const angkaId = (nilai) => nilai.toLocaleString('id-ID')

// Operator membuka dari kantor tanpa daftar hadir, misalnya pengawasnya belum
// datang. Hak operator sejak 9 Oktober 2026.
async function bukaLangsung(satu) {
    dipilih.value = null

    if (await tanya('Buka ' + satu.ruangan + ' tanpa daftar hadir? Semua ' + satu.jumlah_peserta + ' siswa dianggap hadir.', { tombol: 'Buka sesi' })) {
        router.post('/pengawas/sesi/' + satu.id + '/buka', {}, { preserveScroll: true })
    }
}

const LENCANA = {
    terjadwal: { warna: 'netral', kata: 'Belum dibuka' },
    berjalan: { warna: 'hijau', kata: 'Sedang berjalan' },
    // Jeda sejam sesudah jam selesai sebelum ruang ditutup sendiri.
    waktu_habis: { warna: 'kuning', kata: 'Waktu habis' },
    ditutup: { warna: 'biru', kata: 'Ditutup' },
    // Ditutup sebelum jam selesainya, biasanya tidak sengaja. Operator
    // memulihkannya lewat tombol di lembar ruang.
    ditutup_awal: { warna: 'kuning', kata: 'Ditutup lebih awal' },
}

function lencana(satu) {
    return LENCANA[satu.waktu_habis ? 'waktu_habis' : satu.ditutup_awal ? 'ditutup_awal' : satu.status]
}

// Ruang yang kartu Pulihkan ruangnya sedang terbuka.
const dipulihkan = ref(null)

function pulihkan(satu) {
    dipilih.value = null
    dipulihkan.value = satu
}

// Lembar kecil ruang yang diketuk di tabel. Isinya dibaca ulang tiap
// penyegaran lewat id, jadi angka dan tombolnya ikut berganti.
const dipilihId = ref(null)
const dipilih = computed({
    get: () => props.sesi.find((satu) => satu.id === dipilihId.value) ?? null,
    set: (nilai) => (dipilihId.value = nilai?.id ?? null),
})
const barisDipilih = computed(() => props.jadwal.find((satu) => satu.id === dipilihId.value) ?? null)

const tokenTersalin = ref(false)

async function salinSatuToken(satu) {
    if (await salinTeks(satu.ruangan + ': ' + satu.token)) {
        tokenTersalin.value = true
        setTimeout(() => (tokenTersalin.value = false), 2000)
    }
}

const WARNA_ANGKA = {
    merah: 'font-semibold text-red-700',
    kuning: 'text-amber-800',
    hijau: 'text-emerald-700',
    biru: 'text-merek-800',
}

// Angka nol tidak ditulis. Urutannya mengikuti KEADAAN, jadi terputus
// selalu paling depan.
function angka(ringkasan) {
    return Object.entries(KEADAAN)
        .filter(([nama]) => ringkasan[nama] > 0)
        .map(([nama, kabar]) => ({ nama, jumlah: ringkasan[nama], kata: kabar.kata.toLowerCase(), warna: WARNA_ANGKA[kabar.warna] }))
}

// Kartu Kirim pesan: tanpa ruang berarti semua ruang yang sedang dijaga.
const kirimTerbuka = ref(false)
const kirimKe = ref(null)

function bukaKirim(satu = null) {
    dipilih.value = null
    kirimKe.value = satu
    kirimTerbuka.value = true
}

// Tiga pesan terakhir, sisanya di balik Tampilkan semua.
const semuaPesan = ref(false)
const pesanTampil = computed(() => (semuaPesan.value ? props.pesanPengawas : props.pesanPengawas.slice(0, 3)))

function tandaDibaca(satu) {
    if (satu.jumlah === 1) {
        return satu.dibaca ? ['Dibaca', satu.dibaca_oleh, satu.dibaca_jam].filter(Boolean).join(' ') : 'Belum dibaca'
    }

    return satu.dibaca === satu.jumlah ? 'Dibaca semua ruang' : 'Dibaca ' + satu.dibaca + ' dari ' + satu.jumlah + ' ruang'
}

function belumDibaca(satu) {
    return satu.belum.length > 5
        ? satu.belum.slice(0, 5).join(', ') + ', dan ' + (satu.belum.length - 5) + ' lain'
        : satu.belum.join(', ')
}

// Bertanya penanda tiap 5 detik seperti papan pantau satu ruang, sejak 2
// Desember 2026. Lewat muat ulang Inertia, bukan alamat API baru, karena alamat
// API dikunci tujuh.
let hentikan = null

onMounted(() => {
    if (props.bisaCari) {
        hentikan = segarBerkala(
            segarDenganPenanda(router, ['sesi', 'jadwal', 'tidakHadir', 'pesanPengawas', 'ruangDijaga'], props.penanda),
            JEDA_PANTAU_DETIK,
        )
    }
})

onUnmounted(() => hentikan?.())
</script>

<template>
    <Utama
        :judul="bisaCari ? 'Pemantauan ujian' : 'Pengawasan'"
        :keterangan="hariIni"
        :lebar="bisaCari ? 'max-w-none' : 'max-w-3xl'"
    >
        <template v-if="bisaCari && sesi.length" #aksi>
            <!-- Di HP cukup ikon, supaya sebaris dengan Semua siswa hari ini. -->
            <button
                v-if="pakaiPengawas"
                type="button"
                class="tombol tombol-sekunder tombol-kecil max-sm:px-3"
                aria-label="Kirim pesan ke pengawas"
                title="Kirim pesan ke pengawas"
                @click="bukaKirim()"
            >
                <Ikon nama="pesan" kelas="h-5 w-5" />
                <span class="max-sm:hidden">Kirim pesan</span>
            </button>
            <Link href="/pengawas/hari-ini" class="tombol tombol-utama tombol-kecil">
                <Ikon nama="siswa" kelas="h-5 w-5" />
                Semua siswa hari ini
            </Link>
        </template>

        <div :class="bisaCari ? 'mx-auto max-w-6xl' : ''">
            <!-- Hari tanpa ujian tidak punya kotak daftar, tetapi siswa dari
                 ujian kemarin tetap perlu bisa dicari. -->
            <form v-if="bisaCari && ! sesi.length" class="mb-4 flex items-end gap-2" @submit.prevent="cari">
                <IsianCari id="cari-peserta" v-model="kata" class="grow" :tampak-label="false" label="Cari nama, username, atau NISN" placeholder="Nama, username, atau NISN" />
                <button type="submit" class="tombol tombol-sekunder shrink-0">Cari</button>
            </form>

            <p
                v-if="tidakHadir"
                class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
            >
                {{ tidakHadir }} siswa tidak hadir hari ini.
                <Link href="/pengawas/hari-ini?tidak-hadir=1" class="tombol tombol-sekunder tombol-kecil">Lihat</Link>
            </p>

            <!-- Kapan saja ada di halaman Jadwal ujian. Di sini hanya pada hari
                 ujian, supaya pagi itu operator tidak perlu pindah halaman. -->
            <LinkBersama v-if="bisaBuatLink && sesi.length && pakaiPengawas" :link="linkBersama" class="mb-4" />

            <!-- Pesan ke pengawas hari ini beserta ruang yang sudah membaca,
                 keputusan pemilik produk 3 Desember 2026. -->
            <section v-if="bisaCari && pakaiPengawas && pesanPengawas.length" class="kartu mb-4">
                <h2 class="text-base font-semibold">Pesan ke pengawas</h2>
                <ul class="mt-2 divide-y divide-slate-100">
                    <li v-for="satu in pesanTampil" :key="satu.kelompok" class="py-3 last:pb-0">
                        <p class="text-base whitespace-pre-line wrap-break-word">{{ satu.isi }}</p>
                        <p class="meta mt-1">
                            <span class="whitespace-nowrap tabular-nums">{{ satu.jam }}</span>
                            <span class="wrap-break-word">{{ satu.tujuan }}</span>
                            <span :class="satu.dibaca === satu.jumlah ? 'font-medium text-emerald-700' : 'font-medium text-amber-800'">{{ tandaDibaca(satu) }}</span>
                        </p>
                        <p v-if="satu.jumlah > 1 && satu.belum.length" class="mt-1 text-sm wrap-break-word text-slate-600">
                            Belum dibaca: {{ belumDibaca(satu) }}
                        </p>
                    </li>
                </ul>
                <button
                    v-if="pesanPengawas.length > 3"
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil mt-3"
                    @click="semuaPesan = ! semuaPesan"
                >
                    {{ semuaPesan ? 'Sembunyikan' : 'Tampilkan semua (' + pesanPengawas.length + ')' }}
                </button>
            </section>

            <!-- Tanpa pengawas tidak ada link. Token yang sudah terbit disalin
                 sekaligus untuk grup WA guru, keputusan pemilik produk 27
                 November 2026. Tombolnya baru muncul begitu ada token. -->
            <div
                v-if="bisaCari && ! pakaiPengawas"
                class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-2 rounded-xl border border-merek-200 bg-merek-50 px-4 py-3"
            >
                <p class="min-w-0 grow basis-48 text-base text-merek-800">Mode pengawas mati. Ruang terbuka sendiri 10 menit sebelum mulai.</p>
                <button v-if="teksWa" type="button" class="tombol tombol-utama tombol-kecil" @click="salinToken">
                    <Ikon nama="salin" kelas="h-5 w-5" />
                    <TulisanTetap :tulisan="['Salin semua token', 'Tersalin']" :tampil="tersalin ? 'Tersalin' : 'Salin semua token'" />
                </button>
                <Link href="/operator/pengaturan#pengawas" class="tombol tombol-sekunder tombol-kecil">Ubah</Link>
            </div>

            <Kosong v-if="sesi.length === 0 && bisaCari" judul="Tidak ada ujian hari ini" ikon="pantau">
                <template #aksi>
                    <Link href="/operator/sesi" class="tombol tombol-sekunder tombol-kecil">Lihat jadwal ujian</Link>
                </template>
            </Kosong>

            <Kosong
                v-else-if="sesi.length === 0"
                :judul="pakaiPengawas ? 'Tidak ada sesi yang Anda awasi' : 'Ujian di sekolah ini berjalan tanpa pengawas'"
                ikon="pantau"
            />

            <!-- Operator: tabel kelas kali jam per jenjang, di dalam kotak daftar
                 sejak 15 Desember 2026 bersama cari dan saringannya. -->
            <KotakDaftar v-else-if="bisaCari && hari" judul="Ruang hari ini" :jumlah="sesi.length" satuan="ruang">
                <template #saringan>
                    <div class="space-y-3">
                        <!-- Siswa yang datang ke meja panitia langsung dicari di
                             semua ruang. -->
                        <form class="flex items-end gap-2" @submit.prevent="cari">
                            <IsianCari id="cari-peserta" v-model="kata" class="grow" :tampak-label="false" label="Cari nama, username, atau NISN" placeholder="Nama, username, atau NISN" />
                            <button type="submit" class="tombol tombol-sekunder shrink-0">Cari</button>
                        </form>

                        <div v-if="hari.jenjang.length > 1" class="flex flex-wrap gap-2" role="group" aria-label="Jenjang">
                            <button
                                v-for="tabel in hari.jenjang"
                                :key="tabel.nama"
                                type="button"
                                class="tombol grow basis-0 px-2 sm:grow-0 sm:basis-auto sm:px-5"
                                :class="tabelTampil.nama === tabel.nama ? 'tombol-utama' : 'tombol-sekunder'"
                                :aria-pressed="tabelTampil.nama === tabel.nama"
                                @click="jenjangDipilih = tabel.nama"
                            >
                                <span v-if="tabel.nama.startsWith('Kelas ')"><span class="sr-only sm:not-sr-only">Kelas </span>{{ tabel.nama.replace('Kelas ', '') }}</span>
                                <span v-else>{{ tabel.nama }}</span>
                                <span class="text-sm font-normal opacity-80">{{ angkaId(tabel.siswa) }}</span>
                                <span v-if="perluTolong(tabel)" class="size-2.5 shrink-0 rounded-full bg-red-600 ring-2 ring-white" title="Ada siswa perlu ditolong">
                                    <span class="sr-only">Ada siswa perlu ditolong</span>
                                </span>
                            </button>
                        </div>
                    </div>
                </template>

                <template v-if="jumlahTolong" #cepat>
                    <button
                        type="button"
                        class="tekan inline-flex min-h-11 items-center gap-1.5 rounded-full border px-3.5 text-sm font-semibold sm:min-h-9"
                        :class="hanyaTolong ? 'border-red-400 bg-red-100 text-red-900' : 'border-red-200 bg-red-50 text-red-800 hover:border-red-300'"
                        :aria-pressed="hanyaTolong"
                        @click="hanyaTolong = ! hanyaTolong"
                    >
                        <Ikon nama="peringatan" kelas="h-4 w-4 shrink-0" />
                        {{ jumlahTolong }} ruang perlu ditolong
                    </button>
                </template>

                <div class="space-y-3 p-4 sm:px-5">
                    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                        <p class="text-sm text-slate-600">
                            <span v-if="hari.jenjang.length === 1" class="font-semibold text-slate-900">{{ tabelTampil.nama }} · </span>
                            <span class="whitespace-nowrap tabular-nums">{{ tabelTampil.jam }}</span> ·
                            <span class="whitespace-nowrap">{{ angkaId(tabelTampil.ruang) }} ruang</span> ·
                            <span class="whitespace-nowrap">{{ angkaId(tabelTampil.siswa) }} siswa</span>
                            <template v-if="pakaiPengawas && tabelTampil.tanpaPengawas">
                                · <span class="inline-flex items-center gap-1.5 font-medium whitespace-nowrap text-amber-700"><span class="size-2.5 rounded-full bg-amber-500" aria-hidden="true" />{{ angkaId(tabelTampil.tanpaPengawas) }} belum ada pengawas</span>
                            </template>
                        </p>
                        <!-- Cetak hari ini tanpa pindah ke Jadwal ujian, keputusan
                             pemilik produk 3 Desember 2026. Daftar hadir membuka
                             tab jenjang yang sedang dilihat, sama dengan Jadwal ujian. -->
                        <div class="flex flex-wrap gap-2">
                            <a
                                :href="'/pengawas/daftar-hadir/' + tanggal + (hari.jenjang.length > 1 ? '?jenjang=' + (tabelTampil.tingkat ?? 'lainnya') : '')"
                                target="_blank"
                                class="tombol tombol-sekunder tombol-kecil"
                            >
                                <Ikon nama="cetak" kelas="h-5 w-5" />
                                <span class="sm:hidden">Daftar hadir</span>
                                <span class="max-sm:hidden">Cetak daftar hadir</span>
                            </a>
                            <a
                                v-if="pakaiPengawas"
                                :href="'/pengawas/absen-pengawas/' + tanggal"
                                target="_blank"
                                class="tombol tombol-sekunder tombol-kecil"
                            >
                                <Ikon nama="cetak" kelas="h-5 w-5" />
                                <span class="sm:hidden">Absen pengawas</span>
                                <span class="max-sm:hidden">Cetak absen pengawas</span>
                            </a>
                        </div>
                    </div>

                    <TabelKelasJam :key="tabelTampil.nama" :tabel="tabelTampil" :titik="(mapel) => titikMapel(hari, mapel)">
                        <template #sel="{ isi, kelas }">
                            <SelPantau
                                :isi="isi"
                                :kelas="kelas"
                                :titik="(mapel) => titikMapel(hari, mapel)"
                                :pakai-pengawas="pakaiPengawas"
                                @pilih="dipilihId = $event"
                            />
                        </template>
                    </TabelKelasJam>
                </div>
            </KotakDaftar>

            <!-- Guru dan pengawas: kartu sesi yang dia awasi. -->
            <KotakDaftar v-else-if="! bisaCari" judul="Sesi saya" :jumlah="sesi.length" satuan="sesi">
                <ul class="divide-y divide-slate-100">
                    <li v-for="satu in sesi" :key="satu.id" class="px-4 py-4 sm:px-5">
                        <div class="sm:flex sm:items-center sm:gap-4">
                            <div class="min-w-0 grow">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-base font-semibold">{{ satu.nama }}</p>
                                    <Lencana :warna="lencana(satu).warna">{{ lencana(satu).kata }}</Lencana>
                                </div>
                                <p class="mt-1 text-base text-slate-600">
                                    {{ satu.ruangan }} · {{ satu.mulai }} - {{ satu.selesai }} ·
                                    {{ satu.jumlah_peserta }} peserta
                                </p>
                                <p v-if="satu.token" class="mt-1 text-base">
                                    Token <span class="font-semibold tabular-nums">{{ satu.token }}</span>
                                </p>
                            </div>

                            <div class="mt-3 flex flex-wrap gap-2 sm:mt-0 sm:shrink-0">
                                <p v-if="satu.bisa_dibuka_mulai" class="text-base text-slate-600">
                                    <span class="whitespace-nowrap">Daftar hadir mulai {{ satu.bisa_dibuka_mulai }}&nbsp;·</span> <span class="whitespace-nowrap">Token mulai {{ satu.bisa_dibuka_pada }}</span>
                                </p>
                                <!-- Bagi guru dan pengawas tombol ini hanya membuka papan
                                     pantau, jadi tidak bertulisan Buka sesi seperti
                                     tombol operator. 1 Desember 2026. -->
                                <Link
                                    v-else
                                    :href="'/pengawas/sesi/' + satu.id"
                                    class="tombol tombol-kecil"
                                    :class="satu.status === 'ditutup' ? 'tombol-sekunder' : 'tombol-utama'"
                                >
                                    Papan pantau
                                </Link>
                            </div>
                        </div>
                    </li>
                </ul>
            </KotakDaftar>
        </div>

        <!-- Lembar kecil ruang yang diketuk di tabel operator. -->
        <KartuPopup v-if="dipilih" lembar @tutup="dipilihId = null">
            <template #judul>
                <div class="mb-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-bold tracking-tight wrap-break-word">{{ dipilih.ruangan }}</h2>
                        <Lencana :warna="lencana(dipilih).warna">{{ lencana(dipilih).kata }}</Lencana>
                    </div>
                    <p class="mt-1 text-base text-slate-600">
                        <span class="whitespace-nowrap">{{ dipilih.mulai }} - {{ dipilih.selesai }}</span> ·
                        <span class="whitespace-nowrap">{{ dipilih.jumlah_peserta }} siswa</span>
                    </p>
                </div>
            </template>

            <dl class="space-y-2 text-base">
                <div v-if="barisDipilih?.kelas.length">
                    <dt class="text-sm text-slate-600">Kelas</dt>
                    <dd class="wrap-break-word">{{ barisDipilih.kelas.map((satu) => satu.nama + ' (' + satu.siswa + ')').join(', ') }}</dd>
                </div>
                <div v-if="barisDipilih?.mapel.length">
                    <dt class="text-sm text-slate-600">Mapel</dt>
                    <dd class="wrap-break-word">{{ barisDipilih.mapel.join(', ') }}</dd>
                </div>
                <div v-if="pakaiPengawas">
                    <dt class="text-sm text-slate-600">Pengawas</dt>
                    <dd :class="dipilih.pengawas ? '' : 'font-medium text-amber-700'">{{ dipilih.pengawas ?? 'Belum ada pengawas' }}</dd>
                </div>
                <div v-if="dipilih.token">
                    <dt class="text-sm text-slate-600">Token</dt>
                    <dd class="text-2xl font-bold tabular-nums">{{ dipilih.token }}</dd>
                </div>
                <div v-if="dipilih.terkunci || angka(dipilih.ringkasan).length">
                    <dt class="text-sm text-slate-600">Siswa</dt>
                    <dd>
                        <span v-if="dipilih.terkunci" class="font-semibold text-red-700">{{ dipilih.terkunci }} terkunci</span>
                        <template v-for="(isi, urut) in angka(dipilih.ringkasan)" :key="isi.nama">
                            <span v-if="urut > 0 || dipilih.terkunci" class="text-slate-400"> · </span>
                            <span :class="isi.warna">{{ isi.jumlah }} {{ isi.kata }}</span>
                        </template>
                    </dd>
                </div>
            </dl>

            <div class="mt-5 flex flex-wrap gap-2">
                <!-- Tanpa pengawas, ruang terbuka sendiri dan beranda yang
                     menyegar tiap 30 detik ikut membukanya. -->
                <p v-if="dipilih.terbuka_sendiri" class="w-full text-base text-slate-600">Terbuka sendiri pukul {{ dipilih.bisa_dibuka_pada }}</p>
                <!-- Buka sesi paling cepat 10 menit sebelum jam mulai, keputusan
                     pemilik produk 21 November 2026. -->
                <template v-else-if="dipilih.status === 'terjadwal'">
                    <button
                        type="button"
                        class="tombol tombol-utama tombol-kecil"
                        :disabled="dipilih.belum_bisa_dibuka"
                        @click="bukaLangsung(dipilih)"
                    >
                        Buka sesi
                    </button>
                    <p v-if="dipilih.belum_bisa_dibuka" class="w-full text-sm text-slate-600">Bisa dibuka mulai {{ dipilih.bisa_dibuka_pada }}</p>
                </template>
                <Link
                    :href="'/pengawas/sesi/' + dipilih.id"
                    class="tombol tombol-kecil"
                    :class="dipilih.status === 'berjalan' ? 'tombol-utama' : 'tombol-sekunder'"
                >
                    {{ dipilih.status === 'terjadwal' && ! dipilih.terbuka_sendiri ? 'Daftar hadir' : 'Papan pantau' }}
                </Link>
                <button v-if="dipilih.token" type="button" class="tombol tombol-sekunder tombol-kecil" @click="salinSatuToken(dipilih)">
                    <Ikon nama="salin" kelas="h-5 w-5" />
                    <TulisanTetap :tulisan="['Salin token', 'Tersalin']" :tampil="tokenTersalin ? 'Tersalin' : 'Salin token'" />
                </button>
                <button
                    v-if="pakaiPengawas && dipilih.status !== 'ditutup'"
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil"
                    @click="bukaKirim(dipilih)"
                >
                    <Ikon nama="pesan" kelas="h-5 w-5" />
                    Kirim pesan
                </button>
                <!-- Ruang yang salah dipegang atau tidak sengaja ditutup
                     pengawas, keputusan pemilik produk 30 November 2026. -->
                <button
                    v-if="dipilih.pulihkan"
                    type="button"
                    class="tombol tombol-kecil"
                    :class="dipilih.ditutup_awal ? 'tombol-utama' : 'tombol-sekunder'"
                    @click="pulihkan(dipilih)"
                >
                    {{ dipilih.pulihkan === 'lepas' ? 'Lepas pengawas' : 'Pulihkan ruang' }}
                </button>
            </div>

            <template #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="dipilihId = null">Tutup</button>
            </template>
        </KartuPopup>

        <KirimPesan v-if="kirimTerbuka" :sesi="kirimKe" :ruang-dijaga="ruangDijaga" @tutup="kirimTerbuka = false" />

        <PulihkanRuang
            v-if="dipulihkan"
            :sesi="dipulihkan"
            :mode="dipulihkan.pulihkan"
            :pengawas="dipulihkan.pengawas"
            :sudah-mulai="dipulihkan.sudah_mulai"
            @tutup="dipulihkan = null"
        />
    </Utama>
</template>
