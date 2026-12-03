<script setup>
import { Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

// Hasil ujian operator, keputusan pemilik produk 3 Desember 2026. Satu tombol
// mengunduh nilai seluruh sekolah satu jenis ujian, satu lembar Excel per
// paket, dan daftarnya menyebut paket mana yang belum lengkap beserta gurunya.
// Berkasnya tetap boleh diunduh sebelum semuanya lengkap.
const props = defineProps({
    adaTahunAjaran: { type: Boolean, required: true },
    // Tiap jenis { nilai, nama }, namanya sebutan sekolah.
    jenis: { type: Array, required: true },
    dipilih: { type: String, default: null },
    // Tiap paket { id, nama, mapel, tingkat, jenjang, guru, siswa, dikumpulkan,
    // belum_dijadwalkan, esai_belum, dirilis, keadaan, keadaan_teks }.
    paket: { type: Array, required: true },
})

const WARNA = { lengkap: 'hijau', esai: 'kuning', berjalan: 'netral', belum_ujian: 'netral' }

const jenjang = ref('semua')

// Server sudah mengurutkan paket menurut jenjang, jadi pilihannya ikut urut.
const jenjangAda = computed(() => [...new Map(props.paket.filter((satu) => satu.tingkat).map((satu) => [satu.tingkat, satu.jenjang]))])

const tampil = computed(() => props.paket.filter((satu) => jenjang.value === 'semua' || satu.tingkat === jenjang.value))
const lengkap = computed(() => tampil.value.filter((satu) => satu.keadaan === 'lengkap').length)
const persen = computed(() => (tampil.value.length ? Math.floor((lengkap.value / tampil.value.length) * 100) : 0))

const sebutan = computed(() => props.jenis.find((satu) => satu.nilai === props.dipilih)?.nama ?? '')
const namaJenjang = computed(() => jenjangAda.value.find(([tingkat]) => tingkat === jenjang.value)?.[1])

// Jenjang yang dipilih ikut menyaring berkasnya.
const alamatUnduh = computed(() => '/operator/hasil/unduh?jenis=' + props.dipilih + (jenjang.value === 'semua' ? '' : '&jenjang=' + jenjang.value))
const tulisanUnduh = computed(() => ['Unduh nilai', sebutan.value, namaJenjang.value].filter(Boolean).join(' '))
</script>

<template>
    <Utama judul="Hasil ujian" lebar="max-w-4xl">
        <template v-if="paket.length" #aksi>
            <!-- Tautan biasa, bukan Link Inertia, karena isinya berkas. -->
            <a :href="alamatUnduh" class="tombol tombol-utama tombol-kecil">
                <Ikon nama="unduh" kelas="h-5 w-5 shrink-0" />
                {{ tulisanUnduh }}
            </a>
        </template>

        <Kosong v-if="! adaTahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <Kosong v-else-if="! paket.length" judul="Belum ada ujian yang disetujui" ikon="hasil">
            <template #aksi>
                <Link href="/operator/paket" class="tombol tombol-sekunder">Buka paket ujian</Link>
            </template>
        </Kosong>

        <template v-else>
            <div v-if="jenis.length > 1" class="mb-4 grid w-full grid-cols-2 sm:inline-grid sm:w-auto" role="group" aria-label="Jenis ujian">
                <Link
                    v-for="satu in jenis"
                    :key="satu.nilai"
                    :href="'/operator/hasil?jenis=' + satu.nilai"
                    preserve-scroll
                    class="tombol tombol-kecil rounded-none px-3 first:rounded-l-tombol last:rounded-r-tombol not-first:-ml-px sm:min-w-36"
                    :class="dipilih === satu.nilai ? 'tombol-utama border border-merek-700' : 'tombol-sekunder'"
                    :aria-current="dipilih === satu.nilai ? 'page' : undefined"
                >
                    {{ satu.nama }}
                </Link>
            </div>

            <div class="kartu sm:flex sm:items-center sm:gap-6">
                <p class="shrink-0 text-base">
                    <span class="angka-besar">{{ lengkap }}</span>
                    <span class="text-slate-600"> dari {{ tampil.length }} paket lengkap nilainya</span>
                </p>
                <div class="mt-3 flex grow items-center gap-3 sm:mt-0">
                    <div
                        class="h-2.5 grow overflow-hidden rounded-full bg-slate-100"
                        role="progressbar"
                        :aria-valuenow="lengkap"
                        aria-valuemin="0"
                        :aria-valuemax="tampil.length"
                        aria-label="Paket lengkap nilainya"
                    >
                        <div class="h-full rounded-full bg-merek-700 transition-[width] duration-500" :style="{ width: persen + '%' }" />
                    </div>
                    <span class="w-12 shrink-0 text-right text-base tabular-nums text-slate-600">{{ persen }}%</span>
                </div>
            </div>

            <select v-if="jenjangAda.length > 1" v-model="jenjang" class="isian mt-4 sm:w-48" aria-label="Jenjang">
                <option value="semua">Semua jenjang</option>
                <option v-for="[tingkat, nama] in jenjangAda" :key="tingkat" :value="tingkat">{{ nama }}</option>
            </select>

            <ul class="daftar mt-4">
                <li v-for="satu in tampil" :key="satu.id" class="flex flex-wrap items-center gap-x-3 gap-y-2 px-5 py-3">
                    <div class="min-w-0 grow">
                        <p class="font-medium">{{ satu.nama }}</p>
                        <p class="meta text-base text-slate-600">
                            <span>{{ satu.guru ?? 'Tanpa guru' }}</span>
                            <span>{{ satu.dikumpulkan }} dari {{ satu.siswa }} siswa mengumpulkan</span>
                            <span v-if="satu.belum_dijadwalkan" class="text-amber-800">{{ satu.belum_dijadwalkan }} siswa belum dijadwalkan</span>
                        </p>
                    </div>
                    <Lencana :warna="WARNA[satu.keadaan]">{{ satu.keadaan_teks }}</Lencana>
                </li>
                <li v-if="! tampil.length" class="px-5 py-3 text-base text-slate-600">Belum ada paket di jenjang ini.</li>
            </ul>
        </template>
    </Utama>
</template>
