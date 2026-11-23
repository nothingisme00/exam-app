<script setup>
import { Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import BatangSoal from '../../Komponen/BatangSoal.vue'
import Ikon from '../../Komponen/Ikon.vue'
import JalurStatus from '../../Komponen/JalurStatus.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import SaringKeadaan from '../../Komponen/SaringKeadaan.vue'
import Utama from '../../Layouts/Utama.vue'
import { disetujui, perStatus, saringDaftarPaket } from '../../beranda.js'

const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    daftar: { type: Array, required: true },
})

// Tombol status berangka dan kotak cari, pilihan pemilik produk 19 November
// 2026. Hanya status yang ada paketnya, karena daftar ini tidak menyegar
// sendiri jadi letak tombol tidak akan melompat. Kotak cari baru muncul di
// atas sepuluh paket, sama dengan Ambil dari bank.
const status = ref('semua')
const kata = ref('')

const adaStatus = computed(() => perStatus(props.daftar).filter((satu) => satu.jumlah > 0))
const pilihanStatus = computed(() => adaStatus.value.map((satu) => [satu.kunci, satu.nama]))
const jumlahStatus = computed(() => Object.fromEntries(adaStatus.value.map((satu) => [satu.kunci, satu.jumlah])))
const tampil = computed(() => saringDaftarPaket(props.daftar, status.value, kata.value))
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

        <template v-else>
            <div v-if="adaStatus.length > 1 || daftar.length > 10" class="mb-4 space-y-3">
                <SaringKeadaan
                    v-if="adaStatus.length > 1"
                    v-model="status"
                    :daftar="pilihanStatus"
                    :ringkasan="jumlahStatus"
                    label="Status paket"
                />
                <input
                    v-if="daftar.length > 10"
                    v-model="kata"
                    type="search"
                    class="isian sm:max-w-sm"
                    placeholder="Cari paket, mapel, atau kelas"
                    aria-label="Cari paket"
                >
            </div>

            <Kosong v-if="tampil.length === 0" judul="Tidak ada paket yang cocok" ikon="paket" />

            <ul v-else class="daftar">
                <li v-for="paket in tampil" :key="paket.id" class="p-4 sm:flex sm:items-center sm:gap-4">
                    <div class="min-w-0 grow">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-base font-semibold">{{ paket.nama }}</p>
                            <Lencana v-if="paket.dikembalikan" warna="merah">Dikembalikan</Lencana>
                            <Lencana v-if="disetujui(paket)" warna="hijau" centang>Disetujui</Lencana>
                            <Lencana v-if="paket.terlambat" warna="merah">Terlambat</Lencana>
                        </div>
                        <p class="meta mt-1">
                            <span v-for="isi in [paket.mapel, paket.kelas, paket.durasi_menit ? paket.durasi_menit + ' menit' : null].filter(Boolean)" :key="isi">
                                {{ isi }}
                            </span>
                        </p>
                        <div class="mt-2 flex items-center gap-3 text-base tabular-nums">
                            <BatangSoal v-if="paket.target" :jumlah="paket.jumlah_soal" :target="paket.target" class="w-32" />
                            <span class="text-slate-600">
                                {{ paket.target ? paket.jumlah_soal + ' dari ' + paket.target : paket.jumlah_soal }} soal
                            </span>
                        </div>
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
        </template>
    </Utama>
</template>
