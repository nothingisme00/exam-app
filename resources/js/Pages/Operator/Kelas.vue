<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

defineProps({
    tahunAjaran: { type: Object, default: null },
    daftar: { type: Array, required: true },
    guru: { type: Array, required: true },
})

const sunting = ref(null)
const terbuka = ref(false)

const isian = useForm({ nama: '', tingkat: 10, jurusan: '', wali_kelas_id: null })

function tambah() {
    sunting.value = null
    isian.reset()
    isian.clearErrors()
    terbuka.value = true
}

function ubah(kelas) {
    sunting.value = kelas
    isian.clearErrors()
    isian.nama = kelas.nama
    isian.tingkat = kelas.tingkat
    isian.jurusan = kelas.jurusan ?? ''
    isian.wali_kelas_id = kelas.wali_kelas_id
    terbuka.value = true
}

function tutup() {
    terbuka.value = false
    sunting.value = null
    isian.reset()
    isian.clearErrors()
}

function simpan() {
    const sesudah = { onSuccess: tutup }

    sunting.value
        ? isian.put(`/operator/kelas/${sunting.value.id}`, sesudah)
        : isian.post('/operator/kelas', sesudah)
}

async function hapus(kelas) {
    if (await tanya(`Hapus kelas ${kelas.nama}?`, { tombol: 'Hapus', bahaya: true })) {
        router.delete(`/operator/kelas/${kelas.id}`, { onSuccess: tutup })
    }
}
</script>

<template>
    <Utama
        judul="Kelas"
        :keterangan="tahunAjaran
            ? `Kelas tahun ajaran ${tahunAjaran.nama} semester ${tahunAjaran.semester}.`
            : 'Kelas selalu terikat tahun ajaran yang sedang dipakai.'"
        lebar="max-w-4xl"
    >
        <template v-if="tahunAjaran" #aksi>
            <button type="button" class="tombol tombol-utama tombol-kecil" @click="tambah">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Tambah kelas
            </button>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            Tetapkan tahun ajaran lebih dulu, baru kelasnya bisa dibuat.

            <template #aksi>
                <Link href="/operator/tahun-ajaran" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <template v-else>
            <form v-if="terbuka" class="kartu mb-4 space-y-4" @submit.prevent="simpan">
                <h2 class="text-lg font-semibold">{{ sunting ? 'Ubah kelas' : 'Kelas baru' }}</h2>

                <Isian
                    v-model="isian.nama"
                    label="Nama kelas"
                    keterangan="Tulis seperti yang dipakai sehari hari, contohnya XII DKV 1."
                    :kesalahan="isian.errors.nama"
                />

                <div class="grid gap-4 sm:grid-cols-2">
                    <Isian
                        v-slot="{ id, salah }"
                        v-model="isian.tingkat"
                        label="Tingkat"
                        :kesalahan="isian.errors.tingkat"
                    >
                        <select :id="id" v-model="isian.tingkat" class="isian mt-2" :class="{ 'isian-salah': salah }">
                            <option :value="10">Kelas 10</option>
                            <option :value="11">Kelas 11</option>
                            <option :value="12">Kelas 12</option>
                            <option :value="13">Kelas 13</option>
                        </select>
                    </Isian>

                    <Isian
                        v-model="isian.jurusan"
                        label="Jurusan"
                        keterangan="Boleh dikosongkan."
                        :kesalahan="isian.errors.jurusan"
                    />
                </div>

                <Isian
                    v-slot="{ id, salah }"
                    v-model="isian.wali_kelas_id"
                    label="Wali kelas"
                    keterangan="Boleh dikosongkan dan diisi belakangan."
                    :kesalahan="isian.errors.wali_kelas_id"
                >
                    <select
                        :id="id"
                        v-model="isian.wali_kelas_id"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                    >
                        <option :value="null">Belum ditentukan</option>
                        <option v-for="satu in guru" :key="satu.id" :value="satu.id">{{ satu.nama }}</option>
                    </select>
                </Isian>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                        Simpan
                    </button>
                    <button type="button" class="tombol tombol-sekunder" @click="tutup">Batal</button>
                </div>

                <div v-if="sunting" class="border-t border-slate-200 pt-2">
                    <button type="button" class="tautan text-red-700" @click="hapus(sunting)">Hapus kelas</button>
                </div>
            </form>

            <Kosong v-if="daftar.length === 0" judul="Belum ada kelas" ikon="kelas">
                Buat kelasnya dulu, baru siswa bisa dimasukkan.
            </Kosong>

            <ul v-else class="daftar">
                <li v-for="kelas in daftar" :key="kelas.id" class="p-4 sm:flex sm:items-center sm:gap-4">
                    <div class="grow">
                        <p class="text-base font-semibold">{{ kelas.nama }}</p>
                        <p class="mt-1 text-base text-slate-600">
                            {{ kelas.jumlah_siswa }} siswa ·
                            Wali kelas {{ kelas.wali_kelas ?? 'belum ditentukan' }}
                        </p>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2 sm:mt-0 sm:shrink-0">
                        <Link
                            :href="`/operator/siswa?kelas=${kelas.id}`"
                            class="tombol tombol-sekunder tombol-kecil"
                        >
                            Siswa
                        </Link>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="ubah(kelas)">
                            Ubah
                        </button>
                    </div>
                </li>
            </ul>
        </template>
    </Utama>
</template>
