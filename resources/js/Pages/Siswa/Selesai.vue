<script setup>
import Kosong from '../../Komponen/Kosong.vue'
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
        <Kosong judul="Jawaban Anda sudah terkumpul" beres>
            {{ pesanSelesai }}

            <template #aksi>
                <a href="/siswa" class="tombol tombol-utama">Kembali ke daftar ujian</a>
            </template>
        </Kosong>
    </Utama>
</template>
