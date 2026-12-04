<script setup>
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import Ikon from './Ikon.vue'

// Kartu biru tua di kanan atas beranda guru, mengikuti gambar contoh pemilik
// produk 4 Desember 2026. Isinya pekerjaan paling atas dari
// App\Support\PekerjaanGuru::untuk. Biru tuanya token tinta, sama dengan
// bilah samping, dan kelas bilah-tinta menjaga tulisannya putih di tema gelap.
const props = defineProps({
    // null berarti tidak ada yang perlu dikerjakan.
    pekerjaan: { type: Object, default: null },
    adaPaket: { type: Boolean, default: false },
})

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

// Nilai yang siap dirilis tidak perlu menyebut nama paket, karena kartu paket
// di sebelahnya sudah menyebutnya.
const judul = computed(() => props.pekerjaan.jenis === 'rilis'
    ? 'Nilai siap dirilis ke ' + props.pekerjaan.jumlah + ' siswa'
    : props.pekerjaan.judul)

const kalimat = computed(() => {
    const satu = props.pekerjaan
    const batas = satu.tenggat ? ['batas ' + satu.tenggat] : []

    switch (satu.jenis) {
        case 'rilis':
            return ['Semua esai sudah dikoreksi. Periksa rekap sekali lagi sebelum rilis.']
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
</script>

<template>
    <section class="bilah-tinta rounded-3xl bg-tinta p-6 text-white">
        <template v-if="pekerjaan">
            <div class="flex items-center gap-3">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-merek-700">
                    <Ikon :nama="IKON[pekerjaan.jenis]" kelas="h-6 w-6" />
                </span>
                <!-- Kapital mengikuti gambar contoh, pengecualian aturan label
                     huruf biasa khusus beranda guru. -->
                <p class="text-sm font-semibold tracking-wide text-white/70 uppercase">Langkah berikutnya</p>
            </div>

            <h2 class="mt-5 text-2xl leading-tight font-bold tracking-tight wrap-break-word">{{ judul }}</h2>

            <!-- Sebaris, karena Vue membuang spasi di antara elemen yang ditulis
                 di baris berbeda. -->
            <p v-if="kalimat.length || sisa(pekerjaan)" class="mt-2 text-base whitespace-pre-line text-white/80">
                <template v-for="(isi, ke) in kalimat" :key="ke"><span>{{ isi }}</span><template v-if="ke < kalimat.length - 1 || sisa(pekerjaan)"> · </template></template><span v-if="sisa(pekerjaan)" :class="lewat ? 'font-semibold text-red-300' : ''">{{ sisa(pekerjaan) }}</span>
            </p>

            <Link
                :href="pekerjaan.alamat"
                class="mt-6 flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-white px-4 py-3 text-base font-semibold text-tinta hover:bg-white/90"
            >
                {{ pekerjaan.tombol }}
                <Ikon nama="panah" kelas="h-5 w-5" />
            </Link>
        </template>

        <template v-else>
            <div class="flex items-center gap-3">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-600">
                    <Ikon nama="centang" kelas="h-6 w-6" />
                </span>
                <p class="text-sm font-semibold tracking-wide text-white/70 uppercase">Langkah berikutnya</p>
            </div>

            <h2 class="mt-5 text-2xl leading-tight font-bold tracking-tight">Tidak ada yang perlu dikerjakan</h2>

            <Link
                v-if="! adaPaket"
                href="/guru/paket/baru"
                class="mt-6 flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-white px-4 py-3 text-base font-semibold text-tinta hover:bg-white/90"
            >
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Buat paket soal
            </Link>
        </template>
    </section>
</template>
