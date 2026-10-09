<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import { kecilkanGambar } from '../../gambar.js'
import PilihBerkas from '../../Komponen/PilihBerkas.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    paket: { type: Object, required: true },
})

const JENIS = { pg: 'Pilihan ganda', pgk: 'PG kompleks', esai: 'Esai' }

const isian = useForm({
    jenis: 'pg',
    berkas: null,
    gambar: [],
})

const namaBerkas = ref('')
const jumlahGambar = ref(0)
const menyiapkanGambar = ref(false)

function pilihBerkas(peristiwa) {
    isian.berkas = peristiwa.target.files[0] ?? null
    namaBerkas.value = isian.berkas?.name ?? ''
}

// Satu per satu, bukan serentak. Dua puluh foto kamera yang dibuka bersamaan
// bisa menghabiskan memori laptop guru.
async function pilihGambar(peristiwa) {
    const asli = Array.from(peristiwa.target.files)
    const hasil = []

    menyiapkanGambar.value = true

    for (const satu of asli) {
        hasil.push(await kecilkanGambar(satu))
    }

    isian.gambar = hasil
    jumlahGambar.value = hasil.length
    menyiapkanGambar.value = false
}

function kirim() {
    isian.post('/guru/paket/' + props.paket.id + '/unggah', { forceFormData: true })
}
</script>

<template>
    <Utama judul="Unggah Excel" :keterangan="paket.nama" lebar="max-w-3xl">
        <Link :href="'/guru/paket/' + paket.id" class="tombol tombol-sekunder tombol-kecil mb-2">Kembali ke soal</Link>

        <!-- Tiap jenis soal memakai templatenya sendiri. Jenis yang dipilih di
             sini menentukan template yang diunduh dan cara berkasnya dibaca. -->
        <form class="kartu space-y-5" @submit.prevent="kirim">
            <div class="grid grid-cols-3 gap-1.5 sm:flex sm:flex-wrap sm:gap-2" role="group" aria-label="Jenis soal">
                <button
                    v-for="(nama, kunci) in JENIS"
                    :key="kunci"
                    type="button"
                    class="tombol tombol-kecil tombol-pil px-2 text-center text-sm leading-tight sm:px-4 sm:text-base"
                    :class="isian.jenis === kunci ? 'tombol-utama' : 'tombol-sekunder'"
                    :aria-pressed="isian.jenis === kunci"
                    @click="isian.jenis = kunci"
                >
                    {{ nama }}
                </button>
            </div>

            <div>
                <p class="text-base font-medium">1. Unduh template</p>
                <a :href="'/guru/paket/template/' + isian.jenis" class="tombol tombol-sekunder mt-2">
                    Unduh template {{ JENIS[isian.jenis] }}
                </a>
            </div>

            <div>
                <label for="berkas" class="block text-base font-medium">2. Pilih berkas yang sudah diisi</label>
                <PilihBerkas id="berkas" label="Pilih berkas Excel" accept=".xlsx,.xls" :terpilih="namaBerkas" @pilih="pilihBerkas" />
                <p v-if="isian.errors.berkas" class="mt-1 text-base text-red-700">{{ isian.errors.berkas }}</p>
            </div>

            <div>
                <label for="gambar" class="block text-base font-medium">Gambar soal (kalau ada)</label>
                <p class="mt-1 text-base text-slate-600">Nama berkas sama dengan kolom GAMBAR.</p>
                <PilihBerkas
                    id="gambar"
                    label="Pilih gambar"
                    accept="image/*"
                    multiple
                    :terpilih="menyiapkanGambar ? 'Menyiapkan gambar' : (jumlahGambar ? jumlahGambar + ' gambar dipilih' : '')"
                    @pilih="pilihGambar"
                />
            </div>

            <button
                type="submit"
                class="tombol tombol-utama w-full sm:w-auto"
                :disabled="isian.processing || menyiapkanGambar || ! isian.berkas"
            >
                {{ isian.processing ? 'Membaca berkas' : 'Baca berkas' }}
            </button>
        </form>
    </Utama>
</template>
