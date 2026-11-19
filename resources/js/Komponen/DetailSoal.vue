<script setup>
import IsiSoal, { JENIS } from './IsiSoal.vue'
import KartuPopup from './KartuPopup.vue'
import Lencana from './Lencana.vue'

// Kartu detail satu soal beserta kuncinya, permintaan pemilik produk 11
// Oktober 2026. Dipakai tampilan baca saja paket dan layar Ambil dari bank.
// Badan soalnya di IsiSoal.vue, yang juga dipakai halaman Periksa paket
// operator. Tanpa soal, kartunya menunggu isi yang sedang diambil dari server.
defineProps({
    judul: { type: String, required: true },
    soal: { type: Object, default: null },
})

const emit = defineEmits(['tutup'])
</script>

<template>
    <KartuPopup lebar="max-w-2xl" @tutup="emit('tutup')">
        <template #judul>
            <div class="mb-4 flex items-start justify-between gap-3">
                <h2 class="text-lg font-semibold">{{ judul }}</h2>
                <Lencana v-if="soal" class="shrink-0">{{ JENIS[soal.jenis] }}</Lencana>
            </div>
        </template>

        <p v-if="! soal" class="py-6 text-center text-base text-slate-600">Memuat soal…</p>

        <IsiSoal v-else :soal="soal" />

        <template #tombol>
            <button type="button" class="tombol tombol-sekunder" @click="emit('tutup')">Tutup</button>
            <slot name="tombol" />
        </template>
    </KartuPopup>
</template>
