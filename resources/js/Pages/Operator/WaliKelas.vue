<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'

// Wali kelas semua kelas di satu tabel, keputusan pemilik produk 16 November
// 2026. Pintunya tombol Atur wali kelas di halaman Guru dan di papan Rapor,
// bukan butir menu, supaya menu operator tetap muat di layar laptop.
const props = defineProps({
    adaTahunAjaran: { type: Boolean, required: true },
    kelas: { type: Array, required: true },
    guru: { type: Array, required: true },
})

const isian = useForm({
    wali: Object.fromEntries(props.kelas.map((satu) => [satu.id, satu.wali_kelas_id])),
})

const tanpaWali = computed(() => props.kelas.filter((satu) => ! isian.wali[satu.id]).length)

function simpan() {
    isian.put('/operator/staf/wali-kelas', {
        preserveScroll: true,
        onSuccess: () => isian.defaults(),
    })
}
</script>

<template>
    <Utama judul="Wali kelas" lebar="max-w-none">
        <template #aksi>
            <Link href="/operator/staf" class="tombol tombol-sekunder tombol-kecil">Kembali ke guru</Link>
        </template>

        <Kosong v-if="! adaTahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <Kosong v-else-if="kelas.length === 0" judul="Belum ada kelas" ikon="kelas">
            <template #aksi>
                <Link href="/operator/siswa/impor" class="tombol tombol-utama">Impor siswa dari Excel</Link>
            </template>
        </Kosong>

        <Kosong v-else-if="guru.length === 0" judul="Belum ada guru" ikon="guru">
            <template #aksi>
                <Link href="/operator/staf/impor" class="tombol tombol-utama">Impor guru dari Excel</Link>
            </template>
        </Kosong>

        <form v-else id="formulir-wali" @submit.prevent="simpan">
            <p v-if="isian.errors.wali" class="mb-3 text-base text-red-700">{{ isian.errors.wali }}</p>

            <div class="wadah-tabel">
                <table class="tabel-hp w-full border-collapse text-left text-base">
                    <thead>
                        <tr class="kepala-tabel">
                            <th>Kelas</th>
                            <th class="w-72">Wali kelas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="satu in kelas"
                            :key="satu.id"
                            class="[&>td]:px-3 [&>td]:py-2.5 [&>td:first-child]:pl-5 [&>td:last-child]:pr-5"
                        >
                            <td class="font-semibold">
                                <label :for="'wali-' + satu.id">{{ satu.nama }}</label>
                            </td>
                            <td>
                                <select
                                    :id="'wali-' + satu.id"
                                    v-model="isian.wali[satu.id]"
                                    class="isian"
                                    :class="{ 'isian-salah': isian.errors['wali.' + satu.id] }"
                                >
                                    <option :value="null">Belum ada</option>
                                    <option v-for="orang in guru" :key="orang.id" :value="orang.id">{{ orang.nama }}</option>
                                </select>
                                <p v-if="isian.errors['wali.' + satu.id]" class="mt-1 text-base text-red-700">
                                    {{ isian.errors['wali.' + satu.id] }}
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </form>

        <template v-if="adaTahunAjaran && kelas.length && guru.length" #kaki>
            <div class="flex items-center justify-between gap-4">
                <p class="min-w-0 text-base text-slate-600">
                    {{ tanpaWali ? tanpaWali + ' kelas belum ada wali kelasnya' : 'Semua kelas sudah ada wali kelasnya' }}
                </p>
                <button
                    type="submit"
                    form="formulir-wali"
                    class="tombol tombol-utama shrink-0"
                    :disabled="isian.processing || ! isian.isDirty"
                >
                    Simpan
                </button>
            </div>
        </template>
    </Utama>
</template>
