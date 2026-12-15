<script setup>
import { Link, router } from '@inertiajs/vue3'
import { onMounted, ref } from 'vue'
import BarisPeserta from '../../Komponen/BarisPeserta.vue'
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import IsianCari from '../../Komponen/IsianCari.vue'
import Utama from '../../Layouts/Utama.vue'
import { satuPerSiswa } from '../../hadir.js'

const props = defineProps({
    cari: { type: String, required: true },
    peserta: { type: Array, required: true },
    alasanBukaKembali: { type: Array, required: true },
})

const BATAS_HASIL = 20

const kata = ref(props.cari)

function carikan() {
    router.get('/pengawas/peserta', { cari: kata.value }, { preserveState: true, replace: true })
}

onMounted(() => document.getElementById('cari-peserta')?.focus())
</script>

<template>
    <Utama judul="Cari peserta" keterangan="Semua ruang, sejak kemarin" lebar="max-w-5xl">
        <template #aksi>
            <Link href="/pengawas" class="tombol tombol-sekunder tombol-kecil">Kembali</Link>
        </template>

        <form class="flex gap-2" @submit.prevent="carikan">
            <IsianCari id="cari-peserta" v-model="kata" class="grow" :tampak-label="false" label="Nama, username, atau NISN" placeholder="Nama, username, atau NISN" />
            <button type="submit" class="tombol tombol-utama shrink-0">Cari</button>
        </form>

        <p v-if="cari.length >= 2 && peserta.length === 0" class="mt-4 text-base text-slate-600">Tidak ditemukan.</p>

        <DaftarGerak v-if="peserta.length" tag="ul" class="kisi-siswa mt-4">
            <BarisPeserta
                v-for="orang in satuPerSiswa(peserta)"
                :key="orang.id"
                :orang="orang"
                :alasan="alasanBukaKembali"
                ruang
                @berubah="router.reload({ only: ['peserta'] })"
            />
        </DaftarGerak>

        <p v-if="peserta.length === BATAS_HASIL" class="mt-3 text-base text-slate-600">
            Hanya {{ BATAS_HASIL }} teratas. Ketik lebih lengkap.
        </p>
    </Utama>
</template>
