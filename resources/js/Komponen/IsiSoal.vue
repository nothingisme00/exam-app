<script>
export const JENIS = { pg: 'Pilihan ganda', pgk: 'PG kompleks', kategori: 'PG kategori', esai: 'Esai' }
</script>

<script setup>
import Lencana from './Lencana.vue'
import TeksRumus from './TeksRumus.vue'

// Badan satu soal beserta kuncinya: cerita, teks, gambar, lalu pilihan atau
// keterangan esai. Dipakai kartu DetailSoal dan halaman Periksa paket operator
// yang sejak 19 November 2026 menampilkan soal utuh tanpa diketuk. Ini layar
// guru pemilik soal dan operator pemeriksanya, bukan perangkat siswa, jadi
// kunci boleh tampil.
//
// Hurufnya urutan tulisan guru, sama dengan lembar jawaban, karena siswa
// menerima pilihan yang sudah diacak.
defineProps({
    soal: { type: Object, required: true },
    // Periksa paket menulis cerita sekali di atas anggota pertamanya.
    denganCerita: { type: Boolean, default: true },
})

const HURUF = ['A', 'B', 'C', 'D', 'E']
</script>

<template>
    <div v-if="denganCerita && soal.cerita" class="mb-4 rounded-xl bg-slate-50 p-4">
        <p class="text-sm font-semibold text-slate-600">Cerita</p>
        <p class="mt-1 whitespace-pre-line text-base"><TeksRumus :teks="soal.cerita.teks" /></p>
        <img
            v-if="soal.cerita.gambar"
            :src="soal.cerita.gambar"
            alt="Gambar cerita"
            loading="lazy"
            class="mt-3 max-h-60 rounded-lg border border-slate-200"
        >
    </div>

    <p class="whitespace-pre-line text-base"><TeksRumus :teks="soal.teks" /></p>
    <img
        v-if="soal.gambar"
        :src="soal.gambar"
        alt="Gambar soal"
        loading="lazy"
        class="mt-3 max-h-72 rounded-lg border border-slate-200"
    >

    <!-- Bukan skor maksimal sejak 12 Oktober 2026. Esai lama di bank
         bisa bernilai lain, dan salinannya tetap jadi 10. -->
    <p v-if="soal.jenis === 'esai'" class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-base text-slate-700">
        Dinilai guru sesudah ujian
    </p>

    <ul v-else class="mt-4 space-y-2">
        <li
            v-for="(pilih, urut) in soal.pilihan"
            :key="urut"
            class="flex items-start gap-3 rounded-lg border px-3 py-2"
            :class="pilih.benar ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200'"
        >
            <span class="w-5 shrink-0 text-base font-semibold" :class="pilih.benar ? 'text-emerald-800' : 'text-slate-600'">
                {{ HURUF[urut] }}
            </span>
            <!-- Di HP lencananya turun ke bawah teks, pola LembarJawaban,
                 supaya teks pilihan tidak terjepit. -->
            <div class="min-w-0 grow sm:flex sm:items-start sm:gap-3">
                <div class="grow">
                    <p v-if="pilih.teks" class="whitespace-pre-line text-base"><TeksRumus :teks="pilih.teks" /></p>
                    <img v-if="pilih.gambar" :src="pilih.gambar" :alt="'Gambar pilihan ' + HURUF[urut]" loading="lazy" class="max-h-40 rounded-lg border border-slate-200" :class="{ 'mt-2': pilih.teks }">
                </div>
                <p v-if="pilih.benar" class="mt-1 sm:mt-0 sm:shrink-0">
                    <Lencana warna="hijau">Kunci</Lencana>
                </p>
            </div>
        </li>
    </ul>
</template>
