<script setup>
import { computed } from 'vue'

// Bulatan huruf awal di samping nama siswa dan guru, mengikuti gambar contoh
// pemilik produk 8 Desember 2026. Hurufnya dari kata pertama dan terakhir,
// warnanya dari kode huruf nama, jadi orang yang sama selalu berwarna sama.
// Keempat pasangan tingkat 50 dan 700 sudah dibalik palet tema gelap.
const props = defineProps({
    nama: { type: String, required: true },
    ukuran: { type: String, default: 'size-10' },
})

const WARNA = [
    'bg-merek-50 text-merek-700',
    'bg-orange-50 text-orange-700',
    'bg-emerald-50 text-emerald-700',
    'bg-violet-50 text-violet-700',
]

const huruf = computed(() => {
    const kata = props.nama.trim().split(/\s+/)

    return (kata[0][0] + (kata.length > 1 ? kata.at(-1)[0] : '')).toUpperCase()
})

const warna = computed(() => WARNA[[...props.nama].reduce((jumlah, satu) => jumlah + satu.charCodeAt(0), 0) % WARNA.length])
</script>

<template>
    <span
        class="flex shrink-0 items-center justify-center rounded-full text-sm font-semibold"
        :class="[ukuran, warna]"
        aria-hidden="true"
    >
        {{ huruf }}
    </span>
</template>
