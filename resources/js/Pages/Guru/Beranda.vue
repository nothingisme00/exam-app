<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import BatangSoal from '../../Komponen/BatangSoal.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kalender from '../../Komponen/Kalender.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import UjianTerdekat from '../../Komponen/UjianTerdekat.vue'
import Utama from '../../Layouts/Utama.vue'
import { lencanaPaket } from '../../beranda.js'

const props = defineProps({
    angka: { type: Object, default: null },
    paket: { type: Object, default: () => ({ daftar: [], jumlah: 0 }) },
    pekerjaan: { type: Array, default: () => [] },
    hasil: { type: Array, default: () => [] },
    terdekat: { type: Object, default: null },
    tanggal: { type: Array, default: () => [] },
    pesanOperator: { type: String, default: '' },
})

// Kartu paket di atas memberi gambaran, daftar pekerjaan di bawah menjawab
// sekarang harus apa, sesuai PRD bagian 11.5. Pekerjaan paling atas mendapat
// tombol utama dan kotaknya disorot, sama seperti langkah yang sedang
// berjalan di beranda operator.
const SEBUTAN = {
    dikembalikan: { kata: 'Perlu diperbaiki', warna: 'merah' },
    koreksi: { kata: 'Menunggu koreksi', warna: 'biru' },
    rilis: { kata: 'Siap dirilis', warna: 'hijau' },
    setoran: { kata: 'Batas pengumpulan', warna: 'kuning' },
    paket_baru: { kata: 'Belum ada paket', warna: 'kuning' },
}

const nama = computed(() => usePage().props.pengguna.nama)
const jumlah = computed(() => props.pekerjaan.length)

// Koreksi dan rilis tidak bertenggat, jadi kuncinya tidak ada sama sekali.
function sisa(satu) {
    if (typeof satu.sisa_hari !== 'number') {
        return null
    }

    return satu.sisa_hari >= 0 ? 'sisa ' + satu.sisa_hari + ' hari' : 'lewat ' + -satu.sisa_hari + ' hari'
}

// Keterangan tiap pekerjaan dipotong per bagian. Bukan .meta, karena titik
// pemisahnya pindah ke awal baris begitu terlipat di HP. Di sini titiknya
// menempel di ujung potongan sebelumnya.
function keterangan(satu) {
    const tanggal = satu.tenggat ? ['batas ' + satu.tenggat] : []

    switch (satu.jenis) {
        case 'setoran':
            return ['Baru ' + satu.terkumpul + ' dari ' + satu.diminta + ' soal', ...tanggal]
        case 'paket_baru':
            return ['Target ' + satu.diminta + ' soal', ...tanggal]
        case 'koreksi':
            return [satu.paket]
        case 'rilis':
            return ['Semua esai sudah dikoreksi', satu.jumlah + ' siswa']
        default:
            return []
    }
}

const potongan = (satu) => [...keterangan(satu), sisa(satu)].filter(Boolean)
const lewat = (satu) => typeof satu.sisa_hari === 'number' && satu.sisa_hari < 0

// Empat angka kecil di atas, sejak 4 Desember 2026. Tiap kotak satu tautan.
// Esai menunggu dijumlah dari pekerjaan koreksi, tanpa query sendiri.
const kotakAngka = computed(() => props.angka && props.angka.paket > 0
    ? [
        { label: 'Paket', isi: props.angka.paket, alamat: '/guru/paket' },
        { label: 'Soal ditulis', isi: props.angka.soal, alamat: '/guru/paket' },
        { label: 'Siswa diuji', isi: props.angka.siswa, alamat: '/guru/hasil' },
        {
            label: 'Esai menunggu',
            isi: props.pekerjaan.filter((satu) => satu.jenis === 'koreksi').reduce((jumlah, satu) => jumlah + satu.jumlah, 0),
            alamat: '/guru/hasil',
        },
    ]
    : [])

// Satu lencana per hasil ujian, dibaca dari pekerjaan yang sama dengan
// daftar Perlu dikerjakan supaya keduanya tidak berbeda pendapat.
function keadaanHasil(satu) {
    const kerja = props.pekerjaan.find((isi) => isi.paket_id === satu.id)

    if (kerja?.jenis === 'koreksi') {
        return { kata: 'Menunggu koreksi', warna: 'biru' }
    }

    if (kerja?.jenis === 'rilis') {
        return { kata: 'Siap dirilis', warna: 'biru' }
    }

    return satu.belum_dirilis > 0
        ? { kata: 'Belum dirilis', warna: 'netral' }
        : { kata: 'Dirilis', warna: 'hijau', centang: true }
}
</script>

<template>
    <Utama :judul="'Halo, ' + nama">
        <template #status>
            <span class="pil">
                {{ jumlah === 0 ? 'Tidak ada tagihan' : jumlah + ' perlu dikerjakan' }}
            </span>
        </template>

        <div class="bagian">
            <ul v-if="kotakAngka.length" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <li v-for="satu in kotakAngka" :key="satu.label">
                    <Link :href="satu.alamat" class="kartu flex h-full flex-col gap-1 transition-colors hover:bg-slate-50 sm:px-5 sm:py-4">
                        <span class="text-2xl font-semibold tabular-nums">{{ satu.isi }}</span>
                        <span class="text-sm text-slate-600">{{ satu.label }}</span>
                    </Link>
                </li>
            </ul>

            <!-- Pesan dari operator sekolah, misalnya tenggat atau rapat. Warnanya
                 mengikuti warna sekolah, beda dengan pengumuman pengelola
                 aplikasi yang selalu biru. -->
            <p
                v-if="pesanOperator"
                class="rounded-xl border border-merek-200 bg-merek-50 px-4 py-3 text-base whitespace-pre-line text-merek-900"
            >
                {{ pesanOperator }}
            </p>

            <section v-if="paket.daftar.length">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="judul-kelompok">Paket saya</h2>
                    <Link href="/guru/paket" class="tombol tombol-sekunder tombol-kecil">
                        {{ paket.jumlah > paket.daftar.length ? 'Semua paket (' + paket.jumlah + ')' : 'Semua paket' }}
                    </Link>
                </div>

                <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                    <li v-for="satu in paket.daftar" :key="satu.id">
                        <Link :href="satu.alamat" class="kartu flex h-full flex-col gap-2 transition-colors hover:bg-slate-50">
                            <div class="flex items-start justify-between gap-3">
                                <p class="line-clamp-3 min-w-0 text-base font-semibold">{{ satu.nama }}</p>
                                <Lencana class="shrink-0" :warna="lencanaPaket(satu).warna" :centang="lencanaPaket(satu).centang">{{ lencanaPaket(satu).nama }}</Lencana>
                            </div>

                            <div class="mt-auto flex items-center gap-3 text-base tabular-nums">
                                <BatangSoal v-if="satu.target" :jumlah="satu.jumlah_soal" :target="satu.target" class="grow" />
                                <span class="shrink-0 text-slate-600">
                                    {{ satu.target ? satu.jumlah_soal + '/' + satu.target : satu.jumlah_soal }} soal
                                </span>
                            </div>

                            <p v-if="satu.tenggat" class="text-sm text-slate-600">
                                Batas {{ satu.tenggat }},
                                <span :class="{ 'font-semibold text-red-700': lewat(satu) }">{{ sisa(satu) }}</span>
                            </p>
                        </Link>
                    </li>
                </ul>
            </section>

            <section>
                <h2 class="judul-kelompok">Perlu dikerjakan</h2>

                <Kosong v-if="jumlah === 0" class="mt-3" judul="Tidak ada yang perlu dikerjakan" beres>
                    <template v-if="! paket.daftar.length" #aksi>
                        <Link href="/guru/paket/baru" class="tombol tombol-utama">
                            <Ikon nama="tambah" kelas="h-5 w-5" />
                            Buat paket soal
                        </Link>
                    </template>
                </Kosong>

                <ul v-else class="mt-3 space-y-3">
                    <li
                        v-for="(satu, urut) in pekerjaan"
                        :key="urut"
                        class="rounded-2xl border-2 p-4 sm:p-5"
                        :class="urut === 0
                            ? 'border-merek-200 bg-merek-50'
                            : 'border-slate-200/80 bg-white'"
                    >
                        <div class="sm:flex sm:items-start sm:gap-4">
                            <div class="min-w-0 grow">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <h3 class="text-base font-semibold">{{ satu.judul }}</h3>
                                    <Lencana :warna="SEBUTAN[satu.jenis].warna">{{ SEBUTAN[satu.jenis].kata }}</Lencana>
                                </div>

                                <!-- Operator boleh mengembalikan tanpa catatan. -->
                                <template v-if="satu.jenis === 'dikembalikan'">
                                    <p v-if="satu.catatan" class="mt-1 text-base whitespace-pre-line text-red-800">
                                        {{ satu.catatan }}
                                    </p>
                                </template>

                                <template v-else>
                                    <BatangSoal
                                        v-if="satu.jenis === 'setoran'"
                                        :jumlah="satu.terkumpul"
                                        :target="satu.diminta"
                                        class="mt-2 max-w-xs"
                                    />
                                    <p class="mt-1 text-base text-slate-600">
                                        <template v-for="(isi, ke) in potongan(satu)" :key="isi">
                                            <span
                                                class="whitespace-nowrap"
                                                :class="{ 'font-semibold text-red-700': isi === sisa(satu) && lewat(satu) }"
                                            >{{ isi }}<template v-if="ke < potongan(satu).length - 1">&nbsp;·</template></span>
                                            {{ ' ' }}
                                        </template>
                                    </p>
                                </template>
                            </div>

                            <Link
                                :href="satu.alamat"
                                class="tombol tombol-kecil mt-3 sm:mt-0 sm:shrink-0"
                                :class="urut === 0 ? 'tombol-utama' : 'tombol-sekunder'"
                            >
                                {{ satu.tombol }}
                            </Link>
                        </div>
                    </li>
                </ul>
            </section>

            <!-- Rata rata saja, tanpa nilai tertinggi dan terendah, karena
                 DESIGN.md melarang peringkat. Nilai tidak diberi warna. -->
            <section v-if="hasil.length">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="judul-kelompok">Hasil ujian terakhir</h2>
                    <Link href="/guru/hasil" class="tombol tombol-sekunder tombol-kecil">Semua hasil</Link>
                </div>

                <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                    <li v-for="satu in hasil" :key="satu.id">
                        <Link :href="'/guru/hasil/' + satu.id + '/rekap'" class="kartu flex h-full flex-col gap-2 transition-colors hover:bg-slate-50">
                            <p class="line-clamp-3 text-base font-semibold">{{ satu.nama }}</p>
                            <!-- Nilai kosong selama esai belum dikoreksi. -->
                            <p v-if="satu.rata_rata !== null" class="mt-auto">
                                <span class="text-2xl font-semibold tabular-nums">{{ satu.rata_rata }}</span>
                                <span class="ml-1 text-sm text-slate-600">rata rata</span>
                            </p>
                            <p v-else class="mt-auto text-base text-slate-600">Nilai belum ada</p>
                            <p class="text-sm text-slate-600">{{ satu.dikumpulkan }} dari {{ satu.peserta }} siswa mengumpulkan</p>
                            <Lencana class="self-start" :warna="keadaanHasil(satu).warna" :centang="keadaanHasil(satu).centang">
                                {{ keadaanHasil(satu).kata }}
                            </Lencana>
                        </Link>
                    </li>
                </ul>
            </section>
        </div>

        <template #samping>
            <div class="space-y-6">
                <UjianTerdekat v-if="terdekat" :terdekat="terdekat" />
                <Kalender :tanggal="tanggal" />
            </div>
        </template>
    </Utama>
</template>
