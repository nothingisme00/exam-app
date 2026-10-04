<script>
export const KEADAAN = {
    terputus: { warna: 'merah', kata: 'Terputus' },
    belum_masuk: { warna: 'kuning', kata: 'Belum masuk' },
    mengerjakan: { warna: 'hijau', kata: 'Mengerjakan' },
    selesai: { warna: 'biru', kata: 'Selesai' },
}
</script>

<script setup>
import { Link } from '@inertiajs/vue3'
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

const berjalan = computed(() => ['mengerjakan', 'terputus'].includes(props.orang.keadaan))

// Tidak dicentang saat sesi dibuka, terlambat, atau ditambahkan operator
// sesudahnya. Token saja tidak cukup untuk masuk. Selama sesinya belum
// dibuka, daftar hadirnya belum diisi, jadi siswa itu cukup belum masuk.
const tidakHadir = computed(() => props.orang.sesi_dibuka
    && props.orang.keadaan === 'belum_masuk' && ! props.orang.hadir)

function pesanDari(hasil) {
    if (hasil.status === 403) {
        return 'Anda tidak berwenang untuk siswa ini. Mintalah operator.'
    }

    if (hasil.status === 0) {
        return 'Belum tersambung. Periksa jaringan lalu coba lagi.'
    }

    return Object.values(hasil.isi.errors ?? {}).flat().join(' ') || hasil.isi.message || 'Isian belum lengkap.'
}

function bukaPanel() {
    panel.value = ! panel.value
    isian.value = { alasan: 'perangkat_rusak', catatan: '', tambahan_menit: 10 }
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

// HP siswa mengirim jawaban paling cepat tiap 20 detik. Angka tersimpan
// ditampilkan dulu supaya pengawas bisa mencocokkannya dengan siswanya.
async function kumpulkan() {
    const { nama, terjawab, jumlah_soal: jumlah } = props.orang

    const setuju = await tanya(
        'Sudah tersimpan ' + terjawab + ' dari ' + jumlah + ' jawaban ' + nama + '. '
            + 'Jawaban yang belum terkirim dari perangkatnya tidak ikut dinilai.',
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
    <!-- Tombolnya selalu di baris sendiri. Tiga tombol di samping nama
         menjepit nama siswa jadi kolom sempit di laptop 1366 piksel. -->
    <li class="p-4">
        <div class="flex flex-wrap items-center gap-2">
            <p class="text-base font-semibold">{{ orang.nama }}</p>
            <Lencana v-if="tidakHadir">Tidak hadir</Lencana>
            <Lencana v-else :warna="KEADAAN[orang.keadaan].warna">{{ KEADAAN[orang.keadaan].kata }}</Lencana>
            <Lencana v-if="orang.sampai_jam_sesi">Sampai jam sesi</Lencana>
            <Lencana v-if="orang.pernah_dibuka_kembali" warna="kuning">Pernah dibuka kembali</Lencana>
            <Lencana v-if="orang.dikumpulkan_oleh">Dikumpulkan oleh {{ orang.dikumpulkan_oleh }}</Lencana>
        </div>
        <p class="mt-1 text-base text-slate-600">
            {{ orang.identitas }}
            <template v-if="ruang"> · {{ orang.ruangan }}</template>
            · {{ orang.terjawab }} dari {{ orang.jumlah_soal }} tersimpan
            <template v-if="berjalan && orang.sisa_detik !== null">
                · sisa {{ Math.floor(orang.sisa_detik / 60) }} menit
            </template>
        </p>

        <div v-if="ruang || tidakHadir || orang.keadaan !== 'belum_masuk'" class="mt-3 flex flex-wrap items-center gap-2">
            <template v-if="tidakHadir && orang.waktu_bisa_dipotong">
                <p class="w-full text-base font-medium">Tandai hadir, beri waktu:</p>
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="tandaiHadir(true)">
                    {{ orang.menit_sampai_jam_sesi }} menit
                </button>
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="tandaiHadir(false)">
                    {{ orang.durasi_menit }} menit
                </button>
            </template>
            <button
                v-else-if="tidakHadir"
                type="button"
                class="tombol tombol-sekunder tombol-kecil"
                @click="izinkan('Tandai ' + orang.nama + ' hadir? Pastikan orangnya ada di ruangan.', 'Tandai hadir')"
            >
                Tandai hadir
            </button>
            <button
                v-if="berjalan"
                type="button"
                class="tombol tombol-sekunder tombol-kecil"
                @click="izinkan('Izinkan ' + orang.nama + ' masuk lagi dari perangkat lain?', 'Izinkan')"
            >
                Izinkan masuk ulang
            </button>
            <button v-if="berjalan" type="button" class="tombol tombol-sekunder tombol-kecil" @click="kumpulkan">
                Kumpulkan sekarang
            </button>
            <button
                v-if="orang.keadaan !== 'belum_masuk'"
                type="button"
                class="tombol tombol-sekunder tombol-kecil"
                @click="bukaPanel"
            >
                Buka kembali
            </button>
            <Link v-if="ruang" :href="'/pengawas/sesi/' + orang.sesi_id" class="tautan ml-2">
                Buka {{ orang.ruangan }}
            </Link>
        </div>

        <p v-if="catatan" class="mt-2 text-base text-red-700">{{ catatan }}</p>

        <div v-if="panel" class="mt-3 space-y-3 rounded-xl border border-slate-200 p-4">
            <p class="text-base text-slate-600">
                Setiap penekanan tombol ini dicatat beserta nama Anda, dan jawaban
                siswa pada detik ini disimpan sebagai salinan beku.
            </p>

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
                    Buka kembali ujian {{ orang.nama }}
                </button>
                <button type="button" class="tombol tombol-sekunder" @click="panel = false">
                    Batal
                </button>
            </div>
        </div>
    </li>
</template>
