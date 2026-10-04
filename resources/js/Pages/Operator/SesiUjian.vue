<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { sebutUjian } from '../../sebutan.js'

defineProps({
    tahunAjaran: { type: Object, default: null },
    daftar: { type: Array, required: true },
})

const terbuka = ref(false)

// Pengawas tidak dipilih di sini. Ia dipasang lewat link pengawas di halaman
// rinci sesi, karena pengawas bisa orang luar yang tidak punya akun.
const isian = useForm({
    nama: '',
    ruangan: '',
    jadwal_mulai: '',
    jadwal_selesai: '',
})

const LENCANA = {
    terjadwal: { warna: 'netral', kata: 'Terjadwal' },
    berjalan: { warna: 'hijau', kata: 'Sedang berjalan' },
    ditutup: { warna: 'biru', kata: 'Ditutup' },
}

function simpan() {
    isian.post('/operator/sesi')
}
</script>

<template>
    <Utama judul="Jadwal ujian" keterangan="Satu sesi berarti satu ruang pada satu jam." lebar="max-w-4xl">
        <template v-if="tahunAjaran" #aksi>
            <Link href="/operator/sesi/jadwalkan" class="tombol tombol-utama tombol-kecil">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Jadwalkan ujian
            </Link>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            Operator perlu menetapkannya dulu.
        </Kosong>

        <div v-else class="bagian">
            <!-- Jalur kedua. Jalur utamanya Jadwalkan ujian, yang membuat sesi
                 beserta pesertanya sekaligus dari satu paket. Yang ini untuk
                 ruang campuran dan ujian susulan, yang pesertanya dipilih
                 sendiri. -->
            <form v-if="terbuka" class="kartu space-y-4" @submit.prevent="simpan">
                <h2 class="text-lg font-semibold">Sesi kosong</h2>

                <p class="text-sm text-slate-600">
                    Untuk ujian susulan dan ruang campuran, yang pesertanya dipilih sendiri.
                    Satu ruang boleh diisi beberapa kelas dengan paket berbeda.
                </p>

                <Isian
                    v-model="isian.nama"
                    label="Nama sesi"
                    :keterangan="'Contohnya ' + sebutUjian('UAS') + ' Ganjil Sesi 1 Ruang 3.'"
                    :kesalahan="isian.errors.nama"
                />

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
                        Buat lalu tempatkan peserta
                    </button>
                    <button type="button" class="tombol tombol-sekunder" @click="terbuka = false">Batal</button>
                </div>
            </form>

            <section>
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="judul-kelompok">Ujian terjadwal</h2>

                    <button v-if="! terbuka" type="button" class="tautan" @click="terbuka = true">
                        Buat sesi kosong
                    </button>
                </div>

                <Kosong v-if="daftar.length === 0" class="mt-3" judul="Belum ada ujian terjadwal" ikon="sesi">
                    Mulai dari Jadwalkan ujian, lalu pilih paket yang sudah dikunci.

                    <template #aksi>
                        <Link href="/operator/sesi/jadwalkan" class="tombol tombol-utama">Jadwalkan ujian</Link>
                    </template>
                </Kosong>

                <ul v-else class="daftar mt-3">
                    <li v-for="sesi in daftar" :key="sesi.id" class="p-4 sm:flex sm:items-center sm:gap-4">
                        <div class="min-w-0 grow">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-base font-semibold">{{ sesi.nama }}</p>
                                <Lencana :warna="LENCANA[sesi.status].warna">{{ LENCANA[sesi.status].kata }}</Lencana>
                            </div>
                            <p class="meta mt-1">
                                <span>{{ sesi.ruangan }}</span>
                                <span>{{ sesi.mulai }} sampai {{ sesi.selesai }}</span>
                                <span>{{ sesi.jumlah_peserta }} peserta</span>
                                <span>Pengawas {{ sesi.pengawas ?? 'belum ditentukan' }}</span>
                            </p>
                        </div>

                        <Link
                            :href="'/operator/sesi/' + sesi.id"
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
