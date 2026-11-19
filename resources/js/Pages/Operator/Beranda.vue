<script setup>
import { Link } from '@inertiajs/vue3'
import { computed, nextTick, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import RingkasanBeranda from '../../Komponen/RingkasanBeranda.vue'
import TabelPaket from '../../Komponen/TabelPaket.vue'
import Utama from '../../Layouts/Utama.vue'
import { saringPaket, STATUS } from '../../beranda.js'
import { sebutUjian } from '../../sebutan.js'

// Papan paket. Tiap angka bisa ditindaklanjuti dari barisnya sendiri,
// termasuk grafik ringkasan sejak 19 November 2026 yang menyaring tabel Semua
// paket saat diklik. Susunannya dari App\Support\BerandaOperator.
const props = defineProps({
    // Dipakai langkah pertama alur kerja di server. Tetap dideklarasikan
    // supaya tidak jatuh jadi atribut HTML di Utama.
    kurangDataInduk: { type: String, default: null },
    alamatDataInduk: { type: String, default: null },
    alur: { type: Array, required: true },
    periode: { type: Object, default: null },
    ringkasan: { type: Object, required: true },
    perluTindakan: { type: Array, required: true },
    paket: { type: Array, required: true },
    langganan: { type: Object, required: true },
})

// Langkah sekarang adalah yang pertama belum selesai. Kalau semua yang punya
// status sudah selesai, sorotannya jatuh ke nilai dan rapor.
const langkahSekarang = computed(() => {
    const belum = props.alur.findIndex((satu) => satu.selesai === false)

    return belum >= 0 ? belum : props.alur.findIndex((satu) => satu.selesai === null)
})

// Pilihan dari grafik ringkasan, { jenis, kunci }. Sesudah memilih halaman
// digulir ke tabel, supaya terlihat apa yang berubah.
const pilihan = ref(null)
const semuaPaket = ref(null)
const paketTampil = computed(() => saringPaket(props.paket, pilihan.value))

const namaPilihan = computed(() => {
    const satu = pilihan.value

    if (! satu) {
        return ''
    }

    if (satu.jenis === 'status') {
        return STATUS.find((s) => s.kunci === satu.kunci).nama
    }

    if (satu.jenis === 'ujian') {
        return sebutUjian(satu.kunci)
    }

    return props.paket.find((p) => p.tingkat_angka === satu.kunci)?.jenjang ?? 'Tanpa jenjang'
})

async function pilih(baru) {
    pilihan.value = baru

    if (baru) {
        await nextTick()
        semuaPaket.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
    }
}

const keteranganTenggat = computed(() => {
    const sisa = props.periode?.sisa_hari

    if (sisa === undefined || sisa === null) {
        return ''
    }

    return sisa > 0 ? 'sisa ' + sisa + ' hari' : sisa === 0 ? 'hari ini' : 'lewat ' + -sisa + ' hari'
})
</script>

<template>
    <Utama judul="Beranda operator" lebar="max-w-none">
        <template #status>
            <Link
                v-if="periode"
                href="/operator/setoran"
                class="pil"
                :class="{ 'bg-red-50 text-red-800': periode.sisa_hari < 0 }"
            >
                {{ sebutUjian(periode.jenis_ujian) }} · tenggat {{ periode.tenggat }} · {{ keteranganTenggat }}
            </Link>
            <Link v-else href="/operator/setoran" class="pil bg-amber-50 text-amber-900">Tetapkan tenggat</Link>
        </template>

        <div class="bagian">
            <!-- Alur kerja dan grafik ringkasan berdampingan mulai 1280
                 piksel, permintaan pemilik produk 19 November 2026. Di bawah
                 itu grafik turun ke bawah Alur kerja. -->
            <div class="grid gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                <!-- Alur kerja paling atas, permintaan pemilik produk 12 November
                     2026. Pita kuning data induk dilebur ke langkah pertama. -->
                <section class="flex flex-col">
                    <h2 class="judul-kelompok">Alur kerja</h2>

                    <!-- Baris ikut memanjang supaya Alur kerja setinggi kartu Ringkasan
                         di sebelahnya. -->
                    <ol class="daftar mt-3 flex grow flex-col">
                        <li v-for="(langkah, urut) in alur" :key="langkah.judul" class="flex grow items-center gap-3 px-4 py-3">
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold"
                                :class="langkah.selesai
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : urut === langkahSekarang ? 'bg-merek-700 text-white' : 'bg-slate-100 text-slate-600'"
                            >
                                <Ikon v-if="langkah.selesai" nama="centang" kelas="h-4 w-4" />
                                <template v-else>{{ urut + 1 }}</template>
                                <span v-if="langkah.selesai" class="sr-only">Selesai</span>
                            </span>

                            <div class="min-w-0 grow">
                                <p class="text-base">
                                    <span class="font-semibold">{{ langkah.judul }}</span>
                                    <span class="text-slate-600 max-sm:block"><span class="max-sm:hidden"> · </span>{{ langkah.kalimat }}</span>
                                </p>
                                <p
                                    v-if="langkah.keterangan"
                                    class="text-sm"
                                    :class="urut === langkahSekarang ? 'text-amber-800' : 'text-slate-500'"
                                >
                                    {{ langkah.keterangan }}
                                </p>
                            </div>

                            <Link
                                :href="langkah.alamat"
                                class="tombol tombol-kecil shrink-0"
                                :class="urut === langkahSekarang ? 'tombol-utama' : 'tombol-sekunder'"
                            >
                                Buka
                            </Link>
                        </li>
                    </ol>
                </section>

                <!-- Kartu batang "soal terkumpul" yang dulu di bawah Alur kerja
                     dilebur ke sini, supaya angkanya tidak ditulis dua kali. -->
                <section v-if="paket.length" class="flex flex-col">
                    <h2 class="judul-kelompok">Ringkasan</h2>
                    <RingkasanBeranda class="mt-3 grow" :paket="paket" :ringkasan="ringkasan" :pilihan="pilihan" @pilih="pilih" />
                </section>
            </div>

            <p
                v-if="langganan.sisa_hari !== null && langganan.sisa_hari <= langganan.ambang_hari"
                class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
            >
                {{ langganan.sisa_hari < 0
                    ? 'Langganan sudah habis ' + langganan.berlaku_sampai + '.'
                    : 'Langganan berakhir ' + langganan.berlaku_sampai + '.' }}
                <Link href="/operator/pengaturan#langganan" class="tombol tombol-sekunder tombol-kecil">
                    {{ langganan.bisa_bayar ? 'Bayar' : 'Lihat' }}
                </Link>
            </p>

            <Kosong v-if="! paket.length" judul="Belum ada paket" ikon="paket">
                Paket dibuat oleh guru.

                <template #aksi>
                    <Link href="/operator/staf" class="tombol tombol-utama">Buka daftar guru</Link>
                </template>
            </Kosong>

            <section v-if="paket.length">
                <h2 class="judul-kelompok">Perlu tindakan</h2>

                <Kosong v-if="! perluTindakan.length" class="mt-3" judul="Tidak ada yang perlu ditindak" beres />

                <ul v-else class="mt-3 divide-y divide-amber-200 overflow-hidden rounded-2xl border border-amber-200 bg-amber-50/40">
                    <li v-for="satu in perluTindakan" :key="satu.id" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                        <div class="min-w-0 grow">
                            <p class="text-base font-semibold">{{ satu.nama }}</p>
                            <p class="meta">
                                <span>{{ satu.mapel }}</span>
                                <span v-if="satu.guru">{{ satu.guru }}</span>
                            </p>
                        </div>
                        <span class="text-base text-amber-900">{{ satu.alasan }}</span>
                        <Link
                            :href="'/operator/paket/' + satu.id"
                            class="tombol tombol-kecil"
                            :class="satu.tombol === 'Periksa' ? 'tombol-utama' : 'tombol-sekunder'"
                        >
                            {{ satu.tombol }}
                        </Link>
                    </li>
                </ul>
            </section>

            <section v-if="paket.length" ref="semuaPaket" class="scroll-mt-24">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="judul-kelompok">Semua paket</h2>
                        <button
                            v-if="pilihan"
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil"
                            :aria-label="'Lepas saringan ' + namaPilihan"
                            @click="pilihan = null"
                        >
                            {{ namaPilihan }} · {{ paketTampil.length }}
                            <span aria-hidden="true">✕</span>
                        </button>
                    </div>
                    <Link href="/operator/paket" class="tombol tombol-sekunder tombol-kecil">
                        Daftar lengkap
                    </Link>
                </div>

                <TabelPaket :paket="paketTampil" class="mt-3" />
            </section>
        </div>
    </Utama>
</template>
