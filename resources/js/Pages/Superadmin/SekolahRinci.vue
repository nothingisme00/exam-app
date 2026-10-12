<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { KATA_SANDI, USERNAME } from '../../batasAkun.js'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

const props = defineProps({
    sekolah: { type: Object, required: true },
    operator: { type: Array, required: true },
    riwayat: { type: Array, required: true },
    pemakaian: { type: Object, required: true },
    paket: { type: Array, required: true },
    lamaBawaan: { type: Number, default: 12 },
})

const tab = ref('langganan')
const awalAlamat = window.location.host + '/'

const data = useForm({
    nama: props.sekolah.nama,
    npsn: props.sekolah.npsn ?? '',
    alamat: props.sekolah.alamat ?? '',
    kode: props.sekolah.kode ?? '',
    aktif: props.sekolah.aktif,
    berlangganan_sampai: props.sekolah.berlangganan_sampai ?? '',
    catatan_langganan: props.sekolah.catatan_langganan ?? '',
})

const perpanjang = useForm({
    paket_id: props.paket.length > 0 ? props.paket[0].id : null,
    nama_paket: '',
    lama_bulan: props.lamaBawaan,
    harga: 0,
    dibayar_pada: '',
    cara_bayar: '',
    catatan: '',
})

const akun = useForm({ nama: '', identitas: '', kata_sandi: '' })

const terbukaOperator = ref(false)
const sandi = ref({})

const pakaiPaket = computed(() => perpanjang.paket_id !== null && perpanjang.paket_id !== 'lainnya')

function rupiah(angka) {
    return 'Rp ' + Number(angka ?? 0).toLocaleString('id-ID')
}

function simpan() {
    data.put('/superadmin/sekolah/' + props.sekolah.id, { preserveScroll: true })
}

function kirimPerpanjang() {
    perpanjang
        .transform((isi) => ({
            ...isi,
            paket_id: pakaiPaket.value ? isi.paket_id : null,
        }))
        .post('/superadmin/sekolah/' + props.sekolah.id + '/langganan', {
            preserveScroll: true,
            onSuccess: () => perpanjang.reset('dibayar_pada', 'cara_bayar', 'catatan'),
        })
}

async function batalkanPeriode(satu) {
    if (await tanya('Batalkan periode ' + satu.nama_paket + '? Tanggal berlaku sekolah ikut mundur.', { tombol: 'Batalkan periode', bahaya: true })) {
        router.delete('/superadmin/sekolah/' + props.sekolah.id + '/langganan/' + satu.id, {
            preserveScroll: true,
        })
    }
}

function tambahOperator() {
    akun.post('/superadmin/sekolah/' + props.sekolah.id + '/operator', {
        preserveScroll: true,
        onSuccess: () => {
            akun.reset()
            terbukaOperator.value = false
        },
    })
}

function gantiSandi(satu) {
    router.put(
        '/superadmin/sekolah/' + props.sekolah.id + '/operator/' + satu.id + '/kata-sandi',
        { kata_sandi: sandi.value[satu.id] },
        { preserveScroll: true, onSuccess: () => (sandi.value[satu.id] = '') },
    )
}

function ubahAktif(satu) {
    router.put(
        '/superadmin/sekolah/' + props.sekolah.id + '/operator/' + satu.id + '/aktif',
        {},
        { preserveScroll: true },
    )
}

async function ubahArsip() {
    const pesan = props.sekolah.diarsipkan
        ? 'Pulihkan sekolah ini? Akunnya bisa masuk lagi.'
        : 'Arsipkan sekolah ini? Pastikan operator sudah mengunduh data sekolahnya. Seluruh akunnya langsung keluar, tetapi datanya tetap utuh.'

    if (await tanya(pesan, props.sekolah.diarsipkan ? { tombol: 'Pulihkan' } : { tombol: 'Arsipkan', bahaya: true })) {
        router.put('/superadmin/sekolah/' + props.sekolah.id + '/arsip', {}, { preserveScroll: true })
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
        <template #aksi>
            <Link href="/superadmin/sekolah" class="tombol tombol-sekunder tombol-kecil">
                Kembali ke daftar
            </Link>
        </template>

        <p
            v-if="sekolah.diarsipkan"
            class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
        >
            Sekolah ini diarsipkan. Datanya utuh, tetapi tidak ada akun yang bisa masuk.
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
                @click="tab = satu[0]"
            >
                {{ satu[1] }}
            </button>
        </div>

        <section v-if="tab === 'langganan'">
            <p class="kartu mb-4 text-base">
                <span class="font-semibold">
                    {{ sekolah.berlaku_terbaca
                        ? 'Berlaku sampai ' + sekolah.berlaku_terbaca
                        : 'Belum pernah berlangganan' }}
                </span>
            </p>

            <form class="kartu mb-6 space-y-4" @submit.prevent="kirimPerpanjang">
                <h2 class="text-lg font-semibold">Perpanjang</h2>
                <p class="text-base text-slate-600">
                    Periode baru menyambung dari akhir periode yang masih berjalan, jadi sisa
                    hari yang sudah dibayar tidak hilang.
                </p>

                <Isian v-slot="{ id }" label="Paket" :kesalahan="perpanjang.errors.paket_id">
                    <select :id="id" v-model="perpanjang.paket_id" class="isian mt-2">
                        <option v-for="satu in paket" :key="satu.id" :value="satu.id">
                            {{ satu.nama }} · {{ rupiah(satu.harga) }} · {{ satu.lama_bulan }} bulan
                        </option>
                        <option value="lainnya">Lainnya, isi sendiri</option>
                    </select>
                </Isian>

                <template v-if="! pakaiPaket">
                    <Isian v-slot="{ id }" label="Nama" :kesalahan="perpanjang.errors.nama_paket">
                        <input :id="id" v-model="perpanjang.nama_paket" type="text" class="isian mt-2">
                    </Isian>

                    <Isian v-slot="{ id }" label="Lama bulan" :kesalahan="perpanjang.errors.lama_bulan">
                        <input :id="id" v-model.number="perpanjang.lama_bulan" type="number" min="1" class="isian mt-2">
                    </Isian>

                    <Isian v-slot="{ id }" label="Harga" :kesalahan="perpanjang.errors.harga">
                        <input :id="id" v-model.number="perpanjang.harga" type="number" min="0" class="isian mt-2">
                    </Isian>
                </template>

                <div class="grid gap-4 sm:grid-cols-2">
                    <Isian v-slot="{ id }" label="Dibayar pada" :kesalahan="perpanjang.errors.dibayar_pada">
                        <input :id="id" v-model="perpanjang.dibayar_pada" type="date" class="isian mt-2">
                    </Isian>

                    <Isian v-slot="{ id }" label="Cara bayar" :kesalahan="perpanjang.errors.cara_bayar">
                        <input :id="id" v-model="perpanjang.cara_bayar" type="text" class="isian mt-2">
                    </Isian>
                </div>

                <Isian v-slot="{ id }" label="Catatan" :kesalahan="perpanjang.errors.catatan">
                    <textarea :id="id" v-model="perpanjang.catatan" rows="2" class="isian mt-2" />
                </Isian>

                <button type="submit" class="tombol tombol-utama" :disabled="perpanjang.processing">
                    Tambah periode
                </button>
            </form>

            <h2 class="mb-3 text-lg font-semibold">Riwayat</h2>

            <p v-if="riwayat.length === 0" class="kartu text-base text-slate-600">
                Belum ada periode yang tercatat.
            </p>

            <ul v-else class="space-y-3">
                <li v-for="satu in riwayat" :key="satu.id" class="kartu">
                    <div class="sm:flex sm:items-start sm:gap-4">
                        <div class="min-w-0 grow">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-base font-semibold">{{ satu.nama_paket }}</p>
                                <Lencana v-if="satu.berjalan" warna="hijau">Sedang berjalan</Lencana>
                            </div>

                            <p class="mt-1 text-base text-slate-700">
                                {{ satu.mulai }} sampai {{ satu.sampai }} · {{ rupiah(satu.harga) }}
                            </p>

                            <p class="mt-1 text-base text-slate-600">
                                {{ satu.dibayar_pada ? 'Dibayar ' + satu.dibayar_pada : 'Belum tercatat dibayar' }}
                                <template v-if="satu.cara_bayar"> lewat {{ satu.cara_bayar }}</template>
                                <template v-if="satu.dicatat_oleh"> · dicatat {{ satu.dicatat_oleh }}</template>
                            </p>

                            <p v-if="satu.catatan" class="mt-1 text-base text-slate-600">{{ satu.catatan }}</p>
                        </div>

                        <button
                            type="button"
                            class="tombol tombol-bahaya tombol-kecil mt-3 sm:mt-0 sm:shrink-0"
                            @click="batalkanPeriode(satu)"
                        >
                            Batalkan
                        </button>
                    </div>
                </li>
            </ul>
        </section>

        <section v-else-if="tab === 'pemakaian'">
            <p
                v-if="pemakaian.lewat_batas"
                class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
            >
                Sekolah ini melewati batas paket {{ pemakaian.nama_paket }}. Sistem sengaja tidak
                menghalanginya, karena yang dirugikan kalau diblokir adalah siswanya. Tagih lewat
                orangnya.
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
            <div class="mb-3 sm:flex sm:items-center sm:gap-4">
                <h2 class="grow text-lg font-semibold">Akun operator</h2>

                <button
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil mt-3 sm:mt-0"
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

            <p v-if="operator.length === 0" class="kartu text-base text-slate-600">
                Sekolah ini belum punya operator, jadi belum ada yang bisa memakainya.
            </p>

            <ul v-else class="space-y-3">
                <li v-for="satu in operator" :key="satu.id" class="kartu">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-base font-semibold">{{ satu.nama }}</p>
                        <Lencana :warna="satu.aktif ? 'hijau' : 'netral'">
                            {{ satu.aktif ? 'Aktif' : 'Dimatikan' }}
                        </Lencana>
                    </div>

                    <p class="mt-1 text-base text-slate-600">
                        {{ satu.identitas }} ·
                        {{ satu.terakhir_masuk ? 'terakhir masuk ' + satu.terakhir_masuk : 'belum pernah masuk' }}
                    </p>

                    <div class="mt-3 sm:flex sm:items-end sm:gap-3">
                        <div class="grow">
                            <Isian v-slot="{ id }" label="Kata sandi baru">
                                <input
                                    :id="id"
                                    v-model="sandi[satu.id]"
                                    type="text"
                                    :maxlength="KATA_SANDI.max"
                                    :placeholder="KATA_SANDI.petunjuk"
                                    class="isian mt-2"
                                >
                            </Isian>
                        </div>

                        <!-- Mati selama terlalu pendek, karena baris ini tidak
                             menampilkan pesan salah dari server. -->
                        <button
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil mt-3 sm:mt-0"
                            :disabled="(sandi[satu.id] ?? '').length < KATA_SANDI.min"
                            @click="gantiSandi(satu)"
                        >
                            Ganti
                        </button>

                        <button
                            type="button"
                            class="tombol tombol-bahaya tombol-kecil mt-3 sm:mt-0"
                            @click="ubahAktif(satu)"
                        >
                            {{ satu.aktif ? 'Matikan' : 'Nyalakan' }}
                        </button>
                    </div>
                </li>
            </ul>
        </section>

        <section v-else>
            <form class="kartu space-y-4" @submit.prevent="simpan">
                <Isian v-slot="{ id }" label="Nama sekolah" :kesalahan="data.errors.nama">
                    <input :id="id" v-model="data.nama" type="text" class="isian mt-2">
                </Isian>

                <Isian v-slot="{ id }" label="NPSN" :kesalahan="data.errors.npsn">
                    <input :id="id" v-model="data.npsn" type="text" class="isian mt-2">
                </Isian>

                <!-- Alamat masuk sekolah ini, dicetak di kartu ujian. Layar
                     masuknya langsung memakai logo dan warna sekolah. -->
                <Isian v-slot="{ id }" label="Alamat masuk" :kesalahan="data.errors.kode">
                    <div class="mt-2 flex items-center gap-2">
                        <span class="shrink-0 text-base text-slate-600">{{ awalAlamat }}</span>
                        <input
                            :id="id"
                            v-model="data.kode"
                            type="text"
                            maxlength="30"
                            autocapitalize="off"
                            class="isian"
                            placeholder="gim"
                        >
                    </div>
                </Isian>

                <Isian v-slot="{ id }" label="Alamat" :kesalahan="data.errors.alamat">
                    <textarea :id="id" v-model="data.alamat" rows="2" class="isian mt-2" />
                </Isian>

                <Isian v-slot="{ id }" label="Catatan" :kesalahan="data.errors.catatan_langganan">
                    <textarea :id="id" v-model="data.catatan_langganan" rows="2" class="isian mt-2" />
                </Isian>

                <label class="flex min-h-12 items-center gap-3">
                    <input v-model="data.aktif" type="checkbox" role="switch" class="sakelar">
                    <span class="text-base">Sekolah ini boleh dipakai</span>
                </label>

                <p class="text-base text-slate-600">
                    Mematikannya membuat seluruh akun sekolah ini tidak bisa masuk, termasuk siswa
                    yang sedang ujian. Masa langganan yang habis tidak sekeras itu, hanya membuat
                    datanya tidak bisa diubah.
                </p>

                <button type="submit" class="tombol tombol-utama" :disabled="data.processing">
                    Simpan perubahan
                </button>
            </form>

            <div class="kartu mt-6 space-y-3">
                <h2 class="text-lg font-semibold">Berhenti berlangganan</h2>

                <p class="text-base text-slate-600">
                    Minta operator sekolah mengunduh datanya dulu dari halaman Tampilan sekolah,
                    baru arsipkan. Mengarsipkan tidak menghapus apapun dan bisa dibatalkan.
                </p>

                <p v-if="sekolah.diarsipkan" class="text-base text-slate-600">
                    Menghapus membebaskan penyimpanan server, termasuk jawaban siswa dan gambar
                    soalnya. Berkas Excel yang diunduh operator tidak memuat jawaban siswa, jadi
                    bukan pengganti data yang terhapus.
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
