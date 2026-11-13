<script setup>
import { useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import { sebutUjian } from '../sebutan.js'
import Isian from './Isian.vue'
import KartuPopup from './KartuPopup.vue'
import PilihSasaran from './PilihSasaran.vue'

// Kartu Ubah kelas tujuan di halaman paket draf, keputusan pemilik produk 13
// November 2026. Dulu salah pilih kelas hanya bisa dibetulkan dengan
// menghapus paket. Mapel dan jenis ujian tidak ikut diubah.
const props = defineProps({
    alamat: { type: String, required: true },
    paket: { type: Object, required: true },
    untuk: { type: Object, required: true },
    // Pilihan jenjang dan kelas tahun ajaran paket, bentuknya sama dengan
    // prop jenjang di Paket baru.
    jenjang: { type: Array, required: true },
})

const emit = defineEmits(['tutup'])

const isian = useForm({
    nama: props.paket.nama,
    kelas_ids: [...props.untuk.kelas_ids],
})
const tingkat = ref(props.untuk.tingkat)

// Nama ikut berganti jenjang hanya kalau masih nama buatan sistem, aturan
// yang sama dengan Paket baru. Nama yang sudah diketik guru dibiarkan.
function usulan(tingkatnya) {
    return [
        sebutUjian(props.paket.jenis_ujian),
        props.paket.mapel,
        props.jenjang.find((satu) => satu.tingkat === tingkatnya)?.nama,
    ].filter(Boolean).join(' - ')
}

const ikutJenjang = props.paket.nama === usulan(props.untuk.tingkat)
watch(tingkat, (baru) => {
    if (ikutJenjang) {
        isian.nama = usulan(baru)
    }
})

const kurang = computed(() => (tingkat.value === null ? 'Pilih jenjang' : (isian.kelas_ids.length ? null : 'Pilih kelas')))

function simpan() {
    isian.put(props.alamat, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => emit('tutup'),
    })
}
</script>

<template>
    <KartuPopup lebar="max-w-xl" @tutup="emit('tutup')">
        <template #judul>
            <!-- Fokus awal di judul supaya papan ketik HP tidak langsung naik. -->
            <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">Ubah kelas tujuan</h2>
        </template>

        <form id="kartu-kelas-tujuan" class="mt-3 space-y-5" @submit.prevent="simpan">
            <PilihSasaran
                v-model:kelas-ids="isian.kelas_ids"
                v-model:tingkat="tingkat"
                :jenjang="jenjang"
                :mapel="untuk.mapel"
                :kesalahan="isian.errors.kelas_ids"
            />

            <Isian v-model="isian.nama" label="Nama paket" :kesalahan="isian.errors.nama" />
        </form>

        <template #tombol>
            <p v-if="kurang" class="self-center text-sm text-slate-600 sm:mr-auto">{{ kurang }}</p>
            <button type="button" class="tombol tombol-sekunder" @click="emit('tutup')">Batal</button>
            <button type="submit" form="kartu-kelas-tujuan" class="tombol tombol-utama" :disabled="isian.processing || kurang !== null">
                Simpan
            </button>
        </template>
    </KartuPopup>
</template>
