<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, onMounted, ref } from 'vue'
import Centang from '../../Komponen/Centang.vue'
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import Ikon from '../../Komponen/Ikon.vue'
import IsianCari from '../../Komponen/IsianCari.vue'
import KakiHalaman from '../../Komponen/KakiHalaman.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Isian from '../../Komponen/Isian.vue'
import Utama from '../../Layouts/Utama.vue'
import { pakaiHalaman } from '../../halaman.js'
import { hitungKertas, namaJenjang, ringkas, saring, tulisDurasi, urutkan } from '../../setoran.js'
import { sebutUjian } from '../../sebutan.js'
import { NAMA as NAMA_TIPE, SEMUA as SEMUA_TIPE, tulisTipe } from '../../soal/tipe.js'
import { tanya } from '../../tanya.js'

// Papan pantau pengumpulan soal, dua bagian. Ketentuan berisi satu baris per
// jenis ujian, yaitu tenggat beserta tiga angka yang diwarisi tiap paket baru
// buatan guru. Pengumpulan berisi satu batang kemajuan, penyaring keadaan yang
// sekaligus memuat angkanya, lalu tabel yang bisa diurutkan.
//
// Pengaturan dan angka sengaja tidak satu kartu lagi sejak 5 Oktober 2026.
// Dulu tenggat duduk di kolom seperempat lebar di samping angka, tulisannya
// terlipat per kata, dan pemilik produk menilainya berantakan.
const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    periode: { type: Array, required: true },
    jenisUjian: { type: Array, required: true },
    tagihan: { type: Array, required: true },
    // { UAS: { ikut: 12, dilewati: 2, beda: 3 } }, lihat App\Support\TerapkanKetentuan.
    paketLama: { type: Object, default: () => ({}) },
    // Jenjang yang punya kelas tahun ini, [{ tingkat: 10, nama: 'Kelas X' }].
    jenjang: { type: Array, default: () => [] },
})

// Semua jenis ujian selalu punya baris, yang belum diatur juga, jadi tidak
// perlu tombol tambah terpisah.
const ketentuan = computed(() => props.jenisUjian.map((jenis) => ({
    jenis,
    isi: props.periode.find((satu) => satu.jenis_ujian === jenis),
})))

// Formulir terbuka di baris jenis ujiannya sendiri, jadi tidak ada pilihan
// jenis ujian di dalamnya. Dulu ada, dan angka UAS ikut tersimpan ke UTS
// kalau operator mengganti pilihannya sesudah formulir dibuka.
const sunting = ref(null)

const isian = useForm({
    jenis_ujian: '',
    tenggat: '',
    jumlah_soal_ditulis: '',
    jumlah_soal_dikerjakan: '',
    durasi_menit: '',
    // { 10: '', 11: 30 }. Yang kosong ikut durasi umum dan dibuang server.
    durasi_per_tingkat: {},
    // Tipe soal yang boleh ditulis guru. Keempatnya tercentang disimpan
    // server sebagai kosong, artinya semua boleh.
    jenis_soal_boleh: [...SEMUA_TIPE],
})

function alihTipe(tipe, nyala) {
    isian.jenis_soal_boleh = nyala
        ? SEMUA_TIPE.filter((satu) => satu === tipe || isian.jenis_soal_boleh.includes(satu))
        : isian.jenis_soal_boleh.filter((satu) => satu !== tipe)
}

// Sejak 17 November 2026 durasi boleh berbeda per jenjang. Isiannya
// tersembunyi di balik tombol Beda per jenjang, supaya sekolah yang memakai
// satu durasi tidak melihat isian tambahan.
const bedaJenjang = ref(false)
const jenjangIsian = ref([])

function petaDurasi(peta) {
    return Object.fromEntries(Object.entries(peta ?? {}).filter(([, menit]) => menit !== '' && menit !== null).map(([tingkat, menit]) => [tingkat, Number(menit)]))
}

const status = ref('semua')
const jenis = ref('semua')
const jenjang = ref('semua')
const cari = ref('')

const adaSaringan = computed(() => cari.value !== '' || [jenis.value, status.value, jenjang.value].some((nilai) => nilai !== 'semua'))

function aturUlang() {
    jenis.value = 'semua'
    status.value = 'semua'
    jenjang.value = 'semua'
    cari.value = ''
}

// Kosong berarti urutan server, paket terbaru dibuat paling atas. Di HP tidak
// ada judul kolom, jadi urutan inilah yang terlihat.
const kolom = ref(null)
const naik = ref(true)

const LENCANA = {
    belum: { warna: 'merah', kata: 'Belum setor' },
    sebagian: { warna: 'kuning', kata: 'Sebagian' },
    sudah: { warna: 'hijau', kata: 'Sudah setor' },
}

const KEADAAN = [['semua', 'Semua status'], ['belum', 'Belum setor'], ['sebagian', 'Sebagian'], ['sudah', 'Sudah setor']]

// Soal diurutkan menurut kekurangannya dan mulai dari yang paling kurang,
// karena itu yang dicari operator saat menekan judul kolomnya.
const KOLOM = [
    { kunci: 'tingkat_angka', nama: 'Jenjang' },
    { kunci: 'guru', nama: 'Guru' },
    { kunci: 'paket', nama: 'Paket' },
    { kunci: 'kurang', nama: 'Soal', turunDulu: true },
    { kunci: 'status', nama: 'Status' },
]

// Pilihan jenis ujian hanya muncul kalau tagihannya memang berisi lebih dari
// satu jenis. Ia menyaring batang kemajuan, angka di pilihan status, dan tabel.
const jenisAda = computed(() => props.jenisUjian.filter((satu) => props.tagihan.some((baris) => baris.jenis_ujian === satu)))
const sejenis = computed(() => saring(props.tagihan, { jenis: jenis.value }))
const angka = computed(() => ringkas(sejenis.value))
const lembar = computed(() => hitungKertas(sejenis.value).total)
const persenSoal = computed(() => (angka.value.target > 0 ? Math.round((angka.value.terkumpul / angka.value.target) * 100) : 0))

// Jenjang menyaring tabel saja, seperti kotak cari, jadi angka di pilihan
// status dan batang kemajuan tidak ikut berubah. Paket lama tanpa jenjang
// tidak punya pilihan sendiri dan tetap tampil di Semua jenjang.
const jenjangAda = computed(() => {
    const ada = new Map()

    for (const satu of props.tagihan) {
        if (satu.tingkat_angka) {
            ada.set(satu.tingkat_angka, satu.tingkat)
        }
    }

    return [...ada].sort(([a], [b]) => a - b)
})

const baris = computed(() => {
    const cocok = saring(sejenis.value, { status: status.value, jenjang: jenjang.value, cari: cari.value })

    return kolom.value ? urutkan(cocok, kolom.value, naik.value) : cocok
})

const { halaman, per, awal, tampil, jumlahHalaman } = pakaiHalaman(baris)

function urutLewat(satu) {
    naik.value = kolom.value === satu.kunci ? ! naik.value : ! satu.turunDulu
    kolom.value = satu.kunci
}

function arahKolom(kunci) {
    if (kolom.value !== kunci) {
        return 'none'
    }

    return naik.value ? 'ascending' : 'descending'
}

const persen = (satu) => Math.min(100, Math.round((satu.jumlah_soal / satu.minimal) * 100))
const WARNA_BATANG = { belum: 'bg-red-500', sebagian: 'bg-amber-500', sudah: 'bg-merek-700' }

function kataTenggat(isi) {
    if (isi.sisa_hari > 0) {
        return 'Sisa ' + isi.sisa_hari + ' hari'
    }

    return isi.sisa_hari === 0 ? 'Hari ini' : 'Lewat ' + -isi.sisa_hari + ' hari'
}

function warnaTenggat(isi) {
    if (isi.sisa_hari < 0) {
        return 'merah'
    }

    return isi.sisa_hari <= 7 ? 'kuning' : 'netral'
}

// Angka yang belum ditetapkan ditulis tanda pisah, supaya operator tahu paket
// baru akan lahir tanpa angka itu.
function rincian(isi) {
    return [
        ['Tenggat', isi.tenggat_terbaca],
        ['Target soal', isi.jumlah_soal_ditulis ?? '-'],
        ['Dikerjakan siswa', isi.jumlah_soal_dikerjakan ?? '-'],
        ['Durasi', tulisDurasi(isi)],
        ['Tipe soal', tulisTipe(isi.jenis_soal_boleh)],
    ]
}

// Tenggat dan ketiga angkanya satu baris di database, jadi selalu diisi
// bersama dari baris jenis ujian itu.
function buka({ jenis, isi }) {
    isian.jenis_ujian = jenis
    isian.tenggat = isi?.tenggat ?? ''
    isian.jumlah_soal_ditulis = isi?.jumlah_soal_ditulis ?? ''
    isian.jumlah_soal_dikerjakan = isi?.jumlah_soal_dikerjakan ?? ''
    isian.durasi_menit = isi?.durasi_menit ?? ''
    isian.jenis_soal_boleh = isi?.jenis_soal_boleh?.length ? [...isi.jenis_soal_boleh] : [...SEMUA_TIPE]

    // Jenjang yang sudah tertulis ikut tampil walaupun kelasnya sudah tidak
    // ada, supaya menyimpan tidak membuang angkanya diam diam.
    const tertulis = Object.keys(isi?.durasi_per_tingkat ?? {}).map(Number)
    const tingkat = [...new Set([...props.jenjang.map((satu) => satu.tingkat), ...tertulis])].sort((a, b) => a - b)

    jenjangIsian.value = tingkat.map((satu) => ({ tingkat: satu, nama: namaJenjang(satu) }))
    isian.durasi_per_tingkat = Object.fromEntries(tingkat.map((satu) => [satu, isi?.durasi_per_tingkat?.[satu] ?? '']))
    bedaJenjang.value = tertulis.length > 0
    isian.clearErrors()
    sunting.value = jenis
}

function tutup() {
    sunting.value = null
}

// Tombol Ketentuan soal di beranda membuka formulir jenis ujian yang belum
// diatur lewat ?atur=UAS, keputusan pemilik produk 3 Desember 2026.
const aturAwal = props.tahunAjaran
    ? ketentuan.value.find((satu) => satu.jenis === new URLSearchParams(window.location.search).get('atur'))
    : null

if (aturAwal) {
    buka(aturAwal)
    onMounted(() => document.getElementById('ketentuan-' + aturAwal.jenis)?.scrollIntoView({ block: 'start' }))
}

// Sejak 17 November 2026 angka baru boleh ikut diterapkan ke paket yang sudah
// ada, dan operator ditanya tiap kali. Tenggat saja yang berubah tidak
// ditanya, karena tenggat tidak disalin ke paket. Sejak 30 November 2026 juga
// ditanya kalau ketentuannya sama tetapi masih ada paket yang angkanya
// berbeda, supaya operator yang dulu memilih Hanya paket baru bisa menyusul.
async function simpan() {
    const jenis = isian.jenis_ujian
    const lama = props.periode.find((satu) => satu.jenis_ujian === jenis)
    const berubah = ['jumlah_soal_ditulis', 'jumlah_soal_dikerjakan', 'durasi_menit']
        .some((kolom) => String(lama?.[kolom] ?? '') !== String(isian[kolom] ?? ''))
        || JSON.stringify(petaDurasi(lama?.durasi_per_tingkat)) !== JSON.stringify(petaDurasi(isian.durasi_per_tingkat))
    const jumlah = props.paketLama[jenis] ?? { ikut: 0, dilewati: 0, beda: 0 }
    let terapkan = false

    if ((berubah || jumlah.beda > 0) && jumlah.ikut > 0) {
        const dilewati = jumlah.dilewati ? ` ${jumlah.dilewati} paket yang ujiannya sudah dibuka tidak ikut.` : ''

        terapkan = await tanya(
            `Terapkan juga ke ${jumlah.ikut} paket ${sebutUjian(jenis)} yang sudah ada? Paket yang soalnya jadi tidak cukup dikembalikan ke guru.${dilewati}`,
            { tombol: 'Terapkan', batal: 'Hanya paket baru' },
        )
    }

    isian.transform((data) => ({ ...data, terapkan })).post('/operator/setoran', { preserveScroll: true, onSuccess: tutup })
}

async function hapus() {
    const jenis = isian.jenis_ujian
    const kalimat = `Hapus ketentuan ${sebutUjian(jenis)}? Tenggatnya hilang dari beranda guru dan guru belum bisa membuat paket ${sebutUjian(jenis)} baru. Paket yang sudah ada tidak berubah.`

    if (await tanya(kalimat, { tombol: 'Hapus', bahaya: true })) {
        router.delete('/operator/setoran/' + jenis, { preserveScroll: true, onSuccess: tutup })
    }
}
</script>

<template>
    <Utama judul="Pengumpulan soal" lebar="max-w-none">
        <Kosong v-if="! tahunAjaran" judul="Atur tahun ajaran dulu" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-sekunder">Tahun ajaran</Link>
            </template>
        </Kosong>

        <div v-else class="bagian">
            <section>
                <h2 class="judul-kelompok">Ketentuan</h2>

                <ul class="daftar mt-3">
                    <li v-for="satu in ketentuan" :id="'ketentuan-' + satu.jenis" :key="satu.jenis" class="scroll-mt-24 p-4">
                        <form v-if="sunting === satu.jenis" class="space-y-4" @submit.prevent="simpan">
                            <p class="text-base font-semibold">{{ sebutUjian(satu.jenis) }}</p>

                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <Isian v-slot="{ id }" v-model="isian.tenggat" label="Tenggat" :kesalahan="isian.errors.tenggat">
                                    <input :id="id" v-model="isian.tenggat" type="date" class="isian mt-2">
                                </Isian>

                                <Isian
                                    v-slot="{ id }"
                                    v-model="isian.jumlah_soal_ditulis"
                                    label="Target soal"
                                    :kesalahan="isian.errors.jumlah_soal_ditulis"
                                >
                                    <input :id="id" v-model="isian.jumlah_soal_ditulis" type="number" min="1" max="300" class="isian mt-2">
                                </Isian>

                                <Isian
                                    v-slot="{ id }"
                                    v-model="isian.jumlah_soal_dikerjakan"
                                    label="Dikerjakan siswa"
                                    :kesalahan="isian.errors.jumlah_soal_dikerjakan"
                                >
                                    <input :id="id" v-model="isian.jumlah_soal_dikerjakan" type="number" min="1" max="300" class="isian mt-2">
                                </Isian>

                                <Isian v-slot="{ id }" v-model="isian.durasi_menit" label="Durasi (menit)" :kesalahan="isian.errors.durasi_menit">
                                    <input :id="id" v-model="isian.durasi_menit" type="number" min="5" max="480" class="isian mt-2">
                                </Isian>
                            </div>

                            <template v-if="jenjangIsian.length > 1 || bedaJenjang">
                                <button v-if="! bedaJenjang" type="button" class="tombol tombol-sekunder tombol-kecil" @click="bedaJenjang = true">
                                    Beda per jenjang
                                </button>

                                <fieldset v-else>
                                    <legend class="text-base font-medium">Durasi per jenjang (menit)</legend>

                                    <div class="mt-2 grid grid-cols-2 gap-4 sm:grid-cols-4">
                                        <Isian
                                            v-for="satu in jenjangIsian"
                                            :key="satu.tingkat"
                                            v-slot="{ id }"
                                            v-model="isian.durasi_per_tingkat[satu.tingkat]"
                                            :label="satu.nama"
                                            :kesalahan="isian.errors['durasi_per_tingkat.' + satu.tingkat]"
                                        >
                                            <input
                                                :id="id"
                                                v-model="isian.durasi_per_tingkat[satu.tingkat]"
                                                type="number"
                                                min="5"
                                                max="480"
                                                :placeholder="String(isian.durasi_menit || '')"
                                                class="isian mt-2"
                                            >
                                        </Isian>
                                    </div>

                                    <p v-if="isian.errors.durasi_per_tingkat" class="mt-1 text-base text-red-700">{{ isian.errors.durasi_per_tingkat }}</p>
                                </fieldset>
                            </template>

                            <!-- Sejak 22 November 2026. Hanya untuk paket yang
                                 dibuat sesudahnya, jadi tidak ikut kartu
                                 Terapkan ke paket lama. -->
                            <fieldset>
                                <legend class="text-base font-medium">Tipe soal</legend>

                                <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                                    <Centang
                                        v-for="tipe in SEMUA_TIPE"
                                        :key="tipe"
                                        :model-value="isian.jenis_soal_boleh.includes(tipe)"
                                        @update:model-value="alihTipe(tipe, $event)"
                                    >
                                        {{ NAMA_TIPE[tipe] }}
                                    </Centang>
                                </div>

                                <p v-if="isian.errors.jenis_soal_boleh" class="mt-1 text-base text-red-700">{{ isian.errors.jenis_soal_boleh }}</p>
                            </fieldset>

                            <div class="flex flex-col gap-2 sm:flex-row">
                                <button type="submit" class="tombol tombol-utama" :disabled="isian.processing || ! isian.jenis_soal_boleh.length">Simpan</button>
                                <button type="button" class="tombol tombol-sekunder" @click="tutup">Batal</button>
                            </div>

                            <div v-if="satu.isi" class="border-t border-slate-200 pt-2">
                                <button type="button" class="tombol tombol-bahaya tombol-kecil" :disabled="isian.processing" @click="hapus">
                                    Hapus ketentuan
                                </button>
                            </div>
                        </form>

                        <template v-else>
                            <div class="flex items-center gap-3">
                                <div class="min-w-0 grow">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-base font-semibold">{{ sebutUjian(satu.jenis) }}</p>
                                        <Lencana v-if="satu.isi" :warna="warnaTenggat(satu.isi)">{{ kataTenggat(satu.isi) }}</Lencana>
                                    </div>
                                    <p v-if="! satu.isi" class="mt-1 text-sm text-slate-600">Belum diatur</p>
                                </div>

                                <button
                                    type="button"
                                    class="tombol tombol-sekunder tombol-kecil shrink-0"
                                    :aria-label="(satu.isi ? 'Ubah ketentuan ' : 'Atur ketentuan ') + sebutUjian(satu.jenis)"
                                    @click="buka(satu)"
                                >
                                    {{ satu.isi ? 'Ubah' : 'Atur' }}
                                </button>
                            </div>

                            <!-- Label sama persis dengan isian formulirnya,
                                 supaya yang dibaca dan yang diubah terasa satu
                                 benda. Dulu satu kalimat bertitik yang di HP
                                 terlipat per potongan. -->
                            <dl v-if="satu.isi" class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-3 lg:grid-cols-5">
                                <div v-for="[label, nilai] in rincian(satu.isi)" :key="label">
                                    <dt class="text-sm text-slate-600">{{ label }}</dt>
                                    <!-- Durasi berupa potongan per jenjang, dan
                                         tiap potongan tidak terlipat di HP. -->
                                    <dd v-if="Array.isArray(nilai)" class="text-base font-medium tabular-nums">
                                        <template v-if="nilai.length">
                                            <template v-for="(potongan, urut) in nilai" :key="potongan">
                                                {{ urut ? ' · ' : '' }}<span class="whitespace-nowrap">{{ potongan }}</span>
                                            </template>
                                        </template>
                                        <template v-else>-</template>
                                    </dd>
                                    <dd v-else class="text-base font-medium tabular-nums">{{ nilai }}</dd>
                                </div>
                            </dl>
                        </template>
                    </li>
                </ul>
            </section>

            <section>
                <h2 class="judul-kelompok">Pengumpulan</h2>

                <Kosong v-if="tagihan.length === 0" class="mt-3" judul="Belum ada paket bertarget" ikon="setoran" />

                <template v-else>
                    <!-- Satu batang kemajuan, sama dengan beranda operator.
                         Soal yang melebihi target tidak ikut dihitung. -->
                    <div class="kartu mt-3">
                        <div class="sm:flex sm:items-center sm:gap-6">
                            <p class="shrink-0 text-base">
                                <span class="angka-besar">{{ angka.terkumpul }}</span>
                                <span class="text-slate-600"> dari {{ angka.target }} soal terkumpul</span>
                            </p>
                            <div class="mt-3 flex grow items-center gap-3 sm:mt-0">
                                <div
                                    class="h-2.5 grow overflow-hidden rounded-full bg-slate-100"
                                    role="progressbar"
                                    :aria-valuenow="angka.terkumpul"
                                    aria-valuemin="0"
                                    :aria-valuemax="angka.target"
                                    aria-label="Soal terkumpul"
                                >
                                    <div class="h-full rounded-full bg-merek-700 transition-[width] duration-500" :style="{ width: persenSoal + '%' }" />
                                </div>
                                <span class="w-12 shrink-0 text-right text-base tabular-nums text-slate-600">{{ persenSoal }}%</span>
                            </div>
                        </div>
                        <!-- Perkiraan kertas kalau dicetak, lihat hitungKertas. -->
                        <p v-if="lembar > 0" class="mt-2 text-sm text-slate-500">
                            Setara {{ lembar.toLocaleString('id-ID') }} lembar kertas kalau dicetak
                        </p>
                    </div>

                    <KotakDaftar
                        class="mt-4"
                        judul="Paket"
                        :jumlah="sejenis.length"
                        satuan="paket"
                        :aktif="adaSaringan"
                        @atur-ulang="aturUlang"
                    >
                        <!-- Saringan di dalam kotak daftar sejak 15 Desember
                             2026, mengikuti Paket soal. Jenis ujian ikut
                             menyaring batang kemajuan dan angka di pilihan
                             status. Status, jenjang, dan cari hanya tabel. -->
                        <template #saringan>
                            <div
                                class="grid gap-x-4 gap-y-3 @xl:grid-cols-2"
                                :class="jenisAda.length > 1 ? '@4xl:grid-cols-[minmax(0,1fr)_auto_12rem_12rem]' : '@4xl:grid-cols-[2fr_1fr_1fr]'"
                            >
                                <IsianCari
                                    id="cari-setoran"
                                    v-model="cari"
                                    :class="{ '@xl:col-span-2 @4xl:col-span-1': jenisAda.length <= 1 }"
                                    placeholder="Guru, mapel, atau paket"
                                />
                                <div v-if="jenisAda.length > 1" class="min-w-0">
                                    <p class="label-kecil leading-6">Jenis ujian</p>
                                    <div class="segmen mt-2" role="group" aria-label="Jenis ujian">
                                        <button
                                            v-for="satu in ['semua', ...jenisAda]"
                                            :key="satu"
                                            type="button"
                                            class="segmen-butir grow justify-center"
                                            :class="{ 'segmen-pilih': jenis === satu }"
                                            :aria-pressed="jenis === satu"
                                            @click="jenis = satu"
                                        >
                                            {{ satu === 'semua' ? 'Semua' : sebutUjian(satu) }}
                                        </button>
                                    </div>
                                </div>
                                <!-- Angka per keadaan duduk di pilihannya, jadi tidak
                                     ditulis dua kali, keputusan 13 Oktober 2026. -->
                                <div class="min-w-0">
                                    <label for="saring-status" class="label-kecil">Status</label>
                                    <select id="saring-status" v-model="status" class="isian mt-2">
                                        <option v-for="[kunci, nama] in KEADAAN" :key="kunci" :value="kunci">
                                            {{ nama }} ({{ angka.jumlah[kunci] }})
                                        </option>
                                    </select>
                                </div>
                                <div class="min-w-0">
                                    <label for="saring-jenjang" class="label-kecil">Jenjang</label>
                                    <select id="saring-jenjang" v-model="jenjang" class="isian mt-2">
                                        <option value="semua">Semua jenjang</option>
                                        <option v-for="[angkaJenjang, nama] in jenjangAda" :key="angkaJenjang" :value="angkaJenjang">{{ nama }}</option>
                                    </select>
                                </div>
                            </div>
                        </template>

                        <p v-if="baris.length === 0" class="px-4 py-6 text-base text-slate-600 sm:px-5">
                            Tidak ada paket yang cocok.
                        </p>

                        <template v-else>
                        <!-- Di HP tiap paket satu kartu yang bisa diketuk.
                             Tabelnya mulai wadah 768 piksel, bukan layar md,
                             karena di 1024 dengan bilah samping terbuka
                             wadahnya 688 dan tabelnya meluap. -->
                        <DaftarGerak tag="ul" class="divide-y divide-slate-100 @3xl:hidden">
                            <li v-for="satu in tampil" :key="satu.id">
                                <Link :href="'/operator/paket/' + satu.id" class="tekan block px-4 py-3 hover:bg-slate-50 sm:px-5">
                                    <span class="flex items-start justify-between gap-3">
                                        <span class="min-w-0 text-base font-semibold">{{ satu.paket }}</span>
                                        <span class="flex shrink-0 items-center gap-1 text-sm font-medium text-merek-700">
                                            Lihat
                                            <Ikon nama="panah" kelas="h-4 w-4" />
                                        </span>
                                    </span>
                                    <span class="mt-2 flex flex-wrap items-center gap-1.5">
                                        <Lencana :warna="LENCANA[satu.status].warna">{{ LENCANA[satu.status].kata }}</Lencana>
                                        <Lencana v-if="satu.terlambat" warna="kuning">Terlambat</Lencana>
                                        <Lencana v-if="satu.disetujui" warna="hijau" centang>Disetujui</Lencana>
                                    </span>
                                    <span class="meta mt-2">
                                        <span v-for="isi in [satu.guru, satu.mapel, satu.tingkat, sebutUjian(satu.jenis_ujian)].filter(Boolean)" :key="isi">
                                            {{ isi }}
                                        </span>
                                    </span>
                                    <span class="mt-2 flex items-center gap-3 text-base tabular-nums">
                                        <span class="h-1.5 grow overflow-hidden rounded-full bg-slate-100">
                                            <span class="block h-full rounded-full" :class="WARNA_BATANG[satu.status]" :style="{ width: persen(satu) + '%' }" />
                                        </span>
                                        <span class="shrink-0 text-slate-600">{{ satu.jumlah_soal }}/{{ satu.minimal }} soal</span>
                                    </span>
                                </Link>
                            </li>
                        </DaftarGerak>

                        <div class="hidden @3xl:block">
                            <table class="w-full border-collapse text-left text-base">
                                <thead>
                                    <tr class="kepala-tabel [&>th]:py-0 [&>th:last-child]:pr-4">
                                        <th v-for="satu in KOLOM" :key="satu.kunci" :aria-sort="arahKolom(satu.kunci)">
                                            <button
                                                type="button"
                                                class="-mx-2 inline-flex min-h-11 items-center gap-1 rounded-md px-2 font-semibold hover:bg-slate-100"
                                                @click="urutLewat(satu)"
                                            >
                                                {{ satu.nama }}
                                                <span v-if="kolom === satu.kunci" aria-hidden="true">{{ naik ? '↑' : '↓' }}</span>
                                                <!-- Tanpa ini judul kolom terbaca tulisan biasa dan
                                                     operator tidak tahu bisa ditekan. -->
                                                <span v-else aria-hidden="true" class="text-slate-400">↕</span>
                                            </button>
                                        </th>
                                        <th class="w-px"><span class="sr-only">Tindakan</span></th>
                                    </tr>
                                </thead>

                                <DaftarGerak tag="tbody" class="divide-y divide-slate-100">
                                    <tr
                                        v-for="satu in tampil"
                                        :key="satu.id"
                                        class="hover:bg-slate-50 [&>td]:px-3 [&>td]:py-3 [&>td]:align-middle [&>td:first-child]:pl-5 [&>td:last-child]:pr-4"
                                    >
                                        <td class="whitespace-nowrap">{{ satu.tingkat ?? '-' }}</td>
                                        <td>{{ satu.guru }}</td>
                                        <td>
                                            <p class="font-semibold">{{ satu.paket }}</p>
                                            <p class="meta">
                                                <span v-for="isi in [satu.mapel, sebutUjian(satu.jenis_ujian)].filter(Boolean)" :key="isi">
                                                    {{ isi }}
                                                </span>
                                            </p>
                                        </td>
                                        <td class="whitespace-nowrap tabular-nums">
                                            <div class="flex items-center gap-2">
                                                <div class="h-1.5 w-14 overflow-hidden rounded-full bg-slate-100">
                                                    <div class="h-full rounded-full" :class="WARNA_BATANG[satu.status]" :style="{ width: persen(satu) + '%' }" />
                                                </div>
                                                {{ satu.jumlah_soal }}/{{ satu.minimal }}
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap">
                                            <div class="flex flex-col items-start gap-1">
                                                <Lencana :warna="LENCANA[satu.status].warna">{{ LENCANA[satu.status].kata }}</Lencana>
                                                <Lencana v-if="satu.terlambat" warna="kuning">Terlambat</Lencana>
                                                <Lencana v-if="satu.disetujui" warna="hijau" centang>Disetujui</Lencana>
                                            </div>
                                        </td>
                                        <td class="text-right">
                                            <Link :href="'/operator/paket/' + satu.id" class="tombol tombol-sekunder tombol-kecil">Lihat</Link>
                                        </td>
                                    </tr>
                                </DaftarGerak>
                            </table>
                        </div>

                        <KakiHalaman v-model:halaman="halaman" v-model:per="per" :awal="awal" :tampil="tampil.length" :jumlah="baris.length" :jumlah-halaman="jumlahHalaman" satuan="paket" />
                        </template>
                    </KotakDaftar>
                </template>
            </section>
        </div>
    </Utama>
</template>
