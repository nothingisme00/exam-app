<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import Ikon from './Ikon.vue'
import KartuPopup from './KartuPopup.vue'
import { ruangPerJenjang } from '../jadwal.js'

// Pembagian ruang di Jadwalkan ujian seperti menulis papan pengumuman ruang:
// tiap ruang satu baris berisi kelasnya, kelas ditambahkan lewat tombol dan
// dikeluarkan lewat x. Keputusan pemilik produk 28 November 2026, menggantikan
// papan seret pagi itu yang masih membingungkan operator.
//
// Pil kelas juga bisa diseret ke ruang lain, ke pita Belum dapat ruang, atau
// ke tombol sesi lain, permintaan pemilik produk di hari yang sama: seret
// tetap ada, asal jelas. Selama menyeret semua tujuan menyala bertulisan Lepas
// di sini. Seret lewat Pointer Events supaya jalan di layar sentuh Chrome lama.
// Tetikus menyeret dari mana saja di pil, jari hanya dari pegangan supaya
// menggulir halaman tetap jalan.
//
// Daftar ini hanya menampilkan. Halaman yang menulis ruang, sesi, dan nama
// ruang lewat emit, sekaligus mencatat riwayat Urungkan dan Ulangi.
//
// Tidak ada <form> di sini, karena daftar ini duduk di dalam formulir jadwal
// dan formulir bersarang membuat Enter mengirim jadwalnya.
const props = defineProps({
    // Satu butir per sesi, hasil papanSesi di resources/js/jadwal.js.
    papan: { type: Array, required: true },
    // Satu butir per sesi, { judul, jam, titik }.
    sesi: { type: Array, required: true },
    // Semua bagian bersiswa, { id, label, absen, jumlah, tempat }. tempat
    // menyebut di mana bagian itu sekarang, untuk lembar Tambah kelas.
    bagian: { type: Array, required: true },
    // Nama ruang yang pernah dipakai tahun ini, usulan isian nama.
    ruangan: { type: Array, default: () => [] },
})

const emit = defineEmits(['masukkan', 'keluarkan', 'pindah-sesi', 'ganti-nama', 'tambah-ruang'])

// Jarak penunjuk bergeser sebelum dianggap menyeret, bukan mengetuk.
const AMBANG_PIKSEL = 5

// Tujuan pita Belum dapat ruang.
const BELUM = 'belum'

const aktif = ref(0)
watch(() => props.sesi.length, (jumlah) => {
    aktif.value = Math.min(aktif.value, jumlah - 1)
})

const isi = computed(() => props.papan[aktif.value] ?? props.papan[0])
const banyakSesi = computed(() => props.sesi.length > 1)

// Semua baris ruang: ruang berisi kelas, ruang yang ditambahkan lewat Ruang
// baru, lalu ruang yang sudah dijadwalkan ujian lain di jam ini.
const baris = computed(() => [
    ...isi.value.terisi,
    ...isi.value.tambahan.map((satu) => ({ ...satu, kartu: [], jumlah: 0, baru: true })),
    ...isi.value.dijadwalkan.map((satu) => ({ ...satu, kartu: [], jumlah: 0, luar: true })),
])

// ---- Seret ----

const akar = ref(null)
const seret = ref(null)
let tekanan = null

function tekan(peristiwa, kartu, dari) {
    if (peristiwa.button > 0 || peristiwa.target.closest('[data-keluarkan]')) {
        return
    }

    const pegangan = peristiwa.target.closest('[data-pegangan]')

    // Di layar sentuh pil selain pegangan dibiarkan untuk menggulir halaman.
    if (peristiwa.pointerType !== 'mouse' && ! pegangan) {
        return
    }

    peristiwa.preventDefault()

    const kotak = peristiwa.currentTarget.getBoundingClientRect()

    tekanan = {
        kartu,
        dari,
        x0: peristiwa.clientX,
        y0: peristiwa.clientY,
        dx: peristiwa.clientX - kotak.left,
        dy: peristiwa.clientY - kotak.top,
        lebar: kotak.width,
    }

    window.addEventListener('pointermove', gerak)
    window.addEventListener('pointerup', lepas)
    window.addEventListener('pointercancel', selesaiSeret)
    window.addEventListener('keydown', escSeret)
}

function gerak(peristiwa) {
    if (! tekanan) {
        return
    }

    if (! seret.value) {
        if (Math.hypot(peristiwa.clientX - tekanan.x0, peristiwa.clientY - tekanan.y0) < AMBANG_PIKSEL) {
            return
        }

        seret.value = { ...tekanan, x: peristiwa.clientX, y: peristiwa.clientY, tujuan: null }
        requestAnimationFrame(gulirSendiri)
    }

    seret.value.x = peristiwa.clientX
    seret.value.y = peristiwa.clientY
    cariTujuan()
}

// Tujuan dibaca dari baris di bawah penunjuk. Bayangan pil tidak menangkap
// penunjuk, jadi yang terbaca baris di belakangnya.
function cariTujuan() {
    const s = seret.value
    const di = document.elementFromPoint(s.x, s.y)

    if (! di || ! akar.value?.contains(di)) {
        s.tujuan = null

        return
    }

    const ruang = di.closest('[data-ruang]')?.dataset.ruang
    const sesi = di.closest('[data-sesi]')?.dataset.sesi

    s.tujuan = ruang !== undefined ? { ruang } : sesi !== undefined ? { sesi: Number(sesi) } : null
}

function gulirSendiri() {
    const s = seret.value

    if (! s) {
        return
    }

    const laju = s.y < 96 ? -12 : s.y > window.innerHeight - 150 ? 12 : 0

    if (laju) {
        window.scrollBy(0, laju)
        cariTujuan()
    }

    requestAnimationFrame(gulirSendiri)
}

function lepas() {
    const s = seret.value

    selesaiSeret()

    if (! s?.tujuan) {
        return
    }

    const { ruang, sesi } = s.tujuan

    if (ruang === BELUM) {
        if (s.dari !== BELUM) {
            emit('keluarkan', s.kartu.id)
        }
    } else if (ruang !== undefined && ruang !== s.dari) {
        emit('masukkan', [s.kartu.id], ruang, aktif.value)
    } else if (sesi !== undefined && sesi !== aktif.value) {
        // Ruangnya tetap, hanya jamnya yang pindah. Daftar ikut ke sesi itu
        // supaya kelasnya terlihat di tempat barunya.
        emit('pindah-sesi', s.kartu.id, sesi)
        aktif.value = sesi
    }
}

function escSeret(peristiwa) {
    if (peristiwa.key === 'Escape' && seret.value) {
        peristiwa.preventDefault()
        selesaiSeret()
    }
}

function selesaiSeret() {
    tekanan = null
    seret.value = null
    window.removeEventListener('pointermove', gerak)
    window.removeEventListener('pointerup', lepas)
    window.removeEventListener('pointercancel', selesaiSeret)
    window.removeEventListener('keydown', escSeret)
}

onBeforeUnmount(selesaiSeret)

// Semua tujuan menyala selama menyeret, kecuali tempat asalnya.
function tujuanSeret(id) {
    return Boolean(seret.value) && id !== seret.value.dari
}

function disorot(id) {
    return tujuanSeret(id) && seret.value.tujuan?.ruang === id
}

function sesiDisorot(urut) {
    return Boolean(seret.value) && urut !== aktif.value && seret.value.tujuan?.sesi === urut
}

// ---- Tambah kelas ----

const tujuan = ref(null)
const dicentang = ref([])

function bukaTambah(ruang) {
    tujuan.value = ruang
    dicentang.value = []
}

// Kelas yang sudah di ruang ini di sesi ini tidak ditawarkan lagi.
const calon = computed(() => {
    const sudah = new Set(tujuan.value?.kartu?.map((kartu) => kartu.id) ?? [])

    return props.bagian.filter((satu) => ! sudah.has(satu.id))
})

function alihCentang(id) {
    dicentang.value = dicentang.value.includes(id)
        ? dicentang.value.filter((satu) => satu !== id)
        : [...dicentang.value, id]
}

function masukkan() {
    emit('masukkan', dicentang.value, tujuan.value.id, aktif.value)
    tujuan.value = null
}

// ---- Ruang baru ----

const pilihBaru = ref(false)
const namaBaru = ref('')
const jenjangRuang = ref(null)
const jenjangLain = computed(() => ruangPerJenjang(isi.value.lain))
const jenjangAktif = computed(() => jenjangLain.value.find((satu) => satu.kunci === jenjangRuang.value) ?? jenjangLain.value[0])

function tambahRuang(id) {
    emit('tambah-ruang', aktif.value, id)
    pilihBaru.value = false
    namaBaru.value = ''
}

function tambahNama() {
    const rapi = namaBaru.value.trim()

    if (rapi !== '') {
        tambahRuang('ruang:' + rapi)
    }
}

// ---- Ganti nama di tempat ----

const diubah = ref(null)
const teksNama = ref('')
const isianNama = ref(null)

async function mulaiUbah(ruang) {
    diubah.value = ruang.id
    teksNama.value = ruang.nama
    await nextTick()
    isianNama.value?.[0]?.select()
}

function simpanNama() {
    if (diubah.value === null) {
        return
    }

    const id = diubah.value

    diubah.value = null
    emit('ganti-nama', id, teksNama.value.trim())
}
</script>

<template>
    <div ref="akar">
        <!-- Lebih dari satu sesi: satu daftar per sesi. Kelas pindah sesi
             dengan diseret ke tombol sesi lain, atau lewat Tambah kelas di
             daftar sesi tujuan. -->
        <div
            v-if="banyakSesi"
            role="tablist"
            aria-label="Sesi"
            class="mb-4 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap"
        >
            <button
                v-for="(satu, urut) in sesi"
                :key="urut"
                type="button"
                role="tab"
                :aria-selected="aktif === urut"
                :data-sesi="urut"
                class="tombol tombol-kecil gap-2 px-2 sm:px-4"
                :class="[
                    aktif === urut ? 'tombol-utama' : 'tombol-sekunder',
                    seret && aktif !== urut ? 'border-dashed border-merek-300' : '',
                    sesiDisorot(urut) ? 'ring-2 ring-merek-700 ring-offset-2' : '',
                ]"
                @click="aktif = urut"
            >
                <span class="size-2.5 shrink-0 rounded-full" :class="satu.titik" aria-hidden="true" />
                {{ satu.judul }}<template v-if="satu.jam"> · {{ satu.jam }}</template>
            </button>
        </div>

        <p class="mb-3 flex items-center gap-2 text-sm text-slate-600">
            <Ikon nama="geser" kelas="h-4 w-4 shrink-0" />
            Seret kelas ke ruang lain, atau tekan + Tambah kelas.
        </p>

        <!-- Tetap tampil selama menyeret walaupun kosong, sebagai tujuan untuk
             mengeluarkan kelas dari ruangnya. -->
        <div
            v-if="isi.belum.length || seret"
            :data-ruang="BELUM"
            class="relative mb-3 rounded-xl border-2 px-4 py-3 transition-colors motion-reduce:transition-none"
            :class="disorot(BELUM)
                ? 'border-merek-700 bg-merek-50'
                : tujuanSeret(BELUM) ? 'border-dashed border-merek-300 bg-amber-50' : 'border-amber-200 bg-amber-50'"
        >
            <p class="text-base font-semibold text-amber-900">Belum dapat ruang</p>
            <span v-if="tujuanSeret(BELUM)" class="absolute -top-3 right-3 rounded-md bg-merek-700 px-2 py-0.5 text-sm font-medium text-white">Lepas di sini</span>
            <TransitionGroup tag="ul" move-class="transition-transform duration-200 motion-reduce:transition-none" class="mt-2 flex flex-wrap gap-2 empty:hidden">
                <li
                    v-for="satu in isi.belum"
                    :key="satu.id"
                    class="flex min-h-11 cursor-grab items-center gap-1 rounded-tombol border border-amber-300 bg-white py-1 pr-3 pl-1 select-none active:cursor-grabbing"
                    :class="seret?.kartu.id === satu.id ? 'opacity-40' : ''"
                    @pointerdown="tekan($event, satu, BELUM)"
                >
                    <span data-pegangan class="flex size-9 shrink-0 touch-none items-center justify-center text-slate-500" aria-hidden="true">
                        <Ikon nama="geser" kelas="h-5 w-5" />
                    </span>
                    <span class="text-base font-semibold text-amber-900">{{ satu.label }}</span>
                    <span class="text-sm text-slate-600 tabular-nums">· {{ satu.jumlah }}</span>
                </li>
            </TransitionGroup>
            <p v-if="! isi.belum.length" class="mt-1 text-sm text-amber-900">Lepas kelas di sini untuk mengeluarkannya dari ruang.</p>
        </div>

        <ul class="space-y-3">
            <li
                v-for="ruang in baris"
                :key="ruang.id"
                :data-ruang="ruang.id"
                class="relative rounded-2xl border-2 p-3 transition-colors motion-reduce:transition-none"
                :class="disorot(ruang.id)
                    ? 'border-merek-700 bg-merek-50'
                    : tujuanSeret(ruang.id) ? 'border-dashed border-merek-300 bg-white'
                        : ruang.kartu.length ? 'border-slate-200 bg-white' : 'border-dashed border-slate-300'"
            >
                <span v-if="tujuanSeret(ruang.id)" class="absolute -top-3 right-3 rounded-md bg-merek-700 px-2 py-0.5 text-sm font-medium text-white">Lepas di sini</span>

                <div class="flex min-h-11 items-center gap-2">
                    <template v-if="diubah === ruang.id">
                        <label :for="'nama-ruang-' + ruang.id" class="sr-only">Nama ruang</label>
                        <input
                            :id="'nama-ruang-' + ruang.id"
                            ref="isianNama"
                            v-model="teksNama"
                            type="text"
                            maxlength="50"
                            list="daftar-ruangan"
                            class="isian min-w-0 grow"
                            :placeholder="ruang.bawaan"
                            @keydown.enter.prevent="simpanNama"
                            @keydown.esc.prevent="diubah = null"
                            @blur="simpanNama"
                        >
                    </template>
                    <template v-else>
                        <h4 class="min-w-0 grow text-base font-semibold wrap-break-word">Ruang {{ ruang.nama }}</h4>
                        <button
                            v-if="ruang.kartu.length && ! ruang.luar"
                            type="button"
                            class="-my-1 flex size-11 shrink-0 items-center justify-center rounded-tombol text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                            :aria-label="'Ganti nama ruang ' + ruang.nama"
                            :title="'Ganti nama ruang ' + ruang.nama"
                            @click="mulaiUbah(ruang)"
                        >
                            <Ikon nama="ubah" kelas="h-5 w-5" />
                        </button>
                        <span v-if="ruang.jumlah" class="shrink-0 text-sm text-slate-600 tabular-nums">{{ ruang.jumlah }} siswa</span>
                    </template>
                </div>

                <p v-if="ruang.gabung" class="text-sm text-merek-800">Bergabung dengan {{ ruang.gabung }}</p>
                <p v-else-if="ruang.isi" class="text-sm text-slate-600">Sudah ada {{ ruang.isi }}</p>

                <TransitionGroup tag="ul" move-class="transition-transform duration-200 motion-reduce:transition-none" class="mt-2 flex flex-wrap gap-2 empty:hidden">
                    <li
                        v-for="kartu in ruang.kartu"
                        :key="kartu.id"
                        class="flex min-h-11 cursor-grab items-center gap-1 rounded-tombol border border-merek-200 bg-merek-50 py-1 pr-1 pl-1 select-none active:cursor-grabbing"
                        :class="seret?.kartu.id === kartu.id ? 'opacity-40' : ''"
                        @pointerdown="tekan($event, kartu, ruang.id)"
                    >
                        <span data-pegangan class="flex size-9 shrink-0 touch-none items-center justify-center text-merek-700" aria-hidden="true">
                            <Ikon nama="geser" kelas="h-5 w-5" />
                        </span>
                        <span class="text-base font-semibold text-merek-800">{{ kartu.label }}</span>
                        <span class="text-sm text-slate-600 tabular-nums">· {{ kartu.jumlah }}</span>
                        <button
                            type="button"
                            data-keluarkan
                            class="-my-1 flex size-11 shrink-0 items-center justify-center rounded-tombol text-slate-500 hover:bg-white hover:text-red-700 sm:my-0 sm:size-9"
                            :aria-label="'Keluarkan ' + kartu.label + ' dari ruang ' + ruang.nama"
                            :title="'Keluarkan ' + kartu.label"
                            @click="emit('keluarkan', kartu.id)"
                        >
                            <Ikon nama="tutup" kelas="h-4 w-4" />
                        </button>
                    </li>
                </TransitionGroup>

                <button type="button" class="tombol tombol-sekunder tombol-kecil mt-3" @click="bukaTambah(ruang)">
                    <Ikon nama="tambah" kelas="h-5 w-5" />
                    Tambah kelas
                </button>
            </li>
        </ul>

        <button type="button" class="tombol tombol-sekunder tombol-kecil mt-3" @click="pilihBaru = true">
            <Ikon nama="tambah" kelas="h-5 w-5" />
            Ruang baru
        </button>

        <!-- Pil yang diseret, melayang di atas halaman jadi boleh berbayangan. -->
        <div
            v-if="seret"
            class="pointer-events-none fixed z-50 flex min-h-11 items-center gap-1 rounded-tombol border border-merek-700 bg-white py-1 pr-3 pl-1 shadow-xl"
            :style="{ left: seret.x - seret.dx + 'px', top: seret.y - seret.dy + 'px' }"
            aria-hidden="true"
        >
            <span class="flex size-9 shrink-0 items-center justify-center text-merek-700">
                <Ikon nama="geser" kelas="h-5 w-5" />
            </span>
            <span class="text-base font-semibold text-merek-800">{{ seret.kartu.label }}</span>
            <span class="text-sm text-slate-600 tabular-nums">· {{ seret.kartu.jumlah }}</span>
        </div>

        <datalist id="daftar-ruangan">
            <option v-for="nama in ruangan" :key="nama" :value="nama" />
        </datalist>

        <KartuPopup v-if="tujuan" lembar @tutup="tujuan = null">
            <template #judul>
                <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">Tambah kelas ke Ruang {{ tujuan.nama }}</h2>
            </template>

            <p v-if="! calon.length" class="mt-3 text-base text-slate-600">Semua kelas sudah di ruang ini.</p>

            <ul v-else class="mt-3 space-y-2">
                <li v-for="satu in calon" :key="satu.id">
                    <label
                        class="flex min-h-12 cursor-pointer items-center gap-3 rounded-tombol border px-3 py-2"
                        :class="dicentang.includes(satu.id) ? 'border-merek-700 bg-merek-50' : 'border-slate-200'"
                    >
                        <input
                            type="checkbox"
                            class="h-5 w-5 shrink-0 accent-merek-700"
                            :checked="dicentang.includes(satu.id)"
                            @change="alihCentang(satu.id)"
                        >
                        <span class="min-w-0 grow">
                            <span class="block text-base font-semibold">{{ satu.label }}</span>
                            <span class="block text-sm text-slate-600">{{ satu.jumlah }} siswa · {{ satu.tempat }}</span>
                        </span>
                    </label>
                </li>
            </ul>

            <template #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="tujuan = null">Batal</button>
                <button type="button" class="tombol tombol-utama" :disabled="! dicentang.length" @click="masukkan">
                    {{ dicentang.length ? 'Masukkan ' + dicentang.length + ' kelas' : 'Masukkan' }}
                </button>
            </template>
        </KartuPopup>

        <KartuPopup v-if="pilihBaru" lembar @tutup="pilihBaru = false">
            <template #judul>
                <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">Ruang baru</h2>
            </template>

            <div class="mt-3 space-y-4">
                <div v-if="isi.kosong.length">
                    <p class="label-kecil">Ruang kelas ujian ini</p>
                    <ul class="mt-2 grid grid-cols-2 gap-2">
                        <li v-for="ruang in isi.kosong" :key="ruang.id">
                            <button type="button" class="pilihan-tindakan min-h-12 w-full" @click="tambahRuang(ruang.id)">
                                <span class="font-semibold wrap-break-word">{{ ruang.nama }}</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <div v-if="jenjangAktif">
                    <p class="label-kecil">Ruang kelas lain</p>
                    <div v-if="jenjangLain.length > 1" role="group" aria-label="Jenjang" class="mt-2 flex gap-2">
                        <button
                            v-for="satu in jenjangLain"
                            :key="satu.kunci ?? 'lain'"
                            type="button"
                            class="tombol tombol-kecil grow basis-0 px-2"
                            :class="jenjangAktif.kunci === satu.kunci ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="jenjangAktif.kunci === satu.kunci"
                            @click="jenjangRuang = satu.kunci"
                        >
                            {{ satu.nama }}
                            <span class="text-sm font-normal opacity-80">{{ satu.ruang.length }}</span>
                        </button>
                    </div>
                    <ul class="mt-2 grid grid-cols-2 gap-2">
                        <li v-for="ruang in jenjangAktif.ruang" :key="ruang.id">
                            <button type="button" class="pilihan-tindakan min-h-12 w-full" @click="tambahRuang(ruang.id)">
                                <span class="font-semibold wrap-break-word">{{ ruang.nama }}</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="flex gap-2">
                    <label for="nama-ruang-baru" class="sr-only">Nama ruang</label>
                    <input
                        id="nama-ruang-baru"
                        v-model="namaBaru"
                        type="text"
                        maxlength="50"
                        list="daftar-ruangan"
                        class="isian min-w-0 grow"
                        placeholder="Atau tulis nama ruang, misalnya Aula"
                        @keydown.enter.prevent="tambahNama"
                    >
                    <button type="button" class="tombol tombol-utama shrink-0" :disabled="! namaBaru.trim()" @click="tambahNama">Tambah</button>
                </div>
            </div>
        </KartuPopup>
    </div>
</template>
