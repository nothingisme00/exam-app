<script setup>
import { router, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import Ikon from './Ikon.vue'
import Isian from './Isian.vue'
import Kosong from './Kosong.vue'
import Lencana from './Lencana.vue'
import { tanya } from '../tanya.js'

// Satu bagian di halaman Pengaturan, bukan halaman sendiri, sejak 4 Oktober
// 2026. Alamat simpannya tidak berubah.
defineProps({
    daftar: { type: Array, required: true },
})

const sunting = ref(null)
const terbuka = ref(false)

const isian = useForm({ nama: '', semester: 1 })

function tambah() {
    sunting.value = null
    isian.reset()
    isian.clearErrors()
    terbuka.value = true
}

function ubah(tahun) {
    sunting.value = tahun
    isian.clearErrors()
    isian.nama = tahun.nama
    isian.semester = tahun.semester
    terbuka.value = true
}

function tutup() {
    terbuka.value = false
    sunting.value = null
    isian.reset()
    isian.clearErrors()
}

function simpan() {
    const sesudah = { onSuccess: tutup, preserveScroll: true }

    sunting.value
        ? isian.put(`/operator/tahun-ajaran/${sunting.value.id}`, sesudah)
        : isian.post('/operator/tahun-ajaran', sesudah)
}

function aktifkan(tahun) {
    router.post(`/operator/tahun-ajaran/${tahun.id}/aktifkan`, {}, { preserveScroll: true })
}

async function hapus(tahun) {
    if (await tanya(`Hapus tahun ajaran ${tahun.nama} semester ${tahun.semester}?`, { tombol: 'Hapus', bahaya: true })) {
        router.delete(`/operator/tahun-ajaran/${tahun.id}`, { onSuccess: tutup, preserveScroll: true })
    }
}
</script>

<template>
    <section>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-bold">Tahun ajaran</h2>

            <button type="button" class="tombol tombol-utama tombol-kecil" @click="tambah">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Tambah tahun ajaran
            </button>
        </div>

        <p class="mt-1 text-sm text-slate-600">
            Kelas, paket ujian, dan jadwal selalu terikat pada tahun ajaran yang sedang dipakai.
        </p>

        <form v-if="terbuka" class="kartu mt-4 space-y-4" @submit.prevent="simpan">
            <h3 class="text-lg font-semibold">
                {{ sunting ? 'Ubah tahun ajaran' : 'Tahun ajaran baru' }}
            </h3>

            <Isian
                v-slot="{ id, salah }"
                v-model="isian.nama"
                label="Tahun ajaran"
                keterangan="Contohnya 2026/2027."
                :kesalahan="isian.errors.nama"
            >
                <input
                    :id="id"
                    v-model="isian.nama"
                    type="text"
                    inputmode="numeric"
                    class="isian mt-2"
                    :class="{ 'isian-salah': salah }"
                >
            </Isian>

            <Isian
                v-slot="{ id, salah }"
                v-model="isian.semester"
                label="Semester"
                :kesalahan="isian.errors.semester"
            >
                <select :id="id" v-model="isian.semester" class="isian mt-2" :class="{ 'isian-salah': salah }">
                    <option :value="1">Semester 1, ganjil</option>
                    <option :value="2">Semester 2, genap</option>
                </select>
            </Isian>

            <div class="flex flex-col gap-2 sm:flex-row">
                <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                    Simpan
                </button>
                <button type="button" class="tombol tombol-sekunder" @click="tutup">Batal</button>
            </div>

            <div v-if="sunting && ! sunting.aktif" class="border-t border-slate-200 pt-2">
                <button type="button" class="tautan text-red-700" @click="hapus(sunting)">Hapus tahun ajaran</button>
            </div>
        </form>

        <Kosong v-if="daftar.length === 0" class="mt-4" judul="Belum ada tahun ajaran" ikon="tahun">
            Tambahkan tahun ajaran yang sedang berjalan, lalu jadikan yang dipakai.
        </Kosong>

        <ul v-else class="daftar mt-4">
            <li v-for="tahun in daftar" :key="tahun.id" class="p-4">
                <div class="sm:flex sm:items-center sm:gap-4">
                    <div class="grow">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-base font-semibold">
                                {{ tahun.nama }} semester {{ tahun.semester }}
                            </p>
                            <Lencana v-if="tahun.aktif" warna="hijau">Sedang dipakai</Lencana>
                        </div>
                        <p class="mt-1 text-base text-slate-600">{{ tahun.jumlah_kelas }} kelas</p>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2 sm:mt-0 sm:shrink-0">
                        <button
                            v-if="! tahun.aktif"
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil"
                            @click="aktifkan(tahun)"
                        >
                            Jadikan yang dipakai
                        </button>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="ubah(tahun)">
                            Ubah
                        </button>
                    </div>
                </div>
            </li>
        </ul>
    </section>
</template>
