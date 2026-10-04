<script setup>
import AturTahunAjaran from '../../Komponen/AturTahunAjaran.vue'
import AturTampilanSekolah from '../../Komponen/AturTampilanSekolah.vue'
import Utama from '../../Layouts/Utama.vue'

// Dua pekerjaan yang sama sama jarang dibuka, ditumpuk di satu halaman atas
// permintaan pemilik produk 4 Oktober 2026. Isinya di dua komponen supaya
// tiap bagian tetap bisa dibaca sendiri.
defineProps({
    tahunAjaran: { type: Array, required: true },
    nilai: { type: Object, required: true },
    bawaan: { type: Object, required: true },
    pilihanWarna: { type: Object, required: true },
    alamatMasuk: { type: String, required: true },
})
</script>

<template>
    <Utama judul="Pengaturan" keterangan="Tahun ajaran dan tampilan sekolah.">
        <div class="space-y-10">
            <AturTahunAjaran :daftar="tahunAjaran" />

            <AturTampilanSekolah
                :nilai="nilai"
                :bawaan="bawaan"
                :pilihan-warna="pilihanWarna"
                :alamat-masuk="alamatMasuk"
            />
        </div>
    </Utama>
</template>
