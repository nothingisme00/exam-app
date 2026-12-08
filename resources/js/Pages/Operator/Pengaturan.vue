<script setup>
import AturAkunSaya from '../../Komponen/AturAkunSaya.vue'
import AturLangganan from '../../Komponen/AturLangganan.vue'
import AturPengawas from '../../Komponen/AturPengawas.vue'
import AturTahunAjaran from '../../Komponen/AturTahunAjaran.vue'
import AturTampilanSekolah from '../../Komponen/AturTampilanSekolah.vue'
import Utama from '../../Layouts/Utama.vue'

// Pekerjaan yang sama sama jarang dibuka, ditumpuk di satu halaman atas
// permintaan pemilik produk 4 Oktober 2026. Isinya di komponen sendiri
// supaya tiap bagian tetap bisa dibaca sendiri. Langganan menyusul 13 Oktober
// 2026, lalu Akun saya 12 November 2026, keduanya di bawah karena paling
// jarang dibuka. Simulasi pindah ke menu sendiri 22 November 2026. Pengawas
// ujian menyusul 27 November 2026, tepat sesudah Tahun ajaran karena biasanya
// diganti di pagi ujian.
defineProps({
    tahunAjaran: { type: Array, required: true },
    nilai: { type: Object, required: true },
    alamatSekolah: { type: String, default: null },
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
    pakaiPengawas: { type: Boolean, default: true },
})
</script>

<template>
    <Utama atas-judul="Pengaturan" judul="Pengaturan sekolah">
        <div class="space-y-10">
            <AturTahunAjaran :daftar="tahunAjaran" />

            <AturPengawas id="pengawas" class="scroll-mt-24" :pakai="pakaiPengawas" />

            <AturTampilanSekolah
                :nilai="nilai"
                :bawaan="bawaan"
                :pilihan-warna="pilihanWarna"
                :alamat-masuk="alamatMasuk"
                :alamat-sekolah="alamatSekolah"
                :logo-kedua="logoKedua"
                :pilihan-nomor-kepala="pilihanNomorKepala"
                :ttd-kepala="ttdKepala"
                :hari-ini="hariIni"
            />

            <!-- Operator latihan simulasi tidak membayar. -->
            <AturLangganan v-if="! adalahLatihan" id="langganan" class="scroll-mt-24" :langganan="langganan" :surel="surelOperator ?? ''" />

            <AturAkunSaya id="akun" class="scroll-mt-24" :akun="akun" />
        </div>
    </Utama>
</template>
