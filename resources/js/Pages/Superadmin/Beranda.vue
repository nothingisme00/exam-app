<script setup>
import { Link } from '@inertiajs/vue3'
import Kalender from '../../Komponen/Kalender.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

defineProps({
    perlu: { type: Array, required: true },
    tenang: { type: Array, required: true },
    ringkasan: { type: Object, required: true },
    tanggal: { type: Array, default: () => [] },
})

// Superadmin tidak punya tahapan berurutan seperti operator, karena
// pekerjaannya berulang setiap bulan dan setiap sekolah berdiri sendiri.
// Yang dia butuhkan daftar siapa yang perlu ditindaki hari ini.
const warna = {
    dimatikan: 'merah',
    belum: 'kuning',
    habis: 'merah',
    hampir: 'kuning',
    berlaku: 'hijau',
    arsip: 'netral',
}

const sebutan = {
    dimatikan: 'Dimatikan',
    belum: 'Belum berlangganan',
    habis: 'Langganan habis',
    hampir: 'Segera habis',
    berlaku: 'Berlaku',
    arsip: 'Diarsipkan',
}

function rupiah(angka) {
    return 'Rp ' + Number(angka ?? 0).toLocaleString('id-ID')
}
</script>

<template>
    <Utama
        judul="Beranda"
        keterangan="Sekolah yang perlu ditindaki ada di paling atas."
    >
        <template #status>
            <span class="pil">
                {{ perlu.length === 0 ? 'Semua tenang' : perlu.length + ' perlu ditindaki' }}
            </span>
        </template>

        <section class="mb-8">
            <h2 class="judul-kelompok mb-3">Perlu ditindaki</h2>

            <p v-if="perlu.length === 0" class="kartu text-base text-slate-600">
                Tidak ada yang perlu ditindaki. Semua langganan masih berlaku.
            </p>

            <ul v-else class="space-y-4">
                <li
                    v-for="satu in perlu"
                    :key="satu.id"
                    class="rounded-xl border border-merek-200 bg-merek-50 p-4 sm:p-5"
                >
                    <div class="sm:flex sm:items-start sm:gap-4">
                        <div class="min-w-0 grow">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold">{{ satu.nama }}</h3>
                                <Lencana :warna="warna[satu.keadaan]">{{ sebutan[satu.keadaan] }}</Lencana>
                            </div>

                            <p class="mt-1 text-base text-slate-700">{{ satu.kabar }}</p>

                            <p class="mt-1 text-base text-slate-600">
                                {{ satu.jumlah_operator }} operator ·
                                {{ satu.jumlah_guru }} guru ·
                                {{ satu.jumlah_siswa }} siswa
                            </p>
                        </div>

                        <Link
                            :href="'/superadmin/sekolah/' + satu.id"
                            class="tombol tombol-utama tombol-kecil mt-3 sm:mt-0 sm:shrink-0"
                        >
                            Buka
                        </Link>
                    </div>
                </li>
            </ul>
        </section>

        <section v-if="tenang.length > 0">
            <h2 class="judul-kelompok mb-3">Berjalan biasa</h2>

            <ul class="daftar">
                <li v-for="satu in tenang" :key="satu.id" class="p-4 sm:px-6">
                    <div class="sm:flex sm:items-center sm:gap-4">
                        <div class="min-w-0 grow">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold">{{ satu.nama }}</h3>
                                <Lencana :warna="warna[satu.keadaan]">{{ sebutan[satu.keadaan] }}</Lencana>
                            </div>

                            <p class="mt-1 text-base text-slate-600">
                                {{ satu.kabar }}
                                {{ satu.jumlah_guru }} guru · {{ satu.jumlah_siswa }} siswa
                            </p>
                        </div>

                        <Link
                            :href="'/superadmin/sekolah/' + satu.id"
                            class="tombol tombol-sekunder tombol-kecil mt-3 sm:mt-0 sm:shrink-0"
                        >
                            Buka
                        </Link>
                    </div>
                </li>
            </ul>
        </section>

        <template #samping>
            <Kalender :tanggal="tanggal" />

            <div class="kartu">
                <p class="judul-kelompok">Bulan ini</p>

                <dl class="mt-3 space-y-3">
                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-base text-slate-600">Sekolah aktif</dt>
                        <dd class="text-base font-semibold">{{ ringkasan.sekolah_aktif }}</dd>
                    </div>

                    <div v-if="ringkasan.sekolah_arsip > 0" class="flex items-baseline justify-between gap-4">
                        <dt class="text-base text-slate-600">Diarsipkan</dt>
                        <dd class="text-base font-semibold">{{ ringkasan.sekolah_arsip }}</dd>
                    </div>

                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-base text-slate-600">Siswa terdaftar</dt>
                        <dd class="text-base font-semibold">{{ ringkasan.siswa }}</dd>
                    </div>

                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-base text-slate-600">Uang masuk</dt>
                        <dd class="text-base font-semibold">{{ rupiah(ringkasan.pemasukan_bulan_ini) }}</dd>
                    </div>
                </dl>
            </div>

            <div class="kartu">
                <h2 class="text-base font-semibold">Sekolah berhenti berlangganan?</h2>
                <p class="mt-2 text-base text-slate-600">
                    Minta operatornya mengunduh data sekolah dulu, baru arsipkan.
                    Mengarsipkan tidak menghapus apapun dan bisa dibatalkan.
                </p>
            </div>
        </template>
    </Utama>
</template>
