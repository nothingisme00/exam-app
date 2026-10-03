<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import BarisPeserta, { KEADAAN } from '../../Komponen/BarisPeserta.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'

// Semua siswa dari semua ruang hari ini dalam satu papan, untuk operator.
// Barisnya sama dengan papan pantau satu ruang, jadi tombol pertolongannya
// bekerja sama persis. Penyaring ruang dan cari hanya di layar, karena
// semua baris sudah terkirim.
const props = defineProps({
    hariIni: { type: String, required: true },
    sesi: { type: Array, required: true },
    peserta: { type: Array, required: true },
    alasanBukaKembali: { type: Array, required: true },
    batasTambahanMenit: { type: Number, required: true },
})

const JEDA_SEGAR_DETIK = 30

const pilihan = ref(null)
const kata = ref('')

const tampil = computed(() => {
    const cari = kata.value.trim().toLowerCase()

    return props.peserta.filter((orang) => (pilihan.value === null || orang.sesi_id === pilihan.value)
        && (cari === '' || orang.nama.toLowerCase().includes(cari) || orang.identitas.startsWith(cari) || orang.nomor_induk?.startsWith(cari)))
})

const ringkasan = computed(() => Object.fromEntries(
    Object.keys(KEADAAN).map((nama) => [nama, tampil.value.filter((orang) => orang.keadaan === nama).length]),
))

function segarkan() {
    router.reload({ only: ['peserta'] })
}

let denyut = null

onMounted(() => (denyut = setInterval(segarkan, JEDA_SEGAR_DETIK * 1000)))

onUnmounted(() => clearInterval(denyut))
</script>

<template>
    <Utama judul="Semua siswa hari ini" :keterangan="hariIni" lebar="max-w-4xl">
        <template #aksi>
            <Link href="/pengawas" class="tombol tombol-sekunder tombol-kecil">Kembali</Link>
        </template>

        <Kosong v-if="sesi.length === 0" judul="Tidak ada ujian hari ini" ikon="pantau" />

        <template v-else>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="tombol tombol-kecil tombol-pil"
                    :class="pilihan === null ? 'tombol-utama' : 'tombol-sekunder'"
                    @click="pilihan = null"
                >
                    Semua ruang
                </button>
                <button
                    v-for="satu in sesi"
                    :key="satu.id"
                    type="button"
                    class="tombol tombol-kecil tombol-pil"
                    :class="pilihan === satu.id ? 'tombol-utama' : 'tombol-sekunder'"
                    @click="pilihan = satu.id"
                >
                    {{ satu.nama }}
                </button>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div
                    v-for="(kabar, nama) in KEADAAN"
                    :key="nama"
                    class="rounded-xl border border-slate-200 bg-white p-4 text-center"
                >
                    <p class="text-2xl font-semibold tabular-nums">{{ ringkasan[nama] }}</p>
                    <p class="text-base text-slate-600">{{ kabar.kata }}</p>
                </div>
            </div>

            <input
                v-model="kata"
                type="search"
                class="isian mt-4"
                placeholder="Cari nama, username, atau NISN"
                aria-label="Cari nama, username, atau NISN"
            >

            <p v-if="tampil.length === 0" class="mt-4 text-base text-slate-600">
                Tidak ada siswa yang cocok.
            </p>

            <ul v-else class="daftar mt-4">
                <BarisPeserta
                    v-for="orang in tampil"
                    :key="orang.id"
                    :orang="orang"
                    :alasan="alasanBukaKembali"
                    :batas-menit="batasTambahanMenit"
                    ruang
                    @berubah="segarkan"
                />
            </ul>
        </template>
    </Utama>
</template>
