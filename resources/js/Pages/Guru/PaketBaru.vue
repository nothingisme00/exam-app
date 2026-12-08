<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref, useTemplateRef, watch } from 'vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import PilihMapel from '../../Komponen/PilihMapel.vue'
import PilihSasaran from '../../Komponen/PilihSasaran.vue'
import Utama from '../../Layouts/Utama.vue'
import { namaPaket } from '../../mapel.js'
import { sebutUjian } from '../../sebutan.js'
import { durasiUntuk } from '../../setoran.js'
import { tulisTipe } from '../../soal/tipe.js'

// Guru membuat paketnya sendiri sejak 3 Oktober 2026: mapel, jenis ujian,
// dan kelas tujuan. Durasi dan jumlah soal diwarisi dari ketentuan jenis
// ujian yang ditetapkan operator, dan di sini hanya ditampilkan. Sejak 10
// Oktober 2026 paket belum bisa dibuat selama target soalnya belum ada.
// Ulangan harian tanpa ketentuan, durasinya diisi saat dijadwalkan.
//
// Sejak 13 November 2026 dua kartu berjudul dan tombol di bilah bawah, atas
// permintaan pemilik produk supaya rapi. Jenjang, mapel, dan kelas satu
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

const tingkat = ref(null)
const jenjangTerpilih = computed(() => props.jenjang.find((satu) => satu.tingkat === tingkat.value) ?? null)
const sasaran = useTemplateRef('sasaran')
const jumlahSiswa = computed(() => sasaran.value?.jumlahSiswa ?? 0)

// Nama paket terisi sendiri dari jenis, mapel, dan kelas tujuan, misalnya
// "UTS - Matematika - Kelas X" atau "UAS - Matematika - X DKV + X SPA".
// Begitu guru mengubahnya sendiri, isian otomatis berhenti.
const namaUsulan = computed(() => namaPaket(
    sebutUjian(isian.jenis_ujian),
    mapelTerpilih.value,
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

    return [
        ['Target soal', satu.jumlah_soal_ditulis],
        ['Dikerjakan siswa', dikerjakan],
        ['Pengacak', satu.jumlah_soal_ditulis - dikerjakan],
        ['Durasi', durasi ? durasi + ' menit' : '-'],
    ]
})

// Alasan tombol Buat paket masih mati, ditulis kecil di bilah bawah seperti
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
</script>

<template>
    <Utama atas-judul="Paket ujian" judul="Paket baru" lebar="max-w-3xl">
        <template #aksi>
            <Link href="/guru/paket" class="tombol tombol-sekunder tombol-kecil">Batal</Link>
        </template>

        <Kosong v-if="! adaTahunAjaran || ! jenjang.length" judul="Belum ada kelas" ikon="kelas">
            Operator belum memasukkan data kelas dan siswa.
        </Kosong>

        <Kosong v-else-if="! mapel.length" judul="Belum ada mata pelajaran" ikon="mapel">
            Operator belum memasukkan daftar mata pelajaran.
        </Kosong>

        <form v-else id="formulir-paket" class="space-y-4" @submit.prevent="isian.post('/guru/paket')">
            <section class="kartu space-y-5">
                <h2 class="text-lg font-semibold">Untuk siapa</h2>

                <!-- Urutan Jenjang, Mata pelajaran, Kelas, permintaan pemilik
                     produk 13 November 2026: jenjang yang dipilih pertama
                     duduk paling atas. Kotak mapel lewat celah PilihSasaran. -->
                <PilihSasaran
                    ref="sasaran"
                    v-model:kelas-ids="isian.kelas_ids"
                    v-model:tingkat="tingkat"
                    :jenjang="jenjang"
                    :mapel="mapelTerpilih"
                    :kesalahan="isian.errors.kelas_ids"
                    :ringkasan="false"
                >
                    <PilihMapel v-model="isian.mapel_id" :mapel="mapel" :jenjang="jenjangTerpilih" :kesalahan="isian.errors.mapel_id" />
                </PilihSasaran>
            </section>

            <section class="kartu space-y-5">
                <h2 class="text-lg font-semibold">Ujian</h2>

                <fieldset>
                    <legend class="text-base font-medium">Jenis ujian</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button
                            v-for="satu in jenisUjian"
                            :key="satu"
                            type="button"
                            class="tombol grow sm:grow-0"
                            :class="isian.jenis_ujian === satu ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="isian.jenis_ujian === satu"
                            @click="isian.jenis_ujian = satu"
                        >
                            {{ sebutUjian(satu) }}
                        </button>
                    </div>

                    <dl v-if="rincianKetentuan" class="mt-3 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 sm:grid-cols-4">
                        <!-- Kalau labelnya terlipat dua baris, angkanya didorong
                             ke bawah supaya tetap sejajar. -->
                        <div v-for="[label, nilai] in rincianKetentuan" :key="label" class="flex flex-col justify-between">
                            <dt class="text-sm text-slate-600">{{ label }}</dt>
                            <dd class="text-base font-medium tabular-nums">{{ nilai }}</dd>
                        </div>

                        <!-- Selebar kotak, karena namanya bisa empat tipe. -->
                        <div v-if="ketentuanTerpilih.jenis_soal_boleh?.length" class="col-span-2 sm:col-span-4">
                            <dt class="text-sm text-slate-600">Tipe soal</dt>
                            <dd class="text-base font-medium">{{ tulisTipe(ketentuanTerpilih.jenis_soal_boleh) }}</dd>
                        </div>
                    </dl>

                    <p v-if="isian.errors.jenis_ujian" class="mt-2 text-base text-red-700">{{ isian.errors.jenis_ujian }}</p>
                </fieldset>

                <Isian v-model="isian.nama" label="Nama paket" :kesalahan="isian.errors.nama" />

                <!-- KKM diisi guru, 8 Desember 2026. Hanya untuk menghitung siswa
                     di bawahnya di beranda dan rekap, tidak mengubah nilai. -->
                <Isian v-slot="{ id, salah }" v-model="isian.kkm" label="KKM" :kesalahan="isian.errors.kkm">
                    <input
                        :id="id"
                        v-model="isian.kkm"
                        type="text"
                        inputmode="numeric"
                        maxlength="3"
                        placeholder="Tidak wajib"
                        autocomplete="off"
                        class="isian mt-2 sm:max-w-40"
                        :class="{ 'isian-salah': salah }"
                    >
                </Isian>
            </section>
        </form>

        <template v-if="bisaDibuat" #kaki>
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
