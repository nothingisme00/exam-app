<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { kecilkanGambar } from '../../gambar.js'
import PilihBerkas from '../../Komponen/PilihBerkas.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    paket: { type: Object, required: true },
})

const JENIS = { pg: 'Pilihan ganda', pgk: 'PG kompleks', esai: 'Esai' }

// Jenis soal tidak dipilih di sini sejak 12 Oktober 2026, karena server
// membacanya dari berkas. Dulu berkas PG biasa yang dikirim sebagai PG
// kompleks tersimpan diam diam sebagai PG kompleks.
const isian = useForm({
    berkas: null,
    gambar: [],
})

const namaBerkas = ref('')
const jumlahGambar = ref(0)
const menyiapkanGambar = ref(false)

// Kesalahan gambar datang per berkas, misalnya gambar.3.
const salahGambar = computed(() => Object.entries(isian.errors).find(([kunci]) => kunci.startsWith('gambar'))?.[1])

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

        <form class="kartu space-y-5" @submit.prevent="kirim">
            <div>
                <p class="text-base font-medium">1. Unduh template</p>
                <div class="mt-2 grid grid-cols-3 gap-1.5 sm:flex sm:flex-wrap sm:gap-2">
                    <a
                        v-for="(nama, kunci) in JENIS"
                        :key="kunci"
                        :href="'/guru/paket/template/' + kunci"
                        class="tombol tombol-sekunder tombol-kecil px-2 text-center text-sm leading-tight sm:px-4 sm:text-base"
                    >
                        {{ nama }}
                    </a>
                </div>
            </div>

            <div>
                <label for="berkas" class="block text-base font-medium">2. Pilih berkas yang sudah diisi</label>
                <PilihBerkas id="berkas" label="Pilih berkas Excel" accept=".xlsx,.xls" :terpilih="namaBerkas" @pilih="pilihBerkas" />
                <p v-if="isian.errors.berkas" class="mt-1 text-base text-red-700">{{ isian.errors.berkas }}</p>
            </div>

            <div>
                <!-- Hanya untuk gambar yang ditulis namanya di GAMBAR. Gambar
                     yang ditempel langsung di Excel sudah ikut berkasnya,
                     sejak 12 Oktober 2026. -->
                <label for="gambar" class="block text-base font-medium">Gambar yang ditulis namanya (kalau ada)</label>
                <p class="mt-1 text-base text-slate-600">Gambar yang ditempel di Excel sudah ikut terbaca.</p>
                <PilihBerkas
                    id="gambar"
                    label="Pilih gambar"
                    accept="image/*"
                    multiple
                    :terpilih="menyiapkanGambar ? 'Menyiapkan gambar' : (jumlahGambar ? jumlahGambar + ' gambar dipilih' : '')"
                    @pilih="pilihGambar"
                />
                <p v-if="salahGambar" class="mt-1 text-base text-red-700">{{ salahGambar }}</p>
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
