<script setup>
import { naik, sisipkan, turun } from '../soal/tempel.js'

// Papan simbol untuk menulis rumus tanpa Word, keputusan pemilik produk
// 5 Oktober 2026. Simbol masuk ke kotak yang terakhir dipilih guru.
//
// Semua tombol menolak mousedown, supaya kursor dan papan ketik HP tidak lepas
// dari kotak soal waktu tombolnya ditekan.
const props = defineProps({
    // Fungsi, bukan elemen, karena kotak pilihan yang terakhir dipilih bisa
    // sudah dihapus waktu tombolnya ditekan.
    kotak: { type: Function, required: true },
})

const arah = defineModel('arah', { type: String, default: null })

const KECIL = { naik: ['x²', 'Pangkat'], turun: ['x₂', 'Indeks'] }
const SIMBOL = [...'√π°±×÷≤≥≠≈∞∠∫∑αβθλμρΔΩ→⇌↑↓']

// Seperti tombol x² di Word. Tulisan yang diblok langsung diubah. Tanpa blok,
// tombolnya menyala dan ketikan berikutnya ikut kecil sampai ditekan lagi.
function tulisKecil(ke) {
    const tujuan = props.kotak()

    if (tujuan.selectionStart !== tujuan.selectionEnd) {
        const terblok = tujuan.value.slice(tujuan.selectionStart, tujuan.selectionEnd)
        sisipkan(tujuan, ke === 'naik' ? naik(terblok) : turun(terblok))

        return
    }

    arah.value = arah.value === ke ? null : ke
    tujuan.focus()
}
</script>

<template>
    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Simbol rumus">
        <button
            v-for="([tulisan, label], ke) in KECIL"
            :key="ke"
            type="button"
            class="tombol tombol-kecil tombol-pil min-w-11 px-2"
            :class="arah === ke ? 'tombol-utama' : 'tombol-sekunder'"
            :aria-pressed="arah === ke"
            :aria-label="label"
            :title="label"
            @mousedown.prevent
            @click="tulisKecil(ke)"
        >
            {{ tulisan }}
        </button>

        <button
            v-for="simbol in SIMBOL"
            :key="simbol"
            type="button"
            class="tombol tombol-sekunder tombol-kecil tombol-pil min-w-11 px-2"
            @mousedown.prevent
            @click="sisipkan(kotak(), simbol)"
        >
            {{ simbol }}
        </button>
    </div>
</template>
