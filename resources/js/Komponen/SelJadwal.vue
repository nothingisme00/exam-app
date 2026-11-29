<script setup>
import { Link } from '@inertiajs/vue3'
import Lencana from './Lencana.vue'

// Isi satu sel tabel kelas kali jam di daftar Jadwal ujian: mapel, ruang, dan
// keadaannya, masing masing tautan ke rincian ruang. Satu sel bisa berisi
// lebih dari satu, misalnya Agama Islam dan Agama Kristen, atau kelas yang
// dibagi dua ruang. Dipakai tabel di laptop dan kartu kelas di HP.
const props = defineProps({
    isi: { type: Array, required: true },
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
const ruang = (nama) => (/^ruang\b/i.test(nama) ? nama : 'Ruang ' + nama)
</script>

<template>
    <ul class="space-y-1">
        <li v-for="satu in props.isi" :key="satu.id + '|' + (satu.mapel ?? '')">
            <Link :href="'/operator/sesi/' + satu.id" class="block rounded-lg px-2 py-1.5 transition-colors hover:bg-slate-100">
                <span class="flex items-start gap-1.5">
                    <span v-if="titik(satu.mapel)" class="mt-1.5 size-2.5 shrink-0 rounded-full" :class="titik(satu.mapel)" aria-hidden="true" />
                    <span class="min-w-0 text-base font-semibold wrap-break-word" :class="satu.mapel ? '' : 'text-slate-600'">{{ satu.mapel ?? 'Belum ada siswa' }}</span>
                </span>
                <span class="block text-sm text-slate-600 wrap-break-word">
                    {{ ruang(satu.ruangan) }}<template v-if="props.isi.length > 1 && satu.mapel"> · {{ satu.siswa }} siswa</template>
                </span>
                <span v-if="pakaiPengawas && satu.tanpaPengawas" class="block text-sm font-medium text-amber-700">Belum ada pengawas</span>
                <Lencana v-if="keadaan(satu)" class="mt-1" :warna="keadaan(satu).warna">{{ keadaan(satu).kata }}</Lencana>
            </Link>
        </li>
    </ul>
</template>
