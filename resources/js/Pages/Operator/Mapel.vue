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
    // Jurusan yang sudah tertulis di data kelas, misalnya DKV dan TKJ.
    pilihanJurusan: { type: Array, required: true },
})

const sunting = ref(null)
const terbuka = ref(false)

// Mapel umum menyimpan jurusan kosong.
const isian = useForm({ kode: '', nama: '', jurusan: null })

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
    isian.jurusan = mapel.jurusan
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
    <Utama judul="Mata pelajaran">
        <template #aksi>
            <button type="button" class="tombol tombol-utama tombol-kecil" @click="tambah">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Tambah mata pelajaran
            </button>
        </template>

        <form v-if="terbuka" class="kartu mb-8 space-y-4" @submit.prevent="simpan">
            <h2 class="text-lg font-semibold">
                {{ sunting ? 'Ubah mata pelajaran' : 'Mata pelajaran baru' }}
            </h2>

            <Isian
                v-model="isian.nama"
                label="Nama mata pelajaran"
                placeholder="Matematika"
                :kesalahan="isian.errors.nama"
            />

            <Isian
                v-model="isian.kode"
                label="Kode"
                placeholder="MTK"
                :kesalahan="isian.errors.kode"
            />

            <!-- Satu kotak pilihan, bukan tombol berjajar, karena tombol Umum dan
                 Jurusan terbaca sama dengan Simpan dan Batal di bawahnya.
                 Keputusan pemilik produk 13 Oktober 2026. -->
            <Isian v-slot="{ id, salah }" v-model="isian.jurusan" label="Kategori" :kesalahan="isian.errors.jurusan">
                <select :id="id" v-model="isian.jurusan" class="isian mt-2" :class="{ 'isian-salah': salah }">
                    <option :value="null">Umum</option>
                    <optgroup v-if="pilihanJurusan.length" label="Jurusan">
                        <option v-for="satu in pilihanJurusan" :key="satu" :value="satu">{{ satu }}</option>
                    </optgroup>
                </select>
                <p v-if="! pilihanJurusan.length" class="mt-2 text-base text-slate-600">
                    Jurusan kelas belum diisi. Isi dulu lewat menu Siswa.
                </p>
            </Isian>

            <div class="flex flex-col gap-2 sm:flex-row">
                <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                    Simpan
                </button>
                <button type="button" class="tombol tombol-sekunder" @click="tutup">Batal</button>
            </div>

            <div v-if="sunting" class="border-t border-slate-200 pt-2">
                <button type="button" class="tombol tombol-bahaya tombol-kecil" @click="hapus(sunting)">Hapus mata pelajaran</button>
            </div>
        </form>

        <Kosong v-if="daftar.length === 0" judul="Belum ada mata pelajaran" ikon="mapel" />

        <ul v-else class="daftar">
            <li v-for="mapel in daftar" :key="mapel.id" class="flex items-center gap-3 p-4">
                <div class="min-w-0 grow">
                    <p class="text-base font-semibold">{{ mapel.nama }}</p>
                    <p class="meta mt-1">
                        <span>Kode {{ mapel.kode }}</span>
                        <span>{{ mapel.jurusan ? 'Jurusan ' + mapel.jurusan : 'Umum' }}</span>
                        <span>{{ mapel.jumlah_soal }} soal</span>
                        <span>{{ mapel.jumlah_paket }} paket tahun ini</span>
                    </p>
                </div>

                <button type="button" class="tombol tombol-sekunder tombol-kecil shrink-0" @click="ubah(mapel)">
                    Ubah
                </button>
            </li>
        </ul>
    </Utama>
</template>
