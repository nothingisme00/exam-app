<script setup>
import { Link, router } from '@inertiajs/vue3'
import { onMounted, ref } from 'vue'
import BarisPeserta from '../../Komponen/BarisPeserta.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    cari: { type: String, required: true },
    peserta: { type: Array, required: true },
    alasanBukaKembali: { type: Array, required: true },
    batasTambahanMenit: { type: Number, required: true },
})

const BATAS_HASIL = 20

const kata = ref(props.cari)
const kotak = ref(null)

function carikan() {
    router.get('/pengawas/peserta', { cari: kata.value }, { preserveState: true, replace: true })
}

onMounted(() => kotak.value?.focus())
</script>

<template>
    <Utama judul="Cari peserta" keterangan="Semua ruang, sejak kemarin" lebar="max-w-4xl">
        <template #aksi>
            <Link href="/pengawas" class="tombol tombol-sekunder tombol-kecil">Kembali</Link>
        </template>

        <form class="flex gap-2" @submit.prevent="carikan">
            <input
                ref="kotak"
                v-model="kata"
                type="search"
                class="isian"
                placeholder="Nama, username, atau NISN"
                aria-label="Nama, username, atau NISN"
            >
            <button type="submit" class="tombol tombol-utama shrink-0">Cari</button>
        </form>

        <p v-if="cari.length >= 2 && peserta.length === 0" class="mt-4 text-base text-slate-600">
            Tidak ada peserta dengan nama, username, atau NISN itu.
        </p>

        <ul v-if="peserta.length" class="daftar mt-4">
            <BarisPeserta
                v-for="orang in peserta"
                :key="orang.id"
                :orang="orang"
                :alasan="alasanBukaKembali"
                :batas-menit="batasTambahanMenit"
                ruang
                @berubah="router.reload({ only: ['peserta'] })"
            />
        </ul>

        <p v-if="peserta.length === BATAS_HASIL" class="mt-3 text-base text-slate-600">
            Yang tampil baru {{ BATAS_HASIL }} teratas. Ketik nama lebih lengkap.
        </p>
    </Utama>
</template>
