<script setup>
import { computed } from 'vue'
import { busur, perJenis, perJenjang, perStatus } from '../beranda.js'
import { sebutUjian } from '../sebutan.js'
import { lembarKertas } from '../setoran.js'

// Kartu grafik di samping Alur kerja, permintaan pemilik produk 19 November
// 2026. Tiap potongan, baris legenda, dan batang bisa diklik, lalu beranda
// menyaring tabel Semua paket. Klik lagi pilihan yang sama melepasnya.
// SVG ditulis langsung tanpa pustaka grafik, supaya halaman tetap ringan.
const props = defineProps({
    paket: { type: Array, required: true },
    ringkasan: { type: Object, required: true },
    pilihan: { type: Object, default: null },
})

const emit = defineEmits(['pilih'])

const status = computed(() => perStatus(props.paket))
const jenjang = computed(() => perJenjang(props.paket))
const jenis = computed(() => perJenis(props.paket, sebutUjian))
const lembar = computed(() => lembarKertas(props.paket))

const persen = computed(() =>
    props.ringkasan.target > 0 ? Math.round((props.ringkasan.terkumpul / props.ringkasan.target) * 100) : null)

// Celah antarpotongan supaya warna yang bersebelahan tetap terpisah.
const CELAH = 0.04
const potongan = computed(() => {
    const ada = status.value.filter((satu) => satu.jumlah > 0)
    const total = ada.reduce((jumlah, satu) => jumlah + satu.jumlah, 0)
    let sudut = 0

    return ada.map((satu) => {
        const lebar = (satu.jumlah / total) * Math.PI * 2
        const mulai = sudut
        sudut += lebar

        // Satu status saja berarti lingkaran penuh, dan busur tidak bisa
        // menggambar lingkaran utuh.
        return { ...satu, penuh: ada.length === 1, jalur: busur(60, 60, 48, mulai + CELAH / 2, mulai + lebar - CELAH / 2) }
    })
})

function aktif(jenisPilihan, kunci) {
    return props.pilihan?.jenis === jenisPilihan && props.pilihan.kunci === kunci
}

function redup(jenisPilihan, kunci) {
    return props.pilihan !== null && ! aktif(jenisPilihan, kunci)
}

function pilih(jenisPilihan, kunci) {
    emit('pilih', aktif(jenisPilihan, kunci) ? null : { jenis: jenisPilihan, kunci })
}

function lebarBatang(satu) {
    return satu.target > 0 ? Math.round((satu.terkumpul / satu.target) * 100) : 0
}
</script>

<template>
    <div class="kartu flex flex-col gap-5">
        <div class="flex flex-wrap items-center gap-5">
            <!-- Donat dibaca lewat legenda yang bertulisan dan berangka, jadi
                 SVG-nya disembunyikan dari pembaca layar. -->
            <svg viewBox="0 0 120 120" class="size-32 shrink-0" aria-hidden="true">
                <circle cx="60" cy="60" r="48" fill="none" stroke="#f1f5f9" stroke-width="16" />
                <template v-for="satu in potongan" :key="satu.kunci">
                    <circle
                        v-if="satu.penuh"
                        cx="60" cy="60" r="48" fill="none" :stroke="satu.warna" stroke-width="16"
                        class="cursor-pointer transition-opacity"
                        :opacity="redup('status', satu.kunci) ? 0.3 : 1"
                        @click="pilih('status', satu.kunci)"
                    >
                        <title>{{ satu.nama }}, {{ satu.jumlah }} paket</title>
                    </circle>
                    <path
                        v-else
                        :d="satu.jalur" fill="none" :stroke="satu.warna" stroke-width="16"
                        class="cursor-pointer transition-opacity hover:opacity-80"
                        :opacity="redup('status', satu.kunci) ? 0.3 : 1"
                        @click="pilih('status', satu.kunci)"
                    >
                        <title>{{ satu.nama }}, {{ satu.jumlah }} paket</title>
                    </path>
                </template>
                <text x="60" y="58" text-anchor="middle" class="fill-slate-900 text-[22px] font-semibold tabular-nums">
                    {{ persen === null ? paket.length : persen + '%' }}
                </text>
                <text x="60" y="76" text-anchor="middle" class="fill-slate-500 text-[10px]">
                    {{ persen === null ? 'paket' : 'soal terkumpul' }}
                </text>
            </svg>

            <ul class="min-w-44 grow space-y-0.5">
                <li v-for="satu in status" :key="satu.kunci">
                    <button
                        type="button"
                        class="flex min-h-9 w-full items-center gap-2.5 rounded-tombol px-2 text-left text-base transition-opacity hover:bg-slate-50 disabled:cursor-default disabled:hover:bg-transparent"
                        :class="{ 'opacity-40': redup('status', satu.kunci), 'bg-slate-100': aktif('status', satu.kunci) }"
                        :disabled="satu.jumlah === 0"
                        :aria-pressed="aktif('status', satu.kunci)"
                        @click="pilih('status', satu.kunci)"
                    >
                        <span class="size-3 shrink-0 rounded-sm" :style="{ backgroundColor: satu.warna }" />
                        <span class="grow" :class="satu.jumlah === 0 ? 'text-slate-400' : 'text-slate-700'">{{ satu.nama }}</span>
                        <span class="tabular-nums" :class="satu.jumlah === 0 ? 'text-slate-400' : 'font-semibold text-slate-900'">{{ satu.jumlah }}</span>
                    </button>
                </li>
            </ul>
        </div>

        <p v-if="ringkasan.target" class="text-sm text-slate-600">
            <span class="font-semibold text-slate-900 tabular-nums">{{ ringkasan.terkumpul }}</span>
            dari {{ ringkasan.target }} soal terkumpul · {{ ringkasan.jumlah_paket }} paket
        </p>

        <!-- Batang soal per jenjang dan per jenis ujian, masing masing hanya
             kalau lebih dari satu, kalau tidak angkanya sama dengan tengah donat. -->
        <template v-for="kelompok in [
            { judul: 'Soal per jenjang', jenis: 'jenjang', isi: jenjang.length > 1 ? jenjang : [] },
            { judul: 'Soal per jenis ujian', jenis: 'ujian', isi: jenis.length > 1 ? jenis : [] },
        ]" :key="kelompok.jenis">
            <div v-if="kelompok.isi.length">
                <h3 class="text-sm font-semibold text-slate-600">{{ kelompok.judul }}</h3>
                <ul class="mt-1.5 space-y-0.5">
                    <li v-for="satu in kelompok.isi" :key="String(satu.kunci)">
                        <button
                            type="button"
                            class="grid min-h-9 w-full grid-cols-[5.5rem_minmax(0,1fr)_auto] items-center gap-3 rounded-tombol px-2 text-left text-sm transition-opacity hover:bg-slate-50"
                            :class="{ 'opacity-40': redup(kelompok.jenis, satu.kunci), 'bg-slate-100': aktif(kelompok.jenis, satu.kunci) }"
                            :aria-pressed="aktif(kelompok.jenis, satu.kunci)"
                            :aria-label="satu.nama + ', ' + satu.terkumpul + ' dari ' + satu.target + ' soal'"
                            :title="satu.nama + ': ' + satu.terkumpul + ' dari ' + satu.target + ' soal (' + lebarBatang(satu) + '%)'"
                            @click="pilih(kelompok.jenis, satu.kunci)"
                        >
                            <span class="truncate text-slate-700">{{ satu.nama }}</span>
                            <span class="h-2 overflow-hidden rounded-full bg-slate-100">
                                <span class="block h-full rounded-full bg-merek-700" :style="{ width: lebarBatang(satu) + '%' }" />
                            </span>
                            <span class="tabular-nums text-slate-600">{{ satu.terkumpul }}/{{ satu.target }}</span>
                        </button>
                    </li>
                </ul>
            </div>
        </template>

        <!-- Perkiraan kertas kalau dicetak, rumusnya lembarKertas di setoran.js. -->
        <p v-if="lembar > 0" class="mt-auto border-t border-slate-100 pt-3 text-sm text-slate-500">
            Setara {{ lembar.toLocaleString('id-ID') }} lembar kertas kalau dicetak
        </p>
    </div>
</template>
