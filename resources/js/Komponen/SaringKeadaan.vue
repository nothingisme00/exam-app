<script setup>
import { computed } from 'vue'
import { KEADAAN } from './BarisPeserta.vue'

// Angka tiap keadaan duduk di tombol penyaringnya sendiri, pola yang dipilih
// pemilik produk untuk Setoran soal. Menggantikan empat kotak angka besar
// yang memakan setengah layar HP sebelum nama siswa pertama terlihat.
// Keempatnya selalu tampil walaupun nol, supaya letaknya tidak melompat
// tiap penyegaran.
const props = defineProps({
    ringkasan: { type: Object, required: true },
})

const pilihan = defineModel({ type: String, default: 'semua' })

const tombol = computed(() => {
    const keadaan = Object.entries(KEADAAN).map(([nama, kabar]) => [nama, kabar.kata, props.ringkasan[nama] ?? 0])

    return [['semua', 'Semua', keadaan.reduce((jumlah, satu) => jumlah + satu[2], 0)], ...keadaan]
})
</script>

<template>
    <div class="flex flex-wrap gap-2" role="group" aria-label="Keadaan">
        <button
            v-for="[kunci, kata, jumlah] in tombol"
            :key="kunci"
            type="button"
            class="tombol tombol-kecil tombol-pil"
            :class="pilihan === kunci ? 'tombol-utama' : 'tombol-sekunder'"
            :aria-pressed="pilihan === kunci"
            @click="pilihan = kunci"
        >
            {{ kata }}
            <span class="font-bold tabular-nums">{{ jumlah }}</span>
        </button>
    </div>
</template>
