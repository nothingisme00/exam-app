<script setup>
import { computed, ref } from 'vue'
import { susunBulan, tulisTanggal } from '../kalender.js'
import Ikon from './Ikon.vue'

// Kalender bulanan di kolom kanan beranda guru dan superadmin, keputusan
// pemilik produk 3 Oktober 2026 menggantikan kartu pintasan. Tanggal dari
// App\Support\TanggalPenting datang sekaligus untuk setahun, jadi ganti
// bulan tidak bertanya ke server.
//
// Tanggal bertanda diberi titik, dan keterangannya langsung terdaftar di
// bawah kalender, supaya orang tidak perlu mengetuk tanggal satu per satu.
const props = defineProps({
    tanggal: { type: Array, default: () => [] },
})

// Tiga huruf, karena di Inter "Sl" terbaca "SI".
const HARI = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']

const sekarang = new Date()
const hariIni = tulisTanggal(sekarang.getFullYear(), sekarang.getMonth(), sekarang.getDate())
const tampil = ref({ tahun: sekarang.getFullYear(), bulan: sekarang.getMonth() })

function geser(arah) {
    const tujuan = new Date(tampil.value.tahun, tampil.value.bulan + arah, 1)
    tampil.value = { tahun: tujuan.getFullYear(), bulan: tujuan.getMonth() }
}

const kotak = computed(() => susunBulan(tampil.value.tahun, tampil.value.bulan).flat())
const namaBulan = computed(() => new Date(tampil.value.tahun, tampil.value.bulan, 1)
    .toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }))

const bulanIni = computed(() => {
    const awalan = tulisTanggal(tampil.value.tahun, tampil.value.bulan, 1).slice(0, 8)

    return props.tanggal.filter((satu) => satu.tanggal.startsWith(awalan))
})
const bertanda = computed(() => new Set(bulanIni.value.map((satu) => satu.tanggal)))

// "14 Okt". Dirangkai dari angkanya, bukan new Date(teks), karena teks
// tanggal tanpa jam dibaca sebagai UTC dan di WIB bisa mundur sehari.
const singkat = (teks) => new Date(tampil.value.tahun, tampil.value.bulan, Number(teks.slice(8)))
    .toLocaleDateString('id-ID', { day: 'numeric', month: 'short' })
</script>

<template>
    <div class="kartu">
        <div class="-mt-2 flex items-center justify-between gap-2">
            <h2 class="judul-kelompok">{{ namaBulan }}</h2>

            <div class="-mr-2 flex">
                <button
                    type="button"
                    class="flex h-11 w-11 items-center justify-center rounded-tombol text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900"
                    aria-label="Bulan sebelumnya"
                    title="Bulan sebelumnya"
                    @click="geser(-1)"
                >
                    <Ikon nama="panah" kelas="h-5 w-5 rotate-180" />
                </button>
                <button
                    type="button"
                    class="flex h-11 w-11 items-center justify-center rounded-tombol text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900"
                    aria-label="Bulan berikutnya"
                    title="Bulan berikutnya"
                    @click="geser(1)"
                >
                    <Ikon nama="panah" kelas="h-5 w-5" />
                </button>
            </div>
        </div>

        <div class="mt-2 grid grid-cols-7 text-center text-sm" aria-hidden="true">
            <span v-for="satu in HARI" :key="satu" class="pb-1 font-medium text-slate-500">{{ satu }}</span>

            <template v-for="(satu, urut) in kotak" :key="urut">
                <span v-if="! satu" />
                <span v-else class="flex h-10 flex-col items-center justify-center gap-0.5">
                    <span
                        class="flex h-8 w-9 items-center justify-center rounded-lg"
                        :class="satu.tanggal === hariIni ? 'bg-merek-700 font-semibold text-white' : 'text-slate-800'"
                    >
                        {{ satu.hari }}
                    </span>
                    <span class="h-1 w-1 rounded-full" :class="{ 'bg-merek-700': bertanda.has(satu.tanggal) }" />
                </span>
            </template>
        </div>

        <!-- Satu baris berlatar per tanggal penting, meniru gambar contoh
             pemilik produk 4 Desember 2026. Ujian guru membawa jam dan jumlah
             kelasnya, satu baris per ujian. Butir tenggat dan superadmin tanpa
             jam. Sebaris, karena Vue membuang spasi di antara elemen yang
             ditulis di baris berbeda. -->
        <ul v-if="bulanIni.length" class="mt-3 space-y-2 border-t border-slate-200 pt-3">
            <li v-for="(satu, urut) in bulanIni" :key="urut" class="flex gap-2.5 rounded-xl bg-slate-50 px-3 py-2.5 text-sm">
                <span class="mt-1.5 size-2 shrink-0 rounded-full bg-merek-700" aria-hidden="true" />
                <span class="min-w-0 text-slate-700">
                    <span class="font-semibold whitespace-nowrap text-slate-900">{{ singkat(satu.tanggal) }}<template v-if="satu.jam">, {{ satu.jam }}</template></span> {{ satu.teks }}<template v-if="satu.keterangan"> · <span class="whitespace-nowrap">{{ satu.keterangan }}</span></template>
                </span>
            </li>
        </ul>
        <p v-else class="mt-3 border-t border-slate-200 pt-3 text-sm text-slate-500">Tidak ada jadwal bulan ini</p>

        <!-- Tambahan di bawah kalender, misalnya Ujian berikutnya di beranda guru. -->
        <slot />
    </div>
</template>
