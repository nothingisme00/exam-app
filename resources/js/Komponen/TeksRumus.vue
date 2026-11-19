<script setup>
import { potong } from '../soal/rumus.js'

// Teks soal dengan rumus, lihat soal/rumus.js. Tanpa pembungkus, jadi <p>
// induknya tetap memegang whitespace-pre-line, ukuran huruf, dan pemotong kata
// panjang. Tulisan sr-only untuk pembaca layar.
//
// Urutan di DOM sama dengan urutan dibaca (lambang, dari, sampai). Batas atas
// dinaikkan lewat order di CSS.
defineProps({
    teks: { type: String, default: '' },
    // Dipakai dirinya sendiri untuk isi tiap rumus.
    potongan: { type: Array, default: null },
})
</script>

<template>
    <template v-for="(satu, ke) in potongan ?? potong(teks ?? '')" :key="ke">
        <template v-if="typeof satu === 'string'">{{ satu }}</template>

        <span v-else-if="satu.jenis === 'pecahan'" class="pecahan">
            <span><TeksRumus :potongan="satu.atas" /></span>
            <span class="sr-only"> per </span>
            <span><TeksRumus :potongan="satu.bawah" /></span>
        </span>

        <span v-else-if="satu.jenis === 'pangkat'" class="pangkat"><span class="sr-only"> pangkat </span><TeksRumus :potongan="satu.isi" /></span>

        <span v-else-if="satu.jenis === 'indeks'" class="indeks"><span class="sr-only"> indeks </span><TeksRumus :potongan="satu.isi" /></span>

        <span v-else-if="satu.jenis === 'akar'" class="akar">{{ satu.tanda }}<span class="akar-isi"><TeksRumus :potongan="satu.isi" /></span><span class="sr-only"> tutup akar </span></span>

        <span v-else-if="satu.samping" class="batas-samping">
            <span class="operator-besar">{{ satu.operator }}</span>
            <span class="batas">
                <span><span v-if="satu.bawah.length" class="sr-only"> dari </span><TeksRumus :potongan="satu.bawah" /></span>
                <span class="batas-atas"><span v-if="satu.atas.length" class="sr-only"> sampai </span><TeksRumus :potongan="satu.atas" /></span>
            </span>
        </span>

        <span v-else class="batas-tengah" :class="{ 'align-baseline': ! satu.atas.length }">
            <span :class="{ 'operator-besar': satu.operator !== 'lim' }">{{ satu.operator }}</span>
            <span v-if="satu.bawah.length" class="batas-kecil"><span class="sr-only"> dari </span><TeksRumus :potongan="satu.bawah" /></span>
            <span v-if="satu.atas.length" class="batas-kecil batas-atas"><span class="sr-only"> sampai </span><TeksRumus :potongan="satu.atas" /></span>
        </span>
    </template>
</template>
