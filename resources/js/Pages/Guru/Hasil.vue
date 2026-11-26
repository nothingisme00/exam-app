<script setup>
import { Link, router } from '@inertiajs/vue3'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { sebutUjian } from '../../sebutan.js'
import { tanya } from '../../tanya.js'

defineProps({
    paket: { type: Array, required: true },
})

// Siswa hanya melihat nilainya kalau operator menyalakan Siswa boleh melihat
// nilai di aturan paket, sesuai PRD 7.3.
async function rilis(satu) {
    const akibat = satu.tampilkan_nilai
        ? 'Sesudah dirilis, siswa langsung bisa melihat nilainya.'
        : 'Operator tidak mengizinkan siswa melihat nilai paket ini, jadi nilainya hanya masuk rekap.'

    if (await tanya('Rilis nilai ' + satu.nama + '? ' + akibat, { tombol: 'Rilis' })) {
        router.post('/guru/hasil/' + satu.id + '/rilis')
    }
}
</script>

<template>
    <Utama judul="Hasil ujian" lebar="max-w-4xl">
        <Kosong v-if="paket.length === 0" judul="Belum ada hasil" ikon="hasil" />

        <ul v-else class="space-y-3">
            <li v-for="satu in paket" :key="satu.id" class="kartu">
                <div class="sm:flex sm:items-center sm:gap-4">
                    <div class="min-w-0 grow">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-base font-semibold">{{ satu.nama }}</p>
                            <!-- Rekap memuat semua soal beserta kuncinya, jadi ikut
                                 disegel sampai ujiannya mulai. -->
                            <Lencana v-if="satu.tersegel">Disegel sampai ujian dimulai</Lencana>
                            <Lencana v-else-if="satu.dirilis" warna="hijau">Nilai sudah dirilis</Lencana>
                            <Lencana v-else-if="satu.belum_bisa_koreksi">Ujian masih berlangsung</Lencana>
                            <Lencana v-else-if="satu.esai_belum_dikoreksi > 0" warna="kuning">
                                {{ satu.esai_belum_dikoreksi }} esai menunggu koreksi
                            </Lencana>
                        </div>
                        <p class="mt-1 text-base text-slate-600">
                            {{ satu.mapel }} · {{ sebutUjian(satu.jenis_ujian) }} ·
                            {{ satu.sudah_mengumpulkan }} dari {{ satu.jumlah_peserta }} sudah mengumpulkan
                        </p>
                        <!-- Esai baru dinilai sesudah semua ruangnya ditutup,
                             keputusan pemilik produk 11 Oktober 2026. -->
                        <p v-if="! satu.tersegel && satu.belum_bisa_koreksi" class="mt-1 text-base text-slate-600">
                            {{ satu.belum_bisa_koreksi }}
                        </p>
                    </div>

                    <div v-if="! satu.tersegel" class="mt-3 flex flex-wrap gap-2 sm:mt-0 sm:shrink-0">
                        <Link
                            v-if="satu.jumlah_esai > 0 && ! satu.jawaban_dibuang && ! satu.belum_bisa_koreksi"
                            :href="'/guru/hasil/' + satu.id + '/koreksi'"
                            class="tombol tombol-kecil"
                            :class="satu.esai_belum_dikoreksi > 0 ? 'tombol-utama' : 'tombol-sekunder'"
                        >
                            Koreksi esai
                        </Link>
                        <Link
                            :href="'/guru/hasil/' + satu.id + '/rekap'"
                            class="tombol tombol-sekunder tombol-kecil"
                        >
                            Rekap nilai
                        </Link>
                        <!-- Tetap ada selama masih ada siswa yang mengumpulkan
                             tapi belum dirilis, misalnya siswa susulan. -->
                        <button
                            v-if="! satu.dirilis && satu.sudah_mengumpulkan > 0"
                            type="button"
                            class="tombol tombol-kecil"
                            :class="satu.esai_belum_dikoreksi > 0 ? 'tombol-sekunder' : 'tombol-utama'"
                            @click="rilis(satu)"
                        >
                            Rilis nilai
                        </button>
                    </div>
                </div>
            </li>
        </ul>
    </Utama>
</template>
