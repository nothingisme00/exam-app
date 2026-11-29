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
    if (peristiwa.key === 'Escape' && terpilih.value.length && ! lembar.value && diubah.value === null) {
        batal()
    }
}

onMounted(() => window.addEventListener('keydown', esc))
onBeforeUnmount(() => window.removeEventListener('keydown', esc))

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
    <div>
        <div
            v-if="banyakSesi"
            role="tablist"
            aria-label="Sesi"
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
                {{ satu.judul }}<template v-if="satu.jam"> · {{ satu.jam }}</template>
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
            <p v-else class="text-sm text-slate-600">Ketuk kelas, lalu pilih ruangnya.</p>
        </div>

        <div v-if="isi.belum.length" class="mb-3 rounded-xl border-2 border-amber-200 bg-amber-50 px-3 py-2.5">
            <p class="text-base font-semibold text-amber-900">Belum dapat ruang</p>
            <ul class="mt-2 flex flex-wrap gap-2">
                <li v-for="satu in isi.belum" :key="satu.id">
                    <button
                        type="button"
                        :aria-pressed="terpilih.includes(satu.id)"
                        class="flex min-h-11 items-center gap-1.5 rounded-tombol border px-3"
                        :class="terpilih.includes(satu.id)
                            ? 'border-merek-700 bg-merek-700 text-white'
                            : 'border-amber-300 bg-white text-amber-900 hover:border-amber-500'"
                        @click="alih(satu.id)"
                    >
                        <Ikon v-if="terpilih.includes(satu.id)" nama="centang" kelas="h-4 w-4 shrink-0" />
                        <span class="text-base font-semibold">{{ satu.label }}</span>
                        <span class="text-sm tabular-nums" :class="terpilih.includes(satu.id) ? 'text-white' : 'text-slate-600'">· {{ satu.jumlah }}</span>
                    </button>
                </li>
            </ul>
        </div>

        <ul v-if="isi.terisi.length" class="daftar">
            <li
                v-for="ruang in isi.terisi"
                :key="ruang.id"
                class="px-3 py-2 sm:flex sm:items-start sm:gap-4"
            >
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
                    <ul class="flex flex-wrap gap-2">
                        <li v-for="kartu in ruang.kartu" :key="kartu.id">
                            <button
                                type="button"
                                :aria-pressed="terpilih.includes(kartu.id)"
                                class="flex min-h-11 items-center gap-1.5 rounded-tombol border px-3"
                                :class="terpilih.includes(kartu.id)
                                    ? 'border-merek-700 bg-merek-700 text-white'
                                    : 'border-merek-200 bg-merek-50 text-merek-800 hover:border-merek-400'"
                                @click="alih(kartu.id)"
                            >
                                <Ikon v-if="terpilih.includes(kartu.id)" nama="centang" kelas="h-4 w-4 shrink-0" />
                                <span class="text-base font-semibold">{{ kartu.label }}</span>
                                <span class="text-sm tabular-nums" :class="terpilih.includes(kartu.id) ? 'text-white' : 'text-slate-600'">· {{ kartu.jumlah }}</span>
                            </button>
                        </li>
                    </ul>
                </div>
            </li>
        </ul>

        <datalist id="daftar-ruangan">
            <option v-for="nama in ruangan" :key="nama" :value="nama" />
        </datalist>

        <KartuPopup v-if="lembar" lembar @tutup="lembar = false">
            <template #judul>
                <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">Pindahkan {{ sebutan }} ke</h2>
            </template>

            <div class="mt-3 space-y-4">
                <div v-if="banyakSesi" role="group" aria-label="Sesi" class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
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
                        {{ satu.judul }}<template v-if="satu.jam"> · {{ satu.jam }}</template>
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
