<script setup>
import { computed } from 'vue'
import { KEADAAN } from './BarisPeserta.vue'

// Angka tiap keadaan duduk di tombol penyaringnya sendiri. Bentuknya pil
// bertitik warna sejak 8 Desember 2026, mengikuti contoh desain pemilik
// produk. Keempatnya selalu tampil walaupun nol supaya letaknya tidak
// melompat tiap penyegaran. Di HP satu baris yang bisa digeser ke samping.
const props = defineProps({
    ringkasan: { type: Object, required: true },
    label: { type: String, default: 'Saring menurut keadaan' },
})

const pilihan = defineModel({ type: String, default: 'semua' })

// Titik memakai warna lencana keadaannya, jadi pil dan kartu sewarna.
const TITIK = { merah: 'bg-red-600', kuning: 'bg-amber-500', hijau: 'bg-emerald-600', biru: 'bg-blue-600' }

const tombol = computed(() => {
    const isi = Object.entries(KEADAAN).map(([kunci, kabar]) => [kunci, kabar.kata, props.ringkasan[kunci] ?? 0, TITIK[kabar.warna]])

    return [['semua', 'Semua', isi.reduce((jumlah, satu) => jumlah + satu[2], 0), 'bg-slate-400'], ...isi]
})
</script>

<template>
    <!-- Terpilih memakai biru tua tetap `tinta` beserta bilah-tinta, supaya
         tulisan dan titiknya tetap putih di tema gelap. -->
    <div
        class="-mx-4 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0"
        role="group"
        :aria-label="label"
    >
        <button
            v-for="[kunci, kata, jumlah, titik] in tombol"
            :key="kunci"
            type="button"
            class="inline-flex h-11 flex-none items-center gap-2 rounded-full border px-3.5 text-sm whitespace-nowrap transition-colors duration-150 motion-reduce:transition-none sm:h-9"
            :class="pilihan === kunci
                ? 'bilah-tinta border-tinta bg-tinta text-white'
                : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300'"
            :aria-pressed="pilihan === kunci"
            @click="pilihan = kunci"
        >
            <span class="size-2 shrink-0 rounded-full" :class="pilihan === kunci ? 'bg-white' : titik" aria-hidden="true" />
            {{ kata }}
            <span class="font-bold tabular-nums">{{ jumlah }}</span>
        </button>
    </div>
</template>
