<script setup>
import { Link, router, useRemember } from '@inertiajs/vue3'
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Lencana from '../../Komponen/Lencana.vue'
import TeksRumus from '../../Komponen/TeksRumus.vue'
import Utama from '../../Layouts/Utama.vue'
import { kelompokRekap } from '../../rekap.js'
import { tanyaRilis } from '../../rilis.js'
import { pertanyaan } from '../../tanya.js'
import { datar } from '../../soal/rumus.js'
import { sebutUjian } from '../../sebutan.js'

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
    belumBisaCetak: { type: String, default: null },
    rilis: { type: Object, default: null },
})

const HURUF = ['A', 'B', 'C', 'D', 'E']
const TAB = [{ nilai: 'nilai', kata: 'Rekap nilai' }, { nilai: 'butir', kata: 'Analisis soal' }]

// ?tab=butir dari kartu Rilis yang menyebut soal mungkin salah kunci.
const tab = ref(new URLSearchParams(window.location.search).get('tab') === 'butir' ? 'butir' : 'nilai')

async function rilisNilai() {
    const jawab = await tanyaRilis(props.paket.nama, props.rilis)

    if (jawab === 'rilis') {
        router.post('/guru/hasil/' + props.paket.id + '/rilis', {}, { preserveScroll: true })
    } else if (jawab === 'periksa') {
        tab.value = 'butir'
    }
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

// Selama mencari, hasilnya dari seluruh paket, supaya siswa yang dicari tidak
// tersembunyi di kelas lain. Urutannya tetap jenjang, kelas, lalu absen.
// Tidak pernah urut nilai, karena DESIGN.md melarang peringkat siswa.
const daftar = computed(() => {
    if (! mencari.value) {
        return kelasAktif.value?.siswa ?? []
    }

    const cari = kata.value.trim().toLowerCase()

    return kelompok.value
        .flatMap((satu) => satu.kelas.flatMap((isi) => isi.siswa))
        .filter((satu) => satu.nama.toLowerCase().includes(cari)
            || (satu.nomor_induk ?? satu.identitas).toLowerCase().startsWith(cari))
})

const bilahKelas = ref(null)

function pilihJenjang(kunci) {
    pilihan.value = { jenjang: kunci, kelas: kelompok.value.find((satu) => satu.kunci === kunci)?.kelas[0]?.kunci ?? null }
    nextTick(geserTab)
}

function pilihKelas(kelas) {
    if (! kelas) {
        return
    }

    pilihan.value = { jenjang: jenjangAktif.value.kunci, kelas: kelas.kunci }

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

// Panah kiri dan kanan di papan ketik, pola LembarJawaban, kecuali selagi
// mengetik, mencari, atau kartu tanya terbuka.
function tanganiTombol(peristiwa) {
    if (tab.value !== 'nilai' || mencari.value || pertanyaan.value
        || ['INPUT', 'TEXTAREA', 'SELECT'].includes(peristiwa.target.tagName)
        || peristiwa.altKey || peristiwa.ctrlKey || peristiwa.metaKey || peristiwa.shiftKey) {
        return
    }

    if (peristiwa.key === 'ArrowLeft') {
        pilihKelas(sebelumnya.value)
    } else if (peristiwa.key === 'ArrowRight') {
        pilihKelas(berikutnya.value)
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
    ].filter(Boolean)
}

const bisaDilihat = (satu) => ! props.jawabanDibuang && satu.status !== 'belum_masuk'
const alamatLembar = (satu) => '/guru/hasil/' + props.paket.id + '/peserta/' + satu.id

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
        :judul="paket.nama"
        :keterangan="paket.mapel + ' · ' + sebutUjian(paket.jenis_ujian)"
        lebar="max-w-5xl"
    >
        <template #aksi>
            <Link href="/guru/hasil" class="tombol tombol-sekunder tombol-kecil">Kembali ke hasil</Link>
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
            <!-- Satu kartu dengan angka berlabel, bukan deretan kartu angka. -->
            <div class="kartu mt-4 md:flex md:items-center md:gap-6">
                <dl class="grid grow grid-cols-2 gap-4 sm:flex sm:gap-10">
                    <div>
                        <dt class="text-sm text-slate-600">Rata rata</dt>
                        <dd class="angka-besar">{{ ringkasan.rata_rata ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-600">Sudah dinilai</dt>
                        <dd>
                            <span class="angka-besar">{{ ringkasan.sudah_dinilai }}</span>
                            <span class="text-base text-slate-600"> dari {{ ringkasan.peserta }}</span>
                        </dd>
                    </div>
                    <div v-if="esaiBelumDikoreksi > 0">
                        <dt class="text-sm text-slate-600">Esai menunggu</dt>
                        <dd class="text-2xl font-bold tabular-nums text-amber-700">{{ esaiBelumDikoreksi }}</dd>
                    </div>
                </dl>

                <div class="mt-4 flex flex-col gap-2 sm:flex-row md:mt-0 md:shrink-0">
                    <!-- Pintu yang sama dengan daftar Hasil, supaya guru tidak
                         kembali ke sana hanya untuk merilis. -->
                    <button v-if="rilis" type="button" class="tombol tombol-utama tombol-kecil" @click="rilisNilai">
                        Rilis nilai
                    </button>
                    <!-- Tautan biasa, karena tujuannya halaman cetak di luar Inertia.
                         Mati sampai nilainya tidak bisa berubah lagi, keputusan
                         pemilik produk 16 Oktober 2026. -->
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
                        Unduh rekap Excel
                    </a>
                </div>
            </div>
            <p v-if="belumBisaCetak" class="mt-2 text-sm text-slate-600">{{ belumBisaCetak }}</p>

            <input
                v-if="rekap.length > 10"
                v-model="kata"
                type="search"
                class="isian mt-4 sm:max-w-sm"
                placeholder="Cari nama atau NISN"
                aria-label="Cari siswa"
            >

            <p v-if="mencari && daftar.length === 0" class="kartu mt-4 text-center text-base text-slate-600">
                Tidak ada siswa yang cocok.
            </p>

            <template v-if="! mencari && kelasAktif">
                <!-- Tombol jenjang hanya kalau paketnya berisi lebih dari satu
                     jenjang, pola tombol jenjang Jadwalkan ujian. -->
                <div v-if="kelompok.length > 1" role="group" aria-label="Jenjang" class="mt-4 flex flex-wrap gap-2">
                    <button
                        v-for="satu in kelompok"
                        :key="satu.kunci ?? 'lainnya'"
                        type="button"
                        class="tombol grow basis-0 px-2 sm:grow-0 sm:basis-auto sm:px-5"
                        :class="jenjangAktif.kunci === satu.kunci ? 'tombol-utama' : 'tombol-sekunder'"
                        :aria-pressed="jenjangAktif.kunci === satu.kunci"
                        @click="pilihJenjang(satu.kunci)"
                    >
                        <span v-if="satu.kunci === null">{{ satu.nama }}</span>
                        <span v-else><span class="sr-only sm:not-sr-only">Kelas </span>{{ satu.nama.replace('Kelas ', '') }}</span>
                        <span class="text-sm font-normal opacity-80">{{ satu.jumlah }}</span>
                    </button>
                </div>

                <!-- Deret tab nama kelas yang bisa digeser, diapit tombol
                     Sebelumnya dan Berikutnya berikon, keputusan pemilik
                     produk 4 Desember 2026 yang menggantikan kotak pilihan. -->
                <div ref="bilahKelas" class="mt-4 flex scroll-mt-24 items-center gap-2">
                    <button
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil shrink-0 px-2.5"
                        aria-label="Kelas sebelumnya"
                        title="Kelas sebelumnya"
                        :disabled="! sebelumnya"
                        @click="pilihKelas(sebelumnya)"
                    >
                        <Ikon nama="kembali" kelas="h-5 w-5 shrink-0" />
                    </button>

                    <div role="tablist" aria-label="Kelas" class="flex min-w-0 grow gap-1.5 overflow-x-auto">
                        <button
                            v-for="satu in daftarKelas"
                            :key="satu.kunci ?? 'tanpa'"
                            type="button"
                            role="tab"
                            class="tombol tombol-kecil shrink-0 whitespace-nowrap"
                            :class="satu === kelasAktif ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-selected="satu === kelasAktif"
                            @click="pilihKelas(satu)"
                        >
                            {{ satu.nama }}
                        </button>
                    </div>

                    <button
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil shrink-0 px-2.5"
                        aria-label="Kelas berikutnya"
                        title="Kelas berikutnya"
                        :disabled="! berikutnya"
                        @click="pilihKelas(berikutnya)"
                    >
                        <Ikon nama="panah" kelas="h-5 w-5 shrink-0" />
                    </button>
                </div>

                <p class="mt-3 text-sm text-slate-600 tabular-nums">
                    <span class="whitespace-nowrap font-semibold text-slate-900">{{ kelasAktif.nama }}</span>
                    · <span class="whitespace-nowrap">{{ kelasAktif.jumlah }} siswa</span>
                    · <span class="whitespace-nowrap">{{ kelasAktif.sudah_dinilai }} sudah dinilai</span>
                    · <span class="whitespace-nowrap">Rata rata kelas {{ kelasAktif.rata_rata ?? '-' }}</span>
                </p>
            </template>

            <!-- Di HP tiap siswa satu kartu, pola TabelPaket. Tabelnya baru
                 mulai wadah 768 piksel, bukan layar md, sejak 28 November 2026,
                 karena di 1024 dengan bilah samping terbuka wadahnya 688. -->
            <div class="@container">
            <!-- Seluruh kartu satu tautan ke Lihat jawaban, tanpa tombol
                 selebar kartu, supaya satu layar HP muat lebih banyak siswa. -->
            <ul v-if="daftar.length" class="daftar mt-4 @3xl:hidden">
                <li v-for="satu in daftar" :key="satu.id">
                    <component
                        :is="bisaDilihat(satu) ? Link : 'div'"
                        :href="bisaDilihat(satu) ? alamatLembar(satu) : undefined"
                        :aria-label="bisaDilihat(satu) ? 'Lihat jawaban ' + satu.nama : undefined"
                        class="flex items-center gap-3 px-4 py-3"
                        :class="bisaDilihat(satu) ? 'transition-colors active:bg-slate-100' : ''"
                    >
                        <span class="w-6 shrink-0 text-right text-sm text-slate-500 tabular-nums">{{ satu.absen ?? '' }}</span>
                        <div class="min-w-0 grow">
                            <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-base font-semibold">
                                <span>{{ satu.nama }}</span>
                                <Lencana v-for="tanda in penanda(satu)" :key="tanda.kata" :warna="tanda.warna">{{ tanda.kata }}</Lencana>
                            </p>
                            <p class="mt-0.5 text-sm text-slate-600 tabular-nums">
                                <template v-if="mencari"><span class="whitespace-nowrap">{{ satu.kelas || 'Tanpa kelas' }}</span> · </template>
                                <template v-for="(isi, urut) in keterangan(satu)" :key="urut">
                                    <template v-if="urut"> · </template><span class="whitespace-nowrap">{{ isi }}</span>
                                </template>
                            </p>
                        </div>
                        <span
                            class="shrink-0 text-lg font-bold tabular-nums"
                            :class="satu.nilai === null ? 'text-slate-400' : ''"
                        >{{ satu.nilai ?? '-' }}</span>
                        <Ikon v-if="bisaDilihat(satu)" nama="panah" kelas="h-5 w-5 shrink-0 text-slate-400" />
                        <span v-else class="w-5 shrink-0"></span>
                    </component>
                </li>
            </ul>

            <div v-if="daftar.length" class="wadah-tabel mt-4 hidden @3xl:block">
                <table class="w-full border-collapse text-left text-base">
                    <thead>
                        <tr class="kepala-tabel [&>th:last-child]:pr-4">
                            <th class="w-px text-right">No</th>
                            <th>Nama</th>
                            <th v-if="mencari">Kelas</th>
                            <th>NISN</th>
                            <th v-if="! jawabanDibuang" class="text-right">Benar</th>
                            <th class="text-right">Waktu</th>
                            <th class="text-right">Nilai</th>
                            <th class="w-px"><span class="sr-only">Lihat jawaban</span></th>
                        </tr>
                    </thead>
                    <!-- Rapat seperti buku nilai, satu siswa satu baris dan
                         selang seling, keputusan pemilik produk 4 Desember
                         2026. Seluruh baris bisa diketuk, dan tautan di sel
                         terakhir untuk papan ketik dan pembaca layar. -->
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="satu in daftar"
                            :key="satu.id"
                            class="transition-colors even:bg-slate-50 [&>td]:px-3 [&>td]:py-2 [&>td]:align-middle [&>td:first-child]:pl-5 [&>td:last-child]:pr-3"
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
                            <td v-if="! jawabanDibuang" class="text-right tabular-nums">{{ satu.jumlah_benar }}</td>
                            <td class="whitespace-nowrap text-right text-slate-600 tabular-nums">
                                {{ satu.lama_menit !== null ? satu.lama_menit + ' menit' : '-' }}
                            </td>
                            <td
                                class="text-right font-bold tabular-nums"
                                :class="satu.nilai === null ? 'text-slate-400' : ''"
                            >{{ satu.nilai ?? '-' }}</td>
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
                    </tbody>
                </table>
            </div>
            </div>

            <!-- Diulang di bawah tabel dengan nama kelas tujuannya, supaya guru
                 yang sudah menggulir sampai bawah tidak perlu naik lagi. -->
            <div v-if="! mencari && kelasAktif && daftarKelas.length > 1" class="mt-4 flex flex-wrap justify-between gap-2">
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
        </template>

        <p v-else-if="jawabanDibuang" class="kartu mt-4 text-base text-slate-600">
            Jawaban mentah ujian ini sudah dibuang, jadi analisis soalnya tidak bisa
            dihitung lagi. Nilai dan rekapnya tetap ada.
        </p>

        <template v-else>
            <div
                v-if="jumlahPerluDiperiksa > 0"
                class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4"
            >
                <p class="text-base font-semibold text-red-800">
                    {{ jumlahPerluDiperiksa }} soal perlu Anda periksa sebelum nilai dirilis
                </p>
                <p class="mt-1 text-base text-red-800">
                    Daya bedanya negatif atau hampir tidak ada yang benar, yang biasanya
                    berarti kunci jawabannya salah ketik.
                </p>
            </div>

            <p
                v-if="! pesertaCukup"
                class="mt-4 rounded-xl border border-slate-300 bg-slate-100 px-4 py-3 text-base"
            >
                Peserta belum cukup untuk menghitung daya beda. Perlu paling sedikit
                {{ pesertaMinimal }} peserta.
            </p>

            <ul class="mt-4 space-y-3">
                <li
                    v-for="satu in butir"
                    :key="satu.soal_id"
                    class="rounded-2xl border-2 bg-white p-4 sm:p-6"
                    :class="satu.perlu_diperiksa ? 'border-red-300' : 'border-slate-200/80'"
                >
                    <!-- Nomor soal sungguhan dari server. Urutan kartu ini
                         menurut masalahnya, bukan nomor soal. -->
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-semibold">Nomor {{ satu.nomor }}</h2>
                        <Lencana v-if="satu.perlu_diperiksa" warna="merah">Perlu diperiksa</Lencana>
                    </div>
                    <p class="mt-1 line-clamp-2 text-base text-slate-700">{{ datar(satu.teks) }}</p>

                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-sm text-slate-600">Tingkat kesukaran</p>
                            <p class="mt-0.5 text-base">
                                <span class="text-lg font-semibold tabular-nums">{{ satu.kesukaran }}</span>
                                · {{ satu.label_kesukaran }}
                            </p>
                            <p class="mt-1 text-sm text-slate-600">{{ satu.saran_kesukaran }}</p>
                        </div>

                        <div v-if="satu.daya_beda !== null" class="rounded-lg bg-slate-50 p-3">
                            <p class="text-sm text-slate-600">Daya beda</p>
                            <p class="mt-0.5 text-base">
                                <span
                                    class="text-lg font-semibold tabular-nums"
                                    :class="satu.daya_beda < 0 ? 'text-red-700' : ''"
                                >{{ satu.daya_beda }}</span>
                                · {{ satu.label_daya_beda }}
                            </p>
                            <p class="mt-1 text-sm text-slate-600">{{ satu.saran_daya_beda }}</p>
                        </div>
                    </div>

                    <!-- Huruf, batang, dan persen saja dalam satu baris.
                         Keterangan turun ke bawah batang, kalau tidak di HP
                         batangnya terdorong habis dan tulisannya terpotong. -->
                    <ul v-if="satu.sebaran.length" class="mt-4 space-y-2">
                        <li
                            v-for="(pilih, nomor) in satu.sebaran"
                            :key="nomor"
                            class="grid grid-cols-[1.5rem_minmax(0,1fr)_3.5rem] items-center gap-x-3"
                        >
                            <span
                                class="text-base font-semibold"
                                :class="pilih.benar ? 'text-emerald-700' : 'text-slate-600'"
                            >{{ HURUF[nomor] }}</span>

                            <span class="h-3 overflow-hidden rounded-full bg-slate-100">
                                <span
                                    class="block h-full"
                                    :class="pilih.benar ? 'bg-emerald-600' : 'bg-slate-400'"
                                    :style="{ width: pilih.persen + '%' }"
                                ></span>
                            </span>

                            <span class="text-right text-base tabular-nums">{{ pilih.persen }}%</span>

                            <!-- Pengecoh yang hampir tidak dipilih siapapun
                                 sebaiknya diganti. Ditulis dengan kata guru,
                                 bukan istilah pengecoh tidak berfungsi. -->
                            <span v-if="pilih.benar" class="col-span-2 col-start-2 text-sm font-semibold text-emerald-700">Kunci</span>
                            <span v-else-if="pilih.tidak_berfungsi" class="col-span-2 col-start-2 text-sm text-slate-500">
                                Hampir tidak dipilih
                            </span>
                        </li>
                    </ul>

                    <div v-if="satu.jenis !== 'esai'" class="mt-4">
                        <button
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil"
                            @click="bukaPerbaikan(satu)"
                        >
                            Perbaiki kunci
                        </button>
                    </div>

                    <div v-if="perbaikan === satu.soal_id" class="mt-3 rounded-xl border border-slate-200 p-4">
                        <p class="text-base font-medium">Tandai jawaban yang benar</p>
                        <p class="mt-1 text-base text-slate-600">
                            Nilai seluruh peserta dihitung ulang, dan perubahannya tercatat permanen.
                        </p>

                        <ul class="mt-3 space-y-2">
                            <li v-for="(pilih, nomor) in satu.sebaran" :key="nomor">
                                <label class="flex items-center gap-3">
                                    <!-- Pilihan ganda biasa satu kunci, keputusan
                                         pemilik produk 12 Oktober 2026. -->
                                    <input
                                        v-if="satu.jenis !== 'pgk'"
                                        type="radio"
                                        :name="'kunci-' + satu.soal_id"
                                        :checked="kunciBaru.includes(nomor)"
                                        class="h-5 w-5"
                                        @change="kunciBaru = [nomor]"
                                    >
                                    <input
                                        v-else
                                        v-model="kunciBaru"
                                        type="checkbox"
                                        :value="nomor"
                                        class="h-5 w-5"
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
                                @click="simpanKunci(satu)"
                            >
                                Simpan kunci dan hitung ulang
                            </button>
                            <button type="button" class="tombol tombol-sekunder" @click="perbaikan = null">
                                Batal
                            </button>
                        </div>
                    </div>
                </li>
            </ul>
        </template>
    </Utama>
</template>
