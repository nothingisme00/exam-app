<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { KEADAAN } from '../../Komponen/BarisPeserta.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import LinkBersama from '../../Komponen/LinkBersama.vue'
import PilihUrutan from '../../Komponen/PilihUrutan.vue'
import PulihkanRuang from '../../Komponen/PulihkanRuang.vue'
import Utama from '../../Layouts/Utama.vue'
import { salinTeks } from '../../salin.js'
import { muatUlang, segarBerkala } from '../../segar.js'
import { tanya } from '../../tanya.js'
import { teksToken } from '../../token.js'
import { urutkanRuang } from '../../urutRuang.js'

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
    // Mode pengawas dimatikan operator di Pengaturan, 27 November 2026.
    pakaiPengawas: { type: Boolean, default: true },
})

const kata = ref('')

// Tanpa pengawas, token semua ruang dikirim operator ke grup WA guru.
const teksWa = computed(() => teksToken(props.sesi, props.hariIni))
const tersalin = ref(false)

async function salinToken() {
    if (await salinTeks(teksWa.value)) {
        tersalin.value = true
        setTimeout(() => (tersalin.value = false), 2000)
    }
}

function cari() {
    router.get('/pengawas/peserta', { cari: kata.value })
}

// Kotak Urutkan untuk operator, keputusan pemilik produk 30 November 2026.
// Bawaannya urutan server: jam lalu kelas terkecil. Perlu perhatian berarti
// siswa terputus dan terkunci dulu, lalu ruang yang belum ada pengawas.
const urut = ref('kelas')

const sesiTampil = computed(() => urutkanRuang(props.sesi, urut.value, (satu) => ({
    tingkat: satu.tingkat,
    keadaan: satu.waktu_habis ? 'waktu_habis' : satu.status,
    perhatian: [
        (satu.ringkasan.terputus ?? 0) + satu.terkunci,
        props.pakaiPengawas && ! satu.pengawas && satu.status !== 'ditutup' ? 1 : 0,
    ],
})))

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
    // Ditutup sebelum jam selesainya, biasanya tidak sengaja. Operator
    // memulihkannya lewat tombol di kartu ruang.
    ditutup_awal: { warna: 'kuning', kata: 'Ditutup lebih awal' },
}

function lencana(satu) {
    return LENCANA[satu.waktu_habis ? 'waktu_habis' : satu.ditutup_awal ? 'ditutup_awal' : satu.status]
}

// Ruang yang kartu Pulihkan ruangnya sedang terbuka.
const dipulihkan = ref(null)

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

        <!-- Kapan saja ada di halaman Jadwal ujian. Di sini hanya pada hari
             ujian, supaya pagi itu operator tidak perlu pindah halaman. -->
        <LinkBersama v-if="bisaBuatLink && sesi.length && pakaiPengawas" :link="linkBersama" class="mb-4" />

        <!-- Tanpa pengawas tidak ada link. Token yang sudah terbit disalin
             sekaligus untuk grup WA guru, keputusan pemilik produk 27
             November 2026. Tombolnya baru muncul begitu ada token. -->
        <div
            v-if="bisaCari && ! pakaiPengawas"
            class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-2 rounded-xl border border-merek-200 bg-merek-50 px-4 py-3"
        >
            <p class="min-w-0 grow basis-48 text-base text-merek-800">Mode pengawas mati. Ruang terbuka sendiri 10 menit sebelum mulai.</p>
            <button v-if="teksWa" type="button" class="tombol tombol-utama tombol-kecil" @click="salinToken">
                <Ikon nama="salin" kelas="h-5 w-5" />
                {{ tersalin ? 'Tersalin' : 'Salin semua token' }}
            </button>
            <Link href="/operator/pengaturan#pengawas" class="tombol tombol-sekunder tombol-kecil">Ubah</Link>
        </div>

        <Kosong v-if="sesi.length === 0 && bisaCari" judul="Tidak ada ujian hari ini" ikon="pantau">
            <template #aksi>
                <Link href="/operator/sesi" class="tombol tombol-sekunder tombol-kecil">Lihat jadwal ujian</Link>
            </template>
        </Kosong>

        <Kosong
            v-else-if="sesi.length === 0"
            :judul="pakaiPengawas ? 'Tidak ada sesi yang Anda awasi' : 'Ujian di sekolah ini berjalan tanpa pengawas'"
            ikon="pantau"
        />

        <PilihUrutan v-if="bisaCari && sesi.length > 1" v-model="urut" class="mb-3 justify-end" />

        <ul v-if="sesi.length" class="space-y-3">
            <li v-for="satu in sesiTampil" :key="satu.id" class="kartu">
                <div class="sm:flex sm:items-center sm:gap-4">
                    <div class="min-w-0 grow">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-base font-semibold">{{ satu.nama }}</p>
                            <Lencana :warna="lencana(satu).warna">{{ lencana(satu).kata }}</Lencana>
                        </div>
                        <p class="mt-1 text-base text-slate-600">
                            {{ satu.ruangan }} · {{ satu.mulai }} - {{ satu.selesai }} ·
                            {{ satu.jumlah_peserta }} peserta
                        </p>
                        <p v-if="satu.token" class="mt-1 text-base">
                            Token <span class="font-semibold tabular-nums">{{ satu.token }}</span>
                        </p>
                        <p v-if="satu.pengawas && pakaiPengawas" class="mt-1 text-base text-slate-600">Pengawas {{ satu.pengawas }}</p>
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
                        <!-- Tanpa pengawas, ruang terbuka sendiri dan beranda
                             yang menyegar tiap 30 detik ikut membukanya. -->
                        <template v-if="satu.terbuka_sendiri">
                            <p class="w-full text-base text-slate-600 sm:w-auto sm:self-center">Terbuka sendiri pukul {{ satu.bisa_dibuka_pada }}</p>
                            <Link :href="'/pengawas/sesi/' + satu.id" class="tombol tombol-sekunder tombol-kecil">Papan pantau</Link>
                        </template>
                        <!-- Buka sesi paling cepat 10 menit sebelum jam mulai,
                             keputusan pemilik produk 21 November 2026. Beranda
                             menyegar tiap 30 detik, jadi tombolnya hidup sendiri. -->
                        <template v-else-if="bisaCari && satu.status === 'terjadwal'">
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
                            <span class="whitespace-nowrap">Daftar hadir mulai {{ satu.bisa_dibuka_mulai }}&nbsp;·</span> <span class="whitespace-nowrap">Token mulai {{ satu.bisa_dibuka_pada }}</span>
                        </p>
                        <!-- Bagi guru dan pengawas tombol ini hanya membuka papan
                             pantau, jadi tidak bertulisan Buka sesi seperti
                             tombol operator di atas. 1 Desember 2026. -->
                        <Link
                            v-else
                            :href="'/pengawas/sesi/' + satu.id"
                            class="tombol tombol-kecil"
                            :class="satu.status === 'ditutup' ? 'tombol-sekunder' : 'tombol-utama'"
                        >
                            Papan pantau
                        </Link>
                        <!-- Ruang yang salah dipegang atau tidak sengaja
                             ditutup pengawas, keputusan pemilik produk 30
                             November 2026. -->
                        <button
                            v-if="satu.pulihkan"
                            type="button"
                            class="tombol tombol-kecil"
                            :class="satu.ditutup_awal ? 'tombol-utama' : 'tombol-sekunder'"
                            @click="dipulihkan = satu"
                        >
                            {{ satu.pulihkan === 'lepas' ? 'Lepas pengawas' : 'Pulihkan ruang' }}
                        </button>
                    </div>
                </div>
            </li>
        </ul>

        <PulihkanRuang
            v-if="dipulihkan"
            :sesi="dipulihkan"
            :mode="dipulihkan.pulihkan"
            :pengawas="dipulihkan.pengawas"
            :sudah-mulai="dipulihkan.sudah_mulai"
            @tutup="dipulihkan = null"
        />
    </Utama>
</template>
