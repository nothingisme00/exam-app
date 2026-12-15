<script setup>
import Lencana from './Lencana.vue'

// Kotak daftar bergaya Paket soal, 15 Desember 2026: judul dan jumlah, slot
// alat di kanan (misalnya Urutkan), saringan di dalam kotak, baris chip saring
// cepat bersama Atur ulang, isi, lalu kaki. Menggantikan kotak Filter terpisah
// 8 Desember 2026. Kotaknya @container, jadi isi memilih kartu atau tabel
// menurut lebar kotak ini, bukan lebar layar.
defineProps({
    judul: { type: String, required: true },
    jumlah: { type: Number, default: null },
    satuan: { type: String, default: '' },
    // Kosong berarti kaki "Menampilkan 3 dari 10" tidak ditulis. Daftar
    // berhalaman memakai KakiHalaman di slot bawaan.
    tampil: { type: Number, default: null },
    // Ada saringan yang terpasang, jadi tombol Atur ulang ditulis.
    aktif: { type: Boolean, default: false },
})

defineEmits(['atur-ulang'])
</script>

<template>
    <section class="wadah-tabel @container">
        <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-4 py-4 sm:px-5">
            <div class="flex min-w-0 grow items-center gap-2">
                <h2 class="text-lg font-semibold wrap-break-word">{{ judul }}</h2>
                <Lencana v-if="jumlah !== null" class="shrink-0 whitespace-nowrap">{{ jumlah }} {{ satuan }}</Lencana>
            </div>
            <div v-if="$slots.alat" class="flex basis-full flex-wrap items-center gap-2 @4xl:basis-auto">
                <slot name="alat" />
            </div>
        </div>

        <div v-if="$slots.saringan || $slots.cepat || aktif" class="border-b border-slate-200 px-4 py-4 sm:px-5">
            <slot name="saringan" />

            <div v-if="$slots.cepat || aktif" class="flex flex-wrap items-center gap-2" :class="{ 'mt-4': $slots.saringan }">
                <slot name="cepat" />
                <button v-if="aktif" type="button" class="tombol tombol-sekunder tombol-kecil ml-auto" @click="$emit('atur-ulang')">
                    Atur ulang
                </button>
            </div>
        </div>

        <slot />

        <p v-if="tampil !== null" class="border-t border-slate-200 px-4 py-3 text-sm text-slate-600 sm:px-5">
            Menampilkan {{ tampil }} dari {{ jumlah }} {{ satuan }}
        </p>
    </section>
</template>
