<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Centang from '../../Komponen/Centang.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

const props = defineProps({
    daftar: { type: Array, required: true },
    // Jurusan yang sudah tertulis di data siswa dan kelas, misalnya DKV dan TKJ.
    pilihanJurusan: { type: Array, required: true },
    pilihanAgama: { type: Array, required: true },
    // Jenjang yang punya kelas tahun ini, [{ tingkat: 10, nama: 'Kelas X' }].
    pilihanJenjang: { type: Array, default: () => [] },
})

const sunting = ref(null)
const terbuka = ref(false)

// Mapel umum menyimpan jurusan dan agama kosong. Paling banyak satu terisi.
// Jenjang kosong berarti semua jenjang, dibaca Setoran soal sejak 22
// November 2026 untuk menghitung mapel yang belum ada paketnya.
const isian = useForm({ kode: '', nama: '', jurusan: null, agama: null, tingkat: [] })

const ROMAWI = { 7: 'VII', 8: 'VIII', 9: 'IX', 10: 'X', 11: 'XI', 12: 'XII', 13: 'XIII' }

// Jenjang yang sudah tertulis tetap tampil walaupun kelasnya sudah tidak ada,
// supaya menyimpan tidak membuangnya diam diam.
const jenjangIsian = computed(() => {
    const ada = new Set(props.pilihanJenjang.map((satu) => satu.tingkat))
    const tertulis = (sunting.value?.tingkat ?? []).filter((satu) => ! ada.has(satu))

    return [...props.pilihanJenjang, ...tertulis.map((satu) => ({ tingkat: satu, nama: 'Kelas ' + (ROMAWI[satu] ?? satu) }))]
        .sort((a, b) => a.tingkat - b.tingkat)
})

function pilihJenjang(tingkat, nyala) {
    isian.tingkat = nyala ? [...isian.tingkat, tingkat] : isian.tingkat.filter((satu) => satu !== tingkat)
}

// Satu kotak Kategori untuk dua kolom, nilainya ditulis "jurusan:DKV" atau
// "agama:Islam" supaya satu pilihan tidak pernah mengisi keduanya.
const kategori = computed({
    get: () => isian.jurusan ? 'jurusan:' + isian.jurusan : (isian.agama ? 'agama:' + isian.agama : ''),
    set: (nilai) => {
        const [jenis, isi] = nilai ? [nilai.slice(0, nilai.indexOf(':')), nilai.slice(nilai.indexOf(':') + 1)] : ['', '']
        isian.jurusan = jenis === 'jurusan' ? isi : null
        isian.agama = jenis === 'agama' ? isi : null
    },
})

function sebutKategori(mapel) {
    if (mapel.jurusan) return 'Jurusan ' + mapel.jurusan
    if (mapel.agama) return 'Agama ' + mapel.agama

    return 'Umum'
}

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
    isian.agama = mapel.agama
    isian.tingkat = [...(mapel.tingkat ?? [])]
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
            <div class="flex flex-wrap gap-2">
                <Link href="/operator/mapel/impor" class="tombol tombol-sekunder tombol-kecil">Impor dari Excel</Link>
                <button type="button" class="tombol tombol-utama tombol-kecil" @click="tambah">
                    <Ikon nama="tambah" kelas="h-5 w-5" />
                    Tambah mata pelajaran
                </button>
            </div>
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
            <Isian v-slot="{ id, salah }" v-model="kategori" label="Kategori" :kesalahan="isian.errors.jurusan ?? isian.errors.agama">
                <select :id="id" v-model="kategori" class="isian mt-2" :class="{ 'isian-salah': salah }">
                    <option value="">Umum</option>
                    <optgroup v-if="pilihanJurusan.length" label="Jurusan">
                        <option v-for="satu in pilihanJurusan" :key="satu" :value="'jurusan:' + satu">{{ satu }}</option>
                    </optgroup>
                    <optgroup label="Agama">
                        <option v-for="satu in pilihanAgama" :key="satu" :value="'agama:' + satu">{{ satu }}</option>
                    </optgroup>
                </select>
            </Isian>

            <!-- Kotak centang, bukan tombol berjajar, dengan alasan yang sama
                 dengan Kategori. Tidak ada yang dicentang berarti semua. -->
            <fieldset v-if="jenjangIsian.length">
                <legend class="flex w-full items-baseline justify-between gap-3 text-base font-medium">
                    Jenjang
                    <span v-if="! isian.tingkat.length" class="text-sm font-normal text-slate-500">Semua jenjang</span>
                </legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    <Centang
                        v-for="satu in jenjangIsian"
                        :key="satu.tingkat"
                        :model-value="isian.tingkat.includes(satu.tingkat)"
                        @update:model-value="pilihJenjang(satu.tingkat, $event)"
                    >
                        {{ satu.nama }}
                    </Centang>
                </div>
                <p v-if="isian.errors.tingkat" class="mt-1 text-base text-red-700">{{ isian.errors.tingkat }}</p>
            </fieldset>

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

        <Kosong v-if="daftar.length === 0" judul="Belum ada mata pelajaran" ikon="mapel">
            <template #aksi>
                <Link href="/operator/mapel/impor" class="tombol tombol-utama">Impor dari Excel</Link>
            </template>
        </Kosong>

        <ul v-else class="daftar">
            <li v-for="mapel in daftar" :key="mapel.id" class="flex items-center gap-3 p-4">
                <div class="min-w-0 grow">
                    <p class="text-base font-semibold">{{ mapel.nama }}</p>
                    <p class="meta mt-1">
                        <span>Kode {{ mapel.kode }}</span>
                        <span>{{ sebutKategori(mapel) }}</span>
                        <span v-if="mapel.jenjang">{{ mapel.jenjang }}</span>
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
