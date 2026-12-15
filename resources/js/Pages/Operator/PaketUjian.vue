<script setup>
import { Link } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import Lencana from '../../Komponen/Lencana.vue'
import NomorHalaman from '../../Komponen/NomorHalaman.vue'
import Utama from '../../Layouts/Utama.vue'
import { lencanaPaket, melebihiKuota, saringPaketOperator, STATUS, statusPaket, urutkanPaket } from '../../beranda.js'
import { sebutUjian } from '../../sebutan.js'

// Mengikuti gambar pemilik produk 15 Desember 2026: kartu status di atas, lalu
// satu Daftar paket dengan saringan, saring cepat, urutan, dan halaman.
// Menunggu diperiksa tidak lagi daftar sendiri, tetapi naik ke atas lewat
// urutan Perlu perhatian dulu. Server tetap mengirim dua daftar.
const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    menunggu: { type: Array, required: true },
    lainnya: { type: Array, required: true },
})

const semua = computed(() => [...props.menunggu, ...props.lainnya])
const menungguPertama = computed(() => urutkanPaket(props.menunggu, 'terbaru')[0])

// Urutan chip mengikuti gambar. Selesai hanya kalau ada isinya.
const URUTAN_CHIP = ['terkunci', 'diajukan', 'dikembalikan', 'draf', 'selesai']
const chipStatus = computed(() => URUTAN_CHIP
    .map((kunci) => ({ ...STATUS.find((satu) => satu.kunci === kunci), jumlah: semua.value.filter((paket) => statusPaket(paket) === kunci).length }))
    .filter((satu) => satu.kunci !== 'selesai' || satu.jumlah > 0))

const status = ref('semua')
const jenis = ref('semua')
const jenjang = ref('semua')
const cepat = ref(null)
const cari = ref('')
const urutan = ref('perhatian')
const perHalaman = ref(20)
const halaman = ref(1)

const statusAda = computed(() => chipStatus.value.filter((satu) => satu.jumlah > 0))
const jenisAda = computed(() => [...new Set(semua.value.map((paket) => paket.jenis_ujian))])
const jenjangAda = computed(() => [...new Map(semua.value
    .filter((paket) => paket.jenjang)
    .sort((a, b) => a.tingkat_angka - b.tingkat_angka)
    .map((paket) => [paket.jenjang, paket.jenjang])).keys()])

const adaSaringan = computed(() => [status.value, jenis.value, jenjang.value].some((nilai) => nilai !== 'semua') || cepat.value || cari.value.trim())

function aturUlang() {
    status.value = 'semua'
    jenis.value = 'semua'
    jenjang.value = 'semua'
    cepat.value = null
    cari.value = ''
}

function pilihStatus(kunci) {
    status.value = status.value === kunci ? 'semua' : kunci
}

// Angka saring cepat ikut saringan lain, supaya angkanya sama dengan baris
// yang akan tampil kalau diketuk.
const tanpaCepat = computed(() => saringPaketOperator(semua.value, { status: status.value, jenis: jenis.value, jenjang: jenjang.value, cari: cari.value }))
const saringCepat = computed(() => [
    { kunci: 'kuota', nama: 'Melebihi kuota soal', jumlah: tanpaCepat.value.filter(melebihiKuota).length },
    { kunci: 'terlambat', nama: 'Terlambat', jumlah: tanpaCepat.value.filter((paket) => paket.terlambat).length },
].filter((satu) => satu.jumlah > 0 || cepat.value === satu.kunci))

const tersaring = computed(() => urutkanPaket(
    saringPaketOperator(tanpaCepat.value, { cepat: cepat.value }),
    urutan.value,
))
const jumlahHalaman = computed(() => Math.max(1, Math.ceil(tersaring.value.length / perHalaman.value)))
const awal = computed(() => (halaman.value - 1) * perHalaman.value)
const tampil = computed(() => tersaring.value.slice(awal.value, awal.value + perHalaman.value))

watch([status, jenis, jenjang, cepat, cari, urutan, perHalaman], () => { halaman.value = 1 })

const bawahMapel = (satu) => [satu.jenjang, satu.jurusan].filter(Boolean).join(' · ') || satu.kelas
const tombol = (satu) => (satu.status === 'diajukan' ? 'Periksa' : 'Lihat')
</script>

<template>
    <Utama atas-judul="Manajemen ujian" judul="Paket soal" lebar="max-w-none">
        <template #atas>
            <nav class="flex min-w-0 items-center gap-1.5 text-sm text-slate-500" aria-label="Letak halaman">
                <span class="truncate">Manajemen ujian</span>
                <Ikon nama="panah" kelas="h-3.5 w-3.5 shrink-0" />
                <span class="truncate font-medium text-slate-900" aria-current="page">Paket soal</span>
            </nav>
        </template>

        <template v-if="tahunAjaran" #bawah>
            <span class="inline-flex min-h-8 items-center gap-1.5 rounded-full bg-merek-50 px-3 text-sm font-semibold text-merek-700">
                <Ikon nama="tahun" kelas="h-4 w-4 shrink-0" />
                Tahun pelajaran {{ tahunAjaran.nama }} · Semester {{ tahunAjaran.semester }}
            </span>
        </template>

        <Kosong v-if="! semua.length" judul="Belum ada paket" ikon="paket">Paket dibuat oleh guru.</Kosong>

        <div v-else class="space-y-5">
            <!-- Kartu status. Kalimat penjelasan di gambar sengaja dibuang,
                 keputusan pemilik produk. Chip memasang saringan Status. -->
            <section class="kartu flex flex-wrap items-center gap-x-6 gap-y-4">
                <div class="flex min-w-0 grow items-center gap-3">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-full"
                        :class="menunggu.length ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-600'"
                    >
                        <Ikon :nama="menunggu.length ? 'paket' : 'centang'" kelas="h-5 w-5" />
                    </span>
                    <h2 class="min-w-0 text-base font-semibold sm:text-lg">
                        {{ menunggu.length ? menunggu.length + ' paket menunggu diperiksa' : 'Tidak ada paket yang menunggu diperiksa' }}
                    </h2>
                    <Link
                        v-if="menungguPertama"
                        :href="'/operator/paket/' + menungguPertama.id"
                        class="tombol tombol-utama tombol-kecil shrink-0"
                    >
                        Periksa sekarang
                    </Link>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="satu in chipStatus"
                        :key="satu.kunci"
                        type="button"
                        class="tekan inline-flex min-h-11 items-center gap-2 rounded-xl border px-3 text-sm sm:min-h-10"
                        :class="status === satu.kunci
                            ? 'border-merek-700 bg-merek-50'
                            : 'border-slate-200 bg-white enabled:hover:bg-slate-50'"
                        :disabled="! satu.jumlah"
                        :aria-pressed="status === satu.kunci"
                        @click="pilihStatus(satu.kunci)"
                    >
                        <span class="size-2 shrink-0 rounded-full" :style="{ background: satu.warna }" aria-hidden="true" />
                        <span class="text-slate-600">{{ satu.nama }}</span>
                        <span class="font-semibold text-slate-900 tabular-nums">{{ satu.jumlah }}</span>
                    </button>
                </div>
            </section>

            <KotakDaftar judul="Daftar paket" :jumlah="semua.length" satuan="paket">
                <template #alat>
                    <label for="urutan-paket" class="self-center text-sm text-slate-600">Urutkan</label>
                    <select id="urutan-paket" v-model="urutan" class="isian min-w-0 grow py-2 @4xl:w-56 @4xl:grow-0">
                        <option value="perhatian">Perlu perhatian dulu</option>
                        <option value="terbaru">Terbaru dibuat</option>
                        <option value="mapel">Nama mapel</option>
                    </select>
                </template>

                <div class="border-b border-slate-200 px-4 py-4 sm:px-5">
                    <div class="grid gap-x-4 gap-y-3 @xl:grid-cols-3 @4xl:grid-cols-[2fr_1fr_1fr_1fr]">
                        <div class="min-w-0 @xl:col-span-3 @4xl:col-span-1">
                            <label for="cari-paket" class="label-kecil">Cari</label>
                            <div class="relative mt-2">
                                <Ikon nama="cari" kelas="pointer-events-none absolute top-1/2 left-3.5 h-5 w-5 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="cari-paket"
                                    v-model="cari"
                                    type="search"
                                    class="isian pl-11"
                                    placeholder="Nama paket, mapel, guru, atau kelas"
                                >
                            </div>
                        </div>
                        <div class="min-w-0">
                            <label for="saring-status" class="label-kecil">Status</label>
                            <select id="saring-status" v-model="status" class="isian mt-2">
                                <option value="semua">Semua status</option>
                                <option v-for="satu in statusAda" :key="satu.kunci" :value="satu.kunci">{{ satu.nama }} ({{ satu.jumlah }})</option>
                            </select>
                        </div>
                        <div class="min-w-0">
                            <label for="saring-jenis" class="label-kecil">Jenis ujian</label>
                            <select id="saring-jenis" v-model="jenis" class="isian mt-2">
                                <option value="semua">Semua jenis</option>
                                <option v-for="satu in jenisAda" :key="satu" :value="satu">{{ sebutUjian(satu) }}</option>
                            </select>
                        </div>
                        <div class="min-w-0">
                            <label for="saring-jenjang" class="label-kecil">Jenjang</label>
                            <select id="saring-jenjang" v-model="jenjang" class="isian mt-2">
                                <option value="semua">Semua jenjang</option>
                                <option v-for="satu in jenjangAda" :key="satu" :value="satu">{{ satu }}</option>
                            </select>
                        </div>
                    </div>

                    <div v-if="saringCepat.length || adaSaringan" class="mt-4 flex flex-wrap items-center gap-2">
                        <span v-if="saringCepat.length" class="text-sm text-slate-600">Saring cepat</span>
                        <button
                            v-for="satu in saringCepat"
                            :key="satu.kunci"
                            type="button"
                            class="tekan inline-flex min-h-11 items-center gap-1.5 rounded-full border px-3.5 text-sm font-medium sm:min-h-9"
                            :class="cepat === satu.kunci
                                ? 'border-amber-400 bg-amber-50 text-amber-900'
                                : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                            :aria-pressed="cepat === satu.kunci"
                            @click="cepat = cepat === satu.kunci ? null : satu.kunci"
                        >
                            {{ satu.nama }}
                            <span class="font-semibold text-amber-700 tabular-nums">{{ satu.jumlah }}</span>
                        </button>
                        <button v-if="adaSaringan" type="button" class="tombol tombol-sekunder tombol-kecil ml-auto" @click="aturUlang">
                            Atur ulang
                        </button>
                    </div>
                </div>

                <p v-if="! tersaring.length" class="px-4 py-8 text-center text-base text-slate-600 sm:px-5">
                    Tidak ada paket yang cocok.
                </p>

                <template v-else>
                    <!-- Kartu sampai kotak 896 piksel, tabel sesudahnya. -->
                    <DaftarGerak tag="ul" class="divide-y divide-slate-100 @4xl:hidden">
                        <li v-for="satu in tampil" :key="satu.id">
                            <Link :href="'/operator/paket/' + satu.id" class="tekan block px-4 py-3 hover:bg-slate-50 sm:px-5">
                                <span class="flex items-start justify-between gap-3">
                                    <span class="min-w-0">
                                        <span class="block font-semibold text-slate-900" :title="satu.nama">{{ satu.mapel }}</span>
                                        <span class="block text-sm text-slate-500">{{ bawahMapel(satu) }}</span>
                                    </span>
                                    <span class="flex shrink-0 items-center gap-1 text-sm font-medium text-merek-700">
                                        {{ tombol(satu) }}
                                        <Ikon nama="panah" kelas="h-4 w-4" />
                                    </span>
                                </span>
                                <span class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <Lencana :warna="lencanaPaket(satu).warna" :centang="lencanaPaket(satu).centang">{{ lencanaPaket(satu).nama }}</Lencana>
                                    <Lencana v-if="satu.terlambat" warna="kuning">Terlambat</Lencana>
                                    <span class="chip-jenis">{{ sebutUjian(satu.jenis_ujian) }}</span>
                                </span>
                                <span class="meta mt-2 tabular-nums">
                                    <span v-if="satu.guru">{{ satu.guru }}</span>
                                    <!-- Dibungkus, supaya titik .meta duduk di luar pil. -->
                                    <span v-if="melebihiKuota(satu)">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 font-semibold text-amber-900">
                                            <Ikon nama="peringatan" kelas="h-3.5 w-3.5" />
                                            {{ satu.jumlah_soal }}/{{ satu.target }} soal
                                        </span>
                                    </span>
                                    <span v-else>{{ satu.target ? satu.jumlah_soal + '/' + satu.target : satu.jumlah_soal }} soal</span>
                                    <span>{{ satu.jumlah_peserta }} peserta</span>
                                </span>
                            </Link>
                        </li>
                    </DaftarGerak>

                    <table class="hidden w-full text-base @4xl:table">
                        <thead>
                            <tr class="kepala-tabel text-xs tracking-[.06em] uppercase [&>th:last-child]:pr-5">
                                <th scope="col" class="w-12">No</th>
                                <th scope="col">Paket</th>
                                <th scope="col">Guru</th>
                                <th scope="col">Jenis</th>
                                <th scope="col">Status</th>
                                <th scope="col">Soal</th>
                                <th scope="col" class="text-right">Peserta</th>
                                <th scope="col"><span class="sr-only">Buka</span></th>
                            </tr>
                        </thead>
                        <DaftarGerak tag="tbody" class="divide-y divide-slate-100">
                            <tr
                                v-for="(satu, urut) in tampil"
                                :key="satu.id"
                                class="hover:bg-slate-50 [&>td]:px-3 [&>td]:py-3 [&>td]:align-middle [&>td:first-child]:pl-5 [&>td:last-child]:pr-5"
                            >
                                <td class="text-slate-400 tabular-nums">{{ awal + urut + 1 }}</td>
                                <td :title="satu.nama">
                                    <p class="font-semibold text-slate-900">{{ satu.mapel }}</p>
                                    <p class="text-sm text-slate-500">{{ bawahMapel(satu) }}</p>
                                </td>
                                <td class="text-slate-700">{{ satu.guru ?? '-' }}</td>
                                <td><span class="chip-jenis">{{ sebutUjian(satu.jenis_ujian) }}</span></td>
                                <td>
                                    <span class="flex flex-wrap gap-1.5">
                                        <Lencana :warna="lencanaPaket(satu).warna" :centang="lencanaPaket(satu).centang">{{ lencanaPaket(satu).nama }}</Lencana>
                                        <Lencana v-if="satu.terlambat" warna="kuning">Terlambat</Lencana>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap tabular-nums">
                                    <span
                                        v-if="melebihiKuota(satu)"
                                        class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-sm font-semibold text-amber-900"
                                        :title="'Melebihi kuota ' + satu.target + ' soal'"
                                    >
                                        <Ikon nama="peringatan" kelas="h-4 w-4" />
                                        {{ satu.jumlah_soal }}/{{ satu.target }}
                                        <span class="sr-only">, melebihi kuota</span>
                                    </span>
                                    <span v-else-if="satu.target" :class="satu.jumlah_soal < satu.target ? 'text-slate-500' : 'font-medium text-slate-900'">
                                        {{ satu.jumlah_soal }}/{{ satu.target }}
                                    </span>
                                    <span v-else class="text-slate-500">{{ satu.jumlah_soal }} soal</span>
                                </td>
                                <td class="text-right text-slate-900 tabular-nums">{{ satu.jumlah_peserta }}</td>
                                <td class="text-right">
                                    <Link
                                        :href="'/operator/paket/' + satu.id"
                                        class="tombol tombol-kecil"
                                        :class="satu.status === 'diajukan' ? 'tombol-utama' : 'tombol-sekunder'"
                                    >
                                        {{ tombol(satu) }}
                                    </Link>
                                </td>
                            </tr>
                        </DaftarGerak>
                    </table>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 sm:px-5">
                        <p class="text-sm text-slate-600">
                            Menampilkan {{ awal + 1 }} sampai {{ awal + tampil.length }} dari {{ tersaring.length }} paket
                        </p>

                        <div class="flex flex-wrap items-center gap-3">
                            <label for="per-halaman" class="sr-only">Jumlah per halaman</label>
                            <select id="per-halaman" v-model.number="perHalaman" class="isian w-auto py-2">
                                <option v-for="jumlah in [10, 20, 50]" :key="jumlah" :value="jumlah">{{ jumlah }} per halaman</option>
                            </select>
                            <NomorHalaman v-if="jumlahHalaman > 1" v-model="halaman" :jumlah="jumlahHalaman" label="Halaman daftar paket" />
                        </div>
                    </div>
                </template>
            </KotakDaftar>
        </div>
    </Utama>
</template>
