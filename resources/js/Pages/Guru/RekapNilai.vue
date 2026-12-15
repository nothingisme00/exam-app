<script setup>
import { Link, router, useForm, useRemember } from '@inertiajs/vue3'
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue'
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import Ikon from '../../Komponen/Ikon.vue'
import { JENIS } from '../../Komponen/IsiSoal.vue'
import IsianCari from '../../Komponen/IsianCari.vue'
import KartuRilis from '../../Komponen/KartuRilis.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import Lencana from '../../Komponen/Lencana.vue'
import TeksRumus from '../../Komponen/TeksRumus.vue'
import Utama from '../../Layouts/Utama.vue'
import { layarLg } from '../../layar.js'
import { keadaanButir, kelompokRekap, urutkanSiswa } from '../../rekap.js'
import { pertanyaan } from '../../tanya.js'

const props = defineProps({
    paket: { type: Object, required: true },
    rekap: { type: Array, required: true },
    ringkasan: { type: Object, required: true },
    butir: { type: Array, required: true },
    pesertaCukup: { type: Boolean, required: true },
    pesertaMinimal: { type: Number, required: true },
    jumlahPerluDiperiksa: { type: Number, required: true },
    esaiBelumDikoreksi: { type: Number, required: true },
    jawabanDibuang: { type: Boolean, default: false },
    kolomJenis: { type: Array, default: () => [] },
    belumBisaCetak: { type: String, default: null },
    rilis: { type: Object, default: null },
})

const HURUF = ['A', 'B', 'C', 'D', 'E']
const TAB = [{ nilai: 'nilai', kata: 'Rekap nilai' }, { nilai: 'butir', kata: 'Analisis soal' }]

// ?tab=butir dari kartu Rilis yang menyebut soal mungkin salah kunci.
const tab = ref(new URLSearchParams(window.location.search).get('tab') === 'butir' ? 'butir' : 'nilai')

// Kartu Rilis nilai ke siswa, 8 Desember 2026. Periksa pindah ke tab Analisis
// soal di halaman ini, mulai dari soal yang paling bermasalah.
const rilisDibuka = ref(false)

const isianKkm = useForm({ kkm: props.paket.kkm ?? '' })

function simpanKkm() {
    isianKkm.put('/guru/paket/' + props.paket.id + '/kkm', { preserveScroll: true, onSuccess: () => isianKkm.defaults() })
}
const mengirim = ref(false)

function rilisNilai() {
    mengirim.value = true
    router.post('/guru/hasil/' + props.paket.id + '/rilis', {}, {
        preserveScroll: true,
        onFinish: () => {
            mengirim.value = false
            rilisDibuka.value = false
        },
    })
}

function periksaSoal() {
    rilisDibuka.value = false
    tab.value = 'butir'
    soalDipilih.value = { id: props.butir[0]?.soal_id ?? null }
}
const kata = ref('')
const perbaikan = ref(null)
const kunciBaru = ref([])

// Satu kelas sekali tampil dengan Sebelumnya dan Berikutnya, keputusan
// pemilik produk 4 Desember 2026. Pilihannya lewat useRemember, supaya
// kembali dari Lihat jawaban membuka kelas yang sama.
const kelompok = computed(() => kelompokRekap(props.rekap))
const pilihan = useRemember({
    jenjang: kelompok.value[0]?.kunci ?? null,
    kelas: kelompok.value[0]?.kelas[0]?.kunci ?? null,
}, 'rekap-kelas-' + props.paket.id)

const jenjangAktif = computed(() => kelompok.value.find((satu) => satu.kunci === pilihan.value.jenjang) ?? kelompok.value[0])
const daftarKelas = computed(() => jenjangAktif.value?.kelas ?? [])
const letak = computed(() => Math.max(0, daftarKelas.value.findIndex((satu) => satu.kunci === pilihan.value.kelas)))
const kelasAktif = computed(() => daftarKelas.value[letak.value])
const sebelumnya = computed(() => daftarKelas.value[letak.value - 1])
const berikutnya = computed(() => daftarKelas.value[letak.value + 1])

const mencari = computed(() => kata.value.trim() !== '')

// Urut nama, waktu, dan nilai lewat judul kolom, keputusan pemilik produk
// 6 Desember 2026. Bawaannya absen, jadi urut nilai hanya kalau guru sendiri
// menekan. Diingat bersama kelasnya saat kembali dari Lihat jawaban.
const urut = useRemember({ kolom: null, naik: true }, 'rekap-urut-' + props.paket.id)

// Nama mulai naik, waktu dan nilai mulai turun. Tekan kedua membalik, tekan
// ketiga kembali ke absen.
function urutLewat(kolom) {
    const awal = kolom === 'nama'

    if (urut.value.kolom !== kolom) {
        urut.value = { kolom, naik: awal }
    } else if (urut.value.naik === awal) {
        urut.value = { kolom, naik: ! awal }
    } else {
        urut.value = { kolom: null, naik: true }
    }
}

const arahKolom = (kolom) => (urut.value.kolom !== kolom ? 'none' : urut.value.naik ? 'ascending' : 'descending')

// Kotak pilihan urutan di HP, karena kartu HP tidak punya judul kolom.
const PILIHAN_URUT = [
    { nilai: 'absen', kata: 'No absen', kolom: null, naik: true },
    { nilai: 'nama', kata: 'Nama A-Z', kolom: 'nama', naik: true },
    { nilai: 'nama-turun', kata: 'Nama Z-A', kolom: 'nama', naik: false },
    { nilai: 'nilai-turun', kata: 'Nilai tertinggi', kolom: 'nilai', naik: false },
    { nilai: 'nilai-naik', kata: 'Nilai terendah', kolom: 'nilai', naik: true },
    { nilai: 'waktu-naik', kata: 'Waktu tercepat', kolom: 'waktu', naik: true },
    { nilai: 'waktu-turun', kata: 'Waktu terlama', kolom: 'waktu', naik: false },
]
const urutHp = computed({
    get: () => PILIHAN_URUT.find((satu) => satu.kolom === urut.value.kolom && satu.naik === urut.value.naik)?.nilai ?? 'absen',
    set: (nilai) => {
        const pilih = PILIHAN_URUT.find((satu) => satu.nilai === nilai)
        urut.value = { kolom: pilih.kolom, naik: pilih.naik }
    },
})

// Selama mencari, hasilnya dari seluruh paket, supaya siswa yang dicari tidak
// tersembunyi di kelas lain. Urutannya jenjang, kelas, lalu absen, kecuali
// guru memilih urutan lain.
const daftar = computed(() => {
    const cari = kata.value.trim().toLowerCase()
    const siswa = ! mencari.value
        ? kelasAktif.value?.siswa ?? []
        : kelompok.value
            .flatMap((satu) => satu.kelas.flatMap((isi) => isi.siswa))
            .filter((satu) => satu.nama.toLowerCase().includes(cari)
                || (satu.nomor_induk ?? satu.identitas).toLowerCase().startsWith(cari))

    return urutkanSiswa(siswa, urut.value.kolom, urut.value.naik)
})

const bilahKelas = ref(null)

function pilihJenjang(kunci) {
    pilihan.value = { jenjang: kunci, kelas: kelompok.value.find((satu) => satu.kunci === kunci)?.kelas[0]?.kunci ?? null }
    urut.value = { kolom: null, naik: true }
    nextTick(geserTab)
}

function pilihKelas(kelas) {
    if (! kelas || kelas === kelasAktif.value) {
        return
    }

    pilihan.value = { jenjang: jenjangAktif.value.kunci, kelas: kelas.kunci }
    // Kelas baru selalu mulai urut absen, permintaan pemilik produk
    // 6 Desember 2026. Pindah jenjang juga.
    urut.value = { kolom: null, naik: true }

    // Tombol bawah tabel dipakai sesudah menggulir sampai bawah, jadi kelas
    // berikutnya dibuka dari atasnya.
    if (bilahKelas.value && bilahKelas.value.getBoundingClientRect().top < 0) {
        bilahKelas.value.scrollIntoView({ block: 'start' })
    }

    nextTick(geserTab)
}

// Batang gulir disembunyikan di seluruh aplikasi, jadi tab aktif di ujung
// kanan HP digeser sendiri masuk pandangan. Mendatar saja, bukan
// scrollIntoView, yang ikut menggulir halaman kalau deretnya di bawah layar.
function geserTab() {
    const deret = bilahKelas.value?.querySelector('[role="tablist"]')
    const aktif = deret?.querySelector('[aria-selected="true"]')

    if (! aktif) {
        return
    }

    const kiri = aktif.offsetLeft - deret.offsetLeft

    if (kiri < deret.scrollLeft || kiri + aktif.offsetWidth > deret.scrollLeft + deret.clientWidth) {
        deret.scrollLeft = kiri - 8
    }
}

// Panah kiri dan kanan di papan ketik, pola LembarJawaban: pindah kelas di
// tab nilai, pindah soal di tab analisis. Tidak selagi mengetik, mencari,
// atau kartu tanya terbuka.
function tanganiTombol(peristiwa) {
    const mundur = peristiwa.key === 'ArrowLeft'

    if ((! mundur && peristiwa.key !== 'ArrowRight')
        || (tab.value === 'nilai' && mencari.value) || pertanyaan.value || rilisDibuka.value
        || ['INPUT', 'TEXTAREA', 'SELECT'].includes(peristiwa.target.tagName)
        || peristiwa.altKey || peristiwa.ctrlKey || peristiwa.metaKey || peristiwa.shiftKey) {
        return
    }

    if (tab.value === 'nilai') {
        pilihKelas(mundur ? sebelumnya.value : berikutnya.value)
    } else {
        pilihSoal(mundur ? soalSebelum.value : soalSesudah.value)
    }
}

onMounted(() => {
    window.addEventListener('keydown', tanganiTombol)
    // Kembali dari Lihat jawaban bisa membuka kelas di ujung kanan deret.
    geserTab()
})
onUnmounted(() => window.removeEventListener('keydown', tanganiTombol))

// Hanya yang jarang dan penting, tulisannya pendek supaya tetap sebaris
// dengan nama. Dikumpulkan oleh dibuang 4 Desember 2026 karena hampir semua
// siswa membawanya, dan tetap terbaca di Lihat jawaban dan Excel.
function penanda(satu) {
    return [
        satu.status !== 'dikumpulkan' && { kata: 'Belum mengumpulkan', warna: 'netral' },
        // Nilainya dihitung sama, hanya diberi tanda, keputusan pemilik
        // produk 5 Oktober 2026.
        satu.dari_rumah && { kata: 'Dari rumah', warna: 'netral' },
        satu.jumlah_keluar && { kata: 'Keluar ' + satu.jumlah_keluar + ' kali', warna: 'netral' },
        satu.pernah_dibuka_kembali && { kata: 'Dibuka kembali', warna: 'kuning' },
    ].filter(Boolean)
}

// Keterangan kartu HP. Bukan .meta, karena titik pemisah .meta pindah ke awal
// baris begitu terlipat di HP. Tanpa lama mengerjakan sejak 4 Desember 2026,
// karena tiga potongan terlipat dua baris di 360 piksel. Waktunya tetap di
// tabel laptop dan berkas Excel.
function keterangan(satu) {
    return [
        satu.nomor_induk ?? satu.identitas,
        ! props.jawabanDibuang && satu.jumlah_benar + ' benar',
        ! props.jawabanDibuang && satu.nilai !== null && salah(satu) + ' salah',
    ].filter(Boolean)
}

// Salah sama dengan cetak daftar nilai: soal dikerjakan dikurangi yang benar,
// jadi soal yang dikosongkan ikut salah.
// Benar dan Salah per tipe soal, permintaan pemilik produk 13 Desember 2026.
// kolomJenis kosong kalau paket hanya satu tipe. Esai berupa jumlah skornya.
// PG kompleks bisa bernilai sebagian, jadi ia dan Semua soal mendapat kolom
// Sebagian, dan Salah hanya yang bernilai nol atau dikosongkan.
const perTipe = computed(() => ! props.jawabanDibuang && props.kolomJenis.length > 0)
const adaSebagian = computed(() => perTipe.value && props.kolomJenis.some((tipe) => tipe.sebagian))
const angkaTipe = (satu, tipe) => satu.per_jenis?.[tipe.jenis] ?? 0
const sebagianTipe = (satu, tipe) => (tipe.sebagian ? satu.sebagian ?? 0 : 0)
const salahTipe = (satu, tipe) => Math.max(0, tipe.soal - angkaTipe(satu, tipe) - sebagianTipe(satu, tipe))
const skorEsai = (satu, tipe) => String(angkaTipe(satu, tipe)).replace('.', ',')
const salah = (satu) => (satu.nilai === null
    ? '-'
    : Math.max(0, props.paket.jumlah_soal - satu.jumlah_benar - (adaSebagian.value ? satu.sebagian ?? 0 : 0)))

// Batas wadah tabel lawan kartu menurut lebar tabelnya, diukur 13 Desember
// 2026: tanpa kolom per tipe 697 piksel, tiap tipe Benar dan Salah 126, esai
// 80, tiap kolom Sebagian sekitar 70. Dua tipe tanpa PG kompleks muat di
// laptop 1366 dengan bilah terbuka (wadah 998). Kelasnya ditulis utuh
// supaya Tailwind menemukannya.
const BATAS_TABEL = [
    [960, '@min-[60rem]:hidden', 'hidden @min-[60rem]:block'],
    [1088, '@min-[68rem]:hidden', 'hidden @min-[68rem]:block'],
    [1184, '@min-[74rem]:hidden', 'hidden @min-[74rem]:block'],
    [1312, '@min-[82rem]:hidden', 'hidden @min-[82rem]:block'],
]
const batasTabel = computed(() => {
    if (! perTipe.value) {
        return [0, '@3xl:hidden', 'hidden @3xl:block']
    }

    const lebar = 697 + (adaSebagian.value ? 70 : 0)
        + props.kolomJenis.reduce((jumlah, tipe) => jumlah + (tipe.soal === undefined ? 80 : 126 + (tipe.sebagian ? 70 : 0)), 0)

    return BATAS_TABEL.find(([batas]) => batas >= lebar) ?? BATAS_TABEL.at(-1)
})
const kelasHp = computed(() => batasTabel.value[1])
const kelasTabel = computed(() => batasTabel.value[2])

// Baris per tipe di kartu HP, tiap potongan tidak terlipat di tengah.
function rincianTipe(satu) {
    if (! perTipe.value || satu.nilai === null) {
        return []
    }

    return props.kolomJenis.map((tipe) => tipe.soal === undefined
        ? `${tipe.nama} ${skorEsai(satu, tipe)}/${tipe.maks}`
        : `${tipe.nama} ${angkaTipe(satu, tipe)} benar${tipe.sebagian ? ' ' + sebagianTipe(satu, tipe) + ' sebagian' : ''} ${salahTipe(satu, tipe)} salah`)
}

// 68.81 jadi "68,81", koma desimal Indonesia.
const desimal = (angka) => (angka === null || angka === undefined ? '-' : String(angka).replace('.', ','))

// Empat kotak angka berikon di kartu ringkasan, meniru empat kartu angka
// beranda guru, keputusan pemilik produk 4 Desember 2026.
const kotakRingkas = computed(() => {
    const waktu = props.rekap.map((satu) => satu.lama_menit).filter((menit) => menit !== null)

    return [
        { label: 'Rata-rata nilai', isi: desimal(props.ringkasan.rata_rata), ikon: 'hasil', warna: 'bg-merek-50 text-merek-700' },
        { label: 'Sudah dinilai', isi: props.ringkasan.sudah_dinilai, tambahan: '/' + props.ringkasan.peserta, ikon: 'centang', warna: 'bg-emerald-50 text-emerald-700' },
        { label: 'Kelas', isi: kelompok.value.reduce((jumlah, satu) => jumlah + satu.kelas.length, 0), ikon: 'kelas', warna: 'bg-violet-50 text-violet-700' },
        { label: 'Rata-rata waktu', isi: waktu.length ? Math.round(waktu.reduce((a, b) => a + b, 0) / waktu.length) : '-', tambahan: waktu.length ? ' menit' : '', ikon: 'sesi', warna: 'bg-orange-50 text-orange-700' },
    ]
})

const bisaDilihat = (satu) => ! props.jawabanDibuang && satu.status !== 'belum_masuk'
const alamatLembar = (satu) => '/guru/hasil/' + props.paket.id + '/peserta/' + satu.id

// Analisis soal berupa papan nomor dan rincian satu soal, keputusan pemilik
// produk 6 Desember 2026, menggantikan satu kartu besar per soal. Papan urut
// nomor, sedangkan server mengurut menurut masalahnya, jadi soal yang terbuka
// pertama kali adalah yang paling bermasalah. Ubin yang baik putih, bukan
// hijau, supaya warna hanya menandai yang perlu dikerjakan.
const KEADAAN = {
    periksa: { kata: 'Perlu diperiksa', lencana: 'merah', titik: 'bg-red-500', ubin: 'border-red-300 bg-red-50 text-red-800 hover:bg-red-100' },
    revisi: { kata: 'Perlu diperbaiki', lencana: 'kuning', titik: 'bg-amber-500', ubin: 'border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100' },
    baik: { kata: 'Baik', lencana: 'hijau', titik: 'border border-slate-300 bg-white', ubin: 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' },
}

const butirUrut = computed(() => [...props.butir].sort((a, b) => a.nomor - b.nomor))
const jumlahKeadaan = computed(() => {
    const hitung = { periksa: 0, revisi: 0, baik: 0 }
    props.butir.forEach((satu) => hitung[keadaanButir(satu)]++)

    return hitung
})

const soalDipilih = useRemember({ id: props.butir[0]?.soal_id ?? null }, 'rekap-soal-' + props.paket.id)

// Dibuka dari tombol Periksa soal kartu Rilis lewat ?tab=butir.
if (tab.value === 'butir') {
    soalDipilih.value = { id: props.butir[0]?.soal_id ?? null }
}

const letakSoal = computed(() => Math.max(0, butirUrut.value.findIndex((satu) => satu.soal_id === soalDipilih.value.id)))
const butirAktif = computed(() => butirUrut.value[letakSoal.value])
const soalSebelum = computed(() => butirUrut.value[letakSoal.value - 1])
const soalSesudah = computed(() => butirUrut.value[letakSoal.value + 1])
const rincian = ref(null)

function pilihSoal(satu) {
    if (! satu) {
        return
    }

    soalDipilih.value = { id: satu.soal_id }
    perbaikan.value = null

    // Di HP rinciannya di bawah papan, jadi digulir masuk pandangan.
    if (! layarLg.value) {
        nextTick(() => rincian.value?.scrollIntoView({ block: 'start' }))
    }
}

// 0.2 jadi "0,20", supaya angka analisis selalu sama panjang.
const duaAngka = (angka) => angka.toFixed(2).replace('.', ',')

// Daya beda bisa negatif, batangnya mulai dari nol.
const lebarBatang = (angka) => Math.round(Math.min(1, Math.max(0, angka)) * 100) + '%'
const warnaDayaBeda = (angka) => (angka < 0.2 ? 'text-red-700' : angka < 0.3 ? 'text-amber-700' : 'text-emerald-700')

function bukaPerbaikan(satu) {
    perbaikan.value = perbaikan.value === satu.soal_id ? null : satu.soal_id
    kunciBaru.value = satu.sebaran
        .map((pilih, urut) => (pilih.benar ? urut : null))
        .filter((urut) => urut !== null)
}

function simpanKunci(satu) {
    router.post('/guru/hasil/' + props.paket.id + '/perbaiki-kunci', {
        soal_id: satu.soal_id,
        pilihan_id: kunciBaru.value.map((urut) => satu.sebaran[urut].id),
    }, { preserveScroll: true, onSuccess: () => (perbaikan.value = null) })
}
</script>

<template>
    <Utama
        :judul="paket.judul"
        :atas-judul="paket.label"
        :lebar="perTipe ? 'max-w-7xl' : 'max-w-5xl'"
    >
        <template #aksi>
            <Link href="/guru/hasil" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali ke hasil
            </Link>
        </template>

        <!-- Kotak bersambung dua kolom sama lebar, pola jenis ujian di Setoran
             soal. Tulisannya dipendekkan, dan di bawah 320 piksel jaraknya
             dirapatkan, supaya tetap satu baris sampai 270 piksel. -->
        <div class="grid w-full grid-cols-2 sm:inline-grid sm:w-auto" role="group" aria-label="Tampilan">
            <button
                v-for="satu in TAB"
                :key="satu.nilai"
                type="button"
                class="tombol tombol-kecil rounded-none px-3 first:rounded-l-tombol last:rounded-r-tombol not-first:-ml-px max-[319px]:px-2 max-[319px]:text-sm sm:min-w-44"
                :class="tab === satu.nilai ? 'tombol-utama border border-merek-700' : 'tombol-sekunder'"
                :aria-pressed="tab === satu.nilai"
                @click="tab = satu.nilai"
            >
                {{ satu.kata }}
            </button>
        </div>

        <template v-if="tab === 'nilai'">
            <!-- Kartu ringkasan seperti beranda guru, keputusan pemilik produk
                 4 Desember 2026: tombol di kanan atas, lalu kotak angka
                 berikon. Rata-rata saja, tanpa nilai tertinggi dan terendah,
                 karena DESIGN.md melarang peringkat. -->
            <section class="kartu mt-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="judul-kelompok">Ringkasan</h2>

                    <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                        <!-- Pintu yang sama dengan daftar Hasil, supaya guru tidak
                             kembali ke sana hanya untuk merilis. -->
                        <button v-if="rilis" type="button" class="tombol tombol-utama tombol-kecil" @click="rilisDibuka = true">
                            Rilis nilai
                        </button>
                        <!-- Tautan biasa, karena tujuannya halaman cetak di luar
                             Inertia. Mati sampai nilainya tidak bisa berubah lagi,
                             keputusan pemilik produk 16 Oktober 2026. -->
                        <button v-if="belumBisaCetak" type="button" class="tombol tombol-sekunder tombol-kecil" disabled>
                            <Ikon nama="cetak" kelas="h-5 w-5" />
                            Cetak daftar nilai
                        </button>
                        <a
                            v-else
                            :href="'/guru/hasil/' + paket.id + '/cetak'"
                            target="_blank"
                            class="tombol tombol-sekunder tombol-kecil"
                        >
                            <Ikon nama="cetak" kelas="h-5 w-5" />
                            Cetak daftar nilai
                        </a>
                        <a :href="'/guru/hasil/' + paket.id + '/unduh'" class="tombol tombol-sekunder tombol-kecil">
                            <Ikon nama="unduh" kelas="h-5 w-5" />
                            Unduh Excel
                        </a>
                    </div>
                </div>

                <dl class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4" :class="{ 'lg:grid-cols-5': esaiBelumDikoreksi > 0 }">
                    <div v-for="satu in kotakRingkas" :key="satu.label" class="flex flex-col gap-3 rounded-2xl bg-slate-50 p-3 sm:p-4">
                        <span class="hidden size-10 shrink-0 items-center justify-center rounded-xl sm:flex" :class="satu.warna">
                            <Ikon :nama="satu.ikon" kelas="h-6 w-6" />
                        </span>
                        <div class="min-w-0">
                            <dt class="text-sm text-slate-600">{{ satu.label }}</dt>
                            <dd class="mt-0.5 text-2xl leading-tight font-bold whitespace-nowrap tabular-nums">
                                {{ satu.isi }}<span v-if="satu.tambahan" class="text-sm font-medium text-slate-600">{{ satu.tambahan }}</span>
                            </dd>
                        </div>
                    </div>
                    <div v-if="esaiBelumDikoreksi > 0" class="flex flex-col gap-3 rounded-2xl bg-amber-50 p-3 sm:p-4">
                        <span class="hidden size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-800 sm:flex">
                            <Ikon nama="ubah" kelas="h-6 w-6" />
                        </span>
                        <div class="min-w-0">
                            <dt class="text-sm text-slate-600">Esai menunggu</dt>
                            <dd class="text-2xl leading-tight font-bold tabular-nums text-amber-700">{{ esaiBelumDikoreksi }}</dd>
                        </div>
                    </div>
                </dl>

                <!-- KKM diisi guru kapan saja, juga sesudah diujikan, karena tidak
                     mengubah nilai. Dipakai Di bawah KKM di beranda, 8 Desember
                     2026. -->
                <form class="mt-4 flex flex-wrap items-end gap-2 border-t border-slate-200 pt-4" @submit.prevent="simpanKkm">
                    <label for="isian-kkm" class="w-full text-sm font-semibold text-slate-600 sm:w-auto sm:self-center">KKM</label>
                    <input
                        id="isian-kkm"
                        v-model="isianKkm.kkm"
                        type="text"
                        inputmode="numeric"
                        maxlength="3"
                        placeholder="Tidak wajib"
                        class="isian w-32"
                        :class="{ 'isian-salah': isianKkm.errors.kkm }"
                    >
                    <button type="submit" class="tombol tombol-sekunder tombol-kecil" :disabled="isianKkm.processing || ! isianKkm.isDirty">Simpan</button>
                    <p v-if="isianKkm.errors.kkm" class="w-full text-base text-red-700">{{ isianKkm.errors.kkm }}</p>
                </form>
            </section>
            <p v-if="belumBisaCetak" class="mt-2 text-sm text-slate-600">{{ belumBisaCetak }}</p>

            <!-- Cari, jenjang, dan kelas di dalam kotak daftar sejak 15 Desember
                 2026, mengikuti Paket soal. -->
            <KotakDaftar
                v-if="rekap.length"
                class="mt-4"
                judul="Daftar siswa"
                :jumlah="rekap.length"
                satuan="siswa"
                :aktif="mencari"
                @atur-ulang="kata = ''"
            >
                <!-- Kartu HP tidak punya judul kolom, jadi urutannya lewat kotak
                     pilihan. Isinya sama dengan judul kolom tabel. -->
                <template v-if="daftar.length > 1" #alat>
                    <label class="flex grow items-center gap-2" :class="kelasHp">
                        <span class="text-sm text-slate-600">Urutkan</span>
                        <select v-model="urutHp" class="isian min-w-0 grow py-2">
                            <option v-for="satu in PILIHAN_URUT" :key="satu.nilai" :value="satu.nilai">{{ satu.kata }}</option>
                        </select>
                    </label>
                </template>

                <template #saringan>
                    <div class="space-y-3">
                        <IsianCari
                            v-if="rekap.length > 10"
                            id="cari-siswa"
                            v-model="kata"
                            :tampak-label="false"
                            label="Cari siswa"
                            placeholder="Cari nama atau NISN"
                        />

                        <template v-if="! mencari && kelasAktif">
                            <!-- Tombol jenjang hanya kalau paketnya berisi lebih dari satu
                                 jenjang, pola tombol jenjang Jadwalkan ujian. -->
                            <div v-if="kelompok.length > 1" role="group" aria-label="Jenjang" class="segmen">
                                <button
                                    v-for="satu in kelompok"
                                    :key="satu.kunci ?? 'lainnya'"
                                    type="button"
                                    class="segmen-butir"
                                    :class="{ 'segmen-pilih': jenjangAktif.kunci === satu.kunci }"
                                    :aria-pressed="jenjangAktif.kunci === satu.kunci"
                                    @click="pilihJenjang(satu.kunci)"
                                >
                                    <span v-if="satu.kunci === null">{{ satu.nama }}</span>
                                    <span v-else><span class="sr-only sm:not-sr-only">Kelas </span>{{ satu.nama.replace('Kelas ', '') }}</span>
                                    <span class="text-sm font-normal opacity-80">{{ satu.jumlah }}</span>
                                </button>
                            </div>

                            <!-- Kotak bersambung yang bisa digeser, keputusan pemilik produk
                                 4 Desember 2026. Panah di sampingnya dibuang. Tombol bernama
                                 kelas di bawah tabel dan panah papan ketik tetap ada. -->
                            <div ref="bilahKelas" class="scroll-mt-24">
                                <div role="tablist" aria-label="Kelas" class="segmen">
                                    <button
                                        v-for="satu in daftarKelas"
                                        :key="satu.kunci ?? 'tanpa'"
                                        type="button"
                                        role="tab"
                                        class="segmen-butir"
                                        :class="{ 'segmen-pilih': satu === kelasAktif }"
                                        :aria-selected="satu === kelasAktif"
                                        @click="pilihKelas(satu)"
                                    >
                                        {{ satu.nama }}
                                    </button>
                                </div>
                            </div>

                            <p class="text-sm text-slate-600 tabular-nums">
                                <span class="whitespace-nowrap font-semibold text-slate-900">{{ kelasAktif.nama }}</span>
                                · <span class="whitespace-nowrap">{{ kelasAktif.jumlah }} siswa</span>
                                · <span class="whitespace-nowrap">{{ kelasAktif.sudah_dinilai }} sudah dinilai</span>
                                · <span class="whitespace-nowrap">Rata-rata kelas {{ desimal(kelasAktif.rata_rata) }}</span>
                            </p>
                        </template>
                    </div>
                </template>

                <p v-if="mencari && daftar.length === 0" class="px-4 py-8 text-center text-base text-slate-600 sm:px-5">
                    Tidak ada siswa yang cocok.
                </p>

                <!-- Seluruh kartu satu tautan ke Lihat jawaban, tanpa tombol
                     selebar kartu, supaya satu layar HP muat lebih banyak siswa. -->
                <DaftarGerak v-if="daftar.length" tag="ul" class="divide-y divide-slate-100" :class="kelasHp">
                    <li v-for="satu in daftar" :key="satu.id">
                        <component
                            :is="bisaDilihat(satu) ? Link : 'div'"
                            :href="bisaDilihat(satu) ? alamatLembar(satu) : undefined"
                            :aria-label="bisaDilihat(satu) ? 'Lihat jawaban ' + satu.nama : undefined"
                            class="flex items-center gap-3 px-4 py-3 sm:px-5"
                            :class="bisaDilihat(satu) ? 'tekan hover:bg-slate-50' : ''"
                        >
                            <span class="w-6 shrink-0 text-right text-sm text-slate-500 tabular-nums">{{ satu.absen ?? '' }}</span>
                            <div class="min-w-0 grow">
                                <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-base font-semibold">
                                    <span>{{ satu.nama }}</span>
                                    <Lencana v-for="tanda in penanda(satu)" :key="tanda.kata" :warna="tanda.warna">{{ tanda.kata }}</Lencana>
                                </p>
                                <p class="mt-0.5 text-sm text-slate-600 tabular-nums">
                                    <template v-if="mencari"><span class="whitespace-nowrap">{{ satu.kelas || 'Tanpa kelas' }}</span> · </template>
                                    <template v-for="(isi, ke) in keterangan(satu)" :key="ke">
                                        <template v-if="ke"> · </template><span class="whitespace-nowrap">{{ isi }}</span>
                                    </template>
                                </p>
                                <p v-if="rincianTipe(satu).length" class="mt-0.5 flex flex-wrap gap-x-3 text-sm text-slate-600 tabular-nums">
                                    <span v-for="isi in rincianTipe(satu)" :key="isi" class="whitespace-nowrap">{{ isi }}</span>
                                </p>
                            </div>
                            <span
                                class="shrink-0 text-lg font-bold tabular-nums"
                                :class="satu.nilai === null ? 'text-slate-400' : 'text-merek-700'"
                            >{{ desimal(satu.nilai) }}</span>
                            <Ikon v-if="bisaDilihat(satu)" nama="panah" kelas="h-5 w-5 shrink-0 text-slate-400" />
                            <span v-else class="w-5 shrink-0"></span>
                        </component>
                    </li>
                </DaftarGerak>

                <div v-if="daftar.length" :class="kelasTabel">
                    <table class="w-full border-collapse text-left text-base">
                        <thead>
                            <!-- Nama, Waktu, dan Nilai bisa ditekan untuk mengurutkan,
                                 keputusan pemilik produk 6 Desember 2026, pola judul
                                 kolom Setoran soal. -->
                            <tr class="kepala-tabel [&>th]:py-2 [&>th:last-child]:pr-4">
                                <th class="w-px text-right" :rowspan="perTipe ? 2 : 1">No</th>
                                <th :aria-sort="arahKolom('nama')" :rowspan="perTipe ? 2 : 1">
                                    <button type="button" class="-mx-2 inline-flex min-h-9 items-center gap-1 rounded-md px-2 font-semibold hover:bg-slate-100" @click="urutLewat('nama')">
                                        Nama
                                        <span aria-hidden="true" :class="urut.kolom === 'nama' ? '' : 'opacity-50'">{{ urut.kolom === 'nama' ? (urut.naik ? '↑' : '↓') : '↕' }}</span>
                                    </button>
                                </th>
                                <th v-if="mencari" :rowspan="perTipe ? 2 : 1">Kelas</th>
                                <th :rowspan="perTipe ? 2 : 1">NISN</th>
                                <template v-if="perTipe">
                                    <th v-for="tipe in kolomJenis" :key="tipe.jenis" :colspan="tipe.soal === undefined ? 1 : tipe.sebagian ? 3 : 2" class="text-center">{{ tipe.nama }}</th>
                                    <th :colspan="adaSebagian ? 3 : 2" class="text-center font-extrabold">Semua soal</th>
                                </template>
                                <template v-else-if="! jawabanDibuang">
                                    <th class="text-right">Benar</th>
                                    <th class="text-right">Salah</th>
                                </template>
                                <th v-for="kolom in ['waktu', 'nilai']" :key="kolom" class="text-right" :aria-sort="arahKolom(kolom)" :rowspan="perTipe ? 2 : 1">
                                    <button type="button" class="-mx-2 inline-flex min-h-9 items-center gap-1 rounded-md px-2 font-semibold hover:bg-slate-100" @click="urutLewat(kolom)">
                                        <span aria-hidden="true" :class="urut.kolom === kolom ? '' : 'opacity-50'">{{ urut.kolom === kolom ? (urut.naik ? '↑' : '↓') : '↕' }}</span>
                                        {{ kolom === 'waktu' ? 'Waktu' : 'Nilai' }}
                                    </button>
                                </th>
                                <th class="w-px" :rowspan="perTipe ? 2 : 1"><span class="sr-only">Lihat jawaban</span></th>
                            </tr>
                            <tr v-if="perTipe" class="kepala-tabel [&>th]:py-1.5">
                                <template v-for="tipe in kolomJenis" :key="tipe.jenis">
                                    <th v-if="tipe.soal === undefined" class="text-right">Skor /{{ tipe.maks }}</th>
                                    <template v-else>
                                        <th class="text-right">Benar</th>
                                        <th v-if="tipe.sebagian" class="text-right">Sebagian</th>
                                        <th class="text-right">Salah</th>
                                    </template>
                                </template>
                                <th class="text-right font-extrabold">Benar</th>
                                <th v-if="adaSebagian" class="text-right font-extrabold">Sebagian</th>
                                <th class="text-right font-extrabold">Salah</th>
                            </tr>
                        </thead>
                        <!-- Rapat seperti buku nilai, satu siswa satu baris dan
                             selang seling, keputusan pemilik produk 4 Desember
                             2026. Seluruh baris bisa diketuk, dan tautan di sel
                             terakhir untuk papan ketik dan pembaca layar. -->
                        <DaftarGerak tag="tbody" class="divide-y divide-slate-100">
                            <tr
                                v-for="satu in daftar"
                                :key="satu.id"
                                class="even:bg-slate-50 [&>td]:px-3 [&>td]:py-3 [&>td]:align-middle [&>td:first-child]:pl-5 [&>td:last-child]:pr-3"
                                :class="bisaDilihat(satu) ? 'cursor-pointer hover:bg-merek-50' : ''"
                                @click="bisaDilihat(satu) && router.visit(alamatLembar(satu))"
                            >
                                <td class="w-px text-right text-slate-500 tabular-nums">{{ satu.absen ?? '' }}</td>
                                <td>
                                    <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <span class="font-semibold">{{ satu.nama }}</span>
                                        <Lencana v-for="tanda in penanda(satu)" :key="tanda.kata" :warna="tanda.warna">{{ tanda.kata }}</Lencana>
                                    </p>
                                </td>
                                <td v-if="mencari" class="whitespace-nowrap">{{ satu.kelas || 'Tanpa kelas' }}</td>
                                <td class="whitespace-nowrap text-slate-600 tabular-nums">{{ satu.nomor_induk ?? satu.identitas }}</td>
                                <template v-if="perTipe">
                                    <template v-for="tipe in kolomJenis" :key="tipe.jenis">
                                        <td v-if="tipe.soal === undefined" class="text-right tabular-nums">{{ satu.nilai === null ? '-' : skorEsai(satu, tipe) }}</td>
                                        <template v-else>
                                            <td class="text-right tabular-nums">{{ satu.nilai === null ? '-' : angkaTipe(satu, tipe) }}</td>
                                            <td v-if="tipe.sebagian" class="text-right tabular-nums">{{ satu.nilai === null ? '-' : sebagianTipe(satu, tipe) }}</td>
                                            <td class="text-right tabular-nums">{{ satu.nilai === null ? '-' : salahTipe(satu, tipe) }}</td>
                                        </template>
                                    </template>
                                </template>
                                <!-- Semua soal sesudah kolom per tipe dan lebih tebal,
                                     permintaan pemilik produk 13 Desember 2026. -->
                                <td v-if="! jawabanDibuang" class="text-right tabular-nums" :class="perTipe ? 'font-bold' : ''">{{ satu.nilai === null ? '-' : satu.jumlah_benar }}</td>
                                <td v-if="adaSebagian" class="text-right font-bold tabular-nums">{{ satu.nilai === null ? '-' : satu.sebagian ?? 0 }}</td>
                                <td v-if="! jawabanDibuang" class="text-right tabular-nums" :class="perTipe ? 'font-bold' : ''">{{ salah(satu) }}</td>
                                <td class="whitespace-nowrap text-right text-slate-600 tabular-nums">
                                    {{ satu.lama_menit !== null ? satu.lama_menit + ' menit' : '-' }}
                                </td>
                                <!-- Tebal warna sekolah tanpa warna kategori, karena
                                     paket tidak punya KKM dan warna bisa terbaca lulus
                                     atau gagal. -->
                                <td
                                    class="text-right font-bold tabular-nums"
                                    :class="satu.nilai === null ? 'text-slate-400' : 'text-merek-700'"
                                >{{ desimal(satu.nilai) }}</td>
                                <td class="w-px">
                                    <Link
                                        v-if="bisaDilihat(satu)"
                                        :href="alamatLembar(satu)"
                                        :aria-label="'Lihat jawaban ' + satu.nama"
                                        title="Lihat jawaban"
                                        class="flex size-7 items-center justify-center rounded-tombol text-slate-400 hover:text-merek-700"
                                        @click.stop
                                    >
                                        <Ikon nama="panah" kelas="h-5 w-5" />
                                    </Link>
                                </td>
                            </tr>
                        </DaftarGerak>
                    </table>
                </div>

                <!-- Diulang di bawah tabel dengan nama kelas tujuannya, supaya guru
                     yang sudah menggulir sampai bawah tidak perlu naik lagi. -->
                <div v-if="! mencari && kelasAktif && daftarKelas.length > 1" class="flex flex-wrap justify-between gap-2 border-t border-slate-200 px-4 py-3 sm:px-5">
                    <button
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        :class="sebelumnya ? '' : 'invisible'"
                        :disabled="! sebelumnya"
                        @click="pilihKelas(sebelumnya)"
                    >
                        <Ikon nama="kembali" kelas="h-5 w-5 shrink-0" />
                        {{ sebelumnya?.nama }}
                    </button>
                    <button
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        :class="berikutnya ? '' : 'invisible'"
                        :disabled="! berikutnya"
                        @click="pilihKelas(berikutnya)"
                    >
                        {{ berikutnya?.nama }}
                        <Ikon nama="panah" kelas="h-5 w-5 shrink-0" />
                    </button>
                </div>
            </KotakDaftar>
        </template>

        <p v-else-if="jawabanDibuang" class="kartu mt-4 text-base text-slate-600">
            Jawaban mentah ujian ini sudah dibuang, jadi analisis soalnya tidak bisa
            dihitung lagi. Nilai dan rekapnya tetap ada.
        </p>

        <!-- Papan nomor dan rincian satu soal, keputusan pemilik produk
             6 Desember 2026. Dulu satu kartu besar per soal dan 30 soal
             memanjang belasan layar. -->
        <template v-else-if="butirAktif">
            <section class="kartu mt-4">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="judul-kelompok">Analisis soal</h2>
                    <p class="text-sm text-slate-600">{{ butir.length }} soal</p>
                </div>

                <dl class="mt-4 grid grid-cols-3 gap-2 sm:gap-3">
                    <div v-for="(isi, kunci) in KEADAAN" :key="kunci" class="rounded-2xl bg-slate-50 p-3 sm:p-4">
                        <dt class="flex items-center gap-2 text-sm text-slate-600">
                            <span class="size-2.5 shrink-0 rounded-full" :class="isi.titik"></span>
                            {{ isi.kata }}
                        </dt>
                        <dd class="mt-1 text-2xl leading-tight font-bold tabular-nums" :class="{ 'text-red-700': kunci === 'periksa' && jumlahKeadaan.periksa > 0 }">
                            {{ jumlahKeadaan[kunci] }}
                        </dd>
                    </div>
                </dl>

                <p v-if="jumlahPerluDiperiksa > 0" class="mt-3 text-sm text-red-800">
                    Daya beda negatif atau hampir tidak ada yang benar biasanya berarti kunci
                    jawabannya salah ketik. Periksa sebelum nilai dirilis.
                </p>
                <p v-if="! pesertaCukup" class="mt-3 text-sm text-slate-600">
                    Daya beda belum dihitung. Perlu paling sedikit {{ pesertaMinimal }} peserta.
                </p>
            </section>

            <div class="mt-4 grid gap-4 lg:grid-cols-[16rem_minmax(0,1fr)] lg:items-start">
                <!-- Ubin 44 piksel, enam sebaris di HP dan lima di samping
                     rincian mulai 1024 piksel. -->
                <section class="kartu lg:sticky lg:top-24" aria-labelledby="judul-nomor-soal">
                    <h2 id="judul-nomor-soal" class="judul-kelompok">Nomor soal</h2>
                    <div class="mt-3 grid grid-cols-6 gap-2 lg:grid-cols-5">
                        <button
                            v-for="satu in butirUrut"
                            :key="satu.soal_id"
                            type="button"
                            class="flex min-h-11 items-center justify-center rounded-tombol border text-base font-semibold tabular-nums transition-colors"
                            :class="[KEADAAN[keadaanButir(satu)].ubin, satu === butirAktif ? 'ring-2 ring-merek-700' : '']"
                            :aria-pressed="satu === butirAktif"
                            :aria-label="'Soal ' + satu.nomor + ', ' + KEADAAN[keadaanButir(satu)].kata"
                            @click="pilihSoal(satu)"
                        >
                            {{ satu.nomor }}
                        </button>
                    </div>
                </section>

                <article ref="rincian" class="kartu scroll-mt-24">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-bold">Soal {{ butirAktif.nomor }}</h2>
                        <Lencana :warna="KEADAAN[keadaanButir(butirAktif)].lencana">{{ KEADAAN[keadaanButir(butirAktif)].kata }}</Lencana>
                        <Lencana>{{ JENIS[butirAktif.jenis] ?? butirAktif.jenis }}</Lencana>
                    </div>
                    <p class="mt-3 text-base whitespace-pre-line wrap-break-word text-slate-800">
                        <TeksRumus :teks="butirAktif.teks" />
                    </p>

                    <div class="mt-5 grid gap-3" :class="{ 'sm:grid-cols-2': butirAktif.daya_beda !== null }">
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-sm text-slate-600">Tingkat kesukaran</p>
                            <p class="mt-1 flex items-baseline gap-2">
                                <span class="text-2xl font-bold tabular-nums">{{ duaAngka(butirAktif.kesukaran) }}</span>
                                <span class="text-base font-semibold">{{ butirAktif.label_kesukaran }}</span>
                            </p>
                            <!-- Batang 0 sampai 1 dengan garis di 0,30 dan 0,70,
                                 batas Sukar, Sedang, dan Mudah. -->
                            <div class="relative mt-3 h-2 overflow-hidden rounded-full bg-slate-200">
                                <span class="block h-full rounded-full bg-merek-700" :style="{ width: lebarBatang(butirAktif.kesukaran) }"></span>
                                <span class="absolute inset-y-0 left-[30%] w-0.5 bg-white"></span>
                                <span class="absolute inset-y-0 left-[70%] w-0.5 bg-white"></span>
                            </div>
                            <p class="mt-1 flex justify-between text-xs text-slate-500" aria-hidden="true">
                                <span>Sukar</span><span>Sedang</span><span>Mudah</span>
                            </p>
                            <p class="mt-2 text-sm text-slate-600">{{ butirAktif.saran_kesukaran }}</p>
                        </div>

                        <!-- Tanpa kotak kalau peserta kurang, karena ringkasan di
                             atas sudah menyebut alasannya. -->
                        <div v-if="butirAktif.daya_beda !== null" class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-sm text-slate-600">Daya beda</p>
                            <p class="mt-1 flex items-baseline gap-2">
                                <span class="text-2xl font-bold tabular-nums" :class="warnaDayaBeda(butirAktif.daya_beda)">{{ duaAngka(butirAktif.daya_beda) }}</span>
                                <span class="text-base font-semibold">{{ butirAktif.label_daya_beda }}</span>
                            </p>
                            <!-- Garis di 0,20, 0,30, dan 0,40, batas label
                                 di AnalisisButir. -->
                            <div class="relative mt-3 h-2 overflow-hidden rounded-full bg-slate-200">
                                <span class="block h-full rounded-full bg-merek-700" :style="{ width: lebarBatang(butirAktif.daya_beda) }"></span>
                                <span class="absolute inset-y-0 left-[20%] w-0.5 bg-white"></span>
                                <span class="absolute inset-y-0 left-[30%] w-0.5 bg-white"></span>
                                <span class="absolute inset-y-0 left-[40%] w-0.5 bg-white"></span>
                            </div>
                            <p class="mt-1 flex justify-between text-xs text-slate-500" aria-hidden="true">
                                <span>Rendah</span><span>Sangat baik</span>
                            </p>
                            <p class="mt-2 text-sm text-slate-600">{{ butirAktif.saran_daya_beda }}</p>
                        </div>
                    </div>

                    <p class="mt-3 text-sm text-slate-600 tabular-nums">
                        <template v-if="butirAktif.jenis === 'pgk'">
                            Benar penuh {{ butirAktif.jumlah_benar }} dari {{ butirAktif.jumlah_peserta }} siswa · sebagian {{ butirAktif.jumlah_sebagian ?? 0 }}
                        </template>
                        <template v-else>Benar {{ butirAktif.jumlah_benar }} dari {{ butirAktif.jumlah_peserta }} siswa</template>
                    </p>

                    <template v-if="butirAktif.sebaran.length">
                        <h3 class="mt-5 text-base font-semibold">Jawaban siswa</h3>
                        <ul class="mt-3 space-y-3">
                            <li
                                v-for="(pilih, nomor) in butirAktif.sebaran"
                                :key="pilih.id"
                                class="grid grid-cols-[2rem_minmax(0,1fr)_3.5rem] items-start gap-x-3"
                            >
                                <span
                                    class="flex size-8 items-center justify-center rounded-full text-sm font-bold"
                                    :class="pilih.benar ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700'"
                                >{{ HURUF[nomor] }}</span>
                                <div class="min-w-0">
                                    <p class="text-sm wrap-break-word text-slate-700">
                                        <TeksRumus :teks="pilih.teks" />
                                        <span v-if="pilih.benar" class="ml-1 font-semibold text-emerald-700">· Kunci</span>
                                        <span v-else-if="pilih.tidak_berfungsi" class="ml-1 text-slate-500">· Hampir tidak dipilih</span>
                                    </p>
                                    <img v-if="pilih.gambar" :src="pilih.gambar" :alt="'Gambar pilihan ' + HURUF[nomor]" loading="lazy" class="mt-1 block max-h-16 rounded-lg border border-slate-200">
                                    <span class="mt-1.5 block h-2 overflow-hidden rounded-full bg-slate-100">
                                        <span
                                            class="block h-full rounded-full"
                                            :class="pilih.benar ? 'bg-emerald-600' : 'bg-slate-400'"
                                            :style="{ width: pilih.persen + '%' }"
                                        ></span>
                                    </span>
                                </div>
                                <span class="pt-1 text-right text-sm font-semibold tabular-nums">{{ desimal(pilih.persen) }}%</span>
                            </li>
                        </ul>
                    </template>

                    <div v-if="butirAktif.jenis !== 'esai'" class="mt-5">
                        <button
                            v-if="perbaikan !== butirAktif.soal_id"
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil"
                            @click="bukaPerbaikan(butirAktif)"
                        >
                            <Ikon nama="ubah" kelas="h-5 w-5" />
                            Perbaiki kunci
                        </button>

                        <div v-else class="rounded-2xl border border-slate-200 p-4">
                            <p class="text-base font-semibold">Tandai jawaban yang benar</p>
                            <p class="mt-1 text-sm text-slate-600">
                                Nilai seluruh peserta dihitung ulang, dan perubahannya tercatat permanen.
                            </p>

                            <ul class="mt-3 space-y-2">
                                <li v-for="(pilih, nomor) in butirAktif.sebaran" :key="pilih.id">
                                    <label class="flex min-h-11 items-center gap-3">
                                        <!-- Pilihan ganda biasa satu kunci, keputusan
                                             pemilik produk 12 Oktober 2026. -->
                                        <input
                                            v-if="butirAktif.jenis !== 'pgk'"
                                            type="radio"
                                            :name="'kunci-' + butirAktif.soal_id"
                                            :checked="kunciBaru.includes(nomor)"
                                            class="h-5 w-5 shrink-0"
                                            @change="kunciBaru = [nomor]"
                                        >
                                        <input
                                            v-else
                                            v-model="kunciBaru"
                                            type="checkbox"
                                            :value="nomor"
                                            class="h-5 w-5 shrink-0"
                                        >
                                        <span class="text-base">
                                            {{ HURUF[nomor] }}. <TeksRumus :teks="pilih.teks" />
                                            <img v-if="pilih.gambar" :src="pilih.gambar" :alt="'Gambar pilihan ' + HURUF[nomor]" loading="lazy" class="mt-1 block max-h-24 rounded-lg border border-slate-200">
                                        </span>
                                    </label>
                                </li>
                            </ul>

                            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                                <button
                                    type="button"
                                    class="tombol tombol-utama"
                                    :disabled="kunciBaru.length === 0"
                                    @click="simpanKunci(butirAktif)"
                                >
                                    Simpan kunci dan hitung ulang
                                </button>
                                <button type="button" class="tombol tombol-sekunder" @click="perbaikan = null">
                                    Batal
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 flex justify-between gap-2 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil"
                            :class="soalSebelum ? '' : 'invisible'"
                            :disabled="! soalSebelum"
                            @click="pilihSoal(soalSebelum)"
                        >
                            <Ikon nama="kembali" kelas="h-5 w-5 shrink-0" />
                            Soal {{ soalSebelum?.nomor }}
                        </button>
                        <button
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil"
                            :class="soalSesudah ? '' : 'invisible'"
                            :disabled="! soalSesudah"
                            @click="pilihSoal(soalSesudah)"
                        >
                            Soal {{ soalSesudah?.nomor }}
                            <Ikon nama="panah" kelas="h-5 w-5 shrink-0" />
                        </button>
                    </div>
                </article>
            </div>
        </template>

        <KartuRilis
            v-if="rilisDibuka && rilis"
            :nama="paket.nama"
            :info="rilis"
            :mengirim="mengirim"
            @rilis="rilisNilai"
            @periksa="periksaSoal"
            @tutup="rilisDibuka = false"
        />
    </Utama>
</template>
