<script setup>
import KartuPopup from './KartuPopup.vue'
import Lencana from './Lencana.vue'

// Kartu detail satu soal beserta kuncinya, permintaan pemilik produk 11
// Oktober 2026. Dipakai tampilan baca saja paket, layar Ambil dari bank, dan
// sejak 17 November 2026 halaman Periksa paket operator. Ini layar guru
// pemilik soal dan operator pemeriksanya, bukan perangkat siswa, jadi kunci
// boleh tampil. Tanpa soal, kartunya menunggu isi yang sedang diambil dari server.
//
// Hurufnya urutan tulisan guru, sama dengan lembar jawaban, karena siswa
// menerima pilihan yang sudah diacak.
defineProps({
    judul: { type: String, required: true },
    soal: { type: Object, default: null },
})

const emit = defineEmits(['tutup'])

const HURUF = ['A', 'B', 'C', 'D', 'E']
const JENIS = { pg: 'Pilihan ganda', pgk: 'PG kompleks', kategori: 'PG kategori', esai: 'Esai' }
</script>

<template>
    <KartuPopup lebar="max-w-2xl" @tutup="emit('tutup')">
        <template #judul>
            <div class="mb-4 flex items-start justify-between gap-3">
                <h2 class="text-lg font-semibold">{{ judul }}</h2>
                <Lencana v-if="soal" class="shrink-0">{{ JENIS[soal.jenis] }}</Lencana>
            </div>
        </template>

        <p v-if="! soal" class="py-6 text-center text-base text-slate-600">Memuat soal…</p>

        <template v-else>
            <div v-if="soal.cerita" class="mb-4 rounded-xl bg-slate-50 p-4">
                <p class="text-sm font-semibold text-slate-600">Cerita</p>
                <p class="mt-1 whitespace-pre-line text-base">{{ soal.cerita.teks }}</p>
                <img
                    v-if="soal.cerita.gambar"
                    :src="soal.cerita.gambar"
                    alt="Gambar cerita"
                    class="mt-3 max-h-60 rounded-lg border border-slate-200"
                >
            </div>

            <p class="whitespace-pre-line text-base">{{ soal.teks }}</p>
            <img
                v-if="soal.gambar"
                :src="soal.gambar"
                alt="Gambar soal"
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
                        <p class="grow whitespace-pre-line text-base">{{ pilih.teks }}</p>
                        <p v-if="pilih.benar" class="mt-1 sm:mt-0 sm:shrink-0">
                            <Lencana warna="hijau">Kunci</Lencana>
                        </p>
                    </div>
                </li>
            </ul>
        </template>

        <template #tombol>
            <button type="button" class="tombol tombol-sekunder" @click="emit('tutup')">Tutup</button>
            <slot name="tombol" />
        </template>
    </KartuPopup>
</template>
