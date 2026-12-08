<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, nextTick, ref, watch } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import KartuPopup from '../../Komponen/KartuPopup.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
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

// Kotak Filter siswa mengikuti gambar contoh pemilik produk 8 Desember 2026,
// satu pilihan per jenis. Halamannya tetap satu kelas: jenjang dan jurusan
// memendekkan pilihan kelas, jurusan dan agama menyaring siswa kelas yang
// sedang dibuka. null berarti semua.
const saring = ref({ jenjang: null, jurusan: null, agama: null })
const cari = ref('')

const daftarJenjang = computed(() => [...new Map(props.kelas.map((satu) => [satu.tingkat, satu.jenjang])).entries()])

const adaSaringan = computed(() => Object.values(saring.value).some((nilai) => nilai !== null))

function aturUlang() {
    saring.value = { jenjang: null, jurusan: null, agama: null }
}

const kelasTampil = computed(() => props.kelas.filter((satu) =>
    (saring.value.jenjang === null || saring.value.jenjang === satu.tingkat)
    && (saring.value.jurusan === null || satu.jurusan_siswa.includes(saring.value.jurusan) || satu.jurusan === saring.value.jurusan)))

const siswaTampil = computed(() => {
    const kata = cari.value.trim().toLowerCase()

    return props.siswa.filter((satu) =>
        (saring.value.jurusan === null || saring.value.jurusan === satu.jurusan)
        && (saring.value.agama === null || saring.value.agama === satu.agama)
        && (kata === '' || [satu.nama, satu.identitas, satu.nomor_induk ?? ''].some((isi) => isi.toLowerCase().includes(kata))))
})

// Bulatan huruf awal di samping nama. Warnanya dari kode huruf nama, jadi
// siswa yang sama selalu berwarna sama.
const WARNA_HURUF = [
    'bg-merek-50 text-merek-700',
    'bg-orange-50 text-orange-700',
    'bg-emerald-50 text-emerald-700',
    'bg-violet-50 text-violet-700',
]

function hurufAwal(nama) {
    const kata = nama.trim().split(/\s+/)

    return (kata[0][0] + (kata.length > 1 ? kata.at(-1)[0] : '')).toUpperCase()
}

function warnaHuruf(nama) {
    return WARNA_HURUF[[...nama].reduce((jumlah, huruf) => jumlah + huruf.charCodeAt(0), 0) % WARNA_HURUF.length]
}

// Titik tiga di tiap baris berisi Cetak kartu, Buat kata sandi baru, dan
// Hapus, keputusan pemilik produk 8 Desember 2026. Dulu dua yang terakhir di
// dalam formulir Ubah, keputusan 3 Oktober 2026.
const lembar = ref(null)

function dariLembar(tindakan) {
    const satu = lembar.value
    lembar.value = null
    tindakan(satu)
}

// Kelas yang sedang dibuka ikut tersaring, jadi halamannya pindah ke kelas
// pertama yang masih tampil.
watch(kelasTampil, (baru) => {
    if (props.kelasTerpilih && baru.length && ! baru.some((satu) => satu.id === props.kelasTerpilih.id)) {
        pindahKelas(baru[0].id)
    }
})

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

// preserveState supaya pilihan saringan tidak hilang tiap ganti kelas.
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
    <Utama judul="Data siswa" atas-judul="Data master" lebar="max-w-none">
        <template v-if="tahunAjaran" #aksi>
            <Link href="/operator/siswa/impor" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="unggah" kelas="h-5 w-5" />
                Impor dari Excel
            </Link>
            <button v-if="kelasTerpilih" type="button" class="tombol tombol-utama tombol-kecil" @click="tambah">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Tambah siswa
            </button>
        </template>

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
            <!-- Kotak Filter siswa dan kotak tabel kelas mengikuti gambar contoh
                 pemilik produk 8 Desember 2026. Ubah kelas dan Tambah kelas
                 tetap tombol kecil, bukan tulisan biru bergaya tautan. -->
            <section class="kartu @container">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">Filter siswa</h2>
                    <button v-if="adaSaringan" type="button" class="tombol tombol-sekunder tombol-kecil" @click="aturUlang">
                        Atur ulang
                    </button>
                </div>

                <div class="mt-3 grid gap-x-4 gap-y-3 @xl:grid-cols-2 @5xl:grid-cols-[2fr_auto_1fr_1fr]">
                    <div class="min-w-0">
                        <div class="flex min-h-11 flex-wrap items-center justify-between gap-x-2 gap-y-1">
                            <label for="pilih-kelas" class="label-kecil">Kelas</label>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="ubahKelas">Ubah kelas</button>
                                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="tambahKelas">
                                    <Ikon nama="tambah" kelas="h-4 w-4" />
                                    Tambah kelas
                                </button>
                            </div>
                        </div>
                        <select
                            id="pilih-kelas"
                            class="isian mt-2"
                            :value="kelasTerpilih.id"
                            @change="pindahKelas($event.target.value)"
                        >
                            <option v-for="satu in kelasTampil" :key="satu.id" :value="satu.id">
                                {{ satu.nama }} · {{ satu.jumlah_siswa }} siswa
                            </option>
                        </select>
                        <p v-if="! kelasTampil.length" class="mt-2 text-base text-slate-600">Tidak ada kelas yang cocok.</p>
                    </div>

                    <div v-if="daftarJenjang.length > 1" class="min-w-0">
                        <p class="label-kecil flex min-h-11 items-center">Jenjang</p>
                        <div class="segmen mt-2" role="group" aria-label="Jenjang">
                            <button
                                type="button"
                                class="segmen-butir grow justify-center"
                                :class="{ 'segmen-pilih': saring.jenjang === null }"
                                :aria-pressed="saring.jenjang === null"
                                @click="saring.jenjang = null"
                            >
                                Semua
                            </button>
                            <button
                                v-for="[tingkat, nama] in daftarJenjang"
                                :key="tingkat"
                                type="button"
                                class="segmen-butir grow justify-center"
                                :class="{ 'segmen-pilih': saring.jenjang === tingkat }"
                                :aria-pressed="saring.jenjang === tingkat"
                                :aria-label="nama"
                                @click="saring.jenjang = tingkat"
                            >
                                {{ nama.replace('Kelas ', '') }}
                            </button>
                        </div>
                    </div>

                    <div v-if="pilihanJurusan.length > 1" class="min-w-0">
                        <label for="saring-jurusan" class="label-kecil flex min-h-11 items-center">Jurusan</label>
                        <select id="saring-jurusan" v-model="saring.jurusan" class="isian mt-2">
                            <option :value="null">Semua jurusan</option>
                            <option v-for="nama in pilihanJurusan" :key="nama" :value="nama">{{ nama }}</option>
                        </select>
                    </div>

                    <div class="min-w-0">
                        <label for="saring-agama" class="label-kecil flex min-h-11 items-center">Agama</label>
                        <select id="saring-agama" v-model="saring.agama" class="isian mt-2">
                            <option :value="null">Semua agama</option>
                            <option v-for="nama in pilihanAgama" :key="nama" :value="nama">{{ nama }}</option>
                        </select>
                    </div>
                </div>
            </section>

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
            </form>

            <Kosong v-if="siswa.length === 0" class="mt-4" :judul="kelasTerpilih.nama + ' masih kosong'" ikon="siswa" />

            <section v-else class="wadah-tabel @container mt-4">
                <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-4 py-4 sm:px-5">
                    <div class="flex min-w-0 grow items-center gap-2">
                        <h2 class="text-lg font-semibold wrap-break-word">Kelas {{ kelasTerpilih.nama }}</h2>
                        <Lencana>{{ siswa.length }} siswa</Lencana>
                    </div>

                    <div class="flex basis-full flex-wrap gap-2 @4xl:basis-auto">
                        <input
                            v-model="cari"
                            type="search"
                            class="isian basis-full @2xl:w-64 @2xl:basis-auto"
                            placeholder="Cari nama, NISN, username"
                            aria-label="Cari nama, NISN, atau username"
                        >
                        <a
                            :href="'/operator/kartu/' + kelasTerpilih.id"
                            target="_blank"
                            rel="noopener"
                            class="tombol tombol-sekunder tombol-kecil"
                        >
                            <Ikon nama="cetak" kelas="h-5 w-5" />
                            Cetak kartu
                        </a>
                        <!-- Semua kelas sekaligus, satu lembar per kelas, keputusan
                             pemilik produk 22 November 2026. -->
                        <a
                            v-if="kelas.length > 1"
                            href="/operator/kartu/semua"
                            target="_blank"
                            rel="noopener"
                            class="tombol tombol-sekunder tombol-kecil"
                        >
                            <Ikon nama="cetak" kelas="h-5 w-5" />
                            Cetak semua kartu
                        </a>
                        <!-- Semua siswa dalam satu Excel berslicer Jenjang,
                             Jurusan, dan Kelas, keputusan pemilik produk 8
                             Desember 2026. -->
                        <a href="/operator/siswa/unduh" class="tombol tombol-sekunder tombol-kecil">
                            <Ikon nama="unduh" kelas="h-5 w-5" />
                            Unduh data
                        </a>
                    </div>
                </div>

                <p v-if="siswaTampil.length === 0" class="px-4 py-6 text-base text-slate-600 sm:px-5">
                    Tidak ada siswa {{ kelasTerpilih.nama }} yang cocok.
                </p>

                <!-- Wadah sempit memakai daftar kartu sendiri, pola TabelPaket,
                     supaya satu siswa cukup tiga baris. Chrome lama tanpa
                     container query selalu mendapat daftar ini. -->
                <template v-else>
                    <ul class="divide-y divide-slate-100 @4xl:hidden">
                        <li class="px-3 py-1 sm:px-4">
                            <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-slate-600">
                                <span class="flex size-11 shrink-0 items-center justify-center">
                                    <input type="checkbox" class="h-5 w-5" :checked="semuaDipilih" @change="alihSemua">
                                </span>
                                Pilih semua
                            </label>
                        </li>
                        <li
                            v-for="satu in siswaTampil"
                            :key="satu.id"
                            class="flex items-start gap-2 px-3 py-3 sm:px-4"
                            :class="{ 'bg-merek-50': dipilih.includes(satu.id) }"
                        >
                            <label class="-my-1 flex size-11 shrink-0 cursor-pointer items-center justify-center">
                                <input
                                    type="checkbox"
                                    class="h-5 w-5"
                                    :checked="dipilih.includes(satu.id)"
                                    :aria-label="'Pilih ' + satu.nama"
                                    @change="alihPilih(satu.id)"
                                >
                            </label>
                            <span
                                class="flex size-9 shrink-0 items-center justify-center rounded-full text-sm font-semibold"
                                :class="warnaHuruf(satu.nama)"
                                aria-hidden="true"
                            >
                                {{ hurufAwal(satu.nama) }}
                            </span>
                            <div class="min-w-0 grow">
                                <p class="font-semibold wrap-break-word">{{ satu.nama }}</p>
                                <p class="meta">
                                    <span>No {{ satu.nomor_absen ?? '-' }}</span>
                                    <span class="font-mono">{{ satu.identitas }}</span>
                                    <span v-if="satu.nomor_induk" class="tabular-nums">{{ satu.nomor_induk }}</span>
                                </p>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <Lencana v-if="satu.jurusan" warna="biru">{{ satu.jurusan }}</Lencana>
                                    <span v-if="satu.agama" class="text-sm text-slate-600">{{ satu.agama }}</span>
                                    <Lencana v-else warna="kuning">Agama belum diisi</Lencana>
                                    <div class="-my-1 ml-auto flex shrink-0 items-center">
                                        <button
                                            type="button"
                                            class="flex size-11 items-center justify-center rounded-tombol text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                                            :aria-label="'Ubah ' + satu.nama"
                                            title="Ubah"
                                            @click="ubah(satu)"
                                        >
                                            <Ikon nama="ubah" kelas="h-5 w-5" />
                                        </button>
                                        <button
                                            type="button"
                                            class="flex size-11 items-center justify-center rounded-tombol text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                                            :aria-label="'Tindakan lain untuk ' + satu.nama"
                                            title="Tindakan lain"
                                            @click="lembar = satu"
                                        >
                                            <Ikon nama="lainnya" kelas="h-5 w-5" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </li>
                    </ul>

                    <table class="hidden w-full border-collapse text-left text-base @4xl:table">
                        <thead>
                            <tr class="kepala-tabel">
                                <th class="w-12">
                                    <input
                                        type="checkbox"
                                        class="h-5 w-5 align-middle"
                                        :checked="semuaDipilih"
                                        aria-label="Pilih semua siswa yang tampil"
                                        @change="alihSemua"
                                    >
                                </th>
                                <th class="w-14">No</th>
                                <th class="min-w-56">Nama siswa</th>
                                <th>Username</th>
                                <th>NISN</th>
                                <th>Jurusan</th>
                                <th>Agama</th>
                                <th class="w-px text-right"><span class="sr-only">Tindakan</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="satu in siswaTampil"
                                :key="satu.id"
                                class="align-middle [&>td]:px-3 [&>td]:py-3 [&>td:first-child]:pl-5 [&>td:last-child]:pr-5"
                                :class="{ 'bg-merek-50': dipilih.includes(satu.id) }"
                            >
                                <td>
                                    <input
                                        type="checkbox"
                                        class="h-5 w-5 align-middle"
                                        :checked="dipilih.includes(satu.id)"
                                        :aria-label="'Pilih ' + satu.nama"
                                        @change="alihPilih(satu.id)"
                                    >
                                </td>
                                <td class="tabular-nums text-slate-600">{{ satu.nomor_absen ?? '-' }}</td>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="flex size-10 shrink-0 items-center justify-center rounded-full text-sm font-semibold"
                                            :class="warnaHuruf(satu.nama)"
                                            aria-hidden="true"
                                        >
                                            {{ hurufAwal(satu.nama) }}
                                        </span>
                                        <span class="min-w-0 font-semibold wrap-break-word">{{ satu.nama }}</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[0.9375rem] text-slate-700">{{ satu.identitas }}</span>
                                </td>
                                <td class="whitespace-nowrap tabular-nums">{{ satu.nomor_induk ?? '-' }}</td>
                                <td class="whitespace-nowrap">
                                    <Lencana v-if="satu.jurusan" warna="biru">{{ satu.jurusan }}</Lencana>
                                    <span v-else class="text-slate-500">-</span>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span v-if="satu.agama">{{ satu.agama }}</span>
                                    <Lencana v-else warna="kuning">Belum diisi</Lencana>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="ubah(satu)">
                                            <Ikon nama="ubah" kelas="h-4 w-4" />
                                            Ubah
                                        </button>
                                        <button
                                            type="button"
                                            class="flex size-11 shrink-0 items-center justify-center rounded-tombol text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                                            :aria-label="'Tindakan lain untuk ' + satu.nama"
                                            title="Tindakan lain"
                                            @click="lembar = satu"
                                        >
                                            <Ikon nama="lainnya" kelas="h-5 w-5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </template>

                <p class="border-t border-slate-200 px-4 py-3 text-sm text-slate-600 sm:px-5">
                    Menampilkan {{ siswaTampil.length }} dari {{ siswa.length }} siswa
                </p>
            </section>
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

        <!-- Lembar ditutup dulu sebelum tanya, supaya tidak ada dua kartu
             bertumpuk. -->
        <KartuPopup v-if="lembar" lembar @tutup="lembar = null">
            <template #judul>
                <div class="mb-4 flex items-start gap-2">
                    <div class="min-w-0 grow">
                        <h2 class="text-lg font-bold tracking-tight wrap-break-word">{{ lembar.nama }}</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ kelasTerpilih.nama }} · {{ lembar.identitas }}</p>
                    </div>
                    <button
                        type="button"
                        class="tombol tombol-kecil w-11 shrink-0 px-0 text-slate-600 hover:bg-slate-100"
                        aria-label="Tutup"
                        title="Tutup"
                        @click="lembar = null"
                    >
                        <Ikon nama="tutup" kelas="h-6 w-6" />
                    </button>
                </div>
            </template>

            <div class="space-y-2">
                <a
                    :href="'/operator/kartu/' + kelasTerpilih.id + '?siswa=' + lembar.id"
                    target="_blank"
                    rel="noopener"
                    class="pilihan-tindakan"
                    @click="lembar = null"
                >
                    <span class="ubin-tindakan bg-merek-50 text-merek-700"><Ikon nama="cetak" /></span>
                    <span class="block font-semibold">Cetak kartu</span>
                </a>
                <button type="button" class="pilihan-tindakan" @click="dariLembar(kataSandiBaru)">
                    <span class="ubin-tindakan bg-merek-50 text-merek-700"><Ikon nama="gembok" /></span>
                    <span class="block min-w-0 grow">
                        <span class="block font-semibold">Buat kata sandi baru</span>
                        <span class="block text-sm text-slate-600">Kartu lamanya jadi tidak berlaku</span>
                    </span>
                </button>
                <button type="button" class="pilihan-tindakan" @click="dariLembar(hapus)">
                    <span class="ubin-tindakan bg-red-50 text-red-700"><Ikon nama="tutup" /></span>
                    <span class="block font-semibold text-red-700">Hapus siswa</span>
                </button>
            </div>
        </KartuPopup>
    </Utama>
</template>
