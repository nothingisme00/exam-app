<script setup>
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'

// Kalimat pembukanya bisa diganti operator sekolah, misalnya supaya siswa
// menyerahkan kartu ujiannya dulu.
defineProps({
    pesanSelesai: { type: String, required: true },
})
</script>

<template>
    <Utama judul="Jawaban sudah terkumpul" :keterangan="pesanSelesai">
        <Kosong judul="Seluruh jawaban Anda sudah sampai ke server" beres>
            Nilai belum muncul sekarang. Guru yang memutuskan kapan nilai dirilis,
            dan Anda bisa melihatnya di halaman ini setelah itu.

            <template #aksi>
                <a href="/siswa" class="tombol tombol-utama">Kembali ke daftar ujian</a>
            </template>
        </Kosong>
    </Utama>
</template>
