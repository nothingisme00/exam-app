<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import DetailSoal from '../../Komponen/DetailSoal.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { pesanTarget } from '../../soal/nomor.js'
import { datar } from '../../soal/rumus.js'
import { tipeBoleh } from '../../soal/tipe.js'

const props = defineProps({
    paket: { type: Object, required: true },
    asal: { type: Array, required: true },
    // Soal guru ini di paket yang sudah dikunci dan ujiannya belum mulai.
    // Hanya angkanya, isinya tetap disegel.
    tersegel: { type: Number, default: 0 },
    // Satu soal beserta pilihan dan kuncinya, hanya dimuat saat diketuk.
    detail: { type: Object, default: null },
})

// PG tidak disebut. Hampir semua soal PG, dan lencananya dulu berulang di
// tiap baris tanpa kabar baru.
const JENIS = { pgk: 'PG kompleks', kategori: 'PG kategori', esai: 'Esai' }

// Nomor soal di paket asalnya, supaya guru bisa mencocokkan dengan paket
// lamanya. Dihitung sebelum dicari, jadi nomornya tidak bergeser.
//
// Soal bertipe yang tidak dicentang operator untuk ujian ini tidak
// ditawarkan sama sekali, sejak 22 November 2026. Nomornya dihitung lebih
// dulu, jadi tetap nomor di paket asal. Server tetap menolaknya.
const boleh = tipeBoleh(props.paket.jenis_soal_boleh)
const bank = props.asal
    .map((satu) => ({
        ...satu,
        soal: satu.soal.map((soal, urut) => ({ ...soal, nomor: urut + 1 })).filter((soal) => boleh.includes(soal.jenis)),
    }))
    .filter((satu) => satu.soal.length)

// Jenjang yang punya soal saja yang ditawarkan. Bawaannya jenjang paket ini,
// karena guru paling sering mengambil dari UAS jenjang yang sama tahun lalu.
const pilihanJenjang = computed(() => {
    const ada = new Map(bank.filter((satu) => satu.tingkat).map((satu) => [satu.tingkat, satu.jenjang]))

    return [...ada].sort(([a], [b]) => a - b).map(([nilai, nama]) => ({ nilai, nama }))
})

// Penyaring hanya kalau ada yang bisa dipilih. Paket lama tanpa jenjang ikut
// dihitung, kalau tidak soalnya tersaring tanpa ada jalan menampilkannya.
const adaPenyaring = new Set(bank.map((satu) => satu.tingkat)).size > 1

const jenjang = ref(adaPenyaring && pilihanJenjang.value.some((satu) => satu.nilai === props.paket.tingkat)
    ? props.paket.tingkat
    : null)

const kata = ref('')
const mencari = computed(() => kata.value.trim() !== '')
const jumlahBank = bank.reduce((jumlah, satu) => jumlah + satu.soal.length, 0)

const tampil = computed(() => {
    const cari = kata.value.trim().toLowerCase()

    return bank
        .filter((satu) => jenjang.value === null || satu.tingkat === jenjang.value)
        .map((satu) => ({ ...satu, soal: satu.soal.filter((soal) => soal.teks.toLowerCase().includes(cari)) }))
        .filter((satu) => satu.soal.length)
})

const isian = useForm({ soal: [] })

// Selalu dari isi paket utuh, bukan hasil cari.
const utuh = (asal) => bank.find((satu) => satu.id === asal.id)
const dipilihDi = (asal) => utuh(asal).soal.filter((soal) => isian.soal.includes(soal.id)).length
const semuaTerpilih = (asal) => dipilihDi(asal) === utuh(asal).soal.length

function pilihSemua(asal) {
    const id = utuh(asal).soal.map((soal) => soal.id)

    isian.soal = semuaTerpilih(asal)
        ? isian.soal.filter((satu) => ! id.includes(satu))
        : [...new Set([...isian.soal, ...id])]
}

// Isi kartu yang dibuka memudar masuk 150 ms, opacity saja. Tingginya tetap
// langsung, karena daftar puluhan soal tersendat di HP 2 GB. Lewat toggle,
// bukan animasi CSS, karena Chrome tidak menghitung ulang gaya isi details
// yang tertutup, jadi animasi CSS hanya jalan saat dibuka pertama kali.
function pudarkan(peristiwa) {
    const isi = peristiwa.target.open && peristiwa.target.querySelector(':scope > .isi-lipat')

    if (isi && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        isi.animate({ opacity: [0, 1] }, { duration: 150, easing: 'cubic-bezier(0.23, 1, 0.32, 1)' })
    }
}

const tanda = (soal) => [JENIS[soal.jenis], soal.cerita && 'Cerita', soal.gambar && 'Gambar'].filter(Boolean)

// Pilihan yang melebihi target operator menahan Ambil, dan guru sendiri yang
// mengurangi, keputusan pemilik produk 21 November 2026.
const lewat = computed(() => pesanTarget(props.paket.jumlah_soal, props.paket.jumlah_soal + isian.soal.length, props.paket.target))

// Arah untuk guru: berapa soal paket ini sesudah diambil, dibanding target
// dari operator.
const jadi = computed(() => {
    const jumlah = props.paket.jumlah_soal + isian.soal.length
    const dari = props.paket.target ? ' dari ' + props.paket.target : ''

    return lewat.value ?? (isian.soal.length ? 'Paket jadi ' : 'Paket ini ') + jumlah + dari + ' soal'
})

// Kartu detail terbuka langsung dalam keadaan memuat, lalu terisi begitu
// prop detail milik soal yang sama tiba. Isi bank sengaja tanpa pilihan
// jawaban supaya ringan, jadi detailnya diambil satu per satu.
const dilihat = ref(null)
const soalDetail = computed(() => (props.detail && props.detail.id === dilihat.value?.id ? props.detail : null))

function lihat(soal) {
    dilihat.value = soal

    router.reload({
        only: ['detail'],
        data: { lihat: soal.id },
        // Kalau ternyata bukan isi bank, kartunya ditutup daripada memuat
        // selamanya.
        onFinish: () => {
            if (! soalDetail.value) {
                dilihat.value = null
            }
        },
    })
}

function pilihDariDetail() {
    const id = dilihat.value.id

    isian.soal = isian.soal.includes(id) ? isian.soal.filter((satu) => satu !== id) : [...isian.soal, id]
    dilihat.value = null
}

function ambil() {
    if (isian.soal.length && ! lewat.value && ! isian.processing) {
        isian.post('/guru/paket/' + props.paket.id + '/bank')
    }
}
</script>

<template>
    <Utama atas-judul="Paket ujian" judul="Ambil dari bank" :keterangan="paket.nama" lebar="max-w-4xl">
        <template #aksi>
            <Link :href="'/guru/paket/' + paket.id" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali ke soal
            </Link>
        </template>

        <!-- Dulu bank kosong selalu menulis belum ada soal, padahal soalnya
             ada dan hanya disegel, dan guru mengira soalnya hilang. Kalimatnya
             sengaja sependek ini atas permintaan pemilik produk. -->
        <Kosong v-if="! bank.length && tersegel" :judul="tersegel + ' soal masih disegel'" ikon="paket">
            Bisa diambil setelah ujiannya dimulai.
        </Kosong>

        <Kosong v-else-if="! bank.length" judul="Belum ada soal Anda di paket lain" ikon="paket" />

        <template v-else>
            <p v-if="tersegel" class="mb-3 text-base text-slate-600">{{ tersegel }} soal lain disegel sampai ujiannya dimulai.</p>

            <div v-if="jumlahBank > 10 || adaPenyaring" class="mb-4 space-y-3">
                <input
                    v-if="jumlahBank > 10"
                    v-model="kata"
                    type="search"
                    class="isian sm:max-w-sm"
                    placeholder="Cari soal"
                    aria-label="Cari soal"
                >

                <div v-if="adaPenyaring" class="flex flex-wrap gap-2" role="group" aria-label="Jenjang">
                    <button
                        v-for="satu in [{ nilai: null, nama: 'Semua' }, ...pilihanJenjang]"
                        :key="satu.nilai ?? 'semua'"
                        type="button"
                        class="tombol tombol-kecil"
                        :class="jenjang === satu.nilai ? 'tombol-utama' : 'tombol-sekunder'"
                        :aria-pressed="jenjang === satu.nilai"
                        @click="jenjang = satu.nilai"
                    >
                        {{ satu.nama }}
                    </button>
                </div>
            </div>

            <p v-if="isian.errors.soal" class="mb-3 text-base text-red-700">{{ isian.errors.soal }}</p>

            <Kosong
                v-if="! tampil.length"
                :judul="mencari ? 'Tidak ada soal yang cocok' : 'Tidak ada soal di jenjang ini'"
                ikon="paket"
            />

            <div class="space-y-3">
                <!-- Kepalanya jelas bisa dibuka lewat panah yang berputar.
                     Selama mencari semua kartu terbuka. -->
                <details
                    v-for="(satu, urut) in tampil"
                    :key="satu.id"
                    class="group overflow-hidden rounded-2xl border-2 border-slate-200/80 bg-white"
                    :open="urut === 0 || mencari"
                    @toggle="pudarkan"
                >
                    <summary class="flex cursor-pointer list-none items-start gap-3 p-4 sm:p-5 [&::-webkit-details-marker]:hidden">
                        <div class="min-w-0 grow">
                            <p class="text-base font-semibold">{{ satu.nama }}</p>
                            <p class="mt-0.5 text-sm text-slate-600">{{ [satu.jenjang, satu.tahun].filter(Boolean).join(' · ') }}</p>
                            <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                                <span>{{ utuh(satu).soal.length }} soal</span>
                                <Lencana v-if="dipilihDi(satu)" warna="biru">{{ dipilihDi(satu) }} dipilih</Lencana>
                            </p>
                        </div>
                        <Ikon
                            nama="panah"
                            kelas="mt-0.5 h-5 w-5 shrink-0 text-slate-500 transition-transform group-open:rotate-90 motion-reduce:transition-none"
                        />
                    </summary>

                    <div class="isi-lipat border-t border-slate-200">
                        <!-- Disembunyikan selama mencari, supaya tidak ikut
                             memilih soal yang tidak terlihat. -->
                        <label
                            v-if="! mencari"
                            class="flex min-h-11 cursor-pointer items-center gap-3 border-b border-slate-200 px-4 py-3 sm:px-5"
                        >
                            <input
                                type="checkbox"
                                class="h-5 w-5 shrink-0 accent-merek-700"
                                :checked="semuaTerpilih(satu)"
                                :indeterminate="dipilihDi(satu) > 0 && ! semuaTerpilih(satu)"
                                @change="pilihSemua(satu)"
                            >
                            <span class="text-base font-medium">Pilih semua {{ utuh(satu).soal.length }} soal</span>
                        </label>

                        <ul class="divide-y divide-slate-100">
                            <!-- Kotak centang punya area sentuh sendiri di kiri,
                                 karena mengetuk teks soal membuka kartu detail
                                 beserta kuncinya, permintaan pemilik produk 11
                                 Oktober 2026. -->
                            <li
                                v-for="soal in satu.soal"
                                :key="soal.id"
                                class="flex items-stretch transition-colors"
                                :class="isian.soal.includes(soal.id) ? 'bg-merek-50' : 'hover:bg-slate-50'"
                            >
                                <label class="flex shrink-0 cursor-pointer items-start py-3 pr-2 pl-4 sm:pl-5">
                                    <input
                                        v-model="isian.soal"
                                        type="checkbox"
                                        :value="soal.id"
                                        class="mt-0.5 h-5 w-5 accent-merek-700"
                                        :aria-label="'Pilih soal ' + soal.nomor"
                                    >
                                </label>
                                <button
                                    type="button"
                                    class="flex min-w-0 grow items-start gap-3 py-3 pr-4 pl-1 text-left sm:pr-5"
                                    @click="lihat(soal)"
                                >
                                    <span class="w-6 shrink-0 text-right text-sm leading-6 text-slate-500 tabular-nums">{{ soal.nomor }}</span>
                                    <span class="min-w-0 grow">
                                        <span class="line-clamp-2 text-base">{{ datar(soal.teks) }}</span>
                                        <!-- Baris kedua hanya kalau ada yang perlu dikatakan. -->
                                        <span
                                            v-if="tanda(soal).length || soal.sudah_ada"
                                            class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-600"
                                        >
                                            <span v-if="tanda(soal).length">{{ tanda(soal).join(' · ') }}</span>
                                            <Lencana v-if="soal.sudah_ada" warna="kuning">Sudah ada</Lencana>
                                        </span>
                                    </span>
                                    <Ikon nama="panah" kelas="mt-0.5 h-5 w-5 shrink-0 text-slate-400 sm:hidden" />
                                    <span class="tombol tombol-sekunder tombol-kecil hidden shrink-0 sm:inline-flex">Detail</span>
                                </button>
                            </li>
                        </ul>
                    </div>
                </details>
            </div>
        </template>

        <DetailSoal
            v-if="dilihat"
            :judul="'Soal nomor ' + dilihat.nomor"
            :soal="soalDetail"
            @tutup="dilihat = null"
        >
            <template #tombol>
                <button
                    type="button"
                    class="tombol"
                    :class="isian.soal.includes(dilihat.id) ? 'tombol-sekunder' : 'tombol-utama'"
                    :disabled="! soalDetail"
                    @click="pilihDariDetail"
                >
                    {{ isian.soal.includes(dilihat.id) ? 'Batal pilih' : 'Pilih soal ini' }}
                </button>
            </template>
        </DetailSoal>

        <template v-if="asal.length" #kaki>
            <div class="flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-base font-semibold">{{ isian.soal.length }} soal dipilih</p>
                    <p class="text-sm" :class="lewat ? 'text-amber-800' : 'text-slate-600'">{{ jadi }}</p>
                </div>
                <button
                    type="button"
                    class="tombol tombol-utama shrink-0"
                    :disabled="! isian.soal.length || Boolean(lewat) || isian.processing"
                    @click="ambil"
                >
                    Ambil {{ isian.soal.length || '' }} soal
                </button>
            </div>
        </template>
    </Utama>
</template>
