<script setup>
import Ikon from './Ikon.vue'

// Kotak cari berikon kaca pembesar di saringan KotakDaftar, bentuk Paket soal
// 15 Desember 2026. Label kosong berarti labelnya hanya untuk pembaca layar.
const isi = defineModel({ type: String, default: '' })

defineProps({
    id: { type: String, required: true },
    label: { type: String, default: 'Cari' },
    tampakLabel: { type: Boolean, default: true },
    placeholder: { type: String, default: '' },
})
</script>

<template>
    <div class="min-w-0">
        <label :for="id" :class="tampakLabel ? 'label-kecil' : 'sr-only'">{{ label }}</label>
        <div class="relative" :class="{ 'mt-2': tampakLabel }">
            <Ikon nama="cari" kelas="pointer-events-none absolute top-1/2 left-3.5 h-5 w-5 -translate-y-1/2 text-slate-400" />
            <input :id="id" v-model="isi" type="search" class="isian pl-11" :placeholder="placeholder">
        </div>
    </div>
</template>
