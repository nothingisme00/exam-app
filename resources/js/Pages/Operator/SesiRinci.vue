<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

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
        :judul="sesi.nama"
        :keterangan="jumlahPeserta + ' siswa'"
        lebar="max-w-5xl"
    >
        <template #aksi>
            <!-- Beranda Papan pantau hanya berisi ujian hari ini, jadi tanpa
                 tautan ini siswa dari ujian kemarin tidak bisa ditolong lagi,
                 misalnya dibuka kembali. -->
            <Link :href="'/pengawas/sesi/' + sesi.id" class="tombol tombol-sekunder tombol-kecil">Papan pantau</Link>
            <a
                :href="'/pengawas/sesi/' + sesi.id + '/daftar-hadir'"
                target="_blank"
                class="tombol tombol-sekunder tombol-kecil"
            >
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
                Semua hari di ruang ini
            </a>
            <Link href="/operator/sesi" class="tombol tombol-sekunder tombol-kecil">Kembali ke daftar</Link>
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
                        {{ tersalin ? 'Tersalin' : 'Salin' }}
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

                <button
                    v-if="bisaDiubah && paket.length && kelas.length"
                    type="button"
                    class="tombol tombol-utama tombol-kecil mt-3 sm:mt-0 sm:shrink-0"
                    @click="panel = ! panel"
                >
                    <Ikon nama="tambah" kelas="h-5 w-5" />
                    Tambah peserta
                </button>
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
                        <span class="grow text-base">{{ orang.nama }}</span>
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
    </Utama>
</template>
