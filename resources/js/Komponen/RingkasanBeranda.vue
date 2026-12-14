<script setup>
import { Link } from '@inertiajs/vue3'
import { computed, onMounted, ref } from 'vue'
import { perJenis, perJenjang, persenBulat, perStatus, saringPaket } from '../beranda.js'
import { sebutUjian } from '../sebutan.js'
import { ESAI_PER_LEMBAR, hitungKertas, LEMBAR_PER_RIM, SOAL_PER_LEMBAR } from '../setoran.js'

// Dua kartu beranda operator mengikuti rancangan Opsi A pilihan pemilik produk
// 14 Desember 2026: Kemajuan soal dan Penghematan kertas. Batang bertumpuk
// status menggantikan donat 19 November. Tiap potongan, baris legenda, dan
// batang tetap menyaring tabel Paket soal saat diklik, tanpa menggulir. Baris
// pilihan di dasar kartu yang membawa ke tabel.
const props = defineProps({
    paket: { type: Array, required: true },
    ringkasan: { type: Object, required: true },
    pilihan: { type: Object, default: null },
})

const emit = defineEmits(['pilih', 'lihat'])

const status = computed(() => perStatus(props.paket))
const adaStatus = computed(() => status.value.filter((satu) => satu.jumlah > 0))
const jenjang = computed(() => perJenjang(props.paket))
const jenis = computed(() => perJenis(props.paket, sebutUjian))
const kertas = computed(() => hitungKertas(props.paket))
const angka = (nilai) => nilai.toLocaleString('id-ID')
const rim = computed(() => (kertas.value.total / LEMBAR_PER_RIM).toLocaleString('id-ID', { maximumFractionDigits: 1 }))
const persenHemat = computed(() => persenBulat(kertas.value.terhemat, kertas.value.total))
const kertasPerJenis = computed(() => Object.entries(kertas.value.perJenis).map(([kunci, total]) => sebutUjian(kunci) + ' ' + angka(total)))

// Batang hanya kalau lebih dari satu, kalau tidak angkanya sama dengan kartu
// Soal terkumpul di atasnya.
const kelompokBatang = computed(() => [
    { judul: 'Soal per jenjang', jenis: 'jenjang', isi: jenjang.value },
    { judul: 'Soal per jenis ujian', jenis: 'ujian', isi: jenis.value },
].filter((kelompok) => kelompok.isi.length > 1))

// Gerak saat muncul, sekali saja. Dimatikan lewat motion-reduce di kelasnya.
const muncul = ref(false)
onMounted(() => requestAnimationFrame(() => { muncul.value = true }))

function aktif(jenisPilihan, kunci) {
    return props.pilihan?.jenis === jenisPilihan && props.pilihan.kunci === kunci
}

// Yang memudar hanya teman sekelompok pilihan.
function redup(jenisPilihan, kunci) {
    return props.pilihan?.jenis === jenisPilihan && ! aktif(jenisPilihan, kunci)
}

function pilih(jenisPilihan, kunci) {
    emit('pilih', aktif(jenisPilihan, kunci) ? null : { jenis: jenisPilihan, kunci })
}

const isiBatang = (satu) => satu.terkumpul + ' dari ' + satu.target + ' soal · ' + persenBulat(satu.terkumpul, satu.target) + '%'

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
        isi: satu.jenis === 'status' || ! butir ? jumlah + ' paket' : isiBatang(butir) + ' · ' + jumlah + ' paket',
        jumlah,
    }
})

const lebar = (nilai) => (muncul.value ? nilai + '%' : '0%')
</script>

<template>
    <div class="grid gap-5" :class="{ 'lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]': kertas.total > 0 }">
        <section class="kartu">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">Kemajuan soal</h2>
                <Link href="/operator/setoran" class="tombol tombol-sekunder tombol-kecil">Pengumpulan soal</Link>
            </div>

            <div class="mt-4 flex items-baseline justify-between gap-3 text-sm">
                <h3 class="font-semibold text-slate-600">Status paket</h3>
                <span class="text-slate-600 tabular-nums">{{ paket.length }} paket</span>
            </div>

            <!-- Batang bertumpuk dibaca lewat legenda yang bertulisan dan
                 berangka, jadi tiap potongan cukup title dan aria-label. -->
            <div class="mt-2 flex h-3 gap-0.5 overflow-hidden rounded-full bg-slate-100">
                <button
                    v-for="satu in adaStatus"
                    :key="satu.kunci"
                    type="button"
                    class="h-full transition-[width,opacity] duration-[600ms] ease-laci first:rounded-l-full last:rounded-r-full motion-reduce:transition-none"
                    :class="{ 'opacity-30': redup('status', satu.kunci) }"
                    :style="{ width: lebar((satu.jumlah / paket.length) * 100), backgroundColor: satu.warna }"
                    :title="satu.nama + ' · ' + satu.jumlah + ' paket'"
                    :aria-label="satu.nama + ', ' + satu.jumlah + ' paket'"
                    :aria-pressed="aktif('status', satu.kunci)"
                    @click="pilih('status', satu.kunci)"
                />
            </div>

            <ul class="mt-3 grid grid-cols-2 gap-x-3 gap-y-0.5 sm:grid-cols-3">
                <li v-for="satu in status" :key="satu.kunci">
                    <button
                        type="button"
                        class="flex min-h-11 w-full items-center gap-2 rounded-tombol px-2 text-left text-sm transition-colors lg:min-h-9 hover:bg-slate-50 disabled:cursor-default disabled:hover:bg-transparent"
                        :class="{ 'opacity-40': redup('status', satu.kunci), 'bg-slate-100 hover:bg-slate-100': aktif('status', satu.kunci) }"
                        :disabled="satu.jumlah === 0 && ! aktif('status', satu.kunci)"
                        :aria-pressed="aktif('status', satu.kunci)"
                        @click="pilih('status', satu.kunci)"
                    >
                        <span class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: satu.warna }" />
                        <span class="grow truncate" :class="satu.jumlah === 0 ? 'text-slate-400' : 'text-slate-700'">{{ satu.nama }}</span>
                        <span class="tabular-nums" :class="satu.jumlah === 0 ? 'text-slate-400' : 'font-semibold text-slate-900'">{{ satu.jumlah }}</span>
                    </button>
                </li>
            </ul>

            <div v-for="kelompok in kelompokBatang" :key="kelompok.jenis" class="mt-5">
                <h3 class="text-sm font-semibold text-slate-600">{{ kelompok.judul }}</h3>
                <ul class="mt-1.5 space-y-0.5">
                    <li v-for="satu in kelompok.isi" :key="String(satu.kunci)">
                        <button
                            type="button"
                            class="block w-full rounded-tombol px-2 py-2 text-left transition-colors hover:bg-slate-50"
                            :class="{ 'opacity-40': redup(kelompok.jenis, satu.kunci), 'bg-slate-100 hover:bg-slate-100': aktif(kelompok.jenis, satu.kunci) }"
                            :aria-pressed="aktif(kelompok.jenis, satu.kunci)"
                            :aria-label="satu.nama + ', ' + isiBatang(satu)"
                            @click="pilih(kelompok.jenis, satu.kunci)"
                        >
                            <span class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="truncate font-medium text-slate-800">{{ satu.nama }}</span>
                                <span class="shrink-0 text-slate-600 tabular-nums">
                                    {{ angka(satu.terkumpul) }}/{{ angka(satu.target) }}
                                    <span class="font-semibold text-slate-900">· {{ persenBulat(satu.terkumpul, satu.target) }}%</span>
                                </span>
                            </span>
                            <span class="mt-1.5 block h-2 overflow-hidden rounded-full bg-slate-100">
                                <span
                                    class="block h-full rounded-full bg-merek-700 transition-[width] duration-[600ms] ease-laci motion-reduce:transition-none"
                                    :style="{ width: lebar(persenBulat(satu.terkumpul, satu.target)) }"
                                />
                            </span>
                        </button>
                    </li>
                </ul>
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
        </section>

        <!-- Perkiraan kertas kalau dicetak, rumusnya hitungKertas di setoran.js.
             Hijau karena yang terhemat sudah berhasil, bukan tindakan. -->
        <section v-if="kertas.total > 0" class="kartu">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">Penghematan kertas</h2>
                <span v-if="ringkasan.siswa" class="pil">{{ angka(ringkasan.siswa) }} siswa</span>
            </div>

            <p class="mt-4 text-4xl leading-none font-semibold tracking-tight text-slate-900 tabular-nums">
                {{ persenHemat }}<span class="text-2xl">%</span>
            </p>
            <p class="mt-1.5 text-sm text-slate-600 tabular-nums">
                sudah terhemat · {{ angka(kertas.terhemat) }} dari {{ angka(kertas.total) }} lembar
            </p>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100" role="presentation">
                <div
                    class="h-full rounded-full bg-emerald-600 transition-[width] duration-[600ms] ease-laci motion-reduce:transition-none"
                    :style="{ width: lebar(persenHemat) }"
                />
            </div>

            <!-- Kalau labelnya terlipat dua baris, angkanya didorong ke
                 bawah supaya tetap sejajar. -->
            <dl class="mt-4 grid grid-cols-2 gap-2">
                <div class="flex flex-col justify-between rounded-xl bg-slate-50 px-3 py-2.5">
                    <dt class="text-sm text-slate-600">Lembar soal</dt>
                    <dd class="text-lg font-semibold tabular-nums">{{ angka(kertas.soal) }}</dd>
                </div>
                <div class="flex flex-col justify-between rounded-xl bg-slate-50 px-3 py-2.5">
                    <dt class="text-sm text-slate-600">Lembar jawaban</dt>
                    <dd class="text-lg font-semibold tabular-nums">{{ angka(kertas.jawaban) }}</dd>
                </div>
            </dl>

            <p class="mt-3 flex flex-wrap gap-x-1 text-sm text-slate-700 tabular-nums">
                <span class="whitespace-nowrap">Setara {{ rim }} rim</span>
                <template v-if="kertasPerJenis.length > 1">
                    <span v-for="satu in kertasPerJenis" :key="satu" class="whitespace-nowrap">· {{ satu }}</span>
                </template>
            </p>

            <p class="mt-3 text-sm text-slate-500">
                {{ SOAL_PER_LEMBAR }} soal per lembar, 1 lembar jawaban, tambah 1 tiap {{ ESAI_PER_LEMBAR }} esai
            </p>
        </section>
    </div>
</template>
