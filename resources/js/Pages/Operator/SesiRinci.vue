<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import KartuPopup from '../../Komponen/KartuPopup.vue'
import Utama from '../../Layouts/Utama.vue'
import { batasBagian, rencanaBagi } from '../../jadwal.js'
import { tanya } from '../../tanya.js'
import TulisanTetap from '../../Komponen/TulisanTetap.vue'

const props = defineProps({
    sesi: { type: Object, required: true },
    // Bagian Peserta, hanya selama jadwalnya belum pernah dibuka.
    bisaDiubah: { type: Boolean, required: true },
    // Formulir jadwal. Jadwal yang sudah ditutup tanpa pernah dikerjakan
    // siswa juga boleh diubah, dan menyimpannya membukanya lagi sebagai jadwal
    // baru. Keputusan pemilik produk 5 Oktober 2026.
    jadwalBisaDiubah: { type: Boolean, required: true },
    // Alasan jadwal ini belum bisa dihapus, atau null.
    belumBisaHapus: { type: String, default: null },
    linkPengawas: { type: Object, required: true },
    // Mode pengawas dimatikan operator, 27 November 2026.
    pakaiPengawas: { type: Boolean, default: true },
    terbukaSendiriPada: { type: String, default: '' },
    kelompok: { type: Array, required: true },
    paket: { type: Array, required: true },
    kelas: { type: Array, required: true },
    // Isi kartu Bagi kelas, dimuat saat tombolnya diketuk.
    bagi: { type: Object, default: null },
})

// Nama jadwal tidak ditanyakan, server menulisnya ulang dari ruang dan jam.
const jadwal = useForm({
    ruangan: props.sesi.ruangan,
    jadwal_mulai: props.sesi.jadwal_mulai,
    jadwal_selesai: props.sesi.jadwal_selesai,
})

const panel = ref(false)
const kelasTerpilih = ref(props.kelas[0]?.id ?? null)
const paketTerpilih = ref(props.paket[0]?.id ?? null)
const dicentang = ref([])
const absenDari = ref(1)
const absenSampai = ref(20)

const siswaKelas = computed(() =>
    props.kelas.find((satu) => satu.id === kelasTerpilih.value)?.siswa ?? [])

// Paket yang mapelnya diajarkan di kelas terpilih naik ke atas. Yang tidak
// cocok tetap bisa dipilih, karena ujian susulan dan kelas gabungan itu sah,
// tetapi diberi peringatan supaya tidak salah pilih tanpa sadar.
const cocok = (paket) => (paket.kelas_ids ?? []).includes(kelasTerpilih.value)

const paketUrut = computed(() => [...props.paket].sort((a, b) => Number(cocok(b)) - Number(cocok(a))))

const paketTidakCocok = computed(() => {
    const dipilih = props.paket.find((satu) => satu.id === paketTerpilih.value)

    return dipilih !== undefined && ! cocok(dipilih)
})

function pilihKelas() {
    dicentang.value = []

    const yangCocok = props.paket.filter(cocok)

    if (yangCocok.length === 1) {
        paketTerpilih.value = yangCocok[0].id
    }
}

pilihKelas()

const sudahTerdaftar = computed(() =>
    new Set(props.kelompok.flatMap((satu) => satu.peserta.map((orang) => orang.identitas))))

const jumlahPeserta = computed(() =>
    props.kelompok.reduce((jumlah, satu) => jumlah + satu.peserta.length, 0))

// Jadwal sudah tersimpan sejak Jadwalkan ujian, jadi tombolnya baru hidup
// kalau ada yang diubah. Jadwal yang ditutup tetap boleh disimpan apa adanya,
// karena menyimpannya membuka lagi jadwal itu.
const bolehSimpan = computed(() => props.sesi.status === 'ditutup'
    || jadwal.ruangan !== props.sesi.ruangan
    || jadwal.jadwal_mulai !== props.sesi.jadwal_mulai
    || jadwal.jadwal_selesai !== props.sesi.jadwal_selesai)

function simpanJadwal() {
    if (! bolehSimpan.value) {
        return
    }

    jadwal.put('/operator/sesi/' + props.sesi.id, { preserveScroll: true })
}

// Paket mapel jurusan atau agama hanya untuk siswa yang cocok, keputusan
// pemilik produk 13 November 2026. Pilih semua dan rentang melewati yang tidak
// cocok, tetapi yang tidak cocok tetap bisa dicentang sendiri, sama seperti
// paket untuk kelas lain.
const paketDipilih = computed(() => props.paket.find((satu) => satu.id === paketTerpilih.value) ?? null)
const sasaran = computed(() => paketDipilih.value?.jurusan ?? paketDipilih.value?.agama ?? null)

function siswaCocok(satu) {
    const paket = paketDipilih.value

    return ! paket
        || ((! paket.jurusan || paket.jurusan === satu.jurusan) && (! paket.agama || paket.agama === satu.agama))
}

function centangSemua() {
    dicentang.value = siswaKelas.value.filter(siswaCocok).map((satu) => satu.id)
}

function centangRentang() {
    dicentang.value = siswaKelas.value
        .filter((satu) => siswaCocok(satu) && satu.nomor_absen >= absenDari.value && satu.nomor_absen <= absenSampai.value)
        .map((satu) => satu.id)
}

function tempatkan() {
    router.post('/operator/sesi/' + props.sesi.id + '/peserta', {
        paket_id: paketTerpilih.value,
        siswa_id: dicentang.value,
    }, {
        preserveScroll: true,
        onSuccess: () => (dicentang.value = []),
    })
}

const kotakLink = ref(null)
const tersalin = ref(false)

// Keadaan link ditulis lengkap. Dulu tertulis "Belum dibuka · bisa dibuka
// mulai 08:05" walaupun jam itu sudah lewat, dan pemilik produk mengira
// linknya belum aktif. Padahal maksudnya belum ada pengawas yang membukanya.
const keadaanLink = computed(() => {
    const link = props.linkPengawas

    if (link.lewat) {
        return 'Jam tugas pengawas sudah lewat, link ini tidak bisa dibuka lagi.'
    }

    if (link.pemegang) {
        return 'Dipegang ' + link.pemegang + ' di HP-nya, berlaku sampai ' + link.berlaku_sampai + '.'
    }

    return 'Belum ada pengawas yang membuka link ini. ' + (link.sudah_bisa_dibuka
        ? 'Sudah bisa dibuka sekarang sampai ' + link.berlaku_sampai + ', di satu HP.'
        : 'Bisa dibuka mulai ' + link.bisa_dibuka + ', di satu HP.')
})

// Link dibuat dan diganti lewat alamat yang sama. Mengganti membuat link lama
// langsung mati dan pengawas yang memegangnya keluar dari papan pantau.
function buatLink() {
    router.post('/pengawas/sesi/' + props.sesi.id + '/link', {}, { preserveScroll: true })
}

async function gantiLink() {
    const pemegang = props.linkPengawas.pemegang
    const isi = 'Ganti link pengawas? Link lama langsung tidak berlaku'
        + (pemegang ? ' dan ' + pemegang + ' keluar dari papan pantau.' : '.')

    if (await tanya(isi, { tombol: 'Ganti link', bahaya: true })) {
        buatLink()
    }
}

async function salin() {
    try {
        await navigator.clipboard.writeText(props.linkPengawas.alamat)
        tersalin.value = true
        setTimeout(() => (tersalin.value = false), 2000)
    } catch {
        // Browser menolak clipboard di alamat http biasa. Isinya dipilih
        // supaya operator tinggal menekan salin sendiri.
        kotakLink.value?.select()
    }
}

async function keluarkan(orang) {
    if (await tanya('Keluarkan ' + orang.nama + ' dari sesi ini?', { tombol: 'Keluarkan', bahaya: true })) {
        router.delete('/operator/sesi/' + props.sesi.id + '/peserta/' + orang.id, { preserveScroll: true })
    }
}

// Bagi kelas yang sudah terlanjur dijadwalkan, keputusan pemilik produk 1
// Desember 2026. Diisi sekali, lalu berlaku untuk semua jadwal ruang ini yang
// belum dimulai. Batas absennya sama dengan Bagi kelas di Jadwalkan ujian:
// kosong berarti separuh, dan dirapikan begitu isiannya ditinggalkan.
const bagiTerbuka = ref(false)
const memuatBagi = ref(false)
const bagiKelasId = ref(null)
const bagiBatas = ref('')
const bagiTujuan = ref('')
const formBagi = useForm({})

const kelasBagi = computed(() => props.bagi?.kelas.find((satu) => satu.id === bagiKelasId.value) ?? null)
const batasDipakai = computed(() => (kelasBagi.value ? batasBagian(kelasBagi.value, bagiBatas.value) : null))
const tujuanBawaan = computed(() => (kelasBagi.value ? kelasBagi.value.nama + ' (2)' : ''))
const tujuanDipakai = computed(() => bagiTujuan.value.trim() || tujuanBawaan.value)
const tujuanSama = computed(() => tujuanDipakai.value.toLowerCase() === props.sesi.ruangan.toLowerCase())
const rencana = computed(() => (props.bagi && batasDipakai.value !== null
    ? rencanaBagi(props.bagi, bagiKelasId.value, batasDipakai.value, tujuanDipakai.value)
    : []))

function aturBatasBagi() {
    bagiBatas.value = kelasBagi.value ? String(batasBagian(kelasBagi.value, '') ?? '') : ''
}

function bukaBagi() {
    memuatBagi.value = true
    router.reload({
        only: ['bagi'],
        onSuccess: () => {
            bagiKelasId.value = props.bagi?.kelas[0]?.id ?? null
            bagiTujuan.value = ''
            aturBatasBagi()
            formBagi.clearErrors()
            bagiTerbuka.value = true
        },
        onFinish: () => (memuatBagi.value = false),
    })
}

function ubahBatasBagi(kejadian) {
    const angka = kejadian.target.value.replace(/\D/g, '')

    kejadian.target.value = angka
    bagiBatas.value = angka
}

function rapikanBatasBagi() {
    if (batasDipakai.value !== null) {
        bagiBatas.value = String(batasDipakai.value)
    }
}

function kirimBagi() {
    if (rencana.value.length === 0 || tujuanSama.value || formBagi.processing) {
        return
    }

    formBagi
        .transform(() => ({ kelas_id: bagiKelasId.value, batas: batasDipakai.value, tujuan: tujuanDipakai.value }))
        .post('/operator/sesi/' + props.sesi.id + '/bagi', {
            preserveScroll: true,
            // Kalimat kuning dari server muncul sebagai kartu sendiri, jadi
            // kartu ini ditutup dulu supaya tidak bertumpuk.
            onSuccess: () => (bagiTerbuka.value = false),
        })
}

// Siswa di jadwal ini hanya keluar dari jadwalnya, akunnya tetap ada.
// Konfirmasinya menyebut jumlahnya supaya operator tahu siapa yang ikut keluar.
async function hapusJadwal() {
    const jumlah = props.kelompok.reduce((total, satu) => total + satu.peserta.length, 0)
    const isi = 'Hapus jadwal ' + props.sesi.nama + '? Tidak bisa dibatalkan.'
        + (jumlah ? ' ' + jumlah + ' siswa di dalamnya ikut dikeluarkan dari jadwal.' : '')

    if (await tanya(isi, { tombol: 'Hapus', bahaya: true })) {
        router.delete('/operator/sesi/' + props.sesi.id)
    }
}
</script>

<template>
    <Utama
        atas-judul="Manajemen ujian · Jadwal ujian"
        :judul="sesi.nama"
        :keterangan="jumlahPeserta + ' siswa'"
        lebar="max-w-5xl"
    >
        <template #aksi>
            <!-- Beranda Papan pantau hanya berisi ujian hari ini, jadi tanpa
                 tautan ini siswa dari ujian kemarin tidak bisa ditolong lagi,
                 misalnya dibuka kembali. -->
            <Link :href="'/pengawas/sesi/' + sesi.id" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="pantau" kelas="h-5 w-5" />
                Papan pantau
            </Link>
            <a
                :href="'/pengawas/sesi/' + sesi.id + '/daftar-hadir'"
                target="_blank"
                class="tombol tombol-sekunder tombol-kecil"
            >
                <Ikon nama="cetak" kelas="h-5 w-5" />
                Cetak daftar hadir
            </a>
            <!-- Ruang ini untuk setiap hari ujiannya mulai tanggal jadwal ini,
                 dicetak operator sebelum ujian. Keputusan pemilik produk 22
                 November 2026. -->
            <a
                :href="'/pengawas/sesi/' + sesi.id + '/daftar-hadir/semua-hari'"
                target="_blank"
                class="tombol tombol-sekunder tombol-kecil"
            >
                <Ikon nama="cetak" kelas="h-5 w-5" />
                Semua hari di ruang ini
            </a>
            <Link href="/operator/sesi" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali ke daftar
            </Link>
        </template>

        <form class="kartu space-y-4" @submit.prevent="simpanJadwal">
            <h2 class="text-lg font-semibold">Jadwal dan ruangan</h2>

            <fieldset :disabled="! jadwalBisaDiubah" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <Isian v-model="jadwal.ruangan" label="Ruangan" :kesalahan="jadwal.errors.ruangan" />

                    <Isian v-slot="{ id }" v-model="jadwal.jadwal_mulai" label="Mulai" :kesalahan="jadwal.errors.jadwal_mulai">
                        <input :id="id" v-model="jadwal.jadwal_mulai" type="datetime-local" class="isian mt-2">
                    </Isian>

                    <Isian v-slot="{ id }" v-model="jadwal.jadwal_selesai" label="Selesai" :kesalahan="jadwal.errors.jadwal_selesai">
                        <input :id="id" v-model="jadwal.jadwal_selesai" type="datetime-local" class="isian mt-2">
                    </Isian>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="tombol tombol-utama" :disabled="jadwal.processing || ! bolehSimpan">
                        Simpan jadwal
                    </button>

                    <span v-if="! bolehSimpan" class="text-sm text-slate-500">Belum ada yang diubah</span>
                </div>

                <p v-if="sesi.status === 'ditutup' && jadwalBisaDiubah" class="text-base text-slate-600">
                    Jadwal ini sudah ditutup. Menyimpannya membukanya lagi sebagai jadwal baru.
                </p>
            </fieldset>
        </form>

        <!-- Mode pengawas dimatikan di Pengaturan, 27 November 2026. Link
             pengawas tidak berlaku, jadi kartunya diganti jam terbukanya. -->
        <div v-if="! pakaiPengawas" class="kartu mt-4">
            <h2 class="text-lg font-semibold">Pengawas</h2>
            <p class="mt-2 text-base text-slate-600">
                Tanpa pengawas<template v-if="sesi.status === 'terjadwal'"> · terbuka sendiri pukul {{ terbukaSendiriPada }}</template>
            </p>
        </div>

        <div v-else-if="sesi.status !== 'ditutup'" class="kartu mt-4">
            <h2 class="text-lg font-semibold">Link pengawas</h2>

            <template v-if="linkPengawas.alamat">
                <div class="mt-3 flex gap-2">
                    <input
                        ref="kotakLink"
                        :value="linkPengawas.alamat"
                        type="text"
                        readonly
                        class="isian"
                        aria-label="Link pengawas"
                        @focus="$event.target.select()"
                    >
                    <button type="button" class="tombol tombol-utama shrink-0" @click="salin">
                        <TulisanTetap :tulisan="['Salin', 'Tersalin']" :tampil="tersalin ? 'Tersalin' : 'Salin'" />
                    </button>
                </div>

                <p class="mt-2 text-base text-slate-600">{{ keadaanLink }}</p>

                <button type="button" class="tombol tombol-bahaya tombol-kecil" @click="gantiLink">Ganti link</button>
            </template>

            <button v-else type="button" class="tombol tombol-utama mt-3" @click="buatLink">Buat link</button>
        </div>

        <div class="kartu mt-4">
            <div class="sm:flex sm:items-center sm:gap-4">
                <div class="grow">
                    <h2 class="text-lg font-semibold">Peserta</h2>
                </div>

                <div v-if="bisaDiubah" class="mt-3 flex flex-wrap gap-2 sm:mt-0 sm:shrink-0">
                    <button
                        v-if="jumlahPeserta"
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        :disabled="memuatBagi"
                        @click="bukaBagi"
                    >
                        Bagi kelas
                    </button>

                    <button
                        v-if="paket.length && kelas.length"
                        type="button"
                        class="tombol tombol-utama tombol-kecil"
                        @click="panel = ! panel"
                    >
                        <Ikon nama="tambah" kelas="h-5 w-5" />
                        Tambah peserta
                    </button>
                </div>
            </div>

            <p v-if="paket.length === 0" class="mt-3 text-base text-amber-900">
                Belum ada paket ujian yang terkunci. Kunci dulu paketnya di halaman paket ujian.
            </p>

            <div v-if="panel" class="mt-4 space-y-4 rounded-xl border border-slate-200 p-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="block text-base font-medium">Kelas</span>
                        <select v-model="kelasTerpilih" class="isian mt-1" @change="pilihKelas">
                            <option v-for="satu in kelas" :key="satu.id" :value="satu.id">
                                {{ satu.nama }} · {{ satu.siswa.length }} siswa
                            </option>
                        </select>
                    </label>

                    <label class="block">
                        <span class="block text-base font-medium">Paket ujian</span>
                        <select v-model="paketTerpilih" class="isian mt-1">
                            <option v-for="satu in paketUrut" :key="satu.id" :value="satu.id">
                                {{ satu.nama }} · {{ satu.mapel }}{{ cocok(satu) ? '' : ' (mapel ini tidak diajarkan di kelas ini)' }}
                            </option>
                        </select>
                    </label>
                </div>

                <p
                    v-if="paketTidakCocok"
                    class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
                >
                    Mapel paket ini tidak diajarkan di kelas ini.
                </p>

                <div class="flex flex-wrap items-end gap-2">
                    <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="centangSemua">
                        Pilih semua
                    </button>

                    <label class="flex items-center gap-2">
                        <span class="text-base">Absen</span>
                        <input v-model.number="absenDari" type="number" min="1" class="isian w-20">
                        <span class="text-base">sampai</span>
                        <input v-model.number="absenSampai" type="number" min="1" class="isian w-20">
                    </label>

                    <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="centangRentang">
                        Ambil rentang
                    </button>
                </div>

                <ul class="space-y-1 sm:max-h-80 sm:overflow-y-auto">
                    <li v-for="satu in siswaKelas" :key="satu.id">
                        <label class="flex items-center gap-3 rounded-lg border border-slate-200 px-3 py-2">
                            <input v-model="dicentang" type="checkbox" :value="satu.id" class="h-5 w-5">
                            <span class="w-8 text-base text-slate-600">{{ satu.nomor_absen ?? '-' }}</span>
                            <span class="grow text-base" :class="{ 'text-slate-500': ! siswaCocok(satu) }">{{ satu.nama }}</span>
                            <span v-if="! siswaCocok(satu)" class="text-sm text-slate-500">Bukan siswa {{ sasaran }}</span>
                        </label>
                    </li>
                </ul>

                <button
                    type="button"
                    class="tombol tombol-utama"
                    :disabled="dicentang.length === 0"
                    @click="tempatkan"
                >
                    Tempatkan {{ dicentang.length }} siswa
                </button>
            </div>

            <p v-if="kelompok.length === 0" class="mt-4 text-base text-slate-600">
                Belum ada siswa di jadwal ini.
            </p>

            <div v-for="satu in kelompok" :key="satu.paket_id" class="mt-4">
                <h3 class="text-base font-semibold">{{ satu.paket }} · {{ satu.peserta.length }} siswa</h3>

                <ul class="mt-2 divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200">
                    <li v-for="orang in satu.peserta" :key="orang.id" class="flex items-center gap-3 px-4 py-2">
                        <span class="grow text-base">
                            {{ orang.nama }}
                            <span v-if="orang.dari" class="block text-sm whitespace-nowrap text-merek-700">Ujian ke-{{ orang.ke }} dari {{ orang.dari }}</span>
                        </span>
                        <span class="text-base text-slate-600">{{ orang.identitas }}</span>
                        <button
                            v-if="bisaDiubah && orang.status === 'belum_masuk'"
                            type="button"
                            class="tombol tombol-bahaya tombol-kecil shrink-0"
                            @click="keluarkan(orang)"
                        >
                            Keluarkan
                        </button>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Di paling bawah, bukan di bilah judul, seperti Hapus paket di
             halaman paket guru, supaya tidak gampang tersenggol. Tombolnya
             tidak disembunyikan saat tidak bisa dipakai, alasannya ditulis. -->
        <div class="kartu mt-4">
            <button
                type="button"
                class="tombol tombol-bahaya"
                :disabled="Boolean(belumBisaHapus)"
                @click="hapusJadwal"
            >
                Hapus jadwal
            </button>
            <p v-if="belumBisaHapus" class="mt-2 text-base text-slate-600">{{ belumBisaHapus }}</p>
        </div>

        <KartuPopup v-if="bagiTerbuka && bagi" @tutup="bagiTerbuka = false">
            <template #judul>
                <h2 class="text-lg font-semibold">Bagi kelas</h2>
                <p class="mt-1 text-base text-slate-600">Berlaku untuk semua jadwal {{ sesi.ruangan }} yang belum dimulai.</p>
            </template>

            <form id="formulir-bagi" class="mt-4 space-y-4" @submit.prevent="kirimBagi">
                <label v-if="bagi.kelas.length > 1" class="block">
                    <span class="block text-base font-medium">Kelas</span>
                    <select v-model="bagiKelasId" class="isian mt-1" @change="aturBatasBagi">
                        <option v-for="satu in bagi.kelas" :key="satu.id" :value="satu.id">
                            {{ satu.nama }} · {{ satu.jumlah }} siswa
                        </option>
                    </select>
                </label>

                <p v-if="batasDipakai === null" class="text-base text-amber-900">
                    {{ kelasBagi?.nama }} kurang dari dua siswa, jadi tidak bisa dibagi.
                </p>

                <template v-else>
                    <div>
                        <p class="text-base font-medium">Tetap di {{ sesi.ruangan }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                            <label for="batas-bagi" class="text-base">{{ bagi.kelas.length > 1 ? 'Absen' : kelasBagi.nama + ' absen' }} 1 sampai</label>
                            <input
                                id="batas-bagi"
                                :value="bagiBatas"
                                type="text"
                                inputmode="numeric"
                                maxlength="3"
                                class="isian w-20"
                                :class="{ 'isian-salah': formBagi.errors.batas }"
                                @input="ubahBatasBagi"
                                @blur="rapikanBatasBagi"
                            >
                        </div>
                        <p v-if="formBagi.errors.batas" class="mt-1 text-base text-red-700">{{ formBagi.errors.batas }}</p>
                    </div>

                    <Isian
                        v-slot="{ id, salah }"
                        v-model="bagiTujuan"
                        :label="'Absen ' + (batasDipakai + 1) + ' sampai ' + kelasBagi.jumlah + ' pindah ke'"
                        :kesalahan="formBagi.errors.tujuan ?? (tujuanSama ? 'Pilih ruang selain ' + sesi.ruangan + '.' : '')"
                    >
                        <input
                            :id="id"
                            v-model="bagiTujuan"
                            type="text"
                            maxlength="50"
                            list="ruang-bagi"
                            :placeholder="tujuanBawaan"
                            class="isian mt-2"
                            :class="{ 'isian-salah': salah }"
                        >
                        <datalist id="ruang-bagi">
                            <option v-for="nama in bagi.ruangan" :key="nama" :value="nama" />
                        </datalist>
                    </Isian>

                    <div>
                        <h3 class="text-base font-semibold">Ikut dibagi · {{ rencana.length }} jadwal</h3>

                        <p v-if="rencana.length === 0" class="mt-2 text-base text-slate-600">
                            Tidak ada jadwal yang belum dimulai berisi absen {{ batasDipakai + 1 }} ke atas.
                        </p>

                        <ul v-else class="daftar mt-2">
                            <li v-for="baris in rencana" :key="baris.id" class="px-4 py-3">
                                <span class="block text-base font-semibold">
                                    <span class="whitespace-nowrap">{{ baris.hari }}</span> ·
                                    <span class="whitespace-nowrap tabular-nums">{{ baris.jam }}</span>
                                </span>
                                <span class="block text-base text-slate-600">
                                    {{ baris.mapel.join(', ') }} ·
                                    <span class="whitespace-nowrap">{{ baris.pindah }} siswa pindah</span>
                                    <template v-if="baris.gabung"> · <span class="whitespace-nowrap">bergabung dengan {{ baris.gabung }} siswa</span></template>
                                </span>
                            </li>
                        </ul>
                    </div>
                </template>
            </form>

            <template #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="bagiTerbuka = false">Batal</button>
                <button
                    type="submit"
                    form="formulir-bagi"
                    class="tombol tombol-utama"
                    :disabled="rencana.length === 0 || tujuanSama || formBagi.processing"
                >
                    Bagi kelas
                </button>
            </template>
        </KartuPopup>
    </Utama>
</template>
