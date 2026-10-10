<script setup>
import Ikon from '../../Komponen/Ikon.vue'
import Utama from '../../Layouts/Utama.vue'

// Kalimatnya bisa diganti operator sekolah, misalnya supaya siswa menyerahkan
// kartu ujiannya dulu. Ditulis di kartu, bukan di keterangan bilah atas,
// karena keterangan itu disembunyikan di HP.
defineProps({
    pesanSelesai: { type: String, required: true },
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
            <p class="text-base whitespace-pre-line">{{ pesanSelesai }}</p>
            <a href="/siswa" class="tombol tombol-utama mt-4">Kembali ke daftar ujian</a>
        </div>
    </Utama>
</template>
