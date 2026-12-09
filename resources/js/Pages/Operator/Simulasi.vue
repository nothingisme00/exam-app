<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, onUnmounted, ref, watch } from 'vue'
import Centang from '../../Komponen/Centang.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import PilihUrutan from '../../Komponen/PilihUrutan.vue'
import PulihkanRuang from '../../Komponen/PulihkanRuang.vue'
import Utama from '../../Layouts/Utama.vue'
import { salinTeks } from '../../salin.js'
import { muatUlang, segarBerkala } from '../../segar.js'
import { tanya } from '../../tanya.js'
import { urutkanRuang } from '../../urutRuang.js'
import TulisanTetap from '../../Komponen/TulisanTetap.vue'

// Gladi bersih operator, guru, pengawas, dan siswa di sekolah latihan
// tersendiri, keputusan pemilik produk 18 November 2026. Isinya dibuat
// SimulasiSekolah. Menu sendiri di Data induk sejak 22 November 2026, dulu
// satu kartu di tengah halaman Pengaturan. Sejak 22 November 2026 siswanya
// disalin dari kelas asli yang dicentang, dengan akun khusus latihan. Satu
// kelas satu ruang.
//
// Empat tab sejak 28 November 2026, pilihan pemilik produk, menggantikan satu
// halaman bergulir: Gladi berisi ringkasan dan angka tiap ruang yang menyegar
// sendiri, Laporan sesudah gladi, Akun dan link, lalu Atur ulang.
const props = defineProps({
    latihan: { type: Object, default: null },
    laporan: { type: Object, default: null },
    pilihanKelas: { type: Array, default: () => [] },
    paling: { type: Number, required: true },
})

const TAB = [
    { nilai: 'gladi', kata: 'Gladi' },
    { nilai: 'laporan', kata: 'Laporan' },
    { nilai: 'akun', kata: 'Akun dan link' },
    { nilai: 'atur', kata: 'Atur ulang' },
]
const tab = ref('gladi')
const memuatLaporan = ref(false)

// Laporan dibaca ulang tiap tabnya dibuka, supaya isinya mengikuti gladi
// yang sedang berjalan.
function bukaTab(nilai) {
    tab.value = nilai

    if (nilai === 'laporan') {
        memuatLaporan.value = true
        router.reload({ only: ['laporan'], onFinish: () => (memuatLaporan.value = false) })
    }
}

// Warnanya sama dengan kartu siswa di papan pantau.
const ANGKA = [
    ['terputus', 'terputus', 'merah'],
    ['terkunci', 'terkunci', 'merah'],
    ['mengerjakan', 'mengerjakan', 'hijau'],
    ['belum_masuk', 'belum masuk', 'kuning'],
    ['selesai', 'selesai', 'biru'],
]

// Menyegar tiap 30 detik selama tab Gladi terbuka dan masih ada ruang yang
// belum ditutup, dengan cara yang sama dengan beranda Pengawasan.
let hentikan = null

function aturSegar() {
    const perlu = props.latihan && tab.value === 'gladi' && semuaRuang.value.some((ruang) => ruang.keadaan !== 'Sudah ditutup')

    if (perlu && ! hentikan) {
        hentikan = segarBerkala(() => muatUlang(router, ['latihan']))
    } else if (! perlu && hentikan) {
        hentikan()
        hentikan = null
    }
}

onUnmounted(() => hentikan?.())

// Dirangkai dari angka, bukan toISOString, karena UTC menggeser jam di WIB.
function sekarang() {
    const d = new Date()
    const dua = (n) => String(n).padStart(2, '0')

    return d.getFullYear() + '-' + dua(d.getMonth() + 1) + '-' + dua(d.getDate()) + 'T' + dua(d.getHours()) + ':' + dua(d.getMinutes())
}

// Jam selesai simulasi, keputusan pemilik produk 30 November 2026. Dihitung
// dari angka jam di tulisan isian, sama alasannya dengan sekarang().
const menitDari = (jam) => Number(jam.slice(0, 2)) * 60 + Number(jam.slice(3, 5))

function jamSesudah(mulai, menit) {
    const total = (((menitDari(mulai.slice(11, 16)) + menit) % 1440) + 1440) % 1440
    const dua = (n) => String(n).padStart(2, '0')

    return dua(Math.floor(total / 60)) + ':' + dua(total % 60)
}

// Jam selesai terisi sendiri dari jam mulai dan durasi. Sesudah operator
// mengubahnya, jaraknya dari jam mulai yang diingat di lama, jadi menggeser
// jam mulai ikut menggeser jam selesai.
function ikutiJamSelesai(isian, lama) {
    watch(() => [isian.jadwal_mulai, isian.durasi_menit, lama.value], () => {
        if (isian.jadwal_mulai) {
            isian.jam_selesai = jamSesudah(isian.jadwal_mulai, lama.value ?? (Number(isian.durasi_menit) || 0))
        }
    }, { immediate: true })
}

// Dipanggil template, yang membaca ref sebagai nilainya, jadi hasilnya ditulis
// ke lamaBuat atau lamaUlang di sana.
const jarakDariMulai = (isian, jam, lama) => (jam && isian.jadwal_mulai
    ? menitDari(jam) - menitDari(isian.jadwal_mulai.slice(11, 16))
    : lama)

const buat = useForm({ kelas_ids: [], durasi_menit: '15', jadwal_mulai: sekarang(), jam_selesai: '' })
const lamaBuat = ref(null)
ikutiJamSelesai(buat, lamaBuat)

const jumlahSiswa = computed(() => props.pilihanKelas
    .filter((kelas) => buat.kelas_ids.includes(kelas.id))
    .reduce((jumlah, kelas) => jumlah + kelas.jumlah_siswa, 0))
const kelewatan = computed(() => jumlahSiswa.value > props.paling)
const semuaDipilih = computed(() => buat.kelas_ids.length === props.pilihanKelas.length)

// Server menolak di kelas_ids atau kelas_ids.0 dan seterusnya.
const galatKelas = computed(() => Object.entries(buat.errors)
    .filter(([kunci]) => kunci.startsWith('kelas_ids'))
    .map(([, pesan]) => pesan))

function pilihKelas(id, nyala) {
    buat.kelas_ids = nyala ? [...buat.kelas_ids, id] : buat.kelas_ids.filter((lain) => lain !== id)
}

// Kelas dikelompokkan per jenjang, permintaan pemilik produk 28 November 2026,
// karena urut abjad mencampur X, XI, dan XII. Angka dibaca sebagai angka, jadi
// X TLM 9 sebelum X TLM 10. Kelas tanpa jenjang di Lainnya paling akhir.
const kelompokKelas = computed(() => {
    const jenjang = new Map()

    for (const kelas of props.pilihanKelas) {
        const kunci = kelas.tingkat ?? null

        if (! jenjang.has(kunci)) {
            jenjang.set(kunci, { kunci, nama: kelas.jenjang ?? 'Lainnya', kelas: [] })
        }

        jenjang.get(kunci).kelas.push(kelas)
    }

    return [...jenjang.values()]
        .sort((a, b) => (a.kunci ?? 99) - (b.kunci ?? 99))
        .map((satu) => ({
            ...satu,
            kelas: [...satu.kelas].sort((a, b) => a.nama.localeCompare(b.nama, 'id', { numeric: true, sensitivity: 'base' })),
            siswa: satu.kelas.reduce((jumlah, kelas) => jumlah + kelas.jumlah_siswa, 0),
        }))
})

const jenjangPenuh = (satu) => satu.kelas.every((kelas) => buat.kelas_ids.includes(kelas.id))

function alihJenjang(satu) {
    const id = satu.kelas.map((kelas) => kelas.id)

    buat.kelas_ids = jenjangPenuh(satu)
        ? buat.kelas_ids.filter((lain) => ! id.includes(lain))
        : [...new Set([...buat.kelas_ids, ...id])]
}
const ulang = useForm({ durasi_menit: String(props.latihan?.durasi ?? 15), jadwal_mulai: sekarang(), jam_selesai: '' })
const lamaUlang = ref(null)
const tersalin = ref('')

// Sesudah Buat simulasi halamannya tidak dipasang ulang, jadi isian Ulangi
// ikut durasi dan jam selesai yang baru dari sini. Lama yang sama dengan
// durasi berarti jam selesai ikut durasi.
watch(() => [props.latihan?.durasi, props.latihan?.lama], ([durasi, lama]) => {
    if (durasi) {
        ulang.durasi_menit = String(durasi)
    }
    lamaUlang.value = lama > durasi ? lama : null
}, { immediate: true })
ikutiJamSelesai(ulang, lamaUlang)

// Warna lencana sama dengan beranda Pengawasan.
const WARNA = { 'Sedang berjalan': 'hijau', 'Waktu habis': 'kuning', 'Sudah ditutup': 'biru' }

// Kotak Urutkan, satu pilihan untuk tab Gladi dan Laporan, keputusan pemilik
// produk 30 November 2026. Isi tiap jam yang diurutkan, jamnya tetap.
const KEADAAN_RUANG = { 'Sedang berjalan': 'berjalan', 'Waktu habis': 'waktu_habis', 'Belum dibuka': 'terjadwal', 'Sudah ditutup': 'ditutup' }
const urut = ref('kelas')

// Ruang yang kartu Pulihkan ruangnya sedang terbuka.
const dipulihkan = ref(null)

// Gladi: siswa terputus dan terkunci dulu, lalu ruang yang belum ada pengawas.
const kunciGladi = (ruang) => ({
    tingkat: ruang.tingkat,
    keadaan: KEADAAN_RUANG[ruang.keadaan],
    perhatian: [
        (ruang.angka?.terputus ?? 0) + (ruang.angka?.terkunci ?? 0),
        props.latihan?.pakai_pengawas && ! ruang.pengawas && ruang.keadaan !== 'Sudah ditutup' ? 1 : 0,
    ],
})

// Laporan: siswa ruang itu yang ada di daftar perlu diperhatikan.
const kunciLaporan = (ruang) => ({ tingkat: ruang.tingkat, keadaan: KEADAAN_RUANG[ruang.keadaan], perhatian: [ruang.perhatian] })

const semuaRuang = computed(() => props.latihan?.sesi.flatMap((sesi) => sesi.ruang) ?? [])

watch([tab, semuaRuang], aturSegar, { immediate: true })

const keadaan = computed(() => {
    if (semuaRuang.value.some((ruang) => ['Sedang berjalan', 'Waktu habis'].includes(ruang.keadaan))) {
        return 'Sedang berjalan'
    }

    return semuaRuang.value.length && semuaRuang.value.every((ruang) => ruang.keadaan === 'Sudah ditutup')
        ? 'Sudah selesai'
        : 'Belum dibuka'
})

// "Minggu, 22 November 2026" dari server jadi ["Minggu", "22 November 2026"].
const hariTanggal = computed(() => (props.latihan?.sesi[0]?.hari ?? 'Hari, -').split(', '))

const akun = computed(() => [
    ['Operator', props.latihan?.operator],
    ['Guru Latihan', props.latihan?.guru],
].filter(([, orang]) => orang))

function simpan() {
    buat.post('/operator/simulasi', { preserveScroll: true })
}

async function ulangi() {
    if (await tanya('Jawaban siswa latihan dan soal buatan guru latihan akan hilang. Akunnya tetap. Ulangi?', { tombol: 'Ulangi' })) {
        ulang.post('/operator/simulasi/ulangi', { preserveScroll: true, onSuccess: () => (tab.value = 'gladi') })
    }
}

async function hapus() {
    if (await tanya('Hapus simulasi beserta semua akun latihannya?', { tombol: 'Hapus', bahaya: true })) {
        router.delete('/operator/simulasi', { preserveScroll: true })
    }
}

// Link per ruang tidak ditulis di layar sejak 22 November 2026, jadi salin
// wajib jalan juga di alamat http biasa, tempat browser menolak clipboard.
async function salin(kunci, isi) {
    if (await salinTeks(isi)) {
        tersalin.value = kunci
        setTimeout(() => (tersalin.value = ''), 2000)
    }
}

// Satu baris per ruang, satu tombol Salin per sesi, keputusan pemilik
// produk 22 November 2026. Disusun dari latihan.sesi, digabung lewat nama
// ruang. Ruang yang tidak dipakai di satu sesi tetap punya tempat kosong.
const barisRuang = computed(() => {
    const peta = new Map()

    for (const [urut, sesi] of (props.latihan?.sesi ?? []).entries()) {
        for (const ruang of sesi.ruang) {
            if (! peta.has(ruang.nama)) {
                peta.set(ruang.nama, { nama: ruang.nama, sesi: [] })
            }
            peta.get(ruang.nama).sesi[urut] = ruang
        }
    }

    return [...peta.values()]
})

// Daftar rapi untuk ditempel ke grup WA pengawas.
const semuaLink = computed(() => {
    const baris = ['Link pengawas simulasi']

    if (props.latihan?.link_bersama) {
        baris.push('Bersama (pilih ruang sendiri): ' + props.latihan.link_bersama)
    }

    for (const sesi of props.latihan?.sesi ?? []) {
        baris.push('', 'Pukul ' + sesi.jam)
        for (const ruang of sesi.ruang.filter((satu) => satu.link)) {
            baris.push(ruang.nama + ': ' + ruang.link)
        }
    }

    return baris.join('\n')
})

const kelasKartu = ref(props.latihan?.kelas[0]?.id ?? null)
watch(() => props.latihan?.kelas, (kelas) => {
    if (kelas?.length && ! kelas.some((satu) => satu.id === kelasKartu.value)) {
        kelasKartu.value = kelas[0].id
    }
})
</script>

<template>
    <Utama atas-judul="Pengaturan" judul="Simulasi">
        <template v-if="latihan" #status>
            <span class="pil">{{ keadaan }}</span>
        </template>

        <Kosong v-if="! latihan && ! pilihanKelas.length" judul="Belum ada siswa" ikon="siswa">
            <template #aksi>
                <Link href="/operator/siswa" class="tombol tombol-utama">Buka Siswa</Link>
            </template>
        </Kosong>

        <form v-else-if="! latihan" class="kartu space-y-5" @submit.prevent="simpan">
            <h2 class="judul-kelompok">Buat simulasi</h2>

            <div role="group" aria-labelledby="judul-kelas-simulasi">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p id="judul-kelas-simulasi" class="text-base font-medium">Kelas</p>
                    <button
                        v-if="pilihanKelas.length > 1"
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        @click="buat.kelas_ids = semuaDipilih ? [] : pilihanKelas.map((kelas) => kelas.id)"
                    >
                        {{ semuaDipilih ? 'Hapus semua centang' : 'Centang semua' }}
                    </button>
                </div>

                <div class="mt-2 space-y-4">
                    <div v-for="satu in kelompokKelas" :key="satu.kunci ?? 'lain'" role="group" :aria-label="kelompokKelas.length > 1 ? satu.nama : undefined">
                        <div v-if="kelompokKelas.length > 1" class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <p class="text-base">
                                <span class="font-semibold">{{ satu.nama }}</span>
                                <span class="text-slate-600"> · <span class="whitespace-nowrap">{{ satu.kelas.length }} kelas</span> · <span class="whitespace-nowrap tabular-nums">{{ satu.siswa }} siswa</span></span>
                            </p>
                            <button v-if="satu.kelas.length > 1" type="button" class="tombol tombol-sekunder tombol-kecil" @click="alihJenjang(satu)">
                                {{ jenjangPenuh(satu) ? 'Hapus centang' : 'Centang ' + satu.nama }}
                            </button>
                        </div>

                        <div class="grid gap-2 sm:grid-cols-2">
                            <Centang
                                v-for="kelas in satu.kelas"
                                :key="kelas.id"
                                class="w-full"
                                :model-value="buat.kelas_ids.includes(kelas.id)"
                                @update:model-value="pilihKelas(kelas.id, $event)"
                            >
                                <span class="flex items-center justify-between gap-3">
                                    <span class="min-w-0 font-medium wrap-break-word">{{ kelas.nama }}</span>
                                    <span class="shrink-0 text-sm font-normal text-slate-600 tabular-nums">{{ kelas.jumlah_siswa }} siswa</span>
                                </span>
                            </Centang>
                        </div>
                    </div>
                </div>

                <p class="mt-3 text-base tabular-nums" :class="{ 'text-red-700': kelewatan }">
                    <span class="font-semibold">{{ jumlahSiswa }} siswa</span>
                    <span :class="kelewatan ? '' : 'text-slate-600'"> di {{ buat.kelas_ids.length }} ruang</span>
                    <span v-if="kelewatan"> · paling banyak {{ paling }}</span>
                </p>
                <p v-for="pesan in galatKelas" :key="pesan" class="mt-1 text-base text-red-700">{{ pesan }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-[1fr_1.5fr_1fr]">
                <Isian v-slot="{ id, salah }" v-model="buat.durasi_menit" label="Durasi (menit)" :kesalahan="buat.errors.durasi_menit">
                    <input
                        :id="id"
                        v-model="buat.durasi_menit"
                        type="text"
                        inputmode="numeric"
                        maxlength="3"
                        placeholder="5 sampai 120"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                    >
                </Isian>

                <Isian v-slot="{ id, salah }" v-model="buat.jadwal_mulai" label="Jam mulai" :kesalahan="buat.errors.jadwal_mulai">
                    <input
                        :id="id"
                        v-model="buat.jadwal_mulai"
                        type="datetime-local"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                    >
                </Isian>

                <Isian v-slot="{ id, salah }" v-model="buat.jam_selesai" label="Jam selesai" :kesalahan="buat.errors.jam_selesai">
                    <input
                        :id="id"
                        v-model="buat.jam_selesai"
                        type="time"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                        @change="lamaBuat = jarakDariMulai(buat, $event.target.value, lamaBuat)"
                    >
                </Isian>
            </div>

            <button
                type="submit"
                class="tombol tombol-utama"
                :disabled="buat.processing || ! buat.kelas_ids.length || kelewatan"
            >
                {{ buat.processing ? 'Menyiapkan akun latihan' : 'Buat simulasi' }}
            </button>
        </form>

        <div v-else class="bagian">
            <!-- Kotak bersambung pola Rekap nilai mulai 640 piksel. Di HP
                 dua kali dua, karena empat tulisan tidak muat sebaris di
                 360 piksel. -->
            <div class="grid grid-cols-2 gap-2 sm:flex sm:gap-0" role="group" aria-label="Tampilan">
                <button
                    v-for="satu in TAB"
                    :key="satu.nilai"
                    type="button"
                    class="tombol tombol-kecil px-3 sm:min-w-36 sm:rounded-none sm:first:rounded-l-tombol sm:last:rounded-r-tombol sm:not-first:-ml-px"
                    :class="tab === satu.nilai ? 'tombol-utama border border-merek-700' : 'tombol-sekunder'"
                    :aria-pressed="tab === satu.nilai"
                    @click="bukaTab(satu.nilai)"
                >
                    {{ satu.kata }}
                </button>
            </div>

            <template v-if="tab === 'gladi'">
                <section>
                    <h2 class="judul-kelompok">Ringkasan</h2>
                    <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-[1fr_1fr_1fr_2fr]">
                        <div class="kartu p-4">
                            <dt class="text-sm text-slate-600">Siswa</dt>
                            <dd class="mt-1 text-xl font-semibold">{{ latihan.jumlah_siswa }}</dd>
                        </div>
                        <div class="kartu p-4">
                            <dt class="text-sm text-slate-600">Ruang</dt>
                            <dd class="mt-1 text-xl font-semibold">{{ latihan.sesi[0]?.ruang.length ?? 0 }}</dd>
                        </div>
                        <div class="kartu p-4">
                            <dt class="text-sm text-slate-600">Durasi</dt>
                            <dd class="mt-1 text-xl font-semibold">{{ latihan.durasi }} menit</dd>
                        </div>
                        <!-- Nama hari di label supaya tanggalnya muat sebaris
                             dan keempat kotak sama tinggi. Di HP dua kali dua,
                             dengan tanggal lebih kecil. -->
                        <div class="kartu p-4">
                            <dt class="text-sm text-slate-600">{{ hariTanggal[0] }}</dt>
                            <dd class="mt-1 text-base font-semibold sm:text-xl">{{ hariTanggal[1] }}</dd>
                        </div>
                    </dl>
                </section>

                <!-- Pantau gladi, keputusan pemilik produk 28 November 2026.
                     Angkanya dihitung server lewat pintu yang sama dengan papan
                     pantau, dan ruang yang belum dibuka cukup jumlah siswanya. -->
                <PilihUrutan v-if="semuaRuang.length > 1" v-model="urut" class="justify-end" />

                <section v-for="sesi in latihan.sesi" :key="sesi.nomor + sesi.jam">
                    <h2 class="judul-kelompok">Pukul {{ sesi.jam }}</h2>
                    <ul class="daftar mt-3">
                        <li v-for="ruang in urutkanRuang(sesi.ruang, urut, kunciGladi)" :key="ruang.id" class="px-4 py-3">
                            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                <p class="min-w-0 text-base font-medium wrap-break-word">{{ ruang.nama }}</p>
                                <Lencana v-if="ruang.ditutup_awal" warna="kuning">Ditutup lebih awal</Lencana>
                                <Lencana v-else :warna="WARNA[ruang.keadaan] ?? 'netral'">{{ ruang.keadaan }}</Lencana>
                            </div>
                            <p class="mt-0.5 text-sm text-slate-600">
                                <span class="whitespace-nowrap">{{ ruang.siswa }} siswa</span>
                                <template v-if="latihan.pakai_pengawas">
                                    <span class="whitespace-nowrap">&nbsp;· {{ ruang.pengawas ? 'Pengawas ' + ruang.pengawas : 'Belum ada pengawas' }}</span>
                                </template>
                            </p>
                            <!-- Hanya angka yang tidak nol, supaya 19 ruang tetap
                                 ringkas. Yang perlu ditolong paling depan dan merah. -->
                            <ul v-if="ruang.angka" class="mt-2 flex flex-wrap gap-1.5">
                                <li v-for="[kunci, kata, warna] in ANGKA.filter(([kunci]) => ruang.angka[kunci] > 0)" :key="kunci">
                                    <Lencana :warna="warna"><span class="tabular-nums">{{ ruang.angka[kunci] }}</span>&nbsp;{{ kata }}</Lencana>
                                </li>
                            </ul>
                            <!-- Ruang yang salah dipegang atau tidak sengaja
                                 ditutup pengawas latihan, sama dengan beranda
                                 Pengawasan. 30 November 2026. -->
                            <button
                                v-if="ruang.pulihkan"
                                type="button"
                                class="tombol tombol-kecil mt-2"
                                :class="ruang.ditutup_awal ? 'tombol-utama' : 'tombol-sekunder'"
                                @click="dipulihkan = ruang"
                            >
                                {{ ruang.pulihkan === 'lepas' ? 'Lepas pengawas' : 'Pulihkan ruang' }}
                            </button>
                        </li>
                    </ul>
                </section>
            </template>

            <!-- Laporan gladi, dibaca saat tab dibuka. Isinya hanya yang sudah
                 tercatat server, untuk dibereskan sebelum ujian sungguhan. -->
            <template v-else-if="tab === 'laporan'">
                <p v-if="! laporan" class="kartu p-4 text-base text-slate-600">
                    {{ memuatLaporan ? 'Memuat laporan' : 'Laporan belum terbaca. Buka tab ini lagi.' }}
                </p>

                <template v-else>
                    <section>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="judul-kelompok">Ringkasan gladi</h2>
                            <a href="/operator/simulasi/laporan" target="_blank" class="tombol tombol-sekunder tombol-kecil">Cetak laporan</a>
                        </div>
                        <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-5">
                            <div v-for="[kunci, kata] in [['siswa', 'Siswa'], ['tidak_masuk', 'Tidak masuk'], ['terputus', 'Sempat terputus'], ['keluar', 'Keluar halaman'], ['pindah_hp', 'Pindah HP']]" :key="kunci" class="kartu p-4">
                                <dt class="text-sm text-slate-600">{{ kata }}</dt>
                                <dd class="mt-1 text-xl font-semibold tabular-nums">{{ laporan.jumlah[kunci] }}</dd>
                            </div>
                        </dl>
                    </section>

                    <Kosong v-if="! laporan.sesi.length" judul="Belum ada ruang yang dibuka" ikon="simulasi" />

                    <PilihUrutan v-if="laporan.sesi.flatMap((sesi) => sesi.ruang).length > 1" v-model="urut" class="justify-end" />

                    <section v-for="sesi in laporan.sesi" :key="sesi.nomor + sesi.jam">
                        <h2 class="judul-kelompok">Pukul {{ sesi.jam }}</h2>
                        <div class="wadah-tabel mt-3">
                            <table class="tabel-hp w-full text-left text-base">
                                <thead class="kepala-tabel">
                                    <tr>
                                        <th class="px-4 py-2">Ruang</th>
                                        <th class="px-4 py-2 text-right">Siswa</th>
                                        <th class="px-4 py-2 text-right">Masuk</th>
                                        <th class="px-4 py-2 text-right">Tidak masuk</th>
                                        <th class="px-4 py-2 text-right">Selesai</th>
                                        <th class="px-4 py-2 text-right">Rata rata</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="ruang in urutkanRuang(sesi.ruang, urut, kunciLaporan)" :key="ruang.id" class="border-t border-slate-200">
                                        <td class="px-4 py-2 font-medium" data-label="Ruang">{{ ruang.ruang }}</td>
                                        <td class="px-4 py-2 text-right tabular-nums" data-label="Siswa">{{ ruang.siswa }}</td>
                                        <td class="px-4 py-2 text-right tabular-nums" data-label="Masuk">{{ ruang.masuk }}</td>
                                        <td class="px-4 py-2 text-right tabular-nums" data-label="Tidak masuk">{{ ruang.tidak_masuk }}</td>
                                        <td class="px-4 py-2 text-right tabular-nums" data-label="Selesai">{{ ruang.selesai }}</td>
                                        <td class="px-4 py-2 text-right tabular-nums" data-label="Rata rata">
                                            {{ ruang.menunggu_koreksi ? 'Menunggu koreksi' : (ruang.rata_rata ?? '-') }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section v-if="laporan.sesi.length">
                        <h2 class="judul-kelompok">Perlu diperhatikan · {{ laporan.perhatian.length }}</h2>
                        <p v-if="! laporan.perhatian.length" class="kartu mt-3 p-4 text-base text-slate-600">Tidak ada.</p>
                        <ul v-else class="daftar mt-3">
                            <li v-for="baris in laporan.perhatian" :key="baris.id" class="px-4 py-3">
                                <p class="text-base font-medium">{{ baris.nama }}</p>
                                <p class="text-sm text-slate-600">
                                    <span v-if="baris.kelas" class="whitespace-nowrap">{{ baris.kelas }}&nbsp;·&nbsp;</span>
                                    <span class="whitespace-nowrap">Pukul {{ baris.pukul }} · {{ baris.ruang }}</span>
                                </p>
                                <ul class="mt-1 flex flex-wrap gap-1.5">
                                    <li v-for="catatan in baris.catatan" :key="catatan">
                                        <Lencana :warna="catatan === 'Tidak masuk' ? 'merah' : 'kuning'">{{ catatan }}</Lencana>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </section>
                </template>
            </template>

            <template v-else-if="tab === 'akun'">
                <section>
                    <h2 class="judul-kelompok">Akun latihan</h2>
                    <ul class="daftar mt-3">
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                            <div class="min-w-0 grow">
                                <p class="text-sm text-slate-600">Alamat masuk</p>
                                <p class="text-base font-medium break-all">{{ latihan.alamat }}</p>
                            </div>
                            <button type="button" class="tombol tombol-sekunder tombol-kecil shrink-0" @click="salin('alamat', latihan.alamat)">
                                <TulisanTetap :tulisan="['Salin', 'Tersalin']" :tampil="tersalin === 'alamat' ? 'Tersalin' : 'Salin'" />
                            </button>
                        </li>

                        <li v-for="[judul, orang] in akun" :key="judul" class="px-4 py-3">
                            <p class="text-sm text-slate-600">{{ judul }}</p>
                            <div class="mt-1 flex flex-wrap gap-x-6 gap-y-1 text-base">
                                <p><span class="text-slate-600">Username</span> <span class="font-mono font-medium">{{ orang.username }}</span></p>
                                <p v-if="orang.kata_sandi"><span class="text-slate-600">Kata sandi</span> <span class="font-mono font-medium">{{ orang.kata_sandi }}</span></p>
                                <p v-else class="text-slate-600">Kata sandi sudah diganti sendiri</p>
                            </div>
                        </li>

                        <!-- Tiap guru sekolah dapat akun latihan sendiri, dan kelas
                             yang lembar jawabannya ia koreksi tertulis di tabel
                             cetaknya. 28 November 2026. -->
                        <li v-if="latihan.jumlah_guru > 1" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                            <div class="min-w-0 grow">
                                <p class="text-sm text-slate-600">Guru sekolah</p>
                                <p class="mt-1 text-base">{{ latihan.jumlah_guru - 1 }} akun</p>
                            </div>
                            <a href="/operator/simulasi/akun-guru" target="_blank" class="tombol tombol-sekunder tombol-kecil shrink-0">Cetak akun guru</a>
                        </li>

                        <!-- Satu kotak pilihan kelas dan Cetak semua kartu, bukan
                             satu tombol per kelas, keputusan pemilik produk 22
                             November 2026. 19 kelas dulu jadi 19 tombol. -->
                        <li class="px-4 py-3">
                            <p class="text-sm text-slate-600">Siswa</p>
                            <p class="mt-1 text-base">{{ latihan.jumlah_siswa }} orang di {{ latihan.kelas.length }} kelas</p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <template v-if="latihan.kelas.length > 1">
                                    <label for="kelas-kartu" class="sr-only">Kelas</label>
                                    <select id="kelas-kartu" v-model="kelasKartu" class="isian w-auto min-w-44">
                                        <option v-for="kelas in latihan.kelas" :key="kelas.id" :value="kelas.id">{{ kelas.nama }}</option>
                                    </select>
                                </template>
                                <a
                                    :href="'/operator/simulasi/kartu?kelas=' + kelasKartu"
                                    target="_blank"
                                    class="tombol tombol-sekunder tombol-kecil"
                                >
                                    {{ latihan.kelas.length > 1 ? 'Cetak' : 'Cetak kartu siswa' }}
                                </a>
                                <a
                                    v-if="latihan.kelas.length > 1"
                                    href="/operator/simulasi/kartu?kelas=semua"
                                    target="_blank"
                                    class="tombol tombol-sekunder tombol-kecil"
                                >
                                    Cetak semua kartu
                                </a>
                            </div>
                        </li>
                    </ul>
                </section>

                <!-- Mode pengawas sekolah ini mati, jadi simulasinya ikut tanpa
                     pengawas dan linknya tidak berlaku, 27 November 2026. -->
                <section v-if="! latihan.pakai_pengawas">
                    <h2 class="judul-kelompok">Pengawas</h2>
                    <p class="kartu mt-3 p-4 text-base text-slate-600">
                        Tanpa pengawas, sama dengan sekolah ini. Ruang terbuka sendiri 10 menit sebelum mulai, dan tokennya ada di Pengawasan milik operator latihan.
                    </p>
                </section>

                <section v-else>
                    <h2 class="judul-kelompok">Link pengawas</h2>

                    <!-- Yang biasanya dibagikan ke semua pengawas. Salin semua
                         link menyalin daftar rapi untuk grup WA. -->
                    <div class="kartu mt-3 space-y-3 p-4">
                        <div v-if="latihan.link_bersama" class="flex flex-wrap items-center gap-x-4 gap-y-2">
                            <div class="min-w-0 grow">
                                <p class="text-base font-medium">Bersama</p>
                                <p class="font-mono text-sm break-all text-slate-600 select-all">{{ latihan.link_bersama }}</p>
                            </div>
                            <button type="button" class="tombol tombol-utama tombol-kecil shrink-0" @click="salin('bersama', latihan.link_bersama)">
                                <TulisanTetap :tulisan="['Salin link', 'Tersalin']" :tampil="tersalin === 'bersama' ? 'Tersalin' : 'Salin link'" />
                            </button>
                        </div>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="salin('semua', semuaLink)">
                            <TulisanTetap :tulisan="['Salin semua link', 'Tersalin']" :tampil="tersalin === 'semua' ? 'Tersalin' : 'Salin semua link'" />
                        </button>
                    </div>

                    <!-- Satu baris per ruang dengan satu tombol per sesi, alamat
                         tidak ditulis, keputusan pemilik produk 22 November 2026.
                         Dulu 19 ruang dua sesi jadi 38 baris beralamat lengkap. -->
                    <ul class="daftar mt-4" :style="{ '--kolom': latihan.sesi.length }">
                        <li
                            class="hidden px-4 py-2 text-sm text-slate-600 sm:grid sm:grid-cols-[minmax(0,1fr)_repeat(var(--kolom),8.5rem)] sm:items-center sm:gap-3"
                            aria-hidden="true"
                        >
                            <span>Ruang</span>
                            <span v-for="sesi in latihan.sesi" :key="sesi.nomor + sesi.jam">Pukul {{ sesi.jam.split(' ')[0] }}</span>
                        </li>
                        <li
                            v-for="baris in barisRuang"
                            :key="baris.nama"
                            class="grid grid-cols-2 items-center gap-x-3 gap-y-2 px-4 py-3 sm:grid-cols-[minmax(0,1fr)_repeat(var(--kolom),8.5rem)]"
                        >
                            <div class="col-span-2 flex min-w-0 flex-wrap items-center gap-2 sm:col-span-1">
                                <p class="text-base font-medium">{{ baris.nama }}</p>
                                <template v-for="(ruang, urut) in baris.sesi" :key="urut">
                                    <Lencana v-if="ruang && WARNA[ruang.keadaan]" :warna="WARNA[ruang.keadaan]">
                                        Pukul {{ latihan.sesi[urut].jam.split(" ")[0] }} {{ ruang.keadaan.toLowerCase() }}
                                    </Lencana>
                                </template>
                            </div>
                            <template v-for="(sesi, urut) in latihan.sesi" :key="sesi.nomor + sesi.jam">
                                <button
                                    v-if="baris.sesi[urut]?.link"
                                    type="button"
                                    class="tombol tombol-sekunder tombol-kecil"
                                    :aria-label="'Salin link ' + baris.nama + ' sesi ' + sesi.nomor"
                                    @click="salin('ruang-' + baris.sesi[urut].id, baris.sesi[urut].link)"
                                >
                                    <template v-if="tersalin === 'ruang-' + baris.sesi[urut].id">Tersalin</template>
                                    <template v-else-if="latihan.sesi.length === 1">Salin</template>
                                    <template v-else><span class="sm:hidden">{{ sesi.jam.split(" ")[0] }}</span><span class="max-sm:hidden">Salin</span></template>
                                </button>
                                <span v-else class="text-center text-sm text-slate-500">-</span>
                            </template>
                        </li>
                    </ul>
                </section>
            </template>

            <section v-else>
                <h2 class="judul-kelompok">Atur ulang</h2>
                <form class="kartu mt-3 flex flex-wrap items-end gap-3" @submit.prevent="ulangi">
                    <Isian v-slot="{ id, salah }" v-model="ulang.durasi_menit" label="Durasi (menit)" :kesalahan="ulang.errors.durasi_menit" class="w-36">
                        <input
                            :id="id"
                            v-model="ulang.durasi_menit"
                            type="text"
                            inputmode="numeric"
                            maxlength="3"
                            placeholder="5 sampai 120"
                            class="isian mt-2"
                            :class="{ 'isian-salah': salah }"
                        >
                    </Isian>
                    <Isian v-slot="{ id, salah }" v-model="ulang.jadwal_mulai" label="Jam mulai" :kesalahan="ulang.errors.jadwal_mulai" class="grow sm:grow-0">
                        <input
                            :id="id"
                            v-model="ulang.jadwal_mulai"
                            type="datetime-local"
                            class="isian mt-2"
                            :class="{ 'isian-salah': salah }"
                        >
                    </Isian>
                    <Isian v-slot="{ id, salah }" v-model="ulang.jam_selesai" label="Jam selesai" :kesalahan="ulang.errors.jam_selesai" class="w-36">
                        <input
                            :id="id"
                            v-model="ulang.jam_selesai"
                            type="time"
                            class="isian mt-2"
                            :class="{ 'isian-salah': salah }"
                            @change="lamaUlang = jarakDariMulai(ulang, $event.target.value, lamaUlang)"
                        >
                    </Isian>
                    <button type="submit" class="tombol tombol-sekunder" :disabled="ulang.processing">Ulangi ujian</button>
                </form>

                <button type="button" class="tombol tombol-bahaya tombol-kecil mt-4" @click="hapus">Hapus simulasi</button>
            </section>
        </div>

        <PulihkanRuang
            v-if="dipulihkan"
            :sesi="{ id: dipulihkan.id, ruangan: dipulihkan.nama }"
            :mode="dipulihkan.pulihkan"
            :pengawas="dipulihkan.pengawas"
            :sudah-mulai="dipulihkan.sudah_mulai"
            :alamat="'/operator/simulasi/ruang/' + dipulihkan.id + '/pulihkan'"
            @tutup="dipulihkan = null"
        />
    </Utama>
</template>
