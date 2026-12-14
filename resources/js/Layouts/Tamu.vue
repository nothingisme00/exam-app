<script setup>
import { usePage } from '@inertiajs/vue3'
import Ikon from '../Komponen/Ikon.vue'

// Kerangka layar di luar menu: layar masuk, kode dari HP superadmin, link
// pengawas, dan halaman perawatan. Bentuknya dari gambar contoh pemilik
// produk 13 Desember 2026: di HP dan tablet pita warna sekolah di atas dengan
// panel putih yang menumpangnya, di laptop panel warna sekolah di kiri dan
// isi di kanan. Warna, logo, dan nama ikut sekolah lewat prop merek.
defineProps({
    // Ikon pengganti kalau sekolah belum mengunggah logo.
    ikon: { type: String, default: 'sekolah' },
})

const merek = usePage().props.merek

// Tahun dari jam perangkat. Hanya tulisan hak cipta, bukan waktu ujian.
const tahun = new Date().getFullYear()
</script>

<template>
    <div class="rapi tamu-halaman flex flex-col bg-latar lg:h-screen lg:min-h-[640px] lg:flex-row lg:bg-white lg:p-4">
        <!-- Panel kiri laptop. -->
        <aside class="relative hidden w-2/5 max-w-[560px] min-w-[440px] shrink-0 flex-col justify-between overflow-hidden rounded-[28px] bg-merek-900 px-11 py-10 text-white lg:flex">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <span class="tamu-lingkaran -top-40 -right-52 size-[520px]" />
                <span class="tamu-lingkaran tamu-lingkaran-terang -top-20 -right-30 size-[360px]" />
                <span class="tamu-lingkaran tamu-lingkaran-merek top-0 -right-12 size-[220px]" />
            </div>

            <div class="relative flex items-center gap-3.5">
                <div class="flex size-12 shrink-0 items-center justify-center rounded-[14px]" :class="merek.logo ? 'bg-white p-1.5' : 'tamu-ubin'">
                    <img v-if="merek.logo" :src="merek.logo" alt="" class="h-full w-full object-contain">
                    <Ikon v-else :nama="ikon" kelas="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <p class="text-base leading-snug font-bold">{{ merek.nama }}</p>
                    <p v-if="merek.aplikasi !== merek.nama" class="text-sm text-merek-200">{{ merek.aplikasi }}</p>
                </div>
            </div>

            <div class="relative">
                <p class="tamu-chip">Portal Ujian Online</p>
                <p class="mt-6 text-[2.75rem] leading-[1.1] font-extrabold tracking-tight">
                    Sistem Ujian<br><span class="text-merek-200">Berbasis Komputer</span>
                </p>
                <p class="mt-5 text-sm text-merek-200">&copy; {{ tahun }} {{ merek.nama }}</p>
            </div>
        </aside>

        <!-- Pita HP dan tablet. Tingginya minimal, bukan dipatok, supaya nama
             sekolah yang panjang tidak keluar dari warna. -->
        <header class="relative min-h-36 overflow-hidden rounded-b-[28px] bg-merek-900 px-5 pt-6 pb-20 text-white sm:min-h-50 sm:rounded-b-[32px] sm:px-10 sm:pt-8 sm:pb-28 lg:hidden">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <span class="tamu-lingkaran -top-28 -right-20 size-56 sm:-top-44 sm:-right-30 sm:size-90" />
                <span class="tamu-lingkaran tamu-lingkaran-merek -top-15 -right-7 size-32 sm:-top-22 sm:-right-10 sm:size-50" />
            </div>

            <div class="relative flex items-center gap-2.5 sm:gap-3">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl sm:size-11" :class="merek.logo ? 'bg-white p-1' : 'tamu-ubin'">
                    <img v-if="merek.logo" :src="merek.logo" alt="" class="h-full w-full object-contain">
                    <Ikon v-else :nama="ikon" kelas="h-5 w-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-base leading-snug font-bold">{{ merek.nama }}</p>
                    <p v-if="merek.aplikasi !== merek.nama" class="text-sm text-merek-200">{{ merek.aplikasi }}</p>
                </div>
            </div>
        </header>

        <main class="relative -mt-14 flex flex-1 flex-col justify-between gap-6 px-4 pb-5 sm:-mt-22 sm:px-8 sm:pb-7 lg:mt-0 lg:items-center lg:overflow-y-auto lg:px-12 lg:py-8">
            <!-- Hiasan latar kanan laptop. overflow-hidden sendiri supaya
                 bulatan yang menjulur tidak membuat isi bisa digulir. -->
            <div class="pointer-events-none absolute inset-0 hidden overflow-hidden lg:block" aria-hidden="true">
                <span class="tamu-bulat -right-40 -bottom-48 size-[440px]" />
                <span class="tamu-cincin -right-16 -bottom-24 size-[300px]" />
                <span class="tamu-bulat -top-28 -right-24 size-64" />
                <span class="tamu-titik top-8 right-8 h-28 w-32" />
                <span class="tamu-titik bottom-12 left-10 h-28 w-40" />
            </div>

            <div class="panel-tamu relative mx-auto w-full max-w-[540px] rounded-3xl bg-white px-5 py-7 sm:rounded-[28px] sm:p-12 lg:mx-0 lg:my-auto lg:max-w-sm lg:rounded-none lg:bg-transparent lg:p-0">
                <div class="mb-6 sm:mb-8">
                    <slot name="judul" />
                </div>

                <slot />
            </div>

            <p class="text-center text-sm text-slate-500 lg:hidden">&copy; {{ tahun }} {{ merek.nama }}</p>
        </main>
    </div>
</template>
