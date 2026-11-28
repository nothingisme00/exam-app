<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import KartuPopup from '../../Komponen/KartuPopup.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import LinkBersama from '../../Komponen/LinkBersama.vue'
import Utama from '../../Layouts/Utama.vue'
import { jumlahTanpaPengawas, susunJadwalHari, ujianDiSesi } from '../../jadwal.js'
import { tanya } from '../../tanya.js'

const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    daftar: { type: Array, required: true },
    hariIni: { type: String, required: true },
    linkBersama: { type: String, default: null },
    pakaiPengawas: { type: Boolean, default: true },
})

const terbuka = ref(false)
const cari = ref('')
const tanpaPengawas = ref(false)

// Dikelompokkan per hari lalu per sesi, keputusan pemilik produk 27 November
// 2026, karena satu hari bisa puluhan ruang dan dulu tiap baris mengulang
// sesi, jam, dan mapel yang sama.
const hari = computed(() => susunJadwalHari(props.daftar, { cari: cari.value, tanpaPengawas: tanpaPengawas.value }))
const kosongPengawas = computed(() => jumlahTanpaPengawas(props.daftar))
const menyaring = computed(() => cari.value.trim() !== '' || tanpaPengawas.value)

// Kolom Kelas, Ruang, Siswa, Pengawas, Keadaan mulai 768 piksel, dipakai
// kepala kolom dan tiap baris. Ditulis utuh supaya Tailwind menemukannya.
const kolomBaris = computed(() => (props.pakaiPengawas
    ? 'md:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_3.5rem_minmax(0,11.5rem)_9rem]'
    : 'md:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_3.5rem_9rem]'))

// Pilihan lipat operator per hari dan per sesi. Bawaannya hari yang sudah
// lewat dan sesi yang semua ruangnya ditutup terlipat. Selama mencari atau
// menyaring semua yang tersisa terbuka, dan pilihan lipatnya dimulai lagi
// supaya ruang yang cocok tidak tersembunyi. Tidak diingat antarhalaman.
const lipat = ref({})

watch([cari, tanpaPengawas], () => {
    lipat.value = {}
})

function dibuka(kunci, bawaan) {
    return lipat.value[kunci] ?? (menyaring.value || bawaan)
}

function alih(kunci, bawaan) {
    lipat.value[kunci] = ! dibuka(kunci, bawaan)
}

const kunciHari = (satu) => 'h:' + satu.tanggal
const hariDibuka = (satu) => dibuka(kunciHari(satu), satu.tanggal >= props.hariIni)
const kunciSesi = (satu, sesi) => 's:' + satu.tanggal + '|' + sesi.kunci
const sesiDibuka = (satu, sesi) => dibuka(kunciSesi(satu, sesi), ! sesi.selesai)

const angka = (nilai) => nilai.toLocaleString('id-ID')

// Nama jadwal tidak ditanyakan, server menulisnya dari ruang dan jam.
// Pengawas juga tidak dipilih di sini. Ia dipasang lewat link pengawas di
// halaman rinci jadwal, karena pengawas bisa orang luar yang tidak punya akun.
const isian = useForm({
    ruangan: '',
    jadwal_mulai: '',
    jadwal_selesai: '',
})

const LENCANA = {
    terjadwal: { warna: 'netral', kata: 'Terjadwal' },
    berjalan: { warna: 'hijau', kata: 'Sedang berjalan' },
    // Jeda sejam sesudah jam selesai sebelum ruang ditutup sendiri.
    waktu_habis: { warna: 'kuning', kata: 'Waktu habis' },
    ditutup: { warna: 'biru', kata: 'Ditutup' },
}

const lencana = (jadwal) => LENCANA[jadwal.waktu_habis ? 'waktu_habis' : jadwal.status]

function simpan() {
    isian.post('/operator/sesi')
}

// Batalkan ujian yang terlanjur dijadwalkan, di semua ruangnya sekaligus.
// Keputusan pemilik produk 27 November 2026. Kelompok yang berisi lebih dari
// satu paket, misalnya Agama Islam dan Agama Kristen di ruang yang sama,
// menanyakan paket mana dulu.
const pilihBatal = ref(null)

function mulaiBatal(sesi) {
    const ujian = ujianDiSesi(props.daftar, sesi)

    if (ujian.length === 1) {
        batalkan(sesi, ujian[0])
    } else {
        pilihBatal.value = { sesi, ujian }
    }
}

async function batalkan(sesi, ujian) {
    // Kartu pilihan ditutup dulu supaya tidak ada dua kartu bertumpuk.
    pilihBatal.value = null

    const isi = 'Batalkan ' + ujian.nama + ' jam ' + sesi.jam + '? '
        + angka(ujian.siswa) + ' siswa keluar dari ' + angka(ujian.ruang) + ' ruang. Ruang yang jadi kosong ikut dihapus.'

    if (await tanya(isi, { tombol: 'Batalkan ujian', batal: 'Kembali', bahaya: true })) {
        router.post('/operator/sesi/batalkan', { paket_id: ujian.id, jadwal_mulai: sesi.mulai }, { preserveScroll: true })
    }
}
</script>

<template>
    <Utama judul="Jadwal ujian" lebar="max-w-4xl">
        <template v-if="tahunAjaran" #aksi>
            <Link href="/operator/sesi/jadwalkan" class="tombol tombol-utama tombol-kecil">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Jadwalkan ujian
            </Link>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <div v-else class="bagian">
            <!-- Selalu tampil, supaya linknya bisa dikirim ke grup WA pengawas
                 sebelum minggu ujian. Dulu hanya ada di Papan pantau ruang
                 pada hari ujian, dan pemilik produk tidak menemukannya. -->
            <LinkBersama
                v-if="pakaiPengawas"
                :link="linkBersama"
                keterangan="Satu link untuk semua hari. Pengawas memilih ruangnya sendiri di hari ujian."
            />

            <!-- Mode pengawas dimatikan di Pengaturan, 27 November 2026. -->
            <div
                v-else
                class="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-xl border border-merek-200 bg-merek-50 px-4 py-3"
            >
                <p class="min-w-0 grow basis-48 text-base text-merek-800">Mode pengawas mati. Ruang terbuka sendiri 10 menit sebelum mulai.</p>
                <Link href="/operator/pengaturan#pengawas" class="tombol tombol-sekunder tombol-kecil">Ubah</Link>
            </div>

            <!-- Jalur kedua. Jalur utamanya Jadwalkan ujian, yang membuat sesi
                 beserta pesertanya sekaligus dari satu paket. Yang ini untuk
                 ruang campuran dan ujian susulan, yang pesertanya dipilih
                 sendiri. -->
            <form v-if="terbuka" class="kartu space-y-4" @submit.prevent="simpan">
                <h2 class="text-lg font-semibold">Jadwal susulan atau ruang campuran</h2>

                <div class="grid gap-4 sm:grid-cols-3">
                    <Isian v-model="isian.ruangan" label="Ruangan" :kesalahan="isian.errors.ruangan" />

                    <Isian v-slot="{ id }" v-model="isian.jadwal_mulai" label="Mulai" :kesalahan="isian.errors.jadwal_mulai">
                        <input :id="id" v-model="isian.jadwal_mulai" type="datetime-local" class="isian mt-2">
                    </Isian>

                    <Isian v-slot="{ id }" v-model="isian.jadwal_selesai" label="Selesai" :kesalahan="isian.errors.jadwal_selesai">
                        <input :id="id" v-model="isian.jadwal_selesai" type="datetime-local" class="isian mt-2">
                    </Isian>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                        Buat lalu pilih siswa
                    </button>
                    <button type="button" class="tombol tombol-sekunder" @click="terbuka = false">Batal</button>
                </div>
            </form>

            <!-- Di HP kotak cari selebar layar, penyaring dan Jadwal susulan
                 di baris berikutnya. -->
            <div class="flex flex-wrap items-center gap-2">
                <template v-if="daftar.length">
                    <label for="cari-ruang" class="sr-only">Cari kelas, ruang, atau mapel</label>
                    <input
                        id="cari-ruang"
                        v-model="cari"
                        type="search"
                        class="isian sm:w-72"
                        placeholder="Cari kelas, ruang, atau mapel"
                    >
                    <!-- Pola tombol penyaring berangka SaringKeadaan. Ruang yang
                         sudah ditutup tidak dihitung, karena tidak butuh
                         pengawas lagi. Tanpa pengawas tidak ada yang dicari. -->
                    <button
                        v-if="pakaiPengawas"
                        type="button"
                        class="tombol tombol-kecil"
                        :class="tanpaPengawas ? 'tombol-utama' : 'tombol-sekunder'"
                        :aria-pressed="tanpaPengawas"
                        @click="tanpaPengawas = ! tanpaPengawas"
                    >
                        Belum ada pengawas
                        <span class="font-bold tabular-nums">{{ kosongPengawas }}</span>
                    </button>
                </template>
                <button v-if="! terbuka" type="button" class="tombol tombol-sekunder tombol-kecil ml-auto" @click="terbuka = true">
                    Jadwal susulan
                </button>
            </div>

            <Kosong v-if="daftar.length === 0" judul="Belum ada ujian terjadwal" ikon="sesi">
                <template #aksi>
                    <Link href="/operator/sesi/jadwalkan" class="tombol tombol-utama">Jadwalkan ujian</Link>
                </template>
            </Kosong>

            <p v-else-if="hari.length === 0" class="text-base text-slate-600">Tidak ada ruang yang cocok.</p>

            <section v-for="satu in hari" :key="satu.tanggal">
                <!-- Semua ruang hari itu dicetak sekaligus sebelum ujian, supaya
                     kertasnya sudah beredar selagi pengawas mencentang.
                     Keputusan pemilik produk 22 November 2026. Judul hari
                     sekaligus tombol lipat, bukan details, karena tombol Cetak
                     duduk di sampingnya. -->
                <div class="flex min-h-11 items-center justify-between gap-3">
                    <h2 class="judul-kelompok min-w-0">
                        <button
                            type="button"
                            class="flex min-h-11 items-center gap-2 text-left"
                            :aria-expanded="hariDibuka(satu)"
                            @click="alih(kunciHari(satu), satu.tanggal >= hariIni)"
                        >
                            <Ikon
                                nama="panah"
                                :kelas="'h-5 w-5 shrink-0 text-slate-500 transition-transform motion-reduce:transition-none' + (hariDibuka(satu) ? ' rotate-90' : '')"
                            />
                            {{ satu.hari }}
                        </button>
                    </h2>
                    <!-- Di HP cukup ikon, kalau tidak judul hari beserta panah
                         lipatnya terlipat dua baris di 360 piksel. -->
                    <a
                        :href="'/pengawas/daftar-hadir/' + satu.tanggal"
                        target="_blank"
                        class="tombol tombol-sekunder tombol-kecil shrink-0"
                        :aria-label="'Cetak daftar hadir ' + satu.hari"
                        title="Cetak daftar hadir"
                    >
                        <Ikon nama="cetak" kelas="h-5 w-5" />
                        <span class="hidden sm:inline">Cetak daftar hadir</span>
                    </a>
                </div>
                <!-- Hari ini di baris ini, bukan di samping judul, supaya judul
                     hari tidak terlipat di HP. -->
                <p class="pl-7 text-base text-slate-600">
                    <template v-if="satu.tanggal === hariIni"><span class="font-semibold text-merek-700">Hari ini</span> · </template>
                    <span class="whitespace-nowrap">{{ angka(satu.ruang) }} ruang</span> ·
                    <span class="whitespace-nowrap">{{ angka(satu.siswa) }} siswa</span>
                </p>

                <div v-show="hariDibuka(satu)" class="mt-3 space-y-4">
                    <div v-for="sesi in satu.sesi" :key="sesi.kunci">
                        <h3 class="flex items-start gap-2">
                            <button
                                type="button"
                                class="flex min-h-11 min-w-0 grow items-start gap-2 text-left"
                                :aria-expanded="sesiDibuka(satu, sesi)"
                                @click="alih(kunciSesi(satu, sesi), ! sesi.selesai)"
                            >
                                <Ikon
                                    nama="panah"
                                    :kelas="'mt-0.5 h-5 w-5 shrink-0 text-slate-500 transition-transform motion-reduce:transition-none' + (sesiDibuka(satu, sesi) ? ' rotate-90' : '')"
                                />
                                <span class="min-w-0">
                                    <span class="block text-base font-semibold">
                                        <template v-if="sesi.nomor_sesi"><span class="whitespace-nowrap">Sesi {{ sesi.nomor_sesi }}</span> · </template>
                                        <span class="whitespace-nowrap">{{ sesi.jam }}</span>
                                    </span>
                                    <span class="block text-base font-normal text-slate-600">
                                        {{ sesi.mapel }} ·
                                        <span class="whitespace-nowrap">{{ angka(sesi.ruang.length) }} ruang</span> ·
                                        <span class="whitespace-nowrap">{{ angka(sesi.siswa) }} siswa</span>
                                    </span>
                                </span>
                            </button>
                            <!-- Sesi yang semua ruangnya ditutup tidak ditawari.
                                 Alasan tolak lainnya, misalnya ruang yang
                                 sedang berjalan, ditulis server sebagai pesan
                                 kuning. -->
                            <button
                                v-if="! sesi.selesai && sesi.ruang.some((jadwal) => jadwal.paket.length)"
                                type="button"
                                class="tombol tombol-bahaya tombol-kecil shrink-0"
                                @click="mulaiBatal(sesi)"
                            >
                                Batalkan
                            </button>
                        </h3>

                        <!-- Seluruh baris satu tautan ke rincian ruang, tanpa
                             tombol Buka di tiap baris. Mulai 768 piksel berkolom
                             seperti tabel. -->
                        <ul v-show="sesiDibuka(satu, sesi)" class="daftar mt-2">
                            <!-- Kepala kolom mulai 768 piksel, keputusan pemilik
                                 produk 28 November 2026: Kelas, Ruang, Siswa.
                                 Templat kolomnya kembar dengan kolomBaris. -->
                            <li aria-hidden="true" class="hidden bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-600 md:flex md:gap-3">
                                <span class="grid min-w-0 grow gap-x-4" :class="kolomBaris">
                                    <span>Kelas</span>
                                    <span>Ruang</span>
                                    <span class="text-right">Siswa</span>
                                    <span v-if="pakaiPengawas">Pengawas</span>
                                    <span>Keadaan</span>
                                </span>
                                <span class="w-5 shrink-0" />
                            </li>
                            <li v-for="jadwal in sesi.ruang" :key="jadwal.id">
                                <Link
                                    :href="'/operator/sesi/' + jadwal.id"
                                    class="flex min-h-14 items-center gap-3 px-4 py-3 transition-colors hover:bg-slate-50"
                                >
                                    <!-- Di HP dua baris: kelas dan keadaan, lalu
                                         ruang, siswa, dan pengawas. Mulai md kedua
                                         pembungkusnya contents dan tiap isinya
                                         ditaruh di kolomnya. -->
                                    <span class="grid min-w-0 grow gap-y-1 md:items-center md:gap-x-4" :class="kolomBaris">
                                        <span class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 md:contents">
                                            <span class="min-w-0 md:col-start-1 md:row-start-1">
                                                <template v-if="jadwal.kelas.length">
                                                    <span v-for="kelas in jadwal.kelas" :key="kelas.nama" class="block text-base font-semibold wrap-break-word">
                                                        {{ kelas.nama }}<span v-if="jadwal.kelas.length > 1" class="font-normal text-slate-600"> · {{ kelas.siswa }}</span>
                                                    </span>
                                                </template>
                                                <span v-else class="block text-base text-slate-600">Belum ada siswa</span>
                                            </span>
                                            <Lencana class="md:row-start-1 md:justify-self-start" :class="pakaiPengawas ? 'md:col-start-5' : 'md:col-start-4'" :warna="lencana(jadwal).warna">{{ lencana(jadwal).kata }}</Lencana>
                                        </span>
                                        <span class="flex min-w-0 flex-wrap gap-x-1 text-base text-slate-600 md:contents">
                                            <span class="min-w-0 wrap-break-word md:col-start-2 md:row-start-1 md:text-slate-900"><span v-if="! jadwal.ruangan.toLowerCase().startsWith('ruang')" class="md:hidden">Ruang </span>{{ jadwal.ruangan }}<span class="md:hidden"> ·</span></span>
                                            <span class="whitespace-nowrap md:col-start-3 md:row-start-1 md:text-right md:tabular-nums">{{ jadwal.jumlah_peserta }}<span class="md:hidden"> siswa</span><span v-if="pakaiPengawas" class="md:hidden"> ·</span></span>
                                            <span v-if="pakaiPengawas" class="min-w-0 md:col-start-4 md:row-start-1 md:truncate">{{ jadwal.pengawas ?? 'Belum ada pengawas' }}</span>
                                        </span>
                                    </span>
                                    <Ikon nama="panah" kelas="h-5 w-5 shrink-0 text-slate-400" />
                                </Link>
                            </li>
                        </ul>
                    </div>
                </div>
            </section>
        </div>

        <KartuPopup v-if="pilihBatal" @tutup="pilihBatal = null">
            <template #judul>
                <h2 class="text-lg font-semibold">Batalkan ujian mana?</h2>
                <p class="mt-1 text-base text-slate-600">{{ pilihBatal.sesi.jam }}</p>
            </template>

            <ul class="daftar mt-4">
                <li v-for="ujian in pilihBatal.ujian" :key="ujian.id" class="flex items-center gap-3 px-4 py-3">
                    <span class="min-w-0 grow">
                        <span class="block text-base font-semibold wrap-break-word">{{ ujian.nama }}</span>
                        <span class="block text-base text-slate-600">
                            <span class="whitespace-nowrap">{{ angka(ujian.siswa) }} siswa</span> ·
                            <span class="whitespace-nowrap">{{ angka(ujian.ruang) }} ruang</span>
                        </span>
                    </span>
                    <button type="button" class="tombol tombol-bahaya tombol-kecil shrink-0" @click="batalkan(pilihBatal.sesi, ujian)">
                        Batalkan
                    </button>
                </li>
            </ul>

            <template #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="pilihBatal = null">Kembali</button>
            </template>
        </KartuPopup>
    </Utama>
</template>
