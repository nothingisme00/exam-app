<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, nextTick, ref, watch } from 'vue'
import Centang from '../../Komponen/Centang.vue'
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
    guru: { type: Array, required: true },
    pilihanJurusan: { type: Array, required: true },
    pilihanAgama: { type: Array, required: true },
})

const sunting = ref(null)
const terbuka = ref(false)
const kotakNama = ref(null)

const isian = useForm({ nama: '', nomor_induk: '', kelas_id: null, nomor_absen: null, jurusan: '', agama: null })

// Centang Jenjang, Jurusan, dan Agama sejak 13 November 2026. Halamannya tetap
// satu kelas, keputusan pemilik produk: jenjang dan jurusan memendekkan
// pilihan kelas, jurusan dan agama menyaring siswa kelas yang sedang dibuka.
// Tidak ada yang dicentang berarti semua.
const saring = ref({ jenjang: [], jurusan: [], agama: [] })

const daftarJenjang = computed(() => [...new Map(props.kelas.map((satu) => [satu.tingkat, satu.jenjang])).entries()])

function alihSaring(jenis, nilai, nyala) {
    const lama = saring.value[jenis].filter((satu) => satu !== nilai)
    saring.value[jenis] = nyala ? [...lama, nilai] : lama
}

const kelasTampil = computed(() => props.kelas.filter((satu) =>
    (! saring.value.jenjang.length || saring.value.jenjang.includes(satu.tingkat))
    && (! saring.value.jurusan.length || saring.value.jurusan.some((nama) => satu.jurusan_siswa.includes(nama) || satu.jurusan === nama))))

const siswaTampil = computed(() => props.siswa.filter((satu) =>
    (! saring.value.jurusan.length || saring.value.jurusan.includes(satu.jurusan))
    && (! saring.value.agama.length || saring.value.agama.includes(satu.agama))))

// Kelas yang sedang dibuka ikut tersaring, jadi halamannya pindah ke kelas
// pertama yang masih tampil.
watch(kelasTampil, (baru) => {
    if (props.kelasTerpilih && baru.length && ! baru.some((satu) => satu.id === props.kelasTerpilih.id)) {
        pindahKelas(baru[0].id)
    }
})

function sebutSiswa(satu) {
    return [satu.jurusan, satu.agama].filter(Boolean).join(' · ')
}

// Kelas tidak punya menu sendiri lagi sejak 4 Oktober 2026, karena kelas ikut
// dibuat sendiri saat berkas siswa diimpor dan yang tersisa hanya pekerjaan
// memperbaiki. Jadi pintunya dua tautan kecil di samping pemilih kelas.
const suntingKelas = ref(null)
const terbukaKelas = ref(false)

const isianKelas = useForm({ nama: '', tingkat: 10, jurusan: '', wali_kelas_id: null })

// Tujuh karena KelasController sudah mengizinkan 7 sampai 13, dan aplikasinya
// dipakai sekolah lain yang bisa jadi SMP.
const TINGKAT = [7, 8, 9, 10, 11, 12, 13]

const absenBerikutnya = computed(() => {
    const dipakai = props.siswa.map((satu) => satu.nomor_absen ?? 0)

    return dipakai.length ? Math.max(...dipakai) + 1 : 1
})

// preserveState supaya centang saringan tidak hilang tiap ganti kelas.
function pindahKelas(id) {
    router.get('/operator/siswa', { kelas: id }, { preserveScroll: true, preserveState: true })
}

// Pindah banyak siswa sekaligus, keputusan pemilik produk 16 November 2026,
// misalnya memecah X FARMASI yang terlanjur satu kelas ke X FARMASI A dan B.
// Kelas tujuannya dibuat dulu lewat Tambah kelas.
const dipilih = ref([])
const tujuan = ref(null)

watch(() => props.kelasTerpilih?.id, () => {
    dipilih.value = []
    tujuan.value = null
})

const semuaDipilih = computed(() => siswaTampil.value.length > 0
    && siswaTampil.value.every((satu) => dipilih.value.includes(satu.id)))

function alihPilih(id) {
    dipilih.value = dipilih.value.includes(id) ? dipilih.value.filter((satu) => satu !== id) : [...dipilih.value, id]
}

function alihSemua() {
    dipilih.value = semuaDipilih.value ? [] : siswaTampil.value.map((satu) => satu.id)
}

async function pindahkan() {
    const kelas = props.kelas.find((satu) => satu.id === tujuan.value)

    if (! kelas || ! await tanya('Pindahkan ' + dipilih.value.length + ' siswa ke ' + kelas.nama + '?', { tombol: 'Pindahkan' })) {
        return
    }

    router.post('/operator/siswa/pindah', { siswa_id: dipilih.value, kelas_id: tujuan.value }, {
        preserveScroll: true,
        onSuccess: () => {
            dipilih.value = []
            tujuan.value = null
        },
    })
}

function tambah() {
    tutupKelas()
    sunting.value = null
    isian.clearErrors()
    isian.nama = ''
    isian.nomor_induk = ''
    isian.kelas_id = props.kelasTerpilih.id
    isian.nomor_absen = absenBerikutnya.value
    isian.jurusan = ''
    isian.agama = null
    terbuka.value = true
    nextTick(() => kotakNama.value?.focus())
}

function ubah(satu) {
    tutupKelas()
    sunting.value = satu
    isian.clearErrors()
    isian.nama = satu.nama
    isian.nomor_induk = satu.nomor_induk
    isian.kelas_id = props.kelasTerpilih.id
    isian.nomor_absen = satu.nomor_absen
    isian.jurusan = satu.jurusan ?? ''
    isian.agama = satu.agama
    terbuka.value = true
    nextTick(() => kotakNama.value?.focus())
}

function tutup() {
    terbuka.value = false
    sunting.value = null
    isian.reset()
    isian.clearErrors()
}

function tambahKelas() {
    tutup()
    suntingKelas.value = null
    isianKelas.reset()
    isianKelas.clearErrors()
    terbukaKelas.value = true
}

function ubahKelas() {
    tutup()
    suntingKelas.value = props.kelasTerpilih
    isianKelas.clearErrors()
    isianKelas.nama = props.kelasTerpilih.nama
    isianKelas.tingkat = props.kelasTerpilih.tingkat
    isianKelas.jurusan = props.kelasTerpilih.jurusan ?? ''
    isianKelas.wali_kelas_id = props.kelasTerpilih.wali_kelas_id
    terbukaKelas.value = true
}

function tutupKelas() {
    terbukaKelas.value = false
    suntingKelas.value = null
    isianKelas.reset()
    isianKelas.clearErrors()
}

// Kelas baru langsung dipilih, supaya siswanya bisa ditambahkan tanpa mencari
// namanya lagi di pemilih kelas. Kelas pertama di sekolah yang masih kosong
// sudah terpilih sendiri oleh server, jadi yang dicari di sini hanya kelas
// kedua dan seterusnya.
function simpanKelas() {
    if (suntingKelas.value) {
        isianKelas.put('/operator/kelas/' + suntingKelas.value.id, { onSuccess: tutupKelas })

        return
    }

    const nama = isianKelas.nama

    isianKelas.post('/operator/kelas', {
        onSuccess: () => {
            tutupKelas()

            const baru = props.kelas.find((satu) => satu.nama === nama)

            if (baru && baru.id !== props.kelasTerpilih?.id) {
                pindahKelas(baru.id)
            }
        },
    })
}

async function hapusKelas() {
    const kelas = suntingKelas.value

    if (await tanya('Hapus kelas ' + kelas.nama + '?', { tombol: 'Hapus', bahaya: true })) {
        router.delete('/operator/kelas/' + kelas.id, { onSuccess: tutupKelas })
    }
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
    <Utama judul="Siswa" lebar="max-w-4xl">
        <Kosong v-if="! tahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <!-- Formulir kelas sengaja di luar rangkaian di bawahnya, supaya tetap
             bisa dibuka waktu sekolahnya belum punya satu kelas pun. -->
        <form v-if="terbukaKelas" class="kartu mb-4 space-y-4" @submit.prevent="simpanKelas">
            <h2 class="text-lg font-semibold">{{ suntingKelas ? 'Ubah kelas' : 'Kelas baru' }}</h2>

            <Isian
                v-model="isianKelas.nama"
                label="Nama kelas"
                placeholder="XII DKV 1"
                :kesalahan="isianKelas.errors.nama"
            />

            <div class="grid gap-4 sm:grid-cols-2">
                <Isian
                    v-slot="{ id, salah }"
                    v-model="isianKelas.tingkat"
                    label="Tingkat"
                    :kesalahan="isianKelas.errors.tingkat"
                >
                    <select
                        :id="id"
                        v-model="isianKelas.tingkat"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                    >
                        <option v-for="angka in TINGKAT" :key="angka" :value="angka">Kelas {{ angka }}</option>
                    </select>
                </Isian>

                <Isian
                    v-model="isianKelas.jurusan"
                    label="Jurusan"
                    placeholder="Tidak wajib"
                    :kesalahan="isianKelas.errors.jurusan"
                />
            </div>

            <Isian
                v-slot="{ id, salah }"
                v-model="isianKelas.wali_kelas_id"
                label="Wali kelas"
                :kesalahan="isianKelas.errors.wali_kelas_id"
            >
                <select
                    :id="id"
                    v-model="isianKelas.wali_kelas_id"
                    class="isian mt-2"
                    :class="{ 'isian-salah': salah }"
                >
                    <option :value="null">Belum ada</option>
                    <option v-for="satu in guru" :key="satu.id" :value="satu.id">{{ satu.nama }}</option>
                </select>
            </Isian>

            <div class="flex flex-col gap-2 sm:flex-row">
                <button type="submit" class="tombol tombol-utama" :disabled="isianKelas.processing">
                    Simpan
                </button>
                <button type="button" class="tombol tombol-sekunder" @click="tutupKelas">Batal</button>
            </div>

            <div v-if="suntingKelas" class="border-t border-slate-200 pt-2">
                <button type="button" class="tombol tombol-bahaya tombol-kecil" @click="hapusKelas">Hapus kelas</button>
            </div>
        </form>

        <Kosong v-if="tahunAjaran && kelas.length === 0" judul="Belum ada kelas" ikon="kelas">
            <template #aksi>
                <button type="button" class="tombol tombol-utama" @click="tambahKelas">
                    <Ikon nama="tambah" kelas="h-5 w-5" />
                    Tambah kelas
                </button>
                <!-- Impor membuat kelasnya sendiri, jadi sekolah baru tidak
                     perlu membuat kelas dulu. -->
                <Link href="/operator/siswa/impor" class="tombol tombol-sekunder">Impor dari Excel</Link>
            </template>
        </Kosong>

        <template v-if="tahunAjaran && kelas.length">
            <div class="kartu">
                <div class="mb-4 space-y-3">
                    <fieldset v-if="daftarJenjang.length > 1">
                        <legend class="label-kecil">Jenjang</legend>
                        <div class="mt-1.5 flex flex-wrap gap-2">
                            <Centang
                                v-for="[tingkat, nama] in daftarJenjang"
                                :key="tingkat"
                                :model-value="saring.jenjang.includes(tingkat)"
                                @update:model-value="alihSaring('jenjang', tingkat, $event)"
                            >
                                {{ nama }}
                            </Centang>
                        </div>
                    </fieldset>

                    <fieldset v-if="pilihanJurusan.length > 1">
                        <legend class="label-kecil">Jurusan</legend>
                        <div class="mt-1.5 flex flex-wrap gap-2">
                            <Centang
                                v-for="nama in pilihanJurusan"
                                :key="nama"
                                :model-value="saring.jurusan.includes(nama)"
                                @update:model-value="alihSaring('jurusan', nama, $event)"
                            >
                                {{ nama }}
                            </Centang>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="label-kecil">Agama</legend>
                        <div class="mt-1.5 flex flex-wrap gap-2">
                            <Centang
                                v-for="nama in pilihanAgama"
                                :key="nama"
                                :model-value="saring.agama.includes(nama)"
                                @update:model-value="alihSaring('agama', nama, $event)"
                            >
                                {{ nama }}
                            </Centang>
                        </div>
                    </fieldset>
                </div>

                <!-- Mengurus kelas jarang dilakukan, jadi tautan kecil, bukan
                     tombol berbingkai yang menambah deretan di bawah. -->
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                    <label for="pilih-kelas" class="text-base font-medium">Kelas</label>

                    <div class="flex flex-wrap gap-x-4">
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="ubahKelas">Ubah kelas</button>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="tambahKelas">Tambah kelas</button>
                    </div>
                </div>

                <select
                    id="pilih-kelas"
                    class="isian mt-2 sm:max-w-md"
                    :value="kelasTerpilih.id"
                    @change="pindahKelas($event.target.value)"
                >
                    <option v-for="satu in kelasTampil" :key="satu.id" :value="satu.id">
                        {{ satu.nama }} · {{ satu.jumlah_siswa }} siswa
                    </option>
                </select>
                <p v-if="! kelasTampil.length" class="mt-2 text-base text-slate-600">Tidak ada kelas yang cocok.</p>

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
                    <!-- Semua kelas sekaligus, satu lembar per kelas, keputusan
                         pemilik produk 22 November 2026. -->
                    <a
                        v-if="kelas.length > 1"
                        href="/operator/kartu/semua"
                        target="_blank"
                        rel="noopener"
                        class="tombol tombol-sekunder"
                    >
                        Cetak semua kartu
                    </a>
                    <!-- Semua siswa dalam satu Excel berslicer Jenjang,
                         Jurusan, dan Kelas, keputusan pemilik produk 8
                         Desember 2026. -->
                    <a
                        v-if="kelas.some((satu) => satu.jumlah_siswa)"
                        href="/operator/siswa/unduh"
                        class="tombol tombol-sekunder"
                    >
                        <Ikon nama="unduh" kelas="h-5 w-5" />
                        Unduh data siswa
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
                        :kesalahan="isian.errors.nomor_absen"
                    >
                        <input
                            :id="id"
                            v-model="isian.nomor_absen"
                            type="number"
                            min="1"
                            max="99"
                            placeholder="Tidak wajib"
                            class="isian mt-2"
                            :class="{ 'isian-salah': salah }"
                        >
                    </Isian>

                    <Isian v-slot="{ id, salah }" v-model="isian.jurusan" label="Jurusan" :kesalahan="isian.errors.jurusan">
                        <input
                            :id="id"
                            v-model="isian.jurusan"
                            type="text"
                            maxlength="50"
                            list="daftar-jurusan"
                            :placeholder="kelasTerpilih.jurusan ?? 'Tidak wajib'"
                            autocomplete="off"
                            class="isian mt-2"
                            :class="{ 'isian-salah': salah }"
                        >
                        <datalist id="daftar-jurusan">
                            <option v-for="nama in pilihanJurusan" :key="nama" :value="nama" />
                        </datalist>
                    </Isian>

                    <Isian v-slot="{ id, salah }" v-model="isian.agama" label="Agama" :kesalahan="isian.errors.agama">
                        <select :id="id" v-model="isian.agama" class="isian mt-2" :class="{ 'isian-salah': salah }">
                            <option :value="null">Belum diisi</option>
                            <option v-for="nama in pilihanAgama" :key="nama" :value="nama">{{ nama }}</option>
                        </select>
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
                    <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="kataSandiBaru(sunting)">Buat kata sandi baru</button>
                    <button type="button" class="tombol tombol-bahaya tombol-kecil" @click="hapus(sunting)">Hapus siswa</button>
                </div>
            </form>

            <Kosong v-if="siswa.length === 0" class="mt-4" :judul="kelasTerpilih.nama + ' masih kosong'" ikon="siswa" />

            <p v-else-if="siswaTampil.length === 0" class="kartu mt-4 text-base text-slate-600">
                Tidak ada siswa {{ kelasTerpilih.nama }} yang cocok.
            </p>

            <ul v-else class="daftar mt-4">
                <li class="flex items-center gap-3 px-4 py-1 text-sm text-slate-600">
                    <label class="-ml-2 flex min-h-11 cursor-pointer items-center gap-3 px-2">
                        <input type="checkbox" class="h-5 w-5" :checked="semuaDipilih" @change="alihSemua">
                        Pilih semua
                    </label>
                    <span v-if="siswaTampil.length !== siswa.length" class="ml-auto">
                        {{ siswaTampil.length }} dari {{ siswa.length }} siswa
                    </span>
                </li>
                <!-- Jarak dirapatkan di HP dan nama boleh terlipat, karena di 320
                     piksel kolom nama tinggal 90 piksel dan namanya terpotong. -->
                <li v-for="satu in siswaTampil" :key="satu.id" class="flex items-center gap-2 px-3 py-4 sm:gap-3 sm:p-4">
                    <label class="-m-2 flex size-11 shrink-0 cursor-pointer items-center justify-center">
                        <input
                            type="checkbox"
                            class="h-5 w-5"
                            :checked="dipilih.includes(satu.id)"
                            :aria-label="'Pilih ' + satu.nama"
                            @change="alihPilih(satu.id)"
                        >
                    </label>
                    <div class="flex min-w-0 grow items-start gap-2 sm:gap-3">
                        <span
                            class="mt-0.5 w-6 shrink-0 text-base font-semibold tabular-nums text-slate-600 sm:w-8"
                        >
                            {{ satu.nomor_absen ?? '-' }}
                        </span>
                        <div class="min-w-0">
                            <p class="text-base font-semibold wrap-break-word">{{ satu.nama }}</p>
                            <p class="meta">
                                <span>Username {{ satu.identitas }}</span>
                                <span v-if="satu.nomor_induk">NISN {{ satu.nomor_induk }}</span>
                                <span v-if="sebutSiswa(satu)">{{ sebutSiswa(satu) }}</span>
                                <span v-if="! satu.agama" class="text-amber-800">Agama belum diisi</span>
                            </p>
                        </div>
                    </div>

                    <button type="button" class="tombol tombol-sekunder tombol-kecil shrink-0" @click="ubah(satu)">
                        Ubah
                    </button>
                </li>
            </ul>
        </template>

        <template v-if="dipilih.length" #kaki>
            <!-- Batal berupa silang seperti bilah pilihan Pembagian ruang, supaya
                 di HP 360 cukup dua baris: hitungan dan Cetak kartu, lalu
                 pilihan kelas dan Pindahkan. -->
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                <div class="-ml-2 flex items-center gap-1">
                    <button
                        type="button"
                        class="flex size-11 shrink-0 items-center justify-center rounded-tombol text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                        aria-label="Batal memilih"
                        title="Batal memilih"
                        @click="dipilih = []"
                    >
                        <Ikon nama="tutup" kelas="h-5 w-5" />
                    </button>
                    <p class="text-base text-slate-600">{{ dipilih.length }} siswa dipilih</p>
                </div>
                <!-- Kartu siswa yang dicentang saja, keputusan pemilik produk
                     1 Desember 2026, misalnya kartu yang hilang. -->
                <a
                    :href="'/operator/kartu/' + kelasTerpilih.id + '?siswa=' + dipilih.join(',')"
                    target="_blank"
                    rel="noopener"
                    class="tombol tombol-sekunder ml-auto sm:ml-0"
                >
                    Cetak kartu
                </a>
                <div class="flex basis-full gap-2 sm:ml-auto sm:basis-auto">
                    <select v-model="tujuan" class="isian w-auto min-w-0 grow sm:min-w-44 sm:grow-0" aria-label="Pindah ke kelas">
                        <option :value="null" disabled>Pindah ke kelas</option>
                        <option v-for="satu in kelas.filter((k) => k.id !== kelasTerpilih?.id)" :key="satu.id" :value="satu.id">
                            {{ satu.nama }}
                        </option>
                    </select>
                    <button type="button" class="tombol tombol-utama" :disabled="! tujuan" @click="pindahkan">Pindahkan</button>
                </div>
            </div>
        </template>
    </Utama>
</template>
