<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import { KATA_SANDI, USERNAME } from '../../batasAkun.js'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

defineProps({
    daftar: { type: Array, required: true },
})

const terbuka = ref(false)

const isian = useForm({
    nama: '',
    npsn: '',
    alamat: '',
    berlangganan_sampai: '',
    operator_nama: '',
    operator_identitas: '',
    operator_kata_sandi: '',
})

function simpan() {
    isian.post('/superadmin/sekolah')
}
</script>

<template>
    <Utama judul="Sekolah" keterangan="Sekolah yang memakai aplikasi ini." lebar="max-w-4xl">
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

            <Isian v-slot="{ id }" label="NPSN" :kesalahan="isian.errors.npsn">
                <input :id="id" v-model="isian.npsn" type="text" class="isian mt-2">
            </Isian>

            <Isian
                v-slot="{ id }"
                label="Berlangganan sampai"
                :kesalahan="isian.errors.berlangganan_sampai"
            >
                <input
                    :id="id"
                    v-model="isian.berlangganan_sampai"
                    type="date"
                    class="isian mt-2"
                >
            </Isian>

            <h3 class="pt-2 text-base font-semibold">Akun operator pertama</h3>
            <p class="text-base text-slate-600">
                Sekolah tanpa operator tidak bisa dipakai siapapun, jadi akunnya dibuat sekarang.
            </p>

            <Isian v-slot="{ id }" label="Nama operator" :kesalahan="isian.errors.operator_nama">
                <input :id="id" v-model="isian.operator_nama" type="text" class="isian mt-2">
            </Isian>

            <Isian
                v-slot="{ id }"
                label="Nama pengguna"
                :kesalahan="isian.errors.operator_identitas"
            >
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

            <Isian
                v-slot="{ id }"
                label="Kata sandi"
                :kesalahan="isian.errors.operator_kata_sandi"
            >
                <input
                    :id="id"
                    v-model="isian.operator_kata_sandi"
                    type="text"
                    :maxlength="KATA_SANDI.max"
                    :placeholder="KATA_SANDI.petunjuk"
                    class="isian mt-2"
                >
            </Isian>

            <div class="flex gap-3">
                <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                    Simpan
                </button>
                <button type="button" class="tombol tombol-sekunder" @click="terbuka = false">
                    Batal
                </button>
            </div>
        </form>

        <p v-if="daftar.length === 0" class="kartu text-base text-slate-600">
            Belum ada sekolah.
        </p>

        <ul v-else class="space-y-3">
            <li v-for="satu in daftar" :key="satu.id" class="kartu">
                <div class="sm:flex sm:items-center sm:gap-4">
                    <div class="min-w-0 grow">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-base font-semibold">{{ satu.nama }}</p>
                            <Lencana v-if="satu.diarsipkan" warna="netral">Diarsipkan</Lencana>
                        </div>

                        <p class="mt-1 text-base text-slate-600">
                            {{ satu.npsn ? 'NPSN ' + satu.npsn : 'NPSN belum diisi' }} ·
                            {{ satu.jumlah_siswa }} siswa
                        </p>

                        <p class="mt-1 text-base text-slate-600">{{ satu.kabar }}</p>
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
