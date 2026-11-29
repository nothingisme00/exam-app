<script setup>
import { Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from './Ikon.vue'
import Lencana from './Lencana.vue'

// Isi satu sel tabel kelas kali jam di daftar Jadwal ujian, masing masing
// tautan ke rincian ruang. Satu sel bisa berisi lebih dari satu, misalnya
// Agama Islam dan Agama Kristen, atau kelas yang dibagi dua ruang. Dipakai
// tabel di laptop dan kartu kelas di HP.
//
// Dibuat rapat atas permintaan pemilik produk 29 November 2026: ruang hanya
// ditulis kalau namanya bukan nama kelas itu, dan ruang tanpa pengawas cukup
// titik kuning yang keterangannya ada di pita jenjang. Sel berisi lebih dari
// satu mulai tertutup sebagai satu baris ringkas, dan bagiannya baru tampil
// sesudah diketuk, permintaan pemilik produk di hari yang sama. Keadaan buka
// tutupnya hanya milik sel itu dan tidak diingat.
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

const kunciKeadaan = (satu) => (satu.waktu_habis ? 'waktu_habis' : satu.status)
const keadaan = (satu) => KEADAAN[kunciKeadaan(satu)] ?? null
const ruangLain = (satu) => satu.ruangan !== props.kelas

const dibuka = ref(false)
const dibagi = computed(() => props.isi.length > 1)

// Ringkasan sel yang dibagi: mapel yang berbeda, jumlah ruang, titik kuning
// kalau salah satunya belum dijaga, dan keadaan yang paling perlu diketahui.
const ringkas = computed(() => {
    const kunci = props.isi.map(kunciKeadaan)
    const ruang = new Set(props.isi.map((satu) => satu.id)).size

    return {
        mapel: [...new Set(props.isi.map((satu) => satu.mapel))],
        bagian: ruang > 1 ? ruang + ' ruang' : props.isi.length + ' bagian',
        tanpaPengawas: props.isi.some((satu) => satu.tanpaPengawas),
        keadaan: kunci.includes('berjalan') ? KEADAAN.berjalan
            : kunci.includes('waktu_habis') ? KEADAAN.waktu_habis
                : kunci.every((satu) => satu === 'ditutup') ? KEADAAN.ditutup : null,
    }
})
</script>

<template>
    <div>
        <button
            v-if="dibagi"
            type="button"
            class="flex min-h-11 w-full flex-wrap items-center gap-x-1.5 gap-y-0.5 rounded-lg px-2 py-1 text-left transition-colors hover:bg-slate-100"
            :aria-expanded="dibuka"
            @click="dibuka = ! dibuka"
        >
            <template v-for="(mapel, urut) in ringkas.mapel" :key="mapel ?? ''">
                <span v-if="titik(mapel)" class="size-2.5 shrink-0 rounded-full" :class="titik(mapel)" aria-hidden="true" />
                <span class="min-w-0 text-base font-semibold wrap-break-word" :class="mapel ? '' : 'text-slate-600'">
                    {{ mapel ?? 'Belum ada siswa' }}<template v-if="urut < ringkas.mapel.length - 1">,</template>
                </span>
            </template>
            <span class="text-sm whitespace-nowrap text-slate-600">· {{ ringkas.bagian }}</span>
            <span v-if="pakaiPengawas && ringkas.tanpaPengawas" class="size-2.5 shrink-0 rounded-full bg-amber-500" title="Ada yang belum ada pengawas">
                <span class="sr-only">Ada yang belum ada pengawas</span>
            </span>
            <Lencana v-if="ringkas.keadaan" :warna="ringkas.keadaan.warna">{{ ringkas.keadaan.kata }}</Lencana>
            <Ikon
                nama="panah"
                :kelas="'h-4 w-4 shrink-0 text-slate-500 transition-transform motion-reduce:transition-none' + (dibuka ? ' rotate-90' : '')"
            />
        </button>

        <ul v-if="! dibagi || dibuka" :class="dibagi ? 'ml-3 border-l-2 border-slate-200 pl-1' : ''">
            <li v-for="satu in props.isi" :key="satu.id + '|' + (satu.mapel ?? '')">
                <Link
                    :href="'/operator/sesi/' + satu.id"
                    class="flex min-h-11 flex-wrap items-center gap-x-1.5 gap-y-0.5 rounded-lg px-2 py-1 transition-colors hover:bg-slate-100"
                >
                    <span v-if="titik(satu.mapel)" class="size-2.5 shrink-0 rounded-full" :class="titik(satu.mapel)" aria-hidden="true" />
                    <span class="min-w-0 text-base font-semibold wrap-break-word" :class="satu.mapel ? '' : 'text-slate-600'">{{ satu.mapel ?? 'Belum ada siswa' }}</span>
                    <span v-if="dibagi && satu.mapel" class="text-sm whitespace-nowrap text-slate-600">· {{ satu.siswa }}</span>
                    <span v-if="ruangLain(satu)" class="min-w-0 text-sm text-slate-600 wrap-break-word">· di {{ satu.ruangan }}</span>
                    <span v-if="pakaiPengawas && satu.tanpaPengawas" class="size-2.5 shrink-0 rounded-full bg-amber-500" title="Belum ada pengawas">
                        <span class="sr-only">Belum ada pengawas</span>
                    </span>
                    <Lencana v-if="keadaan(satu)" :warna="keadaan(satu).warna">{{ keadaan(satu).kata }}</Lencana>
                </Link>
            </li>
        </ul>
    </div>
</template>
