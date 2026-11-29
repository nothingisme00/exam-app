<script setup>
import { router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { USERNAME, KATA_SANDI } from '../../batasAkun.js'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

const props = defineProps({
    sekolah: { type: Object, required: true },
    keadaan: { type: Object, required: true },
    operator: { type: Array, required: true },
    riwayat: { type: Array, required: true },
    pemakaian: { type: Object, required: true },
    paket: { type: Array, required: true },
    lamaBawaan: { type: Number, default: 12 },
    hariIni: { type: String, required: true },
})

// Semua kiriman di halaman ini memakai preserveState, supaya tab yang sedang
// dibuka tidak kembali ke Langganan setiap kali menyimpan.
const tetap = { preserveScroll: true, preserveState: true }

const tab = ref('langganan')
const awalAlamat = window.location.host + '/'

const WARNA_KEADAAN = { berlaku: 'hijau', hampir: 'kuning', habis: 'merah', belum: 'kuning', dimatikan: 'merah', arsip: 'netral' }
const SEBUTAN_KEADAAN = { berlaku: 'Berlaku', hampir: 'Segera habis', habis: 'Habis', belum: 'Belum berlangganan', dimatikan: 'Dimatikan', arsip: 'Diarsipkan' }

const kelasPil = computed(() => ({
    habis: 'bg-red-50 text-red-800',
    dimatikan: 'bg-red-50 text-red-800',
    hampir: 'bg-amber-50 text-amber-900',
    belum: 'bg-amber-50 text-amber-900',
}[props.keadaan.keadaan] ?? ''))

// Tanggal berlaku sengaja tidak ada di formulir ini. Tanggal hanya berubah
// lewat riwayat langganan, lihat PerpanjangLangganan.
const data = useForm({
    nama: props.sekolah.nama,
    npsn: props.sekolah.npsn ?? '',
    alamat: props.sekolah.alamat ?? '',
    kode: props.sekolah.kode ?? '',
    aktif: props.sekolah.aktif,
    catatan_langganan: props.sekolah.catatan_langganan ?? '',
})

const paketSekolah = ref(props.sekolah.paket_id)

const perpanjang = useForm({
    paket_id: props.sekolah.paket_id ?? props.paket[0]?.id ?? 'lainnya',
    nama_paket: '',
    lama_bulan: props.lamaBawaan,
    harga: 0,
    dibayar_pada: props.hariIni,
    cara_bayar: 'Transfer bank',
    catatan: '',
})

const akun = useForm({ nama: '', identitas: '', kata_sandi: '' })

const terbukaOperator = ref(false)

const pakaiPaket = computed(() => perpanjang.paket_id !== null && perpanjang.paket_id !== 'lainnya')

function rupiah(angka) {
    return 'Rp ' + Number(angka ?? 0).toLocaleString('id-ID')
}

function simpan() {
    data.put('/superadmin/sekolah/' + props.sekolah.id, tetap)
}

function simpanPaket() {
    router.put('/superadmin/sekolah/' + props.sekolah.id + '/paket', { paket_id: paketSekolah.value }, tetap)
}

function kirimPerpanjang() {
    perpanjang
        .transform((isi) => ({
            ...isi,
            paket_id: pakaiPaket.value ? isi.paket_id : null,
        }))
        .post('/superadmin/sekolah/' + props.sekolah.id + '/langganan', {
            ...tetap,
            onSuccess: () => perpanjang.reset('catatan'),
        })
}

async function batalkanPeriode(satu) {
    if (await tanya('Batalkan periode ' + satu.nama_paket + ' (' + satu.mulai + ' sampai ' + satu.sampai + ')?', { tombol: 'Batalkan periode', bahaya: true })) {
        router.delete('/superadmin/sekolah/' + props.sekolah.id + '/langganan/' + satu.id, tetap)
    }
}

function tambahOperator() {
    akun.post('/superadmin/sekolah/' + props.sekolah.id + '/operator', {
        ...tetap,
        onSuccess: () => {
            akun.reset()
            terbukaOperator.value = false
        },
    })
}

async function sandiBaru(satu) {
    if (await tanya('Buat kata sandi baru untuk ' + satu.nama + '? Kata sandi lamanya langsung tidak berlaku.', { tombol: 'Buat kata sandi baru' })) {
        router.put('/superadmin/sekolah/' + props.sekolah.id + '/operator/' + satu.id + '/kata-sandi', {}, tetap)
    }
}

async function ubahAktif(satu) {
    if (satu.aktif && ! await tanya('Matikan akun ' + satu.nama + '? Ia tidak bisa masuk sampai dinyalakan lagi.', { tombol: 'Matikan', bahaya: true })) {
        return
    }

    router.put('/superadmin/sekolah/' + props.sekolah.id + '/operator/' + satu.id + '/aktif', {}, tetap)
}

async function ubahArsip() {
    const pesan = props.sekolah.diarsipkan
        ? 'Pulihkan sekolah ini? Akunnya bisa masuk lagi.'
        : 'Arsipkan sekolah ini? Seluruh akunnya langsung keluar. Datanya tetap utuh.'

    if (await tanya(pesan, props.sekolah.diarsipkan ? { tombol: 'Pulihkan' } : { tombol: 'Arsipkan', bahaya: true })) {
        router.put('/superadmin/sekolah/' + props.sekolah.id + '/arsip', {}, tetap)
    }
}

// Satu satunya tindakan di seluruh aplikasi yang membuang data sekolah dan
// tidak bisa dibatalkan, jadi konfirmasinya menyebut namanya.
async function hapusSekolah() {
    const pesan = 'Hapus ' + props.sekolah.nama + ' beserta seluruh siswa, soal, jawaban, '
        + 'dan nilainya? Tidak bisa dibatalkan.'

    if (await tanya(pesan, { tombol: 'Hapus permanen', bahaya: true })) {
        router.delete('/superadmin/sekolah/' + props.sekolah.id)
    }
}
</script>

<template>
    <Utama :judul="sekolah.nama" lebar="max-w-4xl">
        <template #status>
            <span class="pil" :class="kelasPil">
                {{ keadaan.berlaku_terbaca && ! ['arsip', 'dimatikan'].includes(keadaan.keadaan)
                    ? 'Berlaku sampai ' + keadaan.berlaku_terbaca
                    : SEBUTAN_KEADAAN[keadaan.keadaan] }}
            </span>
        </template>

        <p
            v-if="sekolah.diarsipkan"
            class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
        >
            Diarsipkan. Tidak ada akun yang bisa masuk.
        </p>

        <div class="mb-6 flex flex-wrap gap-2">
            <button
                v-for="satu in [
                    ['langganan', 'Langganan'],
                    ['pemakaian', 'Pemakaian'],
                    ['operator', 'Operator'],
                    ['keterangan', 'Keterangan'],
                ]"
                :key="satu[0]"
                type="button"
                class="tombol tombol-kecil"
                :class="tab === satu[0] ? 'tombol-utama' : 'tombol-sekunder'"
                :aria-pressed="tab === satu[0]"
                @click="tab = satu[0]"
            >
                {{ satu[1] }}
            </button>
        </div>

        <section v-if="tab === 'langganan'" class="space-y-6">
            <div class="kartu space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <Lencana :warna="WARNA_KEADAAN[keadaan.keadaan]">{{ SEBUTAN_KEADAAN[keadaan.keadaan] }}</Lencana>
                    <span class="text-base text-slate-700">{{ keadaan.kabar }}</span>
                </div>

                <form class="flex flex-col gap-2 sm:flex-row sm:items-end" @submit.prevent="simpanPaket">
                    <Isian v-slot="{ id }" class="grow" label="Paket sekolah ini">
                        <select :id="id" v-model="paketSekolah" class="isian mt-2">
                            <option :value="null">Tanpa paket</option>
                            <option v-for="satu in paket" :key="satu.id" :value="satu.id">
                                {{ satu.nama }} · {{ rupiah(satu.harga) }} / {{ satu.lama_bulan }} bulan{{ satu.aktif ? '' : ' · tidak ditawarkan' }}
                            </option>
                        </select>
                    </Isian>

                    <button type="submit" class="tombol tombol-sekunder" :disabled="paketSekolah === sekolah.paket_id">
                        Simpan
                    </button>
                </form>
            </div>

            <form class="kartu space-y-4" @submit.prevent="kirimPerpanjang">
                <h2 class="text-lg font-semibold">Catat pembayaran</h2>

                <Isian v-slot="{ id }" label="Paket" :kesalahan="perpanjang.errors.paket_id">
                    <select :id="id" v-model="perpanjang.paket_id" class="isian mt-2">
                        <option v-for="satu in paket" :key="satu.id" :value="satu.id">
                            {{ satu.nama }} · {{ rupiah(satu.harga) }} · sampai {{ satu.sampai_baru }}
                        </option>
                        <option value="lainnya">Lainnya, isi sendiri</option>
                    </select>
                </Isian>

                <div v-if="! pakaiPaket" class="grid gap-4 sm:grid-cols-3">
                    <Isian v-slot="{ id }" label="Nama" :kesalahan="perpanjang.errors.nama_paket">
                        <input :id="id" v-model="perpanjang.nama_paket" type="text" placeholder="Diskon" class="isian mt-2">
                    </Isian>

                    <Isian v-slot="{ id }" label="Lama bulan" :kesalahan="perpanjang.errors.lama_bulan">
                        <input :id="id" v-model.number="perpanjang.lama_bulan" type="number" min="1" class="isian mt-2">
                    </Isian>

                    <Isian v-slot="{ id }" label="Harga" :kesalahan="perpanjang.errors.harga">
                        <input :id="id" v-model.number="perpanjang.harga" type="number" min="0" class="isian mt-2">
                        <p class="mt-1 text-sm text-slate-600 tabular-nums">{{ rupiah(perpanjang.harga) }}</p>
                    </Isian>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <Isian v-slot="{ id }" label="Dibayar pada" :kesalahan="perpanjang.errors.dibayar_pada">
                        <input :id="id" v-model="perpanjang.dibayar_pada" type="date" class="isian mt-2">
                    </Isian>

                    <Isian v-slot="{ id }" label="Cara bayar" :kesalahan="perpanjang.errors.cara_bayar">
                        <input :id="id" v-model="perpanjang.cara_bayar" type="text" list="pilihan-cara-bayar" maxlength="40" class="isian mt-2">
                        <datalist id="pilihan-cara-bayar">
                            <option value="Transfer bank" />
                            <option value="Tunai" />
                            <option value="QRIS" />
                        </datalist>
                    </Isian>
                </div>

                <Isian v-slot="{ id }" label="Catatan" :kesalahan="perpanjang.errors.catatan">
                    <textarea :id="id" v-model="perpanjang.catatan" rows="2" placeholder="Tidak wajib" class="isian mt-2" />
                </Isian>

                <button type="submit" class="tombol tombol-utama" :disabled="perpanjang.processing">
                    Catat pembayaran
                </button>
            </form>

            <div>
                <h2 class="mb-3 text-lg font-semibold">Riwayat</h2>

                <Kosong v-if="riwayat.length === 0" judul="Belum ada periode" ikon="langganan" />

                <ul v-else class="daftar">
                    <li v-for="satu in riwayat" :key="satu.id" class="p-4">
                        <div class="sm:flex sm:items-start sm:gap-4">
                            <div class="min-w-0 grow">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-base font-semibold">{{ satu.nama_paket }}</p>
                                    <Lencana v-if="satu.berjalan" warna="hijau">Berjalan</Lencana>
                                    <Lencana v-if="satu.referensi" warna="biru">Tripay</Lencana>
                                </div>

                                <p class="mt-1 text-base text-slate-700">
                                    {{ satu.mulai }} sampai {{ satu.sampai }} ·
                                    <span class="tabular-nums">{{ satu.harga > 0 ? rupiah(satu.harga) : 'Gratis' }}</span>
                                </p>

                                <p class="mt-1 text-sm text-slate-600">
                                    <template v-if="satu.dibayar_pada">Dibayar {{ satu.dibayar_pada }}</template>
                                    <template v-else-if="satu.harga > 0">Belum tercatat dibayar</template>
                                    <template v-if="satu.cara_bayar"> · {{ satu.cara_bayar }}</template>
                                    <template v-if="satu.referensi"> · Ref {{ satu.referensi }}</template>
                                    <template v-else-if="satu.dicatat_oleh"> · dicatat {{ satu.dicatat_oleh }}</template>
                                </p>

                                <p v-if="satu.catatan && ! satu.referensi" class="mt-1 text-sm text-slate-600">{{ satu.catatan }}</p>
                            </div>

                            <button
                                v-if="satu.bisa_dibatalkan"
                                type="button"
                                class="tombol tombol-bahaya tombol-kecil mt-3 sm:mt-0 sm:shrink-0"
                                @click="batalkanPeriode(satu)"
                            >
                                Batalkan
                            </button>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        <section v-else-if="tab === 'pemakaian'">
            <p
                v-if="pemakaian.lewat_batas"
                class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
            >
                Melewati batas paket {{ pemakaian.nama_paket }}.
            </p>

            <dl class="kartu grid gap-4 sm:grid-cols-2">
                <div v-for="satu in [
                    ['Siswa', pemakaian.siswa + (pemakaian.batas_siswa ? ' dari ' + pemakaian.batas_siswa : '')],
                    ['Guru', pemakaian.guru + (pemakaian.batas_guru ? ' dari ' + pemakaian.batas_guru : '')],
                    ['Operator', pemakaian.operator],
                    ['Soal yang sudah ditulis', pemakaian.soal],
                    ['Paket ujian', pemakaian.paket_ujian],
                    ['Ujian yang sudah dikumpulkan', pemakaian.ujian_selesai],
                    ['Besar gambar soal', pemakaian.gambar_mb + ' MB'],
                    ['Paket langganan', pemakaian.nama_paket ?? 'Belum dipilih'],
                ]" :key="satu[0]">
                    <dt class="text-base text-slate-600">{{ satu[0] }}</dt>
                    <dd class="text-base font-semibold">{{ satu[1] }}</dd>
                </div>
            </dl>
        </section>

        <section v-else-if="tab === 'operator'">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-semibold">Akun operator</h2>

                <button
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil"
                    @click="terbukaOperator = true"
                >
                    <Ikon nama="tambah" kelas="h-5 w-5" />
                    Tambah operator
                </button>
            </div>

            <form v-if="terbukaOperator" class="kartu mb-4 space-y-4" @submit.prevent="tambahOperator">
                <Isian v-slot="{ id }" label="Nama operator" :kesalahan="akun.errors.nama">
                    <input :id="id" v-model="akun.nama" type="text" class="isian mt-2">
                </Isian>

                <Isian v-slot="{ id }" label="Nama pengguna" :kesalahan="akun.errors.identitas">
                    <input
                        :id="id"
                        v-model="akun.identitas"
                        type="text"
                        :maxlength="USERNAME.max"
                        autocapitalize="off"
                        :placeholder="USERNAME.petunjuk"
                        class="isian mt-2"
                    >
                </Isian>

                <Isian v-slot="{ id }" label="Kata sandi" :kesalahan="akun.errors.kata_sandi">
                    <input
                        :id="id"
                        v-model="akun.kata_sandi"
                        type="text"
                        :maxlength="KATA_SANDI.max"
                        :placeholder="KATA_SANDI.petunjuk"
                        class="isian mt-2"
                    >
                </Isian>

                <div class="flex gap-3">
                    <button type="submit" class="tombol tombol-utama" :disabled="akun.processing">
                        Simpan
                    </button>
                    <button type="button" class="tombol tombol-sekunder" @click="terbukaOperator = false">
                        Batal
                    </button>
                </div>
            </form>

            <Kosong v-if="operator.length === 0" judul="Belum ada operator" ikon="guru" />

            <ul v-else class="daftar">
                <li v-for="satu in operator" :key="satu.id" class="p-4">
                    <div class="sm:flex sm:items-center sm:gap-4">
                        <div class="min-w-0 grow">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-base font-semibold">{{ satu.nama }}</p>
                                <Lencana :warna="satu.aktif ? 'hijau' : 'netral'">
                                    {{ satu.aktif ? 'Aktif' : 'Dimatikan' }}
                                </Lencana>
                            </div>

                            <p class="mt-1 text-sm text-slate-600">
                                {{ satu.identitas }} ·
                                {{ satu.terakhir_masuk ? 'terakhir masuk ' + satu.terakhir_masuk : 'belum pernah masuk' }}
                            </p>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2 sm:mt-0 sm:shrink-0">
                            <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="sandiBaru(satu)">
                                Kata sandi baru
                            </button>

                            <button
                                type="button"
                                class="tombol tombol-kecil"
                                :class="satu.aktif ? 'tombol-bahaya' : 'tombol-sekunder'"
                                @click="ubahAktif(satu)"
                            >
                                {{ satu.aktif ? 'Matikan' : 'Nyalakan' }}
                            </button>
                        </div>
                    </div>
                </li>
            </ul>
        </section>

        <section v-else class="space-y-6">
            <form class="kartu space-y-4" @submit.prevent="simpan">
                <Isian v-slot="{ id }" label="Nama sekolah" :kesalahan="data.errors.nama">
                    <input :id="id" v-model="data.nama" type="text" class="isian mt-2">
                </Isian>

                <Isian v-slot="{ id }" label="NPSN" :kesalahan="data.errors.npsn">
                    <input :id="id" v-model="data.npsn" type="text" placeholder="Tidak wajib" class="isian mt-2">
                </Isian>

                <!-- Alamat masuk sekolah ini. Layar masuknya langsung memakai
                     logo dan warna sekolah. -->
                <Isian v-slot="{ id }" label="Alamat masuk" :kesalahan="data.errors.kode">
                    <div class="mt-2 flex items-center gap-2">
                        <span class="shrink-0 text-base text-slate-600">{{ awalAlamat }}</span>
                        <input
                            :id="id"
                            v-model="data.kode"
                            type="text"
                            maxlength="30"
                            autocapitalize="off"
                            class="isian min-w-0"
                            placeholder="gim"
                        >
                    </div>
                </Isian>

                <Isian v-slot="{ id }" label="Alamat" :kesalahan="data.errors.alamat">
                    <textarea :id="id" v-model="data.alamat" rows="2" maxlength="255" placeholder="Tidak wajib" class="isian mt-2" />
                </Isian>

                <Isian v-slot="{ id }" label="Catatan" :kesalahan="data.errors.catatan_langganan">
                    <textarea :id="id" v-model="data.catatan_langganan" rows="2" placeholder="Tidak wajib" class="isian mt-2" />
                </Isian>

                <div>
                    <label class="flex min-h-12 items-center gap-3">
                        <input v-model="data.aktif" type="checkbox" role="switch" class="sakelar">
                        <span class="text-base">Sekolah ini boleh dipakai</span>
                    </label>
                    <p class="text-sm text-slate-600">Dimatikan berarti semua akun tidak bisa masuk, termasuk siswa yang sedang ujian.</p>
                </div>

                <button type="submit" class="tombol tombol-utama" :disabled="data.processing">
                    Simpan perubahan
                </button>
            </form>

            <div class="kartu space-y-3">
                <h2 class="text-lg font-semibold">Berhenti berlangganan</h2>

                <p class="text-base text-slate-600">
                    Minta operator mengunduh data sekolah dulu. Arsip bisa dipulihkan.
                </p>

                <p v-if="sekolah.diarsipkan" class="text-base text-slate-600">
                    Menghapus ikut membuang jawaban siswa, yang tidak ada di berkas unduhan.
                </p>

                <div class="flex flex-wrap gap-3">
                    <button type="button" class="tombol tombol-bahaya tombol-kecil" @click="ubahArsip">
                        {{ sekolah.diarsipkan ? 'Pulihkan dari arsip' : 'Arsipkan sekolah' }}
                    </button>

                    <button
                        v-if="sekolah.diarsipkan"
                        type="button"
                        class="tombol tombol-bahaya tombol-kecil"
                        @click="hapusSekolah"
                    >
                        Hapus sekolah dan semua datanya
                    </button>
                </div>
            </div>
        </section>
    </Utama>
</template>
