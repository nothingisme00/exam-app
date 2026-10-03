<script setup>
import { computed } from 'vue'
import Isian from './Isian.vue'
import { sebutUjian } from '../sebutan.js'

// Aturan satu paket yang ditentukan operator di halaman periksa paket. Sejak
// 3 Oktober 2026 paketnya dibuat guru, jadi jenjang ikut kelas tujuan yang
// dipilih guru dan tidak diatur di sini.
//
// Kedua jumlah soal menghitung semua soal termasuk esai. Esai selalu
// dikerjakan semua siswa, jadi yang diundi hanya soal pilihan ganda. Target
// soal ditulis boleh kosong, artinya guru menulis sebanyak yang dia mau.
const props = defineProps({
    isian: { type: Object, required: true },
    jenisUjian: { type: Array, required: true },
})

const pengacak = computed(() => {
    const selisih = Number(props.isian.jumlah_soal_ditulis) - Number(props.isian.jumlah_soal_dikerjakan)

    return Number.isInteger(selisih) && selisih > 0 ? selisih : 0
})
</script>

<template>
    <div class="space-y-5">
        <fieldset>
            <legend class="text-base font-medium">Jenis ujian</legend>
            <div class="mt-2 flex gap-2">
                <button
                    v-for="satu in jenisUjian"
                    :key="satu"
                    type="button"
                    class="tombol tombol-pil grow sm:grow-0"
                    :class="isian.jenis_ujian === satu ? 'tombol-utama' : 'tombol-sekunder'"
                    :aria-pressed="isian.jenis_ujian === satu"
                    @click="isian.jenis_ujian = satu"
                >
                    {{ sebutUjian(satu) }}
                </button>
            </div>
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-[1fr_10rem]">
            <Isian v-model="isian.nama" label="Nama paket" :kesalahan="isian.errors.nama" />

            <Isian v-slot="{ id }" v-model="isian.durasi_menit" label="Durasi (menit)" :kesalahan="isian.errors.durasi_menit">
                <input :id="id" v-model="isian.durasi_menit" type="number" min="5" max="480" class="isian mt-2">
            </Isian>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <Isian
                v-slot="{ id }"
                v-model="isian.jumlah_soal_ditulis"
                label="Target soal ditulis guru (boleh kosong)"
                :kesalahan="isian.errors.jumlah_soal_ditulis"
            >
                <input :id="id" v-model="isian.jumlah_soal_ditulis" type="number" min="1" max="300" class="isian mt-2">
            </Isian>

            <Isian
                v-slot="{ id }"
                v-model="isian.jumlah_soal_dikerjakan"
                label="Soal dikerjakan siswa"
                :kesalahan="isian.errors.jumlah_soal_dikerjakan"
            >
                <input :id="id" v-model="isian.jumlah_soal_dikerjakan" type="number" min="1" max="300" class="isian mt-2">
            </Isian>
        </div>

        <p class="text-base text-slate-600">
            <template v-if="pengacak">{{ pengacak }} soal jadi pengacak. Esai selalu dikerjakan semua siswa.</template>
            <template v-else>Semua siswa mengerjakan soal yang sama.</template>
        </p>

        <div class="space-y-3">
            <label class="flex min-h-11 cursor-pointer items-center gap-3">
                <input v-model="isian.acak_soal" type="checkbox" role="switch" class="sakelar">
                <span class="text-base">Acak urutan soal</span>
            </label>
            <label class="flex min-h-11 cursor-pointer items-center gap-3">
                <input v-model="isian.tampilkan_nilai" type="checkbox" role="switch" class="sakelar">
                <span class="text-base">Siswa boleh melihat nilai</span>
            </label>
            <p class="text-sm text-slate-500">Urutan pilihan jawaban selalu diacak.</p>
        </div>
    </div>
</template>
