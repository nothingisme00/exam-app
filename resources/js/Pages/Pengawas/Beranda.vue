<script setup>
import { Link, router } from '@inertiajs/vue3'
import { onMounted, onUnmounted, ref } from 'vue'
import { KEADAAN } from '../../Komponen/BarisPeserta.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

// Operator melihat semua ruang hari ini beserta angka keadaannya. Guru dan
// pengawas hanya melihat sesi yang dia awasi.
const props = defineProps({
    sesi: { type: Array, required: true },
    bisaCari: { type: Boolean, required: true },
    hariIni: { type: String, required: true },
})

const JEDA_SEGAR_DETIK = 30

const kata = ref('')

function cari() {
    router.get('/pengawas/peserta', { cari: kata.value })
}

const LENCANA = {
    terjadwal: { warna: 'netral', kata: 'Belum dibuka' },
    berjalan: { warna: 'hijau', kata: 'Sedang berjalan' },
    ditutup: { warna: 'biru', kata: 'Ditutup' },
}

const WARNA_ANGKA = {
    merah: 'font-semibold text-red-700',
    kuning: 'text-amber-800',
    hijau: 'text-emerald-700',
    biru: 'text-merek-800',
}

// Angka nol tidak ditulis. Urutannya mengikuti KEADAAN, jadi terputus
// selalu paling depan.
function angka(ringkasan) {
    return Object.entries(KEADAAN)
        .filter(([nama]) => ringkasan[nama] > 0)
        .map(([nama, kabar]) => ({ nama, jumlah: ringkasan[nama], kata: kabar.kata.toLowerCase(), warna: WARNA_ANGKA[kabar.warna] }))
}

// Sama dengan jeda papan pantau. Lewat muat ulang Inertia, bukan alamat API
// baru, karena alamat API dikunci tujuh.
let denyut = null

onMounted(() => {
    if (props.bisaCari) {
        denyut = setInterval(() => router.reload({ only: ['sesi'] }), JEDA_SEGAR_DETIK * 1000)
    }
})

onUnmounted(() => clearInterval(denyut))
</script>

<template>
    <Utama
        judul="Pengawasan"
        :keterangan="bisaCari ? 'Semua ruang hari ini · ' + hariIni : 'Sesi yang Anda awasi. Token terbit sesudah daftar hadir diisi.'"
        lebar="max-w-3xl"
    >
        <template v-if="bisaCari && sesi.length" #aksi>
            <Link href="/pengawas/hari-ini" class="tombol tombol-utama tombol-kecil">
                <Ikon nama="siswa" kelas="h-5 w-5" />
                Semua siswa hari ini
            </Link>
        </template>

        <!-- Siswa yang datang ke meja panitia langsung dicari di semua ruang. -->
        <form v-if="bisaCari" class="mb-4 flex gap-2" @submit.prevent="cari">
            <input
                v-model="kata"
                type="search"
                class="isian"
                placeholder="Cari siswa lewat nama, username, atau NISN"
                aria-label="Cari siswa lewat nama, username, atau NISN"
            >
            <button type="submit" class="tombol tombol-sekunder shrink-0">Cari</button>
        </form>

        <Kosong v-if="sesi.length === 0 && bisaCari" judul="Tidak ada ujian hari ini" ikon="pantau">
            <template #aksi>
                <Link href="/operator/sesi" class="tombol tombol-sekunder tombol-kecil">Lihat jadwal sesi</Link>
            </template>
        </Kosong>

        <Kosong v-else-if="sesi.length === 0" judul="Tidak ada sesi yang Anda awasi" ikon="pantau">
            Panitia yang menentukan siapa mengawas ruang mana.
        </Kosong>

        <ul v-else class="space-y-3">
            <li v-for="satu in sesi" :key="satu.id" class="kartu">
                <div class="sm:flex sm:items-center sm:gap-4">
                    <div class="min-w-0 grow">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-base font-semibold">{{ satu.nama }}</p>
                            <Lencana :warna="LENCANA[satu.status].warna">{{ LENCANA[satu.status].kata }}</Lencana>
                        </div>
                        <p class="mt-1 text-base text-slate-600">
                            {{ satu.ruangan }} · {{ satu.mulai }} sampai {{ satu.selesai }} ·
                            {{ satu.jumlah_peserta }} peserta
                        </p>
                        <p v-if="bisaCari && angka(satu.ringkasan).length" class="mt-1 text-base">
                            <template v-for="(isi, urut) in angka(satu.ringkasan)" :key="isi.nama">
                                <span v-if="urut > 0" class="text-slate-400"> · </span>
                                <span :class="isi.warna">{{ isi.jumlah }} {{ isi.kata }}</span>
                            </template>
                        </p>
                    </div>

                    <!-- Membuka sesi selalu lewat daftar hadir di papan pantau. -->
                    <div class="mt-3 flex flex-wrap gap-2 sm:mt-0 sm:shrink-0">
                        <Link
                            :href="'/pengawas/sesi/' + satu.id"
                            class="tombol tombol-kecil"
                            :class="satu.status === 'ditutup' ? 'tombol-sekunder' : 'tombol-utama'"
                        >
                            {{ satu.status === 'terjadwal' ? 'Buka sesi' : 'Papan pantau' }}
                        </Link>
                    </div>
                </div>
            </li>
        </ul>
    </Utama>
</template>
