<script setup>
import { useForm } from '@inertiajs/vue3'
import Isian from '../../Komponen/Isian.vue'
import Tamu from '../../Layouts/Tamu.vue'

// Halaman link pengawas satu ruang. Pembukanya belum masuk ke aplikasi,
// jadi halaman ini berdiri sendiri seperti layar masuk.
const props = defineProps({
    keadaan: { type: String, required: true },
    alamat: { type: String, required: true },
    sesi: { type: Object, default: null },
})

// Tiap halangan cukup satu kalimat perintah, bukan penjelasan.
const HALANGAN = {
    mati: 'Link ini sudah tidak berlaku. Mintalah link baru ke operator.',
    selesai: 'Sesi ini sudah selesai.',
    hp_lain: 'Link ini sudah dibuka di HP lain. Mintalah operator mengganti link.',
    // Operator mematikan mode pengawas, 27 November 2026.
    tanpa_pengawas: 'Ujian di sekolah ini berjalan tanpa pengawas. Link ini tidak dipakai.',
}

const isian = useForm({ nama: '' })

function masuk() {
    isian.post(props.alamat)
}
</script>

<template>
    <Tamu ikon="pantau">
        <template #judul>
            <h1 class="text-2xl font-bold tracking-tight">Pengawas ruang</h1>
            <template v-if="sesi">
                <p class="mt-1 text-base text-white/90">{{ sesi.nama }}</p>
                <p class="text-base text-white/90">{{ sesi.ruangan }} · {{ sesi.mulai }} - {{ sesi.selesai }}</p>
            </template>
        </template>

        <div class="kartu">
            <form v-if="keadaan === 'isi_nama'" class="space-y-4" @submit.prevent="masuk">
                <Isian v-slot="{ id }" v-model="isian.nama" label="Nama Anda" :kesalahan="isian.errors.nama">
                    <input
                        :id="id"
                        v-model="isian.nama"
                        type="text"
                        autocomplete="name"
                        maxlength="100"
                        class="isian mt-2"
                    >
                </Isian>

                <button type="submit" class="tombol tombol-utama w-full" :disabled="isian.processing">
                    Masuk sebagai pengawas
                </button>
            </form>

            <p v-else-if="keadaan === 'belum_jamnya'" class="text-base">
                Link ini baru bisa dibuka mulai pukul {{ sesi.bisa_dibuka }}. Token mulai {{ sesi.token_mulai }}.
            </p>

            <p v-else class="text-base">{{ HALANGAN[keadaan] }}</p>
        </div>
    </Tamu>
</template>
