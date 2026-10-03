<script setup>
import { Link, router } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import Isian from '../../Komponen/Isian.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    daftar: { type: Object, required: true },
    saringan: { type: Object, required: true },
    pilihanAksi: { type: Array, required: true },
})

const aksi = ref(props.saringan.aksi ?? '')
const sekolah = ref(props.saringan.sekolah ?? '')

watch([aksi, sekolah], () => {
    router.get(
        '/superadmin/jejak',
        { aksi: aksi.value, sekolah: sekolah.value },
        { preserveState: true, replace: true },
    )
})

// Kata kunci teknis diganti kalimat, supaya jejaknya terbaca tanpa perlu
// tahu nama kolom.
const sebutan = {
    sekolah_dibuat: 'Sekolah dibuat',
    sekolah_diubah: 'Keterangan sekolah diubah',
    sekolah_diarsipkan: 'Sekolah diarsipkan',
    sekolah_dipulihkan: 'Sekolah dipulihkan',
    operator_dibuat: 'Akun operator dibuat',
    operator_dimatikan: 'Akun operator dimatikan',
    operator_dinyalakan: 'Akun operator dinyalakan',
    sandi_operator_diganti: 'Kata sandi operator diganti',
    langganan_ditambah: 'Langganan diperpanjang',
    langganan_dibatalkan: 'Periode langganan dibatalkan',
    paket_dibuat: 'Paket dibuat',
    paket_diubah: 'Paket diubah',
    paket_dimatikan: 'Paket dimatikan',
    paket_dihapus: 'Paket dihapus',
    pengaturan_diubah: 'Pengaturan diubah',
    data_diunduh: 'Data sekolah diunduh',
}

function terbaca(kunci) {
    return sebutan[kunci] ?? kunci
}
</script>

<template>
    <Utama
        judul="Jejak"
        keterangan="Catatan setiap tindakan di layar ini. Tidak bisa dihapus."
        lebar="max-w-4xl"
    >
        <div class="kartu mb-4 grid gap-4 sm:grid-cols-2">
            <Isian v-slot="{ id }" label="Jenis tindakan">
                <select :id="id" v-model="aksi" class="isian mt-2">
                    <option value="">Semua</option>
                    <option v-for="satu in pilihanAksi" :key="satu" :value="satu">
                        {{ terbaca(satu) }}
                    </option>
                </select>
            </Isian>

            <Isian v-slot="{ id }" label="Nama sekolah">
                <input :id="id" v-model="sekolah" type="text" class="isian mt-2">
            </Isian>
        </div>

        <p v-if="daftar.data.length === 0" class="kartu text-base text-slate-600">
            Belum ada yang tercatat.
        </p>

        <ul v-else class="space-y-2">
            <li v-for="satu in daftar.data" :key="satu.id" class="kartu">
                <p class="text-base font-semibold">{{ terbaca(satu.aksi) }}</p>
                <p class="mt-1 text-base text-slate-700">{{ satu.keterangan }}</p>
                <p class="mt-1 text-base text-slate-600">
                    {{ satu.waktu }} · {{ satu.pelaku }}
                    <template v-if="satu.sekolah"> · {{ satu.sekolah }}</template>
                </p>
            </li>
        </ul>

        <div v-if="daftar.links.length > 3" class="mt-4 flex flex-wrap gap-2">
            <template v-for="tautan in daftar.links" :key="tautan.label">
                <Link
                    v-if="tautan.url"
                    :href="tautan.url"
                    class="tombol tombol-kecil"
                    :class="tautan.active ? 'tombol-utama' : 'tombol-sekunder'"
                    v-html="tautan.label"
                />
            </template>
        </div>
    </Utama>
</template>
