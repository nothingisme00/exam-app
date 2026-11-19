<script setup>
import { computed } from 'vue'
import { KEADAAN } from './BarisPeserta.vue'

// Angka tiap keadaan duduk di tombol penyaringnya sendiri, pola yang dipilih
// pemilik produk untuk Setoran soal. Menggantikan empat kotak angka besar
// yang memakan setengah layar HP sebelum nama siswa pertama terlihat.
// Bawaannya keadaan siswa di layar pengawas, yang keempatnya selalu tampil
// walaupun nol supaya letaknya tidak melompat tiap penyegaran. Daftar paket
// guru mengirim daftarnya sendiri lewat daftar.
const props = defineProps({
    ringkasan: { type: Object, required: true },
    daftar: { type: Array, default: () => Object.entries(KEADAAN).map(([nama, kabar]) => [nama, kabar.kata]) },
    label: { type: String, default: 'Keadaan' },
})

const pilihan = defineModel({ type: String, default: 'semua' })

const tombol = computed(() => {
    const isi = props.daftar.map(([kunci, kata]) => [kunci, kata, props.ringkasan[kunci] ?? 0])

    return [['semua', 'Semua', isi.reduce((jumlah, satu) => jumlah + satu[2], 0)], ...isi]
})
</script>

<template>
    <div class="flex flex-wrap gap-2" role="group" :aria-label="label">
        <button
            v-for="[kunci, kata, jumlah] in tombol"
            :key="kunci"
            type="button"
            class="tombol tombol-kecil"
            :class="pilihan === kunci ? 'tombol-utama' : 'tombol-sekunder'"
            :aria-pressed="pilihan === kunci"
            @click="pilihan = kunci"
        >
            {{ kata }}
            <span class="font-bold tabular-nums">{{ jumlah }}</span>
        </button>
    </div>
</template>
