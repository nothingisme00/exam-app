<script setup>
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import Ikon from './Ikon.vue'

// Kartu Perlu dikerjakan di beranda guru, mengikuti gambar contoh pemilik
// produk 8 Desember 2026: biru muda, ubin ikon, label kapital, judul, satu
// kalimat, dan tombol di kanan. Dulu biru tua bernama Langkah berikutnya (4
// Desember 2026). Isinya pekerjaan paling atas dari
// App\Support\PekerjaanGuru::untuk. Nilai yang siap dirilis membuka kartu
// rilis langsung di beranda lewat emit rilis.
const props = defineProps({
    // null berarti tidak ada yang perlu dikerjakan.
    pekerjaan: { type: Object, default: null },
    adaPaket: { type: Boolean, default: false },
})

defineEmits(['rilis'])

const IKON = {
    dikembalikan: 'peringatan',
    koreksi: 'ubah',
    rilis: 'unggah',
    setoran: 'paket',
    paket_baru: 'tambah',
}

function sisa(satu) {
    if (typeof satu.sisa_hari !== 'number') {
        return null
    }

    return satu.sisa_hari >= 0 ? 'sisa ' + satu.sisa_hari + ' hari' : 'lewat ' + -satu.sisa_hari + ' hari'
}

const kalimat = computed(() => {
    const satu = props.pekerjaan
    const batas = satu.tenggat ? ['batas ' + satu.tenggat] : []

    switch (satu.jenis) {
        case 'rilis':
            return ['Semua esai sudah dikoreksi. Siswa baru bisa melihat nilai setelah Anda merilisnya.']
        case 'koreksi':
            return [satu.paket]
        case 'setoran':
            return ['Baru ' + satu.terkumpul + ' dari ' + satu.diminta + ' soal', ...batas]
        case 'paket_baru':
            return ['Target ' + satu.diminta + ' soal', ...batas]
        default:
            return satu.catatan ? [satu.catatan] : []
    }
})

const lewat = computed(() => typeof props.pekerjaan?.sisa_hari === 'number' && props.pekerjaan.sisa_hari < 0)
const bisaRilis = computed(() => props.pekerjaan?.jenis === 'rilis' && props.pekerjaan.info)
</script>

<template>
    <section class="rounded-2xl border border-merek-200 bg-merek-50 p-5 sm:p-6">
        <div v-if="pekerjaan" class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-merek-700 text-white">
                <Ikon :nama="IKON[pekerjaan.jenis]" kelas="h-6 w-6" />
            </span>

            <div class="min-w-0 grow">
                <!-- Kapital mengikuti gambar contoh, pengecualian aturan label
                     huruf biasa khusus beranda guru. -->
                <p class="text-sm font-semibold tracking-wide text-merek-700 uppercase">Perlu dikerjakan</p>
                <h2 class="mt-1 text-lg leading-snug font-bold wrap-break-word">{{ pekerjaan.judul }}</h2>
                <!-- Sebaris, karena Vue membuang spasi di antara elemen yang ditulis
                     di baris berbeda. -->
                <p v-if="kalimat.length || sisa(pekerjaan)" class="mt-1 text-base text-slate-600">
                    <template v-for="(isi, ke) in kalimat" :key="ke"><span>{{ isi }}</span><template v-if="ke < kalimat.length - 1 || sisa(pekerjaan)"> · </template></template><span v-if="sisa(pekerjaan)" :class="lewat ? 'font-semibold text-red-700' : ''">{{ sisa(pekerjaan) }}</span>
                </p>
            </div>

            <button v-if="bisaRilis" type="button" class="tombol tombol-utama shrink-0" @click="$emit('rilis')">
                Periksa dan rilis nilai
                <Ikon nama="panah" kelas="h-5 w-5" />
            </button>
            <Link v-else :href="pekerjaan.alamat" class="tombol tombol-utama shrink-0">
                {{ pekerjaan.tombol }}
                <Ikon nama="panah" kelas="h-5 w-5" />
            </Link>
        </div>

        <div v-else class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                <Ikon nama="centang" kelas="h-6 w-6" />
            </span>
            <div class="min-w-0 grow">
                <p class="text-sm font-semibold tracking-wide text-merek-700 uppercase">Perlu dikerjakan</p>
                <h2 class="mt-1 text-lg font-bold">Tidak ada yang perlu dikerjakan</h2>
            </div>
            <Link v-if="! adaPaket" href="/guru/paket/baru" class="tombol tombol-utama shrink-0">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Buat paket soal
            </Link>
        </div>
    </section>
</template>
