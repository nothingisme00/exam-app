<script setup>
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import BulatanNama from '../../Komponen/BulatanNama.vue'
import Centang from '../../Komponen/Centang.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import IsianCari from '../../Komponen/IsianCari.vue'
import KakiHalaman from '../../Komponen/KakiHalaman.vue'
import Lencana from '../../Komponen/Lencana.vue'
import PilihJenjang from '../../Komponen/PilihJenjang.vue'
import Utama from '../../Layouts/Utama.vue'
import { pakaiHalaman } from '../../halaman.js'
import { diJenjang } from '../../mapel.js'
import { tanya } from '../../tanya.js'

const props = defineProps({
    daftar: { type: Array, required: true },
    // Jurusan yang sudah tertulis di data siswa dan kelas, misalnya DKV dan TKJ.
    pilihanJurusan: { type: Array, required: true },
    pilihanAgama: { type: Array, required: true },
    // [{ tingkat: 10, nama: 'Kelas X' }].
    pilihanJenjang: { type: Array, required: true },
})

const sunting = ref(null)
const terbuka = ref(false)

const semuaTingkat = computed(() => props.pilihanJenjang.map((satu) => satu.tingkat))

// Mapel umum menyimpan jurusan dan agama kosong. Paling banyak satu terisi.
// Jenjang mulai tercentang semua.
const isian = useForm({ kode: '', nama: '', jurusan: null, agama: null, tingkat: semuaTingkat.value })
    .transform((data) => ({ ...data, tingkat: kirimTingkat(data.tingkat) }))

// Semua jenjang dikirim kosong, supaya mapelnya ikut jenjang yang baru dibuka
// tahun depan.
function kirimTingkat(tingkat) {
    return tingkat.length === semuaTingkat.value.length ? null : tingkat
}

function centangJenjang(tingkat, nyala) {
    isian.tingkat = nyala ? [...isian.tingkat, tingkat] : isian.tingkat.filter((satu) => satu !== tingkat)
}

// Tombol X, XI, XII di daftar langsung tersimpan. Selama menyimpan barisnya
// memakai salinan yang sudah diganti, jadi warnanya berganti saat itu juga dan
// kembali sendiri kalau kirimannya gagal. Ketukan lain menunggu, karena
// kiriman kedua akan membatalkan yang pertama.
const menyimpan = ref(null)

function simpanJenjang(mapel, tingkat) {
    if (menyimpan.value) {
        return
    }

    menyimpan.value = { ...mapel, tingkat }
    router.put(`/operator/mapel/${mapel.id}/jenjang`, { tingkat: kirimTingkat(tingkat) }, {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => (menyimpan.value = null),
    })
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

// Mapel agama yang masih Umum tidak menyaring siswanya, jadi diberi tanda,
// permintaan pemilik produk 28 November 2026.
function belumBeragama(mapel) {
    return ! mapel.jurusan && ! mapel.agama && /agama/i.test(mapel.nama)
}

// Saringan dan cari disamakan dengan halaman Siswa dan Guru, permintaan
// pemilik produk 8 Desember 2026. Semuanya di layar, tanpa bertanya ke server.
const kategoriSaring = ref('semua')
const jurusanSaring = ref(null)
const jenjangSaring = ref(null)
const cari = ref('')

const adaSaringan = computed(() => kategoriSaring.value !== 'semua' || jurusanSaring.value !== null || jenjangSaring.value !== null || cari.value.trim() !== '')

function aturUlang() {
    cari.value = ''
    kategoriSaring.value = 'semua'
    jurusanSaring.value = null
    jenjangSaring.value = null
}

const KATEGORI = [['semua', 'Semua'], ['umum', 'Umum'], ['jurusan', 'Jurusan'], ['agama', 'Agama']]

const mapelTampil = computed(() => {
    const kata = cari.value.trim().toLowerCase()

    return props.daftar.filter((mapel) => {
        const jenis = mapel.jurusan ? 'jurusan' : (mapel.agama ? 'agama' : 'umum')

        return (kategoriSaring.value === 'semua' || kategoriSaring.value === jenis)
            && (jurusanSaring.value === null || jurusanSaring.value === mapel.jurusan)
            && (jenjangSaring.value === null || diJenjang(mapel, jenjangSaring.value))
            && (kata === '' || [mapel.nama, mapel.kode].some((isi) => isi.toLowerCase().includes(kata)))
    })
})
const { halaman, per, awal, tampil, jumlahHalaman } = pakaiHalaman(mapelTampil)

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
    isian.tingkat = mapel.tingkat ?? semuaTingkat.value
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
    <!-- Disamakan dengan halaman Siswa dan Guru, permintaan pemilik produk 8
         Desember 2026: kotak Filter lalu kotak tabel dan daftar kartu di HP. -->
    <Utama judul="Data mata pelajaran" lebar="max-w-none">
        <template #aksi>
            <Link href="/operator/mapel/impor" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="unggah" kelas="h-5 w-5" />
                Impor dari Excel
            </Link>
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
                 dengan Kategori. -->
            <div role="group" aria-labelledby="label-jenjang">
                <p id="label-jenjang" class="text-base font-medium">Jenjang</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <Centang
                        v-for="satu in pilihanJenjang"
                        :key="satu.tingkat"
                        :model-value="isian.tingkat.includes(satu.tingkat)"
                        @update:model-value="centangJenjang(satu.tingkat, $event)"
                    >
                        {{ satu.nama }}
                    </Centang>
                </div>
                <p v-if="isian.errors.tingkat" class="mt-2 text-base text-red-700">{{ isian.errors.tingkat }}</p>
            </div>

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

        <template v-else>
            <KotakDaftar
                judul="Daftar mata pelajaran"
                :jumlah="daftar.length"
                satuan="mapel"
                :aktif="adaSaringan"
                @atur-ulang="aturUlang"
            >
                <template #saringan>
                    <div class="grid gap-x-4 gap-y-3 @xl:grid-cols-2 @5xl:grid-cols-[minmax(0,1fr)_auto_12rem_12rem]">
                        <IsianCari id="cari-mapel" v-model="cari" placeholder="Nama atau kode" />
                        <div class="min-w-0">
                            <p class="label-kecil leading-6">Kategori</p>
                            <!-- Tombolnya boleh menyusut dan dirapatkan di HP, supaya
                                 keempatnya muat di 360 piksel tanpa digeser. -->
                            <div class="segmen mt-2 flex w-full @xl:inline-flex @xl:w-auto" role="group" aria-label="Kategori">
                                <button
                                    v-for="[nilai, label] in KATEGORI"
                                    :key="nilai"
                                    type="button"
                                    class="segmen-butir min-w-0 shrink grow basis-0 justify-center px-2 @xl:basis-auto @xl:px-4"
                                    :class="{ 'segmen-pilih': kategoriSaring === nilai }"
                                    :aria-pressed="kategoriSaring === nilai"
                                    @click="kategoriSaring = nilai"
                                >
                                    {{ label }}
                                </button>
                            </div>
                        </div>
                        <div v-if="pilihanJurusan.length > 1" class="min-w-0">
                            <label for="saring-jurusan" class="label-kecil">Jurusan</label>
                            <select id="saring-jurusan" v-model="jurusanSaring" class="isian mt-2">
                                <option :value="null">Semua jurusan</option>
                                <option v-for="nama in pilihanJurusan" :key="nama" :value="nama">{{ nama }}</option>
                            </select>
                        </div>
                        <div class="min-w-0">
                            <label for="saring-jenjang" class="label-kecil">Jenjang</label>
                            <select id="saring-jenjang" v-model="jenjangSaring" class="isian mt-2">
                                <option :value="null">Semua jenjang</option>
                                <option v-for="satu in pilihanJenjang" :key="satu.tingkat" :value="satu.tingkat">{{ satu.nama }}</option>
                            </select>
                        </div>
                    </div>
                </template>

                <p v-if="mapelTampil.length === 0" class="px-4 py-6 text-base text-slate-600 sm:px-5">
                    Tidak ada mata pelajaran yang cocok.
                </p>

                <!-- Wadah di bawah 62rem memakai daftar kartu, sama dengan halaman
                     Guru. Chrome lama tanpa container query selalu mendapat
                     daftar ini. -->
                <template v-else>
                    <DaftarGerak tag="ul" class="divide-y divide-slate-100 @min-[62rem]:hidden">
                        <li v-for="mapel in tampil" :key="mapel.id" class="flex items-start gap-3 px-4 py-3 sm:px-5">
                            <BulatanNama :nama="mapel.nama" ukuran="size-9" />
                            <div class="min-w-0 grow">
                                <p class="flex flex-wrap items-center gap-x-2 gap-y-1 font-semibold">
                                    <span class="min-w-0 wrap-break-word">{{ mapel.nama }}</span>
                                    <Lencana v-if="belumBeragama(mapel)" warna="kuning">Belum dipilih agamanya</Lencana>
                                </p>
                                <p class="meta">
                                    <span class="font-mono">{{ mapel.kode }}</span>
                                    <span>{{ mapel.jumlah_soal }} soal</span>
                                    <span>{{ mapel.jumlah_paket }} paket tahun ini</span>
                                </p>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <Lencana v-if="mapel.jurusan" warna="biru">{{ mapel.jurusan }}</Lencana>
                                    <Lencana v-else-if="mapel.agama">Agama {{ mapel.agama }}</Lencana>
                                    <span v-else class="text-sm text-slate-600">Umum</span>
                                </div>
                                <!-- Di HP Ubah cukup ikon, supaya sebaris dengan jenjangnya. -->
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                    <PilihJenjang :mapel="menyimpan?.id === mapel.id ? menyimpan : mapel" :pilihan="pilihanJenjang" @ubah="simpanJenjang(mapel, $event)" />
                                    <button type="button" class="tombol tombol-sekunder tombol-kecil max-sm:w-11 max-sm:px-0" @click="ubah(mapel)">
                                        <Ikon nama="ubah" kelas="h-4 w-4" />
                                        <span class="sr-only sm:not-sr-only">Ubah</span>
                                    </button>
                                </div>
                            </div>
                        </li>
                    </DaftarGerak>

                    <table class="hidden w-full border-collapse text-left text-base @min-[62rem]:table">
                        <thead>
                            <tr class="kepala-tabel">
                                <th class="w-12">No</th>
                                <th class="min-w-56">Mata pelajaran</th>
                                <th>Kode</th>
                                <th>Kategori</th>
                                <th>Jenjang</th>
                                <th class="text-right">Soal</th>
                                <th class="text-right">Paket tahun ini</th>
                                <th class="w-px"><span class="sr-only">Tindakan</span></th>
                            </tr>
                        </thead>
                        <DaftarGerak tag="tbody" class="divide-y divide-slate-100">
                            <tr
                                v-for="(mapel, urut) in tampil"
                                :key="mapel.id"
                                class="align-middle [&>td]:px-3 [&>td]:py-3 [&>td:first-child]:pl-5 [&>td:last-child]:pr-5"
                            >
                                <td class="tabular-nums text-slate-600">{{ awal + urut + 1 }}</td>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <BulatanNama :nama="mapel.nama" />
                                        <span class="min-w-0">
                                            <span class="font-semibold wrap-break-word">{{ mapel.nama }}</span>
                                            <Lencana v-if="belumBeragama(mapel)" warna="kuning" class="ml-2">Belum dipilih agamanya</Lencana>
                                        </span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[0.9375rem] text-slate-700">{{ mapel.kode }}</span>
                                </td>
                                <td class="whitespace-nowrap">
                                    <Lencana v-if="mapel.jurusan" warna="biru">{{ mapel.jurusan }}</Lencana>
                                    <Lencana v-else-if="mapel.agama">Agama {{ mapel.agama }}</Lencana>
                                    <span v-else>Umum</span>
                                </td>
                                <td>
                                    <PilihJenjang :mapel="menyimpan?.id === mapel.id ? menyimpan : mapel" :pilihan="pilihanJenjang" @ubah="simpanJenjang(mapel, $event)" />
                                </td>
                                <td class="text-right tabular-nums">{{ mapel.jumlah_soal }}</td>
                                <td class="text-right tabular-nums">{{ mapel.jumlah_paket }}</td>
                                <td class="whitespace-nowrap text-right">
                                    <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="ubah(mapel)">
                                        <Ikon nama="ubah" kelas="h-4 w-4" />
                                        Ubah
                                    </button>
                                </td>
                            </tr>
                        </DaftarGerak>
                    </table>

                    <KakiHalaman v-model:halaman="halaman" v-model:per="per" :awal="awal" :tampil="tampil.length" :jumlah="mapelTampil.length" :jumlah-halaman="jumlahHalaman" satuan="mapel" />
                </template>
            </KotakDaftar>
        </template>
    </Utama>
</template>
