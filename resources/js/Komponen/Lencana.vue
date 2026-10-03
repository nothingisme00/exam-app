<script setup>
import { computed } from 'vue'

// Warna tidak pernah menjadi satu satunya penanda. Isi lencana selalu berupa
// kata, jadi yang tidak bisa membedakan warna tetap terbantu.
const props = defineProps({
    warna: { type: String, default: 'netral' },
})

const kelas = computed(() => ({
    netral: 'bg-slate-100 text-slate-700',
    hijau: 'bg-emerald-100 text-emerald-800',
    kuning: 'bg-amber-100 text-amber-900',
    merah: 'bg-red-100 text-red-800',
    biru: 'bg-blue-100 text-blue-800',
}[props.warna]))
</script>

<template>
    <span class="lencana" :class="kelas"><slot /></span>
</template>
