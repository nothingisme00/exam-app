<script setup>
import { diJenjang } from '../mapel.js'

// Tombol X, XI, XII di tiap baris daftar Mata pelajaran, keputusan pemilik
// produk 15 Desember 2026: jenjang mapel diganti langsung dari daftarnya tanpa
// membuka Ubah satu per satu. Yang menyimpan halamannya, lewat emit ubah.
const props = defineProps({
    mapel: { type: Object, required: true },
    // [{ tingkat: 10, nama: 'Kelas X' }], sama dengan centang di formulirnya.
    pilihan: { type: Array, required: true },
})

const emit = defineEmits(['ubah'])

const menyala = () => props.pilihan.map((satu) => satu.tingkat).filter((tingkat) => diJenjang(props.mapel, tingkat))

// Yang terakhir menyala tidak bisa dimatikan, karena mapel tanpa jenjang akan
// terbaca untuk semua jenjang. Tidak memudar, supaya tetap terbaca menyala.
const terakhir = (tingkat) => menyala().length === 1 && menyala()[0] === tingkat

function alih(tingkat) {
    if (! terakhir(tingkat)) {
        emit('ubah', diJenjang(props.mapel, tingkat) ? menyala().filter((satu) => satu !== tingkat) : [...menyala(), tingkat])
    }
}
</script>

<template>
    <div class="flex gap-1" role="group" :aria-label="'Jenjang ' + mapel.nama">
        <button
            v-for="satu in pilihan"
            :key="satu.tingkat"
            type="button"
            class="tombol tombol-sekunder tombol-kecil min-w-11 px-2"
            :class="diJenjang(mapel, satu.tingkat) ? 'pilihan-nyala' : 'font-normal text-slate-500'"
            :aria-label="satu.nama"
            :aria-pressed="diJenjang(mapel, satu.tingkat)"
            :aria-disabled="terakhir(satu.tingkat)"
            :title="terakhir(satu.tingkat) ? 'Paling sedikit satu jenjang' : null"
            @click="alih(satu.tingkat)"
        >
            {{ satu.nama.replace('Kelas ', '') }}
        </button>
    </div>
</template>
