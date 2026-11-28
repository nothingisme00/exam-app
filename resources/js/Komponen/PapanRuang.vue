<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import Ikon from './Ikon.vue'
import KartuPopup from './KartuPopup.vue'

// Papan Pembagian ruang di Jadwalkan ujian, keputusan pemilik produk 28
// November 2026: tiap ruang satu kotak berisi kartu kelas, dan kartu diseret
// antar kotak. Ruang yang sudah dijadwalkan ujian lain di jam itu ikut tampil
// sebagai tujuan. Menggantikan tabel berkotak pilihan Ruang dan Sesi.
//
// Seret lewat Pointer Events, pola yang sama dengan daftar soal guru, supaya
// jalan di layar sentuh Chrome lama. Tetikus menyeret dari mana saja di kartu,
// jari hanya dari pegangan supaya menggulir halaman tetap jalan. Mengetuk
// kartu membuka lembar Pindahkan, yang juga jalan bagi papan ketik dan pembaca
// layar.
//
// Papan hanya menampilkan. Halaman yang menulis ruang, sesi, dan nama ruang
// lewat emit, jadi ingatan susunan untuk mapel berikutnya tidak berubah.
const props = defineProps({
    // Satu butir per sesi, hasil papanSesi di resources/js/jadwal.js.
    papan: { type: Array, required: true },
    // Satu butir per sesi, { judul, jam, titik }.
    sesi: { type: Array, required: true },
    // Nama ruang yang pernah dipakai tahun ini, usulan isian nama.
    ruangan: { type: Array, default: () => [] },
})

const emit = defineEmits(['pindah', 'ganti-nama', 'tambah-ruang'])

// Jarak penunjuk bergeser sebelum dianggap menyeret, bukan mengetuk.
const AMBANG_PIKSEL = 5

const aktif = ref(0)
watch(() => props.sesi.length, (jumlah) => {
    aktif.value = Math.min(aktif.value, jumlah - 1)
})

const isi = computed(() => props.papan[aktif.value] ?? props.papan[0])
const banyakSesi = computed(() => props.sesi.length > 1)

// ---- Seret ----

const akar = ref(null)
const seret = ref(null)
let calon = null
let baruDiseret = false

function tekan(peristiwa, kartu, dari) {
    if (peristiwa.button > 0) {
        return
    }

    const pegangan = peristiwa.target.closest('[data-pegangan]')

    // Di layar sentuh kartu selain pegangan dibiarkan untuk menggulir halaman.
    if (peristiwa.pointerType !== 'mouse' && ! pegangan) {
        return
    }

    if (pegangan) {
        peristiwa.preventDefault()
    }

    const kotak = peristiwa.currentTarget.getBoundingClientRect()

    calon = {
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
    window.addEventListener('pointercancel', batalSeret)
    window.addEventListener('keydown', escSeret)
}

function gerak(peristiwa) {
    if (! calon) {
        return
    }

    if (! seret.value) {
        if (Math.hypot(peristiwa.clientX - calon.x0, peristiwa.clientY - calon.y0) < AMBANG_PIKSEL) {
            return
        }

        seret.value = { ...calon, x: peristiwa.clientX, y: peristiwa.clientY, tujuan: null }
        requestAnimationFrame(gulirSendiri)
    }

    seret.value.x = peristiwa.clientX
    seret.value.y = peristiwa.clientY
    cariTujuan()
}

// Tujuan dibaca dari kotak di bawah penunjuk. Bayangan kartu tidak menangkap
// penunjuk, jadi yang terbaca kotak di belakangnya.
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

    if (! s) {
        return
    }

    // Klik yang menyusul lepas tidak boleh membuka lembar Pindahkan.
    baruDiseret = true
    setTimeout(() => (baruDiseret = false), 0)

    if (s.tujuan?.ruang !== undefined && s.tujuan.ruang !== s.dari) {
        emit('pindah', s.kartu.id, s.tujuan.ruang, aktif.value)
    } else if (s.tujuan?.sesi !== undefined && s.tujuan.sesi !== aktif.value) {
        // Ruangnya tetap, hanya jamnya yang pindah. Papan ikut ke sesi itu
        // supaya kartunya terlihat di tempat barunya.
        emit('pindah', s.kartu.id, null, s.tujuan.sesi)
        aktif.value = s.tujuan.sesi
    }
}

function batalSeret() {
    selesaiSeret()
}

function escSeret(peristiwa) {
    if (peristiwa.key === 'Escape' && seret.value) {
        peristiwa.preventDefault()
        selesaiSeret()
    }
}

function selesaiSeret() {
    calon = null
    seret.value = null
    window.removeEventListener('pointermove', gerak)
    window.removeEventListener('pointerup', lepas)
    window.removeEventListener('pointercancel', batalSeret)
    window.removeEventListener('keydown', escSeret)
}

onBeforeUnmount(selesaiSeret)

function sorot(id) {
    return seret.value?.tujuan?.ruang === id && id !== seret.value.dari
}

function sorotSesi(urut) {
    return seret.value?.tujuan?.sesi === urut && urut !== aktif.value
}

// ---- Lembar Pindahkan, untuk ketukan dan papan ketik ----

const dipindah = ref(null)
const sesiLembar = ref(0)

function ketuk(kartu, dari) {
    if (baruDiseret) {
        return
    }

    dipindah.value = { kartu, dari }
    sesiLembar.value = aktif.value
}

const isiLembar = computed(() => props.papan[sesiLembar.value] ?? isi.value)

// Ruang sekarang tidak ditawarkan lagi, kecuali sesinya diganti.
function bolehDipilih(id) {
    return ! (sesiLembar.value === aktif.value && id === dipindah.value?.dari)
}

function pindahLewatLembar(ruang) {
    emit('pindah', dipindah.value.kartu.id, ruang, sesiLembar.value)
    aktif.value = sesiLembar.value
    dipindah.value = null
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

    emit('ganti-nama', diubah.value, teksNama.value.trim())
    diubah.value = null
}

// ---- Ruang lain ----

const pilihLain = ref(false)
const namaBaru = ref('')

function tambahRuang(nama) {
    const rapi = nama.trim()

    if (rapi !== '') {
        emit('tambah-ruang', aktif.value, rapi)
    }

    pilihLain.value = false
    namaBaru.value = ''
}

const adaTujuanKosong = computed(() => isi.value.kosong.length || isi.value.tambahan.length || isi.value.dijadwalkan.length)
</script>

<template>
    <div ref="akar">
        <!-- Lebih dari satu sesi: papan per sesi, dan melepas kartu di tombol
             sesi lain memindahkan kelas itu ke jam tersebut. -->
        <div
            v-if="banyakSesi"
            role="tablist"
            aria-label="Sesi"
            class="mb-4 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap"
        >
            <!-- Di HP dua sebaris, supaya kartu yang diseret dari bawah tidak
                 harus menempuh empat baris tombol. -->
            <button
                v-for="(satu, urut) in sesi"
                :key="urut"
                type="button"
                role="tab"
                :aria-selected="aktif === urut"
                :data-sesi="urut"
                class="tombol tombol-kecil gap-2 px-2 transition-colors sm:px-4"
                :class="[
                    aktif === urut ? 'tombol-utama' : 'tombol-sekunder',
                    sorotSesi(urut) ? 'ring-2 ring-merek-700 ring-offset-2' : '',
                ]"
                @click="aktif = urut"
            >
                <span class="size-2.5 shrink-0 rounded-full" :class="satu.titik" aria-hidden="true" />
                {{ satu.judul }}<template v-if="satu.jam"> · {{ satu.jam }}</template>
            </button>
        </div>

        <p class="mb-3 text-sm text-slate-600">Seret kartu kelas ke ruang lain, atau ketuk kartunya.</p>

        <TransitionGroup tag="div" move-class="transition-transform duration-200 motion-reduce:transition-none" class="grid gap-3 md:grid-cols-2">
            <section
                v-for="ruang in isi.terisi"
                :key="ruang.id"
                :data-ruang="ruang.id"
                :aria-label="'Ruang ' + ruang.nama"
                class="rounded-2xl border-2 p-3 transition-colors motion-reduce:transition-none"
                :class="sorot(ruang.id) ? 'border-merek-700 bg-merek-50' : 'border-slate-200 bg-white'"
            >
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
                        <h4 class="min-w-0 grow text-base font-semibold wrap-break-word">{{ ruang.nama }}</h4>
                        <button
                            v-if="! ruang.luar"
                            type="button"
                            class="-my-1 flex size-11 shrink-0 items-center justify-center rounded-tombol text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                            :aria-label="'Ganti nama ruang ' + ruang.nama"
                            :title="'Ganti nama ruang ' + ruang.nama"
                            @click="mulaiUbah(ruang)"
                        >
                            <Ikon nama="ubah" kelas="h-5 w-5" />
                        </button>
                        <span class="shrink-0 text-sm text-slate-600 tabular-nums">{{ ruang.jumlah }} siswa</span>
                    </template>
                </div>

                <p v-if="ruang.gabung" class="mb-1 text-sm text-merek-800">Bergabung dengan {{ ruang.gabung }}</p>

                <TransitionGroup tag="ul" move-class="transition-transform duration-200 motion-reduce:transition-none" class="mt-1 space-y-2">
                    <li v-for="kartu in ruang.kartu" :key="kartu.id">
                        <button
                            type="button"
                            class="flex w-full cursor-grab items-center gap-1 rounded-xl border border-slate-200 bg-slate-50 py-1 pr-3 pl-1 text-left select-none hover:border-merek-200 active:cursor-grabbing"
                            :class="seret?.kartu.id === kartu.id ? 'opacity-40' : ''"
                            :aria-label="'Pindahkan ' + kartu.label + ', sekarang di ' + ruang.nama"
                            @pointerdown="tekan($event, kartu, ruang.id)"
                            @click="ketuk(kartu, ruang.id)"
                        >
                            <span data-pegangan class="flex size-11 shrink-0 touch-none items-center justify-center text-slate-500">
                                <Ikon nama="geser" kelas="h-5 w-5" />
                            </span>
                            <span class="min-w-0 grow py-1">
                                <span class="block text-base font-semibold wrap-break-word">{{ kartu.label }}</span>
                                <span v-if="kartu.absen" class="block text-sm text-slate-600">Absen {{ kartu.absen }}</span>
                            </span>
                            <span class="shrink-0 text-sm text-slate-600 tabular-nums">{{ kartu.jumlah }} siswa</span>
                        </button>
                    </li>
                </TransitionGroup>
            </section>
        </TransitionGroup>

        <div v-if="adaTujuanKosong" class="mt-4 space-y-4">
            <div v-if="isi.kosong.length || isi.tambahan.length">
                <p class="label-kecil">Ruang kosong</p>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <div
                        v-for="ruang in [...isi.kosong, ...isi.tambahan]"
                        :key="ruang.id"
                        :data-ruang="ruang.id"
                        class="flex min-h-12 items-center gap-1.5 rounded-xl border-2 border-dashed px-3 text-base transition-colors motion-reduce:transition-none"
                        :class="sorot(ruang.id) ? 'border-merek-700 bg-merek-50 text-merek-800' : 'border-slate-200 text-slate-500'"
                    >
                        <span class="font-medium text-slate-700">{{ ruang.nama }}</span>
                        <span>· {{ sorot(ruang.id) ? 'lepas di sini' : 'kosong' }}</span>
                    </div>
                </div>
            </div>

            <div v-if="isi.dijadwalkan.length">
                <p class="label-kecil">Sudah dijadwalkan pukul {{ sesi[aktif]?.jam }}</p>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <div
                        v-for="ruang in isi.dijadwalkan"
                        :key="ruang.id"
                        :data-ruang="ruang.id"
                        class="flex min-h-12 flex-col justify-center rounded-xl border-2 border-dashed px-3 py-1.5 transition-colors motion-reduce:transition-none"
                        :class="sorot(ruang.id) ? 'border-merek-700 bg-merek-50' : 'border-slate-200'"
                    >
                        <span class="text-base font-medium text-slate-700">{{ ruang.nama }}</span>
                        <span class="text-sm text-slate-600">{{ sorot(ruang.id) ? 'Lepas di sini' : 'Sudah ada ' + ruang.isi }}</span>
                    </div>
                </div>
            </div>
        </div>

        <button type="button" class="tombol tombol-sekunder tombol-kecil mt-4" @click="pilihLain = true">
            <Ikon nama="tambah" kelas="h-5 w-5" />
            Ruang lain
        </button>

        <datalist id="daftar-ruangan">
            <option v-for="nama in ruangan" :key="nama" :value="nama" />
        </datalist>

        <!-- Bayangan kartu yang diseret. Melayang di atas halaman, jadi boleh
             berbayangan. -->
        <div
            v-if="seret"
            class="pointer-events-none fixed z-50 flex items-center gap-1 rounded-xl border border-merek-200 bg-white py-1 pr-3 pl-1 shadow-xl"
            :style="{ left: seret.x - seret.dx + 'px', top: seret.y - seret.dy + 'px', width: seret.lebar + 'px' }"
            aria-hidden="true"
        >
            <span class="flex size-11 shrink-0 items-center justify-center text-merek-700">
                <Ikon nama="geser" kelas="h-5 w-5" />
            </span>
            <span class="min-w-0 grow py-1 text-base font-semibold">{{ seret.kartu.label }}</span>
            <span class="shrink-0 text-sm text-slate-600 tabular-nums">{{ seret.kartu.jumlah }} siswa</span>
        </div>

        <KartuPopup v-if="dipindah" lembar @tutup="dipindah = null">
            <template #judul>
                <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">Pindahkan {{ dipindah.kartu.label }}</h2>
            </template>

            <div v-if="banyakSesi" class="mt-3 flex flex-wrap gap-2" role="group" aria-label="Sesi">
                <button
                    v-for="(satu, urut) in sesi"
                    :key="urut"
                    type="button"
                    class="tombol tombol-kecil grow gap-2 sm:grow-0"
                    :class="sesiLembar === urut ? 'tombol-utama' : 'tombol-sekunder'"
                    :aria-pressed="sesiLembar === urut"
                    @click="sesiLembar = urut"
                >
                    <span class="size-2.5 shrink-0 rounded-full" :class="satu.titik" aria-hidden="true" />
                    {{ satu.judul }}<template v-if="satu.jam"> · {{ satu.jam }}</template>
                </button>
            </div>

            <div class="mt-4 space-y-4">
                <div v-if="isiLembar.terisi.length">
                    <p class="label-kecil">Ruang</p>
                    <ul class="mt-2 space-y-2">
                        <li v-for="ruang in isiLembar.terisi" :key="ruang.id">
                            <button
                                type="button"
                                class="pilihan-tindakan min-h-12 w-full justify-between disabled:border-merek-200 disabled:bg-merek-50"
                                :disabled="! bolehDipilih(ruang.id)"
                                @click="pindahLewatLembar(ruang.id)"
                            >
                                <span class="font-semibold">{{ ruang.nama }}</span>
                                <span class="text-sm text-slate-600">{{ bolehDipilih(ruang.id) ? ruang.jumlah + ' siswa' : 'Sekarang di sini' }}</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <div v-if="isiLembar.kosong.length || isiLembar.tambahan.length">
                    <p class="label-kecil">Ruang kosong</p>
                    <ul class="mt-2 space-y-2">
                        <li v-for="ruang in [...isiLembar.kosong, ...isiLembar.tambahan]" :key="ruang.id">
                            <button type="button" class="pilihan-tindakan min-h-12 w-full" @click="pindahLewatLembar(ruang.id)">
                                <span class="font-semibold">{{ ruang.nama }}</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <div v-if="isiLembar.dijadwalkan.length">
                    <p class="label-kecil">Sudah dijadwalkan pukul {{ sesi[sesiLembar]?.jam }}</p>
                    <ul class="mt-2 space-y-2">
                        <li v-for="ruang in isiLembar.dijadwalkan" :key="ruang.id">
                            <button type="button" class="pilihan-tindakan min-h-12 w-full justify-between" @click="pindahLewatLembar(ruang.id)">
                                <span class="font-semibold">{{ ruang.nama }}</span>
                                <span class="text-sm text-slate-600">{{ ruang.isi }}</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <div v-if="isiLembar.lain.length">
                    <p class="label-kecil">Ruang kelas lain</p>
                    <ul class="mt-2 grid grid-cols-2 gap-2">
                        <li v-for="ruang in isiLembar.lain" :key="ruang.id">
                            <button type="button" class="pilihan-tindakan min-h-12 w-full" @click="pindahLewatLembar(ruang.id)">
                                <span class="font-semibold wrap-break-word">{{ ruang.nama }}</span>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            <template #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="dipindah = null">Batal</button>
            </template>
        </KartuPopup>

        <KartuPopup v-if="pilihLain" lembar @tutup="pilihLain = false">
            <template #judul>
                <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">Ruang lain</h2>
            </template>

            <ul v-if="isi.lain.length" class="mt-3 grid grid-cols-2 gap-2">
                <li v-for="ruang in isi.lain" :key="ruang.id">
                    <button type="button" class="pilihan-tindakan min-h-12 w-full" @click="tambahRuang(ruang.nama)">
                        <span class="font-semibold wrap-break-word">{{ ruang.nama }}</span>
                    </button>
                </li>
            </ul>

            <!-- Bukan <form>, karena papan ini duduk di dalam formulir jadwal,
                 dan formulir bersarang membuat Enter mengirim jadwalnya. -->
            <div class="mt-4 flex gap-2">
                <label for="nama-ruang-baru" class="sr-only">Nama ruang</label>
                <input
                    id="nama-ruang-baru"
                    v-model="namaBaru"
                    type="text"
                    maxlength="50"
                    list="daftar-ruangan"
                    class="isian min-w-0 grow"
                    placeholder="Atau tulis nama ruang, misalnya Aula"
                    @keydown.enter.prevent="tambahRuang(namaBaru)"
                >
                <button type="button" class="tombol tombol-utama shrink-0" :disabled="! namaBaru.trim()" @click="tambahRuang(namaBaru)">Tambah</button>
            </div>
        </KartuPopup>
    </div>
</template>
