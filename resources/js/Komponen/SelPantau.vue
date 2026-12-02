<script setup>
import { computed } from 'vue'
import Lencana from './Lencana.vue'

// Isi satu sel tabel pantau di beranda Pengawasan operator, keputusan pemilik
// produk 2 Desember 2026. Tanpa diketuk terbaca mapel, ruang kalau bukan ruang
// kelasnya sendiri, pengawas, token, dan siswa yang perlu ditolong. Diketuk
// membuka lembar kecil berisi rincian dan tombolnya, lewat emit `pilih`.
//
// Berbeda dari SelJadwal, isinya tidak dilipat, karena operator memantau
// semuanya sekaligus. Ruang campur, misalnya Agama Islam dan Agama Kristen di
// ruang yang sama, jadi satu tombol, karena token dan pengawasnya satu.
const props = defineProps({
    isi: { type: Array, required: true },
    kelas: { type: String, default: null },
    titik: { type: Function, required: true },
    pakaiPengawas: { type: Boolean, default: true },
})

defineEmits(['pilih'])

const KEADAAN = {
    terjadwal: { warna: 'netral', kata: 'Belum dibuka' },
    berjalan: { warna: 'hijau', kata: 'Berjalan' },
    waktu_habis: { warna: 'kuning', kata: 'Waktu habis' },
    ditutup: { warna: 'biru', kata: 'Ditutup' },
}

const ruang = computed(() => {
    const peta = new Map()

    for (const satu of props.isi) {
        if (! peta.has(satu.id)) {
            peta.set(satu.id, { ...satu, mapel: [] })
        }

        peta.get(satu.id).mapel.push(satu.mapel)
    }

    return [...peta.values()]
})

const keadaan = (satu) => KEADAAN[satu.waktu_habis ? 'waktu_habis' : satu.status]

// Yang perlu ditolong merah, belum masuk di ruang yang sudah dibuka kuning.
// Angka lain ada di lembar kecil.
function masalah(satu) {
    const hasil = []
    const terputus = satu.ringkasan?.terputus ?? 0
    const belum = satu.ringkasan?.belum_masuk ?? 0

    if (satu.terkunci) {
        hasil.push({ kata: satu.terkunci + ' terkunci', warna: 'text-red-700 font-semibold' })
    }

    if (terputus) {
        hasil.push({ kata: terputus + ' terputus', warna: 'text-red-700 font-semibold' })
    }

    if (belum && satu.status === 'berjalan') {
        hasil.push({ kata: belum + ' belum masuk', warna: 'text-amber-800' })
    }

    return hasil
}

const beda = (satu) => props.kelas && satu.ruangan.trim().toLowerCase() !== props.kelas.trim().toLowerCase()
</script>

<template>
    <ul>
        <li v-for="satu in ruang" :key="satu.id">
            <button
                type="button"
                class="flex min-h-11 w-full flex-col items-start gap-0.5 rounded-lg px-2 py-1.5 text-left transition-colors hover:bg-slate-100"
                :class="masalah(satu).some((isi) => isi.warna.includes('red')) ? 'bg-red-50 hover:bg-red-100' : ''"
                @click="$emit('pilih', satu.id)"
            >
                <span class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                    <template v-for="(mapel, urut) in satu.mapel" :key="mapel ?? ''">
                        <span v-if="titik(mapel)" class="size-2.5 shrink-0 rounded-full" :class="titik(mapel)" aria-hidden="true" />
                        <span class="min-w-0 text-base font-semibold wrap-break-word" :class="mapel ? '' : 'text-slate-600'">
                            {{ mapel ?? 'Belum ada siswa' }}<template v-if="urut < satu.mapel.length - 1">,</template>
                        </span>
                    </template>
                    <Lencana :warna="keadaan(satu).warna">{{ keadaan(satu).kata }}</Lencana>
                </span>

                <span class="flex flex-wrap gap-x-2 text-sm text-slate-600">
                    <span v-if="beda(satu)" class="wrap-break-word">di {{ satu.ruangan }}</span>
                    <template v-if="pakaiPengawas && satu.status !== 'ditutup'">
                        <span v-if="satu.pengawas" class="wrap-break-word">{{ satu.pengawas }}</span>
                        <span v-else class="inline-flex items-center gap-1 font-medium whitespace-nowrap text-amber-700">
                            <span class="size-2 rounded-full bg-amber-500" aria-hidden="true" />Belum ada pengawas
                        </span>
                    </template>
                    <span v-if="satu.token && satu.status === 'berjalan'" class="whitespace-nowrap">
                        Token <span class="font-semibold text-slate-900 tabular-nums">{{ satu.token }}</span>
                    </span>
                </span>

                <span v-if="masalah(satu).length" class="flex flex-wrap gap-x-2 text-sm">
                    <span v-for="isi in masalah(satu)" :key="isi.kata" class="whitespace-nowrap" :class="isi.warna">{{ isi.kata }}</span>
                </span>
            </button>
        </li>
    </ul>
</template>
