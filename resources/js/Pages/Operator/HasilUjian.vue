<script setup>
import { Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

// Hasil ujian operator per jenjang, keputusan pemilik produk 3 Desember 2026.
// Satu jenjang tampil sekali lewat tombol X, XI, XII seperti Jadwal ujian.
// Paket yang belum lengkap ditulis duluan supaya operator tahu guru mana yang
// perlu ditagih. Berkasnya leger per jenjang, boleh diunduh walau belum lengkap.
const props = defineProps({
    adaTahunAjaran: { type: Boolean, required: true },
    // Tiap jenis { nilai, nama }, namanya sebutan sekolah.
    jenis: { type: Array, required: true },
    dipilih: { type: String, default: null },
    // Tiap paket { id, nama, mapel, tingkat, jenjang, guru, siswa, dikumpulkan,
    // belum_dijadwalkan, esai_belum, dirilis, keadaan, keadaan_teks }.
    paket: { type: Array, required: true },
    // Tiap jenjang { tingkat, nama, kelas, siswa }, urut dari yang terkecil.
    jenjang: { type: Array, required: true },
})

const WARNA = { lengkap: 'hijau', esai: 'kuning', berjalan: 'biru', belum_ujian: 'netral' }

const perJenjang = computed(() => props.jenjang.map((satu) => {
    const milik = props.paket.filter((paket) => paket.jenjang === satu.nama)

    return { ...satu, paket: milik, lengkap: milik.filter((paket) => paket.keadaan === 'lengkap').length }
}))

// Mulai dari jenjang pertama yang masih ada pekerjaannya.
const pilihan = ref((perJenjang.value.find((satu) => satu.lengkap < satu.paket.length) ?? perJenjang.value[0])?.nama)
const aktif = computed(() => perJenjang.value.find((satu) => satu.nama === pilihan.value) ?? perJenjang.value[0])

// Saring per jurusan, permintaan pemilik produk 8 Desember 2026. Tombolnya
// Semua, Umum, tiap jurusan, lalu Agama, sama dengan langkah Mapel untuk di
// Paket baru. Hanya kelompok yang punya paket di jenjang ini.
const kelompokPaket = (satu) => (satu.agama ? 'agama' : satu.jurusan ? 'jurusan:' + satu.jurusan : 'umum')

const pilihanKelompok = computed(() => {
    const ada = new Set(aktif.value?.paket.map(kelompokPaket) ?? [])
    const jurusan = [...ada].filter((satu) => satu.startsWith('jurusan:'))
        .sort((a, b) => a.localeCompare(b, 'id', { numeric: true }))
        .map((satu) => ({ kunci: satu, nama: satu.slice(8) }))

    return [
        ...(ada.has('umum') ? [{ kunci: 'umum', nama: 'Umum' }] : []),
        ...jurusan,
        ...(ada.has('agama') ? [{ kunci: 'agama', nama: 'Agama' }] : []),
    ]
})

const kelompok = ref(null)
const saring = (daftar) => (kelompok.value ? daftar.filter((satu) => kelompokPaket(satu) === kelompok.value) : daftar)

function pilihJenjang(nama) {
    pilihan.value = nama
    kelompok.value = null
}

const perlu = computed(() => saring(aktif.value?.paket.filter((satu) => satu.keadaan !== 'lengkap') ?? []))
const selesai = computed(() => saring(aktif.value?.paket.filter((satu) => satu.keadaan === 'lengkap') ?? []))
const persen = computed(() => (aktif.value?.paket.length ? Math.floor((aktif.value.lengkap / aktif.value.paket.length) * 100) : 0))

// Nama paket hanya ditulis kalau mapelnya punya lebih dari satu paket di
// jenjang ini, misalnya paket untuk sebagian kelas.
const kembar = computed(() => {
    const hitung = {}
    aktif.value?.paket.forEach((satu) => { hitung[satu.mapel] = (hitung[satu.mapel] ?? 0) + 1 })

    return hitung
})

const sebutan = computed(() => props.jenis.find((satu) => satu.nilai === props.dipilih)?.nama ?? '')
const alamatUnduh = (tingkat = null) => '/operator/hasil/unduh?jenis=' + props.dipilih + (tingkat ? '&jenjang=' + tingkat : '')
// Laporan resmi berkop surat, dicetak atau disimpan sebagai PDF lewat browser.
const alamatCetak = (tingkat = null) => alamatUnduh(tingkat).replace('/unduh?', '/cetak?')
const persenKumpul = (satu) => (satu.siswa ? Math.round((satu.dikumpulkan / satu.siswa) * 100) : 0)
</script>

<template>
    <Utama judul="Hasil ujian" lebar="max-w-4xl">
        <template v-if="paket.length" #aksi>
            <a :href="alamatCetak()" target="_blank" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="cetak" kelas="h-5 w-5 shrink-0" />
                <span class="sr-only sm:not-sr-only">Cetak PDF</span>
            </a>
            <!-- Tautan biasa, bukan Link Inertia, karena isinya berkas. -->
            <a :href="alamatUnduh()" class="tombol tombol-utama tombol-kecil">
                <Ikon nama="unduh" kelas="h-5 w-5 shrink-0" />
                Unduh semua jenjang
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

            <!-- Tombol jenjang meniru Jadwal ujian. Angkanya mapel lengkap dari
                 semuanya, dan titik kuning berarti masih ada yang belum. -->
            <div v-if="perJenjang.length > 1" class="mb-4 flex flex-wrap gap-2" role="group" aria-label="Jenjang">
                <button
                    v-for="satu in perJenjang"
                    :key="satu.nama"
                    type="button"
                    class="tombol grow basis-0 px-2 sm:grow-0 sm:basis-auto sm:px-5"
                    :class="aktif.nama === satu.nama ? 'tombol-utama' : 'tombol-sekunder'"
                    :aria-pressed="aktif.nama === satu.nama"
                    @click="pilihJenjang(satu.nama)"
                >
                    <span v-if="satu.lengkap < satu.paket.length" class="size-2 shrink-0 rounded-full bg-amber-500" aria-hidden="true" />
                    <span v-if="satu.nama.startsWith('Kelas ')"><span class="sr-only sm:not-sr-only">Kelas </span>{{ satu.nama.replace('Kelas ', '') }}</span>
                    <span v-else>{{ satu.nama }}</span>
                    <span class="text-sm font-normal tabular-nums opacity-80">{{ satu.lengkap }}/{{ satu.paket.length }}</span>
                    <span v-if="satu.lengkap < satu.paket.length" class="sr-only">, belum lengkap</span>
                </button>
            </div>

            <section class="kartu">
                <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-3">
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold">{{ aktif.nama }} · {{ sebutan }}</h2>
                        <p class="meta mt-1">
                            <span v-if="aktif.kelas">{{ aktif.kelas }} kelas</span>
                            <span v-if="aktif.siswa">{{ aktif.siswa }} siswa</span>
                            <span>{{ aktif.paket.length }} mapel</span>
                        </p>
                    </div>
                    <div v-if="aktif.tingkat" class="flex flex-wrap gap-2">
                        <a :href="alamatCetak(aktif.tingkat)" target="_blank" class="tombol tombol-sekunder tombol-kecil">
                            <Ikon nama="cetak" kelas="h-5 w-5 shrink-0" />
                            Cetak {{ aktif.nama }}
                        </a>
                        <a :href="alamatUnduh(aktif.tingkat)" class="tombol tombol-sekunder tombol-kecil">
                            <Ikon nama="unduh" kelas="h-5 w-5 shrink-0" />
                            Unduh {{ aktif.nama }}
                        </a>
                    </div>
                </div>

                <div class="mt-4">
                    <p class="flex items-baseline justify-between gap-3 text-base text-slate-600">
                        <span><span class="angka-besar">{{ aktif.lengkap }}</span> dari {{ aktif.paket.length }} mapel lengkap nilainya</span>
                        <span class="tabular-nums">{{ persen }}%</span>
                    </p>
                    <div
                        class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100"
                        role="progressbar"
                        :aria-valuenow="aktif.lengkap"
                        aria-valuemin="0"
                        :aria-valuemax="aktif.paket.length"
                        aria-label="Mapel lengkap nilainya"
                    >
                        <div class="h-full rounded-full bg-merek-700 transition-[width] duration-500" :style="{ width: persen + '%' }" />
                    </div>
                </div>
            </section>

            <div v-if="pilihanKelompok.length > 1" class="mt-6 flex flex-wrap gap-2" role="group" aria-label="Jurusan">
                <button
                    v-for="satu in [{ kunci: null, nama: 'Semua' }, ...pilihanKelompok]"
                    :key="satu.kunci ?? 'semua'"
                    type="button"
                    class="tombol tombol-kecil px-4"
                    :class="kelompok === satu.kunci ? 'tombol-utama' : 'tombol-sekunder'"
                    :aria-pressed="kelompok === satu.kunci"
                    @click="kelompok = satu.kunci"
                >
                    {{ satu.nama }}
                </button>
            </div>

            <h2 class="mt-6 mb-2 flex items-center gap-2 text-base font-semibold">
                Perlu diselesaikan
                <Lencana v-if="perlu.length" warna="kuning">{{ perlu.length }}</Lencana>
            </h2>

            <ul v-if="perlu.length" class="daftar">
                <li v-for="satu in perlu" :key="satu.id" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5">
                    <div class="min-w-0 grow basis-60">
                        <p class="font-semibold">{{ satu.mapel }}</p>
                        <p v-if="kembar[satu.mapel] > 1" class="text-sm text-slate-600">{{ satu.nama }}</p>
                        <p class="meta mt-0.5">
                            <span>{{ satu.guru ?? 'Tanpa guru' }}</span>
                            <span class="tabular-nums">{{ satu.dikumpulkan }} dari {{ satu.siswa }} mengumpulkan</span>
                            <span v-if="satu.belum_dijadwalkan" class="font-medium text-amber-800">{{ satu.belum_dijadwalkan }} belum dijadwalkan</span>
                        </p>
                        <div class="mt-2 h-1.5 max-w-xs overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                            <div class="h-full rounded-full bg-merek-700" :style="{ width: persenKumpul(satu) + '%' }" />
                        </div>
                    </div>
                    <Lencana :warna="WARNA[satu.keadaan]">{{ satu.keadaan_teks }}</Lencana>
                    <!-- Lembar dan Excel yang sama dengan milik guru, untuk paket ini saja.
                         Paket yang belum diujikan belum punya nilai. -->
                    <div v-if="satu.keadaan !== 'belum_ujian'" class="flex gap-2">
                        <a :href="'/operator/hasil/' + satu.id + '/cetak'" target="_blank" class="tombol tombol-sekunder tombol-kecil" :aria-label="'Cetak ' + satu.mapel">
                            <Ikon nama="cetak" kelas="h-5 w-5 shrink-0" />
                            <span class="sr-only sm:not-sr-only">Cetak</span>
                        </a>
                        <a :href="'/operator/hasil/' + satu.id + '/unduh'" class="tombol tombol-sekunder tombol-kecil" :aria-label="'Unduh ' + satu.mapel">
                            <Ikon nama="unduh" kelas="h-5 w-5 shrink-0" />
                            <span class="sr-only sm:not-sr-only">Unduh</span>
                        </a>
                    </div>
                </li>
            </ul>

            <div v-else class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-base text-emerald-900">
                <Ikon nama="centang" kelas="h-5 w-5 shrink-0" />
                Semua mapel {{ kelompok ? pilihanKelompok.find((satu) => satu.kunci === kelompok)?.nama + ' ' : '' }}{{ aktif.nama }} sudah lengkap.
            </div>

            <template v-if="selesai.length">
                <h2 class="mt-6 mb-2 flex items-center gap-2 text-base font-semibold">
                    Lengkap
                    <Lencana warna="hijau">{{ selesai.length }}</Lencana>
                </h2>

                <ul class="daftar">
                    <li v-for="satu in selesai" :key="satu.id" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5">
                        <div class="min-w-0 grow basis-60">
                            <p class="font-semibold">{{ satu.mapel }}</p>
                            <p v-if="kembar[satu.mapel] > 1" class="text-sm text-slate-600">{{ satu.nama }}</p>
                            <p class="meta mt-0.5">
                                <span>{{ satu.guru ?? 'Tanpa guru' }}</span>
                                <span class="tabular-nums">{{ satu.dikumpulkan }} dari {{ satu.siswa }} mengumpulkan</span>
                                <span>{{ satu.dirilis ? 'Sudah dirilis' : 'Belum dirilis' }}</span>
                            </p>
                        </div>
                        <Lencana warna="hijau">Lengkap</Lencana>
                        <div class="flex gap-2">
                            <a :href="'/operator/hasil/' + satu.id + '/cetak'" target="_blank" class="tombol tombol-sekunder tombol-kecil" :aria-label="'Cetak ' + satu.mapel">
                                <Ikon nama="cetak" kelas="h-5 w-5 shrink-0" />
                                <span class="sr-only sm:not-sr-only">Cetak</span>
                            </a>
                            <a :href="'/operator/hasil/' + satu.id + '/unduh'" class="tombol tombol-sekunder tombol-kecil" :aria-label="'Unduh ' + satu.mapel">
                                <Ikon nama="unduh" kelas="h-5 w-5 shrink-0" />
                                <span class="sr-only sm:not-sr-only">Unduh</span>
                            </a>
                        </div>
                    </li>
                </ul>
            </template>
        </template>
    </Utama>
</template>
