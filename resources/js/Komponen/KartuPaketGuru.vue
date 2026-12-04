<script setup>
import { Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from './Ikon.vue'

// Kartu besar beranda guru, mengikuti gambar contoh pemilik produk 4 Desember
// 2026: satu paket, lima langkah dari soal disusun sampai nilai dirilis, lalu
// tiga angka. Disusun App\Support\PekerjaanGuru::paketSaya, yang menaruh paket
// milik Langkah berikutnya paling depan. Paket lain dipilih lewat tombol nama
// singkat di atas kartu, tidak diingat antar halaman.
const props = defineProps({
    daftar: { type: Array, required: true },
})

const terpilih = ref(props.daftar[0].id)
const paket = computed(() => props.daftar.find((satu) => satu.id === terpilih.value) ?? props.daftar[0])

// 68.81 jadi "68,81", koma desimal Indonesia.
const desimal = (angka) => String(angka).replace('.', ',')
</script>

<template>
    <section class="kartu flex flex-col gap-6">
        <!-- Bisa digeser ke samping di HP kalau paketnya banyak. -->
        <div v-if="daftar.length > 1" class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1" role="group" aria-label="Pilih paket">
            <button
                v-for="satu in daftar"
                :key="satu.id"
                type="button"
                class="tombol tombol-kecil shrink-0 whitespace-nowrap"
                :class="satu.id === paket.id ? 'tombol-utama' : 'tombol-sekunder'"
                :aria-pressed="satu.id === paket.id"
                @click="terpilih = satu.id"
            >
                {{ satu.singkat }}
            </button>
        </div>

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <!-- Kapital mengikuti gambar contoh, pengecualian aturan label
                     huruf biasa khusus beranda guru. -->
                <p class="text-sm font-semibold tracking-wide text-merek-700 uppercase">{{ paket.label }}</p>
                <h2 class="mt-1 text-2xl leading-tight font-bold tracking-tight wrap-break-word">{{ paket.judul }}</h2>
                <p class="mt-1 text-base text-slate-600">{{ paket.meta }}</p>
            </div>

            <Link :href="paket.alamat" class="tombol tombol-sekunder tombol-kecil shrink-0">
                Detail paket
                <Ikon nama="panah" kelas="h-4 w-4" />
            </Link>
        </div>

        <!-- Lima langkah. Mendatar mulai 640 piksel, menurun di HP karena lima
             kolom di 360 piksel tinggal 60 piksel tiap langkah. Hijau hanya
             untuk yang selesai, langkah sekarang bercincin warna sekolah. -->
        <ol class="grid gap-4 sm:grid-cols-5 sm:gap-0">
            <li v-for="(langkah, urut) in paket.langkah" :key="langkah.judul" class="flex gap-3 sm:flex-col sm:gap-2">
                <div class="flex shrink-0 items-center sm:w-full">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-full"
                        :class="{
                            'bg-emerald-600 text-white': langkah.keadaan === 'selesai',
                            'border-2 border-merek-700 bg-white': langkah.keadaan === 'sekarang',
                            'border-2 border-slate-300 bg-white': langkah.keadaan === 'belum',
                        }"
                    >
                        <Ikon v-if="langkah.keadaan === 'selesai'" nama="centang" kelas="h-5 w-5" />
                        <span v-else-if="langkah.keadaan === 'sekarang'" class="size-3 rounded-full bg-merek-700" />
                        <span class="sr-only">{{ langkah.keadaan === 'selesai' ? 'Selesai' : langkah.keadaan === 'sekarang' ? 'Sedang berjalan' : 'Belum' }}</span>
                    </span>
                    <span
                        v-if="urut < paket.langkah.length - 1"
                        class="mx-2 hidden h-1 grow rounded-full sm:block"
                        :class="langkah.keadaan === 'selesai' ? 'bg-emerald-600' : 'bg-slate-200'"
                        aria-hidden="true"
                    />
                </div>
                <div class="min-w-0 sm:pr-2">
                    <p class="text-base font-semibold" :class="{ 'text-slate-500': langkah.keadaan === 'belum' }">{{ langkah.judul }}</p>
                    <p class="text-sm text-slate-600">{{ langkah.keterangan }}</p>
                </div>
            </li>
        </ol>

        <!-- Sebaris juga di HP supaya kartu tidak memanjang, dengan angka lebih
             kecil. -->
        <dl class="grid grid-cols-3 gap-2 sm:gap-3">
            <div class="rounded-2xl bg-slate-50 p-3 sm:p-4">
                <dt class="text-sm text-slate-600">Rata-rata nilai</dt>
                <dd class="mt-1 text-2xl font-bold tracking-tight tabular-nums sm:text-4xl">
                    {{ paket.angka.rata_rata === null ? '-' : desimal(paket.angka.rata_rata) }}
                </dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3 sm:p-4">
                <dt class="text-sm text-slate-600"><span class="sm:hidden">Terkumpul</span><span class="hidden sm:inline">Mengumpulkan</span></dt>
                <dd class="mt-1 text-2xl font-bold tracking-tight tabular-nums sm:text-4xl">
                    <template v-if="paket.angka.peserta">
                        {{ paket.angka.dikumpulkan }}<span class="text-sm font-medium text-slate-600 sm:text-lg">/{{ paket.angka.peserta }}</span>
                    </template>
                    <template v-else>-</template>
                </dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-3 sm:p-4">
                <dt class="text-sm text-slate-600">Esai belum dikoreksi</dt>
                <dd class="mt-1 text-2xl font-bold tracking-tight tabular-nums sm:text-4xl" :class="{ 'text-emerald-700': paket.angka.esai_belum === 0 }">
                    {{ paket.angka.esai_belum ?? '-' }}
                </dd>
            </div>
        </dl>
    </section>
</template>
