<script setup>
import { Link, router, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kalender from '../../Komponen/Kalender.vue'
import KartuPaketGuru from '../../Komponen/KartuPaketGuru.vue'
import KartuRilis from '../../Komponen/KartuRilis.vue'
import Kosong from '../../Komponen/Kosong.vue'
import LangkahBerikutnya from '../../Komponen/LangkahBerikutnya.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

// Beranda guru mengikuti gambar contoh pemilik produk 8 Desember 2026: empat
// kartu angka, Perlu dikerjakan biru muda beserta tugas lainnya, Ujian saya
// dan Rekap per kelas, lalu kolom kanan Pintasan cepat, kalender dengan Ujian
// berikutnya, dan Aktivitas terbaru. Daftar Perlu dikerjakan sesuai PRD 11.5.
const props = defineProps({
    angka: { type: Object, default: null },
    paket: { type: Object, default: () => ({ daftar: [], jumlah: 0 }) },
    pekerjaan: { type: Array, default: () => [] },
    tanggal: { type: Array, default: () => [] },
    berikutnya: { type: Array, default: () => [] },
    aktivitas: { type: Array, default: () => [] },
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
const nama = computed(() => halaman.props.pengguna.nama.trim())
const keterangan = computed(() => [
    props.hariIni,
    props.pekerjaan.length ? props.pekerjaan.length + ' tugas perlu dikerjakan' : null,
].filter(Boolean).join(' · '))

const esaiMenunggu = computed(() => props.pekerjaan
    .filter((satu) => satu.jenis === 'koreksi')
    .reduce((jumlah, satu) => jumlah + satu.jumlah, 0))

// Empat kartu angka di atas. Ubin warnanya hanya hiasan, karena angkanya
// tertulis.
const kotakAngka = computed(() => props.angka && props.angka.paket > 0
    ? [
        { label: 'Paket ujian', isi: props.angka.paket, ikon: 'paket', warna: 'bg-merek-50 text-merek-700', alamat: '/guru/paket' },
        { label: 'Soal ditulis', isi: props.angka.soal, ikon: 'ubah', warna: 'bg-violet-50 text-violet-700', alamat: '/guru/paket' },
        { label: 'Siswa diuji', isi: props.angka.siswa, ikon: 'siswa', warna: 'bg-orange-50 text-orange-700', alamat: '/guru/hasil' },
        { label: 'Esai belum dikoreksi', isi: esaiMenunggu.value, ikon: 'centang', warna: 'bg-emerald-50 text-emerald-700', alamat: '/guru/hasil' },
    ]
    : [])

// Pintasan cepat. Koreksi esai menuju tugas koreksi pertama kalau ada, dan
// Unduh rekap hanya kalau sudah ada paket yang punya rekap.
const pintasan = computed(() => {
    const koreksi = props.pekerjaan.find((satu) => satu.jenis === 'koreksi')
    const rekap = props.paket.daftar.find((satu) => satu.rekap)

    return [
        { kata: 'Buat paket ujian', ikon: 'tambah', warna: 'bg-merek-50 text-merek-700', alamat: '/guru/paket/baru' },
        {
            kata: 'Koreksi esai',
            ikon: 'ubah',
            warna: 'bg-violet-50 text-violet-700',
            alamat: koreksi ? koreksi.alamat : '/guru/hasil',
            samping: esaiMenunggu.value + ' menunggu',
        },
        rekap ? { kata: 'Unduh rekap nilai (Excel)', ikon: 'unduh', warna: 'bg-emerald-50 text-emerald-700', alamat: '/guru/hasil/' + rekap.id + '/unduh', unduh: true } : null,
    ].filter(Boolean)
})

// Kartu rilis dibuka dari Perlu dikerjakan, isinya dari server.
const rilisDibuka = ref(false)
const mengirim = ref(false)
const tugasRilis = computed(() => (props.pekerjaan[0]?.jenis === 'rilis' ? props.pekerjaan[0] : null))

function rilis() {
    mengirim.value = true
    router.post('/guru/hasil/' + tugasRilis.value.paket_id + '/rilis', {}, {
        preserveScroll: true,
        onFinish: () => {
            mengirim.value = false
            rilisDibuka.value = false
        },
    })
}

function periksa() {
    rilisDibuka.value = false
    router.visit('/guru/hasil/' + tugasRilis.value.paket_id + '/rekap?tab=butir')
}
</script>

<template>
    <Utama :judul="'Halo, ' + nama" :keterangan="keterangan" lebar="max-w-7xl">
        <!-- Pesan dari operator sekolah, misalnya tenggat atau rapat. Warnanya
             mengikuti warna sekolah, beda dengan pengumuman pengelola aplikasi
             yang selalu biru. -->
        <p
            v-if="pesanOperator"
            class="mb-6 rounded-xl border border-merek-200 bg-merek-50 px-4 py-3 text-base whitespace-pre-line text-merek-900"
        >
            {{ pesanOperator }}
        </p>

        <!-- Kolom kanan turun ke bawah kolom kiri di bawah 1280 piksel. -->
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="min-w-0 space-y-6">
                <ul v-if="kotakAngka.length" class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <li v-for="satu in kotakAngka" :key="satu.label">
                        <Link :href="satu.alamat" class="kartu flex h-full items-center gap-3 p-4 transition-colors hover:bg-slate-50 sm:p-4">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl" :class="satu.warna">
                                <Ikon :nama="satu.ikon" kelas="h-5 w-5" />
                            </span>
                            <span class="min-w-0 grow">
                                <span class="block text-2xl leading-tight font-bold tabular-nums">{{ satu.isi }}</span>
                                <span class="block text-sm text-slate-600">{{ satu.label }}</span>
                            </span>
                            <Ikon nama="panah" kelas="hidden h-4 w-4 shrink-0 text-slate-400 sm:block" />
                        </Link>
                    </li>
                </ul>

                <div class="space-y-3">
                    <LangkahBerikutnya :pekerjaan="pekerjaan[0] ?? null" :ada-paket="paket.daftar.length > 0" @rilis="rilisDibuka = true" />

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

                <KartuPaketGuru v-if="paket.daftar.length" :daftar="paket.daftar" :jumlah="paket.jumlah" />

                <Kosong v-else judul="Belum ada paket ujian">
                    <template #aksi>
                        <Link href="/guru/paket/baru" class="tombol tombol-utama">
                            <Ikon nama="tambah" kelas="h-5 w-5" />
                            Buat paket soal
                        </Link>
                    </template>
                </Kosong>
            </div>

            <div class="min-w-0 space-y-6">
                <section class="kartu">
                    <h2 class="text-lg font-semibold">Pintasan cepat</h2>
                    <ul class="mt-3 space-y-1">
                        <li v-for="satu in pintasan" :key="satu.kata">
                            <component
                                :is="satu.unduh ? 'a' : Link"
                                :href="satu.alamat"
                                class="-mx-2 flex min-h-11 items-center gap-3 rounded-tombol px-2 py-1.5 hover:bg-slate-50"
                            >
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg" :class="satu.warna">
                                    <Ikon :nama="satu.ikon" kelas="h-5 w-5" />
                                </span>
                                <span class="min-w-0 grow text-base font-medium">{{ satu.kata }}</span>
                                <span v-if="satu.samping" class="shrink-0 text-sm text-slate-500">{{ satu.samping }}</span>
                            </component>
                        </li>
                    </ul>
                </section>

                <Kalender :tanggal="tanggal">
                    <div class="mt-4 border-t border-slate-200 pt-4">
                        <!-- Kapital mengikuti gambar contoh, pengecualian khusus
                             beranda guru. -->
                        <p class="text-sm font-semibold tracking-wide text-slate-500 uppercase">Ujian berikutnya</p>
                        <ul v-if="berikutnya.length" class="mt-2 space-y-2">
                            <li v-for="satu in berikutnya" :key="satu.judul + satu.kapan" class="text-base">
                                <p class="font-semibold">{{ satu.judul }}</p>
                                <p class="text-sm text-slate-600">{{ satu.kapan }} · {{ satu.isi }}</p>
                            </li>
                        </ul>
                        <p v-else class="mt-2 text-base text-slate-600">Belum ada ujian yang dijadwalkan.</p>
                    </div>
                </Kalender>

                <section v-if="aktivitas.length" class="kartu">
                    <h2 class="text-lg font-semibold">Aktivitas terbaru</h2>
                    <ol class="mt-4 space-y-4">
                        <li v-for="(satu, urut) in aktivitas" :key="urut" class="relative flex gap-3">
                            <!-- Garis tuntun ke kejadian berikutnya. -->
                            <span v-if="urut < aktivitas.length - 1" class="absolute top-5 bottom-[-1rem] left-[0.4375rem] w-px bg-slate-200" aria-hidden="true" />
                            <span class="relative mt-1 size-3.5 shrink-0 rounded-full border-2 border-merek-700 bg-white" aria-hidden="true" />
                            <div class="min-w-0">
                                <p class="text-base font-semibold">{{ satu.judul }}</p>
                                <p class="text-sm text-slate-600">{{ satu.isi }} · {{ satu.kapan }}</p>
                            </div>
                        </li>
                    </ol>
                </section>
            </div>
        </div>

        <KartuRilis
            v-if="rilisDibuka && tugasRilis?.info"
            :nama="tugasRilis.paket"
            :info="tugasRilis.info"
            :rekap="'/guru/hasil/' + tugasRilis.paket_id + '/rekap'"
            :mengirim="mengirim"
            @rilis="rilis"
            @periksa="periksa"
            @tutup="rilisDibuka = false"
        />
    </Utama>
</template>
