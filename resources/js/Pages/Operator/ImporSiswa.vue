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

// Satu halaman untuk unggah dan periksa. Hasil periksa hanya ada kalau
// berkasnya baru dibaca server. Kesalahan diperbaiki di Excel lalu diunggah
// ulang, jadi tidak ada penyuntingan di sini.
const props = defineProps({
    adaTahunAjaran: { type: Boolean, required: true },
    namaBerkas: { type: String, default: '' },
    hasil: { type: Object, default: null },
})

// Sampai tiga berkas sekaligus sejak 12 Oktober 2026, misalnya satu per
// jenjang. Siswa dari semua berkas jadi satu daftar periksa.
const isian = useForm({ berkas: [] })
const menyimpan = ref(false)

const baru = computed(() => props.hasil?.siswa.filter((satu) => ! satu.terdaftar && ! satu.salah) ?? [])
const terdaftar = computed(() => props.hasil?.siswa.filter((satu) => satu.terdaftar).length ?? 0)
const jumlahKesalahan = computed(() => props.hasil?.kesalahan.length ?? 0)

const perKelas = computed(() => {
    const kelompok = new Map()

    for (const satu of props.hasil?.siswa ?? []) {
        const nama = satu.kelas || 'Tanpa kelas'

        if (! kelompok.has(nama)) {
            kelompok.set(nama, [])
        }

        kelompok.get(nama).push(satu)
    }

    // Urut jenjang lalu nama, karena baris berkas boleh acak dan jenjang saja
    // dipilah ke kelas jurusannya.
    return [...kelompok].map(([nama, siswa]) => ({
        nama,
        siswa,
        baru: siswa.some((satu) => satu.kelas_baru),
        tingkat: siswa.find((satu) => satu.kelas_baru)?.tingkat,
        urutan: siswa[0].tingkat ?? 99,
    })).sort((a, b) => a.urutan - b.urutan || a.nama.localeCompare(b.nama, 'id', { numeric: true }))
})

const dilengkapi = computed(() => props.hasil?.siswa.filter((satu) => satu.terdaftar && satu.lengkapi.length).length ?? 0)

function sebutLengkapi(satu) {
    return satu.lengkapi.map((kolom) => kolom === 'agama' ? 'Agama' : 'Jurusan').join(' dan ') + ' diisi'
}

const jumlahKelasBaru = computed(() => new Set(baru.value.map((satu) => satu.kelas)).size)

// Tanpa pop up Mohon tunggu, karena batang kemajuan sudah jadi tandanya.
function kirim() {
    isian.post('/operator/siswa/impor', { forceFormData: true, showProgress: false })
}

function simpan() {
    router.post('/operator/siswa/impor/simpan', {
        siswa: props.hasil.siswa.map(({ baris, nisn, nama, kelas, jurusan, agama }) => ({ baris, nisn, nama, kelas, jurusan, agama })),
    }, {
        onStart: () => (menyimpan.value = true),
        onFinish: () => (menyimpan.value = false),
    })
}
</script>

<template>
    <Utama atas-judul="Data master · Siswa" judul="Impor siswa" lebar="max-w-none">
        <template #aksi>
            <Link href="/operator/siswa" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali
            </Link>
        </template>

        <Kosong v-if="! adaTahunAjaran" judul="Belum ada tahun ajaran aktif" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <form v-else class="kartu" @submit.prevent="kirim">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <p class="text-base font-medium">1. Unduh template</p>
                    <a href="/operator/siswa/impor/template" class="pilihan-tindakan mt-2">
                        <span class="ubin-tindakan bg-merek-50 text-merek-700"><Ikon nama="unduh" /></span>
                        <span class="block min-w-0 grow">
                            <span class="block font-semibold">Template siswa</span>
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

        <HapusSemuaImpor v-if="adaTahunAjaran" alamat="/operator/siswa/impor" sebutan="siswa" dilewati="Kelas yang jadi kosong ikut dihapus. Siswa yang sudah ikut ujian atau punya nilai dilewati." />

        <template v-if="hasil">
            <Kosong v-if="! hasil.siswa.length" class="mt-6" :judul="'Berkas ' + namaBerkas + ' tidak berisi siswa'">
                Isi mulai baris 2.
            </Kosong>

            <template v-else>
                <p class="mt-6 text-base">
                    <span class="font-semibold">{{ namaBerkas }}</span>
                    <span class="text-slate-600">
                        · {{ baru.length }} siswa baru di {{ jumlahKelasBaru }} kelas
                        <template v-if="hasil.kelas_baru.length"> · {{ hasil.kelas_baru.length }} kelas baru</template>
                        <template v-if="terdaftar"> · {{ terdaftar }} sudah terdaftar</template>
                        <template v-if="dilengkapi"> · {{ dilengkapi }} dilengkapi</template>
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

                <section v-for="kelompok in perKelas" :key="kelompok.nama" class="mt-6">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="judul-kelompok">{{ kelompok.nama }} · {{ kelompok.siswa.length }} siswa</h2>
                        <Lencana v-if="kelompok.baru" warna="biru">Kelas baru · tingkat {{ kelompok.tingkat }}</Lencana>
                    </div>

                    <div class="wadah-tabel mt-3">
                        <table class="tabel-hp w-full border-collapse text-left text-base">
                            <thead>
                                <tr class="kepala-tabel">
                                    <th class="w-16">Baris</th>
                                    <th class="w-36">NISN</th>
                                    <th>Nama</th>
                                    <th class="w-28">Jurusan</th>
                                    <th class="w-28">Agama</th>
                                    <th class="w-px"><span class="sr-only">Keterangan</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <!-- Nomor baris dari dua berkas bisa sama, jadi kuncinya
                                     urutan dan nama berkasnya ditulis di bawah nomor. -->
                                <tr
                                    v-for="(satu, urut) in kelompok.siswa"
                                    :key="urut"
                                    class="[&>td]:px-3 [&>td]:py-2.5 [&>td:first-child]:pl-5 [&>td:last-child]:pr-5"
                                    :class="{ 'bg-red-50/60': satu.salah, 'text-slate-400': satu.terdaftar && ! satu.salah }"
                                >
                                    <td class="tabular-nums text-slate-400" data-label="Baris">
                                        {{ satu.baris }}
                                        <span v-if="satu.berkas" class="block max-w-32 truncate text-sm" :title="satu.berkas">{{ satu.berkas }}</span>
                                    </td>
                                    <td class="tabular-nums whitespace-nowrap" data-label="NISN">{{ satu.nisn || '-' }}</td>
                                    <td class="max-sm:order-first max-sm:font-semibold">{{ satu.nama || '-' }}</td>
                                    <td data-label="Jurusan">{{ satu.jurusan || '-' }}</td>
                                    <td data-label="Agama">{{ satu.agama || '-' }}</td>
                                    <td class="whitespace-nowrap text-right">
                                        <Lencana v-if="satu.salah" warna="merah">Perbaiki</Lencana>
                                        <Lencana v-else-if="satu.terdaftar && satu.lengkapi.length" warna="biru">{{ sebutLengkapi(satu) }}</Lencana>
                                        <span v-else-if="satu.terdaftar" class="text-sm">Sudah terdaftar atas nama {{ satu.terdaftar }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </template>
        </template>

        <template v-if="hasil?.siswa.length" #kaki>
            <div class="flex items-center justify-between gap-4">
                <p class="min-w-0 text-base text-slate-600">
                    {{ menyimpan ? 'Jangan tutup halaman ini sampai selesai.' : jumlahKesalahan ? 'Perbaiki kesalahannya dulu.' : (baru.length + dilengkapi) + ' siswa siap disimpan' }}
                </p>
                <button
                    type="button"
                    class="tombol tombol-utama shrink-0"
                    :disabled="menyimpan || jumlahKesalahan > 0 || baru.length + dilengkapi === 0"
                    @click="simpan"
                >
                    {{ (menyimpan ? 'Menyimpan ' : 'Simpan ') + (baru.length + dilengkapi) + ' siswa' }}
                </button>
            </div>
        </template>
    </Utama>
</template>
