<script setup>
import { computed, ref } from 'vue'
import { STATUS, statusPaket } from '../../beranda.js'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import KotakFilter from '../../Komponen/KotakFilter.vue'
import TabelPaket from '../../Komponen/TabelPaket.vue'
import Utama from '../../Layouts/Utama.vue'
import { sebutUjian } from '../../sebutan.js'

const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    menunggu: { type: Array, required: true },
    lainnya: { type: Array, required: true },
})

// Kotak Filter disamakan dengan Data siswa, permintaan pemilik produk 8
// Desember 2026. Satu saringan untuk kedua daftar, jadi cari ditaruh di kotak
// Filter, bukan di kepala salah satu daftar.
const status = ref('semua')
const jenis = ref('semua')
const jenjang = ref('semua')
const cari = ref('')

const semua = computed(() => [...props.menunggu, ...props.lainnya])
const statusAda = computed(() => STATUS
    .map((satu) => ({ ...satu, jumlah: semua.value.filter((paket) => statusPaket(paket) === satu.kunci).length }))
    .filter((satu) => satu.jumlah > 0))
const jenisAda = computed(() => [...new Set(semua.value.map((paket) => paket.jenis_ujian))])
const jenjangAda = computed(() => [...new Set(semua.value.map((paket) => paket.jenjang).filter(Boolean))])

const adaSaringan = computed(() => [status.value, jenis.value, jenjang.value].some((nilai) => nilai !== 'semua'))

function aturUlang() {
    status.value = 'semua'
    jenis.value = 'semua'
    jenjang.value = 'semua'
}

function saring(daftar) {
    const kata = cari.value.trim().toLowerCase()

    return daftar.filter((paket) => (status.value === 'semua' || statusPaket(paket) === status.value)
        && (jenis.value === 'semua' || paket.jenis_ujian === jenis.value)
        && (jenjang.value === 'semua' || paket.jenjang === jenjang.value)
        && (kata === '' || [paket.nama, paket.mapel, paket.guru, paket.kelas].some((isi) => isi?.toLowerCase().includes(kata))))
}

const menungguTampil = computed(() => saring(props.menunggu))
const lainnyaTampil = computed(() => saring(props.lainnya))
</script>

<template>
    <Utama
        atas-judul="Manajemen ujian"
        judul="Paket soal"
        :keterangan="tahunAjaran ? tahunAjaran.nama + ' semester ' + tahunAjaran.semester : ''"
        lebar="max-w-none"
    >
        <KotakFilter v-if="semua.length" judul="Filter paket" :aktif="adaSaringan" @atur-ulang="aturUlang">
            <div class="grid gap-x-4 gap-y-3 @xl:grid-cols-2 @5xl:grid-cols-[2fr_1fr_1fr_1fr]">
                <div class="min-w-0">
                    <label for="cari-paket" class="label-kecil flex min-h-11 items-center">Cari</label>
                    <input
                        id="cari-paket"
                        v-model="cari"
                        type="search"
                        class="isian mt-2"
                        placeholder="Nama paket, mapel, guru, atau kelas"
                    >
                </div>
                <div class="min-w-0">
                    <label for="saring-status" class="label-kecil flex min-h-11 items-center">Status</label>
                    <select id="saring-status" v-model="status" class="isian mt-2">
                        <option value="semua">Semua status</option>
                        <option v-for="satu in statusAda" :key="satu.kunci" :value="satu.kunci">{{ satu.nama }} ({{ satu.jumlah }})</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="saring-jenis" class="label-kecil flex min-h-11 items-center">Jenis ujian</label>
                    <select id="saring-jenis" v-model="jenis" class="isian mt-2">
                        <option value="semua">Semua jenis</option>
                        <option v-for="satu in jenisAda" :key="satu" :value="satu">{{ sebutUjian(satu) }}</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="saring-jenjang" class="label-kecil flex min-h-11 items-center">Jenjang</label>
                    <select id="saring-jenjang" v-model="jenjang" class="isian mt-2">
                        <option value="semua">Semua jenjang</option>
                        <option v-for="satu in jenjangAda" :key="satu" :value="satu">{{ satu }}</option>
                    </select>
                </div>
            </div>
        </KotakFilter>

        <Kosong v-if="menunggu.length === 0" class="mt-4" judul="Tidak ada yang menunggu diperiksa" beres />

        <KotakDaftar
            v-else
            class="mt-4"
            judul="Menunggu diperiksa"
            :jumlah="menunggu.length"
            satuan="paket"
            :tampil="menungguTampil.length"
        >
            <p v-if="menungguTampil.length === 0" class="px-4 py-6 text-base text-slate-600 sm:px-5">
                Tidak ada paket yang cocok.
            </p>
            <TabelPaket v-else :paket="menungguTampil" polos />
        </KotakDaftar>

        <Kosong v-if="lainnya.length === 0" class="mt-4" judul="Belum ada paket lain" ikon="paket" />

        <KotakDaftar
            v-else
            class="mt-4"
            judul="Paket lainnya"
            :jumlah="lainnya.length"
            satuan="paket"
            :tampil="lainnyaTampil.length"
        >
            <p v-if="lainnyaTampil.length === 0" class="px-4 py-6 text-base text-slate-600 sm:px-5">
                Tidak ada paket yang cocok.
            </p>
            <TabelPaket v-else :paket="lainnyaTampil" polos />
        </KotakDaftar>
    </Utama>
</template>
