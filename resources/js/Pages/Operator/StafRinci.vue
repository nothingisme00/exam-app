<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import Isian from '../../Komponen/Isian.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

const props = defineProps({
    staf: { type: Object, required: true },
})

const guru = props.staf.peran === 'guru'

const akun = useForm({
    nama: props.staf.nama,
    identitas: props.staf.identitas,
    nomor_induk: props.staf.nomor_induk ?? '',
    email: props.staf.email ?? '',
    aktif: props.staf.aktif,
})

const sandi = useForm({ kata_sandi: '' })

function simpanAkun() {
    akun.put('/operator/staf/' + props.staf.id)
}

function gantiSandi() {
    sandi.put('/operator/staf/' + props.staf.id + '/kata-sandi', {
        onSuccess: () => sandi.reset(),
    })
}

async function sandiGuruBaru() {
    if (await tanya('Buat kata sandi baru untuk ' + props.staf.nama + '? Kata sandi lamanya tidak berlaku lagi.', { tombol: 'Buat kata sandi' })) {
        router.put('/operator/staf/' + props.staf.id + '/kata-sandi', {}, { preserveScroll: true })
    }
}
</script>

<template>
    <Utama :judul="staf.nama" :keterangan="staf.sebutan + ' · ' + staf.identitas" lebar="max-w-3xl">
        <template #aksi>
            <Link href="/operator/staf" class="tombol tombol-sekunder tombol-kecil">Kembali ke daftar</Link>
        </template>

        <form class="kartu space-y-4" @submit.prevent="simpanAkun">
            <h2 class="text-lg font-semibold">Data akun</h2>

            <Isian v-model="akun.nama" label="Nama lengkap" :kesalahan="akun.errors.nama" />

            <div class="grid gap-4 sm:grid-cols-2">
                <Isian
                    v-if="! guru"
                    v-slot="{ id, salah }"
                    v-model="akun.identitas"
                    label="Username"
                    :kesalahan="akun.errors.identitas"
                >
                    <input
                        :id="id"
                        v-model="akun.identitas"
                        type="text"
                        autocapitalize="off"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                    >
                </Isian>

                <Isian
                    v-if="guru"
                    v-slot="{ id, salah }"
                    v-model="akun.nomor_induk"
                    label="NIP (boleh kosong)"
                    :kesalahan="akun.errors.nomor_induk"
                >
                    <input
                        :id="id"
                        v-model="akun.nomor_induk"
                        type="text"
                        inputmode="numeric"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                    >
                </Isian>
            </div>

            <Isian
                v-slot="{ id, salah }"
                v-model="akun.email"
                label="Email"
                keterangan="Boleh dikosongkan."
                :kesalahan="akun.errors.email"
            >
                <input
                    :id="id"
                    v-model="akun.email"
                    type="email"
                    autocapitalize="off"
                    class="isian mt-2"
                    :class="{ 'isian-salah': salah }"
                >
            </Isian>

            <label class="flex items-start gap-3">
                <input v-model="akun.aktif" type="checkbox" role="switch" class="sakelar mt-0.5">
                <span class="text-base">
                    Akun masih aktif
                    <span class="block text-base text-slate-600">
                        Matikan kalau orangnya sudah tidak mengajar. Akunnya tetap
                        tersimpan supaya soal yang pernah dibuatnya tidak kehilangan pemilik.
                    </span>
                </span>
            </label>

            <button type="submit" class="tombol tombol-utama" :disabled="akun.processing">
                Simpan perubahan
            </button>
        </form>

        <section v-if="guru" class="kartu mt-4 space-y-4">
            <h2 class="text-lg font-semibold">Kata sandi</h2>
            <p class="text-base text-slate-600">
                Kata sandi guru tercantum di tabel akun guru. Kalau lupa atau bocor, buat yang baru.
            </p>

            <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                <button type="button" class="tombol tombol-sekunder" @click="sandiGuruBaru">
                    Buat kata sandi baru
                </button>
                <a href="/operator/staf/akun-guru" target="_blank" rel="noopener" class="tautan">Tabel akun guru</a>
            </div>
        </section>

        <form v-else class="kartu mt-4 space-y-4" @submit.prevent="gantiSandi">
            <h2 class="text-lg font-semibold">Kata sandi</h2>
            <p class="text-base text-slate-600">
                Kata sandi lama tidak bisa dibaca siapapun. Kalau lupa, buatkan yang baru
                lalu sampaikan langsung ke orangnya.
            </p>

            <Isian
                v-slot="{ id, salah }"
                v-model="sandi.kata_sandi"
                label="Kata sandi baru"
                keterangan="Paling pendek delapan huruf."
                :kesalahan="sandi.errors.kata_sandi"
            >
                <input
                    :id="id"
                    v-model="sandi.kata_sandi"
                    type="text"
                    autocapitalize="off"
                    class="isian mt-2"
                    :class="{ 'isian-salah': salah }"
                >
            </Isian>

            <button type="submit" class="tombol tombol-sekunder" :disabled="sandi.processing">
                Ganti kata sandi
            </button>
        </form>
    </Utama>
</template>
