<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

defineProps({
    daftar: { type: Array, required: true },
    // Jurusan yang sudah tertulis di data siswa dan kelas, misalnya DKV dan TKJ.
    pilihanJurusan: { type: Array, required: true },
    pilihanAgama: { type: Array, required: true },
})

const sunting = ref(null)
const terbuka = ref(false)

// Mapel umum menyimpan jurusan dan agama kosong. Paling banyak satu terisi.
const isian = useForm({ kode: '', nama: '', jurusan: null, agama: null })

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

// Mapel agama yang masih Umum tidak menyaring siswanya, jadi diberi tanda,
// permintaan pemilik produk 28 November 2026.
function belumBeragama(mapel) {
    return ! mapel.jurusan && ! mapel.agama && /agama/i.test(mapel.nama)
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
    terbuka.value = true
}

function tutup() {
    terbuka.value = false
    sunting.value = null
    isian.reset()
    isian.clearErrors()
}

async function simpan() {
    const sesudah = { onSuccess: tutup }

    if (! sunting.value) {
        isian.post('/operator/mapel', sesudah)

        return
    }

    // Siswa yang sudah dijadwalkan ikut kategori yang baru sejak 29 November
    // 2026, jadi ditanyakan dulu karena bisa memindah ratusan siswa.
    const { nama, jurusan, agama, jumlah_terjadwal: jumlah } = sunting.value
    const akibat = isian.agama
        ? `Siswa yang agamanya bukan ${isian.agama} pindah ke ujian agamanya atau keluar dari jadwal.`
        : `Siswa yang jurusannya bukan ${isian.jurusan} pindah ke ujian jurusannya atau keluar dari jadwal.`
    const perluTanya = jumlah > 0 && (isian.agama || isian.jurusan) && (isian.agama !== agama || isian.jurusan !== jurusan)

    if (perluTanya && ! await tanya(`${nama} sudah dijadwalkan untuk ${jumlah} siswa. ${akibat}`, { tombol: 'Simpan' })) {
        return
    }

    isian.put(`/operator/mapel/${sunting.value.id}`, sesudah)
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
                    <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-base font-semibold">
                        <span class="min-w-0 wrap-break-word">{{ mapel.nama }}</span>
                        <Lencana v-if="belumBeragama(mapel)" warna="kuning">Belum dipilih agamanya</Lencana>
                    </p>
                    <p class="meta mt-1">
                        <span>Kode {{ mapel.kode }}</span>
                        <span>{{ sebutKategori(mapel) }}</span>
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
