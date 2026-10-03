<script setup>
// Tiga garis, digambar langsung sebagai SVG. Tidak memakai pustaka ikon,
// karena satu ikon tidak sebanding dengan berkas tambahan yang harus diunduh
// di jaringan sekolah yang lemah.
//
// Ikon ini tidak pernah berdiri sendiri. Tombol yang memakainya wajib punya
// aria-label, kalau tidak pengguna pembaca layar hanya mendengar "tombol".
defineProps({
    kelas: { type: String, default: 'h-5 w-5' },
})
</script>

<template>
    <svg
        :class="kelas"
        viewBox="0 0 20 20"
        fill="none"
        stroke="currentColor"
        stroke-width="1.75"
        stroke-linecap="round"
        aria-hidden="true"
    >
        <path d="M3 5.5h14" />
        <path d="M3 10h14" />
        <path d="M3 14.5h14" />
    </svg>
</template>
