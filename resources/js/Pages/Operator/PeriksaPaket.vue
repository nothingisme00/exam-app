<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import AturanPaket from '../../Komponen/AturanPaket.vue'
import DetailSoal from '../../Komponen/DetailSoal.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Lencana from '../../Komponen/Lencana.vue'
import UnduhSoal from '../../Komponen/UnduhSoal.vue'
import Utama from '../../Layouts/Utama.vue'
import { sebutUjian } from '../../sebutan.js'
import { tanya } from '../../tanya.js'

const props = defineProps({
    paket: { type: Object, required: true },
    soal: { type: Array, required: true },
    jenisUjian: { type: Array, required: true },
    belumBisaDikunci: { type: String, default: null },
    belumBisaBuangJawaban: { type: String, default: null },
    belumBisaHapus: { type: String, default: null },
    jawabanDibuangPada: { type: String, default: null },
    isiTersegel: { type: Boolean, default: false },
    // Jenis soal yang bisa diunduh ke Excel, kosong selama disegel.
    unduhan: { type: Array, default: () => [] },
})

// Aturan paket milik operator dan bisa diubah sampai paket dikunci.
const bisaDiatur = computed(() => ['draf', 'diajukan'].includes(props.paket.status))
// Terbuka sendiri kalau durasi atau target masih kosong. Tombol Isi target
// di beranda operator menuju ke sini, dan sejak 5 Oktober 2026 durasinya
// biasanya sudah terisi dari ketentuan jenis ujian.
const aturanTerbuka = ref(
    (props.paket.durasi_menit === null || props.paket.jumlah_soal_ditulis === null) && bisaDiatur.value,
)

const aturan = useForm({
    nama: props.paket.nama,
    jenis_ujian: props.paket.jenis_ujian,
    durasi_menit: props.paket.durasi_menit ?? 90,
    jumlah_soal_ditulis: props.paket.jumlah_soal_ditulis ?? '',
    jumlah_soal_dikerjakan: props.paket.jumlah_soal_dikerjakan ?? (props.soal.length || ''),
    acak_soal: props.paket.acak_soal,
    tampilkan_nilai: props.paket.tampilkan_nilai,
})

function simpanAturan() {
    aturan.put('/operator/paket/' + props.paket.id, {
        preserveScroll: true,
        onSuccess: () => (aturanTerbuka.value = false),
    })
}

const HURUF = ['A', 'B', 'C', 'D', 'E']

// Soal yang kartu detailnya terbuka, lewat urutan di daftar.
const dibuka = ref(null)
const soalDibuka = computed(() => (dibuka.value === null ? null : props.soal[dibuka.value] ?? null))

// Hurufnya urutan tulisan guru, sama dengan kartu detail. PG kategori cukup
// tulisan kuncinya, misalnya Benar.
function kunciBaca(satu) {
    const benar = satu.pilihan.flatMap((pilih, urut) => (pilih.benar ? [urut] : []))

    return satu.jenis === 'kategori'
        ? satu.pilihan[benar[0]]?.teks ?? ''
        : benar.map((urut) => HURUF[urut]).join(', ')
}

// Bobot datang dari server sebagai teks seperti "1.00", karena kolomnya
// numeric(6,2). Tanpa Number, reduce menempelkan teksnya dan layar menulis
// bobot 01.001.001.00. Ini pernah terjadi.
const angka = (nilai) => Number(nilai).toLocaleString('id-ID', { maximumFractionDigits: 2 })
const totalBobot = computed(() => angka(props.soal.reduce((jumlah, satu) => jumlah + Number(satu.bobot), 0)))
const sudahDipakai = computed(() => props.paket.jumlah_peserta > 0)

// Paket yang sudah dikunci atau sudah diujikan dihapus dari baris bawah
// bersama Buang jawaban, bukan dari bilah judul, karena akibatnya besar dan
// kalimat akibatnya perlu duduk di sebelahnya. Tombol merah yang membawa nilai
// siswa di bilah judul tiap paket terlalu gampang tersenggol.
const hapusBerat = computed(() => ! bisaDiatur.value || sudahDipakai.value)

// Alasan Hapus paket yang perlu ditulis. Kalau kalimatnya sama persis dengan
// alasan Buang jawaban yang sudah tampil, misalnya karena masih ada siswa yang
// mengerjakan, cukup ditulis sekali. Dua kalimat kembar bertumpuk pernah
// terlihat di layar sungguhan.
const alasanHapus = computed(() => {
    if (! hapusBerat.value || ! props.belumBisaHapus) return null

    const alasanBuang = sudahDipakai.value && ! props.jawabanDibuangPada ? props.belumBisaBuangJawaban : null

    return props.belumBisaHapus === alasanBuang ? null : props.belumBisaHapus
})

async function kunci() {
    if (await tanya('Kunci paket ini? Isinya tidak bisa diubah lagi.', { tombol: 'Kunci' })) {
        router.post('/operator/paket/' + props.paket.id + '/kunci')
    }
}

const panelKembali = ref(false)
const catatan = ref(props.paket.catatan_panitia ?? '')

// Konfirmasinya menyebut angkanya, supaya operator tahu persis apa yang hilang.
// Jumlah soal dibaca dari paket, bukan dari daftar soal, karena daftar itu
// kosong selama paketnya disegel.
async function hapusPaket() {
    const ikut = [
        props.paket.jumlah_soal ? props.paket.jumlah_soal + ' soal' : null,
        props.paket.jumlah_peserta ? props.paket.jumlah_peserta + ' peserta' : null,
    ].filter(Boolean).join(' dan ')
    const akibat = props.paket.jumlah_peserta ? ' Jawaban dan nilai siswanya ikut hilang.' : ''

    if (await tanya('Hapus ' + props.paket.nama + (ikut ? ' beserta ' + ikut : '') + '?' + akibat + ' Tidak bisa dibatalkan.', { tombol: 'Hapus', bahaya: true })) {
        router.delete('/operator/paket/' + props.paket.id)
    }
}

function kembalikan() {
    router.post('/operator/paket/' + props.paket.id + '/kembalikan', {
        catatan_panitia: catatan.value.trim() || null,
    })
}

// Jawaban mentah dibuang sendiri sebulan sesudah ujian terakhir paket ini
// selesai. Tombolnya untuk operator yang mau lebih awal.
async function buangJawaban() {
    const pesan = 'Buang jawaban mentah ' + props.paket.nama
        + '? Nilai dan rekapnya tetap ada, tapi analisis butir soal dan jumlah benar hilang. Tidak bisa dibatalkan.'

    if (await tanya(pesan, { tombol: 'Buang', bahaya: true })) {
        router.post('/operator/paket/' + props.paket.id + '/buang-jawaban', {}, { preserveScroll: true })
    }
}
</script>

<template>
    <Utama
        :judul="paket.nama"
        :keterangan="[paket.mapel, paket.kelas, sebutUjian(paket.jenis_ujian), paket.guru ?? 'guru sudah dihapus'].filter(Boolean).join(' · ')"
        lebar="max-w-4xl"
    >
        <template #aksi>
            <button v-if="! hapusBerat" type="button" class="tombol tombol-bahaya tombol-kecil" @click="hapusPaket">
                Hapus paket
            </button>
            <Link href="/operator/paket" class="tombol tombol-sekunder tombol-kecil">Daftar paket</Link>
        </template>

        <div class="kartu">
            <div class="flex flex-wrap items-center gap-3">
                <p class="grow text-base">
                    {{ soal.length }} soal · bobot {{ totalBobot }} · {{ paket.durasi_menit ? paket.durasi_menit + ' menit' : 'durasi belum diatur' }}
                    <template v-if="paket.jumlah_peserta"> · {{ paket.jumlah_peserta }} peserta</template>
                </p>

                <button
                    v-if="paket.status === 'diajukan'"
                    type="button"
                    class="tombol tombol-utama"
                    :disabled="Boolean(belumBisaDikunci)"
                    @click="kunci"
                >
                    Setujui dan kunci
                </button>

                <button
                    v-if="['diajukan', 'terkunci'].includes(paket.status) && ! sudahDipakai"
                    type="button"
                    class="tombol tombol-sekunder"
                    @click="panelKembali = ! panelKembali"
                >
                    Kembalikan
                </button>

                <button
                    v-if="sudahDipakai && ! jawabanDibuangPada"
                    type="button"
                    class="tombol tombol-bahaya tombol-kecil"
                    :disabled="Boolean(belumBisaBuangJawaban)"
                    @click="buangJawaban"
                >
                    Buang jawaban
                </button>

                <button
                    v-if="hapusBerat"
                    type="button"
                    class="tombol tombol-bahaya tombol-kecil"
                    :disabled="Boolean(belumBisaHapus)"
                    @click="hapusPaket"
                >
                    Hapus paket
                </button>
            </div>

            <p
                v-if="belumBisaDikunci"
                class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
            >
                {{ belumBisaDikunci }}
            </p>

            <p v-if="jawabanDibuangPada" class="mt-3 text-base text-slate-600">
                Jawaban mentah sudah dibuang {{ jawabanDibuangPada }}. Nilai dan rekapnya tetap ada.
            </p>

            <p v-else-if="sudahDipakai && belumBisaBuangJawaban" class="mt-3 text-base text-slate-600">
                {{ belumBisaBuangJawaban }}
            </p>

            <p v-if="alasanHapus" class="mt-3 text-base text-slate-600">
                {{ alasanHapus }}
            </p>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <Lencana v-if="paket.jumlah_soal_dikerjakan" warna="biru">
                    Tiap siswa mengerjakan {{ paket.jumlah_soal_dikerjakan }} soal
                </Lencana>
                <Lencana :warna="paket.acak_soal ? 'hijau' : 'netral'">
                    {{ paket.acak_soal ? 'Soal diacak' : 'Urutan soal tetap' }}
                </Lencana>
                <Lencana :warna="paket.tampilkan_nilai ? 'hijau' : 'netral'">
                    {{ paket.tampilkan_nilai ? 'Siswa melihat nilai' : 'Nilai disembunyikan' }}
                </Lencana>
                <button
                    v-if="bisaDiatur"
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil"
                    :aria-expanded="aturanTerbuka"
                    @click="aturanTerbuka = ! aturanTerbuka"
                >
                    {{ aturanTerbuka ? 'Tutup' : 'Ubah aturan' }}
                </button>
                <UnduhSoal :alamat="'/operator/paket/' + paket.id" :unduhan="unduhan" />
            </div>

            <form
                v-if="aturanTerbuka"
                class="mt-4 space-y-5 rounded-xl border border-slate-200 p-4"
                @submit.prevent="simpanAturan"
            >
                <AturanPaket :isian="aturan" :jenis-ujian="jenisUjian" />
                <button type="submit" class="tombol tombol-utama" :disabled="aturan.processing">Simpan aturan</button>
            </form>

            <div v-if="panelKembali" class="mt-4 space-y-3 rounded-xl border border-slate-200 p-4">
                <label class="block">
                    <span class="block text-base font-medium">Yang harus diperbaiki</span>
                    <textarea
                        v-model="catatan"
                        rows="3"
                        class="isian mt-2"
                        placeholder="Contoh: soal nomor 3 kuncinya keliru."
                    ></textarea>
                </label>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <button type="button" class="tombol tombol-utama" @click="kembalikan">Kembalikan ke guru</button>
                    <button type="button" class="tombol tombol-sekunder" @click="panelKembali = false">Batal</button>
                </div>
            </div>

            <p v-if="sudahDipakai" class="mt-3 text-base text-slate-600">Sudah dipakai peserta.</p>
        </div>

        <p v-if="isiTersegel" class="kartu mt-4 text-base text-slate-600">Isi disegel sampai ujian mulai.</p>

        <!-- Daftar ringkas, ketuk soal membuka kartu detail berisi teks utuh,
             gambar, cerita, dan kunci, keputusan pemilik produk 17 November
             2026. Pola yang sama dengan tampilan baca saja paket guru. -->
        <ol v-else-if="soal.length" class="daftar mt-4">
            <li v-for="(satu, urut) in soal" :key="satu.id">
                <button
                    type="button"
                    class="flex w-full items-start gap-3 p-4 text-left transition-colors hover:bg-slate-50"
                    @click="dibuka = urut"
                >
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-md bg-slate-100 text-sm font-semibold text-slate-700 tabular-nums">
                        {{ urut + 1 }}
                    </span>
                    <span class="min-w-0 grow">
                        <span class="line-clamp-2 text-base">{{ satu.teks }}</span>
                        <!-- Satu baris saja, teks kunci yang panjang dipotong. -->
                        <span class="mt-1 block truncate text-sm text-slate-600">
                            <span v-if="satu.jenis === 'esai'">Esai</span>
                            <span v-else class="font-medium text-emerald-700">Kunci {{ kunciBaca(satu) }}</span>
                            · Bobot {{ angka(satu.bobot) }}
                        </span>
                        <span v-if="satu.gambar || satu.cerita" class="mt-2 flex flex-wrap gap-2">
                            <Lencana v-if="satu.cerita" warna="netral">Cerita</Lencana>
                            <Lencana v-if="satu.gambar" warna="netral">Gambar</Lencana>
                        </span>
                    </span>
                    <Ikon nama="panah" kelas="mt-1 h-5 w-5 shrink-0 text-slate-400 sm:hidden" />
                    <span class="tombol tombol-sekunder tombol-kecil hidden shrink-0 sm:inline-flex">Detail</span>
                </button>
            </li>
        </ol>

        <DetailSoal
            v-if="soalDibuka"
            :judul="'Soal nomor ' + (dibuka + 1)"
            :soal="soalDibuka"
            @tutup="dibuka = null"
        />
    </Utama>
</template>
