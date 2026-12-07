<script setup>
import Ikon from '../../Komponen/Ikon.vue'
import Utama from '../../Layouts/Utama.vue'

// Kalimatnya bisa diganti operator sekolah, misalnya supaya siswa menyerahkan
// kartu ujiannya dulu. Ditulis di kartu, bukan di keterangan bilah atas,
// karena keterangan itu disembunyikan di HP.
defineProps({
    pesanSelesai: { type: String, required: true },
    // Ujian berikutnya di jadwal susulan yang sama, langsung bisa dimulai
    // tanpa token, keputusan pemilik produk 7 Desember 2026.
    berikutnya: { type: Object, default: null },
})
</script>

<template>
    <Utama judul="Ujian selesai">
        <!-- Pita yang sama dengan daftar ujian, supaya awal dan akhir ujian
             senada. Centangnya hijau karena artinya tersimpan. -->
        <template #pita>
            <div class="text-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white text-emerald-600">
                    <Ikon nama="centang" kelas="h-9 w-9" />
                </div>
                <p class="mt-3 text-2xl font-semibold">Jawaban Anda sudah terkumpul</p>
            </div>
        </template>

        <div class="kartu text-center">
            <!-- Pesan sekolah biasanya menyuruh meninggalkan ruangan, jadi
                 diganti selama masih ada ujian berikutnya. -->
            <p v-if="berikutnya" class="text-base">Masih ada {{ berikutnya.mapel }}. Tetap di ruangan dan lanjutkan sekarang.</p>
            <p v-else class="text-base whitespace-pre-line">{{ pesanSelesai }}</p>
            <a v-if="berikutnya" href="/siswa" class="tombol tombol-utama mt-4">Lanjut ke {{ berikutnya.mapel }}</a>
            <a v-else href="/siswa" class="tombol tombol-utama mt-4">Kembali ke daftar ujian</a>
        </div>
    </Utama>
</template>
