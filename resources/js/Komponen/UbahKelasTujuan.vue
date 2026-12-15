<script setup>
import { useForm } from '@inertiajs/vue3'
import { computed, ref, useTemplateRef, watch } from 'vue'
import { namaPaket, sasaranKelompok } from '../mapel.js'
import { sebutUjian } from '../sebutan.js'
import Isian from './Isian.vue'
import KartuPopup from './KartuPopup.vue'
import PilihMapel from './PilihMapel.vue'
import PilihSasaran from './PilihSasaran.vue'

// Kartu Ubah di halaman paket draf, keputusan pemilik produk 13 November
// 2026 untuk kelas tujuan dan 21 November 2026 untuk mapel. Dulu salah pilih
// hanya bisa dibetulkan dengan menghapus paket. Jenis ujian tidak ikut
// diubah, karena target soal dan durasinya diwarisi saat paket lahir.
const props = defineProps({
    alamat: { type: String, required: true },
    paket: { type: Object, required: true },
    untuk: { type: Object, required: true },
    // Pilihan jenjang dan kelas tahun ajaran paket, bentuknya sama dengan
    // prop jenjang di Paket baru.
    jenjang: { type: Array, required: true },
    // Daftar mapel sekolah, bentuknya sama dengan prop mapel di Paket baru.
    mapel: { type: Array, required: true },
})

const emit = defineEmits(['tutup'])

const isian = useForm({
    nama: props.paket.nama,
    mapel_id: props.untuk.mapel.id,
    kelas_ids: [...props.untuk.kelas_ids],
    kkm: props.paket.kkm ?? '',
})
const tingkat = ref(props.untuk.tingkat)
const jenjangTerpilih = computed(() => props.jenjang.find((satu) => satu.tingkat === tingkat.value) ?? null)

// Mapel yang diganti ikut menyaring kelas, dan PilihSasaran mencentang ulang
// kelas yang cocok, sama dengan Paket baru.
const mapelTerpilih = computed(() => props.mapel.find((satu) => satu.id === isian.mapel_id) ?? null)
const pilihMapel = useTemplateRef('pilihMapel')
const mapelTujuan = computed(() => mapelTerpilih.value ?? sasaranKelompok(pilihMapel.value?.kelompok))

// Nama ikut berganti mapel, jenjang, dan kelas hanya kalau masih nama buatan
// sistem, aturan yang sama dengan Paket baru. Nama yang sudah diketik guru
// dibiarkan.
function usulan(mapelnya, tingkatnya, kelasIds) {
    return namaPaket(
        sebutUjian(props.paket.jenis_ujian),
        mapelnya,
        props.jenjang.find((satu) => satu.tingkat === tingkatnya),
        kelasIds,
    )
}

const ikutUsulan = props.paket.nama === usulan(props.untuk.mapel, props.untuk.tingkat, props.untuk.kelas_ids)
watch(() => usulan(mapelTujuan.value, tingkat.value, isian.kelas_ids), (baru) => {
    if (ikutUsulan) {
        isian.nama = baru
    }
})

const kurang = computed(() => {
    if (tingkat.value === null) return 'Pilih jenjang'
    if (! isian.mapel_id) return 'Pilih mapel'
    if (! isian.kelas_ids.length) return 'Pilih kelas'

    return null
})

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
            <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">Ubah mapel dan kelas</h2>
        </template>

        <form id="kartu-kelas-tujuan" class="mt-3 space-y-5" @submit.prevent="simpan">
            <!-- Urutan Jenjang, Mata pelajaran, Kelas sama dengan Paket baru. -->
            <PilihSasaran
                v-model:kelas-ids="isian.kelas_ids"
                v-model:tingkat="tingkat"
                :jenjang="jenjang"
                :mapel="mapelTujuan"
                :kesalahan="isian.errors.kelas_ids"
            >
                <PilihMapel ref="pilihMapel" v-model="isian.mapel_id" :mapel="mapel" :jenjang="jenjangTerpilih" :kesalahan="isian.errors.mapel_id" />
            </PilihSasaran>

            <Isian v-model="isian.nama" label="Nama paket" :kesalahan="isian.errors.nama" />

            <!-- KKM diisi guru, 8 Desember 2026. Hanya untuk menghitung siswa
                 di bawahnya di beranda dan rekap, tidak mengubah nilai. -->
            <Isian v-slot="{ id, salah }" v-model="isian.kkm" label="KKM" :kesalahan="isian.errors.kkm">
                <input
                    :id="id"
                    v-model="isian.kkm"
                    type="text"
                    inputmode="numeric"
                    maxlength="3"
                    placeholder="Tidak wajib"
                    autocomplete="off"
                    class="isian mt-2 sm:max-w-40"
                    :class="{ 'isian-salah': salah }"
                >
            </Isian>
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
