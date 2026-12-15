<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref, useTemplateRef, watch } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import PilihMapel from '../../Komponen/PilihMapel.vue'
import PilihSasaran from '../../Komponen/PilihSasaran.vue'
import Utama from '../../Layouts/Utama.vue'
import { layarXl } from '../../layar.js'
import { kelompokkanMapel, namaPaket, sasaranKelompok } from '../../mapel.js'
import { sebutUjian } from '../../sebutan.js'
import { durasiUntuk } from '../../setoran.js'
import { NAMA as NAMA_TIPE, tipeBoleh } from '../../soal/tipe.js'

// Guru membuat paketnya sendiri sejak 3 Oktober 2026: mapel, jenis ujian,
// dan kelas tujuan. Durasi dan jumlah soal diwarisi dari ketentuan jenis
// ujian yang ditetapkan operator, dan di sini hanya ditampilkan. Sejak 10
// Oktober 2026 paket belum bisa dibuat selama target soalnya belum ada.
// Ulangan harian tanpa ketentuan, durasinya diisi saat dijadwalkan.
//
// Sejak 15 Desember 2026 bentuknya mengikuti gambar pemilik produk: tiga kartu
// bernomor, lalu kartu Ringkasan bertombol Buat paket di kolom kanan mulai
// 1280 piksel dan di bilah bawah di bawahnya. Jenjang, mapel, dan kelas satu
// kartu Untuk siapa, karena siswa yang ikut ditentukan mapelnya.
const props = defineProps({
    adaTahunAjaran: { type: Boolean, required: true },
    mapel: { type: Array, required: true },
    jenisUjian: { type: Array, required: true },
    // Bentuknya lihat Komponen/PilihSasaran.vue.
    jenjang: { type: Array, required: true },
    // Ketentuan tiap jenis ujian dari operator. Jenis yang belum ditetapkan
    // tidak ada di sini.
    ketentuan: { type: Array, required: true },
    // Dari kartu Buat paket di beranda guru.
    jenisAwal: { type: String, default: null },
})

const isian = useForm({
    nama: '',
    mapel_id: props.mapel.length === 1 ? props.mapel[0].id : null,
    jenis_ujian: props.jenisAwal ?? props.jenisUjian.at(-1),
    kelas_ids: [],
    kkm: '',
})

const mapelTerpilih = computed(() => props.mapel.find((satu) => satu.id === isian.mapel_id) ?? null)

// Jurusan yang sudah diketuk langsung menyaring kelas walaupun mapelnya belum.
const pilihMapel = useTemplateRef('pilihMapel')
const kelompok = computed(() => pilihMapel.value?.kelompok ?? null)
const mapelTujuan = computed(() => mapelTerpilih.value ?? sasaranKelompok(kelompok.value))

const tingkat = ref(null)
const jenjangTerpilih = computed(() => props.jenjang.find((satu) => satu.tingkat === tingkat.value) ?? null)
const sasaran = useTemplateRef('sasaran')
const jumlahSiswa = computed(() => sasaran.value?.jumlahSiswa ?? 0)

// Nama paket terisi sendiri dari jenis, mapel, dan kelas tujuan, misalnya
// "UTS - Matematika - Kelas X" atau "UAS - Matematika - X DKV + X SPA".
// Begitu guru mengubahnya sendiri, isian otomatis berhenti.
const namaUsulan = computed(() => namaPaket(
    sebutUjian(isian.jenis_ujian),
    mapelTujuan.value,
    jenjangTerpilih.value,
    isian.kelas_ids,
))
const namaDiubah = ref(false)

isian.nama = namaUsulan.value
watch(namaUsulan, (baru) => {
    if (! namaDiubah.value) {
        isian.nama = baru
    }
})
watch(() => isian.nama, (baru) => (namaDiubah.value = baru !== namaUsulan.value))

// Angka milik operator, di sini hanya diberitahukan supaya guru tahu bebannya
// sebelum mulai menulis. Paketnya lahir membawa angka ini, dan operator masih
// bisa mengubahnya sampai paket dikunci. Labelnya sama dengan halaman Setoran
// soal milik operator. Dulu satu kalimat, dan pemilik produk menilainya
// terlalu gamblang.
//
// Pengacak adalah soal yang ditulis tetapi tidak dikerjakan semua siswa:
// guru menulis 30, siswa mengerjakan 25, jadi 5 soal diundi per siswa.
// Dikerjakan yang kosong berarti semua soal.
const ketentuanTerpilih = computed(() => props.ketentuan.find(
    (butir) => butir.jenis_ujian === isian.jenis_ujian && butir.jumlah_soal_ditulis,
))

const rincianKetentuan = computed(() => {
    const satu = ketentuanTerpilih.value

    if (! satu) {
        return null
    }

    const dikerjakan = satu.jumlah_soal_dikerjakan ?? satu.jumlah_soal_ditulis
    // Sebelum jenjang dipilih, yang tampil durasi umum.
    const durasi = durasiUntuk(satu, tingkat.value)

    return {
        ditulis: satu.jumlah_soal_ditulis,
        dikerjakan,
        durasi,
        kotak: [
            ['Target soal', satu.jumlah_soal_ditulis],
            ['Dikerjakan siswa', dikerjakan],
            ['Pengacak', satu.jumlah_soal_ditulis - dikerjakan],
            ['Durasi', durasi ?? '-', durasi ? 'menit' : ''],
        ],
    }
})

// Kosong berarti semua tipe boleh, jadi tidak ada yang perlu diberitahukan.
const tipeDibatasi = computed(() => ketentuanTerpilih.value?.jenis_soal_boleh?.length
    ? tipeBoleh(ketentuanTerpilih.value.jenis_soal_boleh).map((satu) => NAMA_TIPE[satu])
    : [])

// Alasan tombol Buat paket masih mati, ditulis di dekat tombolnya seperti
// tombol Kirim di halaman paket. Ketentuan diperiksa paling dulu, karena
// hanya operator yang bisa memperbaikinya. Ulangan harian tidak punya
// ketentuan operator.
const kurang = computed(() => {
    if (isian.jenis_ujian !== 'UH' && ! ketentuanTerpilih.value) return 'Operator belum menetapkan jumlah soal ' + sebutUjian(isian.jenis_ujian)
    if (tingkat.value === null) return 'Pilih jenjang'
    if (! isian.mapel_id) return 'Pilih mapel'
    if (! isian.kelas_ids.length) return 'Pilih kelas'

    return null
})

const bisaDibuat = computed(() => props.adaTahunAjaran && props.jenjang.length > 0 && props.mapel.length > 0)

// Sekolah tanpa mapel jurusan dan agama tidak punya pilihan Mapel untuk.
const adaKelompok = kelompokkanMapel(props.mapel) !== null

const rangkuman = computed(() => {
    return [
        ['Jenjang', jenjangTerpilih.value?.nama],
        ...(adaKelompok ? [['Mapel untuk', sasaranKelompok(kelompok.value) ? 'Jurusan ' + kelompok.value : kelompok.value]] : []),
        ['Mapel', mapelTerpilih.value?.nama],
        ['Jenis', sebutUjian(isian.jenis_ujian)],
        ...(rincianKetentuan.value
            ? [
                ['Soal', rincianKetentuan.value.ditulis + ' ditulis · ' + rincianKetentuan.value.dikerjakan + ' dikerjakan'],
                ['Durasi', rincianKetentuan.value.durasi && rincianKetentuan.value.durasi + ' menit'],
            ]
            : []),
    ]
})
</script>

<template>
    <Utama judul="Paket baru" lebar="max-w-4xl" samping-menempel>
        <!-- Mulai 1280 piksel Batal ada di kartu Ringkasan. -->
        <template v-if="! bisaDibuat || ! layarXl" #aksi>
            <Link href="/guru/paket" class="tombol tombol-sekunder tombol-kecil">Batal</Link>
        </template>

        <Kosong v-if="! adaTahunAjaran || ! jenjang.length" judul="Belum ada kelas" ikon="kelas">
            Operator belum memasukkan data kelas dan siswa.
        </Kosong>

        <Kosong v-else-if="! mapel.length" judul="Belum ada mata pelajaran" ikon="mapel">
            Operator belum memasukkan daftar mata pelajaran.
        </Kosong>

        <!-- Tombol Buat paket ada di kartu Ringkasan atau bilah bawah, di luar
             formulir, jadi formulirnya diberi id dan tombolnya menunjuk ke sini. -->
        <form v-else id="formulir-paket" class="space-y-5" @submit.prevent="isian.post('/guru/paket')">
            <section class="kartu space-y-5">
                <h2 class="flex items-center gap-3 text-lg font-semibold">
                    <span class="nomor-langkah" aria-hidden="true">1</span>
                    Untuk siapa
                </h2>

                <!-- Urutan Jenjang, Mata pelajaran, Kelas, permintaan pemilik
                     produk 13 November 2026: jenjang yang dipilih pertama
                     duduk paling atas. Kotak mapel lewat celah PilihSasaran. -->
                <PilihSasaran
                    ref="sasaran"
                    v-model:kelas-ids="isian.kelas_ids"
                    v-model:tingkat="tingkat"
                    :jenjang="jenjang"
                    :mapel="mapelTujuan"
                    :kesalahan="isian.errors.kelas_ids"
                >
                    <PilihMapel ref="pilihMapel" v-model="isian.mapel_id" :mapel="mapel" :jenjang="jenjangTerpilih" :kesalahan="isian.errors.mapel_id" />
                </PilihSasaran>
            </section>

            <section class="kartu space-y-5">
                <h2 class="flex items-center gap-3 text-lg font-semibold">
                    <span class="nomor-langkah" aria-hidden="true">2</span>
                    Ujian
                </h2>

                <fieldset>
                    <legend class="text-base font-medium">Jenis ujian</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button
                            v-for="satu in jenisUjian"
                            :key="satu"
                            type="button"
                            class="tombol tombol-sekunder px-3 sm:px-5"
                            :class="{ 'pilihan-nyala': isian.jenis_ujian === satu }"
                            :aria-pressed="isian.jenis_ujian === satu"
                            @click="isian.jenis_ujian = satu"
                        >
                            {{ sebutUjian(satu) }}
                        </button>
                    </div>

                    <p v-if="isian.errors.jenis_ujian" class="mt-2 text-base text-red-700">{{ isian.errors.jenis_ujian }}</p>
                </fieldset>

                <div v-if="rincianKetentuan" class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <p class="flex items-center gap-2 text-sm text-slate-600">
                        <Ikon nama="info" kelas="h-5 w-5 shrink-0" />
                        Ketentuan dari operator
                    </p>

                    <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-4 sm:grid-cols-4">
                        <!-- Kalau labelnya terlipat dua baris, angkanya didorong
                             ke bawah supaya tetap sejajar. -->
                        <div v-for="[label, nilai, satuan] in rincianKetentuan.kotak" :key="label" class="flex flex-col justify-between">
                            <dt class="text-sm text-slate-600">{{ label }}</dt>
                            <dd class="text-xl font-semibold tabular-nums">
                                {{ nilai }}
                                <span v-if="satuan" class="text-sm font-normal text-slate-600">{{ satuan }}</span>
                            </dd>
                        </div>
                    </dl>

                    <div v-if="tipeDibatasi.length" class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-4">
                        <span class="mr-1 text-sm text-slate-600">Tipe soal</span>
                        <span
                            v-for="satu in tipeDibatasi"
                            :key="satu"
                            class="rounded-full border border-slate-200 bg-white px-3 py-1 text-sm font-medium"
                        >{{ satu }}</span>
                    </div>
                </div>
            </section>

            <section class="kartu space-y-5">
                <h2 class="flex items-center gap-3 text-lg font-semibold">
                    <span class="nomor-langkah" aria-hidden="true">3</span>
                    Identitas paket
                </h2>

                <Isian v-model="isian.nama" label="Nama paket" :kesalahan="isian.errors.nama" />

                <!-- KKM diisi guru, 8 Desember 2026. Hanya untuk menghitung siswa
                     di bawahnya di beranda dan rekap, tidak mengubah nilai. -->
                <Isian v-slot="{ id, salah }" v-model="isian.kkm" label="KKM (opsional)" :kesalahan="isian.errors.kkm">
                    <input
                        :id="id"
                        v-model="isian.kkm"
                        type="text"
                        inputmode="numeric"
                        maxlength="3"
                        placeholder="Contoh: 75"
                        autocomplete="off"
                        class="isian mt-2 sm:max-w-40"
                        :class="{ 'isian-salah': salah }"
                    >
                </Isian>
            </section>
        </form>

        <!-- Hanya satu dari Ringkasan dan bilah bawah yang digambar, supaya
             tombol Buat paket tidak muncul dua kali. -->
        <template v-if="bisaDibuat && layarXl" #samping>
            <section class="kartu space-y-4">
                <div>
                    <h2 class="text-xs font-semibold tracking-[.06em] text-slate-500 uppercase">Ringkasan paket</h2>
                    <p class="mt-1 text-base font-semibold wrap-anywhere">{{ isian.nama }}</p>
                </div>

                <dl class="space-y-2 text-sm">
                    <div v-for="[label, nilai] in rangkuman" :key="label" class="flex justify-between gap-3">
                        <dt class="shrink-0 text-slate-600">{{ label }}</dt>
                        <dd class="min-w-0 text-right font-medium wrap-anywhere tabular-nums">{{ nilai || '-' }}</dd>
                    </div>
                </dl>

                <dl class="grid grid-cols-2 gap-2">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                        <dt class="text-sm text-slate-600">Kelas</dt>
                        <dd class="text-xl font-semibold tabular-nums">{{ isian.kelas_ids.length }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                        <dt class="text-sm text-slate-600">Peserta</dt>
                        <dd class="text-xl font-semibold tabular-nums">{{ jumlahSiswa }}</dd>
                    </div>
                </dl>

                <div>
                    <!-- Tanpa ini guru tidak tahu kenapa tombolnya mati. Selalu
                         satu tulisan, supaya tombolnya tidak bergeser. -->
                    <p
                        class="flex items-center gap-2 text-sm font-medium"
                        :class="kurang ? 'text-amber-800' : 'text-emerald-700'"
                        role="status"
                    >
                        <Ikon :nama="kurang ? 'info' : 'centang'" kelas="h-5 w-5 shrink-0" />
                        {{ kurang ?? 'Isian sudah lengkap' }}
                    </p>

                    <button
                        type="submit"
                        form="formulir-paket"
                        class="tombol tombol-utama mt-3 w-full"
                        :disabled="isian.processing || kurang !== null"
                    >
                        Buat paket
                    </button>
                    <Link href="/guru/paket" class="tombol tombol-sekunder tombol-kecil mt-2 w-full">Batal</Link>
                </div>
            </section>
        </template>

        <template v-if="bisaDibuat && ! layarXl" #kaki>
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p v-if="isian.kelas_ids.length" class="text-base tabular-nums">
                        <span class="font-semibold">{{ jumlahSiswa }} siswa</span>
                        <span class="text-slate-600"> · {{ isian.kelas_ids.length }} kelas</span>
                    </p>
                    <!-- Tanpa ini guru tidak tahu kenapa tombolnya mati. -->
                    <p v-if="kurang" class="text-sm text-slate-600">{{ kurang }}</p>
                </div>

                <button
                    type="submit"
                    form="formulir-paket"
                    class="tombol tombol-utama shrink-0"
                    :disabled="isian.processing || kurang !== null"
                >
                    Buat paket
                </button>
            </div>
        </template>
    </Utama>
</template>
