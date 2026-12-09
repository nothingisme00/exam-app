<script setup>
// Tulisan tombol yang berganti, misalnya Salin lalu Tersalin. Semua tulisan
// ditumpuk di satu sel dan yang lain tak terlihat, jadi lebar tombol selalu
// selebar tulisan terpanjang dan tombol di sebelahnya tidak bergeser.
defineProps({
    tulisan: { type: Array, required: true },
    tampil: { type: String, required: true },
})
</script>

<template>
    <span class="inline-grid justify-items-center">
        <span
            v-for="satu in tulisan"
            :key="satu"
            class="col-start-1 row-start-1"
            :class="{ invisible: satu !== tampil }"
        >{{ satu }}</span>
    </span>
</template>
