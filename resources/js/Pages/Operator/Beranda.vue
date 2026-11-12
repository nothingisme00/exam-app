<script setup>
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import Kosong from '../../Komponen/Kosong.vue'
import TabelPaket from '../../Komponen/TabelPaket.vue'
import Utama from '../../Layouts/Utama.vue'
import { sebutUjian } from '../../sebutan.js'

// Papan paket, bukan dasbor statistik. Tiap angka bisa ditindaklanjuti dari
// barisnya sendiri. Susunannya dari App\Support\BerandaOperator.
const props = defineProps({
    kurangDataInduk: { type: String, default: null },
    alamatDataInduk: { type: String, default: null },
    periode: { type: Object, default: null },
    ringkasan: { type: Object, required: true },
    perluTindakan: { type: Array, required: true },
    paket: { type: Array, required: true },
    langganan: { type: Object, required: true },
})

const persenTerkumpul = computed(() =>
    props.ringkasan.target > 0 ? Math.round((props.ringkasan.terkumpul / props.ringkasan.target) * 100) : 0)

const keteranganTenggat = computed(() => {
    const sisa = props.periode?.sisa_hari

    if (sisa === undefined || sisa === null) {
        return ''
    }

    return sisa > 0 ? 'sisa ' + sisa + ' hari' : sisa === 0 ? 'hari ini' : 'lewat ' + -sisa + ' hari'
})
</script>

<template>
    <Utama judul="Beranda operator" lebar="max-w-5xl">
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
            <p
                v-if="kurangDataInduk"
                class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
            >
                {{ kurangDataInduk }}
                <Link :href="alamatDataInduk" class="tombol tombol-sekunder tombol-kecil">Atur data induk</Link>
            </p>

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

            <!-- Satu baris kemajuan seluruh paket. Kalau semua paket belum
                 bertarget, cukup jumlah paketnya. Pemisah titiknya ikut di
                 dalam v-if, kalau tidak barisnya berawalan titik menggantung. -->
            <div v-if="paket.length" class="kartu sm:flex sm:items-center sm:gap-6">
                <p class="shrink-0 text-base">
                    <template v-if="ringkasan.target">
                        <span class="angka-besar">{{ ringkasan.terkumpul }}</span>
                        <span class="text-slate-600"> dari {{ ringkasan.target }} soal terkumpul · </span>
                    </template>
                    <span class="text-slate-600">{{ ringkasan.jumlah_paket }} paket</span>
                </p>
                <div v-if="ringkasan.target" class="mt-3 flex grow items-center gap-3 sm:mt-0">
                    <div
                        class="h-2.5 grow overflow-hidden rounded-full bg-slate-100"
                        role="progressbar"
                        :aria-valuenow="ringkasan.terkumpul"
                        aria-valuemin="0"
                        :aria-valuemax="ringkasan.target"
                        aria-label="Soal terkumpul"
                    >
                        <div class="h-full rounded-full bg-merek-700 transition-[width] duration-500" :style="{ width: persenTerkumpul + '%' }" />
                    </div>
                    <span class="w-12 shrink-0 text-right text-base tabular-nums text-slate-600">{{ persenTerkumpul }}%</span>
                </div>
            </div>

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

            <section v-if="paket.length">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="judul-kelompok">Semua paket</h2>
                    <Link href="/operator/paket" class="tombol tombol-sekunder tombol-kecil">
                        Daftar lengkap
                    </Link>
                </div>

                <TabelPaket :paket="paket" class="mt-3" />
            </section>
        </div>
    </Utama>
</template>
