<script setup>
import { Link } from '@inertiajs/vue3'
import { ref } from 'vue'
import Utama from '../../Layouts/Utama.vue'
import TulisanTetap from '../../Komponen/TulisanTetap.vue'

// Tampil sekali sesudah kode dari HP dinyalakan atau kode cadangan dibuat
// ulang. Server hanya menyimpan sidiknya, jadi halaman ini tidak bisa dibuka
// lagi untuk membaca kode yang sama.
const props = defineProps({
    kode: { type: Array, required: true },
})

const tersalin = ref(false)

// Clipboard hanya ada di HTTPS dan localhost. Kalau ditolak, kotak kodenya
// tetap select-all, jadi bisa disalin dengan tangan.
async function salin() {
    try {
        await navigator.clipboard.writeText(props.kode.join('\n'))
        tersalin.value = true
    } catch {
        tersalin.value = false
    }
}
</script>

<template>
    <Utama judul="Kode cadangan" lebar="max-w-xl">
        <div class="kartu space-y-5">
            <p class="text-base text-slate-700">
                Tiap kode hanya bisa dipakai sekali untuk masuk tanpa HP. Simpan di tempat selain HP ini.
            </p>

            <ol class="grid grid-cols-2 gap-x-4 gap-y-2 rounded-xl border border-slate-200 bg-slate-50 p-4 font-mono text-base font-semibold tracking-wide select-all">
                <li v-for="satu in kode" :key="satu">{{ satu }}</li>
            </ol>

            <div class="flex flex-wrap gap-3">
                <button type="button" class="tombol tombol-sekunder" @click="salin">
                    <TulisanTetap :tulisan="['Salin', 'Tersalin']" :tampil="tersalin ? 'Tersalin' : 'Salin'" />
                </button>
                <Link href="/superadmin" class="tombol tombol-utama">Sudah saya catat</Link>
            </div>
        </div>
    </Utama>
</template>
