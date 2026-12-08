<script setup>
import Lencana from './Lencana.vue'

// Kotak tabel di bawah kotak Filter, mengikuti gambar contoh pemilik produk 8
// Desember 2026: judul dan jumlah, slot alat untuk cari dan tombol, isi, lalu
// "Menampilkan 3 dari 10 siswa". Kotaknya @container, jadi isi memilih kartu
// atau tabel menurut lebar kotak ini, bukan lebar layar.
defineProps({
    judul: { type: String, required: true },
    jumlah: { type: Number, default: null },
    satuan: { type: String, default: '' },
    // Kosong berarti kaki tidak ditulis.
    tampil: { type: Number, default: null },
})
</script>

<template>
    <section class="wadah-tabel @container">
        <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-4 py-4 sm:px-5">
            <div class="flex min-w-0 grow items-center gap-2">
                <h2 class="text-lg font-semibold wrap-break-word">{{ judul }}</h2>
                <Lencana v-if="jumlah !== null" class="shrink-0 whitespace-nowrap">{{ jumlah }} {{ satuan }}</Lencana>
            </div>
            <div v-if="$slots.alat" class="flex basis-full flex-wrap gap-2 @4xl:basis-auto">
                <slot name="alat" />
            </div>
        </div>

        <slot />

        <p v-if="tampil !== null" class="border-t border-slate-200 px-4 py-3 text-sm text-slate-600 sm:px-5">
            Menampilkan {{ tampil }} dari {{ jumlah }} {{ satuan }}
        </p>
    </section>
</template>
