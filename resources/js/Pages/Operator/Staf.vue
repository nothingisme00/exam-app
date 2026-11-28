<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import { pilihanMapel, saring } from '../../guru.js'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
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
</script>

<template>
    <Utama judul="Guru" lebar="max-w-none">
        <template #aksi>
            <button type="button" class="tombol tombol-utama tombol-kecil" @click="terbuka = true">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Tambah guru
            </button>
        </template>

        <div class="bagian">
            <form v-if="terbuka" class="kartu" @submit.prevent="simpan">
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

            <section>
                <div class="flex flex-wrap items-baseline justify-between gap-3">
                    <h2 class="judul-kelompok">Daftar guru</h2>

                    <div class="flex flex-wrap items-baseline gap-x-3 gap-y-2">
                        <Link href="/operator/staf/impor" class="tombol tombol-sekunder tombol-kecil">Impor guru dari Excel</Link>
                        <Link v-if="daftar.length" href="/operator/staf/wali-kelas" class="tombol tombol-sekunder tombol-kecil">Atur wali kelas</Link>
                        <a v-if="daftar.length" href="/operator/staf/akun-guru" target="_blank" rel="noopener" class="tombol tombol-sekunder tombol-kecil">
                            Tabel akun guru
                        </a>
                    </div>
                </div>

                <Kosong v-if="daftar.length === 0" class="mt-3" judul="Belum ada guru" ikon="guru">
                    <template #aksi>
                        <Link href="/operator/staf/impor" class="tombol tombol-utama">Impor guru dari Excel</Link>
                    </template>
                </Kosong>

                <template v-else>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <input
                            v-model="cari"
                            type="search"
                            class="isian basis-full xl:min-w-0 xl:basis-0 xl:grow"
                            placeholder="Cari nama atau username"
                            aria-label="Cari nama atau username"
                        >
                        <select v-model="wali" class="isian min-w-40 flex-1 xl:w-48 xl:flex-none" aria-label="Wali kelas">
                            <option value="semua">Semua guru</option>
                            <option value="ya">Wali kelas</option>
                            <option value="bukan">Bukan wali kelas</option>
                        </select>
                        <select v-model="mapel" class="isian min-w-40 flex-1 xl:w-52 xl:flex-none" aria-label="Mata pelajaran">
                            <option value="semua">Semua mapel</option>
                            <option v-for="nama in mapelAda" :key="nama" :value="nama">{{ nama }}</option>
                        </select>
                        <select v-model="status" class="isian min-w-40 flex-1 xl:w-48 xl:flex-none" aria-label="Status akun">
                            <option value="semua">Semua status</option>
                            <option value="aktif">Aktif</option>
                            <option value="tidak">Tidak aktif</option>
                        </select>
                    </div>

                    <p class="mt-3 text-sm text-slate-600">{{ baris.length }} dari {{ daftar.length }} guru</p>

                    <p v-if="baris.length === 0" class="mt-3 text-base text-slate-600">
                        Tidak ada guru yang cocok dengan penyaring itu.
                    </p>

                    <div v-else class="wadah-tabel @container mt-2">
                        <table class="tabel-hp tabel-hp-lebar w-full border-collapse text-left text-base">
                            <thead>
                                <tr class="kepala-tabel">
                                    <th class="w-12">No</th>
                                    <th class="min-w-44">Nama</th>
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
                                    class="align-top [&>td]:px-3 [&>td]:py-3 [&>td:first-child]:pl-5 [&>td:last-child]:pr-5"
                                >
                                    <td class="tabular-nums text-slate-500" data-label="No">{{ urut + 1 }}</td>
                                    <td class="font-semibold max-sm:order-first @max-[62rem]:order-first">{{ guru.nama }}</td>
                                    <td class="whitespace-nowrap tabular-nums" data-label="Username">{{ guru.identitas }}</td>
                                    <td class="whitespace-nowrap" data-label="Kata sandi">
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
                                                class="inline-flex size-11 items-center justify-center rounded-tombol text-slate-500 hover:bg-slate-100 hover:text-slate-800 disabled:opacity-50 sm:-my-1.5 sm:size-9"
                                                :aria-label="(terlihat === guru.id ? 'Sembunyikan' : 'Tampilkan') + ' kata sandi ' + guru.nama"
                                                :title="terlihat === guru.id ? 'Sembunyikan' : 'Tampilkan'"
                                                @click="lihatSandi(guru)"
                                            >
                                                <Ikon :nama="terlihat === guru.id ? 'sembunyi' : 'pantau'" kelas="h-5 w-5" />
                                            </button>
                                        </span>
                                    </td>
                                    <td data-label="Mapel">
                                        {{ guru.mapel.length ? guru.mapel.join(', ') : '-' }}
                                    </td>
                                    <td data-label="Wali kelas">
                                        {{ guru.wali.length ? guru.wali.join(', ') : '-' }}
                                    </td>
                                    <td class="text-right tabular-nums" data-label="Paket">{{ guru.jumlah_paket }}</td>
                                    <td class="whitespace-nowrap" data-label="Status">
                                        <Lencana v-if="! guru.aktif" warna="kuning">Tidak aktif</Lencana>
                                        <span v-else>Aktif</span>
                                    </td>
                                    <td class="whitespace-nowrap text-right max-sm:mt-2 @max-[62rem]:mt-2">
                                        <Link :href="`/operator/staf/${guru.id}`" class="tombol tombol-sekunder tombol-kecil">
                                            Buka
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>
            </section>
        </div>
    </Utama>
</template>
