<script setup>
import { usePage } from '@inertiajs/vue3'
import Ikon from '../Komponen/Ikon.vue'

// Kerangka layar di luar menu: layar masuk, link pengawas, dan halaman
// perawatan. Pita berwarna sekolah di atas, lalu kartu yang naik menumpang
// tepi bawah pita.
//
// Pita ikut tinggi isinya, bukan dipatok. Nama sekolah yang panjang
// menambah baris, dan kalau pitanya dipatok tulisan putihnya jatuh ke latar
// terang lalu hilang.
defineProps({
    // Ikon pengganti kalau sekolah belum mengunggah logo.
    ikon: { type: String, default: 'sekolah' },
})

const merek = usePage().props.merek
</script>

<template>
    <div class="min-h-screen">
        <header class="pita-bulatan px-4 pt-12 pb-24 text-center">
            <div class="mx-auto max-w-sm">
                <!-- Logo duduk di ubin putih, karena logo transparan yang gelap
                     hilang di atas warna. Aturan yang sama dipakai bilah samping. -->
                <div
                    v-if="merek.logo"
                    class="mx-auto mb-4 flex h-20 w-20 items-center justify-center rounded-2xl bg-white p-2 shadow-sm"
                >
                    <img :src="merek.logo" alt="" class="h-full w-full object-contain">
                </div>

                <div
                    v-else
                    class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/30 ring-inset"
                >
                    <Ikon :nama="ikon" kelas="h-8 w-8" />
                </div>

                <slot name="judul" />
            </div>
        </header>

        <main class="-mt-16 px-4 pb-10">
            <div class="mx-auto max-w-sm">
                <slot />
            </div>
        </main>
    </div>
</template>
