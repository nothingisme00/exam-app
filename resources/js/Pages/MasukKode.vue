<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3'
import Isian from '../Komponen/Isian.vue'
import Tamu from '../Layouts/Tamu.vue'

// Langkah kedua masuk superadmin sejak 13 Oktober 2026. Kata sandinya sudah
// cocok, tinggal kode 6 angka dari Google Authenticator.
const merek = usePage().props.merek

const isian = useForm({ kode: '' })

function kirim() {
    isian.post('/masuk/kode', { onFinish: () => isian.reset('kode') })
}
</script>

<template>
    <Tamu>
        <template #judul>
            <h1 class="text-2xl font-bold tracking-tight">{{ merek.aplikasi }}</h1>
            <p class="mt-1 text-base text-white/90">Kode dari HP</p>
        </template>

        <div class="kartu">
            <form class="space-y-4" @submit.prevent="kirim">
                <Isian v-slot="{ id, salah }" v-model="isian.kode" label="6 angka di Google Authenticator" :kesalahan="isian.errors.kode">
                    <input
                        :id="id"
                        v-model="isian.kode"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        placeholder="123456"
                        class="isian mt-2 text-center text-2xl tracking-[0.4em] tabular-nums"
                        :class="{ 'isian-salah': salah }"
                        autofocus
                        @input="isian.kode = isian.kode.replace(/\D/g, '')"
                    >
                </Isian>

                <button type="submit" class="tombol tombol-utama w-full" :disabled="isian.processing || isian.kode.length !== 6">
                    Masuk
                </button>

                <Link href="/masuk" class="tombol tombol-sekunder w-full">Kembali</Link>
            </form>
        </div>
    </Tamu>
</template>
