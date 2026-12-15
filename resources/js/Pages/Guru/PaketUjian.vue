<script setup>
import { Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import BatangSoal from '../../Komponen/BatangSoal.vue'
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import Ikon from '../../Komponen/Ikon.vue'
import IsianCari from '../../Komponen/IsianCari.vue'
import JalurStatus from '../../Komponen/JalurStatus.vue'
import KakiHalaman from '../../Komponen/KakiHalaman.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { disetujui, perStatus, saringDaftarPaket } from '../../beranda.js'
import { pakaiHalaman } from '../../halaman.js'
import { sebutUjian } from '../../sebutan.js'

const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    daftar: { type: Array, required: true },
})

// Saringan di dalam kotak daftar sejak 15 Desember 2026, mengikuti Paket soal
// operator. Status berupa pilihan berangka, hanya status yang ada paketnya.
const status = ref('semua')
const jenis = ref('semua')
const kata = ref('')

const adaStatus = computed(() => perStatus(props.daftar).filter((satu) => satu.jumlah > 0))
const jenisAda = computed(() => [...new Set(props.daftar.map((paket) => paket.jenis_ujian))])
const adaSaringan = computed(() => status.value !== 'semua' || jenis.value !== 'semua' || kata.value !== '')

function aturUlang() {
    status.value = 'semua'
    jenis.value = 'semua'
    kata.value = ''
}

const cocok = computed(() => saringDaftarPaket(props.daftar, status.value, kata.value)
    .filter((paket) => jenis.value === 'semua' || paket.jenis_ujian === jenis.value))

const { halaman, per, awal, tampil, jumlahHalaman } = pakaiHalaman(cocok)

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

        <KotakDaftar v-else judul="Paket saya" :jumlah="daftar.length" satuan="paket" :aktif="adaSaringan" @atur-ulang="aturUlang">
            <template #saringan>
                <div class="grid gap-x-4 gap-y-3 @xl:grid-cols-2 @4xl:grid-cols-[2fr_1fr_1fr]">
                    <IsianCari id="cari-paket" v-model="kata" class="@xl:col-span-2 @4xl:col-span-1" placeholder="Paket, mapel, atau kelas" />
                    <div class="min-w-0">
                        <label for="saring-status" class="label-kecil">Status</label>
                        <select id="saring-status" v-model="status" class="isian mt-2">
                            <option value="semua">Semua status ({{ daftar.length }})</option>
                            <option v-for="satu in adaStatus" :key="satu.kunci" :value="satu.kunci">{{ satu.nama }} ({{ satu.jumlah }})</option>
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label for="saring-jenis" class="label-kecil">Jenis ujian</label>
                        <select id="saring-jenis" v-model="jenis" class="isian mt-2">
                            <option value="semua">Semua jenis</option>
                            <option v-for="satu in jenisAda" :key="satu" :value="satu">{{ sebutUjian(satu) }}</option>
                        </select>
                    </div>
                </div>
            </template>

            <p v-if="cocok.length === 0" class="px-4 py-6 text-base text-slate-600 sm:px-5">
                Tidak ada paket yang cocok.
            </p>

            <!-- Wadah sempit memakai daftar kartu, sama dengan halaman
                 operator. Chrome lama tanpa container query selalu
                 mendapat daftar ini. -->
            <template v-else>
                <DaftarGerak tag="ul" class="divide-y divide-slate-100 @min-[62rem]:hidden">
                    <li v-for="paket in tampil" :key="paket.id">
                        <Link :href="tujuan(paket).alamat" class="tekan block px-4 py-3 hover:bg-slate-50 sm:px-5">
                            <span class="flex items-start justify-between gap-3">
                                <span class="min-w-0 text-base font-semibold">{{ paket.nama }}</span>
                                <span class="flex shrink-0 items-center gap-1 text-sm font-medium text-merek-700">
                                    {{ tujuan(paket).kata }}
                                    <Ikon nama="panah" kelas="h-4 w-4" />
                                </span>
                            </span>
                            <span v-if="paket.dikembalikan || disetujui(paket) || paket.terlambat" class="mt-2 flex flex-wrap gap-1.5">
                                <Lencana v-if="paket.dikembalikan" warna="merah">Dikembalikan</Lencana>
                                <Lencana v-if="disetujui(paket)" warna="hijau" centang>Disetujui</Lencana>
                                <Lencana v-if="paket.terlambat" warna="kuning">Terlambat</Lencana>
                            </span>
                            <span class="meta mt-1">
                                <span v-for="isi in [paket.mapel, paket.kelas, paket.durasi_menit ? paket.durasi_menit + ' menit' : null].filter(Boolean)" :key="isi">
                                    {{ isi }}
                                </span>
                            </span>
                            <span class="mt-2 flex items-center gap-3 text-base tabular-nums">
                                <BatangSoal v-if="paket.target" :jumlah="paket.jumlah_soal" :target="paket.target" class="w-32" />
                                <span class="text-slate-600">
                                    {{ paket.target ? paket.jumlah_soal + ' dari ' + paket.target : paket.jumlah_soal }} soal
                                </span>
                            </span>
                            <JalurStatus :status="paket.status" :ulangan="paket.jenis_ujian === 'UH'" class="mt-2" />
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
                            <td class="tabular-nums text-slate-400">{{ awal + urut + 1 }}</td>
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

                <KakiHalaman v-model:halaman="halaman" v-model:per="per" :awal="awal" :tampil="tampil.length" :jumlah="cocok.length" :jumlah-halaman="jumlahHalaman" satuan="paket" />
            </template>
        </KotakDaftar>
    </Utama>
</template>
