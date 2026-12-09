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

// Satu halaman untuk unggah dan periksa, seperti impor siswa. Kesalahan
// diperbaiki di Excel lalu diunggah ulang, jadi tidak ada penyuntingan di sini.
const props = defineProps({
    namaBerkas: { type: String, default: '' },
    hasil: { type: Object, default: null },
})

// Sampai tiga berkas sekaligus sejak 12 Oktober 2026.
const isian = useForm({ berkas: [] })
const menyimpan = ref(false)

// Tanpa NIP, nama yang sudah terdaftar dan nama yang diulang di dalam berkas
// sama sama dilewati, supaya berkas yang sama aman diunggah ulang.
const dilewati = (satu) => Boolean(satu.terdaftar || satu.kembar)

const baru = computed(() => props.hasil?.guru.filter((satu) => ! dilewati(satu) && ! satu.salah) ?? [])
const terdaftar = computed(() => props.hasil?.guru.filter(dilewati).length ?? 0)
const jumlahKesalahan = computed(() => props.hasil?.kesalahan.length ?? 0)

// Guru terdaftar tetap dilewati, tetapi wali kelasnya diisi, sejak 16
// November 2026.
const adaWali = computed(() => props.hasil?.guru.some((satu) => satu.wali_kelas) ?? false)
const waliTerdaftar = computed(() => props.hasil?.guru.filter((satu) => satu.terdaftar && satu.kelas_id && ! satu.salah) ?? [])
const siapDisimpan = computed(() => baru.value.length + waliTerdaftar.value.length)

// Tanpa pop up Mohon tunggu, karena batang kemajuan sudah jadi tandanya.
function kirim() {
    isian.post('/operator/staf/impor', { forceFormData: true, showProgress: false })
}

function simpan() {
    router.post('/operator/staf/impor/simpan', {
        guru: props.hasil.guru.map(({ baris, nama, wali_kelas }) => ({ baris, nama, wali_kelas })),
    }, {
        onStart: () => (menyimpan.value = true),
        onFinish: () => (menyimpan.value = false),
    })
}
</script>

<template>
    <Utama atas-judul="Data master · Guru" judul="Impor guru" lebar="max-w-none">
        <template #aksi>
            <Link href="/operator/staf" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali
            </Link>
        </template>

        <form class="kartu" @submit.prevent="kirim">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <p class="text-base font-medium">1. Unduh template</p>
                    <a href="/operator/staf/impor/template" class="pilihan-tindakan mt-2">
                        <span class="ubin-tindakan bg-merek-50 text-merek-700"><Ikon nama="unduh" /></span>
                        <span class="block min-w-0 grow">
                            <span class="block font-semibold">Template guru</span>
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

        <HapusSemuaImpor alamat="/operator/staf/impor" sebutan="guru" dilewati="Guru yang sudah membuat paket, memegang buku nilai, atau mengawas dilewati." />

        <template v-if="hasil">
            <Kosong v-if="! hasil.guru.length" class="mt-6" :judul="'Berkas ' + namaBerkas + ' kosong'">
                Isi mulai baris 2.
            </Kosong>

            <template v-else>
                <p class="mt-6 text-base">
                    <span class="font-semibold">{{ namaBerkas }}</span>
                    <span class="text-slate-600">
                        · {{ baru.length }} guru baru
                        <template v-if="terdaftar"> · {{ terdaftar }} dilewati</template>
                        <template v-if="adaWali"> · {{ hasil.guru.filter((satu) => satu.kelas_id).length }} wali kelas</template>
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
                                <th v-if="adaWali" class="w-48">Wali kelas</th>
                                <th class="w-px"><span class="sr-only">Keterangan</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <!-- Sama dengan impor siswa: kuncinya urutan, nama
                                 berkas di bawah nomor baris. -->
                            <tr
                                v-for="(satu, urut) in hasil.guru"
                                :key="urut"
                                class="[&>td]:px-3 [&>td]:py-2.5 [&>td:first-child]:pl-5 [&>td:last-child]:pr-5"
                                :class="{ 'bg-red-50/60': satu.salah, 'text-slate-400': dilewati(satu) && ! satu.salah }"
                            >
                                <td class="tabular-nums text-slate-400" data-label="Baris">
                                    {{ satu.baris }}
                                    <span v-if="satu.berkas" class="block max-w-32 truncate text-sm" :title="satu.berkas">{{ satu.berkas }}</span>
                                </td>
                                <td class="max-sm:order-first max-sm:font-semibold">{{ satu.nama || '-' }}</td>
                                <td v-if="adaWali" data-label="Wali kelas">
                                    {{ satu.wali_kelas || '-' }}
                                    <span v-if="satu.wali_lama" class="block text-sm text-amber-800">ganti dari {{ satu.wali_lama }}</span>
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    <Lencana v-if="satu.salah" warna="merah">Perbaiki</Lencana>
                                    <Lencana v-else-if="satu.terdaftar && satu.kelas_id" warna="biru">Sudah terdaftar, wali kelas diisi</Lencana>
                                    <span v-else-if="satu.terdaftar" class="text-sm">Sudah terdaftar, dilewati</span>
                                    <span v-else-if="satu.kembar" class="text-sm">Sama dengan {{ satu.kembar }}, dilewati</span>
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
                    {{ menyimpan ? 'Jangan tutup halaman ini sampai selesai.' : jumlahKesalahan ? 'Perbaiki kesalahannya dulu.' : siapDisimpan + ' guru siap disimpan' }}
                </p>
                <button
                    type="button"
                    class="tombol tombol-utama shrink-0"
                    :disabled="menyimpan || jumlahKesalahan > 0 || siapDisimpan === 0"
                    @click="simpan"
                >
                    <TulisanTetap :tulisan="['Simpan ' + siapDisimpan + ' guru', 'Menyimpan']" :tampil="menyimpan ? 'Menyimpan' : 'Simpan ' + siapDisimpan + ' guru'" />
                </button>
            </div>
        </template>
    </Utama>
</template>
