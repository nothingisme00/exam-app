<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import { KATA_SANDI, USERNAME } from '../../batasAkun.js'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    daftar: { type: Array, required: true },
    paket: { type: Array, required: true },
    hariIni: { type: String, required: true },
})

// Lencananya sama dengan Beranda, disusun DaftarSekolah.
const WARNA = { berlaku: 'hijau', hampir: 'kuning', habis: 'merah', belum: 'kuning', dimatikan: 'merah', arsip: 'netral' }
const SEBUTAN = { berlaku: 'Berlaku', hampir: 'Segera habis', habis: 'Habis', belum: 'Belum berlangganan', dimatikan: 'Dimatikan', arsip: 'Diarsipkan' }

const terbuka = ref(false)
const awalAlamat = window.location.host + '/'

// Tanggal berakhir wajib sejak 13 Oktober 2026. Sekolah tanpa tanggal dulu
// berlaku tanpa batas dan tidak pernah perlu membayar.
const isian = useForm({
    nama: '',
    npsn: '',
    kode: '',
    alamat: '',
    berlangganan_sampai: '',
    paket_id: props.paket[0]?.id ?? null,
    operator_nama: '',
    operator_identitas: '',
    operator_kata_sandi: '',
})

function rupiah(angka) {
    return 'Rp ' + Number(angka ?? 0).toLocaleString('id-ID')
}

function simpan() {
    isian.post('/superadmin/sekolah')
}
</script>

<template>
    <Utama judul="Sekolah" lebar="max-w-4xl">
        <template #aksi>
            <button type="button" class="tombol tombol-utama tombol-kecil" @click="terbuka = true">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Tambah sekolah
            </button>
        </template>

        <form v-if="terbuka" class="kartu mb-6 space-y-4" @submit.prevent="simpan">
            <h2 class="text-lg font-semibold">Sekolah baru</h2>

            <Isian v-slot="{ id }" label="Nama sekolah" :kesalahan="isian.errors.nama">
                <input :id="id" v-model="isian.nama" type="text" class="isian mt-2">
            </Isian>

            <!-- Wajib sejak 9 Desember 2026. Sama dengan isian di tab
                 Keterangan rincian sekolah. -->
            <Isian v-slot="{ id }" label="Alamat masuk" :kesalahan="isian.errors.kode">
                <div class="mt-2 flex items-center gap-2">
                    <span class="shrink-0 text-base text-slate-600">{{ awalAlamat }}</span>
                    <input
                        :id="id"
                        v-model="isian.kode"
                        type="text"
                        maxlength="30"
                        autocapitalize="off"
                        class="isian min-w-0"
                        placeholder="smka"
                    >
                </div>
            </Isian>

            <Isian v-slot="{ id }" label="NPSN" :kesalahan="isian.errors.npsn">
                <input :id="id" v-model="isian.npsn" type="text" placeholder="Tidak wajib" class="isian mt-2">
            </Isian>

            <div class="grid gap-4 sm:grid-cols-2">
                <Isian v-slot="{ id }" label="Berlaku sampai" :kesalahan="isian.errors.berlangganan_sampai">
                    <input :id="id" v-model="isian.berlangganan_sampai" type="date" :min="hariIni" class="isian mt-2">
                </Isian>

                <Isian v-slot="{ id }" label="Paket" :kesalahan="isian.errors.paket_id">
                    <select :id="id" v-model="isian.paket_id" class="isian mt-2">
                        <option :value="null">Tanpa paket</option>
                        <option v-for="satu in paket" :key="satu.id" :value="satu.id">
                            {{ satu.nama }} · {{ rupiah(satu.harga) }} / {{ satu.lama_bulan }} bulan
                        </option>
                    </select>
                </Isian>
            </div>

            <h3 class="pt-2 text-base font-semibold">Operator pertama</h3>

            <Isian v-slot="{ id }" label="Nama operator" :kesalahan="isian.errors.operator_nama">
                <input :id="id" v-model="isian.operator_nama" type="text" class="isian mt-2">
            </Isian>

            <div class="grid gap-4 sm:grid-cols-2">
                <Isian v-slot="{ id }" label="Nama pengguna" :kesalahan="isian.errors.operator_identitas">
                    <input
                        :id="id"
                        v-model="isian.operator_identitas"
                        type="text"
                        :maxlength="USERNAME.max"
                        autocapitalize="off"
                        :placeholder="USERNAME.petunjuk"
                        class="isian mt-2"
                    >
                </Isian>

                <Isian v-slot="{ id }" label="Kata sandi" :kesalahan="isian.errors.operator_kata_sandi">
                    <input
                        :id="id"
                        v-model="isian.operator_kata_sandi"
                        type="text"
                        :maxlength="KATA_SANDI.max"
                        :placeholder="KATA_SANDI.petunjuk"
                        class="isian mt-2"
                    >
                </Isian>
            </div>

            <div class="flex gap-3">
                <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                    Simpan
                </button>
                <button type="button" class="tombol tombol-sekunder" @click="terbuka = false">
                    Batal
                </button>
            </div>
        </form>

        <Kosong v-if="daftar.length === 0" judul="Belum ada sekolah" ikon="sekolah" />

        <ul v-else class="daftar">
            <li v-for="satu in daftar" :key="satu.id" class="p-4">
                <div class="sm:flex sm:items-center sm:gap-4">
                    <div class="min-w-0 grow">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-base font-semibold">{{ satu.nama }}</p>
                            <Lencana :warna="WARNA[satu.keadaan]">{{ SEBUTAN[satu.keadaan] }}</Lencana>
                        </div>

                        <p class="mt-1 text-sm text-slate-600">
                            {{ satu.kabar.replace(/\.$/, '') }} · {{ satu.jumlah_siswa }} siswa
                        </p>
                    </div>

                    <Link
                        :href="'/superadmin/sekolah/' + satu.id"
                        class="tombol tombol-sekunder tombol-kecil mt-3 sm:mt-0 sm:shrink-0"
                    >
                        Buka
                    </Link>
                </div>
            </li>
        </ul>
    </Utama>
</template>
