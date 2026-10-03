<script setup>
import { router, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

defineProps({
    daftar: { type: Array, required: true },
})

const sunting = ref(null)
const terbuka = ref(false)

const isian = useForm({ kode: '', nama: '' })

function tambah() {
    sunting.value = null
    isian.reset()
    isian.clearErrors()
    terbuka.value = true
}

function ubah(mapel) {
    sunting.value = mapel
    isian.clearErrors()
    isian.kode = mapel.kode
    isian.nama = mapel.nama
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
        ? isian.put(`/operator/mapel/${sunting.value.id}`, sesudah)
        : isian.post('/operator/mapel', sesudah)
}

async function hapus(mapel) {
    if (await tanya(`Hapus mata pelajaran ${mapel.nama}?`, { tombol: 'Hapus', bahaya: true })) {
        router.delete(`/operator/mapel/${mapel.id}`, { onSuccess: tutup })
    }
}
</script>

<template>
    <Utama
        judul="Mata pelajaran"
        keterangan="Soal dimiliki mata pelajaran, bukan guru. Daftar ini menentukan paket ujian mata pelajaran mana yang bisa dibuat guru."
    >
        <template #aksi>
            <button type="button" class="tombol tombol-utama tombol-kecil" @click="tambah">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Tambah mata pelajaran
            </button>
        </template>

        <form v-if="terbuka" class="kartu mb-4 space-y-4" @submit.prevent="simpan">
            <h2 class="text-lg font-semibold">
                {{ sunting ? 'Ubah mata pelajaran' : 'Mata pelajaran baru' }}
            </h2>

            <Isian
                v-model="isian.nama"
                label="Nama mata pelajaran"
                keterangan="Contohnya Matematika."
                :kesalahan="isian.errors.nama"
            />

            <Isian
                v-model="isian.kode"
                label="Kode"
                keterangan="Singkatan yang dipakai di daftar dan laporan, contohnya MTK."
                :kesalahan="isian.errors.kode"
            />

            <div class="flex flex-col gap-2 sm:flex-row">
                <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                    Simpan
                </button>
                <button type="button" class="tombol tombol-sekunder" @click="tutup">Batal</button>
            </div>

            <div v-if="sunting" class="border-t border-slate-200 pt-2">
                <button type="button" class="tautan text-red-700" @click="hapus(sunting)">Hapus mata pelajaran</button>
            </div>
        </form>

        <Kosong v-if="daftar.length === 0" judul="Belum ada mata pelajaran" ikon="mapel">
            Guru memilih mapel dari daftar ini saat membuat paket soal.
        </Kosong>

        <ul v-else class="daftar">
            <li v-for="mapel in daftar" :key="mapel.id" class="flex items-center gap-3 p-4">
                <div class="min-w-0 grow">
                    <p class="text-base font-semibold">{{ mapel.nama }}</p>
                    <p class="mt-1 text-base text-slate-600">
                        Kode {{ mapel.kode }} · {{ mapel.jumlah_soal }} soal ·
                        {{ mapel.jumlah_paket }} paket tahun ini
                    </p>
                </div>

                <button type="button" class="tombol tombol-sekunder tombol-kecil shrink-0" @click="ubah(mapel)">
                    Ubah
                </button>
            </li>
        </ul>
    </Utama>
</template>
