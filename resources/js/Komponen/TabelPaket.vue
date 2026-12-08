<script setup>
import { Link } from '@inertiajs/vue3'
import BatangSoal from './BatangSoal.vue'
import Lencana from './Lencana.vue'
import { lencanaPaket } from '../beranda.js'
import { sebutUjian } from '../sebutan.js'

// Tabel paket bergaya lembar kerja, dipakai beranda operator dan daftar
// paket supaya operator membaca paket dengan satu cara saja.
defineProps({
    paket: { type: Array, required: true },
    // Di dalam KotakDaftar bingkai milik tabel dan kartunya dibuang, supaya
    // tidak berbingkai ganda. Beranda operator tetap memakai bingkainya.
    polos: { type: Boolean, default: false },
})

const status = lencanaPaket
</script>

<template>
    <!-- Kartu atau tabel dipilih menurut lebar wadahnya, bukan lebar layar,
         sejak 28 November 2026. Di 1024 piksel dengan bilah samping terbuka
         wadahnya hanya 688 piksel dan tabelnya meluap 204 piksel. -->
    <div class="@container">
        <!-- Kartu sampai wadah 896 piksel. Tabel selebar itu harus digeser ke
             samping kalau lebih sempit, dan kolom yang terpotong tidak terbaca. -->
        <ul class="@4xl:hidden" :class="polos ? 'divide-y divide-slate-100' : 'daftar'">
            <li v-for="satu in paket" :key="satu.id" class="p-4">
                <div class="flex items-start justify-between gap-3">
                    <p class="min-w-0 text-base font-semibold">{{ satu.nama }}</p>
                    <div class="flex shrink-0 flex-col items-end gap-1">
                        <Lencana :warna="status(satu).warna" :centang="status(satu).centang">{{ status(satu).nama }}</Lencana>
                        <Lencana v-if="satu.terlambat" warna="merah">Terlambat</Lencana>
                    </div>
                </div>
                <p class="meta mt-1">
                    <span
                        v-for="isi in [satu.mapel, satu.jenjang, sebutUjian(satu.jenis_ujian), satu.guru].filter(Boolean)"
                        :key="isi"
                    >
                        {{ isi }}
                    </span>
                </p>
                <div class="mt-2 flex items-center gap-3 text-base tabular-nums">
                    <BatangSoal v-if="satu.target" :jumlah="satu.jumlah_soal" :target="satu.target" class="grow" />
                    <span class="shrink-0 text-slate-600">
                        {{ satu.target ? satu.jumlah_soal + '/' + satu.target : satu.jumlah_soal }} soal · {{ satu.jumlah_peserta }} peserta
                    </span>
                </div>
                <Link
                    :href="'/operator/paket/' + satu.id"
                    class="tombol tombol-kecil mt-3 w-full"
                    :class="satu.status === 'diajukan' ? 'tombol-utama' : 'tombol-sekunder'"
                >
                    {{ satu.status === 'diajukan' ? 'Periksa' : 'Lihat' }}
                </Link>
            </li>
        </ul>
    
        <!-- Nama paket, Mapel, Guru, dan Jenis boleh terlipat sejak 17
             November 2026. Dulu hanya dua kolom yang boleh, dan mapel panjang
             mendorong kolom Soal dan Peserta keluar wadah tanpa terlihat,
             karena batang gulir disembunyikan di seluruh aplikasi. -->
        <div class="hidden @4xl:block" :class="{ 'wadah-tabel': ! polos }">
            <table class="w-full border-collapse text-left text-base">
                <thead>
                    <tr class="kepala-tabel [&>th:last-child]:pr-4">
                        <th class="w-10">No</th>
                        <th>Nama paket</th>
                        <th>Mapel</th>
                        <th>Guru</th>
                        <th>Jenis</th>
                        <th>Status</th>
                        <th>Soal</th>
                        <th class="text-right">Peserta</th>
                        <th class="w-px"><span class="sr-only">Tindakan</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr
                        v-for="(satu, urut) in paket"
                        :key="satu.id"
                        class="transition-colors hover:bg-slate-50 [&>td]:px-3 [&>td]:py-3 [&>td:first-child]:pl-5 [&>td:last-child]:pr-4 [&>td]:align-middle [&>td:not(:nth-child(2),:nth-child(3),:nth-child(4),:nth-child(5))]:whitespace-nowrap"
                    >
                        <td class="tabular-nums text-slate-400">{{ urut + 1 }}</td>
                        <td class="font-semibold">{{ satu.nama }}</td>
                        <td>
                            {{ satu.mapel }}
                            <span v-if="satu.jenjang" class="block text-sm text-slate-500">{{ satu.jenjang }}</span>
                        </td>
                        <td>{{ satu.guru ?? '-' }}</td>
                        <td>{{ sebutUjian(satu.jenis_ujian) }}</td>
                        <td>
                            <div class="flex flex-col items-start gap-1">
                                <Lencana :warna="status(satu).warna" :centang="status(satu).centang">{{ status(satu).nama }}</Lencana>
                                <Lencana v-if="satu.terlambat" warna="merah">Terlambat</Lencana>
                            </div>
                        </td>
                        <td class="tabular-nums">
                            <template v-if="satu.target">
                                <div class="flex items-center gap-2">
                                    <BatangSoal :jumlah="satu.jumlah_soal" :target="satu.target" class="w-14" />
                                    <span class="shrink-0">{{ satu.jumlah_soal }}/{{ satu.target }}</span>
                                </div>
                            </template>
                            <template v-else>
                                {{ satu.jumlah_soal }}
                            </template>
                        </td>
                        <td class="text-right tabular-nums">{{ satu.jumlah_peserta }}</td>
                        <td class="text-right">
                            <Link
                                :href="'/operator/paket/' + satu.id"
                                class="tombol tombol-kecil"
                                :class="satu.status === 'diajukan' ? 'tombol-utama' : 'tombol-sekunder'"
                            >
                                {{ satu.status === 'diajukan' ? 'Periksa' : 'Lihat' }}
                            </Link>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
