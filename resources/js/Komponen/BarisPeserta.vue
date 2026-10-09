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

const panel = ref(false)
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

// Siswa terputus hampir pasti butuh pertolongan, jadi tombolnya langsung
// tampil. Siswa lain lewat satu tombol Bantu, keputusan pemilik produk 9
// Oktober 2026, supaya ruang 30 siswa tidak berisi 90 tombol. Dibaca dari
// keadaan tiap penyegaran, jadi baris yang tersambung lagi kembali tenang.
const bantu = ref(false)
const adaPertolongan = computed(() => bisaMasukUlang.value || bisaKumpulkan.value || bisaBukaKembali.value)
const terputus = computed(() => props.orang.keadaan === 'terputus')
const tampilPertolongan = computed(() => adaPertolongan.value && (terputus.value || bantu.value))

function alihBantu() {
    bantu.value = ! bantu.value
    panel.value = false
}

function pesanDari(hasil) {
    if (hasil.status === 403) {
        return 'Hanya operator yang bisa.'
    }

    if (hasil.status === 0) {
        return 'Belum tersambung. Coba lagi.'
    }

    return Object.values(hasil.isi.errors ?? {}).flat().join(' ') || hasil.isi.message || 'Isian belum lengkap.'
}

// Bantu ikut terbuka supaya isian alasan tidak hilang kalau siswanya
// tersambung lagi di tengah pengisian.
function bukaPanel() {
    panel.value = ! panel.value
    bantu.value = true
    isian.value = { alasan: 'perangkat_rusak', catatan: '', tambahan_menit: 10 }
    salahIsi.value = ''
}

async function jalankan(alamat, isi = {}) {
    catatan.value = ''

    const hasil = await kirim('/api/pengawas/peserta/' + props.orang.id + '/' + alamat, isi)

    if (hasil.berhasil) {
        bantu.value = false
        emit('berubah')
    }

    return hasil
}

// Satu pintu untuk dua tombol. Izinkan masuk ulang dan Tandai hadir sama
// sama berarti pengawas menjamin siswa ini boleh masuk sekarang.
async function izinkan(pertanyaan, tombol, isi = {}) {
    if (! await tanya(pertanyaan, { tombol })) {
        return
    }

    const hasil = await jalankan('izinkan-masuk-ulang', isi)

    if (! hasil.berhasil) {
        catatan.value = pesanDari(hasil)
    }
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

    panel.value = false
}
</script>

<template>
    <!-- Tombol pertolongan selalu di baris sendiri. Tiga tombol di samping
         nama menjepit nama siswa jadi kolom sempit di laptop 1366 piksel.
         Hanya Bantu yang kecil boleh duduk di samping nama. -->
    <li class="p-4">
        <div class="flex items-start gap-3">
            <div class="min-w-0 grow">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-base font-semibold">{{ orang.nama }}</p>
                    <Lencana v-if="tidakHadir">Tidak hadir</Lencana>
                    <Lencana v-else :warna="KEADAAN[orang.keadaan].warna">{{ KEADAAN[orang.keadaan].kata }}</Lencana>
                    <Lencana v-if="orang.dari_rumah">Dari rumah</Lencana>
                    <Lencana v-if="orang.sampai_jam_sesi">Waktu sampai {{ orang.jam_selesai_sesi }}</Lencana>
                    <Lencana v-if="orang.pernah_dibuka_kembali" warna="kuning">Dibuka kembali</Lencana>
                    <Lencana v-if="orang.dikumpulkan_oleh">Dikumpulkan oleh {{ orang.dikumpulkan_oleh }}</Lencana>
                </div>
                <p class="mt-1 text-base text-slate-600">
                    {{ orang.identitas }}
                    <template v-if="ruang"> · {{ orang.ruangan }}</template>
                    · {{ orang.terjawab }}/{{ orang.jumlah_soal }} jawaban
                    <template v-if="berjalan && orang.sisa_detik !== null">
                        · sisa {{ Math.floor(orang.sisa_detik / 60) }} menit
                    </template>
                    <!-- PRD 12: hanya ditampilkan, tanpa hukuman otomatis, karena
                         telepon masuk dan layar yang mati sendiri ikut terhitung. -->
                    <template v-if="orang.jumlah_keluar"> · keluar halaman {{ orang.jumlah_keluar }} kali</template>
                </p>
            </div>

            <button
                v-if="adaPertolongan && ! terputus"
                type="button"
                class="tombol tombol-kecil shrink-0"
                :class="bantu ? 'tombol-utama' : 'tombol-sekunder'"
                :aria-expanded="bantu"
                @click="alihBantu"
            >
                Bantu
            </button>
        </div>

        <div
            v-if="ruang || bisaTandaiHadir || bolehDariRumah || tampilPertolongan"
            class="mt-3 flex flex-wrap items-center gap-2"
        >
            <template v-if="bisaTandaiHadir && orang.waktu_bisa_dipotong">
                <p class="w-full text-base font-medium">Tandai hadir, beri waktu:</p>
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="tandaiHadir(true)">
                    {{ orang.menit_sampai_jam_sesi }} menit
                </button>
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="tandaiHadir(false)">
                    {{ orang.durasi_menit }} menit
                </button>
            </template>
            <button
                v-else-if="bisaTandaiHadir"
                type="button"
                class="tombol tombol-sekunder tombol-kecil"
                @click="izinkan('Tandai ' + orang.nama + ' hadir? Pastikan orangnya ada di ruangan.', 'Tandai hadir')"
            >
                Tandai hadir
            </button>
            <button v-if="bolehDariRumah" type="button" class="tombol tombol-sekunder tombol-kecil" @click="izinkanDariRumah">
                Izinkan dari rumah
            </button>
            <template v-if="tampilPertolongan">
                <button
                    v-if="bisaMasukUlang"
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil"
                    @click="izinkan('Izinkan ' + orang.nama + ' masuk lagi dari perangkat lain?', 'Izinkan')"
                >
                    Izinkan masuk ulang
                </button>
                <button v-if="bisaKumpulkan" type="button" class="tombol tombol-sekunder tombol-kecil" @click="kumpulkan">
                    Kumpulkan sekarang
                </button>
                <button v-if="bisaBukaKembali" type="button" class="tombol tombol-sekunder tombol-kecil" @click="bukaPanel">
                    Buka kembali
                </button>
            </template>
            <Link v-if="ruang" :href="'/pengawas/sesi/' + orang.sesi_id" class="tombol tombol-sekunder tombol-kecil">
                Buka {{ orang.ruangan }}
            </Link>
        </div>

        <p v-if="catatan" class="mt-2 text-base text-red-700">{{ catatan }}</p>

        <div v-if="panel" class="mt-3 space-y-3 rounded-xl border border-slate-200 p-4">
            <p class="text-base text-slate-600">Tercatat atas nama Anda.</p>

            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block">
                    <span class="block text-base font-medium">Alasan</span>
                    <select v-model="isian.alasan" class="isian mt-1">
                        <option v-for="satu in alasan" :key="satu" :value="satu">
                            {{ SEBUTAN_ALASAN[satu] }}
                        </option>
                    </select>
                </label>

                <label class="block">
                    <span class="block text-base font-medium">Tambahan menit</span>
                    <input
                        v-model.number="isian.tambahan_menit"
                        type="number"
                        min="1"
                        :max="batasMenit"
                        class="isian mt-1"
                    >
                </label>
            </div>

            <label v-if="isian.alasan === 'lainnya'" class="block">
                <span class="block text-base font-medium">Catatan</span>
                <textarea v-model="isian.catatan" rows="2" class="isian mt-1"></textarea>
            </label>

            <p v-if="salahIsi" class="text-base text-red-700">{{ salahIsi }}</p>

            <div class="flex flex-col gap-2 sm:flex-row">
                <button type="button" class="tombol tombol-utama" @click="bukaKembali">
                    Buka kembali
                </button>
                <button type="button" class="tombol tombol-sekunder" @click="panel = false">
                    Batal
                </button>
            </div>
        </div>
    </li>
</template>
