<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    daftar: { type: Array, required: true },
})

const terbuka = ref(false)

// Server sudah mengurutkan menurut jam mulai, jadi cukup dikelompokkan
// berurutan per hari.
const perHari = computed(() => props.daftar.reduce((kelompok, jadwal) => {
    const akhir = kelompok[kelompok.length - 1]

    if (akhir?.hari === jadwal.hari) {
        akhir.jadwal.push(jadwal)
    } else {
        kelompok.push({ hari: jadwal.hari, tanggal: jadwal.tanggal, jadwal: [jadwal] })
    }

    return kelompok
}, []))

// Nama jadwal tidak ditanyakan, server menulisnya dari ruang dan jam.
// Pengawas juga tidak dipilih di sini. Ia dipasang lewat link pengawas di
// halaman rinci jadwal, karena pengawas bisa orang luar yang tidak punya akun.
const isian = useForm({
    ruangan: '',
    jadwal_mulai: '',
    jadwal_selesai: '',
})

const LENCANA = {
    terjadwal: { warna: 'netral', kata: 'Terjadwal' },
    berjalan: { warna: 'hijau', kata: 'Sedang berjalan' },
    // Jeda sejam sesudah jam selesai sebelum ruang ditutup sendiri.
    waktu_habis: { warna: 'kuning', kata: 'Waktu habis' },
    ditutup: { warna: 'biru', kata: 'Ditutup' },
}

function simpan() {
    isian.post('/operator/sesi')
}
</script>

<template>
    <Utama judul="Jadwal ujian" lebar="max-w-4xl">
        <template v-if="tahunAjaran" #aksi>
            <Link href="/operator/sesi/jadwalkan" class="tombol tombol-utama tombol-kecil">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Jadwalkan ujian
            </Link>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <div v-else class="bagian">
            <!-- Jalur kedua. Jalur utamanya Jadwalkan ujian, yang membuat sesi
                 beserta pesertanya sekaligus dari satu paket. Yang ini untuk
                 ruang campuran dan ujian susulan, yang pesertanya dipilih
                 sendiri. -->
            <form v-if="terbuka" class="kartu space-y-4" @submit.prevent="simpan">
                <h2 class="text-lg font-semibold">Jadwal susulan atau ruang campuran</h2>

                <div class="grid gap-4 sm:grid-cols-3">
                    <Isian v-model="isian.ruangan" label="Ruangan" :kesalahan="isian.errors.ruangan" />

                    <Isian v-slot="{ id }" v-model="isian.jadwal_mulai" label="Mulai" :kesalahan="isian.errors.jadwal_mulai">
                        <input :id="id" v-model="isian.jadwal_mulai" type="datetime-local" class="isian mt-2">
                    </Isian>

                    <Isian v-slot="{ id }" v-model="isian.jadwal_selesai" label="Selesai" :kesalahan="isian.errors.jadwal_selesai">
                        <input :id="id" v-model="isian.jadwal_selesai" type="datetime-local" class="isian mt-2">
                    </Isian>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                        Buat lalu pilih siswa
                    </button>
                    <button type="button" class="tombol tombol-sekunder" @click="terbuka = false">Batal</button>
                </div>
            </form>

            <div v-if="! terbuka" class="flex justify-end">
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="terbuka = true">
                    Jadwal susulan
                </button>
            </div>

            <Kosong v-if="daftar.length === 0" judul="Belum ada ujian terjadwal" ikon="sesi">
                <template #aksi>
                    <Link href="/operator/sesi/jadwalkan" class="tombol tombol-utama">Jadwalkan ujian</Link>
                </template>
            </Kosong>

            <section v-for="kelompok in perHari" :key="kelompok.hari">
                <!-- Semua ruang hari itu dicetak sekaligus sebelum ujian, supaya
                     kertasnya sudah beredar selagi pengawas mencentang.
                     Keputusan pemilik produk 22 November 2026. -->
                <div class="flex min-h-11 items-center justify-between gap-3">
                    <h2 class="judul-kelompok">{{ kelompok.hari }}</h2>
                    <!-- Di HP cukup Cetak, kalau tidak judul harinya terlipat tiga
                         baris di 360 piksel. -->
                    <a
                        :href="'/pengawas/daftar-hadir/' + kelompok.tanggal"
                        target="_blank"
                        class="tombol tombol-sekunder tombol-kecil shrink-0"
                        :aria-label="'Cetak daftar hadir ' + kelompok.hari"
                    >
                        <Ikon nama="cetak" kelas="h-5 w-5" />
                        <span>Cetak<span class="hidden sm:inline"> daftar hadir</span></span>
                    </a>
                </div>

                <ul class="daftar mt-3">
                    <li v-for="jadwal in kelompok.jadwal" :key="jadwal.id" class="p-4 sm:flex sm:items-center sm:gap-4">
                        <div class="min-w-0 grow">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <p class="text-base font-semibold">
                                    <template v-if="jadwal.nomor_sesi"><span class="whitespace-nowrap">Sesi {{ jadwal.nomor_sesi }}</span> · </template>
                                    <span class="whitespace-nowrap">{{ jadwal.jam }}</span>
                                    · {{ jadwal.ruangan }}
                                </p>
                                <Lencana :warna="LENCANA[jadwal.waktu_habis ? 'waktu_habis' : jadwal.status].warna">{{ LENCANA[jadwal.waktu_habis ? 'waktu_habis' : jadwal.status].kata }}</Lencana>
                            </div>
                            <p class="mt-1 text-base">
                                {{ jadwal.mapel.length ? jadwal.mapel.join(', ') : 'Belum ada siswa' }}
                            </p>
                            <p class="mt-1 flex flex-wrap gap-x-3 text-base text-slate-600">
                                <span v-if="jadwal.jumlah_peserta" class="whitespace-nowrap">{{ jadwal.jumlah_peserta }} siswa</span>
                                <span>Pengawas {{ jadwal.pengawas ?? 'belum ada' }}</span>
                            </p>
                        </div>

                        <Link
                            :href="'/operator/sesi/' + jadwal.id"
                            class="tombol tombol-sekunder tombol-kecil mt-3 sm:mt-0 sm:shrink-0"
                        >
                            Buka
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
    </Utama>
</template>
