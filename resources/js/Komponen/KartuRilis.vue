<script setup>
import { Link } from '@inertiajs/vue3'
import Ikon from './Ikon.vue'
import KartuPopup from './KartuPopup.vue'

// Kartu "Rilis nilai ke siswa?", mengikuti gambar contoh pemilik produk 8
// Desember 2026. Dipakai semua tombol Rilis nilai: beranda guru, daftar Hasil,
// Rekap nilai, dan layar selesai Koreksi esai. Isinya dari
// App\Support\InfoRilis. Kartu hanya mengabarkan pilihan lewat emit, jadi tiap
// halaman tetap mengirim rilis dengan caranya sendiri.
//
// Kalau ada soal yang mungkin salah kunci, tombol keduanya Periksa soal dan
// menutup kartu juga berarti periksa dulu, bukan merilis (aturan 2 Desember
// 2026).
const props = defineProps({
    nama: { type: String, required: true },
    info: { type: Object, required: true },
    // Alamat rekap untuk tautan Lihat rekap lengkap. Kosong di halaman Rekap
    // nilai itu sendiri.
    rekap: { type: String, default: null },
    mengirim: { type: Boolean, default: false },
})

const emit = defineEmits(['rilis', 'periksa', 'tutup'])

const periksaDulu = () => props.info.perlu_diperiksa > 0

function tutup() {
    emit(periksaDulu() ? 'periksa' : 'tutup')
}

const desimal = (angka) => (angka === null || angka === undefined ? '-' : String(angka).replace('.', ','))
</script>

<template>
    <KartuPopup lebar="max-w-lg" @tutup="tutup">
        <template #judul>
            <div class="mb-5 flex items-start gap-4">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-merek-50 text-merek-700">
                    <Ikon nama="unggah" kelas="h-6 w-6" />
                </span>
                <div class="min-w-0 grow">
                    <h2 class="text-xl font-bold tracking-tight">Rilis nilai ke siswa?</h2>
                    <!-- Siswa hanya melihat nilainya kalau operator menyalakan Siswa
                         boleh melihat nilai, PRD 7.3. -->
                    <p class="mt-1 text-base text-slate-600">
                        <template v-if="info.tampilkan_nilai">
                            Nilai {{ nama }} akan langsung bisa dilihat siswa setelah dirilis.
                        </template>
                        <template v-else>
                            Operator tidak mengizinkan siswa melihat nilai {{ nama }}, jadi nilainya hanya masuk rekap.
                        </template>
                    </p>
                </div>
                <button
                    type="button"
                    class="-mt-1 -mr-1 flex size-11 shrink-0 items-center justify-center rounded-tombol text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                    aria-label="Tutup"
                    title="Tutup"
                    @click="tutup"
                >
                    <Ikon nama="tutup" kelas="h-5 w-5" />
                </button>
            </div>
        </template>

        <dl class="divide-y divide-slate-200 rounded-xl bg-slate-50 px-4">
            <div class="flex items-center justify-between gap-4 py-3">
                <dt class="text-base text-slate-600">Siswa yang menerima nilai</dt>
                <dd class="text-base font-semibold tabular-nums">
                    {{ info.siswa }} siswa<template v-if="info.kelas"> · {{ info.kelas }} kelas</template>
                </dd>
            </div>
            <div class="flex items-center justify-between gap-4 py-3">
                <dt class="text-base text-slate-600">Rata-rata nilai</dt>
                <dd class="text-base font-semibold tabular-nums">{{ desimal(info.rata_rata) }}</dd>
            </div>
            <div class="flex items-center justify-between gap-4 py-3">
                <dt class="text-base text-slate-600">Esai belum dikoreksi</dt>
                <dd class="text-base font-semibold text-emerald-700 tabular-nums">0</dd>
            </div>
        </dl>

        <p
            v-if="info.perlu_diperiksa > 0"
            class="mt-4 flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-base text-red-800"
        >
            <Ikon nama="peringatan" kelas="mt-0.5 h-5 w-5 shrink-0" />
            {{ info.perlu_diperiksa }} soal mungkin salah kunci. Periksa dulu di Analisis soal sebelum merilis.
        </p>
        <p class="mt-4 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900">
            <Ikon nama="peringatan" kelas="mt-0.5 h-5 w-5 shrink-0" />
            Pastikan rekap sudah benar. Setelah dirilis, nilai tidak bisa disembunyikan lagi dari siswa.
        </p>

        <template #tombol>
            <Link v-if="rekap" :href="rekap" class="tombol tombol-kecil font-semibold text-merek-700 hover:bg-merek-50 sm:mr-auto">
                Lihat rekap lengkap
            </Link>
            <button type="button" class="tombol tombol-sekunder" @click="tutup">
                {{ info.perlu_diperiksa > 0 ? 'Periksa soal' : 'Batal' }}
            </button>
            <button type="button" class="tombol tombol-utama" :disabled="mengirim" @click="emit('rilis')">
                {{ info.perlu_diperiksa > 0 ? 'Rilis saja' : 'Ya, rilis nilai' }}
            </button>
        </template>
    </KartuPopup>
</template>
