<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import Ikon from './Ikon.vue'
import KartuPopup from './KartuPopup.vue'
import { tujuanPindah } from '../jadwal.js'

// Pembagian ruang di Jadwalkan ujian seperti papan pengumuman ruang: tiap
// ruang satu baris rapat berisi pil kelasnya. Operator mengetuk satu atau
// beberapa pil, lalu memilih ruang tujuannya di satu lembar yang dipilah Ujian
// ini, Sudah dijadwalkan, lalu ruang kelas lain per jenjang. Keputusan pemilik
// produk 29 November 2026, menggantikan seret dan tombol Tambah kelas di tiap
// ruang yang membuat halaman panjang dan pindah ke jenjang lain empat langkah.
//
// Di laptop pil juga bisa diseret dengan tetikus ke ruang lain atau ke Belum
// dapat ruang, pilihan saya yang disetujui pemilik produk di hari yang sama.
// Hanya tetikus: seret dengan jari sudah dicoba dan dinilai ribet, jadi di HP
// ketukan tetap memilih. Dropdown per kelas tidak dipakai karena sama dengan
// lembar Pindahkan tetapi tanpa pilahan jenjang dan membuat baris tinggi.
//
// Daftar ini hanya menampilkan. Halaman yang menulis ruang, sesi, dan nama
// ruang lewat emit, sekaligus mencatat riwayat Urungkan dan Ulangi.
//
// Tidak ada <form> di sini, karena daftar ini duduk di dalam formulir jadwal
// dan formulir bersarang membuat Enter mengirim jadwalnya.
const props = defineProps({
    // Satu butir per sesi, hasil papanSesi di resources/js/jadwal.js.
    papan: { type: Array, required: true },
    // Satu butir per sesi, { judul, titik }, judulnya jam mulai.
    sesi: { type: Array, required: true },
    // Nama ruang yang pernah dipakai tahun ini, usulan isian nama.
    ruangan: { type: Array, default: () => [] },
})

const emit = defineEmits(['masukkan', 'keluarkan', 'ganti-nama'])

const aktif = ref(0)
watch(() => props.sesi.length, (jumlah) => {
    aktif.value = Math.min(aktif.value, jumlah - 1)
})

const isi = computed(() => props.papan[aktif.value] ?? props.papan[0])
const banyakSesi = computed(() => props.sesi.length > 1)

// ---- Pilihan ----

const dipilih = ref([])
watch(aktif, () => {
    dipilih.value = []
})

const kartuSesi = computed(() => [...isi.value.belum, ...isi.value.terisi.flatMap((ruang) => ruang.kartu)])

// Kelas yang sudah tidak tampil di sesi ini, misalnya siswanya dilepas, tidak
// ikut terpindah tanpa terlihat.
const terpilih = computed(() => dipilih.value.filter((id) => kartuSesi.value.some((kartu) => kartu.id === id)))

const sebutan = computed(() => terpilih.value.length === 1
    ? kartuSesi.value.find((kartu) => kartu.id === terpilih.value[0]).label
    : terpilih.value.length + ' kelas')

function alih(id) {
    // Klik yang menyusul seret bukan ketukan.
    if (baruDiseret) {
        baruDiseret = false

        return
    }

    dipilih.value = dipilih.value.includes(id)
        ? dipilih.value.filter((satu) => satu !== id)
        : [...dipilih.value, id]
}

function batal() {
    dipilih.value = []
}

function keluarkan() {
    emit('keluarkan', terpilih.value)
    batal()
}

function esc(peristiwa) {
    if (peristiwa.key !== 'Escape') {
        return
    }

    if (seret.value) {
        peristiwa.preventDefault()
        selesaiSeret()
    } else if (terpilih.value.length && ! lembar.value && diubah.value === null) {
        batal()
    }
}

onMounted(() => window.addEventListener('keydown', esc))
onBeforeUnmount(() => {
    window.removeEventListener('keydown', esc)
    selesaiSeret()
})

// ---- Seret dengan tetikus ----

// Jarak penunjuk bergeser sebelum dianggap menyeret, bukan mengetuk.
const AMBANG_PIKSEL = 5

// Tujuan pita Belum dapat ruang.
const BELUM = 'belum'

const akar = ref(null)
const seret = ref(null)
let tekanan = null
let baruDiseret = false

// Pil yang terpilih membawa semua kelas terpilih, pil lain hanya dirinya.
function tekan(peristiwa, kartu, dari) {
    if (peristiwa.pointerType !== 'mouse' || peristiwa.button !== 0) {
        return
    }

    const ids = terpilih.value.includes(kartu.id) ? [...terpilih.value] : [kartu.id]
    const kotak = peristiwa.currentTarget.getBoundingClientRect()

    tekanan = {
        ids,
        label: ids.length === 1 ? kartu.label : ids.length + ' kelas',
        dari,
        x0: peristiwa.clientX,
        y0: peristiwa.clientY,
        dx: peristiwa.clientX - kotak.left,
        dy: peristiwa.clientY - kotak.top,
    }

    window.addEventListener('pointermove', gerak)
    window.addEventListener('pointerup', lepas)
    window.addEventListener('pointercancel', selesaiSeret)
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

    peristiwa.preventDefault()
    seret.value.x = peristiwa.clientX
    seret.value.y = peristiwa.clientY
    cariTujuan()
}

// Tujuan dibaca dari baris di bawah penunjuk. Bayangan pil tidak menangkap
// penunjuk, jadi yang terbaca baris di belakangnya.
function cariTujuan() {
    const s = seret.value
    const di = document.elementFromPoint(s.x, s.y)

    s.tujuan = di && akar.value?.contains(di) ? di.closest('[data-ruang]')?.dataset.ruang ?? null : null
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

    // Klik hanya menyusul kalau dilepas di atas pil yang sama, jadi tandanya
    // dibuang sesudah klik itu sempat lewat.
    baruDiseret = true
    setTimeout(() => {
        baruDiseret = false
    })

    if (! s.tujuan || s.tujuan === s.dari) {
        return
    }

    if (s.tujuan === BELUM) {
        emit('keluarkan', s.ids)
    } else {
        emit('masukkan', s.ids, s.tujuan, aktif.value)
    }

    batal()
}

function selesaiSeret() {
    tekanan = null
    seret.value = null
    window.removeEventListener('pointermove', gerak)
    window.removeEventListener('pointerup', lepas)
    window.removeEventListener('pointercancel', selesaiSeret)
}

// Semua tujuan menyala selama menyeret, kecuali tempat asalnya.
function tujuanSeret(id) {
    return Boolean(seret.value) && id !== seret.value.dari
}

function disorot(id) {
    return tujuanSeret(id) && seret.value.tujuan === id
}

function diseret(id) {
    return Boolean(seret.value) && seret.value.ids.includes(id)
}

// ---- Lembar Pindahkan ----

const lembar = ref(false)
const sesiTujuan = ref(0)
const kunciKelompok = ref('ujian')
const namaBaru = ref('')

function bukaLembar() {
    sesiTujuan.value = aktif.value
    kunciKelompok.value = 'ujian'
    namaBaru.value = ''
    lembar.value = true
}

function pilihSesiTujuan(urut) {
    sesiTujuan.value = urut
    kunciKelompok.value = 'ujian'
}

const kelompok = computed(() => {
    const tujuan = tujuanPindah(props.papan[sesiTujuan.value] ?? isi.value)

    return [
        { kunci: 'ujian', nama: 'Ujian ini', ruang: tujuan.ujian },
        ...(tujuan.dijadwalkan.length ? [{ kunci: 'dijadwalkan', nama: 'Sudah dijadwalkan', ruang: tujuan.dijadwalkan }] : []),
        ...tujuan.jenjang.map((satu) => ({
            kunci: 'jenjang:' + (satu.kunci ?? 'lain'),
            nama: satu.kunci === null ? satu.nama : 'Kelas ' + satu.nama,
            ruang: satu.ruang.map((ruang) => ({ ...ruang, kelas: [], isi: 'Ruang kelas' })),
        })),
    ]
})

const kelompokAktif = computed(() => kelompok.value.find((satu) => satu.kunci === kunciKelompok.value) ?? kelompok.value[0])

function diSini(ruang) {
    return ruang.kelas.length > 0 && terpilih.value.every((id) => ruang.kelas.includes(id))
}

// Daftar ikut pindah ke sesi tujuan supaya kelasnya terlihat di tempat barunya.
function pindahKe(id) {
    emit('masukkan', terpilih.value, id, sesiTujuan.value)
    lembar.value = false
    aktif.value = sesiTujuan.value
    batal()
}

function pakaiNama() {
    const rapi = namaBaru.value.trim()

    if (rapi !== '') {
        pindahKe('ruang:' + rapi)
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
        <div
            v-if="banyakSesi"
            role="tablist"
            aria-label="Jam mulai"
            class="mb-3 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap"
        >
            <button
                v-for="(satu, urut) in sesi"
                :key="urut"
                type="button"
                role="tab"
                :aria-selected="aktif === urut"
                class="tombol tombol-kecil gap-2 px-2 sm:px-4"
                :class="aktif === urut ? 'tombol-utama' : 'tombol-sekunder'"
                @click="aktif = urut"
            >
                <span class="size-2.5 shrink-0 rounded-full" :class="satu.titik" aria-hidden="true" />
                {{ satu.judul }}
            </button>
        </div>

        <!-- Petunjuk dan bilah pilihan berbagi satu tempat supaya pil yang
             diketuk tidak bergeser. Bilahnya menempel di atas, bukan di bawah,
             karena celah kaki di bawah 1280 piksel sudah berisi Jadwalkan. -->
        <div
            class="mb-3 flex min-h-14 flex-wrap items-center gap-2 rounded-xl border py-1.5"
            :class="terpilih.length
                ? 'sticky top-20 z-10 border-merek-200 bg-merek-50 px-2 shadow-sm'
                : 'border-transparent'"
        >
            <template v-if="terpilih.length">
                <button
                    type="button"
                    class="flex size-11 shrink-0 items-center justify-center rounded-tombol text-slate-600 hover:bg-white hover:text-slate-900"
                    aria-label="Batal memilih"
                    title="Batal memilih (Esc)"
                    @click="batal"
                >
                    <Ikon nama="tutup" kelas="h-5 w-5" />
                </button>
                <p class="mr-auto min-w-0 text-base font-semibold text-merek-800 wrap-break-word">{{ sebutan }} dipilih</p>
                <div class="flex gap-2 max-sm:basis-full">
                    <button type="button" class="tombol tombol-sekunder tombol-kecil max-sm:grow" @click="keluarkan">Keluarkan</button>
                    <button type="button" class="tombol tombol-utama tombol-kecil max-sm:grow" @click="bukaLembar">Pindahkan</button>
                </div>
            </template>
            <p v-else class="text-sm text-slate-600">
                Ketuk kelas, lalu pilih ruangnya.<span class="hidden pointer-fine:inline"> Atau seret ke ruang lain.</span>
            </p>
        </div>

        <!-- Hanya kalau ada isinya, bukan juga selama menyeret, karena pita
             yang tiba tiba muncul mendorong daftar turun di bawah penunjuk.
             Mengeluarkan kelas tetap lewat Keluarkan. -->
        <div
            v-if="isi.belum.length"
            :key="'belum-' + aktif"
            :data-ruang="BELUM"
            class="relative mb-3 rounded-xl border-2 px-3 py-2.5"
            :class="disorot(BELUM)
                ? 'border-merek-700 bg-merek-50'
                : tujuanSeret(BELUM) ? 'border-dashed border-merek-300 bg-amber-50' : 'border-amber-200 bg-amber-50'"
        >
            <span v-if="tujuanSeret(BELUM)" class="absolute -top-3 right-3 rounded-md bg-merek-700 px-2 py-0.5 text-sm font-medium text-white">Lepas di sini</span>
            <p class="text-base font-semibold text-amber-900">Belum dapat ruang</p>
            <TransitionGroup tag="ul" class="mt-2 flex flex-wrap gap-2" enter-from-class="opacity-0 scale-95 motion-reduce:scale-100" enter-active-class="transition-[opacity,scale] duration-200 ease-muncul motion-reduce:transition-opacity">
                <li v-for="satu in isi.belum" :key="satu.id">
                    <button
                        type="button"
                        :aria-pressed="terpilih.includes(satu.id)"
                        class="flex min-h-11 items-center gap-1.5 rounded-tombol border px-3 select-none pointer-fine:cursor-grab"
                        :class="[
                            terpilih.includes(satu.id)
                                ? 'border-merek-700 bg-merek-700 text-white'
                                : 'border-amber-300 bg-white text-amber-900 hover:border-amber-500',
                            diseret(satu.id) ? 'opacity-40' : '',
                        ]"
                        @pointerdown="tekan($event, satu, BELUM)"
                        @click="alih(satu.id)"
                    >
                        <Ikon v-if="terpilih.includes(satu.id)" nama="centang" kelas="h-4 w-4 shrink-0" />
                        <span class="text-base font-semibold">{{ satu.label }}</span>
                        <span class="text-sm tabular-nums" :class="terpilih.includes(satu.id) ? 'text-white' : 'text-slate-600'">· {{ satu.jumlah }}</span>
                    </button>
                </li>
            </TransitionGroup>
        </div>

        <!-- Sorotan seret di dalam baris, supaya baris tidak bergeser saat
             seret dimulai dan tandanya tidak terpotong overflow .daftar. -->
        <!-- Pil dan ruang yang baru masuk muncul pelan, supaya operator tahu ke
             mana kelasnya pindah. Hanya masuk, tanpa appear, dan dipasang ulang
             tiap ganti jam lewat key, jadi membuka halaman atau ganti tab tidak
             menganimasikan semuanya. -->
        <TransitionGroup v-if="isi.terisi.length" :key="'terisi-' + aktif" tag="ul" class="daftar" enter-from-class="opacity-0 scale-95 motion-reduce:scale-100" enter-active-class="transition-[opacity,scale] duration-200 ease-muncul motion-reduce:transition-opacity">
            <li
                v-for="ruang in isi.terisi"
                :key="ruang.id"
                :data-ruang="ruang.id"
                class="relative px-3 py-2 sm:flex sm:items-start sm:gap-4"
                :class="disorot(ruang.id) ? 'bg-merek-50 ring-2 ring-merek-700 ring-inset' : tujuanSeret(ruang.id) ? 'bg-slate-50' : ''"
            >
                <span v-if="tujuanSeret(ruang.id)" class="pointer-events-none absolute top-1.5 right-2 rounded-md bg-merek-700 px-2 py-0.5 text-sm font-medium text-white">Lepas di sini</span>
                <div class="flex min-h-11 items-center gap-1 sm:w-60 sm:shrink-0">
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
                        <div class="min-w-0 grow">
                            <h4 class="text-base font-semibold wrap-break-word">{{ /^ruang\b/i.test(ruang.nama) ? ruang.nama : 'Ruang ' + ruang.nama }}</h4>
                            <p class="text-sm text-slate-600 tabular-nums">{{ ruang.jumlah }} siswa</p>
                        </div>
                        <button
                            v-if="! ruang.luar"
                            type="button"
                            class="flex size-11 shrink-0 items-center justify-center rounded-tombol text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                            :aria-label="'Ganti nama ruang ' + ruang.nama"
                            :title="'Ganti nama ruang ' + ruang.nama"
                            @click="mulaiUbah(ruang)"
                        >
                            <Ikon nama="ubah" kelas="h-5 w-5" />
                        </button>
                    </template>
                </div>

                <div class="min-w-0 grow sm:py-0.5">
                    <p v-if="ruang.gabung" class="mb-1.5 text-sm text-merek-800">Bergabung dengan {{ ruang.gabung }}</p>
                    <TransitionGroup tag="ul" class="flex flex-wrap gap-2" enter-from-class="opacity-0 scale-95 motion-reduce:scale-100" enter-active-class="transition-[opacity,scale] duration-200 ease-muncul motion-reduce:transition-opacity">
                        <li v-for="kartu in ruang.kartu" :key="kartu.id">
                            <button
                                type="button"
                                :aria-pressed="terpilih.includes(kartu.id)"
                                class="flex min-h-11 items-center gap-1.5 rounded-tombol border px-3 select-none pointer-fine:cursor-grab"
                                :class="[
                                    terpilih.includes(kartu.id)
                                        ? 'border-merek-700 bg-merek-700 text-white'
                                        : 'border-merek-200 bg-merek-50 text-merek-800 hover:border-merek-400',
                                    diseret(kartu.id) ? 'opacity-40' : '',
                                ]"
                                @pointerdown="tekan($event, kartu, ruang.id)"
                                @click="alih(kartu.id)"
                            >
                                <Ikon v-if="terpilih.includes(kartu.id)" nama="centang" kelas="h-4 w-4 shrink-0" />
                                <span class="text-base font-semibold">{{ kartu.label }}</span>
                                <span class="text-sm tabular-nums" :class="terpilih.includes(kartu.id) ? 'text-white' : 'text-slate-600'">· {{ kartu.jumlah }}</span>
                            </button>
                        </li>
                    </TransitionGroup>
                </div>
            </li>
        </TransitionGroup>

        <!-- Pil yang diseret, melayang di atas halaman jadi boleh berbayangan. -->
        <div
            v-if="seret"
            class="pointer-events-none fixed z-50 flex min-h-11 items-center rounded-tombol border border-merek-700 bg-white px-3 text-base font-semibold text-merek-800 shadow-xl"
            :style="{ left: seret.x - seret.dx + 'px', top: seret.y - seret.dy + 'px' }"
            aria-hidden="true"
        >
            {{ seret.label }}
        </div>

        <datalist id="daftar-ruangan">
            <option v-for="nama in ruangan" :key="nama" :value="nama" />
        </datalist>

        <KartuPopup v-if="lembar" lembar @tutup="lembar = false">
            <template #judul>
                <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">Pindahkan {{ sebutan }} ke</h2>
            </template>

            <div class="mt-3 space-y-4">
                <div v-if="banyakSesi" role="group" aria-label="Jam mulai" class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                    <button
                        v-for="(satu, urut) in sesi"
                        :key="urut"
                        type="button"
                        class="tombol tombol-kecil gap-2 px-2 sm:px-4"
                        :class="sesiTujuan === urut ? 'tombol-utama' : 'tombol-sekunder'"
                        :aria-pressed="sesiTujuan === urut"
                        @click="pilihSesiTujuan(urut)"
                    >
                        <span class="size-2.5 shrink-0 rounded-full" :class="satu.titik" aria-hidden="true" />
                        {{ satu.judul }}
                    </button>
                </div>

                <div role="group" aria-label="Ruang dari" class="flex flex-wrap gap-2">
                    <button
                        v-for="satu in kelompok"
                        :key="satu.kunci"
                        type="button"
                        class="tombol tombol-kecil gap-1.5 px-3"
                        :class="kelompokAktif.kunci === satu.kunci ? 'tombol-utama' : 'tombol-sekunder'"
                        :aria-pressed="kelompokAktif.kunci === satu.kunci"
                        @click="kunciKelompok = satu.kunci"
                    >
                        {{ satu.nama }}
                        <span class="text-sm font-normal opacity-80 tabular-nums">{{ satu.ruang.length }}</span>
                    </button>
                </div>

                <p v-if="! kelompokAktif.ruang.length" class="text-base text-slate-600">Belum ada ruang di sini.</p>

                <ul v-else class="grid grid-cols-2 gap-2">
                    <li v-for="ruang in kelompokAktif.ruang" :key="ruang.id">
                        <button
                            type="button"
                            class="pilihan-tindakan min-h-14 flex-col items-start justify-center gap-0 disabled:cursor-default disabled:opacity-60 disabled:hover:border-slate-200 disabled:hover:bg-white"
                            :disabled="diSini(ruang)"
                            @click="pindahKe(ruang.id)"
                        >
                            <span class="font-semibold wrap-break-word">{{ ruang.nama }}</span>
                            <span class="text-sm text-slate-600 wrap-break-word">{{ diSini(ruang) ? 'Sekarang di sini' : ruang.isi }}</span>
                        </button>
                    </li>
                </ul>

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
                        @keydown.enter.prevent="pakaiNama"
                    >
                    <button type="button" class="tombol tombol-utama shrink-0" :disabled="! namaBaru.trim()" @click="pakaiNama">Pakai</button>
                </div>
            </div>
        </KartuPopup>
    </div>
</template>
