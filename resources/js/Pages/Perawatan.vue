<script setup>
import { router } from '@inertiajs/vue3'
import Tamu from '../Layouts/Tamu.vue'
import { buangSemuaDraf } from '../soal/draf.js'

defineProps({
    pesan: { type: String, default: '' },
    kontak: { type: String, default: '' },
})

function keluar() {
    buangSemuaDraf()
    router.post('/keluar')
}
</script>

<template>
    <Tamu ikon="pengaturan">
        <template #judul>
            <h1 class="text-2xl font-bold tracking-tight">Sedang dirawat</h1>
        </template>

        <div class="kartu space-y-3">
            <p class="text-base text-slate-700">{{ pesan }}</p>

            <p v-if="kontak" class="text-base text-slate-600">
                Kalau mendesak, hubungi {{ kontak }}.
            </p>

            <p class="text-base text-slate-600">
                Siswa yang sedang ujian tidak terganggu dan boleh terus mengerjakan.
            </p>

            <button type="button" class="tombol tombol-sekunder mt-3 w-full" @click="keluar">
                Keluar
            </button>
        </div>
    </Tamu>
</template>
