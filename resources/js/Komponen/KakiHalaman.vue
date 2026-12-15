<script setup>
import NomorHalaman from './NomorHalaman.vue'

// Kaki daftar panjang, bentuk Paket soal 15 Desember 2026: "Menampilkan 1
// sampai 20 dari 64 paket", pilihan per halaman, lalu nomor halaman. Nilainya
// dari pakaiHalaman di resources/js/halaman.js.
const halaman = defineModel('halaman', { type: Number, required: true })
const per = defineModel('per', { type: Number, required: true })

defineProps({
    awal: { type: Number, required: true },
    tampil: { type: Number, required: true },
    jumlah: { type: Number, required: true },
    jumlahHalaman: { type: Number, required: true },
    satuan: { type: String, default: '' },
})

const PILIHAN = [10, 20, 50]
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 sm:px-5">
        <p class="text-sm text-slate-600">
            Menampilkan {{ awal + 1 }} sampai {{ awal + tampil }} dari {{ jumlah }} {{ satuan }}
        </p>

        <div class="flex flex-wrap items-center gap-3">
            <template v-if="jumlah > PILIHAN[0]">
                <label :for="'per-halaman-' + satuan" class="sr-only">Jumlah per halaman</label>
                <select :id="'per-halaman-' + satuan" v-model.number="per" class="isian w-auto py-2">
                    <option v-for="jumlahPer in PILIHAN" :key="jumlahPer" :value="jumlahPer">{{ jumlahPer }} per halaman</option>
                </select>
            </template>
            <NomorHalaman v-if="jumlahHalaman > 1" v-model="halaman" :jumlah="jumlahHalaman" :label="'Halaman daftar ' + satuan" />
        </div>
    </div>
</template>
