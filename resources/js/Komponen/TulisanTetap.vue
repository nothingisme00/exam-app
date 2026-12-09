<script setup>
// Tulisan tombol yang berganti, misalnya Salin lalu Tersalin. Semua tulisan
// ditumpuk di satu sel dan yang lain tak terlihat, jadi lebar tombol selalu
// selebar tulisan terpanjang dan tombol di sebelahnya tidak bergeser.
// Bergantinya memudar silang 150 ms. Tetap invisible, bukan hanya opacity,
// supaya tulisan yang tersembunyi tidak dibaca pembaca layar.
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
            class="col-start-1 row-start-1 transition-[opacity,visibility] duration-150 ease-out motion-reduce:transition-none"
            :class="satu === tampil ? 'visible opacity-100' : 'invisible opacity-0'"
        >{{ satu }}</span>
    </span>
</template>
