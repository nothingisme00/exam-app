<script setup>
// Daftar soal di bawah formulir menulis soal. Satu baris per soal, dengan
// kuncinya langsung terbaca, supaya guru bisa memeriksa tanpa membuka soal
// satu per satu. Klik baris membuka soalnya di formulir untuk diubah, sama
// dengan klik papan nomor, dan klik lagi untuk kembali ke soal baru.
//
// Soal satu cerita tampil sebagai satu blok di bawah judul ceritanya dan
// digeser utuh, karena siswa selalu menerimanya berurutan.
//
// Soal yang tidak diacak diatur di kartu AturTidakDiacak, dibuka dari tombol
// di atas daftar. Di daftar ini soal itu cukup bernomor kuning. Nomor di
// daftar sama dengan nomor yang dilihat siswa, karena server menahan soal
// itu di nomornya. Keputusan pemilik produk 3 Oktober 2026, menggantikan
// gembok kecil di tiap baris yang sulit dipahami.
//
// Menyimpan urutan dan menanyakan konfirmasi tetap di halaman perakitan.
import { computed, ref } from 'vue'
import AturTidakDiacak from './AturTidakDiacak.vue'
import Ikon from './Ikon.vue'
import { layarSm } from '../layar.js'
import { datar } from '../soal/rumus.js'
import { ditahan, geserBlok, geserDalamBlok, susunBlok } from '../soal/urutan.js'

const props = defineProps({
    soal: { type: Array, required: true },
    cerita: { type: Array, default: () => [] },
    disunting: { type: Number, default: null },
    // Jumlah soal yang dikerjakan siswa, kosong berarti semua soal.
    dikerjakan: { type: Number, default: null },
})

const emit = defineEmits(['pilih', 'ubah', 'keluarkan', 'aturCerita', 'hapusCerita'])

const JENIS = { pg: 'PG', pgk: 'PG kompleks', kategori: 'PG kategori', esai: 'Esai' }

const TOMBOL_IKON = 'flex h-11 w-11 items-center justify-center rounded-lg text-slate-500 hover:bg-white hover:text-slate-900 disabled:opacity-30 disabled:hover:bg-transparent sm:h-9 sm:w-9'

const blok = computed(() => susunBlok(props.soal))

// Blok milik tiap soal, dicari lewat urutan datarnya.
const blokSoal = computed(() => blok.value.flatMap((satu, nomor) => satu.soal.map(() => nomor)))

const ceritaDari = (id) => props.cerita.find((satu) => satu.id === id)
const namaCerita = (id) => ceritaDari(id)?.nama ?? 'Cerita'

const tertahan = (urut) => ditahan(blok.value[blokSoal.value[urut]])
const jumlahTertahan = computed(() => blok.value.filter(ditahan).reduce((jumlah, satu) => jumlah + satu.soal.length, 0))
const adaSoalLepas = computed(() => props.soal.some((satu) => ! satu.stimulus_id))

const kartuTetap = ref(false)

function simpanTetap(baru) {
    kartuTetap.value = false
    ubah(baru)
}

// Tombol naik, turun, dan keluarkan di HP baru tampil lewat tautan Atur
// urutan. Di layar lebar selalu tampil.
const atur = ref(false)

// Di HP daftarnya terlipat dan judulnya jadi tombol pembuka, sama dengan
// papan nomor soal, supaya keduanya bertumpuk rapi di bawah formulir.
// Permintaan pemilik produk 3 Oktober 2026. Di layar lebar selalu terbuka.
const terbuka = ref(false)
const daftarTampil = computed(() => layarSm.value || terbuka.value)

function keterangan(satu) {
    // Benar dan Salah PG kategori selalu ditahan, jadi tidak perlu disebut.
    const ditahanPilihan = satu.jenis === 'kategori' ? 0 : satu.pilihan.filter((pilih) => pilih.tetap).length

    return [
        satu.tetap && ! satu.stimulus_id ? 'Tidak diacak' : null,
        JENIS[satu.jenis],
        satu.jenis === 'esai'
            ? null
            : 'Kunci: ' + satu.pilihan.filter((pilih) => pilih.benar).map((pilih) => datar(pilih.teks)).join(', '),
        satu.gambar ? 'Gambar' : null,
        ditahanPilihan ? ditahanPilihan + ' pilihan ditahan' : null,
    ].filter(Boolean).join(' · ')
}

function ubah(baru) {
    if (baru !== props.soal) {
        emit('ubah', baru)
    }
}

// Soal lepas bergerak satu blok, anggota cerita hanya di dalam ceritanya.
function geser(urut, arah) {
    const satu = props.soal[urut]

    ubah(satu.stimulus_id
        ? geserDalamBlok(props.soal, urut, arah)
        : geserBlok(props.soal, blokSoal.value[urut], arah))
}

// Tombol naik atau turun mati kalau soalnya sudah di ujung tempat ia boleh
// bergerak, yaitu ujung daftar untuk soal lepas dan ujung cerita untuk
// anggota cerita.
function diUjung(urut, arah) {
    const satu = props.soal[urut]

    if (! satu.stimulus_id) {
        const tujuan = blokSoal.value[urut] + arah

        return tujuan < 0 || tujuan >= blok.value.length
    }

    return props.soal[urut + arah]?.stimulus_id !== satu.stimulus_id
}
</script>

<template>
    <div class="kartu">
        <div class="flex items-center justify-between gap-3">
            <h2 class="min-w-0 grow text-base font-semibold sm:text-lg">
                <button
                    v-if="! layarSm"
                    type="button"
                    class="-my-2 flex min-h-11 w-full items-center justify-between gap-2 text-left"
                    :aria-expanded="terbuka"
                    aria-controls="isi-daftar-soal"
                    @click="terbuka = ! terbuka"
                >
                    <span>Daftar soal <span class="text-slate-500">({{ soal.length }})</span></span>
                    <Ikon nama="panah" :kelas="'h-5 w-5 shrink-0 transition-transform ' + (terbuka ? '-rotate-90' : 'rotate-90')" />
                </button>
                <template v-else>Daftar soal <span class="text-slate-500">({{ soal.length }})</span></template>
            </h2>
            <button v-if="daftarTampil" type="button" class="tombol tombol-sekunder tombol-kecil sm:hidden" :aria-pressed="atur" @click="atur = ! atur">
                {{ atur ? 'Selesai' : 'Atur urutan' }}
            </button>
        </div>

        <div v-show="daftarTampil" id="isi-daftar-soal">
            <!-- Soal dihubungkan ke cerita sesudah ditulis, keputusan pemilik
                 produk 16 Oktober 2026. Hanya muncul kalau masih ada soal lepas. -->
            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="kartuTetap = true">
                    <span>Pilih soal yang tidak diacak<template v-if="jumlahTertahan"> ({{ jumlahTertahan }})</template></span>
                </button>
                <button v-if="adaSoalLepas" type="button" class="tombol tombol-sekunder tombol-kecil" @click="emit('aturCerita', null)">
                    Buat soal cerita
                </button>
            </div>

            <AturTidakDiacak
                v-if="kartuTetap"
                :soal="soal"
                :cerita="cerita"
                :dikerjakan="dikerjakan"
                @simpan="simpanTetap"
                @tutup="kartuTetap = false"
            />

            <ol class="mt-3 space-y-1">
                <template v-for="(satu, urut) in soal" :key="satu.id">
                    <!-- Judul blok cerita, tepat di atas soal pertamanya. Satu
                         cerita selalu ditahan utuh lewat judulnya. -->
                    <li
                        v-if="satu.stimulus_id && blok[blokSoal[urut]].mulai === urut"
                        class="flex flex-wrap items-center gap-x-2 pt-2 pr-1 pl-2"
                    >
                        <p class="min-w-0 grow text-base font-semibold">
                            {{ namaCerita(satu.stimulus_id) }}
                            <span class="font-normal text-slate-500">· {{ blok[blokSoal[urut]].soal.length }} soal</span>
                            <span v-if="tertahan(urut)" class="font-normal text-amber-800"> · Tidak diacak</span>
                        </p>

                        <div class="flex shrink-0 items-center">
                            <!-- Teks, gambar, dan soal anggotanya diatur di kartu
                                 yang sama dengan Buat soal cerita. -->
                            <button
                                type="button"
                                class="tombol tombol-sekunder tombol-kecil mr-2"
                                :aria-label="'Ubah ' + namaCerita(satu.stimulus_id)"
                                @click="emit('aturCerita', satu.stimulus_id)"
                            >
                                Ubah
                            </button>
                            <div class="sm:flex" :class="atur ? 'flex' : 'hidden'">
                                <button
                                    type="button"
                                    :class="TOMBOL_IKON"
                                    :disabled="blokSoal[urut] === 0"
                                    :aria-label="'Naikkan ' + namaCerita(satu.stimulus_id)"
                                    :title="'Naikkan ' + namaCerita(satu.stimulus_id)"
                                    @click="ubah(geserBlok(soal, blokSoal[urut], -1))"
                                >
                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10 4a1 1 0 0 1 .7.3l5 5a1 1 0 0 1-1.4 1.4L11 7.4V15a1 1 0 1 1-2 0V7.4l-3.3 3.3a1 1 0 0 1-1.4-1.4l5-5A1 1 0 0 1 10 4Z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    :class="TOMBOL_IKON"
                                    :disabled="blokSoal[urut] === blok.length - 1"
                                    :aria-label="'Turunkan ' + namaCerita(satu.stimulus_id)"
                                    :title="'Turunkan ' + namaCerita(satu.stimulus_id)"
                                    @click="ubah(geserBlok(soal, blokSoal[urut], 1))"
                                >
                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10 16a1 1 0 0 1-.7-.3l-5-5a1 1 0 0 1 1.4-1.4L9 12.6V5a1 1 0 1 1 2 0v7.6l3.3-3.3a1 1 0 0 1 1.4 1.4l-5 5a1 1 0 0 1-.7.3Z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    class="flex h-11 w-11 items-center justify-center rounded-tombol text-slate-500 hover:bg-white hover:text-red-700 sm:h-9 sm:w-9"
                                    :aria-label="'Hapus ' + namaCerita(satu.stimulus_id)"
                                    :title="'Hapus ' + namaCerita(satu.stimulus_id) + ', soalnya tetap ada'"
                                    @click="emit('hapusCerita', ceritaDari(satu.stimulus_id))"
                                >
                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M8 2a1 1 0 0 0-1 1v1H4a1 1 0 0 0 0 2h.1l.8 10.1A2 2 0 0 0 6.9 18h6.2a2 2 0 0 0 2-1.9L15.9 6h.1a1 1 0 1 0 0-2h-3V3a1 1 0 0 0-1-1H8Zm1 6a1 1 0 0 0-2 0v6a1 1 0 1 0 2 0V8Zm4 0a1 1 0 1 0-2 0v6a1 1 0 1 0 2 0V8Z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </li>

                    <li
                        class="flex items-center gap-x-2 rounded-xl pr-1"
                        :class="[disunting === urut ? 'bg-merek-50' : 'hover:bg-slate-50', { 'ml-6': satu.stimulus_id }]"
                    >
                        <button
                            type="button"
                            class="flex min-w-0 flex-1 items-start gap-3 rounded-xl px-2 py-2.5 text-left"
                            :aria-pressed="disunting === urut"
                            title="Ubah soal ini"
                            @click="emit('pilih', disunting === urut ? null : urut)"
                        >
                            <span
                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md border text-sm font-semibold tabular-nums"
                                :class="[
                                    tertahan(urut) ? 'border-amber-500 bg-amber-100 text-amber-900' : 'border-emerald-600 bg-emerald-100 text-emerald-900',
                                    { 'ring-2 ring-merek-700 ring-offset-1': disunting === urut },
                                ]"
                            >
                                {{ urut + 1 }}
                            </span>
                            <span class="min-w-0">
                                <span class="line-clamp-2 text-base sm:line-clamp-1">{{ datar(satu.teks) }}</span>
                                <span class="mt-0.5 block truncate text-sm text-slate-500">{{ keterangan(satu) }}</span>
                            </span>
                        </button>

                        <!-- Di HP tombolnya baru muncul lewat Atur urutan, supaya
                             teks soal tidak terpotong jadi beberapa huruf. -->
                        <div class="shrink-0 sm:flex" :class="atur ? 'flex' : 'hidden'">
                            <button
                                type="button"
                                :class="TOMBOL_IKON"
                                :disabled="diUjung(urut, -1)"
                                :aria-label="'Naikkan soal ' + (urut + 1)"
                                :title="'Naikkan soal ' + (urut + 1)"
                                @click="geser(urut, -1)"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 4a1 1 0 0 1 .7.3l5 5a1 1 0 0 1-1.4 1.4L11 7.4V15a1 1 0 1 1-2 0V7.4l-3.3 3.3a1 1 0 0 1-1.4-1.4l5-5A1 1 0 0 1 10 4Z" clip-rule="evenodd" />
                                </svg>
                            </button>
                            <button
                                type="button"
                                :class="TOMBOL_IKON"
                                :disabled="diUjung(urut, 1)"
                                :aria-label="'Turunkan soal ' + (urut + 1)"
                                :title="'Turunkan soal ' + (urut + 1)"
                                @click="geser(urut, 1)"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 16a1 1 0 0 1-.7-.3l-5-5a1 1 0 0 1 1.4-1.4L9 12.6V5a1 1 0 1 1 2 0v7.6l3.3-3.3a1 1 0 0 1 1.4 1.4l-5 5a1 1 0 0 1-.7.3Z" clip-rule="evenodd" />
                                </svg>
                            </button>
                            <button
                                type="button"
                                class="flex h-11 w-11 items-center justify-center rounded-tombol text-slate-500 hover:bg-white hover:text-red-700 sm:h-9 sm:w-9"
                                :aria-label="'Keluarkan soal ' + (urut + 1)"
                                :title="'Keluarkan soal ' + (urut + 1)"
                                @click="emit('keluarkan', satu)"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M5.3 5.3a1 1 0 0 1 1.4 0L10 8.6l3.3-3.3a1 1 0 1 1 1.4 1.4L11.4 10l3.3 3.3a1 1 0 0 1-1.4 1.4L10 11.4l-3.3 3.3a1 1 0 0 1-1.4-1.4L8.6 10 5.3 6.7a1 1 0 0 1 0-1.4Z" />
                                </svg>
                            </button>
                        </div>
                    </li>
                </template>
            </ol>
        </div>
    </div>
</template>
