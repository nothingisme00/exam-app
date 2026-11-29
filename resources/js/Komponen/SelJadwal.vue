<script setup>
import { Link } from '@inertiajs/vue3'
import Lencana from './Lencana.vue'

// Isi satu sel tabel kelas kali jam di daftar Jadwal ujian, masing masing
// tautan ke rincian ruang. Satu sel bisa berisi lebih dari satu, misalnya
// Agama Islam dan Agama Kristen, atau kelas yang dibagi dua ruang. Dipakai
// tabel di laptop dan kartu kelas di HP.
//
// Dibuat rapat atas permintaan pemilik produk 29 November 2026: ruang hanya
// ditulis kalau namanya bukan nama kelas itu, dan ruang tanpa pengawas cukup
// titik kuning yang keterangannya ada di bawah pita jenjang.
const props = defineProps({
    isi: { type: Array, required: true },
    // Nama baris kelasnya, untuk menyembunyikan ruang yang bernama sama.
    kelas: { type: String, default: null },
    // Warna titik mapel paralel, atau null.
    titik: { type: Function, required: true },
    pakaiPengawas: { type: Boolean, default: true },
})

// Terjadwal tidak ditulis, karena hampir semua ruang begitu.
const KEADAAN = {
    berjalan: { warna: 'hijau', kata: 'Sedang berjalan' },
    waktu_habis: { warna: 'kuning', kata: 'Waktu habis' },
    ditutup: { warna: 'biru', kata: 'Ditutup' },
}

const keadaan = (satu) => KEADAAN[satu.waktu_habis ? 'waktu_habis' : satu.status] ?? null
const ruangLain = (satu) => satu.ruangan !== props.kelas
</script>

<template>
    <ul>
        <li v-for="satu in props.isi" :key="satu.id + '|' + (satu.mapel ?? '')">
            <Link
                :href="'/operator/sesi/' + satu.id"
                class="flex min-h-11 flex-wrap items-center gap-x-1.5 gap-y-0.5 rounded-lg px-2 py-1 transition-colors hover:bg-slate-100"
            >
                <span v-if="titik(satu.mapel)" class="size-2.5 shrink-0 rounded-full" :class="titik(satu.mapel)" aria-hidden="true" />
                <span class="min-w-0 text-base font-semibold wrap-break-word" :class="satu.mapel ? '' : 'text-slate-600'">{{ satu.mapel ?? 'Belum ada siswa' }}</span>
                <span v-if="props.isi.length > 1 && satu.mapel" class="text-sm whitespace-nowrap text-slate-600">· {{ satu.siswa }}</span>
                <span v-if="ruangLain(satu)" class="min-w-0 text-sm text-slate-600 wrap-break-word">· di {{ satu.ruangan }}</span>
                <span v-if="pakaiPengawas && satu.tanpaPengawas" class="size-2.5 shrink-0 rounded-full bg-amber-500" title="Belum ada pengawas">
                    <span class="sr-only">Belum ada pengawas</span>
                </span>
                <Lencana v-if="keadaan(satu)" :warna="keadaan(satu).warna">{{ keadaan(satu).kata }}</Lencana>
            </Link>
        </li>
    </ul>
</template>
