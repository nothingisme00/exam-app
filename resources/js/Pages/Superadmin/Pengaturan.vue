<script setup>
import { router, useForm } from '@inertiajs/vue3'
import Isian from '../../Komponen/Isian.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

const props = defineProps({
    nilai: { type: Object, required: true },
    kodeHpMenyala: { type: Boolean, default: false },
    sisaCadangan: { type: Number, default: null },
    jumlahCadangan: { type: Number, required: true },
})

const isian = useForm({
    nama_aplikasi: props.nilai.nama_aplikasi ?? '',
    kontak_bantuan: props.nilai.kontak_bantuan ?? '',
    lama_langganan_bawaan_bulan: Number(props.nilai.lama_langganan_bawaan_bulan ?? 12),
    ambang_peringatan_hari: Number(props.nilai.ambang_peringatan_hari ?? 30),
    pengumuman: props.nilai.pengumuman ?? '',
    mode_perawatan: props.nilai.mode_perawatan === '1',
    pesan_perawatan: props.nilai.pesan_perawatan ?? '',
})

function simpan() {
    isian.put('/superadmin/pengaturan', { preserveScroll: true })
}

async function buatCadangan() {
    if (props.sisaCadangan !== null && ! await tanya('Kode cadangan lama tidak bisa dipakai lagi.', { tombol: 'Buat kode baru' })) {
        return
    }

    router.post('/superadmin/dua-langkah/cadangan')
}
</script>

<template>
    <Utama
        judul="Pengaturan"
        keterangan="Berlaku untuk seluruh sekolah."
        lebar="max-w-3xl"
    >
        <form class="space-y-6" @submit.prevent="simpan">
            <section class="kartu space-y-4">
                <h2 class="text-lg font-semibold">Jati diri</h2>

                <Isian v-slot="{ id }" label="Nama aplikasi" :kesalahan="isian.errors.nama_aplikasi">
                    <input :id="id" v-model="isian.nama_aplikasi" type="text" class="isian mt-2">
                </Isian>

                <Isian v-slot="{ id }" label="Kontak bantuan" :kesalahan="isian.errors.kontak_bantuan">
                    <input :id="id" v-model="isian.kontak_bantuan" type="text" class="isian mt-2">
                </Isian>

                <p class="text-base text-slate-600">
                    Kontak ini muncul di layar sekolah ketika mereka tersangkut. Kosongkan kalau
                    Anda tidak mau dihubungi langsung.
                </p>
            </section>

            <section class="kartu space-y-4">
                <h2 class="text-lg font-semibold">Langganan</h2>

                <Isian
                    v-slot="{ id }"
                    label="Lama berlangganan bawaan, dalam bulan"
                    :kesalahan="isian.errors.lama_langganan_bawaan_bulan"
                >
                    <input
                        :id="id"
                        v-model.number="isian.lama_langganan_bawaan_bulan"
                        type="number"
                        min="1"
                        class="isian mt-2"
                    >
                </Isian>

                <Isian
                    v-slot="{ id }"
                    label="Peringatkan berapa hari sebelum habis"
                    :kesalahan="isian.errors.ambang_peringatan_hari"
                >
                    <input
                        :id="id"
                        v-model.number="isian.ambang_peringatan_hari"
                        type="number"
                        min="1"
                        class="isian mt-2"
                    >
                </Isian>

                <p class="text-base text-slate-600">
                    Sekolah yang habis masa berlangganannya dalam rentang ini naik ke atas di
                    beranda dan muncul di layar langganan.
                </p>
            </section>

            <section class="kartu space-y-4">
                <h2 class="text-lg font-semibold">Pengumuman</h2>

                <Isian v-slot="{ id }" label="Pesan untuk semua sekolah" :kesalahan="isian.errors.pengumuman">
                    <textarea :id="id" v-model="isian.pengumuman" rows="3" class="isian mt-2" />
                </Isian>

                <p class="text-base text-slate-600">
                    Muncul di layar operator dan guru. Kosongkan untuk menghilangkannya. Jangan
                    dipakai saat hari ujian, karena semua orang membacanya dan bertanya bersamaan.
                </p>
            </section>

            <section class="kartu space-y-4">
                <h2 class="text-lg font-semibold">Mode perawatan</h2>

                <label class="flex min-h-12 items-center gap-3">
                    <input v-model="isian.mode_perawatan" type="checkbox" role="switch" class="sakelar">
                    <span class="text-base">Tahan staf sementara</span>
                </label>

                <Isian v-slot="{ id }" label="Pesan yang dibaca staf" :kesalahan="isian.errors.pesan_perawatan">
                    <textarea :id="id" v-model="isian.pesan_perawatan" rows="2" class="isian mt-2" />
                </Isian>

                <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900">
                    Mode ini menahan operator dan guru, tidak pernah menahan siswa. Siswa yang
                    sedang ujian tetap bisa mengerjakan, menyimpan, dan mengumpulkan.
                </p>
            </section>

            <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                Simpan pengaturan
            </button>
        </form>

        <section v-if="kodeHpMenyala" class="kartu mt-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold">Kode cadangan</h2>
                <p class="text-base" :class="sisaCadangan === null || sisaCadangan <= 2 ? 'text-amber-800' : 'text-slate-600'">
                    {{ sisaCadangan === null ? 'Belum dibuat' : `Sisa ${sisaCadangan} dari ${jumlahCadangan}` }}
                </p>
            </div>

            <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="buatCadangan">
                Buat kode baru
            </button>
        </section>
    </Utama>
</template>
