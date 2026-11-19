<script setup>
import { computed } from 'vue'
import TeksRumus from './TeksRumus.vue'

// Tiruan kecil layar pengerjaan siswa di Pages/Siswa/Ujian.vue. Sengaja
// ditulis ulang, bukan memakai halaman itu, karena halaman siswa terikat pada
// mesin ujian. Kalau tampilan siswa berubah, bagian ini ikut disesuaikan.
//
// Kunci jawaban tidak ditandai, karena siswa memang tidak pernah melihatnya.
const props = defineProps({
    jenis: { type: String, required: true },
    teks: { type: String, default: '' },
    pilihan: { type: Array, default: () => [] },
    gambar: { type: String, default: null },
    nomor: { type: Number, required: true },
    jumlah: { type: Number, default: null },
    acakPilihan: { type: Boolean, default: false },
    stimulus: { type: Object, default: null },
})

const pilihanTerisi = computed(() => props.pilihan.filter((teks) => teks.trim()))
</script>

<template>
    <div class="kartu">
        <div class="flex items-baseline justify-between gap-2">
            <p class="text-base font-semibold">Pratinjau · HP siswa</p>
            <p class="text-sm text-slate-500">Soal {{ nomor }}<template v-if="jumlah >= nomor">/{{ jumlah }}</template></p>
        </div>

        <div class="mx-auto mt-4 w-full max-w-64 rounded-4xl border-8 border-slate-900 bg-white">
            <div class="min-h-56 px-4 py-5">
                <div v-if="stimulus" class="mb-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <p class="line-clamp-4 whitespace-pre-line text-sm leading-relaxed"><TeksRumus :teks="stimulus.teks" /></p>
                    <img v-if="stimulus.gambar" :src="stimulus.gambar" alt="" class="mt-2 w-full rounded-lg">
                </div>

                <p v-if="teks.trim()" class="whitespace-pre-line text-base leading-relaxed"><TeksRumus :teks="teks" /></p>
                <p v-else class="text-base text-slate-400">Soal muncul di sini</p>

                <img v-if="gambar" :src="gambar" alt="" class="mt-3 w-full rounded-xl border border-slate-200">

                <div
                    v-if="jenis === 'esai'"
                    class="mt-4 h-24 rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-base text-slate-400"
                >
                    Jawaban siswa
                </div>

                <template v-else>
                    <p v-if="jenis === 'pgk'" class="mt-4 text-sm text-slate-600">Jawaban benar bisa lebih dari satu.</p>

                    <ul class="space-y-2" :class="jenis === 'pgk' ? 'mt-2' : 'mt-4'">
                        <li
                            v-for="(isi, urut) in pilihanTerisi"
                            :key="urut"
                            class="flex min-h-11 items-center gap-3 rounded-xl border border-slate-300 px-3 py-2 text-base"
                        >
                            <span
                                class="flex h-6 w-6 shrink-0 items-center justify-center border-2 border-slate-400 text-sm font-semibold text-slate-700"
                                :class="jenis === 'pgk' ? 'rounded-md' : 'rounded-full'"
                                aria-hidden="true"
                            >{{ 'ABCDEFGH'[urut] }}</span>
                            <span class="min-w-0 wrap-break-word"><TeksRumus :teks="isi" /></span>
                        </li>
                    </ul>
                </template>
            </div>
        </div>

        <p v-if="acakPilihan && jenis !== 'esai' && jenis !== 'kategori'" class="mt-3 text-center text-sm text-slate-500">
            Urutan pilihan diacak untuk tiap siswa
        </p>
    </div>
</template>
