<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import KotakFilter from '../../Komponen/KotakFilter.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

// Papan rapor operator, PRD bagian 7.11. Mengikuti papan setoran soal: satu
// batang kemajuan, penyaring, lalu satu baris per kelas yang bisa dibuka
// untuk melihat buku nilai tiap mapel.
const props = defineProps({
    adaTahunAjaran: { type: Boolean, required: true },
    // Tiap kelas { id, nama, jenjang, wali, buku, belum_dipegang }.
    kelas: { type: Array, required: true },
})

const TAB = [
    { nilai: 'tengah', kata: 'Tengah semester' },
    { nilai: 'akhir', kata: 'Akhir semester' },
]
const jenis = ref('akhir')
const jenjang = ref('semua')
const keadaan = ref('semua')
const cari = ref('')

const adaSaringan = computed(() => jenis.value !== 'akhir' || jenjang.value !== 'semua' || keadaan.value !== 'semua')

function aturUlang() {
    jenis.value = 'akhir'
    jenjang.value = 'semua'
    keadaan.value = 'semua'
}

const tanpaWali = computed(() => props.kelas.filter((satu) => ! satu.wali).length)

const jenjangAda = computed(() => [...new Set(props.kelas.map((satu) => satu.jenjang))])

const tampil = computed(() => props.kelas
    .filter((satu) => jenjang.value === 'semua' || satu.jenjang === jenjang.value)
    .map((satu) => {
        const terkirim = satu.buku.filter((buku) => buku[jenis.value]).length

        return {
            ...satu,
            terkirim,
            siap: ! satu.belum_dipegang.length && satu.buku.length > 0 && terkirim === satu.buku.length,
        }
    }))

const angka = computed(() => ({
    terkirim: tampil.value.reduce((jumlah, satu) => jumlah + satu.terkirim, 0),
    buku: tampil.value.reduce((jumlah, satu) => jumlah + satu.buku.length, 0),
    siap: tampil.value.filter((satu) => satu.siap).length,
}))
// Status dan cari hanya menyaring daftar, batang kemajuan tetap seisi jenjang.
const baris = computed(() => {
    const kata = cari.value.trim().toLowerCase()

    return tampil.value.filter((satu) => (keadaan.value === 'semua' || satu.siap === (keadaan.value === 'siap'))
        && (kata === '' || [satu.nama, satu.wali ?? ''].some((isi) => isi.toLowerCase().includes(kata))))
})

const persen = computed(() => (angka.value.buku ? Math.round((angka.value.terkirim / angka.value.buku) * 100) : 0))

async function lepaskan(kelas, buku) {
    if (await tanya(`Lepaskan buku nilai ${buku.mapel} ${kelas.nama} dari ${buku.guru}? Nilainya tetap, dan guru yang benar bisa mengambilnya.`, { tombol: 'Lepaskan' })) {
        router.post('/operator/rapor/lepaskan/' + buku.id, {}, { preserveScroll: true, preserveState: true })
    }
}
</script>

<template>
    <Utama atas-judul="Laporan" judul="Rapor" lebar="max-w-none">
        <Kosong v-if="! adaTahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <Kosong v-else-if="! kelas.length" judul="Belum ada kelas" ikon="kelas" />

        <template v-else>
            <!-- Kotak Filter dan kotak daftar disamakan dengan Data siswa,
                 permintaan pemilik produk 8 Desember 2026. Semester dan jenjang
                 ikut mengubah batang kemajuan, status dan cari hanya daftar. -->
            <KotakFilter judul="Filter rapor" :aktif="adaSaringan" @atur-ulang="aturUlang">
                <div class="grid gap-x-4 gap-y-3 @xl:grid-cols-2 @3xl:grid-cols-3">
                    <div class="min-w-0">
                        <p class="label-kecil flex min-h-11 items-center">Semester</p>
                        <div class="segmen mt-2" role="group" aria-label="Jenis rapor">
                            <button
                                v-for="satu in TAB"
                                :key="satu.nilai"
                                type="button"
                                class="segmen-butir grow justify-center"
                                :class="{ 'segmen-pilih': jenis === satu.nilai }"
                                :aria-pressed="jenis === satu.nilai"
                                @click="jenis = satu.nilai"
                            >
                                {{ satu.kata }}
                            </button>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <label for="saring-jenjang" class="label-kecil flex min-h-11 items-center">Jenjang</label>
                        <select id="saring-jenjang" v-model="jenjang" class="isian mt-2">
                            <option value="semua">Semua jenjang</option>
                            <option v-for="nama in jenjangAda" :key="nama" :value="nama">{{ nama }}</option>
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label for="saring-status" class="label-kecil flex min-h-11 items-center">Status</label>
                        <select id="saring-status" v-model="keadaan" class="isian mt-2">
                            <option value="semua">Semua kelas</option>
                            <option value="siap">Siap dicetak ({{ angka.siap }})</option>
                            <option value="belum">Belum siap ({{ tampil.length - angka.siap }})</option>
                        </select>
                    </div>
                </div>
            </KotakFilter>

            <div class="kartu mt-4">
                <div class="sm:flex sm:items-center sm:gap-6">
                    <p class="shrink-0 text-base">
                        <span class="angka-besar">{{ angka.terkirim }}</span>
                        <span class="text-slate-600"> dari {{ angka.buku }} buku nilai terkirim</span>
                    </p>
                    <div class="mt-3 flex grow items-center gap-3 sm:mt-0">
                        <div
                            class="h-2.5 grow overflow-hidden rounded-full bg-slate-100"
                            role="progressbar"
                            :aria-valuenow="angka.terkirim"
                            aria-valuemin="0"
                            :aria-valuemax="angka.buku"
                            aria-label="Buku nilai terkirim"
                        >
                            <div class="h-full rounded-full bg-merek-700 transition-[width] duration-500" :style="{ width: persen + '%' }" />
                        </div>
                        <span class="w-12 shrink-0 text-right text-base tabular-nums text-slate-600">{{ persen }}%</span>
                    </div>
                </div>
                <p class="mt-2 text-sm text-slate-500 tabular-nums">{{ angka.siap }} dari {{ tampil.length }} kelas siap dicetak</p>
            </div>

            <div
                v-if="tanpaWali"
                class="mt-4 flex flex-wrap items-center justify-between gap-x-3 gap-y-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
            >
                <span>{{ tanpaWali }} kelas belum ada wali kelasnya.</span>
                <Link href="/operator/staf/wali-kelas" class="tombol tombol-sekunder tombol-kecil">Atur wali kelas</Link>
            </div>

            <KotakDaftar class="mt-4" judul="Kelas" :jumlah="kelas.length" satuan="kelas" :tampil="baris.length">
                <template #alat>
                    <input
                        v-model="cari"
                        type="search"
                        class="isian basis-full @2xl:w-64 @2xl:basis-auto"
                        placeholder="Cari kelas atau wali kelas"
                        aria-label="Cari kelas atau wali kelas"
                    >
                </template>

                <p v-if="baris.length === 0" class="px-4 py-6 text-base text-slate-600 sm:px-5">
                    Tidak ada kelas yang cocok.
                </p>

                <div v-else class="divide-y divide-slate-100">
                    <details v-for="satu in baris" :key="satu.id" class="group">
                        <summary class="flex cursor-pointer list-none items-center gap-3 px-5 py-4 [&::-webkit-details-marker]:hidden">
                            <Ikon nama="panah" kelas="h-5 w-5 shrink-0 text-slate-400 transition-[rotate] group-open:rotate-90" />
                            <!-- Lencana turun ke bawah keterangan kalau sempit, supaya
                                 tidak terjepit jadi tiga baris di HP. -->
                            <span class="flex min-w-0 grow flex-wrap items-center gap-x-3 gap-y-1.5">
                                <span class="min-w-0 grow">
                                    <span class="block font-semibold">{{ satu.nama }}</span>
                                    <span class="block text-base text-slate-600">
                                        {{ satu.wali ?? 'Belum ada wali kelas' }} · {{ satu.terkirim }} dari {{ satu.buku.length }} terkirim
                                    </span>
                                </span>
                                <Lencana v-if="satu.siap" warna="hijau">Siap dicetak</Lencana>
                                <Lencana v-else-if="satu.belum_dipegang.length" warna="kuning">{{ satu.belum_dipegang.length }} belum dipegang</Lencana>
                                <Lencana v-else-if="! satu.wali" warna="kuning">Tanpa wali kelas</Lencana>
                            </span>
                        </summary>
    
                        <ul class="divide-y divide-slate-100 border-t border-slate-100 bg-slate-50">
                            <li v-for="buku in satu.buku" :key="buku.id" class="flex flex-wrap items-center gap-x-3 gap-y-2 px-5 py-3">
                                <div class="min-w-0 grow">
                                    <p>{{ buku.mapel }}</p>
                                    <p class="text-sm text-slate-600">{{ buku.guru ?? 'Dilepas, belum diambil guru' }}</p>
                                </div>
                                <Lencana v-if="buku[jenis]" warna="hijau">Terkirim</Lencana>
                                <Lencana v-else>Belum dikirim</Lencana>
                                <button v-if="buku.guru" type="button" class="tombol tombol-sekunder tombol-kecil" @click="lepaskan(satu, buku)">
                                    Lepaskan
                                </button>
                            </li>
                            <li v-for="nama in satu.belum_dipegang" :key="nama" class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-5 py-3">
                                <p>{{ nama }}</p>
                                <Lencana warna="kuning">Belum dipegang guru</Lencana>
                            </li>
                            <li v-if="! satu.buku.length && ! satu.belum_dipegang.length" class="px-5 py-3 text-base text-slate-600">
                                Belum ada buku nilai.
                            </li>
                        </ul>
                    </details>
                </div>
            </KotakDaftar>
        </template>
    </Utama>
</template>
