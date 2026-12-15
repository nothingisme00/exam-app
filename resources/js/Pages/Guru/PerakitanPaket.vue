<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, ref, useTemplateRef, watch } from 'vue'
import AturCerita from '../../Komponen/AturCerita.vue'
import DaftarSoal from '../../Komponen/DaftarSoal.vue'
import DetailSoal from '../../Komponen/DetailSoal.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Lencana from '../../Komponen/Lencana.vue'
import NomorSoal from '../../Komponen/NomorSoal.vue'
import RincianNilai from '../../Komponen/RincianNilai.vue'
import SalinKeJenjang from '../../Komponen/SalinKeJenjang.vue'
import TulisSoal from '../../Komponen/TulisSoal.vue'
import UbahKelasTujuan from '../../Komponen/UbahKelasTujuan.vue'
import UnduhSoal from '../../Komponen/UnduhSoal.vue'
import Utama from '../../Layouts/Utama.vue'
import { sebutUjian } from '../../sebutan.js'
import { alasanBelumKirim as alasanKirim } from '../../soal/kirimPaket.js'
import { pesanTarget } from '../../soal/nomor.js'
import { datar } from '../../soal/rumus.js'
import { tanya } from '../../tanya.js'

const props = defineProps({
    paket: { type: Object, required: true },
    bisaDiubah: { type: Boolean, required: true },
    isiTersegel: { type: Boolean, default: false },
    ringkasan: { type: Object, default: () => ({ jumlah_soal: 0 }) },
    soal: { type: Array, required: true },
    cerita: { type: Array, default: () => [] },
    // Kelas tujuan dan jumlah siswa yang ikut, lihat
    // Guru\PaketUjianController::untuk.
    untuk: { type: Object, required: true },
    // Baru terisi sesudah tombol Ubah kelas tujuan diketuk, bersama
    // daftar mapelnya.
    pilihanKelas: { type: Array, default: null },
    pilihanMapel: { type: Array, default: null },
    // Baru terisi sesudah tombol Salin ke jenjang lain diketuk.
    pilihanSalin: { type: Array, default: null },
    // Jenis soal yang bisa diunduh ke Excel, kosong selama disegel.
    unduhan: { type: Array, default: () => [] },
    // Poin tiap tipe soal dari BobotOtomatis::rincian, null selama soalnya
    // belum cukup untuk dihitung.
    penilaian: { type: Object, default: null },
})

// Jumlah soal yang harus ada sebelum poin bisa dihitung, untuk kalimat
// penggantinya selama penilaian masih kosong.
const soalUntukPoin = computed(() => {
    const perlu = props.paket.jumlah_soal_dikerjakan ?? props.paket.jumlah_soal_ditulis

    return perlu && props.ringkasan.jumlah_soal < perlu ? perlu : null
})

const SEBUTAN_JENIS = { pg: 'Pilihan ganda', pgk: 'PG kompleks', kategori: 'PG kategori', esai: 'Esai' }

const alamat = '/guru/paket/' + props.paket.id

// Ulangan harian tidak dikirim ke operator. Gurunya sendiri yang menjadwalkan.
const ulangan = props.paket.jenis_ujian === 'UH'

const susunan = ref(props.soal.map((satu) => ({ ...satu })))

const tulis = useTemplateRef('tulis')

async function hapusCerita(satu) {
    if (await tanya('Hapus ' + satu.nama + '? Soalnya tetap ada dan jadi soal lepas.', { tombol: 'Hapus', bahaya: true })) {
        router.delete(alamat + '/cerita/' + satu.id, { preserveScroll: true })
    }
}

// Soal yang sedang diubah di formulir, diketuk dari papan nomor atau daftar
// soal. Dicatat lewat id, bukan urutan, supaya tetap soal yang sama walaupun
// urutannya bergeser. Soal yang dikeluarkan otomatis lepas dari formulir.
const disunting = ref(null)
const urutDisunting = computed(() => {
    const urut = susunan.value.findIndex((satu) => satu.id === disunting.value)

    return urut === -1 ? null : urut
})
const soalDisunting = computed(() => (urutDisunting.value === null ? null : { ...susunan.value[urutDisunting.value], nomor: urutDisunting.value + 1 }))

watch(() => props.soal, (baru) => {
    susunan.value = baru.map((satu) => ({ ...satu }))
})

async function pilih(urut) {
    const id = urut === null ? null : susunan.value[urut].id

    if (id !== disunting.value && await tulis.value.bolehPindah()) {
        disunting.value = id
    }
}

// Kartu Buat soal cerita atau Ubah cerita dari daftar soal. Isinya cerita
// yang diubah, null untuk cerita baru, dan undefined kalau kartunya tertutup.
const ceritaDiatur = ref(undefined)

function aturCerita(id) {
    ceritaDiatur.value = id === null ? null : props.cerita.find((satu) => satu.id === id)
}

// Baris Untuk, misalnya "6 siswa Kristen". Jurusan atau agama yang dituju
// mapel ikut disebut, mapel umum cukup "6 siswa".
const jumlahUntuk = computed(() => [props.untuk.siswa + ' siswa', props.untuk.mapel.jurusan ?? props.untuk.mapel.agama].filter(Boolean).join(' '))

// Kartu Ubah kelas tujuan. Pilihan kelasnya diambil saat tombol diketuk,
// bukan ikut setiap halaman paket dibuka, pola kata sandi di daftar Guru.
//
// Pilihannya disalin ke sini, bukan dibaca dari prop. Kiriman yang ditolak
// server memuat ulang halaman tanpa prop itu, dan kartunya dulu hilang tanpa
// pesan sehingga guru mengira sudah tersimpan.
const ubahUntuk = ref(null)
const memuatKelas = ref(false)

function bukaUbahUntuk() {
    memuatKelas.value = true
    router.reload({
        only: ['pilihanKelas', 'pilihanMapel'],
        preserveState: true,
        preserveScroll: true,
        showProgress: false,
        onSuccess: () => (ubahUntuk.value = { jenjang: props.pilihanKelas, mapel: props.pilihanMapel }),
        onFinish: () => (memuatKelas.value = false),
    })
}

// Kartu Salin ke jenjang lain, pola yang sama dengan Ubah kelas tujuan.
// Paket yang disegel tidak bisa disalin, jadi tombolnya tidak digambar.
const salinJenjang = ref(null)
const memuatSalin = ref(false)
const bisaDisalin = computed(() => ! props.isiTersegel && props.ringkasan.jumlah_soal > 0)

function bukaSalin() {
    memuatSalin.value = true
    router.reload({
        only: ['pilihanSalin'],
        preserveState: true,
        preserveScroll: true,
        showProgress: false,
        onSuccess: () => (salinJenjang.value = props.pilihanSalin),
        onFinish: () => (memuatSalin.value = false),
    })
}

// Target dari operator, boleh kosong. Tanpa target cukup berisi satu soal.
const target = computed(() => props.paket.jumlah_soal_ditulis ?? 1)

// Soal berhenti di target sejak 21 November 2026. Formulir soal baru, Salin
// soal, Ambil dari bank, dan Unggah Excel hilang, soal yang ada tetap bisa
// diubah. Server tetap penjaga terakhir lewat SoalDalamPaket::pesanTarget.
const penuh = computed(() => pesanTarget(susunan.value.length, susunan.value.length + 1, props.paket.jumlah_soal_ditulis) !== null)

// Hitungan per jenis, misalnya "8 PG · 1 esai". Jenis yang nol tidak disebut.
const perJenis = computed(() => Object.entries(SEBUTAN_JENIS)
    .map(([kunci, nama]) => ({ nama, jumlah: susunan.value.filter((satu) => satu.jenis === kunci).length }))
    .filter((satu) => satu.jumlah > 0)
    .map((satu) => satu.jumlah + ' ' + satu.nama)
    .join(' · '))

const HURUF = ['A', 'B', 'C', 'D', 'E']

// Soal yang kartu detailnya sedang terbuka, dengan ceritanya dicari lewat
// stimulus_id. Datanya sudah ada di halaman, jadi tidak bertanya ke server.
const dibuka = ref(null)
const soalDibuka = computed(() => {
    const satu = susunan.value[dibuka.value]

    if (! satu) {
        return null
    }

    const cerita = props.cerita.find((isi) => isi.id === satu.stimulus_id)

    return { ...satu, cerita: cerita ? { teks: cerita.teks, gambar: cerita.gambar } : null }
})

// Tampilan baca saja untuk paket yang diajukan atau terkunci. Angka berlabel
// seperti ketentuan di Paket baru, bukan satu kalimat bertitik.
const rincian = computed(() => [
    ['Soal', props.ringkasan.jumlah_soal],
    props.paket.jumlah_soal_dikerjakan && ['Dikerjakan siswa', props.paket.jumlah_soal_dikerjakan],
    props.paket.durasi_menit && ['Durasi', props.paket.durasi_menit + ' menit'],
].filter(Boolean))

// Di bawah teks soal cukup kuncinya, keputusan pemilik produk 11 Oktober 2026
// yang menilai jenis, cerita, dan bobot terlalu banyak tulisan. Hurufnya
// urutan tulisan guru, sama dengan lembar jawaban, karena siswa menerima
// pilihan yang sudah diacak. Pilihan ganda kompleks cukup hurufnya.
function kunciBaca(satu) {
    const benar = satu.pilihan.flatMap((pilih, urut) => (pilih.benar ? [urut] : []))

    // PG kategori cukup "Kunci Benar", hurufnya tidak berarti apa apa.
    if (satu.jenis === 'kategori') {
        return { huruf: datar(satu.pilihan[benar[0]]?.teks), teks: '' }
    }

    return {
        huruf: benar.map((urut) => HURUF[urut]).join(', '),
        teks: benar.length === 1 ? datar(satu.pilihan[benar[0]].teks) : '',
    }
}

// Alasan tombol Kirim masih mati, atau null kalau sudah boleh. Aturannya
// kembar dengan BobotOtomatis::periksa, lihat soal/kirimPaket.js.
// Soal lama yang hanya dibuka tidak menahan Kirim, lihat belumDisimpan di
// TulisSoal.
const alasanBelumKirim = computed(() => alasanKirim(susunan.value, props.paket, tulis.value?.belumDisimpan, sebutUjian(props.paket.jenis_ujian)))

// Kiriman yang putus di jalan tidak memberi kabar apa pun dari Inertia, jadi
// guru mengira paketnya sudah sampai ke operator.
const mengirim = ref(false)
const gagalKirim = ref(false)

// Urutan dan soal yang tidak diacak tersimpan sendiri begitu diubah. Bobot tidak lagi diatur
// guru, operator yang menghitungnya saat mengunci paket.
function ubahSusunan(baru) {
    susunan.value = baru
    router.put(alamat + '/susun', {
        soal: baru.map((satu) => ({ id: satu.id, tetap: satu.tetap })),
    }, { preserveScroll: true })
}

// Pertanyaannya tetap ada, pilihan pemilik produk 19 November 2026. Kabar
// sesudahnya membawa tombol Urungkan sebagai jaring kedua.
async function keluarkan(satu) {
    if (await tanya('Keluarkan soal ini?', { tombol: 'Keluarkan', bahaya: true })) {
        router.delete(alamat + '/soal/' + satu.id, { preserveScroll: true })
    }
}

// Salinannya langsung di bawah aslinya dan dibuka di formulir untuk diubah,
// misalnya diganti angkanya. Perubahan soal yang sedang dibuka ditanyakan
// dulu, sama dengan berpindah soal.
async function salin(satu) {
    if (! await tulis.value.bolehPindah()) {
        return
    }

    router.post(alamat + '/soal/' + satu.id + '/salin', {}, {
        preserveScroll: true,
        onSuccess: () => {
            const urut = susunan.value.findIndex((isi) => isi.id === satu.id)

            disunting.value = susunan.value[urut + 1]?.id ?? null
        },
    })
}

async function hapusPaket() {
    const jumlah = susunan.value.length

    if (await tanya('Hapus ' + props.paket.nama + (jumlah ? ' beserta ' + jumlah + ' soalnya' : '') + '? Tidak bisa dibatalkan.', { tombol: 'Hapus', bahaya: true })) {
        router.delete(alamat)
    }
}

async function kirim() {
    if (ulangan) {
        router.visit(alamat + '/jadwal')

        return
    }

    if (await tanya('Kirim ' + susunan.value.length + ' soal ke operator? Isinya dikunci selama diperiksa.', { tombol: 'Kirim' })) {
        gagalKirim.value = false
        mengirim.value = true
        router.post(alamat + '/ajukan', {}, {
            onNetworkError: () => {
                gagalKirim.value = true

                return false
            },
            onFinish: () => (mengirim.value = false),
        })
    }
}
</script>

<template>
    <Utama
        :judul="paket.nama"
        :keterangan="[paket.mapel, paket.jenjang, sebutUjian(paket.jenis_ujian)].filter(Boolean).join(' · ')"
        :lebar="bisaDiubah ? 'max-w-6xl' : 'max-w-4xl'"
        :kaki-saat-mengetik="false"
    >
        <!-- Satu pita saja dan tanpa langkah. Kembali ke daftar paket lewat
             menu di bilah samping, kemajuan terhadap target ada di papan
             nomor, dan mengirim ke operator lewat tombol Kirim di bilah bawah. -->
        <div
            v-if="paket.dikembalikan"
            class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4"
        >
            <p class="text-base font-semibold text-red-800">Dikembalikan operator</p>
            <p v-if="paket.catatan_panitia" class="mt-1 whitespace-pre-line text-base text-red-800">{{ paket.catatan_panitia }}</p>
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
                    <p v-else-if="gagalKirim" role="status" class="text-sm text-amber-800">Belum terkirim, jaringan terputus. Tekan Kirim lagi.</p>
                </div>

                <button
                    type="button"
                    class="tombol tombol-utama shrink-0"
                    :disabled="alasanBelumKirim !== null || mengirim"
                    @click="kirim"
                >
                    {{ ulangan ? 'Jadwalkan' : 'Kirim' }}
                </button>
            </div>
        </template>

        <!-- Untuk siapa paket ini. Dulu tidak terlihat sesudah paket dibuat,
             karena keterangan bilah atas disembunyikan di HP. -->
        <div v-if="bisaDiubah" class="kartu mb-4 flex items-center gap-3 sm:py-4">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-tombol bg-merek-50 text-merek-700">
                <Ikon nama="siswa" kelas="h-5 w-5" />
            </span>
            <div class="min-w-0 grow">
                <p class="text-base font-semibold wrap-break-word">{{ untuk.kelas || 'Belum ada kelas' }}</p>
                <!-- Mapel ikut disebut, supaya guru tahu mapel juga diubah
                     lewat tombol di sebelahnya. -->
                <p class="text-sm text-slate-600 tabular-nums">
                    {{ untuk.mapel.nama }} · {{ jumlahUntuk }}
                </p>
            </div>
            <button type="button" class="tombol tombol-sekunder tombol-kecil shrink-0" :disabled="memuatKelas" @click="bukaUbahUntuk">
                Ubah
            </button>
        </div>

        <!-- Poin tiap tipe soal, keputusan pemilik produk 23 November 2026
             supaya guru dan operator melihat penilaian yang sama. -->
        <div v-if="bisaDiubah && (penilaian || soalUntukPoin)" class="kartu mb-4">
            <h2 class="text-base font-semibold">Penilaian</h2>
            <RincianNilai v-if="penilaian" :penilaian="penilaian" class="mt-2" />
            <p v-else class="mt-1 text-base text-slate-600 tabular-nums">
                Poin tiap soal muncul setelah soalnya mencapai {{ soalUntukPoin }}.
            </p>
        </div>

        <UbahKelasTujuan
            v-if="ubahUntuk"
            :alamat="alamat"
            :paket="paket"
            :untuk="untuk"
            :jenjang="ubahUntuk.jenjang"
            :mapel="ubahUntuk.mapel"
            @tutup="ubahUntuk = null"
        />

        <SalinKeJenjang
            v-if="salinJenjang"
            :alamat="alamat"
            :mapel="untuk.mapel"
            :jumlah-soal="ringkasan.jumlah_soal"
            :jenjang="salinJenjang"
            @tutup="salinJenjang = null"
        />

        <template v-if="bisaDiubah">
            <!-- Jalur cepat mengisi paket. Tetap terlihat, bukan di dalam menu,
                 karena menurut PRD unggah template jalur yang paling banyak dipakai. -->
            <div class="mb-4 flex flex-wrap gap-2">
                <template v-if="! penuh">
                    <Link :href="alamat + '/bank'" class="tombol tombol-sekunder tombol-kecil grow sm:grow-0">Ambil dari bank</Link>
                    <Link :href="alamat + '/unggah'" class="tombol tombol-sekunder tombol-kecil grow sm:grow-0">Unggah Excel</Link>
                </template>
                <UnduhSoal :alamat="alamat" :unduhan="unduhan" kelas="grow sm:grow-0" />
                <button
                    v-if="bisaDisalin"
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil grow sm:grow-0"
                    :disabled="memuatSalin"
                    @click="bukaSalin"
                >
                    Salin ke jenjang lain
                </button>
            </div>

            <TulisSoal
                ref="tulis"
                :paket-id="paket.id"
                :nomor-berikut="susunan.length + 1"
                :cerita="cerita"
                :target="target"
                :penuh="penuh"
                :sunting="soalDisunting"
                :durasi="paket.durasi_menit"
                :jenis-boleh="paket.jenis_soal_boleh"
                acak-pilihan
                @selesai="disunting = null"
                @batal="disunting = null"
            >
                <template #nomor>
                    <NomorSoal
                        :jumlah="susunan.length"
                        :target="paket.jumlah_soal_ditulis"
                        :dikerjakan="paket.jumlah_soal_dikerjakan"
                        :disunting="urutDisunting"
                        @pilih="pilih"
                    />
                </template>

                <!-- Hapus paket ikut celah daftar supaya duduk di kolom kiri.
                     Kalau di luar TulisSoal, di layar lebar ia turun ke bawah
                     pratinjau yang lebih tinggi dan menyisakan lubang di bawah
                     kartu soal. -->
                <template #daftar>
                    <DaftarSoal
                        v-if="susunan.length"
                        :soal="susunan"
                        :cerita="cerita"
                        :dikerjakan="paket.jumlah_soal_dikerjakan"
                        :disunting="urutDisunting"
                        :bisa-salin="! penuh"
                        @pilih="pilih"
                        @ubah="ubahSusunan"
                        @keluarkan="keluarkan"
                        @salin="salin"
                        @atur-cerita="aturCerita"
                        @hapus-cerita="hapusCerita"
                    />

                    <AturCerita
                        v-if="ceritaDiatur !== undefined"
                        :alamat="alamat"
                        :soal="susunan"
                        :cerita="ceritaDiatur"
                        @tutup="ceritaDiatur = undefined"
                    />

                    <!-- Berbahaya dan jarang dipakai, jadi sengaja paling bawah dan
                         selalu lewat kartu konfirmasi. -->
                    <div class="border-t border-slate-200 pt-4" :class="{ 'mt-6': susunan.length }">
                        <button type="button" class="tombol tombol-bahaya tombol-kecil" @click="hapusPaket">Hapus paket</button>
                    </div>
                </template>
            </TulisSoal>
        </template>

        <!-- Paket yang sudah diajukan atau terkunci hanya bisa dibaca. -->
        <template v-else>
            <div class="kartu">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <Lencana
                        :warna="paket.status === 'diajukan' ? 'kuning' : (ulangan ? 'netral' : 'hijau')"
                        :centang="paket.status !== 'diajukan' && ! ulangan"
                    >
                        {{ paket.status === 'diajukan'
                            ? 'Menunggu diperiksa operator'
                            : (ulangan ? 'Dijadwalkan' : 'Disetujui') + (paket.dikunci_pada ? ' sejak ' + paket.dikunci_pada : '') }}
                    </Lencana>
                    <div class="flex flex-wrap gap-2">
                        <UnduhSoal :alamat="alamat" :unduhan="unduhan" />
                        <button v-if="bisaDisalin" type="button" class="tombol tombol-sekunder tombol-kecil" :disabled="memuatSalin" @click="bukaSalin">
                            Salin ke jenjang lain
                        </button>
                        <Link v-if="ulangan" :href="alamat + '/jadwal'" class="tombol tombol-sekunder tombol-kecil">Jadwal</Link>
                    </div>
                </div>

                <dl class="mt-3 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 sm:grid-cols-3">
                    <!-- Kalau labelnya terlipat dua baris, angkanya didorong
                         ke bawah supaya tetap sejajar. -->
                    <div v-for="[label, nilai] in rincian" :key="label" class="flex flex-col justify-between">
                        <dt class="text-sm text-slate-600">{{ label }}</dt>
                        <dd class="text-base font-medium tabular-nums">{{ nilai }}</dd>
                    </div>
                </dl>

                <RincianNilai v-if="penilaian" :penilaian="penilaian" class="mt-3" />

                <p class="mt-3 text-base text-slate-600 tabular-nums">
                    Untuk <span class="font-semibold text-slate-900">{{ untuk.kelas }}</span> · {{ jumlahUntuk }}
                </p>

                <p v-if="isiTersegel" class="mt-3 text-base text-slate-600">Isi disegel sampai ujian mulai.</p>
            </div>

            <!-- Tiap baris satu tombol yang membuka kartu detail beserta
                 kuncinya, permintaan pemilik produk 11 Oktober 2026. Di HP
                 cukup panah, karena tombol Detail di kanan menjepit teks soal
                 seperti bobot dulu. -->
            <ol v-if="! isiTersegel && susunan.length" class="daftar mt-4">
                <li v-for="(satu, urut) in susunan" :key="satu.id">
                    <button
                        type="button"
                        class="flex w-full items-start gap-3 p-4 text-left transition-colors hover:bg-slate-50"
                        @click="dibuka = urut"
                    >
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-md bg-slate-100 text-sm font-semibold text-slate-700 tabular-nums">
                            {{ urut + 1 }}
                        </span>
                        <span class="min-w-0 grow">
                            <span class="line-clamp-2 text-base">{{ datar(satu.teks) }}</span>
                            <span v-if="satu.jenis === 'esai'" class="mt-1 block text-sm text-slate-600">Esai</span>
                            <!-- Satu baris saja, teks kunci yang panjang dipotong. -->
                            <span v-else class="mt-1 block truncate text-sm text-slate-600">
                                <span class="font-medium text-emerald-700">Kunci {{ kunciBaca(satu).huruf }}</span>
                                <template v-if="kunciBaca(satu).teks"> · {{ kunciBaca(satu).teks }}</template>
                            </span>
                        </span>
                        <Ikon nama="panah" kelas="mt-1 h-5 w-5 shrink-0 text-slate-400 sm:hidden" />
                        <span class="tombol tombol-sekunder tombol-kecil hidden shrink-0 sm:inline-flex">Detail</span>
                    </button>
                </li>
            </ol>

            <DetailSoal
                v-if="soalDibuka"
                :judul="'Soal nomor ' + (dibuka + 1)"
                :soal="soalDibuka"
                @tutup="dibuka = null"
            />
        </template>
    </Utama>
</template>
