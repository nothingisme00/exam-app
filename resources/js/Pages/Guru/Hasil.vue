<script setup>
import { Link, router } from '@inertiajs/vue3'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanyaRilis } from '../../rilis.js'
import { sebutUjian } from '../../sebutan.js'

defineProps({
    paket: { type: Array, required: true },
})

async function rilis(satu) {
    const jawab = await tanyaRilis(satu.nama, satu.rilis)

    if (jawab === 'rilis') {
        router.post('/guru/hasil/' + satu.id + '/rilis', {}, { preserveScroll: true })
    } else if (jawab === 'periksa') {
        router.visit('/guru/hasil/' + satu.id + '/rekap?tab=butir')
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
                            <Lencana v-else-if="satu.belum_selesai">Ujian masih berlangsung</Lencana>
                            <Lencana v-else-if="satu.esai_belum_dikoreksi > 0" warna="kuning">
                                {{ satu.esai_belum_dikoreksi }} esai menunggu koreksi
                            </Lencana>
                            <template v-else-if="satu.rilis">
                                <Lencana warna="biru">Siap dirilis</Lencana>
                                <Lencana v-if="satu.rilis.perlu_diperiksa > 0" warna="merah">
                                    {{ satu.rilis.perlu_diperiksa }} soal mungkin salah kunci
                                </Lencana>
                            </template>
                        </div>
                        <p class="mt-1 text-base text-slate-600">
                            {{ satu.mapel }} · {{ sebutUjian(satu.jenis_ujian) }} ·
                            {{ satu.sudah_mengumpulkan }} dari {{ satu.jumlah_peserta }} sudah mengumpulkan
                        </p>
                        <!-- Esai baru dinilai sesudah semua ruangnya ditutup,
                             keputusan pemilik produk 11 Oktober 2026. -->
                        <p v-if="! satu.tersegel && satu.belum_selesai" class="mt-1 text-base text-slate-600">
                            {{ satu.belum_selesai }}
                        </p>
                    </div>

                    <div v-if="! satu.tersegel" class="mt-3 flex flex-wrap gap-2 sm:mt-0 sm:shrink-0">
                        <Link
                            v-if="satu.jumlah_esai > 0 && ! satu.jawaban_dibuang && ! satu.belum_selesai"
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
                        <!-- Hanya kalau server menyebut siap, yaitu ujian selesai dan
                             esai beres. Tetap ada selama masih ada siswa yang
                             mengumpulkan tapi belum dirilis, misalnya susulan. -->
                        <button
                            v-if="satu.rilis"
                            type="button"
                            class="tombol tombol-utama tombol-kecil"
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
