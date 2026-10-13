<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { sebutUjian } from '../../sebutan.js'

// Guru membuat paketnya sendiri sejak 3 Oktober 2026: mapel, jenis ujian,
// dan kelas tujuan. Durasi dan jumlah soal diwarisi dari ketentuan jenis
// ujian yang ditetapkan operator, dan di sini hanya ditampilkan. Sejak 10
// Oktober 2026 paket belum bisa dibuat selama target soalnya belum ada.
const props = defineProps({
    adaTahunAjaran: { type: Boolean, required: true },
    mapel: { type: Array, required: true },
    jenisUjian: { type: Array, required: true },
    // Tiap butir { tingkat: 10, nama: 'Kelas X', kelas: [{ id, nama }] }.
    jenjang: { type: Array, required: true },
    // Ketentuan tiap jenis ujian dari operator. Jenis yang belum ditetapkan
    // tidak ada di sini.
    ketentuan: { type: Array, required: true },
})

const isian = useForm({
    nama: '',
    mapel_id: props.mapel.length === 1 ? props.mapel[0].id : null,
    jenis_ujian: props.jenisUjian.at(-1),
    kelas_ids: [],
})

// Mapel jurusan hanya untuk kelas jurusannya, keputusan pemilik produk 13
// Oktober 2026. Kotak mapel dipilah Umum, DKV, TKJ hanya kalau operator sudah
// mengisi mapel jurusan. Kalau belum, kotaknya polos seperti dulu.
const kelompokMapel = computed(() => {
    if (! props.mapel.some((satu) => satu.jurusan)) {
        return null
    }

    const jurusan = [...new Set(props.mapel.map((satu) => satu.jurusan).filter(Boolean))].sort()

    return [
        { judul: 'Umum', mapel: props.mapel.filter((satu) => ! satu.jurusan) },
        ...jurusan.map((nama) => ({ judul: nama, mapel: props.mapel.filter((satu) => satu.jurusan === nama) })),
    ].filter((kelompok) => kelompok.mapel.length)
})

const jurusanMapel = computed(() => props.mapel.find((satu) => satu.id === isian.mapel_id)?.jurusan ?? null)

const jenjangTampil = computed(() => jurusanMapel.value === null
    ? props.jenjang
    : props.jenjang
        .map((satu) => ({ ...satu, kelas: satu.kelas.filter((kelas) => kelas.jurusan === jurusanMapel.value) }))
        .filter((satu) => satu.kelas.length))

// Kelas yang tersaring saat mapel diganti ikut dilepas, supaya tidak terkirim
// tanpa terlihat.
watch(jenjangTampil, (baru) => {
    const tampil = baru.flatMap((satu) => satu.kelas.map((kelas) => kelas.id))
    isian.kelas_ids = isian.kelas_ids.filter((id) => tampil.includes(id))
})

// Semua kelas satu paket wajib satu jenjang. Memilih kelas dari jenjang lain
// mengganti pilihan, bukan menambah, supaya server tidak perlu menolaknya.
const tingkatTerpilih = computed(() => jenjangTampil.value.find((satu) => satu.kelas.some((kelas) => isian.kelas_ids.includes(kelas.id))))

function pilihKelas(tingkat, id) {
    if (tingkatTerpilih.value && tingkatTerpilih.value.tingkat !== tingkat) {
        isian.kelas_ids = [id]

        return
    }

    isian.kelas_ids = isian.kelas_ids.includes(id)
        ? isian.kelas_ids.filter((satu) => satu !== id)
        : [...isian.kelas_ids, id]
}

function pilihSemua(satu) {
    isian.kelas_ids = satu.kelas.map((kelas) => kelas.id)
}

// Nama paket terisi sendiri dari jenis, mapel, dan jenjang, misalnya
// "UTS - Matematika - Kelas X". Begitu guru mengubahnya sendiri, isian
// otomatis berhenti.
const namaUsulan = computed(() => [
    sebutUjian(isian.jenis_ujian),
    props.mapel.find((satu) => satu.id === isian.mapel_id)?.nama,
    tingkatTerpilih.value?.nama,
].filter(Boolean).join(' - '))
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

    return [
        ['Target soal', satu.jumlah_soal_ditulis],
        ['Dikerjakan siswa', dikerjakan],
        ['Pengacak', satu.jumlah_soal_ditulis - dikerjakan],
        ['Durasi', satu.durasi_menit ? satu.durasi_menit + ' menit' : '-'],
    ]
})

// Ketentuan diperiksa paling dulu, karena hanya operator yang bisa
// memperbaikinya, jadi guru tahu sebelum sempat mengisi apapun.
const kurang = computed(() => {
    if (! ketentuanTerpilih.value) return 'Operator belum menetapkan jumlah soal ' + sebutUjian(isian.jenis_ujian)
    if (! isian.mapel_id) return 'Pilih mapel'
    if (! isian.kelas_ids.length) return 'Pilih kelas'

    return null
})
</script>

<template>
    <Utama judul="Paket baru" lebar="max-w-3xl">
        <template #aksi>
            <Link href="/guru/paket" class="tombol tombol-sekunder tombol-kecil">Batal</Link>
        </template>

        <Kosong v-if="! adaTahunAjaran || ! jenjang.length" judul="Belum ada kelas" ikon="kelas">
            Operator belum memasukkan data kelas dan siswa.
        </Kosong>

        <Kosong v-else-if="! mapel.length" judul="Belum ada mata pelajaran" ikon="mapel">
            Operator belum memasukkan daftar mata pelajaran.
        </Kosong>

        <form v-else class="kartu space-y-6" @submit.prevent="isian.post('/guru/paket')">
            <Isian v-slot="{ id, salah }" v-model="isian.mapel_id" label="Mata pelajaran" :kesalahan="isian.errors.mapel_id">
                <select :id="id" v-model="isian.mapel_id" class="isian mt-2" :class="{ 'isian-salah': salah }">
                    <option :value="null" disabled>Pilih mapel</option>
                    <template v-if="kelompokMapel">
                        <optgroup v-for="kelompok in kelompokMapel" :key="kelompok.judul" :label="kelompok.judul">
                            <option v-for="satu in kelompok.mapel" :key="satu.id" :value="satu.id">{{ satu.nama }}</option>
                        </optgroup>
                    </template>
                    <template v-else>
                        <option v-for="satu in mapel" :key="satu.id" :value="satu.id">{{ satu.nama }}</option>
                    </template>
                </select>
            </Isian>

            <fieldset>
                <legend class="text-base font-medium">Jenis ujian</legend>
                <div class="mt-2 flex gap-2">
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
                </dl>

                <p v-if="isian.errors.jenis_ujian" class="mt-2 text-base text-red-700">{{ isian.errors.jenis_ujian }}</p>
            </fieldset>

            <fieldset>
                <legend class="text-base font-medium">Untuk kelas</legend>

                <!-- Satu paket satu jenjang. Jenjang lain memudar begitu satu
                     kelas dipilih, tetapi tetap bisa diklik untuk mengganti
                     pilihan. Pengganti kalimat "Boleh lebih dari satu kelas,
                     asal satu jenjang." yang dinilai pemilik produk lebay. -->
                <p v-if="! jenjangTampil.length" class="mt-2 text-base text-slate-600">Belum ada kelas {{ jurusanMapel }}.</p>

                <div
                    v-for="satu in jenjangTampil"
                    :key="satu.tingkat"
                    class="mt-4 transition-opacity duration-150 hover:opacity-100 motion-reduce:transition-none"
                    :class="{ 'opacity-50': tingkatTerpilih && tingkatTerpilih.tingkat !== satu.tingkat }"
                >
                    <div class="flex items-center justify-between gap-3">
                        <p class="label-kecil">{{ satu.nama }}</p>
                        <button
                            v-if="satu.kelas.length > 1"
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil"
                            :aria-label="'Pilih semua ' + satu.nama"
                            @click="pilihSemua(satu)"
                        >
                            Pilih semua
                        </button>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button
                            v-for="kelas in satu.kelas"
                            :key="kelas.id"
                            type="button"
                            class="tombol tombol-kecil"
                            :class="isian.kelas_ids.includes(kelas.id) ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="isian.kelas_ids.includes(kelas.id)"
                            @click="pilihKelas(satu.tingkat, kelas.id)"
                        >
                            {{ kelas.nama }}
                        </button>
                    </div>
                </div>

                <p v-if="isian.errors.kelas_ids" class="mt-2 text-base text-red-700">{{ isian.errors.kelas_ids }}</p>
            </fieldset>

            <Isian v-model="isian.nama" label="Nama paket" :kesalahan="isian.errors.nama" />

            <button type="submit" class="tombol tombol-utama w-full sm:w-auto" :disabled="isian.processing || kurang !== null">
                {{ kurang ?? 'Buat paket lalu tulis soal' }}
            </button>
        </form>
    </Utama>
</template>
