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
import { tanya } from '../tanya.js'
import { kirim } from '../ujian/kirim.js'
import Ikon from './Ikon.vue'
import KartuPopup from './KartuPopup.vue'
import Lencana from './Lencana.vue'

// Satu siswa beserta tombol pertolongannya. Dipakai papan pantau satu ruang
// dan halaman cari peserta lintas ruang, supaya tombol yang sama bekerja
// sama persis di kedua tempat.
const props = defineProps({
    orang: { type: Object, required: true },
    alasan: { type: Array, required: true },
    batasMenit: { type: Number, required: true },
    ruang: { type: Boolean, default: false },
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
const isian = ref({ alasan: 'perangkat_rusak', catatan: '', tambahan_menit: 10 })
const salahIsi = ref('')
const catatan = ref('')

const halaman = usePage()
const operator = computed(() => halaman.props.pengguna?.peran === 'operator')

const berjalan = computed(() => ['mengerjakan', 'terputus'].includes(props.orang.keadaan))

// Tidak dicentang saat sesi dibuka, terlambat, atau ditambahkan operator
// sesudahnya. Token saja tidak cukup untuk masuk. Aturannya satu di
// KeadaanPeserta::tidakHadir.
const tidakHadir = computed(() => props.orang.tidak_hadir)

// Siswa sakit atau berhalangan, keputusan pemilik produk 5 Oktober 2026.
// Pengawas melapor dengan menghapus centangnya, lalu operator yang
// memutuskan, karena pengawas tidak tahu siswa itu sakit atau membolos.
const bolehDariRumah = computed(() => operator.value && tidakHadir.value && ! props.orang.sesi_ditutup)

// Tombol yang ditolak server atau tidak ada gunanya tidak digambar. Siswa
// tidak bisa masuk ke sesi yang sudah ditutup, dan Buka kembali milik
// pengawas mengikuti WewenangPengawas::pengawasBolehBukaKembali.
const bisaTandaiHadir = computed(() => tidakHadir.value && ! props.orang.sesi_ditutup)
const bisaMasukUlang = computed(() => berjalan.value && ! props.orang.sesi_ditutup)
const bisaKumpulkan = computed(() => berjalan.value && (operator.value || ! props.orang.sesi_ditutup))
const bisaBukaKembali = computed(() => props.orang.keadaan !== 'belum_masuk'
    && (operator.value || props.orang.pengawas_boleh_buka_kembali))

// Siswa terputus dan siswa tidak hadir hampir pasti butuh pertolongan, jadi
// tombolnya langsung tampil. Siswa lain lewat lembar Bantu, supaya ruang 30
// siswa tidak berisi 90 tombol. Dibaca dari keadaan tiap penyegaran, jadi
// baris yang tersambung lagi kembali tenang.
const tindakanLangsung = computed(() => {
    if (bisaTandaiHadir.value || bolehDariRumah.value) {
        return 'hadir'
    }

    return props.orang.keadaan === 'terputus' && bisaMasukUlang.value ? 'izinkan' : null
})

const adaLembar = computed(() => bisaMasukUlang.value || bisaKumpulkan.value || bisaBukaKembali.value || props.ruang)

// Baris tanpa tombol langsung menjadi satu tombol besar yang membuka lembar
// Bantu. Tombol kecil di samping nama dulu menghimpit nama siswa di HP.
const seluruhnyaTombol = computed(() => ! tindakanLangsung.value && adaLembar.value)

const lencana = computed(() => (tidakHadir.value
    ? { warna: 'netral', kata: 'Tidak hadir' }
    : KEADAAN[props.orang.keadaan]))

const persen = computed(() => (props.orang.jumlah_soal
    ? Math.min(100, Math.round(props.orang.terjawab / props.orang.jumlah_soal * 100))
    : 0))

const sisaMenit = computed(() => (berjalan.value && props.orang.sisa_detik !== null
    ? Math.floor(props.orang.sisa_detik / 60)
    : null))

// Pilihan menit buka kembali, dibatasi wewenang pengawas di server.
const pilihanMenit = computed(() => {
    const pilihan = [5, 10, 15, 30].filter((menit) => menit <= props.batasMenit)

    return pilihan.includes(props.batasMenit) ? pilihan : [...pilihan, props.batasMenit]
})

function pesanDari(hasil) {
    if (hasil.status === 403) {
        return 'Hanya operator yang bisa.'
    }

    if (hasil.status === 0) {
        return 'Belum tersambung. Coba lagi.'
    }

    return Object.values(hasil.isi.errors ?? {}).flat().join(' ') || hasil.isi.message || 'Isian belum lengkap.'
}

function bukaLembar() {
    lembar.value = true
    langkah.value = 'pilih'
    isian.value = { alasan: 'perangkat_rusak', catatan: '', tambahan_menit: Math.min(10, props.batasMenit) }
    salahIsi.value = ''
}

async function jalankan(alamat, isi = {}) {
    catatan.value = ''

    const hasil = await kirim('/api/pengawas/peserta/' + props.orang.id + '/' + alamat, isi)

    if (hasil.berhasil) {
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
        catatan.value = pesanDari(hasil)
    }
}

function izinkanMasukUlang() {
    return izinkan('Izinkan ' + props.orang.nama + ' masuk lagi dari perangkat lain?', 'Izinkan')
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

// HP siswa mengirim jawaban paling cepat tiap 20 detik. Angka tersimpan
// ditampilkan dulu supaya pengawas bisa mencocokkannya dengan siswanya,
// karena yang belum terkirim tidak ikut dinilai.
async function kumpulkan() {
    const { nama, terjawab, jumlah_soal: jumlah } = props.orang

    lembar.value = false

    const setuju = await tanya(
        'Kumpulkan ujian ' + nama + '? ' + terjawab + ' dari ' + jumlah + ' jawaban tersimpan.',
        { tombol: 'Kumpulkan', bahaya: true },
    )

    if (! setuju) {
        return
    }

    const hasil = await jalankan('kumpulkan')

    if (! hasil.berhasil) {
        catatan.value = pesanDari(hasil)
    }
}

async function bukaKembali() {
    const hasil = await jalankan('buka-kembali', isian.value)

    if (! hasil.berhasil) {
        salahIsi.value = pesanDari(hasil)

        return
    }

    lembar.value = false
}
</script>

<template>
    <!-- Satu susunan untuk HP dan layar lebar. Di HP isinya bertumpuk, dan
         begitu barisnya selebar 768 piksel keempat bagiannya berjajar seperti
         tabel. Diukur dari lebar baris, bukan layar, karena papan pantau
         menaruh daftar di kolom kanan sedangkan halaman cari selebar halaman.
         Chrome lama yang belum mengenal @container tetap mendapat susunan HP. -->
    <li class="@container" :class="{ 'bg-red-50': orang.keadaan === 'terputus' }">
        <component
            :is="seluruhnyaTombol ? 'button' : 'div'"
            :type="seluruhnyaTombol ? 'button' : undefined"
            class="grid w-full grid-cols-[minmax(0,1fr)_auto] items-start gap-x-3 gap-y-2 px-4 py-3.5 text-left @3xl:grid-cols-[minmax(0,1fr)_9rem_10rem_15rem] @3xl:items-center @3xl:gap-x-4"
            :class="{ 'transition-colors hover:bg-slate-50': seluruhnyaTombol }"
            @click="seluruhnyaTombol && bukaLembar()"
        >
            <span class="block min-w-0">
                <span class="block truncate text-base font-semibold @3xl:whitespace-normal">{{ orang.nama }}</span>
                <span class="meta mt-0.5">
                    <span>{{ orang.identitas }}</span>
                    <span v-if="ruang">{{ orang.ruangan }}</span>
                </span>
            </span>

            <span class="flex flex-col items-end gap-1 @3xl:items-start">
                <Lencana :warna="lencana.warna">{{ lencana.kata }}</Lencana>
                <Lencana v-if="orang.dari_rumah">Dari rumah</Lencana>
            </span>

            <!-- Di baris Bantu, tombol Bantu duduk di samping jawaban, jadi
                 barisnya tidak bertambah tinggi di HP. -->
            <span class="block @3xl:col-span-1" :class="{ 'col-span-2': ! seluruhnyaTombol }">
                <span v-if="orang.keadaan === 'belum_masuk'" class="block text-sm text-slate-600">Belum mulai</span>
                <template v-else>
                    <span class="meta">
                        <span class="font-semibold text-slate-900 tabular-nums">{{ orang.terjawab }}/{{ orang.jumlah_soal }} tersimpan</span>
                        <span v-if="sisaMenit !== null">sisa {{ sisaMenit }} menit</span>
                        <span v-if="orang.diam_menit">tanpa kabar {{ orang.diam_menit }} menit</span>
                    </span>
                    <span class="mt-2 block h-1 rounded-full bg-slate-200" aria-hidden="true">
                        <span class="block h-1 rounded-full bg-emerald-600" :style="{ width: persen + '%' }" />
                    </span>
                </template>
                <!-- PRD 12: hanya ditampilkan, tanpa hukuman otomatis, karena
                     telepon masuk dan layar yang mati sendiri ikut terhitung. -->
                <span v-if="orang.jumlah_keluar" class="mt-1.5 flex items-center gap-1.5 text-sm font-semibold text-amber-800">
                    <Ikon nama="peringatan" kelas="h-4 w-4 shrink-0" />
                    Keluar halaman {{ orang.jumlah_keluar }} kali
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
            </span>

            <span v-if="seluruhnyaTombol" class="self-end justify-self-end @3xl:self-center">
                <span class="tombol tombol-sekunder tombol-kecil" aria-hidden="true">Bantu</span>
            </span>

            <div v-else-if="tindakanLangsung" class="col-span-2 space-y-2 @3xl:col-span-1">
                <div v-if="tindakanLangsung === 'izinkan'" class="flex gap-2">
                    <button type="button" class="tombol tombol-utama tombol-kecil grow" @click="izinkanMasukUlang">
                        Izinkan masuk ulang
                    </button>
                    <button
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil w-11 shrink-0 px-0"
                        :aria-label="'Tindakan lain untuk ' + orang.nama"
                        title="Tindakan lain"
                        @click="bukaLembar"
                    >
                        <Ikon nama="lainnya" kelas="h-5 w-5" />
                    </button>
                </div>

                <template v-else>
                    <div v-if="bisaTandaiHadir && orang.waktu_bisa_dipotong">
                        <p class="mb-2 text-base font-medium @3xl:text-sm @3xl:font-semibold">Tandai hadir, beri waktu:</p>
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
                    <button
                        v-else-if="bisaTandaiHadir"
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil w-full"
                        @click="izinkan('Tandai ' + orang.nama + ' hadir? Pastikan orangnya ada di ruangan.', 'Tandai hadir')"
                    >
                        Tandai hadir
                    </button>
                    <button v-if="bolehDariRumah" type="button" class="tombol tombol-sekunder tombol-kecil w-full" @click="izinkanDariRumah">
                        Izinkan dari rumah
                    </button>
                    <button v-if="adaLembar" type="button" class="tombol tombol-sekunder tombol-kecil w-full" @click="bukaLembar">
                        Tindakan lain
                    </button>
                </template>
            </div>
        </component>

        <p v-if="catatan" class="px-4 pb-3 text-base text-red-700">{{ catatan }}</p>

        <KartuPopup v-if="lembar" lembar @tutup="lembar = false">
            <template #judul>
                <div class="mb-4 flex items-start gap-2">
                    <div class="min-w-0 grow">
                        <h2 class="text-lg font-bold tracking-tight">{{ orang.nama }}</h2>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2.5 gap-y-1">
                            <Lencana :warna="lencana.warna">{{ lencana.kata }}</Lencana>
                            <span class="meta">
                                <span v-if="orang.keadaan !== 'belum_masuk'">{{ orang.terjawab }} dari {{ orang.jumlah_soal }} tersimpan</span>
                                <span v-if="sisaMenit !== null">sisa {{ sisaMenit }} menit</span>
                            </span>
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

            <div v-if="langkah === 'pilih'" class="space-y-2">
                <button v-if="bisaMasukUlang" type="button" class="pilihan-tindakan" @click="izinkanMasukUlang">
                    <span class="ubin-tindakan bg-merek-50 text-merek-700"><Ikon nama="ponsel" /></span>
                    <span class="block min-w-0 grow">
                        <span class="block font-semibold">Izinkan masuk ulang</span>
                        <span class="block text-sm text-slate-600">Bisa masuk lagi dari HP lain</span>
                    </span>
                </button>

                <button v-if="bisaKumpulkan" type="button" class="pilihan-tindakan" @click="kumpulkan">
                    <span class="ubin-tindakan bg-red-50 text-red-700"><Ikon nama="kumpulkan" /></span>
                    <span class="block min-w-0 grow">
                        <span class="block font-semibold text-red-700">Kumpulkan sekarang</span>
                        <span class="block text-sm text-slate-600">
                            {{ orang.terjawab }} dari {{ orang.jumlah_soal }} jawaban tersimpan ikut dinilai
                        </span>
                    </span>
                </button>

                <button v-if="bisaBukaKembali" type="button" class="pilihan-tindakan" @click="langkah = 'buka'">
                    <span class="ubin-tindakan bg-merek-50 text-merek-700"><Ikon nama="ulang" /></span>
                    <span class="block min-w-0 grow">
                        <span class="block font-semibold">Buka kembali</span>
                        <span class="block text-sm text-slate-600">
                            {{ berjalan ? 'Tambah waktu' : 'Ujian dibuka lagi' }}, tercatat atas nama Anda
                        </span>
                    </span>
                    <Ikon nama="panah" kelas="h-5 w-5 shrink-0 text-slate-500" />
                </button>

                <Link v-if="ruang" :href="'/pengawas/sesi/' + orang.sesi_id" class="tombol tombol-sekunder tombol-kecil w-full">
                    Buka {{ orang.ruangan }}
                </Link>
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
                            v-for="satu in alasan"
                            :key="satu"
                            type="button"
                            class="tombol tombol-kecil tombol-pil"
                            :class="isian.alasan === satu ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="isian.alasan === satu"
                            @click="isian.alasan = satu"
                        >
                            {{ SEBUTAN_ALASAN[satu] }}
                        </button>
                    </div>
                </fieldset>

                <fieldset class="mt-4">
                    <legend class="text-base font-semibold">Tambahan waktu, menit</legend>
                    <div class="mt-2 grid grid-cols-4 gap-2">
                        <button
                            v-for="menit in pilihanMenit"
                            :key="menit"
                            type="button"
                            class="tombol tombol-kecil tombol-pil px-1 tabular-nums"
                            :class="isian.tambahan_menit === menit ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="isian.tambahan_menit === menit"
                            @click="isian.tambahan_menit = menit"
                        >
                            {{ menit }}
                        </button>
                    </div>
                </fieldset>

                <label v-if="isian.alasan === 'lainnya'" class="mt-4 block">
                    <span class="block text-base font-semibold">Catatan</span>
                    <textarea v-model="isian.catatan" rows="2" class="isian mt-1"></textarea>
                </label>

                <p class="mt-4 text-sm text-slate-600">Tercatat atas nama Anda.</p>

                <p v-if="salahIsi" class="mt-2 text-base text-red-700">{{ salahIsi }}</p>
            </div>

            <template v-if="langkah === 'buka'" #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="langkah = 'pilih'">Batal</button>
                <button type="button" class="tombol tombol-utama" @click="bukaKembali">Buka kembali</button>
            </template>
        </KartuPopup>
    </li>
</template>
