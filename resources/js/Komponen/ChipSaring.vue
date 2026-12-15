<script setup>
// Chip saring cepat di slot cepat KotakDaftar, bentuk Paket soal 15 Desember
// 2026. Ketuk sekali memasang, ketuk lagi melepas, halamannya yang mengatur.
// kuning untuk saringan yang berarti peringatan, misalnya Terlambat.
defineProps({
    aktif: { type: Boolean, default: false },
    jumlah: { type: Number, default: null },
    kuning: { type: Boolean, default: false },
})
</script>

<template>
    <button
        type="button"
        class="tekan inline-flex min-h-11 items-center gap-1.5 rounded-full border px-3.5 text-sm font-medium sm:min-h-9"
        :class="aktif
            ? (kuning ? 'border-amber-400 bg-amber-50 text-amber-900' : 'border-merek-700 bg-merek-50 text-merek-800')
            : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
        :aria-pressed="aktif"
    >
        <slot />
        <span v-if="jumlah !== null" class="font-semibold tabular-nums" :class="kuning ? 'text-amber-700' : 'text-merek-700'">{{ jumlah }}</span>
    </button>
</template>
