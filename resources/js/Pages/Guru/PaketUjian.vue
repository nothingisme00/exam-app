<script setup>
import { Link } from '@inertiajs/vue3'
import Ikon from '../../Komponen/Ikon.vue'
import JalurStatus from '../../Komponen/JalurStatus.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

defineProps({
    tahunAjaran: { type: Object, default: null },
    daftar: { type: Array, required: true },
})
</script>

<template>
    <Utama
        judul="Paket ujian"
        :keterangan="tahunAjaran ? tahunAjaran.nama + ' semester ' + tahunAjaran.semester : ''"
        lebar="max-w-4xl"
    >
        <template v-if="tahunAjaran && daftar.length" #aksi>
            <Link href="/guru/paket/baru" class="tombol tombol-utama tombol-kecil">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Paket baru
            </Link>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Belum ada paket" ikon="paket">
            Operator belum mengatur tahun ajaran.
        </Kosong>

        <Kosong v-else-if="daftar.length === 0" judul="Belum ada paket" ikon="paket">
            <template #aksi>
                <Link href="/guru/paket/baru" class="tombol tombol-utama">
                    <Ikon nama="tambah" kelas="h-5 w-5" />
                    Buat paket soal
                </Link>
            </template>
        </Kosong>

        <ul v-else class="daftar">
            <li v-for="paket in daftar" :key="paket.id" class="p-4 sm:flex sm:items-center sm:gap-4">
                <div class="min-w-0 grow">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-base font-semibold">{{ paket.nama }}</p>
                        <Lencana v-if="paket.catatan_panitia" warna="merah">Dikembalikan</Lencana>
                    </div>
                    <p class="mt-1 text-base text-slate-600">
                        {{ [paket.mapel, paket.kelas, paket.jumlah_soal + ' soal', paket.durasi_menit ? paket.durasi_menit + ' menit' : null].filter(Boolean).join(' · ') }}
                    </p>
                    <JalurStatus :status="paket.status" :ulangan="paket.jenis_ujian === 'UH'" class="mt-2" />
                </div>

                <!-- Ulangan harian yang sudah dijadwalkan disegel sampai jam
                     ulangan, jadi rumahnya halaman Jadwal yang tanpa soal. -->
                <div class="mt-3 sm:mt-0 sm:shrink-0">
                    <Link
                        v-if="paket.jenis_ujian === 'UH' && paket.status !== 'draf'"
                        :href="'/guru/paket/' + paket.id + '/jadwal'"
                        class="tombol tombol-sekunder tombol-kecil"
                    >
                        Jadwal
                    </Link>
                    <Link
                        v-else
                        :href="'/guru/paket/' + paket.id"
                        class="tombol tombol-kecil"
                        :class="paket.status === 'draf' ? 'tombol-utama' : 'tombol-sekunder'"
                    >
                        {{ paket.status === 'draf' ? 'Lanjutkan' : 'Lihat' }}
                    </Link>
                </div>
            </li>
        </ul>
    </Utama>
</template>
