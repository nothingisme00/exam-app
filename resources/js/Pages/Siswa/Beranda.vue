<script setup>
import { computed, onMounted, ref } from 'vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { buatMesin } from '../../ujian/mesin.js'
import { bacaSesi, bersihkan } from '../../ujian/penyimpanan.js'
import { terjemahkan } from '../../ujian/pesan.js'

const props = defineProps({
    ujian: { type: Array, required: true },
    // Nilai dari ujian sebelum kemarin di tahun ajaran ini, terbaru di atas.
    // Hanya yang sudah dirilis dan diizinkan operator.
    nilaiLalu: { type: Array, default: () => [] },
    tataTertib: { type: String, default: '' },
    siswaId: { type: Number, required: true },
})

const mesin = buatMesin()

const lokal = ref(null)
const dibuka = ref(null)
const token = ref('')
const pesan = ref('')
const sedangMulai = ref(false)

const LENCANA = {
    belum_masuk: { warna: 'netral', kata: 'Belum dikerjakan' },
    mengerjakan: { warna: 'kuning', kata: 'Sedang dikerjakan' },
    dikumpulkan: { warna: 'hijau', kata: 'Sudah dikumpulkan' },
}

// Ujian yang masih terbuka di perangkat ini dilanjutkan langsung tanpa
// token. Tanpa pembeda ini, siswa yang kembali di HP yang sama disuruh
// memanggil pengawas padahal dia cukup menekan Lanjutkan.
const lanjutDiSini = (satu) => satu.perlu_izin && lokal.value?.peserta_id === satu.id

// Cadangan untuk ujian di perangkat ini yang tidak ada di daftar.
const adaYangTertunda = computed(() =>
    lokal.value !== null && ! props.ujian.some((satu) => satu.id === lokal.value.peserta_id))

onMounted(async () => {
    const sesi = await bacaSesi().catch(() => null)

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
})

function buka(satu) {
    dibuka.value = dibuka.value === satu.id ? null : satu.id
    token.value = ''
    pesan.value = ''
}

async function mulai() {
    sedangMulai.value = true
    pesan.value = ''

    const hasil = await mesin.mulai(token.value.trim())

    sedangMulai.value = false

    if (! hasil.berhasil) {
        pesan.value = terjemahkan(hasil.kode)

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
        <div v-if="adaYangTertunda" class="kartu mb-4 border-merek-700">
            <p class="text-base font-semibold">Ada ujian yang belum selesai di perangkat ini</p>
            <p class="mt-1 text-base text-slate-600">
                Jawaban Anda masih tersimpan. Lanjutkan dari soal terakhir.
            </p>
            <a href="/siswa/ujian" class="tombol tombol-utama mt-3 w-full sm:w-auto">Lanjutkan ujian</a>
        </div>

        <Kosong v-if="ujian.length === 0" judul="Belum ada ujian" ikon="paket">
            Jadwal ujian Anda muncul di sini pada hari pelaksanaannya.
        </Kosong>

        <ul v-else class="space-y-3">
            <li v-for="satu in ujian" :key="satu.id" class="kartu">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-base font-semibold">{{ satu.mapel }}</p>
                    <Lencana :warna="LENCANA[satu.status].warna">{{ LENCANA[satu.status].kata }}</Lencana>
                </div>

                <p class="mt-1 text-base text-slate-600">
                    {{ satu.dari_rumah ? 'Dari rumah' : satu.ruangan }} · {{ satu.mulai }} · {{ satu.durasi_menit }} menit
                </p>

                <a v-if="lanjutDiSini(satu)" href="/siswa/ujian" class="tombol tombol-utama mt-3 w-full">
                    Lanjutkan ujian
                </a>

                <button
                    v-else-if="satu.bisa_mulai"
                    type="button"
                    class="tombol tombol-utama mt-3 w-full"
                    @click="buka(satu)"
                >
                    Mulai ujian
                </button>

                <div v-else-if="satu.nilai_terlihat" class="mt-3 rounded-xl bg-emerald-50 p-4 text-center">
                    <p class="text-base text-emerald-900">Nilai Anda</p>
                    <p class="text-4xl font-bold tabular-nums text-emerald-900">{{ satu.nilai ?? '-' }}</p>
                    <p class="mt-1 text-base text-emerald-900">
                        {{ satu.jumlah_benar }} benar dari {{ satu.jumlah_soal }} soal
                    </p>
                </div>

                <p v-else-if="satu.status === 'dikumpulkan'" class="mt-3 text-base text-slate-600">
                    Jawaban Anda sudah tersimpan.<template v-if="satu.nilai_menyusul"> Nilai muncul setelah guru merilisnya.</template>
                </p>

                <p v-else-if="satu.perlu_izin" class="mt-3 text-base text-slate-600">
                    Ujian ini sedang terbuka di perangkat lain.
                    {{ satu.dari_rumah
                        ? 'Hubungi wali kelas atau operator untuk melanjutkan di sini.'
                        : 'Panggil pengawas untuk melanjutkan di sini.' }}
                </p>

                <p v-else class="mt-3 text-base text-slate-600">
                    Menunggu pengawas membuka ruangan.
                </p>

                <div v-if="dibuka === satu.id" class="mt-3 space-y-3 rounded-xl border border-slate-200 p-4">
                    <!-- Tata tertib dari operator sekolah, dibaca tepat
                         sebelum mulai. Kata gagal dan error sudah ditolak
                         saat operator menyimpannya. -->
                    <p v-if="tataTertib" class="rounded-lg bg-merek-50 px-4 py-3 text-base whitespace-pre-line text-merek-900">
                        {{ tataTertib }}
                    </p>

                    <!-- Diizinkan operator mengerjakan dari rumah. Papan tulis
                         ruangnya tidak terlihat, jadi tanpa token. -->
                    <p v-if="satu.dari_rumah" class="text-base text-slate-600">
                        Anda mengerjakan dari rumah, jadi tidak perlu token.
                    </p>

                    <label v-else class="block">
                        <span class="block text-base font-medium">Token ruangan</span>
                        <span class="block text-base text-slate-600">Enam angka yang ditulis pengawas di papan tulis.</span>
                        <input
                            v-model="token"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            maxlength="6"
                            class="isian mt-2 text-center font-mono text-2xl tracking-widest"
                        >
                    </label>

                    <p v-if="pesan" class="text-base text-amber-900">{{ pesan }}</p>

                    <button
                        type="button"
                        class="tombol tombol-utama w-full"
                        :disabled="(! satu.dari_rumah && token.length !== 6) || sedangMulai"
                        @click="mulai"
                    >
                        {{ sedangMulai ? 'Sedang menyiapkan soal' : 'Masuk dan mulai mengerjakan' }}
                    </button>
                </div>
            </li>
        </ul>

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
