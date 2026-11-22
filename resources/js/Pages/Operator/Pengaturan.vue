<script setup>
import AturAkunSaya from '../../Komponen/AturAkunSaya.vue'
import AturLangganan from '../../Komponen/AturLangganan.vue'
import AturSimulasi from '../../Komponen/AturSimulasi.vue'
import AturTahunAjaran from '../../Komponen/AturTahunAjaran.vue'
import AturTampilanSekolah from '../../Komponen/AturTampilanSekolah.vue'
import Utama from '../../Layouts/Utama.vue'

// Pekerjaan yang sama sama jarang dibuka, ditumpuk di satu halaman atas
// permintaan pemilik produk 4 Oktober 2026. Isinya di komponen sendiri
// supaya tiap bagian tetap bisa dibaca sendiri. Langganan menyusul 13 Oktober
// 2026, lalu Akun saya 12 November 2026, keduanya di bawah karena paling
// jarang dibuka.
defineProps({
    tahunAjaran: { type: Array, required: true },
    nilai: { type: Object, required: true },
    bawaan: { type: Object, required: true },
    pilihanWarna: { type: Object, required: true },
    alamatMasuk: { type: String, required: true },
    logoKedua: { type: String, default: null },
    pilihanNomorKepala: { type: Array, required: true },
    ttdKepala: { type: String, default: null },
    hariIni: { type: String, required: true },
    langganan: { type: Object, required: true },
    surelOperator: { type: String, default: '' },
    akun: { type: Object, required: true },
    adalahLatihan: { type: Boolean, default: false },
    latihan: { type: Object, default: null },
    siswaLatihanPalingBanyak: { type: Number, required: true },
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
                :logo-kedua="logoKedua"
                :pilihan-nomor-kepala="pilihanNomorKepala"
                :ttd-kepala="ttdKepala"
                :hari-ini="hariIni"
            />

            <!-- Operator latihan simulasi tidak membuat simulasi dan tidak membayar. -->
            <template v-if="! adalahLatihan">
                <AturSimulasi id="simulasi" class="scroll-mt-24" :latihan="latihan" :paling="siswaLatihanPalingBanyak" />

                <AturLangganan id="langganan" class="scroll-mt-24" :langganan="langganan" :surel="surelOperator ?? ''" />
            </template>

            <AturAkunSaya id="akun" class="scroll-mt-24" :akun="akun" />
        </div>
    </Utama>
</template>
