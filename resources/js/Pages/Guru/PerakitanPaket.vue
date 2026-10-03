<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, ref, useTemplateRef, watch } from 'vue'
import DaftarSoal from '../../Komponen/DaftarSoal.vue'
import NomorSoal from '../../Komponen/NomorSoal.vue'
import TulisSoal from '../../Komponen/TulisSoal.vue'
import Utama from '../../Layouts/Utama.vue'
import { sebutUjian } from '../../sebutan.js'
import { tanya } from '../../tanya.js'

const props = defineProps({
    paket: { type: Object, required: true },
    bisaDiubah: { type: Boolean, required: true },
    isiTersegel: { type: Boolean, default: false },
    ringkasan: { type: Object, default: () => ({ jumlah_soal: 0, total_bobot: 0 }) },
    soal: { type: Array, required: true },
    cerita: { type: Array, default: () => [] },
})

const SEBUTAN_JENIS = { pg: 'Pilihan ganda', pgk: 'PG kompleks', esai: 'Esai' }

const alamat = '/guru/paket/' + props.paket.id

const susunan = ref(props.soal.map((satu) => ({ ...satu })))

// Cerita ditulis langsung di formulir tulis soal. Di sini hanya jumlah soal
// tiap cerita dan hapusnya, dari judul cerita di daftar soal.
const tulis = useTemplateRef('tulis')

const ceritaLengkap = computed(() => props.cerita.map((satu) => ({
    ...satu,
    jumlah: susunan.value.filter((soal) => soal.stimulus_id === satu.id).length,
})))

async function hapusCerita(satu) {
    if (await tanya('Hapus ' + satu.nama + '? Soalnya tetap ada dan jadi soal lepas.', { tombol: 'Hapus', bahaya: true })) {
        router.delete(alamat + '/cerita/' + satu.id, { preserveScroll: true })
    }
}

// Urutan soal yang ditampilkan di pratinjau lewat papan nomor. Dikosongkan
// tiap kali daftar soal berubah, karena urutannya bisa bergeser.
const dilihat = ref(null)
const soalDilihat = computed(() => (dilihat.value === null ? null : { ...susunan.value[dilihat.value], nomor: dilihat.value + 1 }))

watch(() => props.soal, (baru) => {
    susunan.value = baru.map((satu) => ({ ...satu }))
    dilihat.value = null
})

// Target dari operator, boleh kosong. Tanpa target cukup berisi satu soal.
const target = computed(() => props.paket.jumlah_soal_ditulis ?? 1)
const dikerjakan = computed(() => props.paket.jumlah_soal_dikerjakan ?? susunan.value.length)

// Hitungan per jenis, misalnya "8 PG · 1 esai". Jenis yang nol tidak disebut.
const perJenis = computed(() => Object.entries(SEBUTAN_JENIS)
    .map(([kunci, nama]) => ({ nama, jumlah: susunan.value.filter((satu) => satu.jenis === kunci).length }))
    .filter((satu) => satu.jumlah > 0)
    .map((satu) => satu.jumlah + ' ' + satu.nama)
    .join(' · '))

const angka = (nilai) => Number(nilai.toFixed(2)).toLocaleString('id-ID')

// Alasan tombol Kirim masih mati, atau null kalau sudah boleh. Aturannya sama
// dengan Guru\PaketUjianController::ajukan dan App\Support\BobotOtomatis,
// yang tetap jadi penjaga terakhir. Soal yang setengah ditulis ikut menahan,
// karena hilang begitu paketnya terkirim.
const alasanBelumKirim = computed(() => {
    const jumlah = susunan.value.length

    if (jumlah === 0) {
        return 'Belum ada soal'
    }

    if (jumlah < target.value) {
        return 'Baru ' + jumlah + ' dari ' + target.value + ' soal'
    }

    const esai = susunan.value.filter((satu) => satu.jenis === 'esai')
    const skorEsai = esai.reduce((total, satu) => total + Number(satu.bobot), 0)

    if (dikerjakan.value > esai.length && skorEsai >= 100) {
        return 'Skor esai sudah ' + angka(skorEsai) + ', kurangi supaya soal lain bernilai'
    }

    if (tulis.value?.adaIsian) {
        return 'Simpan dulu soal yang sedang ditulis'
    }

    return null
})

// Urutan dan soal yang tidak diacak tersimpan sendiri begitu diubah. Bobot tidak lagi diatur
// guru, operator yang menghitungnya saat mengunci paket.
function ubahSusunan(baru) {
    susunan.value = baru
    router.put(alamat + '/susun', {
        soal: baru.map((satu) => ({ id: satu.id, tetap: satu.tetap })),
    }, { preserveScroll: true })
}

async function keluarkan(satu) {
    if (await tanya('Keluarkan soal ini?', { tombol: 'Keluarkan', bahaya: true })) {
        router.delete(alamat + '/soal/' + satu.id, { preserveScroll: true })
    }
}

async function hapusPaket() {
    const jumlah = susunan.value.length

    if (await tanya('Hapus ' + props.paket.nama + (jumlah ? ' beserta ' + jumlah + ' soalnya' : '') + '? Tidak bisa dibatalkan.', { tombol: 'Hapus', bahaya: true })) {
        router.delete(alamat)
    }
}

async function kirim() {
    if (await tanya('Kirim ' + susunan.value.length + ' soal ke operator? Isinya dikunci selama diperiksa.', { tombol: 'Kirim' })) {
        router.post(alamat + '/ajukan')
    }
}
</script>

<template>
    <Utama
        :judul="paket.nama"
        :keterangan="[paket.mapel, paket.jenjang, sebutUjian(paket.jenis_ujian)].filter(Boolean).join(' · ')"
        :lebar="bisaDiubah ? 'max-w-6xl' : 'max-w-4xl'"
    >
        <!-- Satu pita saja dan tanpa langkah. Kembali ke daftar paket lewat
             menu di bilah samping, kemajuan terhadap target ada di papan
             nomor, dan mengirim ke operator lewat tombol Kirim di bilah bawah. -->
        <div
            v-if="paket.status === 'draf' && paket.catatan_panitia"
            class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4"
        >
            <p class="text-base font-semibold text-red-800">Dikembalikan panitia</p>
            <p class="mt-1 whitespace-pre-line text-base text-red-800">{{ paket.catatan_panitia }}</p>
        </div>

        <template v-if="bisaDiubah" #kaki>
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-base">
                        <span class="font-semibold">Soal ({{ susunan.length }})</span>
                        <span v-if="perJenis" class="ml-2 hidden text-sm text-slate-500 sm:inline">{{ perJenis }}</span>
                    </p>
                    <!-- Tanpa ini guru tidak tahu kenapa Kirim mati. -->
                    <p v-if="alasanBelumKirim" class="text-sm text-slate-600">{{ alasanBelumKirim }}</p>
                </div>

                <button
                    type="button"
                    class="tombol tombol-utama shrink-0"
                    :disabled="alasanBelumKirim !== null"
                    @click="kirim"
                >
                    Kirim
                </button>
            </div>
        </template>

        <template v-if="bisaDiubah">
            <!-- Jalur cepat mengisi paket. Tetap terlihat, bukan di dalam menu,
                 karena menurut PRD unggah template jalur yang paling banyak dipakai. -->
            <div class="mb-4 flex gap-2">
                <Link :href="alamat + '/bank'" class="tombol tombol-sekunder tombol-kecil grow sm:grow-0">Ambil dari bank</Link>
                <Link :href="alamat + '/unggah'" class="tombol tombol-sekunder tombol-kecil grow sm:grow-0">Unggah Excel</Link>
            </div>

            <TulisSoal
                ref="tulis"
                :paket-id="paket.id"
                :nomor-berikut="susunan.length + 1"
                :cerita="ceritaLengkap"
                :target="target"
                :lihat="soalDilihat"
                acak-pilihan
                @mengetik="dilihat = null"
            >
                <template #nomor>
                    <NomorSoal
                        :jumlah="susunan.length"
                        :target="paket.jumlah_soal_ditulis"
                        :dikerjakan="paket.jumlah_soal_dikerjakan"
                        :dilihat="dilihat"
                        @pilih="dilihat = $event"
                    />
                </template>

                <template v-if="susunan.length" #daftar>
                    <DaftarSoal
                        :soal="susunan"
                        :cerita="cerita"
                        :dikerjakan="paket.jumlah_soal_dikerjakan"
                        :dilihat="dilihat"
                        @pilih="dilihat = $event"
                        @ubah="ubahSusunan"
                        @keluarkan="keluarkan"
                        @tambah-ke-cerita="tulis.pasangCerita($event)"
                        @hapus-cerita="hapusCerita"
                    />
                </template>
            </TulisSoal>

            <!-- Berbahaya dan jarang dipakai, jadi sengaja paling bawah dan
                 selalu lewat kartu konfirmasi. -->
            <div class="mt-8 border-t border-slate-200 pt-4">
                <button type="button" class="tombol tombol-bahaya tombol-kecil" @click="hapusPaket">Hapus paket</button>
            </div>
        </template>

        <!-- Paket yang sudah diajukan atau terkunci hanya bisa dibaca. -->
        <template v-else>
            <p
                class="mb-4 rounded-xl border px-4 py-3 text-base"
                :class="paket.status === 'diajukan'
                    ? 'border-amber-200 bg-amber-50 text-amber-900'
                    : 'border-slate-300 bg-slate-100 text-slate-900'"
            >
                {{ paket.status === 'diajukan'
                    ? 'Menunggu diperiksa operator.'
                    : 'Terkunci' + (paket.dikunci_pada ? ' sejak ' + paket.dikunci_pada : '') + '.' }}
            </p>

            <div class="kartu">
                <p class="text-lg font-semibold">
                    {{ ringkasan.jumlah_soal }} soal · bobot {{ ringkasan.total_bobot }}<template v-if="paket.durasi_menit"> · {{ paket.durasi_menit }} menit</template>
                </p>

                <p v-if="isiTersegel" class="mt-2 text-base text-slate-600">
                    Isi disegel sampai ujian mulai.
                </p>

                <ul v-else class="mt-3 divide-y divide-slate-200">
                    <li v-for="(satu, nomor) in susunan" :key="satu.id" class="flex items-start gap-3 py-2">
                        <span class="shrink-0 text-base font-semibold text-slate-600">{{ nomor + 1 }}.</span>
                        <p class="min-w-0 grow line-clamp-2 text-base">{{ satu.teks }}</p>
                        <span class="shrink-0 text-base text-slate-600">Bobot {{ satu.bobot }}</span>
                    </li>
                </ul>
            </div>
        </template>
    </Utama>
</template>
