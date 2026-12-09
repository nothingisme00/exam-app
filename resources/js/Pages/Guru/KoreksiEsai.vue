<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KartuRilis from '../../Komponen/KartuRilis.vue'
import Lencana from '../../Komponen/Lencana.vue'
import TeksRumus from '../../Komponen/TeksRumus.vue'
import Utama from '../../Layouts/Utama.vue'
import { datar } from '../../soal/rumus.js'

const props = defineProps({
    paket: { type: Object, required: true },
    soal: { type: Object, required: true },
    daftarEsai: { type: Array, required: true },
    jawaban: { type: Array, required: true },
    // Terisi sesudah esai terakhir dinilai dan ujiannya selesai.
    rilis: { type: Object, default: null },
})

// Kartu Rilis nilai ke siswa, 8 Desember 2026. preserveState supaya layar
// selesai tetap dan tombolnya hilang sendiri begitu rilis dari server null.
const rilisDibuka = ref(false)
const mengirim = ref(false)

function rilisNilai() {
    mengirim.value = true
    router.post('/guru/hasil/' + props.paket.id + '/rilis', {}, {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
            mengirim.value = false
            rilisDibuka.value = false
        },
    })
}

const nomor = ref(props.jawaban.findIndex((satu) => satu.skor === null))
const skor = ref('')
const menyimpan = ref(false)
const kartuJawaban = ref(null)

const sekarang = computed(() => props.jawaban[nomor.value] ?? null)
const sudahDinilai = computed(() => props.jawaban.filter((satu) => satu.skor !== null).length)
const selesai = computed(() => nomor.value === -1 || nomor.value >= props.jawaban.length)

// Esai dinomori menurut urutannya di paket, bukan nomor soal, karena layar
// ini hanya berisi soal esai.
const urutEsai = computed(() => props.daftarEsai.findIndex((satu) => satu.id === props.soal.id))
const banyakEsai = computed(() => props.daftarEsai.length > 1)
const namaEsai = computed(() => (banyakEsai.value ? 'Esai ' + (urutEsai.value + 1) : 'soal ini'))

// Satu tujuan saja di layar selesai. Dulu tiap esai yang masih menunggu
// mendapat tombol Lanjut sendiri dengan tulisan yang sama persis.
const esaiBerikutnya = computed(() => {
    const urut = props.daftarEsai.findIndex((satu) => satu.id !== props.soal.id && satu.belum > 0)

    return urut === -1 ? null : { id: props.daftarEsai[urut].id, nama: 'Esai ' + (urut + 1) }
})

const rataRata = computed(() => {
    const dinilai = props.jawaban.filter((satu) => satu.skor !== null)

    return dinilai.length
        ? (dinilai.reduce((jumlah, satu) => jumlah + satu.skor, 0) / dinilai.length).toFixed(2)
        : '0'
})

const tombolSkor = computed(() => {
    const batas = Math.min(props.soal.bobot, 10)

    return Array.from({ length: batas + 1 }, (satu, urut) => urut)
})

// Guru di HP sudah menggulir ke tombol skor, jadi tanpa ini jawaban
// berikutnya tampil dari tengah, di bawah bilah atas yang menempel.
function gulirKeJawaban() {
    if (kartuJawaban.value && kartuJawaban.value.getBoundingClientRect().top < 80) {
        kartuJawaban.value.scrollIntoView({ block: 'start' })
    }
}

function pindahKe(tujuan) {
    const lama = props.jawaban[tujuan]?.skor ?? null

    nomor.value = tujuan
    // Skor yang sudah punya tombol cukup ditandai di tombolnya.
    skor.value = lama === null || tombolSkor.value.includes(lama) ? '' : lama
    nextTick(gulirKeJawaban)
}

function pindah(arah) {
    const tujuan = nomor.value + arah

    if (tujuan >= 0 && tujuan < props.jawaban.length) {
        pindahKe(tujuan)
    }
}

function beriSkor(nilai) {
    if (menyimpan.value || ! sekarang.value) {
        return
    }

    menyimpan.value = true

    // Jawaban yang sudah berskor berarti guru sedang membetulkan skor lama,
    // jadi sesudahnya lanjut ke jawaban berikutnya, bukan ke layar selesai.
    const tadiKosong = sekarang.value.skor === null

    router.post('/guru/hasil/' + props.paket.id + '/koreksi/' + props.soal.id, {
        jawaban_id: sekarang.value.id,
        skor: nilai,
    }, {
        preserveScroll: true,
        // Tanpa ini halamannya dipasang ulang dan nomornya dihitung lagi dari
        // jawaban kosong pertama, jadi aturan di onSuccess tidak pernah jalan.
        preserveState: true,
        onSuccess: () => {
            const kosong = props.jawaban.findIndex((satu) => satu.skor === null)

            pindahKe(kosong !== -1 ? kosong : tadiKosong ? -1 : nomor.value + 1)
        },
        onFinish: () => (menyimpan.value = false),
    })
}

// Menekan angka di papan ketik langsung memberi skor dan pindah ke jawaban
// berikutnya. Guru mengoreksi dua ratus jawaban berturut turut.
function tanganiTombol(peristiwa) {
    if (peristiwa.target.tagName === 'INPUT' || selesai.value) {
        return
    }

    const angka = Number(peristiwa.key)

    if (Number.isInteger(angka) && angka <= props.soal.bobot) {
        beriSkor(angka)
    }
}

onMounted(() => window.addEventListener('keydown', tanganiTombol))
onUnmounted(() => window.removeEventListener('keydown', tanganiTombol))
</script>

<template>
    <Utama atas-judul="Hasil ujian" judul="Koreksi esai" :keterangan="paket.nama" lebar="max-w-3xl">
        <template v-if="banyakEsai" #status>
            <span class="pil">Esai {{ urutEsai + 1 }} dari {{ daftarEsai.length }}</span>
        </template>

        <template #aksi>
            <Link href="/guru/hasil" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali ke hasil
            </Link>
        </template>

        <!-- Pindah esai di atas, dekat soal yang sedang dikoreksi, dengan
             jumlah jawaban yang masih menunggu. -->
        <nav v-if="banyakEsai" class="mb-4 flex flex-wrap gap-2" aria-label="Soal esai">
            <Link
                v-for="(satu, urut) in daftarEsai"
                :key="satu.id"
                :href="'/guru/hasil/' + paket.id + '/koreksi/' + satu.id"
                class="tombol tombol-kecil"
                :class="satu.id === soal.id ? 'tombol-utama' : 'tombol-sekunder'"
                :aria-current="satu.id === soal.id ? 'page' : undefined"
                :title="datar(satu.teks)"
            >
                Esai {{ urut + 1 }}
                <template v-if="satu.belum === 0">
                    <Ikon nama="centang" kelas="h-5 w-5" />
                    <span class="sr-only">sudah selesai</span>
                </template>
                <!-- Kotak kuning, sama dengan Belum dinilai. Angka polos di
                     belakang nomor esai terbaca Esai 2 1. -->
                <span v-else class="rounded-md bg-amber-100 px-2 text-sm font-bold text-amber-900 tabular-nums">
                    {{ satu.belum }}<span class="sr-only"> menunggu</span>
                </span>
            </Link>
        </nav>

        <!-- Soal hanya konteks, jadi berlatar warna sekolah yang tenang.
             Pusat perhatiannya kartu jawaban di bawah. -->
        <section class="rounded-2xl border-2 border-merek-100 bg-merek-50 p-4 sm:p-6" aria-label="Soal">
            <p class="text-sm font-semibold text-merek-800">
                <template v-if="banyakEsai">Esai {{ urutEsai + 1 }} · </template>Skor maksimal {{ soal.bobot }}
            </p>
            <p class="mt-2 whitespace-pre-line text-base text-slate-900"><TeksRumus :teks="soal.teks" /></p>
        </section>

        <Kosong v-if="jawaban.length === 0" class="mt-4" judul="Belum ada jawaban" ikon="paket" />

        <Kosong v-else-if="selesai" class="mt-4" :judul="'Semua jawaban ' + namaEsai + ' sudah dinilai'" beres rayakan>
            Rata rata skornya {{ rataRata }} dari {{ soal.bobot }}.

            <template #aksi>
                <Link
                    v-if="esaiBerikutnya"
                    :href="'/guru/hasil/' + paket.id + '/koreksi/' + esaiBerikutnya.id"
                    class="tombol tombol-utama tombol-kecil"
                >
                    Lanjut ke {{ esaiBerikutnya.nama }}
                </Link>
                <!-- Semua esai sudah dinilai, jadi langkah berikutnya Rilis nilai,
                     langsung di sini tanpa kembali ke daftar Hasil. -->
                <button
                    v-else-if="rilis"
                    type="button"
                    class="tombol tombol-utama tombol-kecil"
                    @click="rilisDibuka = true"
                >
                    Rilis nilai
                </button>
                <Link
                    v-if="! esaiBerikutnya"
                    href="/guru/hasil"
                    class="tombol tombol-kecil"
                    :class="rilis ? 'tombol-sekunder' : 'tombol-utama'"
                >
                    Kembali ke hasil
                </Link>
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="pindahKe(0)">
                    Lihat lagi jawabannya
                </button>
            </template>
        </Kosong>

        <section v-else ref="kartuJawaban" class="kartu mt-4 scroll-mt-24" aria-label="Jawaban">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold">{{ sekarang.sebutan }}</h2>
                <Lencana v-if="sekarang.skor === null" warna="kuning">Belum dinilai</Lencana>
                <Lencana v-else warna="hijau">Skor {{ sekarang.skor }}</Lencana>
            </div>

            <!-- Satu tingkat lebih besar dari tulisan lain, karena inilah yang
                 dibaca guru dua ratus kali berturut turut. -->
            <div class="mt-3 rounded-xl bg-slate-50 p-4 sm:p-5">
                <p v-if="sekarang.teks" class="whitespace-pre-line text-lg leading-relaxed text-slate-900">
                    {{ sekarang.teks }}
                </p>
                <p v-else class="text-base text-slate-600">Tidak ada jawaban. Beri skor 0.</p>
            </div>

            <div class="mt-5 border-t border-slate-200 pt-5">
                <div class="flex items-baseline justify-between gap-4">
                    <h3 class="text-base font-semibold">Skor</h3>
                    <p class="hidden text-sm text-slate-600 sm:block">Bisa juga tekan angka di papan ketik</p>
                </div>

                <!-- Lima kolom di 320 piksel dan enam mulai 360 piksel, supaya
                     tiap tombol tetap 44 piksel. Mulai sm satu baris 48 piksel. -->
                <div class="mt-3 grid grid-cols-5 gap-1 min-[360px]:grid-cols-6 sm:flex sm:flex-wrap sm:gap-2" role="group" aria-label="Pilih skor">
                    <button
                        v-for="angka in tombolSkor"
                        :key="angka"
                        type="button"
                        class="aspect-square rounded-full border text-lg font-semibold tabular-nums transition-colors sm:size-12"
                        :class="sekarang.skor === angka
                            ? 'border-merek-700 bg-merek-700 text-white'
                            : 'border-slate-300 bg-white hover:border-merek-200 hover:bg-merek-50'"
                        :aria-pressed="sekarang.skor === angka"
                        :disabled="menyimpan"
                        @click="beriSkor(angka)"
                    >
                        {{ angka }}
                    </button>
                </div>

                <!-- Number('') bernilai 0, jadi Enter di isian kosong jangan
                     sampai tersimpan sebagai skor nol. -->
                <form class="mt-4 flex flex-wrap items-end gap-2" @submit.prevent="skor !== '' && beriSkor(Number(skor))">
                    <label class="block">
                        <span class="block text-base font-medium">Skor lain</span>
                        <input
                            v-model="skor"
                            type="number"
                            min="0"
                            :max="soal.bobot"
                            step="0.5"
                            placeholder="2.5"
                            class="isian mt-1 w-28"
                            :class="{ 'isian-salah': $page.props.errors.skor }"
                        >
                    </label>
                    <button type="submit" class="tombol tombol-sekunder tombol-kecil" :disabled="skor === '' || menyimpan">
                        Simpan
                    </button>
                </form>
                <p v-if="$page.props.errors.skor" class="mt-1 text-base text-red-700">{{ $page.props.errors.skor }}</p>
            </div>
        </section>

        <!-- Pindah jawaban selalu terjangkau di bilah bawah. Di HP tombolnya
             hanya ikon, karena dua tombol bertulisan tidak muat bersama
             angkanya di 360 piksel. -->
        <template v-if="sekarang && ! selesai" #kaki>
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil shrink-0"
                    aria-label="Sebelumnya"
                    :disabled="nomor === 0"
                    @click="pindah(-1)"
                >
                    <Ikon nama="kembali" kelas="h-5 w-5 shrink-0" />
                    <span class="sr-only sm:not-sr-only">Sebelumnya</span>
                </button>

                <div class="min-w-0 grow text-center">
                    <p class="text-sm font-semibold tabular-nums">Jawaban {{ nomor + 1 }} dari {{ jawaban.length }}</p>
                    <div class="mx-auto mt-1.5 h-1.5 max-w-48 overflow-hidden rounded-full bg-slate-200">
                        <div
                            class="h-full bg-emerald-600"
                            :style="{ width: (sudahDinilai / jawaban.length) * 100 + '%' }"
                        ></div>
                    </div>
                    <p class="mt-1 hidden text-sm text-slate-600 tabular-nums sm:block">
                        {{ sudahDinilai }} sudah dinilai
                    </p>
                </div>

                <button
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil shrink-0"
                    :aria-label="sekarang.skor === null ? 'Lewati dulu' : 'Berikutnya'"
                    :disabled="nomor >= jawaban.length - 1"
                    @click="pindah(1)"
                >
                    <span class="sr-only sm:not-sr-only">{{ sekarang.skor === null ? 'Lewati dulu' : 'Berikutnya' }}</span>
                    <Ikon nama="panah" kelas="h-5 w-5 shrink-0" />
                </button>
            </div>
        </template>

        <KartuRilis
            v-if="rilisDibuka && rilis"
            :nama="paket.nama"
            :info="rilis"
            :rekap="'/guru/hasil/' + paket.id + '/rekap'"
            :mengirim="mengirim"
            @rilis="rilisNilai"
            @periksa="router.visit('/guru/hasil/' + paket.id + '/rekap?tab=butir')"
            @tutup="rilisDibuka = false"
        />
    </Utama>
</template>
