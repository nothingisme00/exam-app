<script setup>
import { computed } from 'vue'

// Batang soal terkumpul terhadap target, dipakai tabel paket operator, beranda
// guru, dan daftar paket guru supaya warnanya satu aturan: merah kalau belum
// ada soal, kuning sebagian, warna sekolah kalau sudah penuh. Lebarnya diatur
// pemakai lewat kelas.
const props = defineProps({
    jumlah: { type: Number, required: true },
    target: { type: Number, required: true },
})

const persen = computed(() => Math.min(100, Math.round((props.jumlah / props.target) * 100)))

const warna = computed(() => {
    if (props.jumlah >= props.target) {
        return 'bg-merek-700'
    }

    return props.jumlah === 0 ? 'bg-red-500' : 'bg-amber-500'
})
</script>

<template>
    <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
        <div class="h-full rounded-full" :class="warna" :style="{ width: persen + '%' }" />
    </div>
</template>
