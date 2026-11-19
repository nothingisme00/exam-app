<script setup>
import { potong } from '../soal/rumus.js'

// Teks soal dengan pecahan bertumpuk, lihat soal/rumus.js. Tanpa pembungkus,
// jadi <p> induknya tetap memegang whitespace-pre-line, ukuran huruf, dan
// pemotong kata panjang.
defineProps({
    teks: { type: String, default: '' },
    // Dipakai dirinya sendiri untuk isi atas dan bawah pecahan.
    potongan: { type: Array, default: null },
})
</script>

<template>
    <template v-for="(satu, ke) in potongan ?? potong(teks ?? '')" :key="ke">
        <template v-if="typeof satu === 'string'">{{ satu }}</template>
        <span v-else class="pecahan">
            <span><TeksRumus :potongan="satu.atas" /></span>
            <span class="sr-only"> per </span>
            <span><TeksRumus :potongan="satu.bawah" /></span>
        </span>
    </template>
</template>
