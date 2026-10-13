<script setup>
import AturLangganan from '../../Komponen/AturLangganan.vue'
import AturTahunAjaran from '../../Komponen/AturTahunAjaran.vue'
import AturTampilanSekolah from '../../Komponen/AturTampilanSekolah.vue'
import Utama from '../../Layouts/Utama.vue'

// Pekerjaan yang sama sama jarang dibuka, ditumpuk di satu halaman atas
// permintaan pemilik produk 4 Oktober 2026. Isinya di komponen sendiri
// supaya tiap bagian tetap bisa dibaca sendiri. Langganan menyusul 13 Oktober
// 2026, di paling bawah karena dibuka paling jarang.
defineProps({
    tahunAjaran: { type: Array, required: true },
    nilai: { type: Object, required: true },
    bawaan: { type: Object, required: true },
    pilihanWarna: { type: Object, required: true },
    alamatMasuk: { type: String, required: true },
    langganan: { type: Object, required: true },
    surelOperator: { type: String, default: '' },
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

            <AturLangganan id="langganan" class="scroll-mt-24" :langganan="langganan" :surel="surelOperator ?? ''" />
        </div>
    </Utama>
</template>
