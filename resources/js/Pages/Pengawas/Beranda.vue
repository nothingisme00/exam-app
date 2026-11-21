<script setup>
import { Link, router } from '@inertiajs/vue3'
import { onMounted, onUnmounted, ref } from 'vue'
import { KEADAAN } from '../../Komponen/BarisPeserta.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { muatUlang, segarBerkala } from '../../segar.js'
import { tanya } from '../../tanya.js'

// Operator melihat semua ruang hari ini beserta angka keadaannya. Guru dan
// pengawas hanya melihat sesi yang dia awasi.
const props = defineProps({
    sesi: { type: Array, required: true },
    bisaCari: { type: Boolean, required: true },
    hariIni: { type: String, required: true },
    // Siswa yang tidak dicentang pengawas di ruang yang belum ditutup. Ini
    // laporan pengawas, operator yang memutuskan boleh dari rumah atau tidak.
    tidakHadir: { type: Number, default: 0 },
    // Link pengawas bersama, tempat pengawas mengetik nama lalu memilih
    // ruangnya sendiri. Operator saja.
    linkBersama: { type: String, default: null },
    bisaBuatLink: { type: Boolean, default: false },
})

const kata = ref('')
const kotakLink = ref(null)
const tersalin = ref(false)

function buatLink() {
    router.post('/pengawas/link-bersama', {}, { preserveScroll: true })
}

async function gantiLink() {
    if (await tanya('Ganti link pengawas bersama? Link lama langsung tidak berlaku. Pengawas yang sudah memilih ruang tetap memegangnya.', { tombol: 'Ganti link', bahaya: true })) {
        buatLink()
    }
}

async function salin() {
    try {
        await navigator.clipboard.writeText(props.linkBersama)
        tersalin.value = true
        setTimeout(() => (tersalin.value = false), 2000)
    } catch {
        // Browser menolak clipboard di alamat http biasa. Isinya dipilih
        // supaya operator tinggal menekan salin sendiri.
        kotakLink.value?.select()
    }
}

function cari() {
    router.get('/pengawas/peserta', { cari: kata.value })
}

// Operator membuka dari kantor tanpa daftar hadir, misalnya pengawasnya belum
// datang. Hak operator sejak 9 Oktober 2026.
async function bukaLangsung(satu) {
    if (await tanya('Buka ' + satu.ruangan + ' tanpa daftar hadir? Semua ' + satu.jumlah_peserta + ' siswa dianggap hadir.', { tombol: 'Buka sesi' })) {
        router.post('/pengawas/sesi/' + satu.id + '/buka', {}, { preserveScroll: true })
    }
}

const LENCANA = {
    terjadwal: { warna: 'netral', kata: 'Belum dibuka' },
    berjalan: { warna: 'hijau', kata: 'Sedang berjalan' },
    // Jeda sejam sesudah jam selesai sebelum ruang ditutup sendiri.
    waktu_habis: { warna: 'kuning', kata: 'Waktu habis' },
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
let hentikan = null

onMounted(() => {
    if (props.bisaCari) {
        hentikan = segarBerkala(() => muatUlang(router, ['sesi', 'tidakHadir']))
    }
})

onUnmounted(() => hentikan?.())
</script>

<template>
    <Utama
        judul="Pengawasan"
        :keterangan="bisaCari ? 'Semua ruang hari ini · ' + hariIni : 'Sesi yang Anda awasi'"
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
                placeholder="Nama, username, atau NISN"
                aria-label="Cari nama, username, atau NISN"
            >
            <button type="submit" class="tombol tombol-sekunder shrink-0">Cari</button>
        </form>

        <p
            v-if="tidakHadir"
            class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
        >
            {{ tidakHadir }} siswa tidak hadir hari ini.
            <Link href="/pengawas/hari-ini?tidak-hadir=1" class="tombol tombol-sekunder tombol-kecil">Lihat</Link>
        </p>

        <section v-if="bisaBuatLink && sesi.length" class="kartu mb-4">
            <h2 class="text-base font-semibold">Link pengawas bersama</h2>

            <template v-if="linkBersama">
                <input
                    ref="kotakLink"
                    type="text"
                    readonly
                    class="isian mt-2"
                    aria-label="Link pengawas bersama"
                    :value="linkBersama"
                    @focus="$event.target.select()"
                >
                <div class="mt-3 flex flex-wrap gap-2">
                    <button type="button" class="tombol tombol-utama tombol-kecil" @click="salin">
                        {{ tersalin ? 'Tersalin' : 'Salin link' }}
                    </button>
                    <button type="button" class="tombol tombol-bahaya tombol-kecil" @click="gantiLink">Ganti link</button>
                </div>
            </template>

            <button v-else type="button" class="tombol tombol-sekunder tombol-kecil mt-2" @click="buatLink">
                Buat link
            </button>
        </section>

        <Kosong v-if="sesi.length === 0 && bisaCari" judul="Tidak ada ujian hari ini" ikon="pantau">
            <template #aksi>
                <Link href="/operator/sesi" class="tombol tombol-sekunder tombol-kecil">Lihat jadwal ujian</Link>
            </template>
        </Kosong>

        <Kosong v-else-if="sesi.length === 0" judul="Tidak ada sesi yang Anda awasi" ikon="pantau" />

        <ul v-else class="space-y-3">
            <li v-for="satu in sesi" :key="satu.id" class="kartu">
                <div class="sm:flex sm:items-center sm:gap-4">
                    <div class="min-w-0 grow">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-base font-semibold">{{ satu.nama }}</p>
                            <Lencana :warna="LENCANA[satu.waktu_habis ? 'waktu_habis' : satu.status].warna">{{ LENCANA[satu.waktu_habis ? 'waktu_habis' : satu.status].kata }}</Lencana>
                        </div>
                        <p class="mt-1 text-base text-slate-600">
                            <template v-if="satu.nomor_sesi">Sesi {{ satu.nomor_sesi }} ·</template>
                            {{ satu.ruangan }} · {{ satu.mulai }} sampai {{ satu.selesai }} ·
                            {{ satu.jumlah_peserta }} peserta
                        </p>
                        <p v-if="satu.token" class="mt-1 text-base">
                            Token <span class="font-semibold tabular-nums">{{ satu.token }}</span>
                        </p>
                        <p v-if="satu.pengawas" class="mt-1 text-base text-slate-600">Pengawas {{ satu.pengawas }}</p>
                        <p v-if="bisaCari && angka(satu.ringkasan).length" class="mt-1 text-base">
                            <template v-for="(isi, urut) in angka(satu.ringkasan)" :key="isi.nama">
                                <span v-if="urut > 0" class="text-slate-400"> · </span>
                                <span :class="isi.warna">{{ isi.jumlah }} {{ isi.kata }}</span>
                            </template>
                        </p>
                    </div>

                    <!-- Pengawas membuka lewat daftar hadir di papan pantau.
                         Operator juga boleh membuka langsung dari sini. -->
                    <div class="mt-3 flex flex-wrap gap-2 sm:mt-0 sm:shrink-0">
                        <!-- Buka sesi paling cepat 10 menit sebelum jam mulai,
                             keputusan pemilik produk 21 November 2026. Beranda
                             menyegar tiap 30 detik, jadi tombolnya hidup sendiri. -->
                        <template v-if="bisaCari && satu.status === 'terjadwal'">
                            <button
                                type="button"
                                class="tombol tombol-utama tombol-kecil"
                                :disabled="satu.belum_bisa_dibuka"
                                @click="bukaLangsung(satu)"
                            >
                                Buka sesi
                            </button>
                            <Link :href="'/pengawas/sesi/' + satu.id" class="tombol tombol-sekunder tombol-kecil">Daftar hadir</Link>
                            <p v-if="satu.belum_bisa_dibuka" class="w-full text-sm text-slate-600">Bisa dibuka mulai {{ satu.bisa_dibuka_pada }}</p>
                        </template>
                        <p v-else-if="satu.bisa_dibuka_mulai" class="text-base text-slate-600">
                            Bisa dibuka mulai {{ satu.bisa_dibuka_mulai }}
                        </p>
                        <Link
                            v-else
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
