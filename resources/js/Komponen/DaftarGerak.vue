<script setup>
// Daftar yang bergerak saat disaring, diurutkan, atau ganti halaman,
// keputusan pemilik produk 15 Desember 2026. Baris yang tetap ada meluncur ke
// tempat barunya, baris yang baru muncul memudar masuk. Baris yang hilang
// langsung lepas, dan halaman yang baru dibuka tidak bergerak. Anak
// langsungnya wajib baris v-for berkunci. Kelasnya di app.css.
//
// gerak-keluar wajib display none. Vue menahan baris yang hilang dua bingkai,
// dan selama itu baris di bawahnya terbaca belum pindah, jadi ia melompat,
// bukan meluncur, setiap kali daftar disaring.
defineProps({
    tag: { type: String, default: 'ul' },
})
</script>

<template>
    <TransitionGroup :tag="tag" move-class="gerak-pindah" enter-from-class="gerak-masuk-dari" enter-active-class="gerak-masuk" leave-active-class="gerak-keluar">
        <slot />
    </TransitionGroup>
</template>
