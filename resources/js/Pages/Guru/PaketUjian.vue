<script setup>
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import { Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import BatangSoal from '../../Komponen/BatangSoal.vue'
import Ikon from '../../Komponen/Ikon.vue'
import JalurStatus from '../../Komponen/JalurStatus.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import KotakFilter from '../../Komponen/KotakFilter.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { disetujui, perStatus, saringDaftarPaket } from '../../beranda.js'
import { sebutUjian } from '../../sebutan.js'

const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    daftar: { type: Array, required: true },
})

// Kotak Filter dan kotak daftar disamakan dengan halaman operator, permintaan
// pemilik produk 8 Desember 2026. Status berupa pilihan berangka, menggantikan
// tombol status 19 November 2026. Hanya status yang ada paketnya.
const status = ref('semua')
const jenis = ref('semua')
const kata = ref('')

const adaStatus = computed(() => perStatus(props.daftar).filter((satu) => satu.jumlah > 0))
const jenisAda = computed(() => [...new Set(props.daftar.map((paket) => paket.jenis_ujian))])
const adaSaringan = computed(() => status.value !== 'semua' || jenis.value !== 'semua')

function aturUlang() {
    status.value = 'semua'
    jenis.value = 'semua'
}

const tampil = computed(() => saringDaftarPaket(props.daftar, status.value, kata.value)
    .filter((paket) => jenis.value === 'semua' || paket.jenis_ujian === jenis.value))

// Ulangan harian yang sudah dijadwalkan disegel sampai jam ulangan, jadi
// rumahnya halaman Jadwal yang tanpa soal.
function tujuan(paket) {
    if (paket.jenis_ujian === 'UH' && paket.status !== 'draf') {
        return { alamat: '/guru/paket/' + paket.id + '/jadwal', kata: 'Jadwal', utama: false }
    }

    return { alamat: '/guru/paket/' + paket.id, kata: paket.status === 'draf' ? 'Lanjutkan' : 'Lihat', utama: paket.status === 'draf' }
}
</script>

<template>
    <Utama
        judul="Paket ujian"
        :keterangan="tahunAjaran ? tahunAjaran.nama + ' semester ' + tahunAjaran.semester : ''"
        lebar="max-w-none"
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
            <KotakFilter judul="Filter paket" :aktif="adaSaringan" @atur-ulang="aturUlang">
                <div class="grid gap-x-4 gap-y-3 @xl:grid-cols-2">
                    <div class="min-w-0">
                        <label for="saring-status" class="label-kecil flex min-h-11 items-center">Status</label>
                        <select id="saring-status" v-model="status" class="isian mt-2">
                            <option value="semua">Semua status ({{ daftar.length }})</option>
                            <option v-for="satu in adaStatus" :key="satu.kunci" :value="satu.kunci">{{ satu.nama }} ({{ satu.jumlah }})</option>
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label for="saring-jenis" class="label-kecil flex min-h-11 items-center">Jenis ujian</label>
                        <select id="saring-jenis" v-model="jenis" class="isian mt-2">
                            <option value="semua">Semua jenis</option>
                            <option v-for="satu in jenisAda" :key="satu" :value="satu">{{ sebutUjian(satu) }}</option>
                        </select>
                    </div>
                </div>
            </KotakFilter>

            <KotakDaftar class="mt-4" judul="Paket saya" :jumlah="daftar.length" satuan="paket" :tampil="tampil.length">
                <template #alat>
                    <input
                        v-model="kata"
                        type="search"
                        class="isian basis-full @2xl:w-64 @2xl:basis-auto"
                        placeholder="Cari paket, mapel, atau kelas"
                        aria-label="Cari paket"
                    >
                </template>

                <p v-if="tampil.length === 0" class="px-4 py-6 text-base text-slate-600 sm:px-5">
                    Tidak ada paket yang cocok.
                </p>

                <!-- Wadah sempit memakai daftar kartu, sama dengan halaman
                     operator. Chrome lama tanpa container query selalu
                     mendapat daftar ini. -->
                <template v-else>
                    <DaftarGerak tag="ul" class="divide-y divide-slate-100 @min-[62rem]:hidden">
                        <li v-for="paket in tampil" :key="paket.id" class="px-4 py-4 sm:px-5">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-base font-semibold">{{ paket.nama }}</p>
                                <Lencana v-if="paket.dikembalikan" warna="merah">Dikembalikan</Lencana>
                                <Lencana v-if="disetujui(paket)" warna="hijau" centang>Disetujui</Lencana>
                                <Lencana v-if="paket.terlambat" warna="kuning">Terlambat</Lencana>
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
                            <Link
                                :href="tujuan(paket).alamat"
                                class="tombol tombol-kecil mt-3"
                                :class="tujuan(paket).utama ? 'tombol-utama' : 'tombol-sekunder'"
                            >
                                {{ tujuan(paket).kata }}
                            </Link>
                        </li>
                    </DaftarGerak>

                    <table class="hidden w-full border-collapse text-left text-base @min-[62rem]:table">
                        <thead>
                            <tr class="kepala-tabel">
                                <th class="w-12">No</th>
                                <th class="min-w-56">Paket</th>
                                <th>Mapel dan kelas</th>
                                <th>Soal</th>
                                <th>Tahap</th>
                                <th class="w-px"><span class="sr-only">Tindakan</span></th>
                            </tr>
                        </thead>
                        <DaftarGerak tag="tbody" class="divide-y divide-slate-100">
                            <tr
                                v-for="(paket, urut) in tampil"
                                :key="paket.id"
                                class="align-middle [&>td]:px-3 [&>td]:py-3 [&>td:first-child]:pl-5 [&>td:last-child]:pr-5"
                            >
                                <td class="tabular-nums text-slate-600">{{ urut + 1 }}</td>
                                <td>
                                    <p class="font-semibold">{{ paket.nama }}</p>
                                    <div
                                        v-if="paket.dikembalikan || disetujui(paket) || paket.terlambat"
                                        class="mt-1 flex flex-wrap gap-1"
                                    >
                                        <Lencana v-if="paket.dikembalikan" warna="merah">Dikembalikan</Lencana>
                                        <Lencana v-if="disetujui(paket)" warna="hijau" centang>Disetujui</Lencana>
                                        <Lencana v-if="paket.terlambat" warna="kuning">Terlambat</Lencana>
                                    </div>
                                </td>
                                <td>
                                    {{ paket.mapel }}
                                    <span class="block text-sm text-slate-500">
                                        {{ [paket.kelas, paket.durasi_menit ? paket.durasi_menit + ' menit' : null].filter(Boolean).join(' · ') }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap tabular-nums">
                                    <div class="flex items-center gap-2">
                                        <BatangSoal v-if="paket.target" :jumlah="paket.jumlah_soal" :target="paket.target" class="w-14" />
                                        {{ paket.target ? paket.jumlah_soal + '/' + paket.target : paket.jumlah_soal }}
                                    </div>
                                </td>
                                <td>
                                    <JalurStatus :status="paket.status" :ulangan="paket.jenis_ujian === 'UH'" />
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    <Link
                                        :href="tujuan(paket).alamat"
                                        class="tombol tombol-kecil"
                                        :class="tujuan(paket).utama ? 'tombol-utama' : 'tombol-sekunder'"
                                    >
                                        {{ tujuan(paket).kata }}
                                    </Link>
                                </td>
                            </tr>
                        </DaftarGerak>
                    </table>
                </template>
            </KotakDaftar>
        </template>
    </Utama>
</template>
