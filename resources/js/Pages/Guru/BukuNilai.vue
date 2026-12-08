<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import KartuPopup from '../../Komponen/KartuPopup.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { layarSm } from '../../layar.js'
import {
    bacaAntrean, buangTerkirim, harian, hitung, keNilai, nilaiHarian, saringAngka, simpanAntrean, tambahAntrean,
} from '../../nilai.js'
import { sebutUjian } from '../../sebutan.js'
import { tanya } from '../../tanya.js'

// Buku nilai satu mapel di satu kelas, PRD bagian 7.11.
//
// Nilai diisi satu kolom sekali buka, seperti koreksi esai per soal: pilih
// kolomnya, lalu satu isian per siswa dan Enter turun ke siswa berikutnya.
// Satu susunan cukup untuk HP 360 piksel dan laptop, tanpa tabel yang harus
// digeser ke samping.
//
// Tiap ketikan masuk antrean, dikirim sekaligus 800 ms sesudah guru berhenti
// mengetik, dan disimpan di perangkat sampai server menerimanya. Jaringan
// sekolah sering mati, dan angka yang sudah diketik tidak boleh hilang.
const props = defineProps({
    buku: { type: Object, required: true },
    kolom: { type: Array, required: true },
    baris: { type: Array, required: true },
    pemegang: { type: Boolean, required: true },
    bolehUbah: { type: Boolean, required: true },
    belumBisaKirim: { type: Object, required: true },
})

const TAB = [
    { nilai: 'isi', kata: 'Isi nilai' },
    { nilai: 'ringkasan', kata: 'Ringkasan' },
    { nilai: 'aturan', kata: 'Aturan' },
]
const tab = ref('isi')
// Buku yang tidak bisa diubah, termasuk sesudah Kirim akhir ditekan di
// halaman ini, hanya punya Ringkasan.
const tabTampil = computed(() => (props.bolehUbah ? tab.value : 'ringkasan'))

// Kolom harian ditulis sebagai teks nomornya, UTS dan UAS dengan namanya,
// sama dengan yang dikirim ke server.
const pilihanKolom = computed(() => [
    ...props.kolom.map((satu) => ({ nilai: String(satu.id), nama: satu.nama })),
    { nilai: 'uts', nama: sebutUjian('UTS') },
    { nilai: 'uas', nama: sebutUjian('UAS') },
])
const kolomAktif = ref(pilihanKolom.value[0].nilai)
const kolomUjian = computed(() => kolomAktif.value === 'uts' || kolomAktif.value === 'uas')
// Kolom ulangan harian terisi dari ulangannya seperti UTS, tetapi tetap kolom
// harian yang namanya boleh diganti.
const kolomUlangan = computed(() => props.kolom.some((satu) => satu.ulangan && String(satu.id) === kolomAktif.value))
const dariUjian = computed(() => kolomUjian.value || kolomUlangan.value)

function ujianAktif(satu) {
    return kolomUjian.value
        ? satu[kolomAktif.value]
        : (satu.ulangan[kolomAktif.value] ?? { aplikasi: null, menunggu: false })
}

const antrean = ref(bacaAntrean(props.buku.id))
const keadaan = ref('')
let jeda = null
let mengirim = false

function nilaiServer(satu, kolom) {
    return kolom === 'uts' || kolom === 'uas' ? satu[kolom].ganti : (satu.harian[kolom] ?? null)
}

function nilaiTampil(satu, kolom) {
    const tunggu = antrean.value.find((butir) => butir.siswa_id === satu.siswa_id && butir.kolom === kolom)

    return tunggu ? tunggu.nilai : nilaiServer(satu, kolom)
}

// Baris dengan angka yang belum terkirim ikut dihitung, supaya ringkasan
// langsung berubah saat guru mengetik.
const barisEfektif = computed(() => props.baris.map((satu) => {
    const salinan = { ...satu, harian: { ...satu.harian }, uts: { ...satu.uts }, uas: { ...satu.uas } }

    antrean.value.filter((butir) => butir.siswa_id === satu.siswa_id).forEach((butir) => {
        if (butir.kolom === 'uts' || butir.kolom === 'uas') {
            salinan[butir.kolom].ganti = butir.nilai
        } else if (butir.nilai === null) {
            delete salinan.harian[butir.kolom]
        } else {
            salinan.harian[butir.kolom] = butir.nilai
        }
    })

    return salinan
}))

const ringkasan = computed(() => barisEfektif.value.map((satu) => ({
    ...satu,
    rataHarian: harian(Object.values(nilaiHarian(satu)), props.kolom.length),
    ...hitung(props.buku, satu, props.kolom.length, 'akhir'),
})))

function angka(nilai) {
    return nilai === null || nilai === undefined ? '-' : Math.round(nilai * 10) / 10
}

function ketik(satu, kejadian) {
    const teks = saringAngka(kejadian.target.value)

    kejadian.target.value = teks
    antrean.value = tambahAntrean(antrean.value, { siswa_id: satu.siswa_id, kolom: kolomAktif.value, nilai: keNilai(teks) })
    simpanAntrean(props.buku.id, antrean.value)
    keadaan.value = ''
    jadwalkan()
}

function jadwalkan(tunda = 800) {
    clearTimeout(jeda)
    jeda = setTimeout(kirim, tunda)
}

function kirim() {
    if (mengirim || ! antrean.value.length) {
        return
    }

    mengirim = true
    keadaan.value = 'menyimpan'

    // Paling banyak 200 sekali kirim, di bawah batas 500 milik server. Sisanya
    // menyusul di putaran berikutnya.
    const dikirim = antrean.value.slice(0, 200)

    router.post('/guru/nilai/' + props.buku.id + '/isi', { perubahan: dikirim }, {
        preserveScroll: true,
        preserveState: true,
        showProgress: false,
        onSuccess: () => {
            antrean.value = buangTerkirim(antrean.value, dikirim)
            simpanAntrean(props.buku.id, antrean.value)
            keadaan.value = 'tersimpan'
        },
        // Ditolak validasi berarti tidak akan pernah diterima, jadi dibuang
        // supaya tidak dikirim ulang selamanya.
        onError: () => {
            antrean.value = buangTerkirim(antrean.value, dikirim)
            simpanAntrean(props.buku.id, antrean.value)
            keadaan.value = ''
        },
        // False supaya Inertia tidak meneruskannya sebagai galat. Antreannya
        // tetap di perangkat dan dicoba lagi sepuluh detik kemudian.
        onNetworkError: () => {
            keadaan.value = 'terputus'
            jadwalkan(10000)

            return false
        },
        onFinish: () => {
            mengirim = false

            if (antrean.value.length && keadaan.value !== 'terputus') {
                jadwalkan()
            }
        },
    })
}

// Antrean yang tertinggal dari kunjungan sebelumnya dikirim begitu halaman
// dibuka, tetapi hanya di buku yang masih boleh diubah.
onMounted(() => {
    if (props.bolehUbah && antrean.value.length) {
        jadwalkan(0)
    }
})
onBeforeUnmount(() => clearTimeout(jeda))

// Enter turun ke siswa berikutnya, seperti di Excel.
const kotak = ref([])

function turun(urut) {
    const berikut = kotak.value[urut + 1]

    if (berikut) {
        berikut.focus()
        berikut.select()
    } else {
        kotak.value[urut]?.blur()
    }
}

function keteranganUjian(satu) {
    const ujian = ujianAktif(satu)

    if (ujian.menunggu) return 'Menunggu koreksi esai'
    if (ujian.aplikasi === null) return 'Belum ada nilai ujian'

    return 'Dari ujian ' + angka(ujian.aplikasi)
}

// Kolom harian.
const popupKolom = ref(null)
const isianKolom = useForm({ nama: '' })

function tambahKolom() {
    isianKolom.clearErrors()
    isianKolom.nama = 'Harian ' + (props.kolom.length + 1)
    popupKolom.value = { baru: true }
}

function ubahKolom() {
    const satu = props.kolom.find((kolom) => String(kolom.id) === kolomAktif.value)

    isianKolom.clearErrors()
    isianKolom.nama = satu.nama
    popupKolom.value = satu
}

function simpanKolom() {
    const alamat = '/guru/nilai/' + props.buku.id + '/kolom'
    const sesudah = { preserveScroll: true, onSuccess: () => (popupKolom.value = null) }

    if (popupKolom.value.baru) {
        isianKolom.post(alamat, {
            ...sesudah,
            onSuccess: () => {
                popupKolom.value = null
                kolomAktif.value = String(props.kolom.at(-1).id)
            },
        })
    } else {
        isianKolom.put(alamat + '/' + popupKolom.value.id, sesudah)
    }
}

async function hapusKolom() {
    const satu = popupKolom.value

    popupKolom.value = null

    if (await tanya('Hapus kolom ' + satu.nama + ' beserta semua nilainya?', { tombol: 'Hapus', bahaya: true })) {
        router.delete('/guru/nilai/' + props.buku.id + '/kolom/' + satu.id, {
            preserveScroll: true,
            onSuccess: () => (kolomAktif.value = pilihanKolom.value[0].nilai),
        })
    }
}

// Kalimat capaian satu siswa.
const popupCapaian = ref(null)
const isianCapaian = useForm({ siswa_id: null, deskripsi: '' })

function bukaCapaian(satu) {
    if (! props.bolehUbah) {
        return
    }

    isianCapaian.clearErrors()
    isianCapaian.siswa_id = satu.siswa_id
    isianCapaian.deskripsi = satu.deskripsi ?? ''
    popupCapaian.value = satu
}

function simpanCapaian(otomatis = false) {
    if (otomatis) {
        isianCapaian.deskripsi = ''
    }

    isianCapaian.post('/guru/nilai/' + props.buku.id + '/capaian', {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => (popupCapaian.value = null),
    })
}

// Aturan buku.
const isianAturan = useForm({
    bobot_harian: props.buku.bobot.harian,
    bobot_uts: props.buku.bobot.uts,
    bobot_uas: props.buku.bobot.uas,
    batas_atas: props.buku.batas_atas,
    batas_bawah: props.buku.batas_bawah,
    kalimat_atas: props.buku.kalimat_atas ?? '',
    kalimat_tengah: props.buku.kalimat_tengah ?? '',
    kalimat_bawah: props.buku.kalimat_bawah ?? '',
})
const jumlahBobot = computed(() => ['bobot_harian', 'bobot_uts', 'bobot_uas']
    .reduce((jumlah, kunci) => jumlah + (Number(isianAturan[kunci]) || 0), 0))

function simpanAturan() {
    isianAturan.put('/guru/nilai/' + props.buku.id + '/aturan', { preserveScroll: true, preserveState: true })
}

// Kirim ke wali kelas.
const KIRIM = {
    tengah: 'Kirim nilai tengah semester ke wali kelas? Nilai saat ini dibekukan untuk rapor tengah semester, dan buku ini tetap bisa diisi.',
    akhir: 'Kirim nilai akhir semester ke wali kelas? Sesudah dikirim buku ini terkunci sampai wali kelas mengembalikannya.',
}

function alasanKirim(jenis) {
    return antrean.value.length ? 'Tunggu sampai tersimpan.' : props.belumBisaKirim[jenis]
}

async function kirimKeWali(jenis) {
    if (await tanya(KIRIM[jenis], { tombol: 'Kirim' })) {
        router.post('/guru/nilai/' + props.buku.id + '/kirim', { jenis }, { preserveScroll: true })
    }
}

// Hanya mulai 640 piksel, supaya papan ketik HP tidak langsung menutupi daftar
// begitu kolom dipilih.
function fokusPertama() {
    if (layarSm.value) {
        nextTick(() => kotak.value[0]?.focus())
    }
}
</script>

<template>
    <!-- Kelas ikut di judul, karena keterangan disembunyikan di HP dan guru
         yang memegang beberapa kelas harus tahu buku mana yang terbuka. -->
    <Utama atas-judul="Nilai" :judul="buku.mapel + ' ' + buku.kelas" :keterangan="pemegang ? '' : (buku.guru ?? 'Belum dipegang guru')" :lebar="tabTampil === 'ringkasan' ? 'max-w-none' : 'max-w-3xl'">
        <template #status>
            <span v-if="buku.akhir" class="pil">Terkirim</span>
            <span v-else-if="keadaan === 'menyimpan'" class="pil">Menyimpan</span>
            <span v-else-if="keadaan === 'tersimpan' && ! antrean.length" class="pil">Tersimpan</span>
        </template>

        <template #aksi>
            <Link :href="pemegang ? '/guru/nilai' : '/guru/rapor/' + buku.kelas_id" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali
            </Link>
        </template>

        <p v-if="keadaan === 'terputus'" class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-base text-amber-900">
            Belum terkirim, jaringan terputus. Nilai aman di perangkat ini.
        </p>

        <p v-if="pemegang && buku.akhir" class="mb-4 rounded-xl bg-slate-100 px-4 py-3 text-base text-slate-700">
            Sudah dikirim ke wali kelas. Minta wali kelas mengembalikannya kalau ada yang perlu diperbaiki.
        </p>

        <div v-if="bolehUbah" class="mb-4 grid w-full grid-cols-3 sm:inline-grid sm:w-auto" role="group" aria-label="Tampilan">
            <button
                v-for="satu in TAB"
                :key="satu.nilai"
                type="button"
                class="tombol tombol-kecil rounded-none px-3 first:rounded-l-tombol last:rounded-r-tombol not-first:-ml-px max-[359px]:px-2 max-[359px]:text-sm sm:min-w-36"
                :class="tab === satu.nilai ? 'tombol-utama border border-merek-700' : 'tombol-sekunder'"
                :aria-pressed="tab === satu.nilai"
                @click="tab = satu.nilai"
            >
                {{ satu.kata }}
            </button>
        </div>

        <Kosong v-if="! baris.length" judul="Belum ada siswa di kelas ini" ikon="siswa">
            Operator belum memasukkan siswa {{ buku.kelas }}.
        </Kosong>

        <!-- Isi nilai, satu kolom sekali buka. -->
        <template v-else-if="tabTampil === 'isi'">
            <div class="kartu">
                <label for="pilih-kolom" class="text-base font-medium">Kolom</label>
                <div class="mt-2 flex flex-col gap-2 sm:flex-row">
                    <select id="pilih-kolom" v-model="kolomAktif" class="isian" @change="fokusPertama">
                        <option v-for="satu in pilihanKolom" :key="satu.nilai" :value="satu.nilai">{{ satu.nama }}</option>
                    </select>
                    <div class="flex gap-2">
                        <button v-if="! kolomUjian" type="button" class="tombol tombol-sekunder tombol-kecil grow whitespace-nowrap sm:grow-0" @click="ubahKolom">Ubah nama</button>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil grow whitespace-nowrap sm:grow-0" @click="tambahKolom">
                            <Ikon nama="tambah" kelas="h-5 w-5" />
                            Kolom baru
                        </button>
                    </div>
                </div>
                <p v-if="dariUjian" class="mt-2 text-base text-slate-600">
                    Terisi dari ujian. Ketik angka hanya untuk mengganti, misalnya hasil remedial.
                </p>
            </div>

            <ol class="daftar mt-4">
                <li
                    v-for="(satu, urut) in baris"
                    :key="satu.siswa_id"
                    class="flex min-h-14 items-center justify-between gap-3 px-5 py-2"
                >
                    <label :for="'nilai-' + satu.siswa_id" class="min-w-0">
                        <span class="block">
                            <span class="tabular-nums text-slate-400">{{ satu.nomor_absen ?? urut + 1 }}.</span>
                            {{ satu.nama }}
                        </span>
                        <span v-if="dariUjian" class="block text-sm text-slate-600">
                            {{ keteranganUjian(satu) }}<template v-if="nilaiTampil(satu, kolomAktif) !== null"> · diganti</template>
                        </span>
                    </label>
                    <input
                        :id="'nilai-' + satu.siswa_id"
                        :ref="(el) => (kotak[urut] = el)"
                        type="text"
                        inputmode="numeric"
                        maxlength="3"
                        autocomplete="off"
                        class="isian min-h-11 w-20 shrink-0 px-2 py-1 text-center tabular-nums"
                        :placeholder="dariUjian && ujianAktif(satu).aplikasi !== null ? String(angka(ujianAktif(satu).aplikasi)) : ''"
                        :value="nilaiTampil(satu, kolomAktif) ?? ''"
                        @input="ketik(satu, $event)"
                        @keydown.enter.prevent="turun(urut)"
                    >
                </li>
            </ol>
        </template>

        <!-- Ringkasan, dan satu satunya tampilan untuk wali kelas. -->
        <div v-else-if="tabTampil === 'ringkasan'" class="wadah-tabel">
            <table class="tabel-hp w-full border-collapse text-left text-base">
                <thead>
                    <tr class="kepala-tabel">
                        <th>Nama</th>
                        <th class="w-20">Harian</th>
                        <th class="w-20">{{ sebutUjian('UTS') }}</th>
                        <th class="w-20">{{ sebutUjian('UAS') }}</th>
                        <th class="w-20">Akhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr
                        v-for="satu in ringkasan"
                        :key="satu.siswa_id"
                        class="[&>td]:px-3 [&>td]:py-3 [&>td:first-child]:pl-5 [&>td:last-child]:pr-5"
                        :class="{ 'cursor-pointer hover:bg-slate-50': bolehUbah }"
                        @click="bukaCapaian(satu)"
                    >
                        <td>
                            <span class="font-medium">{{ satu.nama }}</span>
                            <span class="mt-0.5 block text-sm text-slate-600">
                                {{ satu.deskripsi ?? 'Kalimat capaian belum ditulis' }}
                            </span>
                        </td>
                        <td class="tabular-nums" data-label="Harian">{{ angka(satu.rataHarian) }}</td>
                        <td class="tabular-nums" data-label="UTS">{{ angka(satu.uts.ganti ?? satu.uts.aplikasi) }}</td>
                        <td class="tabular-nums" data-label="UAS">{{ angka(satu.uas.ganti ?? satu.uas.aplikasi) }}</td>
                        <td class="font-semibold tabular-nums" data-label="Akhir">{{ angka(satu.nilai) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Aturan buku. -->
        <form v-else class="kartu space-y-6" @submit.prevent="simpanAturan">
            <fieldset>
                <legend class="text-base font-medium">Bobot</legend>
                <div class="mt-2 grid grid-cols-3 gap-3">
                    <Isian v-model="isianAturan.bobot_harian" label="Harian" />
                    <Isian v-model="isianAturan.bobot_uts" :label="sebutUjian('UTS')" />
                    <Isian v-model="isianAturan.bobot_uas" :label="sebutUjian('UAS')" />
                </div>
                <p class="mt-2 text-base tabular-nums" :class="jumlahBobot === 100 ? 'text-slate-600' : 'text-red-700'">
                    Jumlah {{ jumlahBobot }} dari 100
                </p>
                <p v-if="isianAturan.errors.bobot_harian" class="mt-1 text-base text-red-700">{{ isianAturan.errors.bobot_harian }}</p>
            </fieldset>

            <fieldset class="space-y-4">
                <legend class="text-base font-medium">Kalimat capaian</legend>
                <div class="grid grid-cols-2 gap-3">
                    <Isian v-model="isianAturan.batas_atas" label="Batas atas" :kesalahan="isianAturan.errors.batas_atas" />
                    <Isian v-model="isianAturan.batas_bawah" label="Batas bawah" :kesalahan="isianAturan.errors.batas_bawah" />
                </div>
                <Isian
                    v-for="[kunci, label] in [
                        ['kalimat_atas', 'Nilai ' + isianAturan.batas_atas + ' ke atas'],
                        ['kalimat_tengah', 'Nilai ' + isianAturan.batas_bawah + ' sampai ' + (isianAturan.batas_atas - 1)],
                        ['kalimat_bawah', 'Nilai di bawah ' + isianAturan.batas_bawah],
                    ]"
                    :key="kunci"
                    v-slot="{ id, salah }"
                    v-model="isianAturan[kunci]"
                    :label="label"
                    :kesalahan="isianAturan.errors[kunci]"
                >
                    <textarea :id="id" v-model="isianAturan[kunci]" rows="2" maxlength="500" class="isian mt-2" :class="{ 'isian-salah': salah }" />
                </Isian>
            </fieldset>

            <button type="submit" class="tombol tombol-utama w-full sm:w-auto" :disabled="isianAturan.processing || jumlahBobot !== 100">
                Simpan aturan
            </button>
        </form>

        <template v-if="pemegang && ! buku.akhir" #kaki>
            <!-- Dua tombol sebaris di HP, dengan kata semester disembunyikan,
                 supaya bilah bawahnya tidak memakan sepertiga layar. -->
            <p v-if="alasanKirim('akhir')" class="mb-2 text-sm text-slate-600 sm:hidden">{{ alasanKirim('akhir') }}</p>
            <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center sm:justify-end">
                <p v-if="alasanKirim('akhir')" class="hidden text-sm text-slate-600 sm:mr-auto sm:block">{{ alasanKirim('akhir') }}</p>
                <Lencana v-if="buku.tengah" warna="biru" class="self-center justify-self-start">Tengah semester terkirim</Lencana>
                <button
                    v-else
                    type="button"
                    class="tombol tombol-sekunder px-3"
                    :disabled="Boolean(alasanKirim('tengah'))"
                    @click="kirimKeWali('tengah')"
                >
                    Kirim tengah<span class="max-sm:hidden">&nbsp;semester</span>
                </button>
                <button
                    type="button"
                    class="tombol tombol-utama px-3"
                    :disabled="Boolean(alasanKirim('akhir'))"
                    @click="kirimKeWali('akhir')"
                >
                    Kirim akhir<span class="max-sm:hidden">&nbsp;semester</span>
                </button>
            </div>
        </template>

        <KartuPopup v-if="popupKolom" @tutup="popupKolom = null">
            <template #judul>
                <h2 class="mb-4 text-lg font-semibold">{{ popupKolom.baru ? 'Kolom baru' : 'Ubah kolom' }}</h2>
            </template>

            <form id="isian-kolom" @submit.prevent="simpanKolom">
                <Isian v-model="isianKolom.nama" label="Nama kolom" placeholder="Tugas 1" :kesalahan="isianKolom.errors.nama" />
            </form>

            <!-- Kolom ulangan milik pemegang buku dibuat lagi begitu buku
                 dibuka, jadi tidak bisa dihapus. Kolom ulangan guru lain yang
                 terlanjur masuk bisa. -->
            <div v-if="! popupKolom.baru && popupKolom.bisa_dihapus" class="mt-4 border-t border-slate-200 pt-2">
                <button type="button" class="tombol tombol-bahaya tombol-kecil" @click="hapusKolom">Hapus kolom</button>
            </div>

            <template #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="popupKolom = null">Batal</button>
                <button type="submit" form="isian-kolom" class="tombol tombol-utama" :disabled="isianKolom.processing">Simpan</button>
            </template>
        </KartuPopup>

        <KartuPopup v-if="popupCapaian" @tutup="popupCapaian = null">
            <template #judul>
                <h2 class="mb-4 text-lg font-semibold">Capaian {{ popupCapaian.nama }}</h2>
            </template>

            <form id="isian-capaian" @submit.prevent="simpanCapaian()">
                <Isian v-slot="{ id, salah }" v-model="isianCapaian.deskripsi" label="Kalimat untuk siswa ini" :kesalahan="isianCapaian.errors.deskripsi">
                    <textarea
                        :id="id"
                        v-model="isianCapaian.deskripsi"
                        rows="3"
                        maxlength="500"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                        :placeholder="hitung({ ...buku }, { ...popupCapaian, deskripsi: null }, kolom.length, 'akhir').deskripsi ?? ''"
                    />
                </Isian>
            </form>

            <div v-if="popupCapaian.deskripsi" class="mt-4 border-t border-slate-200 pt-2">
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="simpanCapaian(true)">Pakai kalimat otomatis</button>
            </div>

            <template #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="popupCapaian = null">Batal</button>
                <button type="submit" form="isian-capaian" class="tombol tombol-utama" :disabled="isianCapaian.processing">Simpan</button>
            </template>
        </KartuPopup>
    </Utama>
</template>
