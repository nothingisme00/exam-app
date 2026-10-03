<script setup>
import { useForm } from '@inertiajs/vue3'
import Isian from '../../Komponen/Isian.vue'
import Utama from '../../Layouts/Utama.vue'

defineProps({
    akun: { type: Object, required: true },
})

const sandi = useForm({ kata_sandi_lama: '', kata_sandi: '' })

function simpan() {
    sandi.put('/guru/akun/kata-sandi', { onSuccess: () => sandi.reset() })
}
</script>

<template>
    <Utama judul="Akun saya" lebar="max-w-2xl">
        <div class="kartu">
            <dl class="grid gap-4 sm:grid-cols-3">
                <div>
                    <dt class="label-kecil">Nama</dt>
                    <dd class="mt-1 text-base font-semibold">{{ akun.nama }}</dd>
                </div>
                <div>
                    <dt class="label-kecil">Username</dt>
                    <dd class="mt-1 font-mono text-base font-semibold">{{ akun.username }}</dd>
                </div>
                <div>
                    <dt class="label-kecil">NIP</dt>
                    <dd class="mt-1 text-base">{{ akun.nip ?? '-' }}</dd>
                </div>
            </dl>
        </div>

        <form class="kartu mt-4 space-y-4" @submit.prevent="simpan">
            <h2 class="text-lg font-semibold">Ganti kata sandi</h2>
            <p class="text-base text-slate-600">
                {{ akun.sandi_sendiri
                    ? 'Anda sudah memakai kata sandi sendiri.'
                    : 'Tidak wajib. Kata sandi dari tabel akun guru tetap bisa dipakai.' }}
            </p>

            <Isian
                v-slot="{ id, salah }"
                v-model="sandi.kata_sandi_lama"
                label="Kata sandi sekarang"
                :kesalahan="sandi.errors.kata_sandi_lama"
            >
                <input
                    :id="id"
                    v-model="sandi.kata_sandi_lama"
                    type="password"
                    autocomplete="current-password"
                    class="isian mt-2"
                    :class="{ 'isian-salah': salah }"
                >
            </Isian>

            <Isian
                v-slot="{ id, salah }"
                v-model="sandi.kata_sandi"
                label="Kata sandi baru"
                keterangan="Paling pendek delapan huruf."
                :kesalahan="sandi.errors.kata_sandi"
            >
                <input
                    :id="id"
                    v-model="sandi.kata_sandi"
                    type="password"
                    autocomplete="new-password"
                    class="isian mt-2"
                    :class="{ 'isian-salah': salah }"
                >
            </Isian>

            <button type="submit" class="tombol tombol-utama" :disabled="sandi.processing">
                Simpan kata sandi baru
            </button>
        </form>
    </Utama>
</template>
