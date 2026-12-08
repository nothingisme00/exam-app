<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import { melebihiKiriman, pesanSalah } from '../../berkas.js'
import Ikon from '../../Komponen/Ikon.vue'
import UnggahExcel from '../../Komponen/UnggahExcel.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    paket: { type: Object, required: true },
})

const JENIS = { pg: 'Pilihan ganda', pgk: 'PG kompleks', kategori: 'PG kategori', esai: 'Esai' }

// Hanya template tipe soal yang dicentang operator untuk ujian ini.
const template = computed(() => Object.fromEntries(Object.entries(JENIS).filter(([kunci]) => props.paket.jenis_soal_boleh.includes(kunci))))

// Jenis soal tidak dipilih di sini sejak 12 Oktober 2026, karena server
// membacanya dari berkas. Dulu berkas PG biasa yang dikirim sebagai PG
// kompleks tersimpan diam diam sebagai PG kompleks. Sejak hari yang sama
// sampai tiga berkas sekaligus, biasanya satu untuk tiap template.
//
// Unggah gambar terpisah dihapus di hari yang sama, karena gambar cukup
// ditempel langsung di Excel dan dua cara memasukkan gambar membingungkan guru.
const isian = useForm({ berkas: [] })

const salahBerkas = computed(() => pesanSalah(isian.errors, 'berkas'))

// Tanpa pop up Mohon tunggu, karena batang kemajuan di bawah berkas sudah
// jadi tanda memuatnya.
function kirim() {
    isian.post('/guru/paket/' + props.paket.id + '/unggah', { forceFormData: true, showProgress: false })
}
</script>

<template>
    <Utama atas-judul="Paket ujian" judul="Unggah Excel" :keterangan="paket.nama" lebar="max-w-3xl">
        <Link :href="'/guru/paket/' + paket.id" class="tombol tombol-sekunder tombol-kecil mb-2">Kembali ke soal</Link>

        <form class="kartu space-y-5" @submit.prevent="kirim">
            <div>
                <p class="text-base font-medium">1. Unduh template</p>
                <!-- Ubin berikon sejak 12 Oktober 2026, atas permintaan pemilik
                     produk supaya langkah pertama ini lebih terlihat. -->
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <a
                        v-for="(nama, kunci) in template"
                        :key="kunci"
                        :href="'/guru/paket/template/' + kunci"
                        class="pilihan-tindakan"
                    >
                        <span class="ubin-tindakan bg-merek-50 text-merek-700"><Ikon nama="unduh" /></span>
                        <span class="block min-w-0 grow">
                            <span class="block font-semibold">{{ nama }}</span>
                            <span class="block text-sm text-slate-600">Unduh .xlsx</span>
                        </span>
                    </a>
                </div>
            </div>

            <div>
                <label for="berkas" class="block text-base font-medium">2. Pilih berkas yang sudah diisi</label>
                <UnggahExcel
                    id="berkas"
                    v-model="isian.berkas"
                    :kemajuan="isian.progress"
                    :mengirim="isian.processing"
                    :salah="salahBerkas"
                />
            </div>

            <button
                type="submit"
                class="tombol tombol-utama w-full sm:w-auto"
                :disabled="isian.processing || ! isian.berkas.length || melebihiKiriman(isian.berkas)"
            >
                {{ isian.processing ? (isian.progress?.percentage === 100 ? 'Membaca berkas' : 'Mengunggah') : 'Baca berkas' }}
            </button>
        </form>
    </Utama>
</template>
