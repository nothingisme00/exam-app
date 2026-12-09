<script setup>
import { router } from '@inertiajs/vue3'
import { tanya } from '../tanya.js'

// Tombol Hapus semua di halaman impor siswa, guru, dan mapel, supaya data
// yang terlanjur diunggah bisa diulang. Keputusan pemilik produk 16 November
// 2026. Server melewati data yang sudah dipakai ujian atau nilai.
const props = defineProps({
    alamat: { type: String, required: true },
    sebutan: { type: String, required: true },
    dilewati: { type: String, required: true },
})

async function hapus() {
    if (await tanya('Hapus semua ' + props.sebutan + '? ' + props.dilewati + ' Tidak bisa dibatalkan.', { tombol: 'Hapus semua', bahaya: true, tahan: true })) {
        router.delete(props.alamat, { preserveScroll: true })
    }
}
</script>

<template>
    <div class="mt-3 flex justify-end">
        <button type="button" class="tombol tombol-bahaya tombol-kecil" @click="hapus">Hapus semua {{ sebutan }}</button>
    </div>
</template>
