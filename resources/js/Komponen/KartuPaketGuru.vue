<script setup>
import { Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from './Ikon.vue'

// Kartu Ujian saya dan Rekap per kelas di beranda guru, mengikuti gambar
// contoh pemilik produk 8 Desember 2026: satu paket, enam langkah berbatang,
// tiga kotak angka, lalu tabel rekap per kelas paket yang sama. Disusun
// App\Support\PekerjaanGuru::paketSaya, yang menaruh paket milik tugas Perlu
// dikerjakan paling depan. Paket lain dipilih lewat tombol nama singkat, tidak
// diingat antar halaman.
const props = defineProps({
    daftar: { type: Array, required: true },
    jumlah: { type: Number, default: 0 },
})

const terpilih = ref(props.daftar[0].id)
const paket = computed(() => props.daftar.find((satu) => satu.id === terpilih.value) ?? props.daftar[0])

// 68.81 jadi "68,81", koma desimal Indonesia.
const desimal = (angka) => (angka === null || angka === undefined ? '-' : String(angka).replace('.', ','))

const WARNA_BATANG = { selesai: 'bg-emerald-600', sekarang: 'bg-merek-700', belum: 'bg-slate-200' }
const KELAS_TAMPIL = 5
</script>

<template>
    <div class="space-y-6">
        <section class="kartu flex flex-col gap-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">Ujian saya</h2>
                <Link href="/guru/paket" class="tombol tombol-sekunder tombol-kecil">
                    Semua paket ujian<template v-if="jumlah > daftar.length"> ({{ jumlah }})</template>
                </Link>
            </div>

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
                    <h3 class="mt-1 text-xl leading-tight font-bold tracking-tight wrap-break-word">{{ paket.judul }}</h3>
                    <p class="mt-1 text-base text-slate-600">{{ paket.meta }}</p>
                </div>

                <Link :href="paket.alamat" class="tombol tombol-sekunder tombol-kecil shrink-0">
                    Lihat detail
                    <Ikon nama="panah" kelas="h-4 w-4" />
                </Link>
            </div>

            <!-- Enam langkah berbatang. Tiga kolom di HP, enam mulai 640 piksel.
                 Hijau hanya untuk yang selesai, langkah sekarang warna sekolah.
                 Keterangan tiap langkah ada di title dan pembaca layar. -->
            <ol class="grid grid-cols-3 gap-x-2 gap-y-4 sm:grid-cols-6">
                <li v-for="langkah in paket.langkah" :key="langkah.judul" :title="langkah.keterangan">
                    <span class="block h-1.5 rounded-full" :class="WARNA_BATANG[langkah.keadaan]" aria-hidden="true" />
                    <p
                        class="mt-2 flex items-start gap-1 text-sm"
                        :class="{
                            'font-semibold text-merek-700': langkah.keadaan === 'sekarang',
                            'text-slate-700': langkah.keadaan === 'selesai',
                            'text-slate-500': langkah.keadaan === 'belum',
                        }"
                    >
                        <Ikon v-if="langkah.keadaan === 'selesai'" nama="centang" kelas="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                        <span>
                            {{ langkah.judul }}<template v-if="langkah.keadaan === 'sekarang'"> · sekarang</template>
                            <span class="sr-only">, {{ langkah.keterangan }}</span>
                        </span>
                    </p>
                </li>
            </ol>

            <!-- Kotak ketiga Di bawah KKM kalau paketnya ber-KKM, selain itu Esai
                 belum dikoreksi seperti sebelumnya. -->
            <dl class="grid grid-cols-3 gap-2 sm:gap-3">
                <div class="rounded-xl border border-slate-200 p-3 sm:p-4">
                    <dt class="text-sm text-slate-600">Rata-rata nilai</dt>
                    <dd class="mt-1 text-xl font-bold tracking-tight tabular-nums sm:text-3xl">{{ desimal(paket.angka.rata_rata) }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200 p-3 sm:p-4">
                    <dt class="text-sm text-slate-600"><span class="sm:hidden">Terkumpul</span><span class="hidden sm:inline">Mengumpulkan</span></dt>
                    <dd class="mt-1 text-xl font-bold tracking-tight tabular-nums sm:text-3xl">
                        <template v-if="paket.angka.peserta">
                            {{ paket.angka.dikumpulkan }}<span class="text-sm font-medium text-slate-500 sm:text-base"> / {{ paket.angka.peserta }}</span>
                        </template>
                        <template v-else>-</template>
                    </dd>
                </div>
                <div v-if="paket.angka.kkm !== null" class="rounded-xl border border-orange-200 bg-orange-50 p-3 sm:p-4">
                    <dt class="text-sm text-orange-800">Di bawah KKM {{ paket.angka.kkm }}</dt>
                    <dd class="mt-1 text-xl font-bold tracking-tight text-orange-800 tabular-nums sm:text-3xl">
                        {{ paket.angka.di_bawah_kkm }}<span class="text-sm font-medium sm:text-base"> siswa</span>
                    </dd>
                </div>
                <div v-else class="rounded-xl border border-slate-200 p-3 sm:p-4">
                    <dt class="text-sm text-slate-600">Esai belum dikoreksi</dt>
                    <dd class="mt-1 text-xl font-bold tracking-tight tabular-nums sm:text-3xl" :class="{ 'text-emerald-700': paket.angka.esai_belum === 0 }">
                        {{ paket.angka.esai_belum ?? '-' }}
                    </dd>
                </div>
            </dl>
        </section>

        <section v-if="paket.kelas.length" class="kartu">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-lg font-semibold">Rekap per kelas</h2>
                    <p class="text-sm text-slate-600">{{ paket.singkat }} · diurutkan dari rata-rata terendah</p>
                </div>
                <Link v-if="paket.rekap" :href="paket.rekap" class="tombol tombol-sekunder tombol-kecil">
                    Lihat {{ paket.kelas.length }} kelas
                </Link>
            </div>

            <!-- Empat kolom sempit, jadi tetap tabel di HP. -->
            <div class="-mx-4 mt-3 overflow-x-auto sm:-mx-6">
                <table class="w-full border-collapse text-left text-base">
                    <thead>
                        <tr class="text-sm text-slate-600 [&>th]:px-4 [&>th]:py-2 [&>th]:font-semibold sm:[&>th]:px-6">
                            <th>Kelas</th>
                            <th class="text-right">Mengumpulkan</th>
                            <th class="text-right">Rata-rata</th>
                            <th v-if="paket.angka.kkm !== null" class="text-right">Di bawah KKM</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 border-t border-slate-100">
                        <tr
                            v-for="satu in paket.kelas.slice(0, KELAS_TAMPIL)"
                            :key="satu.nama"
                            class="[&>td]:px-4 [&>td]:py-2.5 sm:[&>td]:px-6"
                        >
                            <td class="font-semibold whitespace-nowrap">{{ satu.nama }}</td>
                            <td class="text-right tabular-nums">{{ satu.dikumpulkan }}/{{ satu.peserta }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ desimal(satu.rata_rata) }}</td>
                            <td v-if="paket.angka.kkm !== null" class="text-right">
                                <span
                                    class="inline-flex rounded-full px-2 py-0.5 text-sm font-semibold whitespace-nowrap tabular-nums"
                                    :class="satu.di_bawah_kkm > 0 ? 'bg-orange-50 text-orange-800' : 'text-slate-500'"
                                >
                                    {{ satu.di_bawah_kkm }} siswa
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
