<script setup>
import AturTahunAjaran from '../../Komponen/AturTahunAjaran.vue'
import AturTampilanSekolah from '../../Komponen/AturTampilanSekolah.vue'
import AturUjian from '../../Komponen/AturUjian.vue'
import Utama from '../../Layouts/Utama.vue'

// Dua pekerjaan yang sama sama jarang dibuka, ditumpuk di satu halaman atas
// permintaan pemilik produk 4 Oktober 2026. Isinya di komponen tersendiri
// supaya tiap bagian tetap bisa dibaca sendiri. Sakelar kunci layar ujian
// menyusul 10 Oktober 2026.
defineProps({
    tahunAjaran: { type: Array, required: true },
    nilai: { type: Object, required: true },
    bawaan: { type: Object, required: true },
    pilihanWarna: { type: Object, required: true },
    alamatMasuk: { type: String, required: true },
    kunciLayar: { type: Boolean, default: true },
})
</script>

<template>
    <Utama judul="Pengaturan">
        <div class="space-y-10">
            <AturTahunAjaran :daftar="tahunAjaran" />

            <AturTampilanSekolah
                :nilai="nilai"
                :bawaan="bawaan"
                :pilihan-warna="pilihanWarna"
                :alamat-masuk="alamatMasuk"
            />

            <AturUjian :kunci-layar="kunciLayar" />
        </div>
    </Utama>
</template>
