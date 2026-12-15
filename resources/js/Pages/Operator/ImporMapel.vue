<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { melebihiKiriman, pesanSalah } from '../../berkas.js'
import Ikon from '../../Komponen/Ikon.vue'
import HapusSemuaImpor from '../../Komponen/HapusSemuaImpor.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import UnggahExcel from '../../Komponen/UnggahExcel.vue'
import Utama from '../../Layouts/Utama.vue'
import TulisanTetap from '../../Komponen/TulisanTetap.vue'

// Satu halaman untuk unggah dan periksa, seperti impor guru. Kesalahan
// diperbaiki di Excel lalu diunggah ulang.
const props = defineProps({
    namaBerkas: { type: String, default: '' },
    hasil: { type: Object, default: null },
})

const isian = useForm({ berkas: [] })
const menyimpan = ref(false)

// Kode yang sudah terdaftar atau diulang di berkas dilewati, supaya berkas
// yang sama aman diunggah ulang.
const dilewati = (satu) => Boolean(satu.terdaftar || satu.kembar)

const baru = computed(() => props.hasil?.mapel.filter((satu) => ! dilewati(satu) && ! satu.salah) ?? [])
const terdaftar = computed(() => props.hasil?.mapel.filter(dilewati).length ?? 0)
const jumlahKesalahan = computed(() => props.hasil?.kesalahan.length ?? 0)

// Tanpa pop up Mohon tunggu, karena batang kemajuan sudah jadi tandanya.
function kirim() {
    isian.post('/operator/mapel/impor', { forceFormData: true, showProgress: false })
}

function simpan() {
    router.post('/operator/mapel/impor/simpan', {
        mapel: props.hasil.mapel.map(({ baris, nama, kode, jurusan, agama, jenjang }) => ({ baris, nama, kode, jurusan: jurusan ?? '', agama: agama ?? '', jenjang })),
    }, {
        onStart: () => (menyimpan.value = true),
        onFinish: () => (menyimpan.value = false),
    })
}
</script>

<template>
    <Utama judul="Impor mata pelajaran" lebar="max-w-none">
        <template #aksi>
            <Link href="/operator/mapel" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali
            </Link>
        </template>

        <form class="kartu" @submit.prevent="kirim">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <p class="text-base font-medium">1. Unduh template</p>
                    <a href="/operator/mapel/impor/template" class="pilihan-tindakan mt-2">
                        <span class="ubin-tindakan bg-merek-50 text-merek-700"><Ikon nama="unduh" /></span>
                        <span class="block min-w-0 grow">
                            <span class="block font-semibold">Template mata pelajaran</span>
                            <span class="block text-sm text-slate-600">Unduh .xlsx</span>
                        </span>
                    </a>
                </div>

                <div>
                    <label for="berkas" class="block text-base font-medium">2. Pilih berkas yang sudah diisi</label>
                    <UnggahExcel
                        id="berkas"
                        v-model="isian.berkas"
                        :kemajuan="isian.progress"
                        :mengirim="isian.processing"
                        :salah="pesanSalah(isian.errors, 'berkas')"
                    />
                </div>
            </div>

            <div class="mt-5 flex justify-end border-t border-slate-200 pt-5">
                <button
                    type="submit"
                    class="tombol tombol-utama"
                    :disabled="isian.processing || ! isian.berkas.length || melebihiKiriman(isian.berkas)"
                >
                    {{ isian.processing ? (isian.progress?.percentage === 100 ? 'Membaca berkas' : 'Mengunggah') : 'Periksa berkas' }}
                </button>
            </div>
        </form>

        <HapusSemuaImpor alamat="/operator/mapel/impor" sebutan="mata pelajaran" dilewati="Yang sudah dipakai paket atau buku nilai dilewati." />

        <template v-if="hasil">
            <Kosong v-if="! hasil.mapel.length" class="mt-6" :judul="'Berkas ' + namaBerkas + ' kosong'">
                Isi mulai baris 2.
            </Kosong>

            <template v-else>
                <p class="mt-6 text-base">
                    <span class="font-semibold">{{ namaBerkas }}</span>
                    <span class="text-slate-600">
                        · {{ baru.length }} mapel baru
                        <template v-if="terdaftar"> · {{ terdaftar }} dilewati</template>
                    </span>
                </p>

                <div v-if="jumlahKesalahan" class="mt-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-base text-red-900">
                    <p class="font-semibold">{{ jumlahKesalahan }} kesalahan. Perbaiki di Excel, lalu unggah ulang.</p>
                    <ul class="mt-2 space-y-1">
                        <li v-for="(satu, urut) in hasil.kesalahan" :key="urut">
                            {{ satu.berkas ? satu.berkas + ' baris' : 'Baris' }} {{ satu.baris }}: {{ satu.pesan }}
                        </li>
                    </ul>
                </div>

                <div class="wadah-tabel mt-4">
                    <table class="tabel-hp w-full border-collapse text-left text-base">
                        <thead>
                            <tr class="kepala-tabel">
                                <th class="w-16">Baris</th>
                                <th>Nama</th>
                                <th>Kode</th>
                                <th>Kategori</th>
                                <th>Jenjang</th>
                                <th class="w-px"><span class="sr-only">Keterangan</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="(satu, urut) in hasil.mapel"
                                :key="urut"
                                class="[&>td]:px-3 [&>td]:py-2.5 [&>td:first-child]:pl-5 [&>td:last-child]:pr-5"
                                :class="{ 'bg-red-50/60': satu.salah, 'text-slate-400': dilewati(satu) && ! satu.salah }"
                            >
                                <td class="tabular-nums text-slate-400" data-label="Baris">
                                    {{ satu.baris }}
                                    <span v-if="satu.berkas" class="block max-w-32 truncate text-sm" :title="satu.berkas">{{ satu.berkas }}</span>
                                </td>
                                <td class="max-sm:order-first max-sm:font-semibold">{{ satu.nama || '-' }}</td>
                                <td data-label="Kode">{{ satu.kode || '-' }}</td>
                                <td data-label="Kategori">{{ satu.jurusan ? 'Jurusan ' + satu.jurusan : (satu.agama ? 'Agama ' + satu.agama : 'Umum') }}</td>
                                <td data-label="Jenjang">{{ satu.sebut_jenjang ?? 'Semua' }}</td>
                                <td class="whitespace-nowrap text-right">
                                    <Lencana v-if="satu.salah" warna="merah">Perbaiki</Lencana>
                                    <span v-else-if="satu.terdaftar" class="text-sm">Kode sudah dipakai {{ satu.terdaftar }}, dilewati</span>
                                    <span v-else-if="satu.kembar" class="text-sm">Sama dengan {{ satu.kembar }}, dilewati</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </template>

        <template v-if="hasil?.mapel.length" #kaki>
            <div class="flex items-center justify-between gap-4">
                <p class="min-w-0 text-base text-slate-600">
                    {{ jumlahKesalahan ? 'Perbaiki kesalahannya dulu.' : baru.length + ' mapel siap disimpan' }}
                </p>
                <button
                    type="button"
                    class="tombol tombol-utama shrink-0"
                    :disabled="menyimpan || jumlahKesalahan > 0 || baru.length === 0"
                    @click="simpan"
                >
                    <TulisanTetap :tulisan="['Simpan ' + baru.length + ' mapel', 'Menyimpan']" :tampil="menyimpan ? 'Menyimpan' : 'Simpan ' + baru.length + ' mapel'" />
                </button>
            </div>
        </template>
    </Utama>
</template>
