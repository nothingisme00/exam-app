<script setup>
// Kotak Filter di atas daftar, mengikuti gambar contoh pemilik produk 8
// Desember 2026. Dipakai semua halaman daftar operator dan guru. Label di
// dalamnya ditulis `label-kecil flex min-h-11 items-center`, supaya kotak isian
// sejajar walaupun salah satu kolomnya berisi tombol.
defineProps({
    judul: { type: String, default: 'Filter' },
    aktif: { type: Boolean, default: false },
})

defineEmits(['atur-ulang'])
</script>

<template>
    <section class="kartu @container">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">{{ judul }}</h2>
            <button v-if="aktif" type="button" class="tombol tombol-sekunder tombol-kecil" @click="$emit('atur-ulang')">
                Atur ulang
            </button>
        </div>

        <div class="mt-3">
            <slot />
        </div>
    </section>
</template>
