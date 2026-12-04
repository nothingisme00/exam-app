<script setup>
import Ikon from './Ikon.vue'
import Lencana from './Lencana.vue'

// Ujian paket guru yang paling dekat, di atas kalender beranda guru, sejak 4
// Desember 2026. Disusun App\Support\JadwalGuru::terdekat. Sengaja tanpa
// tautan, karena membuka paket terkunci tercatat sebagai lihat_paket_terkunci.
defineProps({
    terdekat: { type: Object, required: true },
})
</script>

<template>
    <section class="kartu">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="judul-kelompok">Ujian terdekat</h2>
            <Lencana :warna="terdekat.keadaan === 'Sedang berlangsung' ? 'hijau' : 'biru'">{{ terdekat.keadaan }}</Lencana>
        </div>

        <p class="mt-1 text-base text-slate-600">{{ terdekat.hari }}</p>

        <ul class="mt-3 space-y-3">
            <li v-for="(satu, urut) in terdekat.ujian" :key="urut" class="flex gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-merek-50 text-merek-700">
                    <Ikon nama="sesi" kelas="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-base font-semibold">{{ satu.nama }}</p>
                    <!-- Sebaris, karena Vue membuang spasi di antara elemen yang
                         ditulis di baris berbeda. -->
                    <p class="text-sm text-slate-600">
                        <span class="whitespace-nowrap">{{ satu.jam }}&nbsp;·</span> <span class="whitespace-nowrap">{{ satu.isi }}&nbsp;·</span> <span class="whitespace-nowrap">{{ satu.siswa }} siswa</span>
                    </p>
                </div>
            </li>
        </ul>
    </section>
</template>
