<script setup>
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import BulatanNama from '../../Komponen/BulatanNama.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import KartuPopup from '../../Komponen/KartuPopup.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import KotakFilter from '../../Komponen/KotakFilter.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { jumlahCocok, kelompokkanMapel, sasaranMapel } from '../../mapel.js'

// Menu Nilai, PRD bagian 7.11. Wali kelas melihat rapor kelasnya di atas,
// lalu semua guru melihat buku nilai yang dia pegang. Satu buku untuk satu
// mapel di satu kelas, diambil sendiri lewat Ambil buku nilai.
const props = defineProps({
    adaTahunAjaran: { type: Boolean, required: true },
    buku: { type: Array, required: true },
    wali: { type: Array, required: true },
    mapel: { type: Array, required: true },
    kelas: { type: Array, required: true },
    // Buku yang sudah dipegang guru lain, { mapel_id, kelas_id, guru }.
    dipegang: { type: Array, required: true },
})

const terbuka = ref(false)
const isian = useForm({ mapel_id: null, kelas_id: null })

const kelompokMapel = computed(() => kelompokkanMapel(props.mapel))
const mapelTerpilih = computed(() => props.mapel.find((satu) => satu.id === isian.mapel_id) ?? null)

// Mapel jurusan dan agama hanya untuk kelas yang punya siswanya, dibaca dari
// siswa sejak 13 November 2026. Kelas yang bukunya sudah dipegang guru lain
// tetap tampil tetapi mati, dengan nama pemegangnya.
const pilihanKelas = computed(() => props.kelas
    .filter((satu) => ! sasaranMapel(mapelTerpilih.value) || jumlahCocok(satu.ringkas, mapelTerpilih.value) > 0)
    .map((satu) => ({
        ...satu,
        pemegang: props.dipegang.find((buku) => buku.mapel_id === isian.mapel_id && buku.kelas_id === satu.id)?.guru ?? null,
    })))

watch(pilihanKelas, (baru) => {
    if (! baru.some((satu) => satu.id === isian.kelas_id && ! satu.pemegang)) {
        isian.kelas_id = null
    }
})

// Saringan dan cari, disamakan dengan halaman Siswa 8 Desember 2026.
const STATUS = [['semua', 'Semua buku'], ['belum', 'Belum dikirim'], ['tengah', 'Tengah semester terkirim'], ['akhir', 'Terkirim']]
const status = ref('semua')
const cari = ref('')

const tampil = computed(() => {
    const kata = cari.value.trim().toLowerCase()

    return props.buku.filter((satu) => {
        const keadaan = satu.akhir ? 'akhir' : (satu.tengah ? 'tengah' : 'belum')

        return (status.value === 'semua' || keadaan === status.value)
            && (kata === '' || [satu.mapel, satu.kelas].some((isi) => isi.toLowerCase().includes(kata)))
    })
})

function buka() {
    isian.reset()
    isian.clearErrors()
    terbuka.value = true
}

function ambil() {
    isian.post('/guru/nilai', { onSuccess: () => (terbuka.value = false) })
}
</script>

<template>
    <Utama judul="Nilai" lebar="max-w-none">
        <Kosong v-if="! adaTahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            Operator belum membuka tahun ajaran.
        </Kosong>

        <template v-else>
            <section v-for="satu in wali" :key="satu.id" class="kartu mb-6 sm:flex sm:items-center sm:justify-between sm:gap-4">
                <div>
                    <h2 class="text-lg font-semibold">Rapor {{ satu.nama }}</h2>
                    <p class="mt-1 text-base text-slate-600 tabular-nums">
                        {{ satu.terkirim }} dari {{ satu.jumlah }} mapel terkirim
                    </p>
                </div>
                <Link :href="'/guru/rapor/' + satu.id" class="tombol tombol-utama mt-4 w-full sm:mt-0 sm:w-auto">Buka</Link>
            </section>

            <Kosong v-if="! buku.length" judul="Belum ada buku nilai" ikon="nilai">
                <template #aksi>
                    <button type="button" class="tombol tombol-utama" @click="buka">
                        <Ikon nama="tambah" kelas="h-5 w-5" />
                        Ambil buku nilai
                    </button>
                </template>
            </Kosong>

            <template v-else>
                <KotakFilter judul="Filter buku nilai" :aktif="status !== 'semua'" @atur-ulang="status = 'semua'">
                    <div class="grid gap-x-4 @xl:grid-cols-2">
                        <div class="min-w-0">
                            <label for="saring-status" class="label-kecil flex min-h-11 items-center">Status</label>
                            <select id="saring-status" v-model="status" class="isian mt-2">
                                <option v-for="[kunci, nama] in STATUS" :key="kunci" :value="kunci">{{ nama }}</option>
                            </select>
                        </div>
                    </div>
                </KotakFilter>

                <KotakDaftar class="mt-4" judul="Buku nilai saya" :jumlah="buku.length" satuan="buku" :tampil="tampil.length">
                    <template #alat>
                        <input
                            v-model="cari"
                            type="search"
                            class="isian basis-full @2xl:w-64 @2xl:basis-auto"
                            placeholder="Cari mapel atau kelas"
                            aria-label="Cari mapel atau kelas"
                        >
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="buka">
                            <Ikon nama="tambah" kelas="h-5 w-5" />
                            Ambil buku nilai
                        </button>
                    </template>

                    <p v-if="tampil.length === 0" class="px-4 py-6 text-base text-slate-600 sm:px-5">
                        Tidak ada buku nilai yang cocok.
                    </p>

                    <DaftarGerak tag="ul" v-else class="divide-y divide-slate-100">
                        <li v-for="satu in tampil" :key="satu.id">
                            <Link :href="'/guru/nilai/' + satu.id" class="flex min-h-14 items-center gap-3 px-4 py-3 hover:bg-slate-50 sm:px-5">
                                <BulatanNama :nama="satu.mapel" />
                                <span class="min-w-0 grow">
                                    <span class="block font-semibold">{{ satu.mapel }}</span>
                                    <span class="block text-base text-slate-600">{{ satu.kelas }}</span>
                                </span>
                                <Lencana v-if="satu.akhir" warna="hijau">Terkirim</Lencana>
                                <Lencana v-else-if="satu.tengah" warna="biru">Tengah semester terkirim</Lencana>
                                <Lencana v-else>Belum dikirim</Lencana>
                                <Ikon nama="panah" kelas="h-5 w-5 shrink-0 text-slate-400" />
                            </Link>
                        </li>
                    </DaftarGerak>
                </KotakDaftar>
            </template>
        </template>

        <KartuPopup v-if="terbuka" @tutup="terbuka = false">
            <template #judul>
                <h2 class="mb-4 text-lg font-semibold">Ambil buku nilai</h2>
            </template>

            <form id="ambil-buku" class="space-y-4" @submit.prevent="ambil">
                <Isian v-slot="{ id, salah }" v-model="isian.mapel_id" label="Mata pelajaran" :kesalahan="isian.errors.mapel_id">
                    <select :id="id" v-model="isian.mapel_id" class="isian mt-2" :class="{ 'isian-salah': salah }">
                        <option :value="null" disabled>Pilih mapel</option>
                        <template v-if="kelompokMapel">
                            <optgroup v-for="kelompok in kelompokMapel" :key="kelompok.judul" :label="kelompok.judul">
                                <option v-for="satu in kelompok.mapel" :key="satu.id" :value="satu.id">{{ satu.nama }}</option>
                            </optgroup>
                        </template>
                        <template v-else>
                            <option v-for="satu in mapel" :key="satu.id" :value="satu.id">{{ satu.nama }}</option>
                        </template>
                    </select>
                </Isian>

                <Isian v-slot="{ id, salah }" v-model="isian.kelas_id" label="Kelas" :kesalahan="isian.errors.kelas_id">
                    <select :id="id" v-model="isian.kelas_id" class="isian mt-2" :class="{ 'isian-salah': salah }" :disabled="! isian.mapel_id">
                        <option :value="null" disabled>Pilih kelas</option>
                        <option v-for="satu in pilihanKelas" :key="satu.id" :value="satu.id" :disabled="Boolean(satu.pemegang)">
                            {{ satu.nama }}{{ satu.pemegang ? ' · dipegang ' + satu.pemegang : '' }}
                        </option>
                    </select>
                </Isian>
            </form>

            <template #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="terbuka = false">Batal</button>
                <button type="submit" form="ambil-buku" class="tombol tombol-utama" :disabled="! isian.kelas_id || isian.processing">
                    Ambil
                </button>
            </template>
        </KartuPopup>
    </Utama>
</template>
