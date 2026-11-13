<script setup>
// Satu kotak centang berlabel, dipakai Paket baru, Siswa, dan Jadwalkan ujian
// sejak 13 November 2026. Isinya melebar, supaya baris kelas di Paket baru
// bisa menaruh jumlah siswa rata kanan.
//
// Sengaja :checked, bukan v-model. Arahan v-model checkbox menyetel keadaan
// awalnya sesudah dipasang, jadi kotak yang muncul lalu langsung dicentang
// dalam satu putaran, misalnya kelas yang tampil lagi saat mapel diganti,
// ditimpa kembali jadi kosong sementara bingkainya sudah biru.
const nyala = defineModel({ type: Boolean, default: false })
</script>

<template>
    <label class="centang" :class="{ 'centang-nyala': nyala }">
        <input type="checkbox" :checked="nyala" @change="nyala = $event.target.checked">
        <span class="min-w-0 grow"><slot /></span>
    </label>
</template>
