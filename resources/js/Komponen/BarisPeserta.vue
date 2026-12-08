<script>
export const KEADAAN = {
    terputus: { warna: 'merah', kata: 'Terputus' },
    belum_masuk: { warna: 'kuning', kata: 'Belum masuk' },
    mengerjakan: { warna: 'hijau', kata: 'Mengerjakan' },
    selesai: { warna: 'biru', kata: 'Selesai' },
}
</script>

<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { pesanGagal } from '../pertolongan.js'
import { tanya } from '../tanya.js'
import { ambil, kirim } from '../ujian/kirim.js'
import Ikon from './Ikon.vue'
import KartuPopup from './KartuPopup.vue'
import Lencana from './Lencana.vue'

// Satu siswa beserta tombol pertolongannya. Dipakai papan pantau satu ruang
// dan halaman cari peserta lintas ruang, supaya tombol yang sama bekerja
// sama persis di kedua tempat.
const props = defineProps({
    orang: { type: Object, required: true },
    alasan: { type: Array, required: true },
    ruang: { type: Boolean, default: false },
    // Nomor urut dari daftar hadir, hanya di papan pantau satu ruang.
    nomor: { type: Number, default: null },
})

const emit = defineEmits(['berubah'])

const SEBUTAN_ALASAN = {
    perangkat_rusak: 'Perangkat rusak',
    listrik_padam: 'Listrik padam',
    jaringan_bermasalah: 'Jaringan bermasalah',
    salah_tekan_kumpulkan: 'Salah tekan kumpulkan',
    lainnya: 'Lainnya',
}

const lembar = ref(false)
const langkah = ref('pilih')
const isian = ref({ alasan: 'perangkat_rusak', catatan: '' })
const salahIsi = ref('')
const catatan = ref('')

// Tombol Buka kembali mati selama mengirim. Dulu dua ketukan di wifi lambat
// membuat dua catatan buka kembali.
const sedangMembuka = ref(false)

// Buka kembali di ruang yang sudah ditutup ikut membuka lagi ruangnya. Token
// barunya ditulis di baris ini, karena Cari peserta dan Semua siswa hari ini
// tidak menampilkan token ruang.
const tokenBaru = ref('')

const halaman = usePage()
const operator = computed(() => halaman.props.pengguna?.peran === 'operator')

const berjalan = computed(() => ['mengerjakan', 'terputus'].includes(props.orang.keadaan))

// Tidak dicentang saat sesi dibuka, terlambat, atau ditambahkan operator
// sesudahnya. Token saja tidak cukup untuk masuk. Aturannya satu di
// KeadaanPeserta::tidakHadir.
const tidakHadir = computed(() => props.orang.tidak_hadir)

// Tombol yang ditolak server atau tidak ada gunanya tidak digambar. Siswa
// tidak bisa masuk ke sesi yang sudah ditutup, dan siswa yang belum mulai
// tidak bisa mulai sesudah jam selesai ruang (masih_bisa_mulai), dia ikut jadwal
// susulan. Buka kembali milik pengawas mengikuti
// WewenangPengawas::pengawasBolehBukaKembali. Menitnya dari
// KeadaanPeserta::menitBukaKembali, kosong untuk siswa yang HP-nya masih
// mengirim karena cukup diizinkan masuk ulang.
const bisaTandaiHadir = computed(() => tidakHadir.value && ! props.orang.sesi_ditutup && props.orang.masih_bisa_mulai)

// Siswa sakit atau berhalangan, keputusan pemilik produk 5 Oktober 2026.
// Pengawas melapor dengan menghapus centangnya, lalu operator yang
// memutuskan, karena pengawas tidak tahu siswa itu sakit atau membolos.
const bolehDariRumah = computed(() => operator.value && bisaTandaiHadir.value)

// Siswa yang terlanjur dicentang hadir tetapi belum masuk, misalnya ruang
// yang dibuka operator langsung dari beranda. Centangnya tidak bisa dihapus,
// jadi Izinkan dari rumah ada di lembar Bantu, bukan tombol langsung, supaya
// kartu siswa yang memang di ruangan tetap tenang. 3 Desember 2026.
const dariRumahDiLembar = computed(() => operator.value
    && ! tidakHadir.value
    && props.orang.keadaan === 'belum_masuk'
    && props.orang.sesi_dibuka
    && ! props.orang.sesi_ditutup
    && props.orang.masih_bisa_mulai
    && ! props.orang.dari_rumah)

// Keluar halaman mengunci layar soal siswa sampai pengawas menekan Izinkan
// lanjut, keputusan pemilik produk 12 November 2026. Siswa dari rumah tidak
// terlihat pengawas ruang, jadi hanya operator yang membukanya, termasuk
// lewat Izinkan masuk ulang saat HP-nya terputus. Dulu tombol itu tetap
// tampil untuk pengawas lalu ditolak server.
const terkunci = computed(() => props.orang.terkunci)
const hanyaOperator = computed(() => terkunci.value && props.orang.dari_rumah && ! operator.value)

const bisaMasukUlang = computed(() => berjalan.value && ! props.orang.sesi_ditutup && ! hanyaOperator.value)
const bisaKumpulkan = computed(() => berjalan.value && (operator.value || ! props.orang.sesi_ditutup))
const bisaBukaKembali = computed(() => props.orang.menit_buka_kembali !== null
    && (operator.value || props.orang.pengawas_boleh_buka_kembali))
const bisaLanjut = computed(() => terkunci.value && bisaMasukUlang.value)

// Guru dan pengawas tidak bisa membuka siswa yang sudah dikumpulkan, jadi
// alasan itu hanya untuk operator. 1 Desember 2026.
const alasanTampil = computed(() => props.alasan.filter((satu) => operator.value || satu !== 'salah_tekan_kumpulkan'))

// Siswa terkunci, terputus, dan tidak hadir hampir pasti butuh pertolongan,
// jadi tombolnya langsung tampil. Siswa lain lewat lembar Bantu, supaya ruang
// 30 siswa tidak berisi 90 tombol. Dibaca dari keadaan tiap penyegaran, jadi
// baris yang tersambung lagi kembali tenang.
const tindakanLangsung = computed(() => {
    if (bisaLanjut.value) {
        return 'lanjut'
    }

    if (bisaTandaiHadir.value || bolehDariRumah.value) {
        return 'hadir'
    }

    return props.orang.keadaan === 'terputus' && bisaMasukUlang.value ? 'izinkan' : null
})

// Siswa yang tercatat di jadwal yang salah, misalnya ruang bernama mirip,
// dipindah tanpa memutus ujiannya. Operator saja, 3 Desember 2026.
const bisaPindah = computed(() => operator.value && berjalan.value && ! props.orang.sesi_ditutup)

// null selama pilihan ruangnya sedang diambil.
const pilihanRuang = ref(null)

const adaLembar = computed(() => bisaMasukUlang.value || bisaKumpulkan.value || bisaBukaKembali.value || dariRumahDiLembar.value || bisaPindah.value || props.ruang)

// Kolom jawaban hanya digambar di HP kalau ada isinya. Di layar lebar ia
// tetap ada walaupun kosong, supaya kolom Tindakan tidak bergeser.
const adaRincian = computed(() => props.orang.keadaan !== 'belum_masuk'
    || props.orang.jumlah_keluar
    || props.orang.pernah_dibuka_kembali
    || props.orang.sampai_jam_sesi
    || props.orang.dikumpulkan_oleh
    || props.orang.urutan)

// Baris tanpa tombol langsung menjadi satu tombol besar yang membuka lembar
// Bantu. Tombol kecil di samping nama dulu menghimpit nama siswa di HP.
const seluruhnyaTombol = computed(() => ! tindakanLangsung.value && adaLembar.value)

const lencana = computed(() => (tidakHadir.value
    ? { warna: 'netral', kata: 'Tidak hadir' }
    : KEADAAN[props.orang.keadaan]))

// Warna kartu mengikuti lencana keadaan, pilihan pemilik produk 9 Oktober
// 2026, supaya keadaan seisi ruang terbaca dari warna kartu saja. Satu
// tingkat lebih pucat dari lencana supaya lencananya tetap terlihat.
const WARNA_KARTU = {
    merah: 'border-red-200 bg-red-50',
    kuning: 'border-amber-200 bg-amber-50',
    hijau: 'border-emerald-200 bg-emerald-50',
    biru: 'border-blue-200 bg-blue-50',
    netral: 'border-slate-300 bg-slate-50',
}

const persen = computed(() => (props.orang.jumlah_soal
    ? Math.min(100, Math.round(props.orang.terjawab / props.orang.jumlah_soal * 100))
    : 0))

const sisaMenit = computed(() => (berjalan.value && props.orang.sisa_detik !== null
    ? Math.floor(props.orang.sisa_detik / 60)
    : null))

function bukaLembar() {
    lembar.value = true
    langkah.value = 'pilih'
    isian.value = { alasan: 'perangkat_rusak', catatan: '' }
    salahIsi.value = ''
}

// Ruang yang sudah tidak dipegang dan siswa yang sudah dikeluarkan dari ruang
// ikut menyegarkan daftar, supaya barisnya hilang dan pengawas dari link
// diantar ke halaman linknya oleh papan pantau.
async function jalankan(alamat, isi = {}) {
    catatan.value = ''

    const hasil = await kirim('/api/pengawas/peserta/' + props.orang.id + '/' + alamat, isi)

    if (hasil.berhasil || [403, 404].includes(hasil.status)) {
        emit('berubah')
    }

    return hasil
}

// Satu pintu untuk dua tombol. Izinkan masuk ulang dan Tandai hadir sama
// sama berarti pengawas menjamin siswa ini boleh masuk sekarang. Lembar
// ditutup dulu supaya tidak ada dua kartu bertumpuk.
async function izinkan(pertanyaan, tombol, isi = {}) {
    lembar.value = false

    if (! await tanya(pertanyaan, { tombol })) {
        return
    }

    const hasil = await jalankan('izinkan-masuk-ulang', isi)

    if (! hasil.berhasil) {
        catatan.value = pesanGagal(hasil)
    }
}

function izinkanMasukUlang() {
    return izinkan('Izinkan ' + props.orang.nama + ' masuk lagi dari perangkat lain?', 'Izinkan')
}

// Alamatnya sama dengan izinkan masuk ulang. HP siswa yang terkunci lalu
// masuk lagi sendiri dalam sekitar 10 detik. Sebagian HP membuka jendela
// melayang tanpa memberi tahu halaman ujian, jadi layarnya diperiksa dulu,
// 30 November 2026.
function izinkanLanjut() {
    return izinkan(
        'Izinkan ' + props.orang.nama + ' lanjut mengerjakan? Periksa dulu layar HP-nya, jangan ada jendela lain yang terbuka.',
        'Izinkan lanjut',
    )
}

// Siswa yang datang terlambat. Pengawas memilih waktunya lewat dua tombol
// menit, sampai jam selesai sesi atau penuh, keputusan pemilik produk 4
// Oktober 2026. Yang hadir sejak awal selalu mendapat waktu penuh.
function tandaiHadir(sampaiJamSesi) {
    const { nama, menit_sampai_jam_sesi: menitSesi, durasi_menit: durasi, jam_selesai_sesi: jam } = props.orang

    const pertanyaan = sampaiJamSesi
        ? nama + ' hadir dan diberi waktu ' + menitSesi + ' menit, selesai pukul ' + jam + '.'
        : nama + ' hadir dan diberi waktu ' + durasi + ' menit, dihitung sejak ia mulai.'

    return izinkan(pertanyaan, 'Tandai hadir', { sampai_jam_sesi: sampaiJamSesi })
}

function izinkanDariRumah() {
    return izinkan(
        'Izinkan ' + props.orang.nama + ' mengerjakan dari rumah? Tanpa token dan tanpa pengawas.',
        'Izinkan',
        { dari_rumah: true },
    )
}

// HP siswa mengirim jawaban paling cepat tiap 5 detik. Angka tersimpan
// ditampilkan dulu supaya pengawas bisa mencocokkannya dengan siswanya,
// karena yang belum terkirim tidak ikut dinilai.
async function kumpulkan() {
    const { nama, terjawab, jumlah_soal: jumlah } = props.orang

    lembar.value = false

    // Hanya operator yang bisa Buka kembali siswa yang sudah dikumpulkan,
    // jadi guru dan pengawas diingatkan dulu. 1 Desember 2026.
    const akibat = operator.value ? '' : ' Tidak bisa dibatalkan. Hanya operator yang bisa membukanya lagi.'

    const setuju = await tanya(
        'Kumpulkan ujian ' + nama + '? ' + terjawab + ' dari ' + jumlah + ' jawaban tersimpan.' + akibat,
        { tombol: 'Kumpulkan', bahaya: true },
    )

    if (! setuju) {
        return
    }

    const hasil = await jalankan('kumpulkan')

    if (! hasil.berhasil) {
        catatan.value = pesanGagal(hasil)
    }
}

async function bukaPindah() {
    langkah.value = 'pindah'
    pilihanRuang.value = null
    salahIsi.value = ''

    const hasil = await ambil('/pengawas/peserta/' + props.orang.id + '/pindah')

    if (hasil.berhasil) {
        pilihanRuang.value = hasil.isi.ruang
    } else {
        pilihanRuang.value = []
        salahIsi.value = pesanGagal(hasil)
    }
}

async function pindahKe(ruang) {
    lembar.value = false

    const setuju = await tanya(
        'Pindahkan ' + props.orang.nama + ' ke ruang ' + ruang.ruangan + '? Ia tetap mengerjakan tanpa token baru.',
        { tombol: 'Pindahkan' },
    )

    if (! setuju) {
        return
    }

    catatan.value = ''

    const hasil = await kirim('/pengawas/peserta/' + props.orang.id + '/pindah', { sesi_id: ruang.id })

    if (hasil.berhasil || [403, 404].includes(hasil.status)) {
        emit('berubah')
    }

    if (! hasil.berhasil) {
        catatan.value = pesanGagal(hasil)
    }
}

async function bukaKembali() {
    sedangMembuka.value = true

    const hasil = await jalankan('buka-kembali', isian.value)

    sedangMembuka.value = false

    if (! hasil.berhasil) {
        salahIsi.value = pesanGagal(hasil)

        return
    }

    tokenBaru.value = hasil.isi?.token ?? ''
    lembar.value = false
}
</script>

<template>
    <!-- Satu kerangka untuk semua baris, keputusan pemilik produk 9 Oktober
         2026: siswa, keadaan, jawaban, lalu tombol selalu paling bawah. Di HP
         isinya bertumpuk, dan begitu barisnya selebar 832 piksel keempat
         bagiannya berjajar seperti tabel. Diukur dari lebar baris, bukan
         layar, karena papan pantau menaruh daftar di kolom kanan sedangkan
         halaman cari selebar halaman. 832 piksel dipilih supaya laptop 1366
         dengan menu samping dan halaman selebar max-w-4xl tetap mendapat
         tabel, sementara Tindakan cukup lebar untuk Izinkan masuk ulang dan
         Bantu sebaris. Chrome lama yang belum mengenal @container tetap
         mendapat susunan HP.

         Templat kolom kembar dengan KepalaDaftarPeserta.vue. Kalau satu
         diubah, ubah yang lain. Tidak memakai .meta, karena titik pemisahnya
         pindah ke awal baris begitu keterangannya terlipat di HP. -->
    <!-- Tiap siswa satu kartu terpisah, permintaan pemilik produk 9 Oktober
         2026, karena baris yang hanya dipisah garis tipis terbaca satu blok.
         Warnanya mengikuti lencana keadaan lewat WARNA_KARTU. Bingkai dan
         garis kiri biru warna sekolah sempat dicoba dan ditolak, jadi jangan
         menambah garis kiri lagi. -->
    <li class="@container overflow-hidden rounded-2xl border-2" :class="[WARNA_KARTU[lencana.warna], { 'ring-2 ring-red-500 ring-inset': terkunci }]">
        <component
            :is="seluruhnyaTombol ? 'button' : 'div'"
            :type="seluruhnyaTombol ? 'button' : undefined"
            class="grid w-full grid-cols-[minmax(0,1fr)_auto] items-start @max-[20rem]:grid-cols-1 gap-x-3 gap-y-2 px-4 py-2.5 text-left @min-[52rem]:grid-cols-[minmax(0,1fr)_9rem_11rem_18rem] @min-[52rem]:items-center @min-[52rem]:gap-x-4"
            :class="{ 'transition-colors hover:bg-black/3': seluruhnyaTombol }"
            @click="seluruhnyaTombol && bukaLembar()"
        >
            <span class="flex min-w-0 gap-2.5">
                <span v-if="nomor" class="shrink-0 pt-0.5 text-sm text-slate-600 tabular-nums">{{ nomor }}</span>
                <span class="block min-w-0">
                    <span class="block text-base font-semibold wrap-break-word">{{ orang.nama }}</span>
                    <span class="block text-sm text-slate-600">{{ orang.identitas }}</span>
                    <span v-if="ruang" class="block text-sm text-slate-600">{{ orang.ruangan }}</span>
                </span>
            </span>

            <span class="flex flex-col items-end gap-1 @max-[20rem]:flex-row @max-[20rem]:flex-wrap @max-[20rem]:items-start @min-[52rem]:items-start">
                <Lencana :warna="lencana.warna">{{ lencana.kata }}</Lencana>
                <Lencana v-if="terkunci" warna="merah">Terkunci</Lencana>
                <Lencana v-if="orang.dari_rumah">Dari rumah</Lencana>
            </span>

            <span class="col-span-2 @max-[20rem]:col-span-1 @min-[52rem]:col-span-1" :class="adaRincian ? 'block' : 'hidden @min-[52rem]:block'">
                <template v-if="orang.keadaan !== 'belum_masuk'">
                    <span class="flex flex-wrap items-baseline justify-between gap-x-3 text-sm">
                        <span class="font-semibold text-slate-900 tabular-nums">{{ orang.terjawab }}/{{ orang.jumlah_soal }} jawaban</span>
                        <span v-if="sisaMenit !== null" class="text-slate-600 tabular-nums">sisa {{ sisaMenit }} menit</span>
                    </span>
                    <span class="mt-1.5 block h-1 rounded-full bg-slate-200" aria-hidden="true">
                        <span class="block h-1 rounded-full bg-emerald-600" :style="{ width: persen + '%' }" />
                    </span>
                </template>
                <span v-if="orang.diam_menit" class="mt-1.5 flex items-center gap-1.5 text-sm font-semibold text-red-700">
                    <Ikon nama="peringatan" kelas="h-4 w-4 shrink-0" />
                    Tanpa kabar {{ orang.diam_menit }} menit
                </span>
                <span v-if="orang.jumlah_keluar" class="mt-1.5 flex items-center gap-1.5 text-sm font-semibold" :class="terkunci ? 'text-red-700' : 'text-amber-800'">
                    <Ikon nama="peringatan" kelas="h-4 w-4 shrink-0" />
                    Keluar halaman {{ orang.jumlah_keluar }} kali
                </span>
                <span v-if="hanyaOperator" class="mt-1 block text-sm text-slate-600">
                    Hanya operator yang bisa membuka kuncinya
                </span>
                <span v-if="orang.pernah_dibuka_kembali" class="mt-1.5 flex items-center gap-1.5 text-sm font-semibold text-amber-800">
                    <Ikon nama="peringatan" kelas="h-4 w-4 shrink-0" />
                    Dibuka kembali
                </span>
                <span v-if="orang.sampai_jam_sesi" class="mt-1 block text-sm text-slate-600">
                    Waktu sampai {{ orang.jam_selesai_sesi }}
                </span>
                <span v-if="orang.dikumpulkan_oleh" class="mt-1 block text-sm text-slate-600">
                    Dikumpulkan oleh {{ orang.dikumpulkan_oleh }}
                </span>
                <!-- Urutan ujian siswa susulan di jadwal yang sama, 8 Desember
                     2026. Yang selesai bercentang, yang sedang gilirannya tebal. -->
                <span v-if="orang.urutan" class="mt-1 flex flex-wrap gap-x-1.5 text-sm text-merek-700">
                    <span class="whitespace-nowrap">Ujian {{ orang.urutan.findIndex((satu) => satu.ini) + 1 }} dari {{ orang.urutan.length }}:</span>
                    <span
                        v-for="(satu, i) in orang.urutan"
                        :key="i"
                        class="whitespace-nowrap"
                        :class="satu.ini ? 'font-semibold' : ''"
                    >{{ satu.mapel }}{{ satu.selesai ? ' ✓' : '' }}{{ i < orang.urutan.length - 1 ? ',' : '' }}</span>
                </span>
            </span>

            <!-- Baris yang seluruhnya tombol tidak boleh berisi tombol lagi,
                 jadi Bantu di sini hanya gambar tombolnya. -->
            <span v-if="seluruhnyaTombol" class="col-span-2 flex justify-end @max-[20rem]:col-span-1 @min-[52rem]:col-span-1">
                <span class="tombol tombol-sekunder tombol-kecil" aria-hidden="true">Bantu</span>
            </span>

            <div v-else-if="tindakanLangsung" class="col-span-2 space-y-2 @max-[20rem]:col-span-1 @min-[52rem]:col-span-1">
                <div v-if="bisaTandaiHadir && orang.waktu_bisa_dipotong">
                    <p class="mb-2 text-base font-medium @min-[52rem]:text-sm @min-[52rem]:font-semibold">Tandai hadir, beri waktu:</p>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" class="tombol tombol-sekunder tombol-kecil flex-col gap-0 px-2 py-1.5" @click="tandaiHadir(true)">
                            <span>{{ orang.menit_sampai_jam_sesi }} menit</span>
                            <span class="text-sm font-normal text-slate-600">sampai {{ orang.jam_selesai_sesi }}</span>
                        </button>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil flex-col gap-0 px-2 py-1.5" @click="tandaiHadir(false)">
                            <span>{{ orang.durasi_menit }} menit</span>
                            <span class="text-sm font-normal text-slate-600">waktu penuh</span>
                        </button>
                    </div>
                </div>

                <!-- Tindakan langsung lebih dulu, Bantu selalu di ujung kanan
                     dan selalu bernama Bantu di semua baris. -->
                <div
                    v-if="tindakanLangsung === 'izinkan' || tindakanLangsung === 'lanjut' || (bisaTandaiHadir && ! orang.waktu_bisa_dipotong) || bolehDariRumah || adaLembar"
                    class="flex flex-wrap items-center gap-2 @min-[52rem]:justify-end"
                >
                    <button v-if="tindakanLangsung === 'lanjut'" type="button" class="tombol tombol-utama tombol-kecil" @click="izinkanLanjut">
                        Izinkan lanjut
                    </button>
                    <button v-if="tindakanLangsung === 'izinkan'" type="button" class="tombol tombol-utama tombol-kecil" @click="izinkanMasukUlang">
                        Izinkan masuk ulang
                    </button>
                    <button
                        v-if="bisaTandaiHadir && ! orang.waktu_bisa_dipotong"
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        @click="izinkan('Tandai ' + orang.nama + ' hadir? Pastikan orangnya ada di ruangan.', 'Tandai hadir')"
                    >
                        Tandai hadir
                    </button>
                    <button v-if="bolehDariRumah" type="button" class="tombol tombol-sekunder tombol-kecil" @click="izinkanDariRumah">
                        Izinkan dari rumah
                    </button>
                    <button
                        v-if="adaLembar"
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil ml-auto @min-[52rem]:ml-0"
                        :aria-label="'Bantu ' + orang.nama"
                        @click="bukaLembar"
                    >
                        Bantu
                    </button>
                </div>
            </div>
        </component>

        <p v-if="catatan" class="px-4 pb-3 text-base text-red-700">{{ catatan }}</p>
        <p v-if="tokenBaru" class="px-4 pb-3 text-base font-semibold text-merek-800">
            {{ orang.ruangan }} dibuka lagi. Token: <span class="tabular-nums">{{ tokenBaru }}</span>
        </p>

        <KartuPopup v-if="lembar" lembar @tutup="lembar = false">
            <template #judul>
                <div class="mb-4 flex items-start gap-2">
                    <div class="min-w-0 grow">
                        <h2 class="text-lg font-bold tracking-tight">{{ orang.nama }}</h2>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2.5 gap-y-1">
                            <Lencana :warna="lencana.warna">{{ lencana.kata }}</Lencana>
                            <span v-if="orang.keadaan !== 'belum_masuk'" class="text-sm text-slate-600 tabular-nums">
                                {{ orang.terjawab }}/{{ orang.jumlah_soal }} jawaban
                            </span>
                            <span v-if="sisaMenit !== null" class="text-sm text-slate-600 tabular-nums">sisa {{ sisaMenit }} menit</span>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="tombol tombol-kecil w-11 shrink-0 px-0 text-slate-600 hover:bg-slate-100"
                        aria-label="Tutup"
                        title="Tutup"
                        @click="lembar = false"
                    >
                        <Ikon nama="tutup" kelas="h-6 w-6" />
                    </button>
                </div>
            </template>

            <!-- Kumpulkan sekarang selalu paling bawah, karena tidak bisa
                 dibatalkan guru dan pengawas. Dulu di tengah dan gampang
                 tersentuh, 1 Desember 2026. Siswa terkunci tidak mendapat
                 Izinkan masuk ulang di sini, karena tombol Izinkan lanjut di
                 kartunya memakai alamat yang sama beserta peringatan memeriksa
                 layar HP. -->
            <div v-if="langkah === 'pilih'" class="space-y-2">
                <button v-if="bisaMasukUlang && ! terkunci" type="button" class="pilihan-tindakan" @click="izinkanMasukUlang">
                    <span class="ubin-tindakan bg-merek-50 text-merek-700"><Ikon nama="ponsel" /></span>
                    <span class="block min-w-0 grow">
                        <span class="block font-semibold">Izinkan masuk ulang</span>
                        <span class="block text-sm text-slate-600">Bisa masuk lagi dari HP lain</span>
                    </span>
                </button>

                <button v-if="dariRumahDiLembar" type="button" class="pilihan-tindakan" @click="izinkanDariRumah">
                    <span class="ubin-tindakan bg-merek-50 text-merek-700"><Ikon nama="beranda" /></span>
                    <span class="block min-w-0 grow">
                        <span class="block font-semibold">Izinkan dari rumah</span>
                        <span class="block text-sm text-slate-600">Mengerjakan tanpa token dan tanpa pengawas</span>
                    </span>
                </button>

                <button v-if="bisaBukaKembali" type="button" class="pilihan-tindakan" @click="langkah = 'buka'">
                    <span class="ubin-tindakan bg-merek-50 text-merek-700"><Ikon nama="ulang" /></span>
                    <span class="block min-w-0 grow">
                        <span class="block font-semibold">Buka kembali</span>
                        <span class="block text-sm text-slate-600">
                            Lanjut {{ orang.menit_buka_kembali }} menit lagi, tercatat atas nama Anda
                        </span>
                    </span>
                    <Ikon nama="panah" kelas="h-5 w-5 shrink-0 text-slate-500" />
                </button>

                <button v-if="bisaPindah" type="button" class="pilihan-tindakan" @click="bukaPindah">
                    <span class="ubin-tindakan bg-merek-50 text-merek-700"><Ikon nama="geser" /></span>
                    <span class="block min-w-0 grow">
                        <span class="block font-semibold">Pindah ruang</span>
                        <span class="block text-sm text-slate-600">Tetap mengerjakan tanpa token baru</span>
                    </span>
                    <Ikon nama="panah" kelas="h-5 w-5 shrink-0 text-slate-500" />
                </button>

                <Link v-if="ruang" :href="'/pengawas/sesi/' + orang.sesi_id" class="tombol tombol-sekunder tombol-kecil w-full">
                    Buka {{ orang.ruangan }}
                </Link>

                <button v-if="bisaKumpulkan" type="button" class="pilihan-tindakan" @click="kumpulkan">
                    <span class="ubin-tindakan bg-red-50 text-red-700"><Ikon nama="kumpulkan" /></span>
                    <span class="block min-w-0 grow">
                        <span class="block font-semibold text-red-700">Kumpulkan sekarang</span>
                        <span class="block text-sm text-slate-600">
                            {{ orang.terjawab }} dari {{ orang.jumlah_soal }} jawaban tersimpan ikut dinilai
                        </span>
                    </span>
                </button>
            </div>

            <div v-else-if="langkah === 'pindah'">
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="langkah = 'pilih'">
                    <Ikon nama="kembali" kelas="h-5 w-5" />
                    Kembali
                </button>

                <h3 class="mt-4 text-base font-semibold">Pindah ke ruang</h3>

                <p v-if="pilihanRuang === null" class="mt-2 text-base text-slate-600">Memuat ruang...</p>
                <p v-else-if="! pilihanRuang.length && ! salahIsi" class="mt-2 text-base text-slate-600">Tidak ada ruang lain yang sedang berjalan.</p>

                <div v-else class="mt-2 space-y-2">
                    <button v-for="satu in pilihanRuang" :key="satu.id" type="button" class="pilihan-tindakan" @click="pindahKe(satu)">
                        <span class="block min-w-0 grow">
                            <span class="block font-semibold wrap-break-word">{{ satu.ruangan }}</span>
                            <span class="block text-sm text-slate-600">
                                <span class="whitespace-nowrap">{{ satu.jam }}</span>
                                <span v-if="satu.token" class="whitespace-nowrap"> · Token <span class="tabular-nums">{{ satu.token }}</span></span>
                                <span class="whitespace-nowrap"> · {{ satu.siswa }} siswa</span>
                            </span>
                            <span v-if="satu.mapel.length" class="block text-sm text-slate-600 wrap-break-word">{{ satu.mapel.join(', ') }}</span>
                            <span class="block text-sm text-slate-600">{{ satu.pengawas ? 'Pengawas ' + satu.pengawas : 'Belum ada pengawas' }}</span>
                            <span v-if="satu.kelas_sama" class="mt-1 block"><Lencana warna="biru">Ada teman sekelasnya</Lencana></span>
                        </span>
                    </button>
                </div>

                <p v-if="salahIsi" class="mt-2 text-base text-red-700">{{ salahIsi }}</p>
            </div>

            <div v-else>
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="langkah = 'pilih'">
                    <Ikon nama="kembali" kelas="h-5 w-5" />
                    Kembali
                </button>

                <fieldset class="mt-4">
                    <legend class="text-base font-semibold">Alasan</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button
                            v-for="satu in alasanTampil"
                            :key="satu"
                            type="button"
                            class="tombol tombol-kecil"
                            :class="isian.alasan === satu ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="isian.alasan === satu"
                            @click="isian.alasan = satu"
                        >
                            {{ SEBUTAN_ALASAN[satu] }}
                        </button>
                    </div>
                </fieldset>

                <p class="mt-4 text-base">
                    Lanjut <span class="font-semibold tabular-nums">{{ orang.menit_buka_kembali }} menit</span> lagi
                </p>
                <!-- Dipotong server saat siswa masuk lagi, keputusan pemilik
                     produk 30 November 2026. Lihat waktuSelesai di
                     Api\UjianController. -->
                <p class="mt-1 text-sm text-slate-600">Waktu yang tetap dipakai mengerjakan selama terputus tidak dikembalikan.</p>

                <label v-if="isian.alasan === 'lainnya'" class="mt-4 block">
                    <span class="block text-base font-semibold">Catatan</span>
                    <textarea v-model="isian.catatan" rows="2" class="isian mt-1"></textarea>
                </label>

                <p class="mt-4 text-sm text-slate-600">Tercatat atas nama Anda.</p>

                <p v-if="salahIsi" class="mt-2 text-base text-red-700">{{ salahIsi }}</p>
            </div>

            <template v-if="langkah === 'buka'" #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="langkah = 'pilih'">Batal</button>
                <button type="button" class="tombol tombol-utama" :disabled="sedangMembuka" @click="bukaKembali">Buka kembali</button>
            </template>
        </KartuPopup>
    </li>
</template>
