<script setup>
import Ikon from './Ikon.vue'
import { nomorHalaman } from '../beranda.js'

// Nomor halaman tabel, bentuk gambar Paket soal pemilik produk 15 Desember
// 2026: panah berbingkai dan nomor aktif biru penuh. Dipakai beranda operator
// dan Paket soal.
const halaman = defineModel({ type: Number, required: true })

defineProps({
    jumlah: { type: Number, required: true },
    label: { type: String, default: 'Halaman tabel' },
})
</script>

<template>
    <nav class="flex items-center gap-1" :aria-label="label">
        <button
            type="button"
            class="tombol-halaman border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:opacity-40 disabled:hover:bg-white"
            :disabled="halaman === 1"
            aria-label="Halaman sebelumnya"
            @click="halaman--"
        >
            <Ikon nama="kembali" kelas="h-4 w-4" />
        </button>
        <template v-for="(nomor, urut) in nomorHalaman(halaman, jumlah)" :key="urut">
            <span v-if="nomor === null" class="px-1 text-slate-400" aria-hidden="true">…</span>
            <button
                v-else
                type="button"
                class="tombol-halaman text-sm tabular-nums"
                :class="nomor === halaman ? 'bg-merek-700 font-semibold text-white' : 'text-slate-700 hover:bg-slate-100'"
                :aria-current="nomor === halaman ? 'page' : undefined"
                @click="halaman = nomor"
            >
                {{ nomor }}
            </button>
        </template>
        <button
            type="button"
            class="tombol-halaman border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:opacity-40 disabled:hover:bg-white"
            :disabled="halaman === jumlah"
            aria-label="Halaman berikutnya"
            @click="halaman++"
        >
            <Ikon nama="panah" kelas="h-4 w-4" />
        </button>
    </nav>
</template>
