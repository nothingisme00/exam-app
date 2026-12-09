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
import { computed, ref, useTemplateRef } from 'vue'
import AturTidakDiacak from './AturTidakDiacak.vue'
import Ikon from './Ikon.vue'
import { layarSm } from '../layar.js'
import { datar } from '../soal/rumus.js'
import { ditahan, geserBlok, geserDalamBlok, pindahBlok, pindahDalamBlok, susunBlok } from '../soal/urutan.js'

const props = defineProps({
    soal: { type: Array, required: true },
    cerita: { type: Array, default: () => [] },
    disunting: { type: Number, default: null },
    // Jumlah soal yang dikerjakan siswa, kosong berarti semua soal.
    dikerjakan: { type: Number, default: null },
    // Mati begitu target soal tercapai.
    bisaSalin: { type: Boolean, default: true },
})

const emit = defineEmits(['pilih', 'ubah', 'keluarkan', 'salin', 'aturCerita', 'hapusCerita'])

const JENIS = { pg: 'PG', pgk: 'PG kompleks', kategori: 'PG kategori', esai: 'Esai' }

const TOMBOL_IKON = 'flex h-11 w-11 items-center justify-center rounded-lg text-slate-500 hover:bg-white hover:text-slate-900 disabled:opacity-30 disabled:hover:bg-transparent sm:h-9 sm:w-9'

// Seret untuk mengurutkan, permintaan pemilik produk 19 November 2026.
// Selama diseret, daftar digambar dari urutan sementara. Dilepas, urutannya
// dikirim sekali lewat ubah, sama dengan tombol naik dan turun. Lewat Pointer
// Events, bukan drag and drop HTML5 yang tidak jalan di layar sentuh.
const seret = ref(null)
const isiDaftar = useTemplateRef('isiDaftar')

const daftar = computed(() => {
    const s = seret.value

    if (! s) {
        return props.soal
    }

    return s.jenis === 'blok' ? pindahBlok(props.soal, s.dari, s.ke) : pindahDalamBlok(props.soal, s.dari, s.ke)
})

const blok = computed(() => susunBlok(daftar.value))

// Blok milik tiap soal, dicari lewat urutan datarnya. Selama diseret,
// semuanya dibaca dari urutan sementara.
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
            // Kunci bergambar saja ditulis hurufnya, kalau tidak barisnya
            // berbunyi "Kunci:" tanpa apa apa.
            : 'Kunci: ' + satu.pilihan.flatMap((pilih, urut) => (pilih.benar ? [datar(pilih.teks) || 'ABCDE'[urut] + ' (gambar)'] : [])).join(', '),
        satu.gambar || satu.pilihan.some((pilih) => pilih.gambar) ? 'Gambar' : null,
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

// Pegangan hanya ada kalau ada tempat untuk berpindah.
const bisaDiseretBlok = computed(() => blok.value.length > 1)
const anggotaCerita = (urut) => blok.value[blokSoal.value[urut]].soal.length

// Soal yang sedang diubah ditandai lewat id, supaya tandanya tidak lompat ke
// soal lain selama urutan sementara berubah.
const idDisunting = computed(() => props.soal[props.disunting]?.id)

function diseret(urut) {
    const s = seret.value

    return Boolean(s) && (s.jenis === 'blok'
        ? blok.value[blokSoal.value[urut]].soal.some((satu) => satu.id === s.id)
        : daftar.value[urut].id === s.id)
}

function mulaiSeret(peristiwa, jenis, urut) {
    if (peristiwa.button > 0) {
        return
    }

    peristiwa.preventDefault()

    // Tanpa tangkapan, gerakannya tetap terbaca selama jari di atas pegangan.
    try {
        peristiwa.currentTarget.setPointerCapture(peristiwa.pointerId)
    } catch {
        // Diabaikan.
    }

    const dari = jenis === 'blok' ? blokSoal.value[urut] : urut

    seret.value = { jenis, dari, ke: dari, id: props.soal[urut].id, cerita: props.soal[urut].stimulus_id, y: peristiwa.clientY }
    requestAnimationFrame(gulirSendiri)
}

function ikutiSeret(peristiwa) {
    if (seret.value) {
        seret.value.y = peristiwa.clientY
        cariTujuan()
    }
}

// Letak tujuan dibaca dari baris yang sedang tergambar. Baris yang dilewati
// sampai tengahnya bertukar tempat dengan yang diseret. Blok cerita dibaca
// dari judul sampai anggota terakhirnya.
//
// Letak baris dibaca lewat offsetTop, bukan getBoundingClientRect, karena
// baris yang sedang meluncur tergeser transform. Letak di tengah luncuran
// membuat baris bertukar bolak balik selama diseret.
function cariTujuan() {
    const s = seret.value
    const kunci = s.jenis === 'blok' ? 'blok' : 'urut'
    const rentang = new Map()
    const ol = isiDaftar.value?.$el

    if (! ol) {
        return
    }

    ol.querySelectorAll('[data-' + kunci + ']').forEach((baris) => {
        if (s.jenis === 'anggota' && Number(baris.dataset.cerita) !== s.cerita) {
            return
        }

        const nomor = Number(baris.dataset[kunci])
        const atas = baris.offsetTop
        const bawah = atas + baris.offsetHeight
        const lama = rentang.get(nomor)

        rentang.set(nomor, lama
            ? { atas: Math.min(lama.atas, atas), bawah: Math.max(lama.bawah, bawah) }
            : { atas, bawah })
    })

    const y = s.y - ol.getBoundingClientRect().top
    const urut = [...rentang].sort((a, b) => a[0] - b[0])
    const tengah = ([, kotak]) => (kotak.atas + kotak.bawah) / 2
    const naik = urut.find((satu) => satu[0] < s.ke && y < tengah(satu))
    const turun = urut.filter((satu) => satu[0] > s.ke && y > tengah(satu)).at(-1)
    const ke = naik?.[0] ?? turun?.[0] ?? s.ke

    if (ke !== s.ke) {
        s.ke = ke
    }
}

// Halaman ikut menggulir kalau jari di dekat tepi atas, atau di atas bilah
// Kirim dan nav bawah di tepi bawah. Daftar empat puluh soal lebih panjang
// dari satu layar HP.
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

function selesaiSeret() {
    if (! seret.value) {
        return
    }

    const hasil = daftar.value

    seret.value = null
    ubah(hasil)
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

            <!-- Baris yang berpindah meluncur ke tempat barunya, supaya guru
                 tidak kehilangan jejak soal yang baru ia pindah. Hanya gerak
                 pindah, tanpa gerak masuk dan keluar. -->
            <TransitionGroup
                ref="isiDaftar"
                tag="ol"
                move-class="transition-transform duration-200 ease-muncul motion-reduce:transition-none"
                class="relative mt-3 space-y-1"
                :class="{ 'select-none': seret }"
            >
                <template v-for="(satu, urut) in daftar" :key="satu.id">
                    <!-- Judul blok cerita, tepat di atas soal pertamanya. Satu
                         cerita selalu ditahan utuh lewat judulnya. -->
                    <li
                        v-if="satu.stimulus_id && blok[blokSoal[urut]].mulai === urut"
                        class="flex flex-wrap items-center gap-x-2 rounded-xl pt-2 pr-1 pl-2"
                        :class="{ 'bg-merek-50': diseret(urut) && seret.jenis === 'blok' }"
                        :data-blok="blokSoal[urut]"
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
                                <span
                                    v-if="bisaDiseretBlok"
                                    class="flex h-11 w-9 cursor-grab touch-none items-center justify-center text-slate-400 hover:text-slate-700 active:cursor-grabbing sm:h-9"
                                    :title="'Seret untuk memindah ' + namaCerita(satu.stimulus_id)"
                                    aria-hidden="true"
                                    @pointerdown="mulaiSeret($event, 'blok', urut)"
                                    @pointermove="ikutiSeret"
                                    @pointerup="selesaiSeret"
                                    @pointercancel="seret = null"
                                >
                                    <Ikon nama="geser" kelas="h-5 w-5" />
                                </span>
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
                        :class="[
                            idDisunting === satu.id || diseret(urut) ? 'bg-merek-50' : 'hover:bg-slate-50',
                            { 'ml-6': satu.stimulus_id, 'ring-1 ring-merek-200': diseret(urut) && seret.jenis === 'anggota' },
                        ]"
                        :data-blok="blokSoal[urut]"
                        :data-urut="urut"
                        :data-cerita="satu.stimulus_id ?? undefined"
                    >
                        <button
                            type="button"
                            class="flex min-w-0 flex-1 items-start gap-3 rounded-xl px-2 py-2.5 text-left"
                            :aria-pressed="idDisunting === satu.id"
                            title="Buka soal ini"
                            @click="emit('pilih', disunting === urut ? null : urut)"
                        >
                            <span
                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md border text-sm font-semibold tabular-nums"
                                :class="[
                                    tertahan(urut) ? 'border-amber-500 bg-amber-100 text-amber-900' : 'border-emerald-600 bg-emerald-100 text-emerald-900',
                                    { 'ring-2 ring-merek-700 ring-offset-1': idDisunting === satu.id },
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
                            <!-- Pegangan seret. Tombol naik dan turun tetap ada
                                 untuk papan ketik dan pembaca layar. -->
                            <span
                                v-if="satu.stimulus_id ? anggotaCerita(urut) > 1 : bisaDiseretBlok"
                                class="flex h-11 w-9 cursor-grab touch-none items-center justify-center text-slate-400 hover:text-slate-700 active:cursor-grabbing sm:h-9"
                                :title="'Seret untuk memindah soal ' + (urut + 1)"
                                aria-hidden="true"
                                @pointerdown="mulaiSeret($event, satu.stimulus_id ? 'anggota' : 'blok', urut)"
                                @pointermove="ikutiSeret"
                                @pointerup="selesaiSeret"
                                @pointercancel="seret = null"
                            >
                                <Ikon nama="geser" kelas="h-5 w-5" />
                            </span>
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
                                v-if="bisaSalin"
                                type="button"
                                :class="TOMBOL_IKON"
                                :aria-label="'Salin soal ' + (urut + 1)"
                                :title="'Salin soal ' + (urut + 1)"
                                @click="emit('salin', satu)"
                            >
                                <Ikon nama="salin" kelas="h-5 w-5" />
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
            </TransitionGroup>
        </div>
    </div>
</template>
