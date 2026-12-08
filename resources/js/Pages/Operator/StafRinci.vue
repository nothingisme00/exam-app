<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

// Rincian satu guru. Username dan kata sandinya dibuat sistem, jadi yang
// bisa diubah operator hanya nama, email, dan aktif.
const props = defineProps({
    staf: { type: Object, required: true },
})

const akun = useForm({
    nama: props.staf.nama,
    email: props.staf.email ?? '',
    aktif: props.staf.aktif,
})

function simpanAkun() {
    akun.put('/operator/staf/' + props.staf.id)
}

async function sandiBaru() {
    if (await tanya('Buat kata sandi baru untuk ' + props.staf.nama + '? Kata sandi lamanya tidak berlaku lagi.', { tombol: 'Buat kata sandi' })) {
        router.put('/operator/staf/' + props.staf.id + '/kata-sandi', {}, { preserveScroll: true })
    }
}
</script>

<template>
    <Utama atas-judul="Data master · Guru" :judul="staf.nama" :keterangan="'Guru · ' + staf.identitas" lebar="max-w-3xl">
        <template #aksi>
            <Link href="/operator/staf" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali ke daftar
            </Link>
        </template>

        <form class="kartu space-y-4" @submit.prevent="simpanAkun">
            <h2 class="text-lg font-semibold">Data akun</h2>

            <Isian v-model="akun.nama" label="Nama lengkap" :kesalahan="akun.errors.nama" />

            <Isian
                v-slot="{ id, salah }"
                v-model="akun.email"
                label="Email"
                :kesalahan="akun.errors.email"
            >
                <input
                    :id="id"
                    v-model="akun.email"
                    type="email"
                    autocapitalize="off"
                    placeholder="Tidak wajib"
                    class="isian mt-2"
                    :class="{ 'isian-salah': salah }"
                >
            </Isian>

            <label class="flex min-h-11 cursor-pointer items-center gap-3">
                <input v-model="akun.aktif" type="checkbox" role="switch" class="sakelar">
                <span class="text-base">Akun masih aktif</span>
            </label>

            <button type="submit" class="tombol tombol-utama" :disabled="akun.processing">
                Simpan perubahan
            </button>
        </form>

        <section class="kartu mt-4 space-y-4">
            <h2 class="text-lg font-semibold">Kata sandi</h2>

            <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                <button type="button" class="tombol tombol-sekunder" @click="sandiBaru">
                    Buat kata sandi baru
                </button>
                <a href="/operator/staf/akun-guru" target="_blank" rel="noopener" class="tombol tombol-sekunder tombol-kecil">Tabel akun guru</a>
            </div>
        </section>
    </Utama>
</template>
