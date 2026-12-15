<script setup>
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import KotakFilter from '../../Komponen/KotakFilter.vue'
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

// Saringan dan cari, disamakan dengan Data siswa 8 Desember 2026. Belum ada
// wali dibaca dari yang tersimpan, bukan isian, supaya baris tidak hilang
// begitu gurunya dipilih. Kelas yang tersaring tetap ikut terkirim.
const hanyaKosong = ref(false)
const cari = ref('')
const belumTersimpan = computed(() => props.kelas.filter((satu) => ! satu.wali_kelas_id).length)

const kelasTampil = computed(() => {
    const kata = cari.value.trim().toLowerCase()

    return props.kelas.filter((satu) => (! hanyaKosong.value || ! satu.wali_kelas_id)
        && (kata === '' || satu.nama.toLowerCase().includes(kata)))
})

function simpan() {
    isian.put('/operator/staf/wali-kelas', {
        preserveScroll: true,
        onSuccess: () => isian.defaults(),
    })
}
</script>

<template>
    <Utama atas-judul="Data master · Guru" judul="Wali kelas" lebar="max-w-none">
        <template #aksi>
            <Link href="/operator/staf" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali ke guru
            </Link>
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

        <template v-else>
            <KotakFilter judul="Filter kelas" :aktif="hanyaKosong" @atur-ulang="hanyaKosong = false">
                <p class="label-kecil flex min-h-11 items-center">Wali kelas</p>
                <div class="segmen mt-2" role="group" aria-label="Wali kelas">
                    <button
                        type="button"
                        class="segmen-butir"
                        :class="{ 'segmen-pilih': ! hanyaKosong }"
                        :aria-pressed="! hanyaKosong"
                        @click="hanyaKosong = false"
                    >
                        Semua kelas
                    </button>
                    <button
                        type="button"
                        class="segmen-butir"
                        :class="{ 'segmen-pilih': hanyaKosong }"
                        :aria-pressed="hanyaKosong"
                        @click="hanyaKosong = true"
                    >
                        Belum ada wali ({{ belumTersimpan }})
                    </button>
                </div>
            </KotakFilter>

            <form id="formulir-wali" class="mt-4" @submit.prevent="simpan">
                <p v-if="isian.errors.wali" class="mb-3 text-base text-red-700">{{ isian.errors.wali }}</p>

                <KotakDaftar judul="Kelas" :jumlah="kelas.length" satuan="kelas" :tampil="kelasTampil.length">
                    <template #alat>
                        <input
                            v-model="cari"
                            type="search"
                            class="isian basis-full @2xl:w-64 @2xl:basis-auto"
                            placeholder="Cari kelas"
                            aria-label="Cari kelas"
                        >
                    </template>

                    <p v-if="kelasTampil.length === 0" class="px-4 py-6 text-base text-slate-600 sm:px-5">
                        Tidak ada kelas yang cocok.
                    </p>

                    <table v-else class="tabel-hp w-full border-collapse text-left text-base">
                        <thead>
                            <tr class="kepala-tabel">
                                <th>Kelas</th>
                                <th class="w-72">Wali kelas</th>
                            </tr>
                        </thead>
                        <DaftarGerak tag="tbody" class="divide-y divide-slate-100">
                            <tr
                                v-for="satu in kelasTampil"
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
                        </DaftarGerak>
                    </table>
                </KotakDaftar>
            </form>
        </template>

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
