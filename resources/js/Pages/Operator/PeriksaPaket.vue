<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import AturanPaket from '../../Komponen/AturanPaket.vue'
import IsiSoal, { JENIS } from '../../Komponen/IsiSoal.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Lencana from '../../Komponen/Lencana.vue'
import RincianNilai from '../../Komponen/RincianNilai.vue'
import UnduhSoal from '../../Komponen/UnduhSoal.vue'
import Utama from '../../Layouts/Utama.vue'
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
    // Poin tiap tipe soal dari BobotOtomatis::rincian, null selama paket
    // belum bisa dikunci.
    penilaian: { type: Object, default: null },
    // Paket menunggu berikutnya, {id, nama, sisa}, atau null. Setujui dan
    // Kembalikan juga langsung pindah ke sana, 3 Desember 2026.
    berikutnya: { type: Object, default: null },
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

// Komposisi tipe soal buatan guru, permintaan pemilik produk 19 November
// 2026. Dihitung dari soal yang sudah dikirim, jadi ikut kosong selama disegel.
const komposisi = computed(() => Object.entries(JENIS)
    .map(([jenis, label]) => ({ label, jumlah: props.soal.filter((satu) => satu.jenis === jenis).length }))
    .filter((satu) => satu.jumlah > 0))

const tambahan = computed(() => [
    [props.soal.filter((satu) => satu.stimulus_id).length, 'soal cerita'],
    [props.soal.filter((satu) => satu.gambar).length, 'bergambar'],
].filter(([jumlah]) => jumlah > 0).map(([jumlah, kata]) => jumlah + ' ' + kata).join(' · '))

// Soal satu cerita selalu berurutan lewat UrutanSoal::urutkan, jadi cerita
// ditulis di soal pertamanya saja. Isinya nomor soal pertama cerita itu.
const awalCerita = computed(() => props.soal.map((satu) => (
    satu.stimulus_id ? props.soal.findIndex((lain) => lain.stimulus_id === satu.stimulus_id) : null
)))

// Poin satu soal dari rincian penilaian, bukan bobot tersimpan, karena
// selama paket belum dikunci bobot tersimpan masih angka sementara. Dulu
// ringkasan menjumlahkan bobot semua soal jadi "bobot 120", padahal tiap
// siswa hanya menerima sebagian soal dan nilainya maksimal 100.
const angka = (nilai) => Number(nilai).toLocaleString('id-ID', { maximumFractionDigits: 2 })
const poinJenis = computed(() => Object.fromEntries((props.penilaian?.tipe ?? []).map((satu) => [satu.jenis, satu.poin])))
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
        atas-judul="Manajemen ujian · Paket soal"
        :judul="paket.nama"
        :keterangan="paket.guru ?? 'guru sudah dihapus'"
        lebar="max-w-4xl"
    >
        <template #aksi>
            <button v-if="! hapusBerat" type="button" class="tombol tombol-bahaya tombol-kecil" @click="hapusPaket">
                Hapus paket
            </button>
            <Link href="/operator/paket" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Daftar paket
            </Link>
            <Link
                v-if="berikutnya"
                :href="'/operator/paket/' + berikutnya.id"
                class="tombol tombol-sekunder tombol-kecil"
                :title="berikutnya.nama"
            >
                Paket berikutnya ({{ berikutnya.sisa }})
            </Link>
        </template>

        <div class="kartu">
            <div class="flex flex-wrap items-center gap-3">
                <Lencana v-if="['terkunci', 'selesai'].includes(paket.status)" warna="hijau" centang>Disetujui</Lencana>
                <p class="grow text-base">
                    {{ soal.length }} soal · {{ paket.durasi_menit ? paket.durasi_menit + ' menit' : 'durasi belum diatur' }}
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

                <!-- Langsung memilih paket ini di formulir Jadwalkan ujian. -->
                <Link
                    v-if="paket.status === 'terkunci'"
                    :href="'/operator/sesi/jadwalkan?paket=' + paket.id"
                    class="tombol tombol-utama"
                >
                    Jadwalkan
                </Link>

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

            <!-- Keterangan judul hanya nama guru, karena mapel dan jenis ujian
                 sudah ada di nama paket. Kelas tujuan pindah ke sini supaya
                 tidak memotong nama guru, keputusan pemilik produk 19 November
                 2026. -->
            <div v-if="paket.kelas" class="mt-3">
                <p class="text-sm text-slate-600 tabular-nums">Untuk {{ paket.jumlah_kelas }} kelas</p>
                <p class="mt-0.5 text-base">{{ paket.kelas }}</p>
            </div>

            <!-- Rincian poin menggantikan kotak komposisi selama paketnya
                 sudah bisa dihitung. Kalau belum, misalnya soalnya kurang,
                 cukup jumlah soal tiap tipe dan alasan di bawahnya. -->
            <template v-if="penilaian">
                <RincianNilai :penilaian="penilaian" class="mt-3" />
                <p v-if="tambahan" class="mt-2 text-sm text-slate-600 tabular-nums">{{ tambahan }}</p>
            </template>

            <template v-else-if="komposisi.length">
                <dl class="mt-3 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 sm:grid-cols-4">
                    <div v-for="satu in komposisi" :key="satu.label" class="flex flex-col justify-between">
                        <dt class="text-sm text-slate-600">{{ satu.label }}</dt>
                        <dd class="text-lg font-semibold tabular-nums">{{ satu.jumlah }}</dd>
                    </div>
                </dl>
                <p v-if="tambahan" class="mt-2 text-sm text-slate-600 tabular-nums">{{ tambahan }}</p>
            </template>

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

        <!-- Soal utuh beserta pilihan dan kuncinya tanpa diketuk, keputusan
             pemilik produk 19 November 2026 yang membatalkan daftar ringkas
             berkartu detail 17 November. -->
        <ol v-else-if="soal.length" class="mt-4 space-y-3">
            <li v-for="(satu, urut) in soal" :key="satu.id" class="kartu">
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-md bg-slate-100 text-sm font-semibold text-slate-700 tabular-nums">
                        {{ urut + 1 }}
                    </span>
                    <Lencana>{{ JENIS[satu.jenis] }}</Lencana>
                    <span v-if="poinJenis[satu.jenis] !== undefined" class="text-sm text-slate-600 tabular-nums">
                        {{ angka(poinJenis[satu.jenis]) }} poin
                    </span>
                </div>

                <p
                    v-if="awalCerita[urut] !== null && awalCerita[urut] !== urut"
                    class="mb-3 text-sm text-slate-600"
                >
                    Cerita sama dengan soal {{ awalCerita[urut] + 1 }}
                </p>

                <IsiSoal :soal="satu" :dengan-cerita="awalCerita[urut] === urut" />
            </li>
        </ol>
    </Utama>
</template>
