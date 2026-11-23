<script setup>
import { computed } from 'vue'
import Ikon from './Ikon.vue'

// Warna tidak pernah menjadi satu satunya penanda. Isi lencana selalu berupa
// kata, jadi yang tidak bisa membedakan warna tetap terbantu.
//
// centang mengganti titik di depan tulisan dengan centang, untuk paket yang
// sudah disetujui operator sejak 23 November 2026.
const props = defineProps({
    warna: { type: String, default: 'netral' },
    centang: { type: Boolean, default: false },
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
    <span class="lencana" :class="[kelas, { 'lencana-centang': centang }]">
        <Ikon v-if="centang" nama="centang" kelas="-ml-0.5 h-4 w-4 shrink-0" />
        <slot />
    </span>
</template>
