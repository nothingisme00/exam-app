<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import { pilihanMapel, saring } from '../../guru.js'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import BulatanNama from '../../Komponen/BulatanNama.vue'
import Utama from '../../Layouts/Utama.vue'

// Tabel guru, permintaan pemilik produk 12 November 2026. Hanya guru, karena
// akun operator diurus superadmin sesuai PRD bagian 3. Mapel dan wali kelas
// dibaca server dari tahun ajaran aktif.
const props = defineProps({
    daftar: { type: Array, required: true },
    sandi: { type: Object, default: null },
})

const terbuka = ref(false)

// Username dan kata sandi guru dibuat sistem, jadi cukup namanya.
const isian = useForm({ nama: '' })

function tutup() {
    terbuka.value = false
    isian.reset()
    isian.clearErrors()
}

function simpan() {
    isian.post('/operator/staf', { onSuccess: tutup })
}

const cari = ref('')
const wali = ref('semua')
const mapel = ref('semua')
const status = ref('semua')

const mapelAda = computed(() => pilihanMapel(props.daftar))
const baris = computed(() => saring(props.daftar, { wali: wali.value, mapel: mapel.value, status: status.value, cari: cari.value }))

// Kata sandi baru diambil dari server saat ikon mata diketuk, jadi tidak ikut
// terkirim waktu halaman dibuka. Yang sudah pernah diambil diingat di layar.
// Ikon baru berganti sesudah kata sandinya tiba. Dulu ikon langsung berganti
// selagi menunggu, guru mengetuk lagi, dan ketukan kedua justru menutupnya.
const terlihat = ref(null)
const memuat = ref(null)
const sandiDiketahui = ref({})

watch(() => props.sandi, (isi) => {
    if (isi) {
        sandiDiketahui.value[isi.id] = isi.kata_sandi
    }
}, { immediate: true })

function lihatSandi(guru) {
    if (terlihat.value === guru.id) {
        terlihat.value = null

        return
    }

    if (guru.id in sandiDiketahui.value) {
        terlihat.value = guru.id

        return
    }

    memuat.value = guru.id
    router.reload({
        only: ['sandi'],
        data: { lihat: guru.id },
        preserveState: true,
        preserveScroll: true,
        replace: true,
        showProgress: false,
        onSuccess: () => {
            terlihat.value = guru.id
        },
        onFinish: () => {
            memuat.value = null
        },
    })
}

const adaSaringan = computed(() => [wali.value, mapel.value, status.value].some((nilai) => nilai !== 'semua'))

function aturUlang() {
    wali.value = 'semua'
    mapel.value = 'semua'
    status.value = 'semua'
}
</script>

<template>
    <!-- Disamakan dengan halaman Siswa, permintaan pemilik produk 8 Desember
         2026: kotak Filter guru lalu kotak tabel, bulatan huruf awal, dan
         daftar kartu di wadah sempit. -->
    <Utama judul="Data guru" atas-judul="Data master" lebar="max-w-none">
        <template #aksi>
            <Link href="/operator/staf/impor" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="unggah" kelas="h-5 w-5" />
                Impor dari Excel
            </Link>
            <button type="button" class="tombol tombol-utama tombol-kecil" @click="terbuka = true">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Tambah guru
            </button>
        </template>

        <form v-if="terbuka" class="kartu mb-4" @submit.prevent="simpan">
            <h2 class="text-lg font-semibold">Guru baru</h2>

            <div class="mt-5">
                <Isian v-model="isian.nama" label="Nama lengkap" :kesalahan="isian.errors.nama" />
            </div>

            <div class="mt-6 flex flex-col-reverse gap-2 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
                <button type="button" class="tombol tombol-sekunder" @click="tutup">Batal</button>
                <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                    Simpan akun
                </button>
            </div>
        </form>

        <Kosong v-if="daftar.length === 0" judul="Belum ada guru" ikon="guru">
            <template #aksi>
                <Link href="/operator/staf/impor" class="tombol tombol-utama">Impor guru dari Excel</Link>
            </template>
        </Kosong>

        <template v-else>
            <section class="kartu @container">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">Filter guru</h2>
                    <button v-if="adaSaringan" type="button" class="tombol tombol-sekunder tombol-kecil" @click="aturUlang">
                        Atur ulang
                    </button>
                </div>

                <div class="mt-3 grid gap-x-4 gap-y-3 @xl:grid-cols-3">
                    <div class="min-w-0">
                        <label for="saring-wali" class="label-kecil flex min-h-11 items-center">Wali kelas</label>
                        <select id="saring-wali" v-model="wali" class="isian mt-2">
                            <option value="semua">Semua guru</option>
                            <option value="ya">Wali kelas</option>
                            <option value="bukan">Bukan wali kelas</option>
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label for="saring-mapel" class="label-kecil flex min-h-11 items-center">Mata pelajaran</label>
                        <select id="saring-mapel" v-model="mapel" class="isian mt-2">
                            <option value="semua">Semua mapel</option>
                            <option v-for="nama in mapelAda" :key="nama" :value="nama">{{ nama }}</option>
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label for="saring-status" class="label-kecil flex min-h-11 items-center">Status</label>
                        <select id="saring-status" v-model="status" class="isian mt-2">
                            <option value="semua">Semua status</option>
                            <option value="aktif">Aktif</option>
                            <option value="tidak">Tidak aktif</option>
                        </select>
                    </div>
                </div>
            </section>

            <section class="wadah-tabel @container mt-4">
                <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-4 py-4 sm:px-5">
                    <div class="flex min-w-0 grow items-center gap-2">
                        <h2 class="text-lg font-semibold">Daftar guru</h2>
                        <Lencana class="shrink-0 whitespace-nowrap">{{ daftar.length }} guru</Lencana>
                    </div>

                    <div class="flex basis-full flex-wrap gap-2 @4xl:basis-auto">
                        <input
                            v-model="cari"
                            type="search"
                            class="isian basis-full @2xl:w-64 @2xl:basis-auto"
                            placeholder="Cari nama atau username"
                            aria-label="Cari nama atau username"
                        >
                        <Link href="/operator/staf/wali-kelas" class="tombol tombol-sekunder tombol-kecil">
                            <Ikon nama="kelas" kelas="h-5 w-5" />
                            Atur wali kelas
                        </Link>
                        <a href="/operator/staf/akun-guru" target="_blank" rel="noopener" class="tombol tombol-sekunder tombol-kecil">
                            <Ikon nama="cetak" kelas="h-5 w-5" />
                            Tabel akun guru
                        </a>
                    </div>
                </div>

                <p v-if="baris.length === 0" class="px-4 py-6 text-base text-slate-600 sm:px-5">
                    Tidak ada guru yang cocok dengan penyaring itu.
                </p>

                <!-- Wadah sempit memakai daftar kartu sendiri, sama dengan
                     halaman Siswa. Chrome lama tanpa container query selalu
                     mendapat daftar ini. -->
                <template v-else>
                    <ul class="divide-y divide-slate-100 @min-[62rem]:hidden">
                        <li v-for="guru in baris" :key="guru.id" class="flex items-start gap-3 px-4 py-3 sm:px-5">
                            <BulatanNama :nama="guru.nama" ukuran="size-9" />
                            <div class="min-w-0 grow">
                                <p class="font-semibold wrap-break-word">{{ guru.nama }}</p>
                                <p class="meta">
                                    <span class="font-mono">{{ guru.identitas }}</span>
                                    <span v-if="guru.mapel.length">{{ guru.mapel.join(', ') }}</span>
                                    <span>{{ guru.jumlah_paket }} paket</span>
                                </p>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <Lencana v-for="nama in guru.wali" :key="nama" warna="biru">Wali {{ nama }}</Lencana>
                                    <Lencana v-if="! guru.aktif" warna="kuning">Tidak aktif</Lencana>
                                    <Link :href="`/operator/staf/${guru.id}`" class="tombol tombol-sekunder tombol-kecil ml-auto">
                                        Buka
                                    </Link>
                                </div>
                            </div>
                        </li>
                    </ul>

                    <table class="hidden w-full border-collapse text-left text-base @min-[62rem]:table">
                        <thead>
                            <tr class="kepala-tabel">
                                <th class="w-12">No</th>
                                <th class="min-w-48">Nama guru</th>
                                <th>Username</th>
                                <th>Kata sandi</th>
                                <th>Mapel</th>
                                <th>Wali kelas</th>
                                <th class="text-right">Paket</th>
                                <th>Status</th>
                                <th class="w-px"><span class="sr-only">Tindakan</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="(guru, urut) in baris"
                                :key="guru.id"
                                class="align-middle [&>td]:px-3 [&>td]:py-3 [&>td:first-child]:pl-5 [&>td:last-child]:pr-5"
                            >
                                <td class="tabular-nums text-slate-600">{{ urut + 1 }}</td>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <BulatanNama :nama="guru.nama" />
                                        <span class="min-w-0 font-semibold wrap-break-word">{{ guru.nama }}</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[0.9375rem] text-slate-700">{{ guru.identitas }}</span>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span v-if="! guru.sandi_tersimpan" class="text-slate-500">Tidak tersimpan</span>
                                    <span v-else class="inline-flex items-center gap-1 align-middle">
                                        <!-- Berlebar tetap selebar kata sandi guru terpanjang,
                                             supaya kolom di kanannya tidak bergeser. Mono
                                             membedakan l kecil dari I besar. -->
                                        <span class="inline-block min-w-[15ch] font-mono text-base">
                                            {{ terlihat === guru.id ? (sandiDiketahui[guru.id] ?? 'Tidak tersimpan') : '••••••••' }}
                                        </span>
                                        <button
                                            type="button"
                                            :disabled="memuat === guru.id"
                                            :aria-busy="memuat === guru.id"
                                            class="-my-1.5 inline-flex size-9 items-center justify-center rounded-tombol text-slate-500 hover:bg-slate-100 hover:text-slate-800 disabled:opacity-50"
                                            :aria-label="(terlihat === guru.id ? 'Sembunyikan' : 'Tampilkan') + ' kata sandi ' + guru.nama"
                                            :title="terlihat === guru.id ? 'Sembunyikan' : 'Tampilkan'"
                                            @click="lihatSandi(guru)"
                                        >
                                            <Ikon :nama="terlihat === guru.id ? 'sembunyi' : 'pantau'" kelas="h-5 w-5" />
                                        </button>
                                    </span>
                                </td>
                                <td>{{ guru.mapel.length ? guru.mapel.join(', ') : '-' }}</td>
                                <td>
                                    <div v-if="guru.wali.length" class="flex flex-wrap gap-1">
                                        <Lencana v-for="nama in guru.wali" :key="nama" warna="biru">{{ nama }}</Lencana>
                                    </div>
                                    <span v-else class="text-slate-500">-</span>
                                </td>
                                <td class="text-right tabular-nums">{{ guru.jumlah_paket }}</td>
                                <td class="whitespace-nowrap">
                                    <Lencana v-if="! guru.aktif" warna="kuning">Tidak aktif</Lencana>
                                    <span v-else>Aktif</span>
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    <Link :href="`/operator/staf/${guru.id}`" class="tombol tombol-sekunder tombol-kecil">
                                        Buka
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </template>

                <p class="border-t border-slate-200 px-4 py-3 text-sm text-slate-600 sm:px-5">
                    Menampilkan {{ baris.length }} dari {{ daftar.length }} guru
                </p>
            </section>
        </template>
    </Utama>
</template>
