<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import PilihBerkas from '../../Komponen/PilihBerkas.vue'
import Utama from '../../Layouts/Utama.vue'

// Satu halaman untuk unggah dan periksa, seperti impor siswa. Kesalahan
// diperbaiki di Excel lalu diunggah ulang, jadi tidak ada penyuntingan di sini.
const props = defineProps({
    namaBerkas: { type: String, default: '' },
    hasil: { type: Object, default: null },
})

const isian = useForm({ berkas: null })
const menyimpan = ref(false)

// Tanpa NIP, nama yang sudah terdaftar dan nama yang diulang di dalam berkas
// sama sama dilewati, supaya berkas yang sama aman diunggah ulang.
const dilewati = (satu) => Boolean(satu.terdaftar || satu.kembar)

const baru = computed(() => props.hasil?.guru.filter((satu) => ! dilewati(satu) && ! satu.salah) ?? [])
const terdaftar = computed(() => props.hasil?.guru.filter(dilewati).length ?? 0)
const jumlahKesalahan = computed(() => props.hasil?.kesalahan.length ?? 0)

function kirim() {
    isian.post('/operator/staf/impor', { forceFormData: true })
}

function simpan() {
    router.post('/operator/staf/impor/simpan', {
        guru: props.hasil.guru.map(({ baris, nama }) => ({ baris, nama })),
    }, {
        onStart: () => (menyimpan.value = true),
        onFinish: () => (menyimpan.value = false),
    })
}
</script>

<template>
    <Utama judul="Impor guru" keterangan="Nama guru saja. Username dan kata sandi dibuat sistem." lebar="max-w-4xl">
        <template #aksi>
            <Link href="/operator/staf" class="tombol tombol-sekunder tombol-kecil">Kembali</Link>
        </template>

        <form class="kartu" @submit.prevent="kirim">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <p class="text-base font-medium">1. Unduh template</p>
                    <a href="/operator/staf/impor/template" class="tombol tombol-sekunder mt-2">Unduh template guru</a>
                </div>

                <div>
                    <label for="berkas" class="block text-base font-medium">2. Pilih berkas yang sudah diisi</label>
                    <PilihBerkas
                        id="berkas"
                        label="Pilih berkas Excel"
                        accept=".xlsx,.xls"
                        :terpilih="isian.berkas?.name ?? ''"
                        @pilih="isian.berkas = $event.target.files[0] ?? null"
                    />
                    <p v-if="isian.errors.berkas" class="mt-1 text-base text-red-700">{{ isian.errors.berkas }}</p>
                </div>
            </div>

            <div class="mt-5 flex justify-end border-t border-slate-200 pt-5">
                <button type="submit" class="tombol tombol-utama" :disabled="isian.processing || ! isian.berkas">
                    {{ isian.processing ? 'Membaca berkas' : 'Periksa berkas' }}
                </button>
            </div>
        </form>

        <template v-if="hasil">
            <Kosong v-if="! hasil.guru.length" class="mt-6" :judul="'Berkas ' + namaBerkas + ' kosong'">
                Isi mulai baris 9.
            </Kosong>

            <template v-else>
                <p class="mt-6 text-base">
                    <span class="font-semibold">{{ namaBerkas }}</span>
                    <span class="text-slate-600">
                        · {{ baru.length }} guru baru
                        <template v-if="terdaftar"> · {{ terdaftar }} dilewati</template>
                    </span>
                </p>

                <div v-if="jumlahKesalahan" class="mt-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-base text-red-900">
                    <p class="font-semibold">{{ jumlahKesalahan }} kesalahan. Perbaiki di Excel, lalu unggah ulang.</p>
                    <ul class="mt-2 space-y-1">
                        <li v-for="(satu, urut) in hasil.kesalahan" :key="urut">
                            Baris {{ satu.baris }}: {{ satu.pesan }}
                        </li>
                    </ul>
                </div>

                <div class="wadah-tabel mt-4">
                    <table class="tabel-hp w-full border-collapse text-left text-base">
                        <thead>
                            <tr class="kepala-tabel">
                                <th class="w-16">Baris</th>
                                <th>Nama</th>
                                <th class="w-px"><span class="sr-only">Keterangan</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="satu in hasil.guru"
                                :key="satu.baris"
                                class="[&>td]:px-3 [&>td]:py-2.5 [&>td:first-child]:pl-5 [&>td:last-child]:pr-5"
                                :class="{ 'bg-red-50/60': satu.salah, 'text-slate-400': dilewati(satu) && ! satu.salah }"
                            >
                                <td class="tabular-nums text-slate-400" data-label="Baris">{{ satu.baris }}</td>
                                <td class="max-sm:order-first max-sm:font-semibold">{{ satu.nama || '-' }}</td>
                                <td class="whitespace-nowrap text-right">
                                    <Lencana v-if="satu.salah" warna="merah">Perbaiki</Lencana>
                                    <span v-else-if="satu.terdaftar" class="text-sm">Sudah terdaftar, dilewati</span>
                                    <span v-else-if="satu.kembar" class="text-sm">Sama dengan baris {{ satu.kembar }}, dilewati</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </template>

        <template v-if="hasil?.guru.length" #kaki>
            <div class="flex items-center justify-between gap-4">
                <p class="min-w-0 text-base text-slate-600">
                    {{ menyimpan ? 'Jangan tutup halaman ini sampai selesai.' : jumlahKesalahan ? 'Perbaiki kesalahannya dulu.' : baru.length + ' guru siap disimpan' }}
                </p>
                <button
                    type="button"
                    class="tombol tombol-utama shrink-0"
                    :disabled="menyimpan || jumlahKesalahan > 0 || baru.length === 0"
                    @click="simpan"
                >
                    {{ menyimpan ? 'Menyimpan' : 'Simpan ' + baru.length + ' guru' }}
                </button>
            </div>
        </template>
    </Utama>
</template>
