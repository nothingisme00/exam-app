<script setup>
import { useForm } from '@inertiajs/vue3'
import { computed, nextTick, onMounted, ref, shallowRef, useTemplateRef, watch } from 'vue'
import { kecilkanGambar } from '../gambar.js'
import { gantiJenis, hapusPilihan, kunciTerpilih, lembarKosong, PALING_SEDIKIT, tahanPosisi, tandaiKunci, yangKurang } from '../soal/lembar.js'
import { bisaDitulis, ketikKecil, tempelTeks } from '../soal/tempel.js'
import PapanRumus from './PapanRumus.vue'
import PratinjauSiswa from './PratinjauSiswa.vue'

const props = defineProps({
    paketId: { type: Number, required: true },
    nomorBerikut: { type: Number, required: true },
    acakPilihan: { type: Boolean, default: false },
    cerita: { type: Array, default: () => [] },
    target: { type: Number, default: null },
    // Soal tersimpan yang dipilih dari papan nomor, lengkap dengan nomornya.
    // Selama terisi, pratinjau menampilkan soal itu, bukan isian formulir.
    lihat: { type: Object, default: null },
})

const emit = defineEmits(['mengetik'])

// Huruf mengikuti kebiasaan naskah ujian, dan jumlahnya dibatasi lima supaya
// tetap sama dengan template Excel. Dua jalur input harus menghasilkan soal
// yang bentuknya sama persis.
const HURUF = ['A', 'B', 'C', 'D', 'E']
const PALING_BANYAK = 5

const JENIS = { pg: 'Pilihan ganda', pgk: 'PG kompleks', esai: 'Esai' }

const isian = useForm({ ...lembarKosong(), cerita: '', gambar_cerita: null })
const gambarBaru = ref(null)
const menyiapkanGambar = ref(false)

// Cerita untuk beberapa soal ditulis di formulir ini juga, lalu tersimpan
// bersama soal pertamanya. Sesudah itu ceritanya tetap menempel untuk soal
// berikutnya sampai guru menekan Selesai. Dulu cerita ditulis di kotak
// terpisah lalu dipilih dari daftar, dan pemilik produk menilainya terlalu
// banyak langkah untuk guru.
const pakaiCerita = ref(false)
const gambarCeritaBaru = ref(null)
const menyiapkanGambarCerita = ref(false)

const ceritaAktif = computed(() => props.cerita.find((satu) => satu.id === isian.stimulus_id) ?? null)

const berpilihan = computed(() => isian.jenis !== 'esai')
const ganda = computed(() => isian.jenis === 'pgk')
const bolehTambah = computed(() => isian.pilihan.length < PALING_BANYAK)
const bolehHapus = computed(() => isian.pilihan.length > PALING_SEDIKIT)
const kurang = computed(() => (pakaiCerita.value && ! ceritaAktif.value && ! isian.cerita.trim()
    ? 'Tulis ceritanya'
    : yangKurang(isian)))

// Di layar selebar laptop pratinjau selalu tampil di kolom kanan. Di layar
// yang lebih sempit ia baru dibuka kalau diminta, supaya form tidak memanjang.
const pratinjauTerbuka = ref(false)

const ceritaDari = (id) => props.cerita.find((satu) => satu.id === id) ?? null

const pratinjau = computed(() => props.lihat
    ? {
        jenis: props.lihat.jenis,
        teks: props.lihat.teks,
        pilihan: props.lihat.pilihan.map((satu) => satu.teks),
        gambar: props.lihat.gambar,
        nomor: props.lihat.nomor,
        stimulus: ceritaDari(props.lihat.stimulus_id),
    }
    : {
        jenis: isian.jenis,
        teks: isian.teks,
        pilihan: isian.pilihan,
        gambar: gambarBaru.value,
        nomor: props.nomorBerikut,
        stimulus: ! pakaiCerita.value
            ? null
            : (ceritaAktif.value ?? (isian.cerita.trim() ? { teks: isian.cerita, gambar: gambarCeritaBaru.value } : null)),
    })

// Di layar sempit pratinjau tertutup, jadi dibuka sendiri begitu guru memilih
// nomor. Begitu guru mengetik lagi, pratinjau kembali ke isian formulir.
//
// Di bawah 1280 piksel pratinjau tidak di samping daftar soal, jadi soal yang
// diketuk di daftar tampil jauh di atas layar. Tanpa digulir ke sana, guru
// di HP mengira ketukannya tidak berbuat apa apa.
const kotakPratinjau = useTemplateRef('kotakPratinjau')

watch(() => props.lihat, async (satu) => {
    if (! satu) {
        return
    }

    pratinjauTerbuka.value = true

    if (! window.matchMedia('(min-width: 80rem)').matches) {
        await nextTick()
        kotakPratinjau.value?.scrollIntoView({ block: 'start', behavior: 'smooth' })
    }
})

// Gembok dan hapus per pilihan jarang dipakai dan menghimpit kotak pilihan
// sampai tinggal 78 piksel di HP 320 piksel. Di HP keduanya baru muncul
// lewat tautan Tahan atau hapus pilihan. Di layar lebar selalu tampil.
const aturPilihan = ref(false)

watch(() => isian.data(), () => emit('mengetik'), { deep: true })

// Cerita yang sedang menempel bisa dihapus dari daftar soal. Formulirnya
// kembali ke cerita baru, bukan menunjuk cerita yang sudah tidak ada.
watch(() => props.cerita, () => {
    if (isian.stimulus_id && ! ceritaAktif.value) {
        isian.stimulus_id = null
    }
})

// Kursor langsung di kotak pertanyaan. Guru yang mengetik puluhan soal tidak
// perlu meraih tetikus tiap kali lembar berikutnya terbuka.
const kotakTeks = useTemplateRef('kotakTeks')
const kotakGambar = useTemplateRef('kotakGambar')

onMounted(() => kotakTeks.value?.focus())

// Papan simbol rumus diingat terbuka atau tertutup per perangkat, dibaca di
// setup supaya tidak berkedip. Mulai tertutup, karena guru mapel tanpa rumus
// tidak perlu melihat dua puluhan tombol simbol.
const KUNCI_PAPAN = 'papan-rumus'
const papanRumus = ref(bacaPapan())
const arahKetik = ref(null)
const kotakAktif = shallowRef(null)
const peringatanTempel = ref(null)

function bacaPapan() {
    try {
        return localStorage.getItem(KUNCI_PAPAN) === '1'
    } catch {
        return false
    }
}

function aturPapan(buka) {
    papanRumus.value = buka
    arahKetik.value = null

    try {
        localStorage.setItem(KUNCI_PAPAN, buka ? '1' : '0')
    } catch {
        // Diabaikan. Papannya hanya tidak diingat sampai halaman berikutnya.
    }
}

// Simbol dari papan masuk ke kotak yang terakhir dipilih guru, atau ke kotak
// soal kalau kotak itu sudah hilang, misalnya pilihannya baru dihapus.
const kotakTujuan = () => (kotakAktif.value?.isConnected ? kotakAktif.value : kotakTeks.value)

function catatKotak(peristiwa) {
    if (bisaDitulis(peristiwa.target)) {
        kotakAktif.value = peristiwa.target
    }
}

// Papan klip yang hanya berisi gambar, misalnya tangkapan layar rumus
// bertumpuk, jadi gambar soal atau gambar cerita. Kalau ada teksnya juga,
// seperti sel Excel yang ikut membawa gambar, yang dipakai teksnya.
function tempel(peristiwa) {
    const data = peristiwa.clipboardData
    const gambar = [...data.files].find((satu) => satu.type.startsWith('image/'))

    if (gambar && bisaDitulis(peristiwa.target) && ! data.getData('text/plain').trim()) {
        peristiwa.preventDefault()
        peristiwa.target.id === 'cerita' ? pasangGambarCerita(gambar) : pasangGambar(gambar)

        return
    }

    peringatanTempel.value = tempelTeks(peristiwa)?.peringatan ?? null
}

function tambahPilihan() {
    if (bolehTambah.value) {
        isian.pilihan.push('')
    }
}

function pilihGambar(peristiwa) {
    if (peristiwa.target.files[0]) {
        pasangGambar(peristiwa.target.files[0])
    }
}

async function pasangGambar(asli) {
    menyiapkanGambar.value = true
    isian.gambar = await kecilkanGambar(asli)
    gambarBaru.value = URL.createObjectURL(isian.gambar)
    menyiapkanGambar.value = false
}

function buangGambar() {
    isian.gambar = null
    gambarBaru.value = null

    if (kotakGambar.value) {
        kotakGambar.value.value = ''
    }
}

function pilihGambarCerita(peristiwa) {
    if (peristiwa.target.files[0]) {
        pasangGambarCerita(peristiwa.target.files[0])
    }
}

async function pasangGambarCerita(asli) {
    menyiapkanGambarCerita.value = true
    isian.gambar_cerita = await kecilkanGambar(asli)
    gambarCeritaBaru.value = URL.createObjectURL(isian.gambar_cerita)
    menyiapkanGambarCerita.value = false
}

function kosongkanCeritaBaru() {
    isian.cerita = ''
    isian.gambar_cerita = null
    gambarCeritaBaru.value = null
}

// Mematikan sakelar melepas cerita dari soal berikutnya. Cerita yang sudah
// tersimpan tetap ada beserta soal soalnya.
function aturCerita(nyala) {
    pakaiCerita.value = nyala

    if (! nyala) {
        isian.stimulus_id = null
        kosongkanCeritaBaru()
    }
}

// Dari tautan Tambah soal di judul cerita pada daftar soal.
function pasangCerita(id) {
    aturCerita(true)
    isian.stimulus_id = id
    kotakTeks.value?.scrollIntoView({ block: 'center' })
    kotakTeks.value?.focus({ preventScroll: true })
}

// Dibaca tombol Kirim di halaman paket. Soal yang setengah ditulis hilang
// begitu paketnya terkirim, jadi Kirim menunggu formulir ini kosong.
const adaIsian = computed(() => Boolean(isian.teks.trim()
    || isian.pilihan.some((teks) => teks.trim())
    || gambarBaru.value
    || (pakaiCerita.value && ! isian.stimulus_id && (isian.cerita.trim() || gambarCeritaBaru.value))))

defineExpose({ pasangCerita, adaIsian })

// Inertia memakai ulang komponen halaman yang namanya sama, jadi sesudah
// menyimpan isian lamanya masih menempel. Tanpa dikosongkan sendiri, guru
// akan mengetik soal berikutnya di atas soal yang baru saja dia simpan.
//
// Jenis soal dan skor esai sengaja dibiarkan. Guru yang menulis dua puluh
// pilihan ganda berturut turut tidak perlu memilih jenisnya dua puluh kali.
function lembarBerikutnya() {
    const kosong = lembarKosong(isian.jenis)

    isian.clearErrors()
    isian.teks = kosong.teks
    isian.pilihan = kosong.pilihan
    isian.kunci = ganda.value ? [] : null
    isian.tetap = []
    buangGambar()
    peringatanTempel.value = null
    arahKetik.value = null
    kotakTeks.value?.focus()
}

function simpan() {
    if (kurang.value || isian.processing || menyiapkanGambar.value || menyiapkanGambarCerita.value) {
        return
    }

    const ceritaBaru = pakaiCerita.value && ! isian.stimulus_id

    isian.post('/guru/paket/' + props.paketId + '/soal', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: (halaman) => {
            // Cerita baru selalu yang terakhir dibuat, jadi paling akhir di
            // daftar. Soal berikutnya langsung memakainya.
            if (ceritaBaru) {
                isian.stimulus_id = halaman.props.cerita.at(-1)?.id ?? null
                kosongkanCeritaBaru()
            }

            lembarBerikutnya()
        },
    })
}
</script>

<template>
    <div class="gap-6 xl:grid xl:grid-cols-[minmax(0,1fr)_22rem] xl:items-start">
        <form
            class="kartu space-y-6 xl:col-start-1 xl:row-start-1"
            @submit.prevent="simpan"
            @keydown.ctrl.enter.prevent="simpan"
            @keydown.meta.enter.prevent="simpan"
            @paste="tempel"
            @focusin="catatKotak"
            @beforeinput="ketikKecil($event, arahKetik)"
        >
            <div class="grid grid-cols-3 gap-1.5 sm:flex sm:flex-wrap sm:gap-2" role="group" aria-label="Jenis soal">
                <button
                    v-for="(nama, kunci) in JENIS"
                    :key="kunci"
                    type="button"
                    class="tombol tombol-kecil tombol-pil px-2 text-center text-sm leading-tight sm:px-4 sm:text-base"
                    :class="isian.jenis === kunci ? 'tombol-utama' : 'tombol-sekunder'"
                    :aria-pressed="isian.jenis === kunci"
                    @click="gantiJenis(isian, kunci)"
                >
                    {{ nama }}
                </button>
            </div>

            <!-- Cerita sengaja tidak dilepas sesudah menyimpan, karena guru
                 biasanya menulis beberapa soal untuk satu cerita. -->
            <div class="space-y-3">
                <label class="flex min-h-11 w-fit cursor-pointer items-center gap-3">
                    <input
                        type="checkbox"
                        role="switch"
                        class="sakelar"
                        :checked="pakaiCerita"
                        @change="aturCerita($event.target.checked)"
                    >
                    <span class="text-base">Soal cerita</span>
                </label>

                <div v-if="pakaiCerita && ceritaAktif" class="rounded-xl border border-merek-200 bg-merek-50 p-4">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                        <p class="text-base font-semibold text-merek-800">
                            {{ ceritaAktif.nama }}
                            <span class="font-normal text-slate-600">· sudah {{ ceritaAktif.jumlah }} soal</span>
                        </p>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="aturCerita(false)">
                            Selesai, soal berikutnya bukan soal cerita
                        </button>
                    </div>
                    <p class="mt-1 line-clamp-2 whitespace-pre-line text-base text-slate-700">{{ ceritaAktif.teks }}</p>
                </div>

                <div v-else-if="pakaiCerita">
                    <label for="cerita" class="block text-base font-medium">Cerita</label>
                    <textarea
                        id="cerita"
                        v-model="isian.cerita"
                        rows="4"
                        class="isian mt-2"
                        :class="{ 'isian-salah': isian.errors.cerita }"
                        placeholder="Cerita, tabel, atau kasus untuk beberapa soal. Tersimpan bersama soal ini."
                    />
                    <p v-if="isian.errors.cerita" class="mt-1 text-base text-red-700">{{ isian.errors.cerita }}</p>

                    <img v-if="gambarCeritaBaru" :src="gambarCeritaBaru" alt="" class="mt-2 max-h-40 rounded-lg border border-slate-200">
                    <p v-if="isian.errors.gambar_cerita" class="mt-1 text-base text-red-700">{{ isian.errors.gambar_cerita }}</p>

                    <label v-if="! gambarCeritaBaru" class="tombol tombol-sekunder tombol-kecil mt-2 cursor-pointer">
                        {{ menyiapkanGambarCerita ? 'Menyiapkan gambar' : 'Tambah gambar cerita' }}
                        <input type="file" accept="image/*" class="sr-only" @change="pilihGambarCerita">
                    </label>
                    <button
                        v-else
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil mt-2"
                        @click="isian.gambar_cerita = null; gambarCeritaBaru = null"
                    >
                        Buang gambar cerita
                    </button>
                </div>

                <p v-if="isian.errors.stimulus_id" class="text-base text-red-700">{{ isian.errors.stimulus_id }}</p>
            </div>

            <div>
                <div class="flex items-center justify-between gap-3">
                    <label for="teks" class="label-kecil block">Soal nomor {{ nomorBerikut }}</label>
                    <button
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        aria-controls="papan-rumus"
                        :aria-expanded="papanRumus"
                        @click="aturPapan(! papanRumus)"
                    >
                        {{ papanRumus ? 'Tutup rumus' : 'Rumus' }}
                    </button>
                </div>
                <PapanRumus v-if="papanRumus" id="papan-rumus" v-model:arah="arahKetik" class="mt-2" :kotak="kotakTujuan" />
                <textarea
                    id="teks"
                    ref="kotakTeks"
                    v-model="isian.teks"
                    rows="3"
                    class="isian mt-2"
                    :class="{ 'isian-salah': isian.errors.teks }"
                />
                <p v-if="isian.errors.teks" class="mt-1 text-base text-red-700">
                    {{ isian.errors.teks }}
                </p>
            </div>

            <!-- Bagian jawaban. Isinya berganti mengikuti jenis soal. -->
            <div v-if="berpilihan">
                <p class="text-base font-medium">
                    Klik huruf {{ ganda ? 'semua jawaban' : 'jawaban' }} yang benar
                </p>

                <p v-if="isian.errors.pilihan" class="mt-1 text-base text-red-700">
                    {{ isian.errors.pilihan }}
                </p>
                <p v-if="isian.errors.kunci" class="mt-1 text-base text-red-700">
                    {{ isian.errors.kunci }}
                </p>

                <div class="mt-3 space-y-2">
                    <div v-for="(kosong, nomor) in isian.pilihan" :key="nomor" class="flex items-center gap-2">
                        <label
                            class="flex min-h-12 w-14 shrink-0 cursor-pointer items-center gap-2 rounded-lg pl-1"
                            :class="kunciTerpilih(isian, nomor) ? 'text-merek-800' : ''"
                        >
                            <input
                                :type="ganda ? 'checkbox' : 'radio'"
                                name="kunci"
                                class="h-5 w-5 accent-merek-700"
                                :checked="kunciTerpilih(isian, nomor)"
                                :aria-label="'Tandai ' + HURUF[nomor] + ' sebagai jawaban benar'"
                                @change="tandaiKunci(isian, nomor)"
                            >
                            <span class="text-base font-semibold">{{ HURUF[nomor] }}</span>
                        </label>

                        <input
                            v-model="isian.pilihan[nomor]"
                            type="text"
                            class="isian"
                            :class="kunciTerpilih(isian, nomor) ? 'border-merek-700 bg-merek-50' : ''"
                            :aria-label="'Pilihan ' + HURUF[nomor]"
                        >

                        <!-- Pilihan selalu diacak di layar siswa. Gembok menahan
                             satu pilihan di posisinya, misalnya "Semua benar" di E.
                             Gembok yang terkunci selalu tampil, juga di HP. -->
                        <button
                            type="button"
                            class="h-11 w-11 shrink-0 items-center justify-center rounded-lg border sm:flex"
                            :class="[
                                aturPilihan || (isian.tetap ?? []).includes(nomor) ? 'flex' : 'hidden',
                                (isian.tetap ?? []).includes(nomor)
                                    ? 'border-amber-300 bg-amber-100 text-amber-900'
                                    : 'border-slate-200 text-slate-400 hover:text-slate-700',
                            ]"
                            :aria-pressed="(isian.tetap ?? []).includes(nomor)"
                            :aria-label="'Tahan pilihan ' + HURUF[nomor] + ' di posisinya'"
                            :title="(isian.tetap ?? []).includes(nomor) ? 'Tidak diacak' : 'Tahan di posisi ini'"
                            @click="tahanPosisi(isian, nomor)"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path
                                    v-if="(isian.tetap ?? []).includes(nomor)"
                                    fill-rule="evenodd"
                                    d="M10 2a4 4 0 0 0-4 4v2H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-1V6a4 4 0 0 0-4-4Zm2 6V6a2 2 0 1 0-4 0v2h4Z"
                                    clip-rule="evenodd"
                                />
                                <path
                                    v-else
                                    fill-rule="evenodd"
                                    d="M14 6a2 2 0 1 0-4 0v2h5a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-6a2 2 0 0 1 2-2h3V6a4 4 0 1 1 8 0 1 1 0 1 1-2 0Z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                        </button>

                        <button
                            v-if="bolehHapus"
                            type="button"
                            class="h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-xl text-slate-500 hover:text-red-700 sm:flex"
                            :class="aturPilihan ? 'flex' : 'hidden'"
                            :aria-label="'Hapus pilihan ' + HURUF[nomor]"
                            :title="'Hapus pilihan ' + HURUF[nomor]"
                            @click="hapusPilihan(isian, nomor)"
                        >
                            &times;
                        </button>
                    </div>
                </div>

                <div class="mt-2 flex flex-wrap gap-x-6">
                    <button
                        v-if="bolehTambah"
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        @click="tambahPilihan"
                    >
                        + Tambah pilihan
                    </button>
                    <button
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil sm:hidden"
                        :aria-pressed="aturPilihan"
                        @click="aturPilihan = ! aturPilihan"
                    >
                        {{ aturPilihan ? 'Selesai' : 'Tahan atau hapus pilihan' }}
                    </button>
                </div>
            </div>

            <!-- Skor tertinggi esai ditaruh di sebelah jawabannya karena ia satu
                 satunya angka yang benar benar berbeda tiap soal esai. -->
            <div v-else>
                <label for="skor" class="block text-base font-medium">Skor tertinggi</label>
                <input
                    id="skor"
                    v-model="isian.bobot"
                    type="number"
                    min="1"
                    max="100"
                    class="isian mt-2 sm:w-32"
                    :class="{ 'isian-salah': isian.errors.bobot }"
                >
                <p v-if="isian.errors.bobot" class="mt-1 text-base text-red-700">
                    {{ isian.errors.bobot }}
                </p>
            </div>

            <div v-if="gambarBaru">
                <img :src="gambarBaru" alt="" class="max-h-48 rounded-lg border border-slate-200">
            </div>
            <p v-if="isian.errors.gambar" class="text-base text-red-700">{{ isian.errors.gambar }}</p>

            <p
                v-if="peringatanTempel"
                role="status"
                class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
            >
                {{ peringatanTempel }}
            </p>

            <!-- Di HP tombol gambar dan pratinjau berdampingan dalam satu
                 baris dengan huruf 14 piksel, supaya tidak makan dua baris
                 penuh di atas tombol simpan. -->
            <div class="grid grid-cols-2 gap-2 border-t border-slate-200 pt-4 sm:flex sm:flex-wrap sm:items-center sm:pt-5">
                <!-- Input berkas disembunyikan di balik tombol. Matriks dan
                     rumus bertumpuk lain tetap lewat gambar, yang juga bisa
                     langsung ditempel dengan Ctrl+V. -->
                <label v-if="! gambarBaru" class="tombol tombol-sekunder tombol-kecil cursor-pointer px-2 text-center text-sm leading-tight sm:px-4 sm:text-base">
                    {{ menyiapkanGambar ? 'Menyiapkan gambar' : 'Tambah gambar' }}
                    <input
                        ref="kotakGambar"
                        type="file"
                        accept="image/*"
                        class="sr-only"
                        @change="pilihGambar"
                    >
                </label>
                <button v-else type="button" class="tombol tombol-sekunder tombol-kecil px-2 text-center text-sm leading-tight sm:px-4 sm:text-base" @click="buangGambar">
                    Buang gambar
                </button>

                <button
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil px-2 text-center text-sm leading-tight sm:px-4 sm:text-base xl:hidden"
                    :aria-expanded="pratinjauTerbuka"
                    @click="pratinjauTerbuka = ! pratinjauTerbuka"
                >
                    {{ pratinjauTerbuka ? 'Tutup pratinjau' : 'Lihat di HP siswa' }}
                </button>

                <!-- Tombolnya selalu bertulisan Soal selanjutnya, permintaan
                     pemilik produk 3 Oktober 2026, karena sesudah disimpan
                     lembarnya memang langsung kosong untuk soal berikutnya.
                     Hal pertama yang masih kurang tampil di dekatnya, di atas
                     tombol di HP dan di kirinya di layar lebar. -->
                <div class="col-span-2 flex flex-col gap-1.5 sm:ml-auto sm:flex-row sm:items-center sm:gap-3">
                    <p v-if="kurang" id="yang-kurang" class="text-center text-sm text-slate-600 sm:text-right">{{ kurang }}</p>
                    <span v-else class="hidden text-sm text-slate-500 2xl:inline">Ctrl+Enter untuk simpan</span>

                    <button
                        type="submit"
                        class="tombol w-full sm:w-auto"
                        title="Ctrl+Enter"
                        :class="kurang ? 'tombol-sekunder text-slate-600' : 'tombol-utama'"
                        :aria-describedby="kurang ? 'yang-kurang' : undefined"
                        :disabled="Boolean(kurang) || isian.processing || menyiapkanGambar || menyiapkanGambarCerita"
                    >
                        Soal selanjutnya
                    </button>
                </div>
            </div>
        </form>

        <!-- Papan nomor selalu tampil. Yang disembunyikan di layar sempit hanya
             pratinjaunya, supaya formulir tidak memanjang. Di layar lebar ia
             merentang dua baris supaya tetap menempel di samping daftar soal. -->
        <aside ref="kotakPratinjau" class="mt-3 scroll-mt-24 space-y-3 sm:mt-4 sm:space-y-4 xl:sticky xl:top-6 xl:col-start-2 xl:row-span-2 xl:row-start-1 xl:mt-0">
            <slot name="nomor" />

            <section class="xl:block" :class="{ hidden: ! pratinjauTerbuka }" aria-label="Pratinjau di HP siswa">
                <PratinjauSiswa v-bind="pratinjau" :jumlah="target" :acak-pilihan="acakPilihan" />
            </section>
        </aside>

        <div v-if="$slots.daftar" class="mt-3 sm:mt-6 xl:col-start-1 xl:row-start-2 xl:mt-0">
            <slot name="daftar" />
        </div>
    </div>
</template>
