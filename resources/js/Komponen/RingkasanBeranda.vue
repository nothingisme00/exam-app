<script setup>
import { computed, onMounted, ref } from 'vue'
import Ikon from './Ikon.vue'
import { busur, perJenis, perJenjang, persenBulat, perStatus, potonganDonat, saringPaket } from '../beranda.js'
import { sebutUjian } from '../sebutan.js'
import { ESAI_PER_LEMBAR, hitungKertas, LEMBAR_PER_RIM, SOAL_PER_LEMBAR } from '../setoran.js'

// Sorotan utama beranda operator, permintaan pemilik produk 19 November 2026.
// Tiap potongan, baris legenda, dan batang bisa diklik untuk menyaring tabel
// Semua paket. Klik tidak menggulir sendiri, karena kartu ini di paling atas
// dan operator akan kehilangan grafiknya. Baris pilihan di dasar kartu yang
// membawa ke tabel, dan baris itu juga pengganti keterangan melayang di HP.
// SVG ditulis langsung tanpa pustaka grafik, supaya halaman tetap ringan.
const props = defineProps({
    paket: { type: Array, required: true },
    // Mapel yang belum ada paketnya, lihat SetoranSoal::belumAdaPaket. Ikut
    // batang dan kertas, tidak ikut donat status karena belum punya status.
    belumAdaPaket: { type: Array, default: () => [] },
    ringkasan: { type: Object, required: true },
    pilihan: { type: Object, default: null },
})

const emit = defineEmits(['pilih', 'lihat'])

const R = 64
const TEBAL = 18
const TEBAL_SOROT = 22

const status = computed(() => perStatus(props.paket))
const semua = computed(() => [...props.paket, ...props.belumAdaPaket])
const jenjang = computed(() => perJenjang(semua.value))
const jenis = computed(() => perJenis(semua.value, sebutUjian))
// Kartu kertas, lebih rinci sejak 21 November 2026 atas permintaan pemilik
// produk. Rumusnya hitungKertas di setoran.js.
const kertas = computed(() => hitungKertas(semua.value))
const angka = (nilai) => nilai.toLocaleString('id-ID')
const rim = computed(() => (kertas.value.total / LEMBAR_PER_RIM).toLocaleString('id-ID', { maximumFractionDigits: 1 }))
const persenHemat = computed(() => persenBulat(kertas.value.terhemat, kertas.value.total))
const kertasPerJenis = computed(() => Object.entries(kertas.value.perJenis).map(([kunci, total]) => sebutUjian(kunci) + ' ' + angka(total)))
const persen = computed(() => persenBulat(props.ringkasan.terkumpul, props.ringkasan.target))

// Batang hanya kalau lebih dari satu, kalau tidak angkanya sama dengan angka utama.
const kelompokBatang = computed(() => [
    { judul: 'Soal per jenjang', jenis: 'jenjang', isi: jenjang.value },
    { judul: 'Soal per jenis ujian', jenis: 'ujian', isi: jenis.value },
].filter((kelompok) => kelompok.isi.length > 1))

const potongan = computed(() =>
    potonganDonat(status.value, { celah: 0.06, ujung: TEBAL / 2 / R }).map((satu) => ({
        ...satu,
        // Jalur sepanjang nol tidak digambar browser, jadi titik diberi
        // panjang sangat kecil supaya ujung bulatnya tetap tampil.
        jalur: satu.titik
            ? `M ${titik(satu.tengah).join(' ')} l 0.01 0`
            : satu.penuh ? null : busur(80, 80, R, satu.mulai, satu.akhir),
    })))

function titik(sudut) {
    return [(80 + R * Math.sin(sudut)).toFixed(2), (80 - R * Math.cos(sudut)).toFixed(2)]
}

// Gerak saat muncul, sekali saja. Dimatikan lewat motion-reduce di kelasnya.
const muncul = ref(false)
onMounted(() => requestAnimationFrame(() => { muncul.value = true }))

function aktif(jenisPilihan, kunci) {
    return props.pilihan?.jenis === jenisPilihan && props.pilihan.kunci === kunci
}

const sorot = ref(null)

function disorot(jenisPilihan, kunci) {
    return aktif(jenisPilihan, kunci) || (sorot.value?.jenis === jenisPilihan && sorot.value.kunci === kunci)
}

// Yang memudar hanya teman sekelompok pilihan. Memilih status tidak
// memudarkan batang jenis ujian, karena batang itu tidak ikut tersaring.
function redup(jenisPilihan, kunci) {
    return props.pilihan?.jenis === jenisPilihan && ! aktif(jenisPilihan, kunci)
}

function pilih(jenisPilihan, kunci) {
    emit('pilih', aktif(jenisPilihan, kunci) ? null : { jenis: jenisPilihan, kunci })
}

function isiStatus(satu) {
    return { judul: satu.nama, isi: satu.jumlah + ' paket · ' + persenBulat(satu.jumlah, props.paket.length) + '%' }
}

function isiBatang(satu) {
    return { judul: satu.nama, isi: satu.terkumpul + ' dari ' + satu.target + ' soal · ' + persenBulat(satu.terkumpul, satu.target) + '%' }
}

// Keterangan melayang untuk tetikus dan papan ketik. Sentuhan dilewati,
// karena ketukan langsung memilih dan baris pilihan yang menjelaskannya.
const kartu = ref(null)
const keterangan = ref(null)

// Chrome di HP ikut memberi fokus ke tombol yang diketuk, jadi fokus sesudah
// sentuhan juga dilewati. Papan ketik menyalakannya lagi.
let lewatSentuhan = false

function catatPenunjuk(event) {
    lewatSentuhan = event.pointerType === 'touch'
}

function tampilkan(event, jenisPilihan, kunci, isi) {
    if (event.pointerType === 'touch' || (event.type === 'focus' && lewatSentuhan)) {
        return
    }

    const kotak = kartu.value.getBoundingClientRect()
    const sasaran = event.currentTarget.getBoundingClientRect()
    const x = sasaran.left + sasaran.width / 2 - kotak.left

    sorot.value = { jenis: jenisPilihan, kunci }
    keterangan.value = { ...isi, x: Math.min(Math.max(x, 96), kotak.width - 96), y: sasaran.top - kotak.top }
}

function sembunyikan() {
    sorot.value = null
    keterangan.value = null
}

const infoPilihan = computed(() => {
    const satu = props.pilihan

    if (! satu) {
        return null
    }

    const sumber = { status: status.value, jenjang: jenjang.value, ujian: jenis.value }[satu.jenis]
    const butir = sumber.find((isi) => isi.kunci === satu.kunci)
    const jumlah = saringPaket(props.paket, satu).length

    return {
        nama: butir?.nama ?? '',
        isi: satu.jenis === 'status' || ! butir ? jumlah + ' paket' : isiBatang(butir).isi + ' · ' + jumlah + ' paket',
        jumlah,
    }
})

function lebarBatang(satu) {
    return muncul.value ? persenBulat(satu.terkumpul, satu.target) + '%' : '0%'
}

const susunan = computed(() => {
    const batang = kelompokBatang.value.length > 0
    const adaKertas = kertas.value.total > 0

    // Kolom kertas selebar kolom batang sejak berisi rincian.
    if (batang && adaKertas) {
        return 'md:grid-cols-2 xl:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)_minmax(0,1fr)]'
    }

    return batang || adaKertas ? 'lg:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)]' : ''
})
</script>

<template>
    <div ref="kartu" class="kartu relative" @pointerdown.capture="catatPenunjuk" @keydown.capture="lewatSentuhan = false">
        <div class="grid gap-x-8 gap-y-6" :class="susunan">
            <!-- Angka utama, donat status, dan legenda. -->
            <div>
                <div class="flex flex-wrap items-center justify-between gap-6">
                    <div class="min-w-40">
                        <p class="text-5xl leading-none font-semibold tracking-tight text-merek-800 tabular-nums">
                            <template v-if="persen !== null">{{ persen }}<span class="text-3xl">%</span></template>
                            <template v-else>{{ ringkasan.jumlah_paket }}</template>
                        </p>
                        <p class="mt-2 text-base font-semibold text-slate-900">
                            {{ persen !== null ? 'soal terkumpul' : 'paket' }}
                        </p>
                        <p v-if="persen !== null" class="text-sm text-slate-600 tabular-nums">
                            {{ ringkasan.terkumpul }} dari {{ ringkasan.target }} soal · {{ ringkasan.jumlah_paket }} paket
                        </p>
                        <p v-if="belumAdaPaket.length" class="mt-1 text-sm text-red-700 tabular-nums">
                            {{ belumAdaPaket.length }} mapel belum ada paketnya
                        </p>
                    </div>

                    <!-- Donat dibaca lewat legenda yang bertulisan dan berangka,
                         jadi SVG-nya disembunyikan dari pembaca layar. -->
                    <svg
                        viewBox="0 0 160 160"
                        class="size-40 shrink-0 transition duration-[600ms] ease-laci motion-reduce:transition-none"
                        :class="muncul ? 'scale-100 opacity-100' : 'scale-90 opacity-0'"
                        aria-hidden="true"
                    >
                        <circle cx="80" cy="80" :r="R" fill="none" stroke="#f1f5f9" :stroke-width="TEBAL" />
                        <template v-for="satu in potongan" :key="satu.kunci">
                            <circle
                                v-if="satu.penuh"
                                cx="80" cy="80" :r="R" fill="none"
                                :stroke="satu.warna"
                                class="cursor-pointer transition-[stroke-width,opacity] duration-200 motion-reduce:transition-none"
                                :style="{ strokeWidth: disorot('status', satu.kunci) ? TEBAL_SOROT : TEBAL }"
                                :opacity="redup('status', satu.kunci) ? 0.25 : 1"
                                @pointerenter="tampilkan($event, 'status', satu.kunci, isiStatus(satu))"
                                @pointerleave="sembunyikan"
                                @click="pilih('status', satu.kunci)"
                            />
                            <path
                                v-else
                                :d="satu.jalur"
                                fill="none"
                                :stroke="satu.warna"
                                stroke-linecap="round"
                                class="cursor-pointer transition-[stroke-width,opacity] duration-200 motion-reduce:transition-none"
                                :style="{ strokeWidth: disorot('status', satu.kunci) ? TEBAL_SOROT : TEBAL }"
                                :opacity="redup('status', satu.kunci) ? 0.25 : 1"
                                @pointerenter="tampilkan($event, 'status', satu.kunci, isiStatus(satu))"
                                @pointerleave="sembunyikan"
                                @click="pilih('status', satu.kunci)"
                            />
                        </template>
                        <text x="80" y="80" text-anchor="middle" class="fill-slate-900 text-[30px] font-semibold tabular-nums">
                            {{ paket.length }}
                        </text>
                        <text x="80" y="100" text-anchor="middle" class="fill-slate-500 text-[13px]">paket</text>
                    </svg>
                </div>

                <ul class="mt-5 grid gap-x-4 gap-y-0.5 sm:grid-cols-2">
                    <li v-for="satu in status" :key="satu.kunci">
                        <button
                            type="button"
                            class="flex min-h-10 w-full items-center gap-2.5 rounded-tombol px-2.5 text-left text-base transition-colors hover:bg-slate-50 disabled:cursor-default disabled:hover:bg-transparent"
                            :class="{ 'opacity-40': redup('status', satu.kunci), 'bg-slate-100 hover:bg-slate-100': aktif('status', satu.kunci) }"
                            :disabled="satu.jumlah === 0 && ! aktif('status', satu.kunci)"
                            :aria-pressed="aktif('status', satu.kunci)"
                            @pointerenter="satu.jumlah && tampilkan($event, 'status', satu.kunci, isiStatus(satu))"
                            @pointerleave="sembunyikan"
                            @focus="satu.jumlah && tampilkan($event, 'status', satu.kunci, isiStatus(satu))"
                            @blur="sembunyikan"
                            @click="pilih('status', satu.kunci)"
                        >
                            <span class="size-3 shrink-0 rounded-full" :style="{ backgroundColor: satu.warna }" />
                            <span class="grow" :class="satu.jumlah === 0 ? 'text-slate-400' : 'text-slate-700'">{{ satu.nama }}</span>
                            <span class="tabular-nums" :class="satu.jumlah === 0 ? 'text-slate-400' : 'font-semibold text-slate-900'">{{ satu.jumlah }}</span>
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Batang soal per jenjang dan per jenis ujian. -->
            <div v-if="kelompokBatang.length" class="space-y-5">
                <div v-for="kelompok in kelompokBatang" :key="kelompok.jenis">
                    <h3 class="text-sm font-semibold text-slate-600">{{ kelompok.judul }}</h3>
                    <ul class="mt-2 space-y-1">
                        <li v-for="satu in kelompok.isi" :key="String(satu.kunci)">
                            <button
                                type="button"
                                class="block w-full rounded-tombol px-2.5 py-2 text-left transition-colors hover:bg-slate-50"
                                :class="{ 'opacity-40': redup(kelompok.jenis, satu.kunci), 'bg-slate-100 hover:bg-slate-100': aktif(kelompok.jenis, satu.kunci) }"
                                :aria-pressed="aktif(kelompok.jenis, satu.kunci)"
                                :aria-label="satu.nama + ', ' + isiBatang(satu).isi"
                                @pointerenter="tampilkan($event, kelompok.jenis, satu.kunci, isiBatang(satu))"
                                @pointerleave="sembunyikan"
                                @focus="tampilkan($event, kelompok.jenis, satu.kunci, isiBatang(satu))"
                                @blur="sembunyikan"
                                @click="pilih(kelompok.jenis, satu.kunci)"
                            >
                                <span class="flex items-baseline justify-between gap-3 text-sm">
                                    <span class="truncate font-medium text-slate-800">{{ satu.nama }}</span>
                                    <span class="shrink-0 tabular-nums text-slate-600">
                                        {{ satu.terkumpul }}/{{ satu.target }}
                                        <span class="font-semibold text-slate-900">· {{ persenBulat(satu.terkumpul, satu.target) }}%</span>
                                    </span>
                                </span>
                                <span class="mt-1.5 block h-2.5 overflow-hidden rounded-full bg-slate-100">
                                    <span
                                        class="block h-full rounded-full bg-merek-700 transition-[width] duration-[600ms] ease-laci motion-reduce:transition-none"
                                        :style="{ width: lebarBatang(satu) }"
                                    />
                                </span>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Perkiraan kertas kalau dicetak, rumusnya hitungKertas di setoran.js. -->
            <div
                v-if="kertas.total > 0"
                class="flex flex-col justify-center rounded-xl bg-merek-50 p-5 transition duration-[600ms] ease-laci motion-reduce:transition-none"
                :class="[kelompokBatang.length ? 'md:col-span-2 xl:col-span-1' : '', muncul ? 'opacity-100' : 'opacity-0']"
            >
                <span class="flex size-10 items-center justify-center rounded-xl bg-white text-merek-700">
                    <Ikon nama="cetak" kelas="h-5 w-5" />
                </span>
                <p class="mt-3 text-3xl leading-none font-semibold tracking-tight text-merek-800 tabular-nums">
                    {{ angka(kertas.total) }}
                </p>
                <p class="mt-1.5 text-base font-semibold text-slate-900">lembar kertas tidak perlu dicetak</p>

                <!-- Kalau labelnya terlipat dua baris, angkanya didorong ke
                     bawah supaya tetap sejajar. -->
                <dl class="mt-3 grid grid-cols-2 gap-2">
                    <div class="flex flex-col justify-between rounded-lg bg-white px-3 py-2">
                        <dt class="text-sm text-slate-600">Lembar soal</dt>
                        <dd class="text-base font-semibold tabular-nums">{{ angka(kertas.soal) }}</dd>
                    </div>
                    <div class="flex flex-col justify-between rounded-lg bg-white px-3 py-2">
                        <dt class="text-sm text-slate-600">Lembar jawaban</dt>
                        <dd class="text-base font-semibold tabular-nums">{{ angka(kertas.jawaban) }}</dd>
                    </div>
                </dl>

                <p class="mt-3 flex flex-wrap gap-x-1 text-sm text-slate-700 tabular-nums">
                    <span class="whitespace-nowrap">Setara {{ rim }} rim</span>
                    <span v-if="ringkasan.siswa" class="whitespace-nowrap">· {{ angka(ringkasan.siswa) }} siswa</span>
                </p>
                <p v-if="kertasPerJenis.length > 1" class="mt-0.5 flex flex-wrap gap-x-1 text-sm text-slate-700 tabular-nums">
                    <span v-for="(satu, urut) in kertasPerJenis" :key="satu" class="whitespace-nowrap">{{ urut ? '· ' : '' }}{{ satu }}</span>
                </p>

                <!-- Yang sudah benar terhemat, dari siswa yang sudah mengumpulkan. -->
                <div class="mt-3">
                    <div class="flex items-baseline justify-between gap-2 text-sm">
                        <span class="font-semibold text-slate-900 tabular-nums">{{ persenHemat }}% sudah terhemat</span>
                        <span class="text-slate-600 tabular-nums">{{ angka(kertas.terhemat) }} lembar</span>
                    </div>
                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-white" role="presentation">
                        <div class="h-full rounded-full bg-merek-700 transition-[width] duration-500" :style="{ width: persenHemat + '%' }" />
                    </div>
                </div>

                <p class="mt-3 text-sm text-slate-600">
                    {{ SOAL_PER_LEMBAR }} soal per lembar, 1 lembar jawaban, tambah 1 tiap {{ ESAI_PER_LEMBAR }} esai
                </p>
            </div>
        </div>

        <!-- Baris pilihan. Satu satunya jalan ke tabel sesudah memilih. -->
        <div
            v-if="infoPilihan"
            class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3"
            role="status"
        >
            <p class="grow text-base">
                <span class="font-semibold text-slate-900">{{ infoPilihan.nama }}</span>
                <span class="text-slate-600"> · {{ infoPilihan.isi }}</span>
            </p>
            <button v-if="infoPilihan.jumlah" type="button" class="tombol tombol-utama tombol-kecil" @click="emit('lihat')">
                Lihat {{ infoPilihan.jumlah }} paket
            </button>
            <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="emit('pilih', null)">Lepas</button>
        </div>

        <!-- Keterangan melayang. Melayang di atas halaman, jadi boleh berbayangan. -->
        <div
            v-if="keterangan"
            class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm whitespace-nowrap shadow-md"
            :style="{ left: keterangan.x + 'px', top: keterangan.y - 8 + 'px' }"
            aria-hidden="true"
        >
            <p class="font-semibold text-slate-900">{{ keterangan.judul }}</p>
            <p class="text-slate-600 tabular-nums">{{ keterangan.isi }}</p>
        </div>
    </div>
</template>
