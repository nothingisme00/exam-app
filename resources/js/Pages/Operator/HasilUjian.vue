<script setup>
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import { Link } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import TulisanTetap from '../../Komponen/TulisanTetap.vue'
import Utama from '../../Layouts/Utama.vue'
import { cocokCari } from '../../hadir.js'

// Hasil ujian operator per jenjang, keputusan pemilik produk 3 Desember 2026,
// ditata ulang mengikuti gambar contoh 8 Desember 2026: kartu jenjang
// berjajar, ringkasan empat angka, lalu satu tabel mapel yang bisa disaring
// per jurusan dan per status. Berkasnya leger per jenjang, boleh diunduh walau
// belum lengkap.
const props = defineProps({
    adaTahunAjaran: { type: Boolean, required: true },
    // Tiap jenis { nilai, nama }, namanya sebutan sekolah.
    jenis: { type: Array, required: true },
    dipilih: { type: String, default: null },
    // Tiap paket { id, nama, mapel, jurusan, agama, tingkat, jenjang, guru,
    // rombel, siswa, dikumpulkan, belum_ikut, belum_dijadwalkan, esai_belum,
    // dirilis, keadaan, keadaan_teks }.
    paket: { type: Array, required: true },
    // Tiap jenjang { tingkat, nama, kelas, siswa }, urut dari yang terkecil.
    jenjang: { type: Array, required: true },
})

const WARNA = { lengkap: 'hijau', esai: 'kuning', belum_semua: 'kuning', berjalan: 'biru', belum_ujian: 'netral' }

const perJenjang = computed(() => props.jenjang.map((satu) => {
    const milik = props.paket.filter((paket) => paket.jenjang === satu.nama)

    return { ...satu, paket: milik, lengkap: milik.filter((paket) => paket.keadaan === 'lengkap').length }
}))

// Mulai dari jenjang pertama yang masih ada pekerjaannya.
const pilihan = ref((perJenjang.value.find((satu) => satu.lengkap < satu.paket.length) ?? perJenjang.value[0])?.nama)
const aktif = computed(() => perJenjang.value.find((satu) => satu.nama === pilihan.value) ?? perJenjang.value[0])
const persenJenjang = (satu) => (satu.paket.length ? Math.floor((satu.lengkap / satu.paket.length) * 100) : 0)
const persen = computed(() => (aktif.value ? persenJenjang(aktif.value) : 0))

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
const status = ref('semua')
const cari = ref('')

function pilihJenjang(nama) {
    pilihan.value = nama
    kelompok.value = null
    status.value = 'semua'
    cari.value = ''
}

const namaKelompok = computed(() => pilihanKelompok.value.find((satu) => satu.kunci === kelompok.value)?.nama ?? null)

// Saringan jurusan dan cari lebih dulu, supaya angka di tombol status ikut.
const tersaring = computed(() => (aktif.value?.paket ?? [])
    .filter((satu) => ! kelompok.value || kelompokPaket(satu) === kelompok.value)
    .filter((satu) => cocokCari({ nama: satu.mapel + ' ' + satu.nama + ' ' + (satu.guru ?? '') }, cari.value)))

const belum = computed(() => tersaring.value.filter((satu) => satu.keadaan !== 'lengkap'))
const lengkap = computed(() => tersaring.value.filter((satu) => satu.keadaan === 'lengkap'))

const PILIHAN_STATUS = [['semua', 'Semua'], ['belum', 'Belum lengkap'], ['lengkap', 'Lengkap']]
const jumlahStatus = computed(() => ({ semua: tersaring.value.length, belum: belum.value.length, lengkap: lengkap.value.length }))

// Belum lengkap selalu di atas, masing masing urutan server.
const baris = computed(() => ({
    semua: [...belum.value, ...lengkap.value],
    belum: belum.value,
    lengkap: lengkap.value,
}[status.value]))

// Nama paket hanya ditulis kalau mapelnya punya lebih dari satu paket di
// jenjang ini, misalnya paket untuk sebagian kelas.
const kembar = computed(() => {
    const hitung = {}
    aktif.value?.paket.forEach((satu) => { hitung[satu.mapel] = (hitung[satu.mapel] ?? 0) + 1 })

    return hitung
})

const jenisMapel = (satu) => (satu.agama ? 'Agama' : satu.jurusan ? 'Jurusan ' + satu.jurusan : 'Umum')

function tulisRombel(daftar) {
    if (! daftar.length) {
        return '-'
    }

    return daftar.length > 3 ? daftar.slice(0, 2).join(', ') + ' + ' + (daftar.length - 2) + ' kelas' : daftar.join(', ')
}

const sebutan = computed(() => props.jenis.find((satu) => satu.nilai === props.dipilih)?.nama ?? '')
const alamatUnduh = (tingkat = null) => '/operator/hasil/unduh?jenis=' + props.dipilih + (tingkat ? '&jenjang=' + tingkat : '')
// Laporan resmi berkop surat, dicetak atau disimpan sebagai PDF lewat browser.
const alamatCetak = (tingkat = null) => alamatUnduh(tingkat).replace('/unduh?', '/cetak?')
// Zip satu PDF per mapel dibuat server dan bisa makan puluhan detik, jadi
// diunduh lewat fetch supaya tombolnya bisa menulis Menyiapkan zip dan tidak
// ditekan dua kali. Jenjang tanpa ujian dibalas halaman Hasil ujian, bukan
// zip, jadi alamatnya dibuka biasa supaya pesan kuningnya tampil.
const menyiapkan = ref(false)
const gagalZip = ref(false)

async function unduhZip(tingkat) {
    if (menyiapkan.value) {
        return
    }

    const alamat = '/operator/hasil/unduh-mapel?jenis=' + props.dipilih + '&jenjang=' + tingkat
    menyiapkan.value = true
    gagalZip.value = false

    try {
        const balasan = await fetch(alamat)

        if (! balasan.ok || ! balasan.headers.get('content-type')?.includes('zip')) {
            window.location.href = alamat

            return
        }

        const sebut = balasan.headers.get('content-disposition') ?? ''
        const nama = decodeURIComponent(sebut.match(/filename\*=utf-8''([^;]+)/i)?.[1] ?? sebut.match(/filename="?([^";]+)/i)?.[1] ?? 'Daftar nilai.zip')
        const tautan = document.createElement('a')
        tautan.href = URL.createObjectURL(await balasan.blob())
        tautan.download = nama
        tautan.click()
        setTimeout(() => URL.revokeObjectURL(tautan.href), 1000)
    } catch {
        gagalZip.value = true
    } finally {
        menyiapkan.value = false
    }
}

const persenKumpul = (satu) => (satu.siswa ? Math.floor((satu.dikumpulkan / satu.siswa) * 100) : 0)
</script>

<template>
    <Utama atas-judul="Laporan" judul="Hasil ujian" lebar="max-w-none">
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

        <div v-else class="space-y-6">
            <div v-if="jenis.length > 1" class="grid w-full grid-cols-2 sm:inline-grid sm:w-auto" role="group" aria-label="Jenis ujian">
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

            <!-- Kartu jenjang berjajar, gambar contoh pemilik produk. Hijau
                 kalau semua mapel lengkap, kuning kalau masih ada yang belum. -->
            <div v-if="perJenjang.length > 1" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" role="group" aria-label="Jenjang">
                <button
                    v-for="satu in perJenjang"
                    :key="satu.nama"
                    type="button"
                    class="kartu text-left transition-colors"
                    :class="aktif.nama === satu.nama ? 'border-merek-700 bg-merek-50 ring-1 ring-merek-700' : 'hover:border-slate-300'"
                    :aria-pressed="aktif.nama === satu.nama"
                    @click="pilihJenjang(satu.nama)"
                >
                    <span class="flex items-start justify-between gap-3">
                        <span class="text-lg font-semibold" :class="aktif.nama === satu.nama ? 'text-merek-800' : ''">{{ satu.nama }}</span>
                        <Lencana v-if="satu.lengkap === satu.paket.length" warna="hijau" centang>Lengkap</Lencana>
                        <Lencana v-else warna="kuning">{{ satu.paket.length - satu.lengkap }} belum</Lencana>
                    </span>
                    <span class="mt-2 block text-base text-slate-600">
                        <span class="font-semibold text-slate-900 tabular-nums">{{ satu.lengkap }}</span> / {{ satu.paket.length }} mapel
                    </span>
                    <span class="mt-2 block h-2 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                        <span
                            class="block h-full rounded-full"
                            :class="satu.lengkap === satu.paket.length ? 'bg-emerald-500' : 'bg-merek-700'"
                            :style="{ width: persenJenjang(satu) + '%' }"
                        />
                    </span>
                </button>
            </div>

            <section class="kartu">
                <h2 class="text-xl font-semibold">{{ aktif.nama }}</h2>

                <!-- Dua kelompok berjudul, keputusan pemilik produk 9 Desember
                     2026, supaya hasil per kelas untuk wali kelas tidak tertukar
                     dengan daftar nilai per mapel untuk guru. -->
                <div v-if="aktif.tingkat" class="mt-4 grid gap-3 md:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 p-3">
                        <h3 class="text-sm font-semibold text-slate-600">Untuk wali kelas</h3>
                        <div class="mt-2 grid gap-2 sm:flex sm:flex-wrap">
                            <a :href="alamatCetak(aktif.tingkat)" target="_blank" class="tombol tombol-sekunder tombol-kecil">
                                <Ikon nama="cetak" kelas="h-5 w-5 shrink-0" />
                                Cetak hasil per kelas
                            </a>
                            <a :href="alamatUnduh(aktif.tingkat)" class="tombol tombol-utama tombol-kecil">
                                <Ikon nama="unduh" kelas="h-5 w-5 shrink-0" />
                                Unduh rekap
                            </a>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200 p-3">
                        <h3 class="text-sm font-semibold text-slate-600">Per mata pelajaran</h3>
                        <div class="mt-2 grid gap-2 sm:flex sm:flex-wrap">
                            <!-- Lembarnya sama dengan Cetak di tiap baris mapel. -->
                            <a :href="'/operator/hasil/cetak-mapel?jenis=' + dipilih + '&jenjang=' + aktif.tingkat" target="_blank" class="tombol tombol-sekunder tombol-kecil">
                                <Ikon nama="cetak" kelas="h-5 w-5 shrink-0" />
                                Cetak semua mapel
                            </a>
                            <!-- Satu PDF per mapel dalam zip, dibuat server. -->
                            <button type="button" class="tombol tombol-utama tombol-kecil" :disabled="menyiapkan" @click="unduhZip(aktif.tingkat)">
                                <Ikon nama="unduh" kelas="h-5 w-5 shrink-0" />
                                <TulisanTetap :tulisan="['Unduh zip', 'Menyiapkan zip']" :tampil="menyiapkan ? 'Menyiapkan zip' : 'Unduh zip'" />
                            </button>
                        </div>
                        <p v-if="menyiapkan" class="mt-2 text-sm text-slate-600" role="status">Membuat PDF tiap mapel, bisa sampai satu menit.</p>
                        <p v-else-if="gagalZip" class="mt-2 text-sm text-red-700" role="alert">Zip belum terunduh. Periksa jaringan lalu tekan Unduh zip lagi.</p>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <div v-for="[label, isi] in [['Rombel', aktif.kelas], ['Siswa', aktif.siswa], ['Mata pelajaran', aktif.paket.length]]" :key="label" class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <dt class="text-sm text-slate-600">{{ label }}</dt>
                        <dd class="mt-1 text-3xl font-semibold tabular-nums">{{ isi }}</dd>
                    </div>
                    <div class="rounded-xl border p-4" :class="persen === 100 ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50'">
                        <dt class="text-sm" :class="persen === 100 ? 'text-emerald-800' : 'text-amber-800'">Kelengkapan</dt>
                        <dd class="mt-1 text-3xl font-semibold tabular-nums" :class="persen === 100 ? 'text-emerald-800' : 'text-amber-900'">{{ persen }}%</dd>
                    </div>
                </dl>

                <p class="mt-5 flex flex-wrap items-baseline justify-between gap-x-3 text-base text-slate-600">
                    <span><span class="font-semibold text-slate-900 tabular-nums">{{ aktif.lengkap }} dari {{ aktif.paket.length }}</span> mapel sudah lengkap nilainya</span>
                    <span v-if="persen === 100" class="font-semibold text-emerald-700">Siap dicetak</span>
                    <span v-else class="font-semibold text-amber-800">Belum lengkap</span>
                </p>
                <div
                    class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100"
                    role="progressbar"
                    :aria-valuenow="aktif.lengkap"
                    aria-valuemin="0"
                    :aria-valuemax="aktif.paket.length"
                    aria-label="Mapel lengkap nilainya"
                >
                    <div class="h-full rounded-full transition-[width] duration-500" :class="persen === 100 ? 'bg-emerald-500' : 'bg-merek-700'" :style="{ width: persen + '%' }" />
                </div>
            </section>

            <section class="kartu p-0">
                <div class="space-y-4 border-b border-slate-200 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-lg font-semibold">Daftar mata pelajaran</h2>
                        <label for="cari-hasil" class="sr-only">Cari mapel atau guru</label>
                        <input id="cari-hasil" v-model="cari" type="search" class="isian w-full sm:max-w-xs" placeholder="Cari mapel atau guru">
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div v-if="pilihanKelompok.length > 1" class="flex flex-wrap gap-2" role="group" aria-label="Jurusan">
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

                        <div class="segmen" role="group" aria-label="Status">
                            <button
                                v-for="[kunci, nama] in PILIHAN_STATUS"
                                :key="kunci"
                                type="button"
                                class="segmen-butir"
                                :class="{ 'segmen-pilih': status === kunci }"
                                :aria-pressed="status === kunci"
                                @click="status = kunci"
                            >
                                {{ nama }}
                                <span class="text-sm font-normal tabular-nums opacity-80">{{ jumlahStatus[kunci] }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 p-5">
                    <div v-if="tersaring.length && ! belum.length" class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-base text-emerald-900">
                        <Ikon nama="centang" kelas="h-5 w-5 shrink-0" />
                        Semua mapel {{ namaKelompok ? namaKelompok + ' ' : '' }}{{ aktif.nama }} sudah lengkap.
                    </div>
                    <div v-else-if="belum.length" class="flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900">
                        <Ikon nama="peringatan" kelas="h-5 w-5 shrink-0" />
                        {{ belum.length }} mapel {{ namaKelompok ? namaKelompok + ' ' : '' }}belum lengkap.
                    </div>

                    <p v-if="! baris.length" class="text-base text-slate-600">Tidak ada mapel yang cocok.</p>

                    <!-- Tabel ditumpuk jadi kartu menurut lebar wadahnya, pola tabel Guru. -->
                    <div v-else class="wadah-tabel @container">
                        <table class="tabel-hp tabel-hp-sedang w-full border-collapse text-left text-base">
                            <thead>
                                <tr class="kepala-tabel">
                                    <th class="min-w-44">Mata pelajaran</th>
                                    <th>Guru</th>
                                    <th>Rombel</th>
                                    <th>Mengumpulkan</th>
                                    <th>Status</th>
                                    <th class="w-px"><span class="sr-only">Tindakan</span></th>
                                </tr>
                            </thead>
                            <DaftarGerak tag="tbody" class="divide-y divide-slate-100">
                                <tr
                                    v-for="satu in baris"
                                    :key="satu.id"
                                    class="align-middle [&>td]:px-3 [&>td]:py-3 [&>td:first-child]:pl-5 [&>td:last-child]:pr-5"
                                >
                                    <td>
                                        <p class="font-semibold">{{ satu.mapel }}</p>
                                        <p class="text-sm text-slate-600">{{ jenisMapel(satu) }}</p>
                                        <p v-if="kembar[satu.mapel] > 1" class="text-sm text-slate-600">{{ satu.nama }}</p>
                                    </td>
                                    <td data-label="Guru">{{ satu.guru ?? 'Tanpa guru' }}</td>
                                    <td data-label="Rombel" :title="satu.rombel.join(', ')">{{ tulisRombel(satu.rombel) }}</td>
                                    <td data-label="Mengumpulkan">
                                        <span class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                            <span class="h-2 w-24 shrink-0 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                                <span
                                                    class="block h-full rounded-full"
                                                    :class="satu.belum_ikut ? 'bg-amber-500' : 'bg-emerald-500'"
                                                    :style="{ width: persenKumpul(satu) + '%' }"
                                                />
                                            </span>
                                            <span class="whitespace-nowrap tabular-nums">{{ satu.dikumpulkan }} dari {{ satu.siswa }}</span>
                                        </span>
                                        <span v-if="satu.belum_ikut && satu.keadaan !== 'belum_semua' && satu.keadaan !== 'belum_ujian'" class="mt-1 block text-sm font-medium text-amber-800">
                                            {{ satu.belum_ikut }} belum ujian
                                        </span>
                                    </td>
                                    <td data-label="Status">
                                        <Lencana :warna="WARNA[satu.keadaan]" :centang="satu.keadaan === 'lengkap'">{{ satu.keadaan_teks }}</Lencana>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <!-- Lembar dan Excel yang sama dengan milik guru, untuk
                                             paket ini saja. Paket yang belum diujikan belum punya nilai. -->
                                        <span v-if="satu.keadaan !== 'belum_ujian'" class="flex gap-2">
                                            <a
                                                :href="'/operator/hasil/' + satu.id + '/cetak'"
                                                target="_blank"
                                                class="tombol tombol-sekunder tombol-kecil px-3"
                                                :aria-label="'Cetak ' + satu.mapel"
                                                :title="'Cetak ' + satu.mapel"
                                            >
                                                <Ikon nama="cetak" kelas="h-5 w-5 shrink-0" />
                                            </a>
                                            <a
                                                :href="'/operator/hasil/' + satu.id + '/unduh'"
                                                class="tombol tombol-sekunder tombol-kecil px-3"
                                                :aria-label="'Unduh ' + satu.mapel"
                                                :title="'Unduh ' + satu.mapel"
                                            >
                                                <Ikon nama="unduh" kelas="h-5 w-5 shrink-0" />
                                            </a>
                                        </span>
                                    </td>
                                </tr>
                            </DaftarGerak>
                        </table>
                    </div>
                </div>

                <p class="flex flex-wrap justify-between gap-2 border-t border-slate-200 px-5 py-3 text-sm text-slate-600">
                    <span>Menampilkan {{ baris.length }} mapel{{ namaKelompok ? ' kelompok ' + namaKelompok : '' }}</span>
                    <span>{{ aktif.nama }}</span>
                </p>
            </section>
        </div>
    </Utama>
</template>
