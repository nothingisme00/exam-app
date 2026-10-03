<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, nextTick, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    kelas: { type: Array, required: true },
    kelasTerpilih: { type: Object, default: null },
    siswa: { type: Array, required: true },
})

const sunting = ref(null)
const terbuka = ref(false)
const kotakNama = ref(null)

const isian = useForm({ nama: '', nomor_induk: '', kelas_id: null, nomor_absen: null })

const absenBerikutnya = computed(() => {
    const dipakai = props.siswa.map((satu) => satu.nomor_absen ?? 0)

    return dipakai.length ? Math.max(...dipakai) + 1 : 1
})

function pindahKelas(id) {
    router.get('/operator/siswa', { kelas: id }, { preserveScroll: true })
}

function tambah() {
    sunting.value = null
    isian.clearErrors()
    isian.nama = ''
    isian.nomor_induk = ''
    isian.kelas_id = props.kelasTerpilih.id
    isian.nomor_absen = absenBerikutnya.value
    terbuka.value = true
    nextTick(() => kotakNama.value?.focus())
}

function ubah(satu) {
    sunting.value = satu
    isian.clearErrors()
    isian.nama = satu.nama
    isian.nomor_induk = satu.nomor_induk
    isian.kelas_id = props.kelasTerpilih.id
    isian.nomor_absen = satu.nomor_absen
    terbuka.value = true
    nextTick(() => kotakNama.value?.focus())
}

function tutup() {
    terbuka.value = false
    sunting.value = null
    isian.reset()
    isian.clearErrors()
}

// Admin memasukkan satu kelas sekaligus, jadi sesudah tersimpan formulirnya
// tetap terbuka dengan nomor absen sudah maju satu dan kursor kembali ke nama.
function simpan() {
    if (sunting.value) {
        isian.put('/operator/siswa/' + sunting.value.id, { onSuccess: tutup })

        return
    }

    isian.post('/operator/siswa', {
        preserveScroll: true,
        onSuccess: () => {
            isian.nama = ''
            isian.nomor_induk = ''
            isian.nomor_absen = absenBerikutnya.value
            nextTick(() => kotakNama.value?.focus())
        },
    })
}

async function kataSandiBaru(satu) {
    if (await tanya('Buat kata sandi baru untuk ' + satu.nama + '? Kartu lamanya jadi tidak berlaku.', { tombol: 'Buat kata sandi' })) {
        router.put('/operator/siswa/' + satu.id + '/kata-sandi', {}, { preserveScroll: true, onSuccess: tutup })
    }
}

async function hapus(satu) {
    if (await tanya('Hapus ' + satu.nama + ' dari daftar?', { tombol: 'Hapus', bahaya: true })) {
        router.delete('/operator/siswa/' + satu.id, { preserveScroll: true, onSuccess: tutup })
    }
}
</script>

<template>
    <Utama
        judul="Siswa"
        keterangan="Username dan kata sandi siswa dibuat sistem dan langsung bisa dicetak jadi kartu ujian."
        lebar="max-w-4xl"
    >
        <Kosong v-if="! tahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            Tetapkan tahun ajaran dan buat kelasnya dulu.

            <template #aksi>
                <Link href="/operator/tahun-ajaran" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <Kosong v-else-if="kelas.length === 0" judul="Belum ada kelas" ikon="kelas">
            Siswa selalu masuk ke sebuah kelas, jadi kelasnya dibuat lebih dulu.

            <template #aksi>
                <Link href="/operator/kelas" class="tombol tombol-utama">Buka kelas</Link>
            </template>
        </Kosong>

        <template v-else>
            <div class="kartu">
                <label for="pilih-kelas" class="block text-base font-medium">Kelas</label>
                <select
                    id="pilih-kelas"
                    class="isian mt-2"
                    :value="kelasTerpilih.id"
                    @change="pindahKelas($event.target.value)"
                >
                    <option v-for="satu in kelas" :key="satu.id" :value="satu.id">
                        {{ satu.nama }} · {{ satu.jumlah_siswa }} siswa
                    </option>
                </select>

                <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                    <button type="button" class="tombol tombol-utama" @click="tambah">
                        <Ikon nama="tambah" kelas="h-5 w-5" />
                        Tambah siswa
                    </button>
                    <Link href="/operator/siswa/impor" class="tombol tombol-sekunder">Impor dari Excel</Link>
                    <a
                        v-if="siswa.length"
                        :href="'/operator/kartu/' + kelasTerpilih.id"
                        target="_blank"
                        rel="noopener"
                        class="tombol tombol-sekunder"
                    >
                        Cetak kartu ujian
                    </a>
                </div>
            </div>

            <form v-if="terbuka" class="kartu mt-4 space-y-4" @submit.prevent="simpan">
                <h2 class="text-lg font-semibold">
                    {{ sunting ? 'Ubah data siswa' : 'Siswa baru di ' + kelasTerpilih.nama }}
                </h2>

                <Isian
                    v-slot="{ id, salah }"
                    v-model="isian.nama"
                    label="Nama lengkap"
                    :kesalahan="isian.errors.nama"
                >
                    <input
                        :id="id"
                        ref="kotakNama"
                        v-model="isian.nama"
                        type="text"
                        autocomplete="off"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                    >
                </Isian>

                <div class="grid gap-4 sm:grid-cols-2">
                    <Isian
                        v-slot="{ id, salah }"
                        v-model="isian.nomor_induk"
                        label="NISN"
                        keterangan="Username dan kata sandi dibuat sistem."
                        :kesalahan="isian.errors.nomor_induk"
                    >
                        <input
                            :id="id"
                            v-model="isian.nomor_induk"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            class="isian mt-2"
                            :class="{ 'isian-salah': salah }"
                        >
                    </Isian>

                    <Isian
                        v-slot="{ id, salah }"
                        v-model="isian.nomor_absen"
                        label="Nomor absen"
                        keterangan="Boleh dikosongkan."
                        :kesalahan="isian.errors.nomor_absen"
                    >
                        <input
                            :id="id"
                            v-model="isian.nomor_absen"
                            type="number"
                            min="1"
                            max="99"
                            class="isian mt-2"
                            :class="{ 'isian-salah': salah }"
                        >
                    </Isian>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                        {{ sunting ? 'Simpan perubahan' : 'Simpan dan lanjut' }}
                    </button>
                    <button type="button" class="tombol tombol-sekunder" @click="tutup">
                        {{ sunting ? 'Batal' : 'Selesai' }}
                    </button>
                </div>

                <!-- Jarang dipakai, jadi tidak lagi di tiap baris daftar.
                     Keputusan pemilik produk 3 Oktober 2026. -->
                <div v-if="sunting" class="flex flex-wrap gap-x-6 border-t border-slate-200 pt-2">
                    <button type="button" class="tautan" @click="kataSandiBaru(sunting)">Buat kata sandi baru</button>
                    <button type="button" class="tautan text-red-700" @click="hapus(sunting)">Hapus siswa</button>
                </div>
            </form>

            <Kosong v-if="siswa.length === 0" class="mt-4" :judul="kelasTerpilih.nama + ' masih kosong'" ikon="siswa">
                Tambah satu per satu, atau impor seluruh sekolah sekaligus dari Excel.
            </Kosong>

            <ul v-else class="daftar mt-4">
                <li v-for="satu in siswa" :key="satu.id" class="flex items-center gap-3 p-4">
                    <div class="flex min-w-0 grow items-start gap-3">
                        <span
                            class="mt-0.5 w-8 shrink-0 text-base font-semibold tabular-nums text-slate-600"
                        >
                            {{ satu.nomor_absen ?? '-' }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-base font-semibold">{{ satu.nama }}</p>
                            <p class="text-base text-slate-600">Username {{ satu.identitas }}<template v-if="satu.nomor_induk"> · NISN {{ satu.nomor_induk }}</template></p>
                        </div>
                    </div>

                    <button type="button" class="tombol tombol-sekunder tombol-kecil shrink-0" @click="ubah(satu)">
                        Ubah
                    </button>
                </li>
            </ul>
        </template>
    </Utama>
</template>
