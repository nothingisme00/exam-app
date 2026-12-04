<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kalender from '../../Komponen/Kalender.vue'
import KartuPaketGuru from '../../Komponen/KartuPaketGuru.vue'
import Kosong from '../../Komponen/Kosong.vue'
import LangkahBerikutnya from '../../Komponen/LangkahBerikutnya.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

// Beranda guru mengikuti gambar contoh pemilik produk 4 Desember 2026: kartu
// paket berisi lima langkah dan tiga angka, Langkah berikutnya biru tua,
// kalender, lalu empat kartu angka. Daftar Perlu dikerjakan sesuai PRD 11.5
// tetap ada, berupa Langkah berikutnya dan baris kecil di bawahnya.
const props = defineProps({
    angka: { type: Object, default: null },
    paket: { type: Object, default: () => ({ daftar: [], jumlah: 0 }) },
    pekerjaan: { type: Array, default: () => [] },
    tanggal: { type: Array, default: () => [] },
    hariIni: { type: String, default: '' },
    pesanOperator: { type: String, default: '' },
})

const SEBUTAN = {
    dikembalikan: { kata: 'Perlu diperbaiki', warna: 'merah' },
    koreksi: { kata: 'Menunggu koreksi', warna: 'biru' },
    rilis: { kata: 'Siap dirilis', warna: 'hijau' },
    setoran: { kata: 'Batas pengumpulan', warna: 'kuning' },
    paket_baru: { kata: 'Belum ada paket', warna: 'kuning' },
}

const halaman = usePage()
const nama = computed(() => halaman.props.pengguna.nama)
const namaDepan = computed(() => nama.value.trim().split(/\s+/)[0])
const inisial = computed(() => nama.value.trim().split(/\s+/).slice(0, 2).map((kata) => kata.charAt(0)).join('').toUpperCase())
const atasJudul = computed(() => [halaman.props.merek?.nama, props.hariIni].filter(Boolean).join(' · '))

// "Guru KKA", dari kode mapel paket guru karena aplikasi tidak mencatat mapel
// yang diajar. Paling banyak dua kode, sisanya "+1".
const sebutanGuru = computed(() => {
    const mapel = props.angka?.mapel ?? []

    return mapel.length === 0
        ? 'Guru'
        : 'Guru ' + mapel.slice(0, 2).join(', ') + (mapel.length > 2 ? ' +' + (mapel.length - 2) : '')
})

// Empat kartu angka di bawah. Esai menunggu dijumlah dari pekerjaan koreksi,
// tanpa query sendiri. Ubin warnanya hanya hiasan, karena angkanya tertulis.
const kotakAngka = computed(() => props.angka && props.angka.paket > 0
    ? [
        { label: 'Paket ujian', isi: props.angka.paket, ikon: 'paket', warna: 'bg-merek-50 text-merek-700', alamat: '/guru/paket' },
        { label: 'Soal ditulis', isi: props.angka.soal, ikon: 'ubah', warna: 'bg-violet-50 text-violet-700', alamat: '/guru/paket' },
        { label: 'Siswa diuji', isi: props.angka.siswa, ikon: 'siswa', warna: 'bg-orange-50 text-orange-700', alamat: '/guru/hasil' },
        {
            label: 'Esai menunggu',
            isi: props.pekerjaan.filter((satu) => satu.jenis === 'koreksi').reduce((jumlah, satu) => jumlah + satu.jumlah, 0),
            ikon: 'centang',
            warna: 'bg-emerald-50 text-emerald-700',
            alamat: '/guru/hasil',
        },
    ]
    : [])
</script>

<template>
    <Utama :judul="'Halo, ' + namaDepan" :atas-judul="atasJudul" lebar="max-w-7xl">
        <template #profil>
            <Link href="/guru/akun" class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white py-1.5 pr-4 pl-1.5 hover:bg-slate-50">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-merek-50 text-sm font-bold text-merek-700">{{ inisial }}</span>
                <span class="min-w-0 leading-tight">
                    <span class="block max-w-56 truncate text-base font-semibold">{{ nama }}</span>
                    <span class="block text-sm text-slate-600">{{ sebutanGuru }}</span>
                </span>
            </Link>
        </template>

        <!-- Pesan dari operator sekolah, misalnya tenggat atau rapat. Warnanya
             mengikuti warna sekolah, beda dengan pengumuman pengelola aplikasi
             yang selalu biru. -->
        <p
            v-if="pesanOperator"
            class="mb-6 rounded-xl border border-merek-200 bg-merek-50 px-4 py-3 text-base whitespace-pre-line text-merek-900"
        >
            {{ pesanOperator }}
        </p>

        <!-- Urutan DOM sama dengan urutan HP: Langkah berikutnya, kartu paket,
             empat angka, kalender. Mulai 1280 piksel letaknya ditulis tegas,
             kartu paket di kiri merentang dua baris, dan empat angka selebar
             halaman di bawah keduanya. -->
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
            <div class="space-y-3 xl:col-start-2 xl:row-start-1">
                <LangkahBerikutnya :pekerjaan="pekerjaan[0] ?? null" :ada-paket="paket.daftar.length > 0" />

                <ul v-if="pekerjaan.length > 1" class="daftar" aria-label="Juga perlu dikerjakan">
                    <li v-for="(satu, urut) in pekerjaan.slice(1)" :key="urut">
                        <Link :href="satu.alamat" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-50">
                            <span class="min-w-0 grow">
                                <span class="block text-base font-medium wrap-break-word">{{ satu.judul }}</span>
                                <Lencana class="mt-1" :warna="SEBUTAN[satu.jenis].warna">{{ SEBUTAN[satu.jenis].kata }}</Lencana>
                            </span>
                            <Ikon nama="panah" kelas="h-5 w-5 shrink-0 text-slate-500" />
                        </Link>
                    </li>
                </ul>
            </div>

            <div class="xl:col-start-1 xl:row-span-2 xl:row-start-1">
                <KartuPaketGuru v-if="paket.daftar.length" :daftar="paket.daftar" class="h-full" />

                <Kosong v-else judul="Belum ada paket ujian">
                    <template #aksi>
                        <Link href="/guru/paket/baru" class="tombol tombol-utama">
                            <Ikon nama="tambah" kelas="h-5 w-5" />
                            Buat paket soal
                        </Link>
                    </template>
                </Kosong>
            </div>

            <ul v-if="kotakAngka.length" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 xl:col-span-2 xl:row-start-3">
                <li v-for="satu in kotakAngka" :key="satu.label">
                    <Link :href="satu.alamat" class="kartu flex h-full flex-col gap-3 transition-colors hover:bg-slate-50 sm:flex-row sm:items-center sm:gap-4 sm:p-5">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl" :class="satu.warna">
                            <Ikon :nama="satu.ikon" kelas="h-6 w-6" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-3xl leading-tight font-bold tabular-nums">{{ satu.isi }}</span>
                            <span class="block text-base text-slate-600">{{ satu.label }}</span>
                        </span>
                    </Link>
                </li>
            </ul>

            <Kalender :tanggal="tanggal" class="xl:col-start-2 xl:row-start-2" />
        </div>
    </Utama>
</template>
