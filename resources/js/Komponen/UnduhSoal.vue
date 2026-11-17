<script setup>
import { ref } from 'vue'
import Ikon from './Ikon.vue'
import KartuPopup from './KartuPopup.vue'

// Unduh soal paket ke Excel berbentuk template, keputusan pemilik produk 17
// November 2026. Satu berkas per jenis soal, karena satu template hanya satu
// jenis. Paket satu jenis langsung mengunduh, paket campur membuka kartu
// pilihan jenis. Dipakai halaman paket guru dan Periksa paket operator.
//
// Tautan biasa, bukan Link Inertia, karena yang diambil berkas.
const props = defineProps({
    // Alamat paket, misalnya /guru/paket/12.
    alamat: { type: String, required: true },
    unduhan: { type: Array, required: true },
    // Kelas tambahan tombolnya, misalnya grow di baris tombol yang melebar di HP.
    kelas: { type: String, default: '' },
})

const JENIS = { pg: 'Pilihan ganda', pgk: 'PG kompleks', kategori: 'PG kategori', esai: 'Esai' }

const terbuka = ref(false)

const alamatJenis = (jenis) => props.alamat + '/unduh/' + jenis
</script>

<template>
    <a
        v-if="unduhan.length === 1"
        :href="alamatJenis(unduhan[0].jenis)"
        :class="['tombol tombol-sekunder tombol-kecil', kelas]"
    >
        Unduh Excel
    </a>

    <button
        v-else-if="unduhan.length"
        type="button"
        :class="['tombol tombol-sekunder tombol-kecil', kelas]"
        @click="terbuka = true"
    >
        Unduh Excel
    </button>

    <KartuPopup v-if="terbuka" @tutup="terbuka = false">
        <template #judul>
            <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">Unduh Excel</h2>
        </template>

        <div class="mt-4 grid gap-2">
            <a
                v-for="satu in unduhan"
                :key="satu.jenis"
                :href="alamatJenis(satu.jenis)"
                class="pilihan-tindakan"
                @click="terbuka = false"
            >
                <span class="ubin-tindakan bg-merek-50 text-merek-700"><Ikon nama="unduh" /></span>
                <span class="block min-w-0 grow">
                    <span class="block font-semibold">{{ JENIS[satu.jenis] }}</span>
                    <span class="block text-sm text-slate-600">{{ satu.jumlah }} soal</span>
                </span>
            </a>
        </div>

        <template #tombol>
            <button type="button" class="tombol tombol-sekunder" @click="terbuka = false">Tutup</button>
        </template>
    </KartuPopup>
</template>
