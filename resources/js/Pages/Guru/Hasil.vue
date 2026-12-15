<script setup>
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import { Link, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import KartuRilis from '../../Komponen/KartuRilis.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import KotakFilter from '../../Komponen/KotakFilter.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { sebutUjian } from '../../sebutan.js'

const props = defineProps({
    paket: { type: Array, required: true },
})

// Kartu Rilis nilai ke siswa, 8 Desember 2026. Periksa membuka tab Analisis
// soal di rekap paket itu.
const rilisDibuka = ref(null)
const mengirim = ref(false)

function rilis() {
    const satu = rilisDibuka.value
    mengirim.value = true
    router.post('/guru/hasil/' + satu.id + '/rilis', {}, {
        preserveScroll: true,
        onFinish: () => {
            mengirim.value = false
            rilisDibuka.value = null
        },
    })
}

function periksa() {
    const satu = rilisDibuka.value
    rilisDibuka.value = null
    router.visit('/guru/hasil/' + satu.id + '/rekap?tab=butir')
}

// Satu keadaan per paket, urutan sama dengan lencananya. Dipakai penyaring
// Status, disamakan dengan halaman operator 8 Desember 2026.
const KEADAAN = [
    ['koreksi', 'Perlu koreksi'],
    ['siap', 'Siap dirilis'],
    ['berlangsung', 'Masih berlangsung'],
    ['dirilis', 'Sudah dirilis'],
    ['segel', 'Disegel'],
]

function keadaan(satu) {
    if (satu.tersegel) return 'segel'
    if (satu.dirilis) return 'dirilis'
    if (satu.belum_selesai) return 'berlangsung'
    if (satu.esai_belum_dikoreksi > 0) return 'koreksi'
    if (satu.rilis) return 'siap'

    return 'lain'
}

const status = ref('semua')
const jenis = ref('semua')
const cari = ref('')

const keadaanAda = computed(() => KEADAAN
    .map(([kunci, nama]) => ({ kunci, nama, jumlah: props.paket.filter((satu) => keadaan(satu) === kunci).length }))
    .filter((satu) => satu.jumlah > 0))
const jenisAda = computed(() => [...new Set(props.paket.map((satu) => satu.jenis_ujian))])
const adaSaringan = computed(() => status.value !== 'semua' || jenis.value !== 'semua')

function aturUlang() {
    status.value = 'semua'
    jenis.value = 'semua'
}

const tampil = computed(() => {
    const kata = cari.value.trim().toLowerCase()

    return props.paket.filter((satu) => (status.value === 'semua' || keadaan(satu) === status.value)
        && (jenis.value === 'semua' || satu.jenis_ujian === jenis.value)
        && (kata === '' || [satu.nama, satu.mapel].some((isi) => isi.toLowerCase().includes(kata))))
})

const bisaKoreksi = (satu) => satu.jumlah_esai > 0 && ! satu.jawaban_dibuang && ! satu.belum_selesai
</script>

<template>
    <Utama judul="Hasil ujian" lebar="max-w-none">
        <Kosong v-if="paket.length === 0" judul="Belum ada hasil" ikon="hasil" />

        <template v-else>
            <KotakFilter judul="Filter hasil" :aktif="adaSaringan" @atur-ulang="aturUlang">
                <div class="grid gap-x-4 gap-y-3 @xl:grid-cols-2">
                    <div class="min-w-0">
                        <label for="saring-status" class="label-kecil flex min-h-11 items-center">Status</label>
                        <select id="saring-status" v-model="status" class="isian mt-2">
                            <option value="semua">Semua status ({{ paket.length }})</option>
                            <option v-for="satu in keadaanAda" :key="satu.kunci" :value="satu.kunci">{{ satu.nama }} ({{ satu.jumlah }})</option>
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

            <KotakDaftar class="mt-4" judul="Paket saya" :jumlah="paket.length" satuan="paket" :tampil="tampil.length">
                <template #alat>
                    <input
                        v-model="cari"
                        type="search"
                        class="isian basis-full @2xl:w-64 @2xl:basis-auto"
                        placeholder="Cari paket atau mapel"
                        aria-label="Cari paket atau mapel"
                    >
                </template>

                <p v-if="tampil.length === 0" class="px-4 py-6 text-base text-slate-600 sm:px-5">
                    Tidak ada paket yang cocok.
                </p>

                <!-- Satu baris per paket. Di wadah sempit isinya bertumpuk, mulai
                     wadah 62rem tombolnya pindah ke kanan. -->
                <DaftarGerak tag="ul" v-else class="divide-y divide-slate-100">
                    <li v-for="satu in tampil" :key="satu.id" class="px-4 py-4 sm:px-5 @min-[62rem]:flex @min-[62rem]:items-center @min-[62rem]:gap-4">
                        <div class="min-w-0 grow">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-base font-semibold">{{ satu.nama }}</p>
                                <!-- Rekap memuat semua soal beserta kuncinya, jadi ikut
                                     disegel sampai ujiannya mulai. -->
                                <Lencana v-if="satu.tersegel">Disegel sampai ujian dimulai</Lencana>
                                <Lencana v-else-if="satu.dirilis" warna="hijau">Nilai sudah dirilis</Lencana>
                                <Lencana v-else-if="satu.belum_selesai">Ujian masih berlangsung</Lencana>
                                <Lencana v-else-if="satu.esai_belum_dikoreksi > 0" warna="kuning">
                                    {{ satu.esai_belum_dikoreksi }} esai menunggu koreksi
                                </Lencana>
                                <template v-else-if="satu.rilis">
                                    <Lencana warna="biru">Siap dirilis</Lencana>
                                    <Lencana v-if="satu.rilis.perlu_diperiksa > 0" warna="merah">
                                        {{ satu.rilis.perlu_diperiksa }} soal mungkin salah kunci
                                    </Lencana>
                                </template>
                            </div>
                            <p class="meta mt-1">
                                <span>{{ satu.mapel }}</span>
                                <span>{{ sebutUjian(satu.jenis_ujian) }}</span>
                                <span class="tabular-nums">{{ satu.sudah_mengumpulkan }} dari {{ satu.jumlah_peserta }} sudah mengumpulkan</span>
                            </p>
                            <!-- Esai baru dinilai sesudah semua ruangnya ditutup,
                                 keputusan pemilik produk 11 Oktober 2026. -->
                            <p v-if="! satu.tersegel && satu.belum_selesai" class="mt-1 text-sm text-slate-600">
                                {{ satu.belum_selesai }}
                            </p>
                        </div>

                        <div v-if="! satu.tersegel" class="mt-3 flex flex-wrap gap-2 @min-[62rem]:mt-0 @min-[62rem]:shrink-0">
                            <Link
                                v-if="bisaKoreksi(satu)"
                                :href="'/guru/hasil/' + satu.id + '/koreksi'"
                                class="tombol tombol-kecil"
                                :class="satu.esai_belum_dikoreksi > 0 ? 'tombol-utama' : 'tombol-sekunder'"
                            >
                                Koreksi esai
                            </Link>
                            <Link :href="'/guru/hasil/' + satu.id + '/rekap'" class="tombol tombol-sekunder tombol-kecil">
                                Rekap nilai
                            </Link>
                            <!-- Hanya kalau server menyebut siap, yaitu ujian selesai dan
                                 esai beres. Tetap ada selama masih ada siswa yang
                                 mengumpulkan tapi belum dirilis, misalnya susulan. -->
                            <button v-if="satu.rilis" type="button" class="tombol tombol-utama tombol-kecil" @click="rilisDibuka = satu">
                                Rilis nilai
                            </button>
                        </div>
                    </li>
                </DaftarGerak>
            </KotakDaftar>
        </template>

        <KartuRilis
            v-if="rilisDibuka"
            :nama="rilisDibuka.nama"
            :info="rilisDibuka.rilis"
            :rekap="'/guru/hasil/' + rilisDibuka.id + '/rekap'"
            :mengirim="mengirim"
            @rilis="rilis"
            @periksa="periksa"
            @tutup="rilisDibuka = null"
        />
    </Utama>
</template>
