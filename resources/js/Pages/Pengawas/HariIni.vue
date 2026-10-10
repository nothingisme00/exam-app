<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import BarisPeserta, { KEADAAN } from '../../Komponen/BarisPeserta.vue'
import KepalaDaftarPeserta from '../../Komponen/KepalaDaftarPeserta.vue'
import Kosong from '../../Komponen/Kosong.vue'
import SaringKeadaan from '../../Komponen/SaringKeadaan.vue'
import Utama from '../../Layouts/Utama.vue'
import { buatAlarm, buatPemantauKunci, tanda } from '../../alarm.js'
import { muatUlang, segarBerkala } from '../../segar.js'

// Semua siswa dari semua ruang hari ini dalam satu papan, untuk operator.
// Barisnya sama dengan papan pantau satu ruang, jadi tombol pertolongannya
// bekerja sama persis. Penyaring ruang dan cari hanya di layar, karena
// semua baris sudah terkirim.
const props = defineProps({
    hariIni: { type: String, required: true },
    sesi: { type: Array, required: true },
    peserta: { type: Array, required: true },
    hanyaTidakHadir: { type: Boolean, default: false },
    alasanBukaKembali: { type: Array, required: true },
})

const pilihan = ref(null)
const kata = ref('')

// Laporan pengawas: siswa yang tidak dicentang di ruang yang belum ditutup.
// Operator memutuskan dari sini boleh tidaknya mengerjakan dari rumah.
const perluKeputusan = (orang) => orang.tidak_hadir && ! orang.sesi_ditutup
const tidakHadirSaja = ref(props.hanyaTidakHadir)
const jumlahTidakHadir = computed(() => props.peserta.filter(perluKeputusan).length)

const saring = ref('semua')

const dasar = computed(() => {
    const cari = kata.value.trim().toLowerCase()

    return props.peserta.filter((orang) => (pilihan.value === null || orang.sesi_id === pilihan.value)
        && (! tidakHadirSaja.value || perluKeputusan(orang))
        && (cari === '' || orang.nama.toLowerCase().includes(cari) || orang.identitas.startsWith(cari) || orang.nomor_induk?.startsWith(cari)))
})

// Dihitung sebelum saringan keadaan. Kalau sesudahnya, memilih Terputus
// membuat angka di tombol lain jadi nol.
const ringkasan = computed(() => Object.fromEntries(
    Object.keys(KEADAAN).map((nama) => [nama, dasar.value.filter((orang) => orang.keadaan === nama).length]),
))

const tampil = computed(() => (saring.value === 'semua'
    ? dasar.value
    : dasar.value.filter((orang) => orang.keadaan === saring.value)))

function segarkan() {
    return muatUlang(router, ['peserta'])
}

// Tanda pendek begitu ada siswa yang baru terkunci di ruang manapun, sama
// dengan papan pantau satu ruang. Disiapkan di ketukan pertama.
const alarm = buatAlarm(tanda)
const pantauKunci = buatPemantauKunci()

pantauKunci.periksa(props.peserta)

watch(() => props.peserta, (baru) => {
    if (pantauKunci.periksa(baru)) {
        alarm.bunyikan()
    }
})

function siapkanAlarm() {
    alarm.siapkan()
}

let hentikan = null

onMounted(() => {
    hentikan = segarBerkala(segarkan)
    document.addEventListener('click', siapkanAlarm, { once: true })
})

onUnmounted(() => {
    hentikan?.()
    document.removeEventListener('click', siapkanAlarm)
})
</script>

<template>
    <Utama judul="Semua siswa hari ini" :keterangan="hariIni" lebar="max-w-5xl">
        <template #aksi>
            <Link href="/pengawas" class="tombol tombol-sekunder tombol-kecil">Kembali</Link>
        </template>

        <Kosong v-if="sesi.length === 0" judul="Tidak ada ujian hari ini" ikon="pantau" />

        <template v-else>
            <p
                v-if="jumlahTidakHadir || tidakHadirSaja"
                class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
            >
                {{ jumlahTidakHadir }} siswa tidak hadir.
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="tidakHadirSaja = ! tidakHadirSaja">
                    {{ tidakHadirSaja ? 'Tampilkan semua' : 'Lihat' }}
                </button>
            </p>

            <!-- Ruang berupa kotak pilihan, bukan pil, supaya tidak terbaca satu
                 kelompok dengan tombol keadaan di bawahnya, dan tetap rapi
                 kalau ruangnya banyak. -->
            <div class="flex flex-col gap-2 sm:flex-row">
                <select v-model="pilihan" class="isian sm:w-56" aria-label="Ruang">
                    <option :value="null">Semua ruang</option>
                    <option v-for="satu in sesi" :key="satu.id" :value="satu.id">{{ satu.nama }}</option>
                </select>

                <input
                    v-model="kata"
                    type="search"
                    class="isian"
                    placeholder="Nama, username, atau NISN"
                    aria-label="Cari nama, username, atau NISN"
                >
            </div>

            <SaringKeadaan v-model="saring" :ringkasan="ringkasan" class="mt-4" />

            <p v-if="tampil.length === 0" class="mt-4 text-base text-slate-600">Tidak ada siswa.</p>

            <ul v-else class="mt-4 space-y-2 @container">
                <KepalaDaftarPeserta />
                <BarisPeserta
                    v-for="orang in tampil"
                    :key="orang.id"
                    :orang="orang"
                    :alasan="alasanBukaKembali"
                    ruang
                    @berubah="segarkan"
                />
            </ul>
        </template>
    </Utama>
</template>
