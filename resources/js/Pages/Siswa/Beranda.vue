<script setup>
import { router, usePage } from '@inertiajs/vue3'
import { computed, onMounted, ref } from 'vue'
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { sebutUjian } from '../../sebutan.js'
import { buatMesin } from '../../ujian/mesin.js'
import { bacaJawaban, bacaSesi, bersihkan } from '../../ujian/penyimpanan.js'
import { mintaTolong, pesanTertinggalDiBeranda, terjemahkan } from '../../ujian/pesan.js'

const props = defineProps({
    ujian: { type: Array, required: true },
    // Nilai dari ujian sebelum kemarin di tahun ajaran ini, terbaru di atas.
    // Hanya yang sudah dirilis dan diizinkan operator.
    nilaiLalu: { type: Array, default: () => [] },
    tataTertib: { type: String, default: '' },
    siswaId: { type: Number, required: true },
    kelas: { type: String, default: null },
    hariIni: { type: String, required: true },
    // Sekolah yang mematikan mode pengawas, 27 November 2026. Tiap ujian
    // membawa pakai_pengawas sendiri, karena ulangan harian tetap dijaga
    // gurunya. Yang ini untuk kalimat yang tidak menempel di satu ujian.
    pakaiPengawas: { type: Boolean, default: true },
})

const pengguna = usePage().props.pengguna
const mesin = buatMesin()

const lokal = ref(null)
const tertinggal = ref(0)
const dibuka = ref(null)
const token = ref('')
const fokusToken = ref(false)
const pesan = ref('')
const sedangMulai = ref(false)
const sedangPeriksa = ref(false)

// Ujian yang masih terbuka di perangkat ini dilanjutkan langsung tanpa
// token. Tanpa pembeda ini, siswa yang kembali di HP yang sama disuruh
// memanggil pengawas padahal dia cukup menekan Lanjutkan.
const lanjutDiSini = (satu) => satu.perlu_izin && lokal.value?.peserta_id === satu.id

// Ujian yang bisa dikerjakan sekarang. Potongan kiri kartunya berwarna
// sekolah, supaya terbaca sekilas di antara ujian lain hari itu.
const sekarang = (satu) => satu.bisa_mulai || lanjutDiSini(satu)

// Ruangnya sedang berjalan dan belum dikumpulkan.
const aktif = (satu) => satu.bisa_mulai || satu.perlu_izin

// Ujian sekarang jadi kartu besar di atas, sisanya daftar ringkas, keputusan
// pemilik produk 17 November 2026. Sebelum ruang dibuka kartu besarnya ujian
// terdekat yang belum dikumpulkan, dalam keadaan menunggu.
const utama = computed(() => {
    const berjalan = props.ujian.filter(aktif)

    if (berjalan.length) {
        return berjalan
    }

    const terdekat = props.ujian.find((satu) => satu.status !== 'dikumpulkan')

    return terdekat ? [terdekat] : []
})

const berikutnya = computed(() =>
    props.ujian.filter((satu) => satu.status !== 'dikumpulkan' && ! utama.value.includes(satu)))

const selesai = computed(() => props.ujian.filter((satu) => satu.status === 'dikumpulkan'))

// Cadangan untuk ujian di perangkat ini yang tidak ada di daftar.
const adaYangTertunda = computed(() =>
    lokal.value !== null && ! props.ujian.some((satu) => satu.id === lokal.value.peserta_id))

// HP yang layar soalnya dikunci karena keluar halaman tidak boleh berhenti di
// beranda, permintaan pemilik produk 18 November 2026. Tombol kembali bisa
// melompati penahan di halaman ujian, jadi beranda yang mengembalikannya.
// Sengaja dari isi perangkat, bukan dari server: siswa yang pindah ke HP lain
// tidak punya soal di HP barunya, dan pengalihan dari server membuat beranda
// dan halaman ujian saling melempar tanpa henti.
function terkunciDiSini(sesi) {
    return sesi?.siswa_id === props.siswaId
        && sesi.terkunci === true
        && sesi.status !== 'dikumpulkan'
        && sesi.soal?.length > 0
}

// Halaman yang dipulihkan dari bfcache dimuat ulang oleh app.js, jadi
// pemeriksaan ini selalu jalan.
onMounted(async () => {
    const sesi = await bacaSesi().catch(() => null)

    if (terkunciDiSini(sesi)) {
        window.location.replace('/siswa/ujian')

        return
    }

    // PC lab dipakai bergantian. Data siswa lain dibuang, sama seperti saat
    // masuk lewat token. Dulu kartu di atas menawarkannya sebagai ujian yang
    // belum selesai, jadi siswa sesudahnya bisa membuka soal dan jawaban siswa
    // sebelumnya. Audit 9 Oktober 2026.
    if (sesi && sesi.siswa_id !== props.siswaId) {
        await bersihkan().catch(() => {})

        return
    }

    // Lanjut di perangkat ini hanya kalau soalnya masih ada. Sesudah ujiannya
    // berhenti soalnya dibuang, dan lanjutnya lewat token.
    lokal.value = sesi && sesi.status !== 'dikumpulkan' && sesi.soal?.length ? sesi : null

    // Ujian yang berhenti dengan jawaban tertinggal di HP ini, misalnya waktu
    // habis saat jaringan mati. Jawaban itu baru terkirim lewat Buka kembali,
    // dan memulai ujian lain di perangkat ini membuangnya. Aturan 7.
    if (sesi && sesi.status !== 'dikumpulkan' && ! sesi.soal?.length) {
        const jawaban = await bacaJawaban().catch(() => [])

        tertinggal.value = jawaban.filter((satu) => satu.terkirim !== satu.versi_lokal).length
    }
})

function buka(satu) {
    dibuka.value = dibuka.value === satu.id ? null : satu.id
    token.value = ''
    pesan.value = ''
}

// Halaman ini tidak menyegar sendiri, karena 500 siswa yang menyegar
// bersamaan membebani server. Siswa yang menunggu menekannya sendiri.
function periksaLagi() {
    sedangPeriksa.value = true
    router.reload({ only: ['ujian'], onFinish: () => { sedangPeriksa.value = false } })
}

// Hanya angka, supaya token yang ditempel dengan spasi tetap terbaca.
function isiToken(peristiwa) {
    token.value = peristiwa.target.value.replace(/\D/g, '').slice(0, 6)
    peristiwa.target.value = token.value
}

// Isiannya tak terlihat, jadi kursor selalu dikembalikan ke ujung. Tanpa ini
// mengetuk kotak pertama menaruh kursor di tengah dan angka berikutnya
// tersisip di tempat yang salah.
function kursorKeUjung(peristiwa) {
    const panjang = peristiwa.target.value.length

    peristiwa.target.setSelectionRange(panjang, panjang)
}

// Nomor ujiannya ikut, supaya siswa dari rumah yang punya dua ujian sehari
// masuk ke ujian yang dia pilih.
async function mulai(satu) {
    if (sedangMulai.value) {
        return
    }

    sedangMulai.value = true
    pesan.value = ''

    const hasil = await mesin.mulai(token.value.trim(), satu.id)

    sedangMulai.value = false

    // Akunnya sudah dikeluarkan atau sesinya kedaluwarsa. Memuat ulang
    // membawa siswa ke halaman masuk, atau memperbarui sesinya.
    if (hasil.kode === 'perlu_masuk') {
        window.location.reload()

        return
    }

    if (! hasil.berhasil) {
        pesan.value = terjemahkan(hasil.kode, satu.pakai_pengawas)

        return
    }

    // Muat penuh, bukan kunjungan Inertia. Kunjungan Inertia hanya mengambil
    // JSON, jadi service worker tidak pernah menyimpan halaman ujiannya dan
    // memuat ulang saat jaringan mati tidak tertolong.
    window.location.href = '/siswa/ujian'
}
</script>

<template>
    <Utama judul="Ujian saya" keterangan="Ujian yang sedang berlangsung ada di paling atas.">
        <template #pita>
            <p class="text-2xl font-semibold">Halo, {{ pengguna.nama }}</p>
            <p class="mt-1 text-base text-white/85">
                <template v-if="kelas">{{ kelas }} · </template>{{ hariIni }}
            </p>
        </template>

        <div v-if="tertinggal > 0" class="kartu mb-4 border-amber-300 bg-amber-50">
            <p class="text-base font-semibold text-amber-900">{{ pesanTertinggalDiBeranda(tertinggal, pakaiPengawas) }}</p>
        </div>

        <div v-if="adaYangTertunda" class="kartu mb-4 border-merek-700">
            <p class="text-base font-semibold">Ada ujian yang belum selesai di perangkat ini</p>
            <p class="mt-1 text-base text-slate-600">
                Jawaban Anda masih tersimpan. Lanjutkan dari soal terakhir.
            </p>
            <a href="/siswa/ujian" class="tombol tombol-utama mt-3 w-full sm:w-auto">Lanjutkan ujian</a>
        </div>

        <Kosong v-if="ujian.length === 0" judul="Belum ada ujian" ikon="paket">
            Jadwal ujian Anda muncul di sini begitu dijadwalkan sekolah.
        </Kosong>

        <div v-else class="space-y-8">
            <!-- Kartu tiket hanya untuk ujian sekarang: potongan kiri berisi
                 jam, kanan berisi mapel, dan tindakannya di bawah garis putus
                 putus. Token terbuka langsung di sana tanpa bingkai dalam,
                 supaya enam kotaknya selebar kartu. -->
            <ul v-if="utama.length" class="space-y-3">
                <li v-for="satu in utama" :key="satu.id" class="kartu overflow-hidden p-0 sm:p-0">
                    <div class="flex">
                        <div
                            class="flex w-20 shrink-0 flex-col items-center justify-center px-1 py-5 text-center"
                            :class="sekarang(satu) ? 'bg-merek-700 text-white' : 'bg-merek-50 text-merek-900'"
                        >
                            <p class="text-2xl font-bold tabular-nums">{{ satu.jam }}</p>
                            <p class="text-base">{{ satu.tanggal }}</p>
                        </div>

                        <div class="min-w-0 grow px-4 py-5">
                            <p class="text-xl leading-snug font-semibold">{{ satu.mapel }}</p>
                            <p class="mt-1 text-base text-slate-600">
                                <span class="whitespace-nowrap">{{ sebutUjian(satu.jenis_ujian) }}</span> · <span class="whitespace-nowrap">{{ satu.dari_rumah ? 'Dari rumah' : satu.ruangan }}</span> · <span class="whitespace-nowrap">{{ satu.durasi_menit }} menit</span>
                            </p>
                            <div v-if="satu.status === 'mengerjakan'" class="mt-2">
                                <Lencana warna="kuning">Sedang dikerjakan</Lencana>
                            </div>
                        </div>
                    </div>

                    <div class="border-t-2 border-dashed border-slate-200 p-4 sm:p-5">
                        <a v-if="lanjutDiSini(satu)" href="/siswa/ujian" class="tombol tombol-utama w-full">
                            Lanjutkan ujian
                        </a>

                        <template v-else-if="satu.bisa_mulai">
                            <button
                                v-if="dibuka !== satu.id"
                                type="button"
                                class="tombol tombol-utama w-full"
                                @click="buka(satu)"
                            >
                                Mulai ujian
                            </button>

                            <!-- Formulir, supaya Enter atau Go di papan ketik HP
                                 sesudah angka keenam langsung mengirim. -->
                            <form v-else class="space-y-5" @submit.prevent="mulai(satu)">
                                <!-- Tata tertib dari operator sekolah, dibaca tepat
                                     sebelum mulai. Kata gagal dan error sudah ditolak
                                     saat operator menyimpannya. -->
                                <div v-if="tataTertib">
                                    <p class="text-base font-semibold">Tata tertib</p>
                                    <p class="mt-1 text-base whitespace-pre-line text-slate-700">{{ tataTertib }}</p>
                                </div>

                                <div :class="{ 'border-t border-slate-200 pt-5': tataTertib }">
                                    <!-- Diizinkan operator mengerjakan dari rumah. Papan tulis
                                         ruangnya tidak terlihat, jadi tanpa token. -->
                                    <p v-if="satu.dari_rumah" class="text-base text-slate-600">
                                        Anda mengerjakan dari rumah, jadi tidak perlu token.
                                    </p>

                                    <!-- Ujian kedua di jadwal susulan yang sama, keputusan
                                         pemilik produk 7 Desember 2026. -->
                                    <p v-else-if="satu.lanjutan" class="text-base text-slate-600">
                                        Lanjutan dari ujian sebelumnya, jadi tidak perlu token.
                                    </p>

                                    <label v-else class="block">
                                        <span class="block text-base font-semibold">Token ruangan</span>
                                        <span class="block text-base text-slate-600">
                                            {{ satu.pakai_pengawas ? 'Enam angka yang ditulis pengawas di papan tulis.' : 'Enam angka dari guru di ruangan.' }}
                                        </span>

                                        <!-- Satu isian tak terlihat di atas enam kotak tampilan.
                                             Papan ketik angka, tempel, dan hapus tetap bawaan
                                             browser, lebih tahan di Chrome lama daripada enam
                                             isian yang melompat sendiri. -->
                                        <span class="relative mt-3 grid grid-cols-6 gap-1.5 sm:gap-2">
                                            <span
                                                v-for="urut in 6"
                                                :key="urut"
                                                class="flex h-14 items-center justify-center rounded-lg border-2 bg-white text-2xl font-semibold tabular-nums"
                                                :class="fokusToken && urut - 1 === Math.min(token.length, 5) ? 'border-merek-700' : 'border-slate-300'"
                                                aria-hidden="true"
                                            >{{ token[urut - 1] }}</span>

                                            <input
                                                :value="token"
                                                type="text"
                                                inputmode="numeric"
                                                enterkeyhint="go"
                                                autocomplete="off"
                                                class="absolute inset-0 h-full w-full cursor-text text-base opacity-0"
                                                @input="isiToken"
                                                @focus="fokusToken = true; kursorKeUjung($event)"
                                                @click="kursorKeUjung"
                                                @blur="fokusToken = false"
                                            >
                                        </span>
                                    </label>
                                </div>

                                <p v-if="pesan" class="text-base text-amber-900">{{ pesan }}</p>

                                <div class="flex flex-col gap-3 sm:flex-row-reverse">
                                    <button
                                        type="submit"
                                        class="tombol tombol-utama w-full sm:w-auto sm:grow"
                                        :disabled="(! satu.dari_rumah && ! satu.lanjutan && token.length !== 6) || sedangMulai"
                                    >
                                        {{ sedangMulai ? 'Sedang menyiapkan soal' : 'Masuk dan mulai mengerjakan' }}
                                    </button>
                                    <button
                                        type="button"
                                        class="tombol tombol-sekunder w-full sm:w-auto"
                                        :disabled="sedangMulai"
                                        @click="buka(satu)"
                                    >
                                        Batal
                                    </button>
                                </div>
                            </form>
                        </template>

                        <p v-else-if="satu.perlu_izin" class="text-base text-slate-600">
                            Ujian ini sedang terbuka di perangkat lain.
                            {{ satu.dari_rumah
                                ? 'Hubungi wali kelas atau operator untuk melanjutkan di sini.'
                                : mintaTolong(satu.pakai_pengawas) + ' untuk melanjutkan di sini.' }}
                        </p>

                        <!-- Sudah mulai tapi ruangnya tidak berjalan lagi,
                             misalnya ditutup selagi siswa masih punya waktu.
                             Ruangnya tidak akan dibuka tanpa pengawas atau
                             operator. -->
                        <p v-else-if="satu.status === 'mengerjakan'" class="text-base text-slate-600">
                            {{ mintaTolong(satu.pakai_pengawas) }} untuk melanjutkan.
                        </p>

                        <div v-else class="flex flex-wrap items-center gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-merek-50 text-merek-700">
                                <Ikon nama="sesi" kelas="h-5 w-5" />
                            </span>
                            <p class="min-w-0 grow basis-40 text-base text-slate-700">
                                {{ satu.pakai_pengawas ? 'Menunggu pengawas membuka ruangan.' : 'Ruangan terbuka pukul ' + satu.buka_pada + '.' }}
                            </p>
                            <button
                                type="button"
                                class="tombol tombol-sekunder tombol-kecil shrink-0"
                                :disabled="sedangPeriksa"
                                @click="periksaLagi"
                            >
                                Periksa lagi
                            </button>
                        </div>
                    </div>
                </li>
            </ul>

            <section v-if="berikutnya.length">
                <h2 class="text-lg font-semibold">Berikutnya</h2>

                <DaftarGerak tag="ul" class="daftar mt-3">
                    <li v-for="satu in berikutnya" :key="satu.id" class="flex items-center gap-4 p-4">
                        <div class="w-14 shrink-0 text-center">
                            <p class="text-lg font-bold tabular-nums text-merek-900">{{ satu.jam }}</p>
                            <p class="text-base text-slate-600">{{ satu.tanggal }}</p>
                        </div>
                        <div class="min-w-0 grow">
                            <p class="text-base font-semibold">{{ satu.mapel }}</p>
                            <p class="text-base text-slate-600">
                                <span class="whitespace-nowrap">{{ satu.dari_rumah ? 'Dari rumah' : satu.ruangan }}</span> · <span class="whitespace-nowrap">{{ satu.durasi_menit }} menit</span>
                            </p>
                            <p v-if="satu.antre" class="text-base text-merek-700">Sesudah {{ satu.antre }}</p>
                        </div>
                        <Lencana v-if="satu.status === 'mengerjakan'" warna="kuning" class="shrink-0">Sedang dikerjakan</Lencana>
                    </li>
                </DaftarGerak>
            </section>

            <section v-if="selesai.length">
                <h2 class="text-lg font-semibold">Sudah dikumpulkan</h2>

                <DaftarGerak tag="ul" class="daftar mt-3">
                    <li v-for="satu in selesai" :key="satu.id" class="flex items-center gap-4 p-4">
                        <div class="w-14 shrink-0 text-center">
                            <p class="text-lg font-bold tabular-nums text-slate-700">{{ satu.jam }}</p>
                            <p class="text-base text-slate-600">{{ satu.tanggal }}</p>
                        </div>
                        <div class="min-w-0 grow">
                            <p class="text-base font-semibold">{{ satu.mapel }}</p>
                            <p v-if="satu.nilai_terlihat" class="text-base text-slate-600">
                                {{ satu.jumlah_benar }} benar dari {{ satu.jumlah_soal }} soal
                            </p>
                            <p v-else-if="satu.nilai_menyusul" class="text-base text-slate-600">
                                Nilai muncul setelah guru merilisnya.
                            </p>
                        </div>
                        <p v-if="satu.nilai_terlihat" class="shrink-0 text-3xl font-bold tabular-nums text-emerald-900">
                            {{ satu.nilai ?? '-' }}
                        </p>
                    </li>
                </DaftarGerak>
            </section>
        </div>

        <!-- Di bawah, terpisah dari ujian hari ini, supaya layar pagi hari
             ujian tidak tergeser. Hanya nilainya, tanpa jumlah benar, karena
             jawaban mentah ujian lama sudah dibuang. -->
        <section v-if="nilaiLalu.length" class="mt-8">
            <h2 class="text-lg font-semibold">Nilai ujian sebelumnya</h2>

            <ul class="daftar mt-3">
                <li v-for="satu in nilaiLalu" :key="satu.id" class="flex items-center gap-3 p-4">
                    <div class="min-w-0 grow">
                        <p class="text-base font-semibold">{{ satu.mapel }}</p>
                        <p class="text-base text-slate-600">{{ satu.nama }} · {{ satu.tanggal }}</p>
                    </div>
                    <p class="shrink-0 text-3xl font-bold tabular-nums text-emerald-900">{{ satu.nilai }}</p>
                </li>
            </ul>
        </section>
    </Utama>
</template>
