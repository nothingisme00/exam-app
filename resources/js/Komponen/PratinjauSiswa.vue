<script setup>
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import { bentukWaktu } from '../ujian/pesan.js'
import Ikon from './Ikon.vue'
import TeksRumus from './TeksRumus.vue'

// Tiruan layar pengerjaan siswa di Pages/Siswa/Ujian.vue. Sengaja ditulis
// ulang, bukan memakai halaman itu, karena halaman siswa terikat pada mesin
// ujian. Kelas di dalam layar ini disalin dari sana, jadi kalau tampilan
// siswa berubah, bagian ini ikut disesuaikan.
//
// Sejak 19 November 2026 layarnya digambar selebar HP sungguhan, 360 piksel,
// lengkap dengan bilah atas dan bilah bawah, lalu dikecilkan utuh lewat zoom.
// Dulu bingkainya 256 piksel dengan huruf 16 piksel, jadi terlihat seperti
// layar yang diperbesar. Zoom, bukan transform: scale, karena transform tidak
// mengecilkan ruang yang dipakai dan kartunya jadi berongga.
//
// Kunci jawaban tidak ditandai, karena siswa memang tidak pernah melihatnya.
// Tanda air tidak ditiru, karena pratinjau tidak punya siswa.
const props = defineProps({
    jenis: { type: String, required: true },
    teks: { type: String, default: '' },
    pilihan: { type: Array, default: () => [] },
    gambar: { type: String, default: null },
    nomor: { type: Number, required: true },
    jumlah: { type: Number, default: null },
    durasi: { type: Number, default: null },
    acakPilihan: { type: Boolean, default: false },
    stimulus: { type: Object, default: null },
})

const HURUF = 'ABCDEFGH'
// Tiap pilihan berupa { teks, gambar }, karena pilihan boleh bergambar saja.
const pilihanTerisi = computed(() => props.pilihan.filter((satu) => satu.teks.trim() || satu.gambar))
const total = computed(() => Math.max(props.jumlah ?? 0, props.nomor))

// Layar siswa selalu terang. Di tema gelap .tiruan mengembalikan warna terang,
// dan data-warna mengembalikan palet sekolahnya.
const warna = usePage().props.merek?.warna
</script>

<template>
    <div class="kartu">
        <p class="text-base font-semibold">Pratinjau · HP siswa</p>

        <div class="tiruan tenang mx-auto mt-4 w-fit rounded-[2.25rem] bg-slate-900 p-2" :data-warna="warna">
            <div
                class="relative flex h-[640px] w-[360px] flex-col overflow-hidden rounded-[2rem] bg-white text-slate-900"
                style="zoom: 0.72"
            >
                <!-- Baris status HP dan kamera depan. -->
                <div class="relative flex h-8 shrink-0 items-center justify-between px-7 text-sm font-semibold tabular-nums" aria-hidden="true">
                    <span>07.30</span>
                    <span class="absolute top-2 left-1/2 h-5 w-5 -translate-x-1/2 rounded-full bg-slate-900" />
                    <span class="flex items-center gap-1.5">
                        <span class="flex items-end gap-0.5">
                            <span class="block h-1.5 w-1 rounded-sm bg-slate-900" />
                            <span class="block h-2.5 w-1 rounded-sm bg-slate-900" />
                            <span class="block h-3.5 w-1 rounded-sm bg-slate-900" />
                        </span>
                        <span class="flex h-3 w-6 items-center rounded-sm border-2 border-slate-900 p-px">
                            <span class="block h-full w-3/4 rounded-xs bg-slate-900" />
                        </span>
                    </span>
                </div>

                <!-- Bilah atas siswa: nomor soal, sisa waktu, titik tersimpan,
                     dan tombol Muat ulang. -->
                <div class="flex shrink-0 items-center gap-2 border-y border-slate-200 bg-white px-4 py-2" aria-hidden="true">
                    <p class="grow text-base font-semibold">
                        Soal {{ nomor }}<template v-if="total > nomor"> dari {{ total }}</template>
                    </p>
                    <p class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-lg font-semibold tabular-nums">
                        {{ bentukWaktu(durasi ? durasi * 60 : null) }}
                    </p>
                    <span class="flex items-center gap-1">
                        <span class="block h-3 w-3 rounded-full bg-emerald-600" />
                        <span class="text-sm text-slate-600">Tersimpan</span>
                    </span>
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-tombol border border-slate-300 text-slate-700">
                        <Ikon nama="ulang" kelas="h-5 w-5" />
                    </span>
                </div>

                <div class="grow overflow-y-auto px-4 pt-6 pb-6">
                    <div v-if="stimulus" class="mb-5 rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="whitespace-pre-line wrap-break-word text-lg leading-relaxed"><TeksRumus :teks="stimulus.teks" /></p>
                        <img v-if="stimulus.gambar" :src="stimulus.gambar" alt="" class="mx-auto mt-3 block max-h-96 max-w-full rounded-xl border border-slate-200">
                    </div>

                    <p v-if="teks.trim()" class="whitespace-pre-line wrap-break-word text-lg leading-relaxed"><TeksRumus :teks="teks" /></p>
                    <p v-else class="text-lg text-slate-400">Soal muncul di sini</p>

                    <template v-if="gambar">
                        <img :src="gambar" alt="" class="mx-auto mt-4 block max-h-96 max-w-full rounded-xl border border-slate-200">
                        <span class="mt-1 block text-base text-slate-600">Ketuk gambar untuk memperbesar</span>
                    </template>

                    <div v-if="jenis === 'esai'" class="mt-6">
                        <p class="text-base font-medium">Jawaban Anda</p>
                        <div class="mt-2 h-48 rounded-xl border border-slate-300 bg-white" />
                    </div>

                    <template v-else>
                        <p v-if="jenis === 'pgk'" class="mt-6 text-base text-slate-600">Jawaban benar bisa lebih dari satu.</p>

                        <ul class="space-y-3" :class="jenis === 'pgk' ? 'mt-3' : 'mt-6'">
                            <li
                                v-for="(isi, urut) in pilihanTerisi"
                                :key="urut"
                                class="flex min-h-14 w-full items-center gap-3 rounded-xl border border-slate-300 bg-white px-4 py-3 text-lg leading-relaxed"
                            >
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center border-2 border-slate-400 text-base font-semibold text-slate-700"
                                    :class="jenis === 'pgk' ? 'rounded-md' : 'rounded-full'"
                                >{{ HURUF[urut] }}</span>
                                <span class="min-w-0 grow wrap-break-word">
                                    <TeksRumus v-if="isi.teks.trim()" :teks="isi.teks" />
                                    <img v-if="isi.gambar" :src="isi.gambar" alt="" class="block max-h-40 rounded-lg border border-slate-200" :class="{ 'mt-2': isi.teks.trim() }">
                                </span>
                            </li>
                        </ul>
                    </template>
                </div>

                <!-- Bilah bawah siswa, dua baris seperti aslinya. -->
                <div class="shrink-0 border-t border-slate-200 bg-white" aria-hidden="true">
                    <div class="grid grid-cols-2 gap-2 px-4 pt-3">
                        <span class="tombol tombol-sekunder px-3" :class="{ 'opacity-50': nomor === 1 }">
                            <Ikon nama="kembali" kelas="h-5 w-5 shrink-0" />
                            Sebelumnya
                        </span>
                        <span class="tombol tombol-utama px-3">
                            Berikutnya
                            <Ikon nama="panah" kelas="h-5 w-5 shrink-0" />
                        </span>
                    </div>
                    <div class="grid grid-cols-[auto_1fr] gap-2 px-4 py-3">
                        <span class="tombol tombol-sekunder px-4">
                            <Ikon nama="bendera" kelas="h-5 w-5 shrink-0" />
                            Ragu
                        </span>
                        <span class="tombol tombol-sekunder px-4">
                            Nomor soal
                            <span class="rounded-md bg-slate-100 px-1.5 tabular-nums">0/{{ total }}</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <p v-if="acakPilihan && jenis !== 'esai' && jenis !== 'kategori'" class="mt-3 text-center text-sm text-slate-500">
            Urutan pilihan diacak untuk tiap siswa
        </p>
    </div>
</template>
