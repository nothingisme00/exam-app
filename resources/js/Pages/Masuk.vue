<script setup>
import { useForm, usePage } from '@inertiajs/vue3'
import Ikon from '../Komponen/Ikon.vue'
import Isian from '../Komponen/Isian.vue'
import Tamu from '../Layouts/Tamu.vue'

// Daftar sekolah hanya dikirim server kalau memang ada lebih dari satu dan
// orangnya tidak datang lewat alamat sekolahnya sendiri, misalnya /gim.
// Selama masih satu sekolah, layar ini tidak bertambah satu langkahpun,
// karena menambah langkah di layar masuk siswa pada pagi hari ujian jauh
// lebih mahal daripada kelihatannya.
const props = defineProps({
    sekolah: { type: Array, default: () => [] },
    sekolahId: { type: Number, default: null },
    petunjuk: { type: String, required: true },
})

// Logo, nama, dan warna sekolah dipilih server lewat alamat masuknya.
// Tanpa alamat itu yang tampil nama aplikasi.
const merek = usePage().props.merek

const isian = useForm({
    identitas: '',
    kata_sandi: '',
    sekolah_id: props.sekolahId ?? (props.sekolah.length > 0 ? props.sekolah[0].id : null),
})

function kirim() {
    isian.post('/masuk', {
        onFinish: () => isian.reset('kata_sandi'),
    })
}
</script>

<template>
    <Tamu>
        <template #judul>
            <h1 class="text-2xl font-bold tracking-tight">{{ merek.aplikasi }}</h1>
            <p v-if="merek.aplikasi !== merek.nama" class="mt-1 text-base font-medium text-white/90">{{ merek.nama }}</p>
            <p class="mt-1 text-base text-white/90">Masuk memakai akun sekolah Anda</p>
        </template>

        <div class="kartu">
            <p
                v-if="isian.errors.identitas"
                class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-base text-red-800"
            >
                {{ isian.errors.identitas }}
            </p>

            <form class="space-y-4" @submit.prevent="kirim">
                <Isian v-if="sekolah.length > 0" v-slot="{ id }" label="Sekolah">
                    <select :id="id" v-model="isian.sekolah_id" class="isian mt-2">
                        <option v-for="satu in sekolah" :key="satu.id" :value="satu.id">
                            {{ satu.nama }}
                        </option>
                    </select>
                </Isian>

                <Isian v-slot="{ id }" v-model="isian.identitas" label="Username">
                    <input
                        :id="id"
                        v-model="isian.identitas"
                        type="text"
                        autocomplete="username"
                        autocapitalize="off"
                        class="isian mt-2"
                    >
                </Isian>

                <Isian
                    v-slot="{ id }"
                    v-model="isian.kata_sandi"
                    label="Kata sandi"
                    :kesalahan="isian.errors.kata_sandi"
                >
                    <input
                        :id="id"
                        v-model="isian.kata_sandi"
                        type="password"
                        autocomplete="current-password"
                        class="isian mt-2"
                    >
                </Isian>

                <button
                    type="submit"
                    class="tombol tombol-utama w-full"
                    :disabled="isian.processing"
                >
                    Masuk
                </button>
            </form>
        </div>

        <!-- Pesan ini diatur operator di halaman Tampilan sekolah. -->
        <p class="mt-4 flex gap-3 rounded-2xl border border-slate-200/80 bg-white px-4 py-3 text-base text-slate-700">
            <Ikon nama="kartu" kelas="mt-0.5 h-5 w-5 shrink-0 text-merek-700" />
            <span class="whitespace-pre-line">{{ petunjuk }}</span>
        </p>
    </Tamu>
</template>
