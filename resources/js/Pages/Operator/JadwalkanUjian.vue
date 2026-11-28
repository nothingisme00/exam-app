<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import KartuPopup from '../../Komponen/KartuPopup.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { cocokCari } from '../../hadir.js'
import {
    bagianKelas,
    bagiKelas,
    batasBagian,
    gabungDengan,
    jamBerikutnya,
    kelompokPaket,
    pakaiSusunanLama,
    RUANG_LUAR,
    ruangLuar,
    susunJadwal,
    susunRuang,
} from '../../jadwal.js'
import { layarXl } from '../../layar.js'

// Jalur pendek menjadwalkan ujian: pilih paket, tulis kapan, lalu siswanya
// sudah tercentang dari kelas tujuan pilihan gurunya. Jam selesai dihitung
// dari durasi paket, jadi tidak ditanyakan.
//
// Tiap kelas mulanya ujian di ruangnya sendiri, karena siswa kebanyakan ujian
// di kelasnya (21 November 2026). Menggabung kelas cukup memilih ruang kelas
// lain di dropdown baris kelas itu, dan nama ruang bisa diganti, misalnya Lab
// Komputer. Siswanya boleh dibagi ke beberapa sesi per kelas utuh sejak 16
// November 2026. Kelas besar boleh dibagi ke dua ruang menurut absen lewat
// tombol Bagi kelas sejak 27 November 2026, dan tiap bagiannya lalu
// diperlakukan seperti satu kelas. Semuanya keputusan pemilik produk.
//
// Susunannya mengikuti rancangan Lapang Berudara sejak sore 21 November 2026:
// kartu bernomor, daftar paket dilipat sesudah memilih, daftar siswa dilipat
// per kelas, dan Ringkasan bertombol Jadwalkan di kolom kanan mulai 1280
// piksel. Di bawahnya tombolnya tetap di bilah bawah yang menempel.
//
// Satu ruang boleh berisi dua jenjang yang duduk berselang sejak 28 November
// 2026, keputusan pemilik produk. Kotak Ruang tiap baris juga menawarkan ruang
// yang sudah dijadwalkan ujian lain di jam itu dan ruang kelas lain, dan
// server menumpang jadwal yang nama ruang dan jam mulainya sama.
const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    // Terisi sesudah Jadwalkan: jam mapel berikutnya, dan jam tadi untuk
    // jenjang lain di jam yang sama.
    isianAwal: { type: Object, default: () => ({ mulai: '', sebelumnya: '' }) },
    paket: { type: Array, required: true },
    ruangan: { type: Array, required: true },
    // Jadwal yang bisa ditumpangi, { ruangan, mulai, siswa, mapel }.
    jadwalAda: { type: Array, default: () => [] },
    // Semua kelas tahun ajaran aktif, { id, nama, tingkat }.
    kelasLain: { type: Array, default: () => [] },
})

// Batas tombol Tambah sesi.
const SESI_PALING_BANYAK = 4

// Warna penanda sesi, tetap dan bukan warna sekolah, karena kelima palet
// sekolah biru dan ungu. Selalu bersama tulisan Sesi N. Ditulis utuh supaya
// Tailwind menemukan kelasnya.
const WARNA_SESI = [
    { titik: 'bg-merek-700', garis: 'border-t-merek-700' },
    { titik: 'bg-orange-500', garis: 'border-t-orange-500' },
    { titik: 'bg-cyan-600', garis: 'border-t-cyan-600' },
    { titik: 'bg-slate-500', garis: 'border-t-slate-500' },
]

// Kotak cari paket baru muncul kalau daftarnya lebih panjang dari ini.
const PAKET_TANPA_CARI = 6

const isian = useForm({
    paket_id: null,
    jam: [props.isianAwal.mulai],
    siswa_id: [],
})

// Nomor sesi (mulai 0) untuk tiap kelas atau bagian. Dihitung ulang saat
// paket atau jumlah sesinya berganti, dan bisa diubah operator per baris.
const sesiKelas = ref({})

// Absen terakhir di ruang pertama untuk kelas yang dibagi dua ruang.
const batas = ref({})

// Bagian duduk di ruang milik bagian mana (rumah), dan nama ruang yang
// diganti. Keduanya dan batas di atas diingat untuk mapel berikutnya selama
// halaman ini terbuka, karena komponennya tidak dipasang ulang sesudah
// Jadwalkan. Muat ulang halaman kembali ke satu ruang per kelas, pilihan
// pemilik produk 27 November 2026.
const rumah = ref({})
const namaRuang = ref({})
const diingat = { rumah: {}, nama: {}, batas: {} }

const gantiPaket = ref(false)
const cariPaket = ref('')
const cariSiswa = ref('')
const aturNama = ref(false)
const aturBagi = ref(false)
// Kelas yang daftar siswanya sedang dibuka di langkah Peserta.
const terbuka = ref(new Set())

const dipilih = computed(() => props.paket.find((satu) => satu.id === isian.paket_id) ?? null)

// Satu jenjang sekali tampil lewat tombol jenjang, pilihan pemilik produk 27
// November 2026, karena belasan mapel kali tiga jenjang dulu berderet jadi
// puluhan kartu. Mulanya jenjang pertama yang masih punya paket belum
// terjadwal. Tetap di jenjang yang sama sesudah Jadwalkan, untuk mapel
// berikutnya.
const kelompokJenjang = computed(() => kelompokPaket(props.paket))
const jenjang = ref((kelompokJenjang.value.find((satu) => satu.paket.some((butir) => ! butir.penuh)) ?? kelompokJenjang.value[0])?.kunci ?? null)
const jenjangAktif = computed(() => kelompokJenjang.value.find((satu) => satu.kunci === jenjang.value) ?? kelompokJenjang.value[0])
const daftarTerbuka = computed(() => ! dipilih.value || gantiPaket.value)

// Sesudah memilih, daftar paket dilipat jadi satu baris paket terpilih. Judulnya
// nama paket lengkap, karena tombol jenjangnya ikut tersembunyi.
const paketTampil = computed(() => {
    if (! daftarTerbuka.value) {
        const satu = kelompokJenjang.value.flatMap((kelompok) => kelompok.paket).find((butir) => butir.id === dipilih.value.id)

        return [{ ...satu, judul: satu.nama }]
    }

    const kata = cariPaket.value.trim().toLowerCase()
    const daftar = jenjangAktif.value?.paket ?? []

    return kata === ''
        ? daftar
        : daftar.filter((satu) => (satu.nama + ' ' + satu.mapel).toLowerCase().includes(kata))
})

const siswaPaket = computed(() => (dipilih.value?.kelas ?? []).flatMap((kelas) => kelas.siswa))

const sudah = computed(() => new Set(dipilih.value?.sudah_dijadwalkan ?? []))
const terpilih = computed(() => new Set(isian.siswa_id))

// Yang sudah dijadwalkan untuk paket ini tidak dicentang lagi, supaya kelas
// yang dibagi dua ruang tidak tergandakan.
function pilihPaket(id) {
    isian.paket_id = id
    isian.clearErrors()
    jenjang.value = dipilih.value.tingkat_angka ?? null
    isian.siswa_id = siswaPaket.value.filter((satu) => ! sudah.value.has(satu.id)).map((satu) => satu.id)
    isian.jam = [isian.jam[0]]

    // Kelas yang dibagi dua ruang di mapel sebelumnya tetap dibagi, lalu tiap
    // bagian kembali ke ruang yang diingat.
    batas.value = Object.fromEntries(kelasPaket.value
        .map((kelas) => [kelas.id, batasBagian(kelas, diingat.batas[kelas.id])])
        .filter(([, akhir]) => akhir !== null))

    const susunan = pakaiSusunanLama(bagianPaket.value, diingat)
    rumah.value = susunan.rumah
    namaRuang.value = susunan.nama
    gantiPaket.value = false
    cariPaket.value = ''
    cariSiswa.value = ''
    terbuka.value = new Set()
    bagiUlang()
}

const banyakSesi = computed(() => isian.jam.length > 1)

function bagiUlang() {
    sesiKelas.value = bagiKelas(bagianPaket.value.map((bagian) => ({
        id: bagian.id,
        jumlah: jumlahDipilih(bagian),
    })), isian.jam.length)
}

// Mengubah satu jam menggeser semua sesi sesudahnya, supaya urutannya tidak
// pernah bertumpuk tanpa sengaja.
function ubahJam(urut, nilai) {
    isian.jam[urut] = nilai

    for (let berikut = urut + 1; berikut < isian.jam.length; berikut++) {
        isian.jam[berikut] = jamBerikutnya(isian.jam[berikut - 1], dipilih.value.durasi_menit)
    }
}

function tambahSesi() {
    isian.jam.push(jamBerikutnya(isian.jam.at(-1), dipilih.value.durasi_menit))
    bagiUlang()
}

function hapusSesi(urut) {
    isian.jam.splice(urut, 1)
    bagiUlang()
}

const kelompok = computed(() => isian.jam.map((jam, urut) => ({
    jam,
    waktu: waktuDari(jam),
    siswa: siswaPaket.value.filter((satu) => terpilih.value.has(satu.id) && (sesiKelas.value[bagianSiswa.value[satu.id]] ?? 0) === urut),
})))

function alih(id) {
    isian.siswa_id = terpilih.value.has(id)
        ? isian.siswa_id.filter((satu) => satu !== id)
        : [...isian.siswa_id, id]
}

// Melewati yang sudah dijadwalkan, sama dengan centang kelas. Dulu ikut
// mencentang mereka, dan siswa yang sudah mengumpulkan bisa mengerjakan lagi.
// Mencentangnya satu per satu tetap bisa untuk susulan, servernya yang menjaga.
function pilihSemua(nyala) {
    isian.siswa_id = nyala ? siswaPaket.value.filter((satu) => ! sudah.value.has(satu.id)).map((satu) => satu.id) : []
}

// Siswanya sudah tersaring server menurut jurusan atau agama mapelnya.
const kelasPaket = computed(() => (dipilih.value?.kelas ?? []).filter((kelas) => kelas.siswa.length))

// Kelas yang dibagi dua ruang jadi dua bagian, dan semua yang menyangkut ruang
// dan sesi memakai bagian. Centang di langkah Peserta tetap per kelas.
const bagianPaket = computed(() => bagianKelas(kelasPaket.value, batas.value))

const bagianSiswa = computed(() => Object.fromEntries(bagianPaket.value.flatMap((bagian) => bagian.siswa.map((satu) => [satu.id, bagian.id]))))

const kelasBisaDibagi = computed(() => kelasPaket.value.filter((kelas) => kelas.jumlah > 1))

function jumlahDipilih(kelas) {
    return kelas.siswa.filter((siswa) => terpilih.value.has(siswa.id)).length
}

// Bagian kedua mulai di ruangnya sendiri dengan sesi bagian pertama.
// Mematikannya mengembalikan bagian lain yang menumpang ruang itu ke ruangnya
// sendiri.
function alihBagi(kelas, nyala) {
    const kedua = kelas.id + ':2'

    if (nyala) {
        batas.value[kelas.id] = batasBagian(kelas, '')
        rumah.value[kedua] = kedua
        sesiKelas.value[kedua] = sesiKelas.value[kelas.id] ?? 0

        return
    }

    delete batas.value[kelas.id]

    for (const [kunci, pemilik] of Object.entries(rumah.value)) {
        if (pemilik === kedua) {
            rumah.value[kunci] = kunci
        }
    }

    delete rumah.value[kedua]
    delete namaRuang.value[kedua]
    delete sesiKelas.value[kedua]
}

// Selain angka dibuang. Isian kosong berarti separuh selama diketik, dan
// dirapikan begitu ditinggalkan.
function ubahBatas(kelas, kejadian) {
    const angka = kejadian.target.value.replace(/\D/g, '')

    kejadian.target.value = angka
    batas.value[kelas.id] = angka === '' ? '' : Number(angka)
}

function rapikanBatas(kelas) {
    batas.value[kelas.id] = batasBagian(kelas, batas.value[kelas.id])
}

// Penuh berarti semua siswa yang bisa dipilih sudah tercentang. Sebagian
// tergambar sebagai centang setengah, dan mengetuknya mencentang semuanya.
function kelasPenuh(kelas) {
    return jumlahDipilih(kelas) > 0 && kelas.siswa.every((siswa) => terpilih.value.has(siswa.id) || sudah.value.has(siswa.id))
}

function kelasSebagian(kelas) {
    return jumlahDipilih(kelas) > 0 && ! kelasPenuh(kelas)
}

function alihKelas(kelas, nyala) {
    const id = kelas.siswa.map((siswa) => siswa.id)
    const lain = isian.siswa_id.filter((satu) => ! id.includes(satu))

    isian.siswa_id = nyala ? [...lain, ...id.filter((satu) => ! sudah.value.has(satu))] : lain
}

// Kotak centang ditulis ulang dari keadaan sesudah diubah, karena kelas yang
// semua siswanya sudah dijadwalkan tidak berubah apa apa saat dicentang, dan
// tanpa ini kotaknya tetap tergambar tercentang.
function centangKelas(kelas, kejadian) {
    alihKelas(kelas, kejadian.target.checked)
    kejadian.target.checked = kelasPenuh(kelas)
    kejadian.target.indeterminate = kelasSebagian(kelas)
}

const bagianDiRuang = computed(() => bagianPaket.value.filter((bagian) => jumlahDipilih(bagian) > 0))

const ruang = computed(() => susunRuang({
    kelas: bagianPaket.value.map((bagian) => ({ id: bagian.id, nama: bagian.nama, jumlah: jumlahDipilih(bagian) })),
    rumah: rumah.value,
    nama: namaRuang.value,
}))

const ruangBagian = computed(() => Object.fromEntries(ruang.value.flatMap((satu) => satu.kelas.map((id) => [id, satu.nama]))))

// Tiap bagian punya ruangnya sendiri, termasuk bagian yang siswanya dilepas,
// karena ruangnya tetap ada untuk ditumpangi. Ruang yang terisi memakai
// namanya, jadi ruang gabungan tertulis gabungan di semua barisnya.
const pilihanRuang = computed(() => bagianPaket.value.map((bagian) => ({
    id: bagian.id,
    nama: ruang.value.find((satu) => satu.id === bagian.id)?.nama
        ?? ((namaRuang.value[bagian.id] ?? '').trim() || bagian.nama),
})))

function labelBagian(id) {
    return bagianPaket.value.find((bagian) => bagian.id === id)?.label ?? ''
}

// Jam mulai sesi tempat bagian itu duduk.
function jamBagian(bagian) {
    return isian.jam[sesiKelas.value[bagian.id] ?? 0] ?? ''
}

// Ruang di luar paket untuk kotak Ruang satu baris: yang sudah dijadwalkan di
// jam baris itu, lalu ruang kelas lain. Pilihan yang sedang terpilih tetap
// ada walaupun sesinya diganti ke jam lain, supaya kotaknya tidak kosong.
const kelasDiLuarPaket = computed(() => {
    const milik = new Set((dipilih.value?.kelas ?? []).map((kelas) => kelas.id))

    return props.kelasLain.filter((kelas) => ! milik.has(kelas.id))
})

const luarBaris = computed(() => Object.fromEntries(bagianDiRuang.value.map((bagian) => [bagian.id, pilihanLuar(bagian)])))

// Jadwal yang akan ditumpangi baris itu, untuk tulisan Bergabung dengan.
const gabungBaris = computed(() => Object.fromEntries(bagianDiRuang.value.map((bagian) => [
    bagian.id,
    gabungDengan(props.jadwalAda, (ruangBagian.value[bagian.id] ?? '').trim().replace(/\s+/g, ' '), jamBagian(bagian)),
])))

function pilihanLuar(bagian) {
    const hasil = ruangLuar({
        ada: props.jadwalAda,
        kelasLain: kelasDiLuarPaket.value,
        jam: jamBagian(bagian),
        sendiri: pilihanRuang.value.map((satu) => satu.nama),
    })
    const sekarang = String(rumah.value[bagian.id] ?? '')

    if (sekarang.startsWith(RUANG_LUAR) && ! [...hasil.dijadwalkan, ...hasil.kelas].some((satu) => satu.id === sekarang)) {
        hasil.kelas.unshift({ id: sekarang, nama: sekarang.slice(RUANG_LUAR.length) })
    }

    return hasil
}

// Ruang di luar paket tidak bisa diganti namanya, karena nama itulah yang
// menyambungkannya ke jadwal yang ada di server.
const ruangBisaDiganti = computed(() => ruang.value.filter((satu) => ! satu.luar))

function jamSaja(isi) {
    return isi ? isi.slice(11, 16) : ''
}

function pakaiJamSebelumnya() {
    if (dipilih.value) {
        ubahJam(0, props.isianAwal.sebelumnya)
    } else {
        isian.jam[0] = props.isianAwal.sebelumnya
    }
}

// Kelas grid ditulis utuh supaya Tailwind menemukannya. Di HP nama kelas dan
// jumlahnya di baris pertama, lalu Ruang dan Sesi masing masing selebar baris,
// karena berdampingan keduanya terlalu sempit dan tulisannya terlipat. Mulai
// 768 piksel satu baris sejajar judul kolom.
const kolomBaris = computed(() => (banyakSesi.value
    ? 'grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,1fr)_minmax(0,12rem)_3rem_12rem]'
    : 'grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,1fr)_minmax(0,18rem)_3rem]'))

// Selama mencari hanya kelas yang ada siswanya cocok, terbuka semua. Siswa
// kelas yang dibagi dua ruang dikelompokkan per bagian, supaya operator bisa
// mencocokkan siapa duduk di ruang mana.
const kelasPeserta = computed(() => {
    const mencari = cariSiswa.value.trim() !== ''
    const cocok = (siswa) => ! mencari || cocokCari(siswa, cariSiswa.value)

    return kelasPaket.value
        .map((kelas) => {
            const bagian = bagianPaket.value.filter((satu) => satu.kelasId === kelas.id)

            return {
                kelas,
                dibagi: bagian.length > 1,
                bagian: bagian.map((satu) => ({ ...satu, siswa: satu.siswa.filter(cocok) })),
                siswa: kelas.siswa.filter(cocok),
            }
        })
        .filter((baris) => ! mencari || baris.siswa.length)
})

function dibuka(kelas) {
    return cariSiswa.value.trim() !== '' || terbuka.value.has(kelas.id)
}

function bukaTutup(kelas) {
    if (terbuka.value.has(kelas.id)) {
        terbuka.value.delete(kelas.id)
    } else {
        terbuka.value.add(kelas.id)
    }
}

// Satu butir satu ruang pada satu jam, persis yang dikirim ke server.
const jadwal = computed(() => susunJadwal({
    kelas: bagianPaket.value,
    siswaId: isian.siswa_id,
    ruang: ruangBagian.value,
    sesiKelas: sesiKelas.value,
    jam: isian.jam,
}))

const banyakRuang = computed(() => new Set(jadwal.value.map((satu) => satu.ruangan)).size)

// Galat server tentang ruang dan jam berkunci sesi, dan ditulis di bawah
// daftar ruang.
const galat = computed(() => [...new Set(Object.entries(isian.errors)
    .filter(([kunci]) => kunci === 'sesi' || kunci.startsWith('sesi.'))
    .map(([, pesan]) => pesan))])

function waktuDari(isi) {
    if (! isi || ! dipilih.value) {
        return null
    }

    const mulai = new Date(isi)

    if (Number.isNaN(mulai.getTime())) {
        return null
    }

    const selesai = new Date(mulai.getTime() + dipilih.value.durasi_menit * 60000)
    const jam = (tanggal) => tanggal.toTimeString().slice(0, 5)

    return {
        tanggal: mulai.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }),
        mulai: jam(mulai),
        selesai: jam(selesai),
    }
}

const sesiKosong = computed(() => kelompok.value.findIndex((satu) => satu.siswa.length === 0))

const waktuLengkap = computed(() => kelompok.value.every((satu) => satu.waktu))

// Bulatan nomor tiap langkah berganti centang begitu langkahnya lengkap.
const lengkap = computed(() => [
    Boolean(dipilih.value),
    Boolean(dipilih.value) && waktuLengkap.value && isian.siswa_id.length > 0 && sesiKosong.value === -1,
    isian.siswa_id.length > 0,
])

const siap = computed(() => lengkap.value.every(Boolean))

// Dipakai kartu Ringkasan dan bilah bawah selama tombolnya mati.
const alasan = computed(() => {
    if (! dipilih.value) {
        return 'Pilih paketnya dulu.'
    }

    if (isian.siswa_id.length === 0) {
        return 'Belum ada siswa yang dicentang.'
    }

    if (! waktuLengkap.value) {
        return 'Isi tanggal dan jam mulainya.'
    }

    return sesiKosong.value === -1 ? '' : 'Sesi ' + (sesiKosong.value + 1) + ' belum ada siswanya.'
})

function persenSesi(satu) {
    return isian.siswa_id.length ? Math.round(satu.siswa.length / isian.siswa_id.length * 100) : 0
}

function simpan() {
    isian
        .transform((data) => ({
            paket_id: data.paket_id,
            sesi: jadwal.value.map((satu) => ({ ruangan: satu.ruangan, jadwal_mulai: satu.jadwal_mulai, siswa_id: satu.siswa_id })),
        }))
        .post('/operator/sesi/jadwalkan', {
            // Server kembali ke halaman yang sama untuk mapel berikutnya, dan
            // useForm mempertahankan isian lama. Jadi formulirnya diisi ulang
            // dari isianAwal yang baru, dan susunan ruangnya diingat.
            onSuccess: () => {
                Object.assign(diingat.rumah, rumah.value)
                Object.assign(diingat.nama, namaRuang.value)

                for (const kelas of kelasPaket.value) {
                    if (batas.value[kelas.id] === undefined) {
                        delete diingat.batas[kelas.id]
                    } else {
                        diingat.batas[kelas.id] = batasBagian(kelas, batas.value[kelas.id])
                    }
                }

                isian.paket_id = null
                isian.siswa_id = []
                isian.jam = [props.isianAwal.mulai]
                sesiKelas.value = {}
                batas.value = {}
                rumah.value = {}
                namaRuang.value = {}
                gantiPaket.value = false
                cariSiswa.value = ''
                terbuka.value = new Set()
                aturNama.value = false
                aturBagi.value = false
                window.scrollTo(0, 0)
            },
        })
}
</script>

<template>
    <Utama judul="Jadwalkan ujian" lebar="max-w-4xl" samping-menempel>
        <template #aksi>
            <Link href="/operator/sesi" class="tombol tombol-sekunder tombol-kecil">Kembali ke jadwal</Link>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <Kosong v-else-if="paket.length === 0" judul="Belum ada paket yang terkunci" ikon="paket">
            <template #aksi>
                <Link href="/operator/paket" class="tombol tombol-utama">Buka paket ujian</Link>
            </template>
        </Kosong>

        <!-- Tombol Jadwalkan ada di kartu Ringkasan atau bilah bawah, di luar
             formulir, jadi formulirnya diberi id dan tombolnya menunjuk ke sini. -->
        <form v-else id="formulir-jadwal" class="space-y-6" @submit.prevent="simpan">
            <!-- Selesai lewat tombol Kembali ke jadwal di celah aksi. -->
            <!-- Jam yang sama untuk jenjang lain yang duduk berselang di ruang
                 yang sama, keputusan pemilik produk 28 November 2026. -->
            <div
                v-if="isianAwal.mulai"
                class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 rounded-xl border border-merek-200 bg-merek-50 px-4 py-3 text-base"
            >
                <p>Mapel berikutnya? Pilih paketnya.</p>
                <button
                    v-if="isianAwal.sebelumnya && isian.jam[0] !== isianAwal.sebelumnya"
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil"
                    @click="pakaiJamSebelumnya"
                >
                    Jam yang sama, {{ jamSaja(isianAwal.sebelumnya) }}
                </button>
            </div>

            <section class="kartu">
                <div class="flex items-start gap-3">
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-semibold"
                        :class="lengkap[0] ? 'bg-merek-700 text-white' : 'bg-merek-50 text-merek-800'"
                        aria-hidden="true"
                    >
                        <Ikon v-if="lengkap[0]" nama="centang" kelas="h-4 w-4" />
                        <template v-else>1</template>
                    </span>
                    <h2 class="min-w-0 grow text-lg font-semibold">Ujian</h2>
                    <button
                        v-if="dipilih"
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil -my-2 shrink-0"
                        :aria-expanded="gantiPaket"
                        @click="gantiPaket = ! gantiPaket"
                    >
                        {{ gantiPaket ? 'Tutup' : 'Ganti' }}
                    </button>
                </div>

                <p v-if="isian.errors.paket_id" class="mt-2 text-base text-red-700">{{ isian.errors.paket_id }}</p>

                <div
                    v-if="daftarTerbuka && (kelompokJenjang.length > 1 || paket.length > PAKET_TANPA_CARI)"
                    class="mt-4 space-y-3"
                >
                    <!-- Di HP sebaris sama lebar bertulisan X, XI, XII, pola
                         tombol jenjang Paket baru guru. Flex, bukan grid sama
                         lebar, karena Lainnya tidak muat seperempat baris di
                         320 piksel. -->
                    <div
                        v-if="kelompokJenjang.length > 1"
                        role="group"
                        aria-label="Jenjang"
                        class="flex flex-wrap gap-2"
                    >
                        <button
                            v-for="satu in kelompokJenjang"
                            :key="satu.kunci ?? 'lainnya'"
                            type="button"
                            class="tombol grow basis-0 px-2 sm:grow-0 sm:basis-auto sm:px-5"
                            :class="jenjangAktif.kunci === satu.kunci ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="jenjangAktif.kunci === satu.kunci"
                            @click="jenjang = satu.kunci"
                        >
                            <span v-if="satu.kunci === null">{{ satu.nama }}</span>
                            <span v-else><span class="sr-only sm:not-sr-only">Kelas </span>{{ satu.nama.replace('Kelas ', '') }}</span>
                        </button>
                    </div>

                    <input
                        v-if="paket.length > PAKET_TANPA_CARI"
                        v-model="cariPaket"
                        type="search"
                        class="isian"
                        placeholder="Cari mapel"
                        aria-label="Cari mapel"
                    >
                </div>

                <ul class="mt-4 space-y-2">
                    <li v-for="satu in paketTampil" :key="satu.id">
                        <label
                            class="flex cursor-pointer items-center gap-3 rounded-xl border-2 px-4 py-2.5"
                            :class="isian.paket_id === satu.id ? 'border-merek-700 bg-merek-50' : 'border-slate-200 hover:border-merek-200'"
                        >
                            <input
                                type="radio"
                                name="paket"
                                class="h-5 w-5 shrink-0 accent-merek-700"
                                :checked="isian.paket_id === satu.id"
                                @change="pilihPaket(satu.id)"
                            >
                            <!-- Di HP keterangan selalu di bawah judul supaya
                                 semua baris seragam. Mulai 640 piksel di
                                 kanannya, atau terlipat kalau tidak muat. -->
                            <span class="flex min-w-0 grow flex-wrap items-center gap-x-3 gap-y-1">
                                <span class="min-w-0 grow basis-full text-base font-semibold sm:basis-auto">{{ satu.judul }}</span>
                                <span v-if="satu.kelas.length" class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-600">
                                    <span class="whitespace-nowrap">
                                        {{ satu.durasi_menit }} menit ·
                                        <template v-if="satu.terjadwal && ! satu.penuh">{{ satu.terjadwal }} dari {{ satu.jumlah_siswa }} terjadwal</template>
                                        <template v-else>{{ satu.jumlah_siswa }} siswa</template>
                                    </span>
                                    <Lencana v-if="satu.penuh" warna="hijau" centang>Terjadwal</Lencana>
                                </span>
                                <span v-else class="text-sm text-slate-600">Guru belum memilih kelas tujuan</span>
                            </span>
                        </label>
                    </li>
                </ul>

                <p v-if="paketTampil.length === 0" class="mt-4 text-base text-slate-600">Tidak ada paket yang cocok.</p>
            </section>

            <section v-if="dipilih" class="kartu space-y-5">
                <div class="flex items-start gap-3">
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-semibold"
                        :class="lengkap[1] ? 'bg-merek-700 text-white' : 'bg-merek-50 text-merek-800'"
                        aria-hidden="true"
                    >
                        <Ikon v-if="lengkap[1]" nama="centang" kelas="h-4 w-4" />
                        <template v-else>2</template>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold">Waktu dan ruang</h2>
                        <!-- Terlipat di antara potongan, bukan di tengahnya. -->
                        <p v-if="kelompok[0].waktu" class="flex flex-wrap gap-x-1.5 text-base text-slate-600">
                            <span class="whitespace-nowrap">{{ kelompok[0].waktu.tanggal }}</span>
                            <span class="whitespace-nowrap">· {{ kelompok.length }} sesi</span>
                            <span v-if="banyakRuang" class="whitespace-nowrap">· {{ banyakRuang }} ruang</span>
                        </p>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div
                        v-for="(satu, urut) in kelompok"
                        :key="urut"
                        class="rounded-xl border border-slate-200 px-3 pt-1.5 pb-3"
                        :class="banyakSesi ? ['border-t-4', WARNA_SESI[urut].garis] : ''"
                    >
                        <div class="flex min-h-11 items-center justify-between gap-2">
                            <label :for="'jam-' + urut" class="text-base font-semibold">
                                {{ banyakSesi ? 'Sesi ' + (urut + 1) : 'Mulai' }}
                            </label>
                            <button
                                v-if="banyakSesi"
                                type="button"
                                class="-mr-1.5 flex size-11 items-center justify-center rounded-tombol text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                                :aria-label="'Hapus sesi ' + (urut + 1)"
                                :title="'Hapus sesi ' + (urut + 1)"
                                @click="hapusSesi(urut)"
                            >
                                <Ikon nama="tutup" kelas="h-5 w-5" />
                            </button>
                        </div>
                        <input
                            :id="'jam-' + urut"
                            :value="satu.jam"
                            type="datetime-local"
                            class="isian"
                            @input="ubahJam(urut, $event.target.value)"
                        >
                        <p class="mt-2 text-sm text-slate-600">
                            Selesai {{ satu.waktu ? satu.waktu.selesai : '--:--' }} · {{ dipilih.durasi_menit }} menit
                        </p>
                    </div>
                </div>

                <button
                    v-if="isian.jam.length < SESI_PALING_BANYAK"
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil"
                    :disabled="! kelompok.at(-1).waktu"
                    @click="tambahSesi"
                >
                    <Ikon nama="tambah" kelas="h-5 w-5" />
                    Tambah sesi
                </button>

                <p v-if="sesiKosong !== -1 && isian.siswa_id.length" class="text-base text-amber-800">
                    Sesi {{ sesiKosong + 1 }} belum ada siswanya. Pindahkan satu kelas ke sana, atau hapus sesinya.
                </p>

                <!-- Satu baris satu kelas, atau satu bagian kalau kelasnya
                     dibagi dua ruang lewat Bagi kelas. Bagian tidak pernah
                     dipotong lagi di antara dua ruang maupun dua sesi.
                     Memilih ruang lain di satu baris memindahkan baris itu ke
                     sana. -->
                <div v-if="bagianDiRuang.length" class="border-t border-slate-200 pt-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-base font-semibold">Pembagian kelas</h3>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-if="kelasBisaDibagi.length"
                                type="button"
                                class="tombol tombol-sekunder tombol-kecil"
                                @click="aturBagi = true"
                            >
                                Bagi kelas
                            </button>
                            <button v-if="ruangBisaDiganti.length" type="button" class="tombol tombol-sekunder tombol-kecil" @click="aturNama = true">
                                Ganti nama ruang
                            </button>
                        </div>
                    </div>

                    <ul class="daftar mt-3">
                        <li class="label-kecil hidden gap-3 bg-slate-50 px-4 py-2.5 md:grid" :class="kolomBaris" aria-hidden="true">
                            <span>Kelas</span>
                            <span>Ruang</span>
                            <span class="text-right">Siswa</span>
                            <span v-if="banyakSesi">Sesi</span>
                        </li>
                        <li
                            v-for="bagian in bagianDiRuang"
                            :key="bagian.id"
                            class="grid items-center gap-x-3 gap-y-2 px-4 py-3"
                            :class="kolomBaris"
                        >
                            <div class="min-w-0">
                                <p class="text-base font-semibold wrap-break-word">{{ bagian.label }}</p>
                                <p v-if="bagian.absen" class="text-sm text-slate-600">Absen {{ bagian.absen }}</p>
                            </div>
                            <p class="text-right text-base whitespace-nowrap text-slate-600 tabular-nums md:order-2">
                                {{ jumlahDipilih(bagian) }}<span class="md:hidden"> siswa</span>
                            </p>
                            <div class="col-span-2 flex min-w-0 items-center gap-3 md:order-1 md:col-span-1">
                                <label :for="'ruang-' + bagian.id" class="label-kecil w-12 shrink-0 md:sr-only">
                                    Ruang<span class="sr-only"> {{ bagian.label }}</span>
                                </label>
                                <select
                                    :id="'ruang-' + bagian.id"
                                    v-model="rumah[bagian.id]"
                                    class="isian min-w-0"
                                >
                                    <optgroup label="Ruang kelas ujian ini">
                                        <option v-for="pilihan in pilihanRuang" :key="pilihan.id" :value="pilihan.id">
                                            {{ pilihan.nama }}
                                        </option>
                                    </optgroup>
                                    <optgroup v-if="luarBaris[bagian.id].dijadwalkan.length" :label="'Sudah dijadwalkan pukul ' + jamSaja(jamBagian(bagian))">
                                        <option v-for="pilihan in luarBaris[bagian.id].dijadwalkan" :key="pilihan.id" :value="pilihan.id">
                                            {{ pilihan.nama }}
                                        </option>
                                    </optgroup>
                                    <optgroup v-if="luarBaris[bagian.id].kelas.length" label="Ruang kelas lain">
                                        <option v-for="pilihan in luarBaris[bagian.id].kelas" :key="pilihan.id" :value="pilihan.id">
                                            {{ pilihan.nama }}
                                        </option>
                                    </optgroup>
                                </select>
                            </div>
                            <div v-if="banyakSesi" class="col-span-2 flex min-w-0 items-center gap-3 md:order-3 md:col-span-1 md:gap-2">
                                <label :for="'sesi-kelas-' + bagian.id" class="label-kecil w-12 shrink-0 md:sr-only">
                                    Sesi<span class="sr-only"> {{ bagian.label }}</span>
                                </label>
                                <span
                                    class="size-2.5 shrink-0 rounded-full"
                                    :class="WARNA_SESI[sesiKelas[bagian.id] ?? 0].titik"
                                    aria-hidden="true"
                                />
                                <select
                                    :id="'sesi-kelas-' + bagian.id"
                                    v-model="sesiKelas[bagian.id]"
                                    class="isian min-w-0"
                                >
                                    <option v-for="(satu, urut) in kelompok" :key="urut" :value="urut">
                                        Sesi {{ urut + 1 }}<template v-if="satu.waktu"> · {{ satu.waktu.mulai }}</template>
                                    </option>
                                </select>
                            </div>
                            <!-- Ruang yang sudah dijadwalkan ujian lain di jam
                                 ini ditumpangi server, satu token dan satu
                                 pengawas. -->
                            <p v-if="gabungBaris[bagian.id]" class="col-span-full text-sm text-merek-800 md:order-4">
                                Bergabung dengan {{ gabungBaris[bagian.id] }}
                            </p>
                        </li>
                    </ul>
                </div>

                <p v-for="pesan in galat" :key="pesan" class="text-base text-red-700">{{ pesan }}</p>
            </section>

            <section v-if="dipilih" class="kartu">
                <div class="flex items-start gap-3">
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-semibold"
                        :class="lengkap[2] ? 'bg-merek-700 text-white' : 'bg-merek-50 text-merek-800'"
                        aria-hidden="true"
                    >
                        <Ikon v-if="lengkap[2]" nama="centang" kelas="h-4 w-4" />
                        <template v-else>3</template>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold">Peserta</h2>
                        <p class="text-base text-slate-600">{{ isian.siswa_id.length }} dari {{ siswaPaket.length }} siswa terpilih</p>
                    </div>
                </div>

                <Kosong v-if="siswaPaket.length === 0" judul="Kelas tujuannya belum ada siswanya" ikon="siswa">
                    Pilih paket lain, atau tempatkan pesertanya sendiri lewat halaman sesi.
                </Kosong>

                <template v-else>
                    <!-- Centang semua dan Kosongkan disembunyikan selama
                         mencari, supaya tidak ikut mengubah siswa yang tidak
                         terlihat. -->
                    <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                        <input
                            v-model="cariSiswa"
                            type="search"
                            class="isian sm:grow"
                            placeholder="Cari nama siswa"
                            aria-label="Cari nama siswa"
                        >
                        <div v-if="! cariSiswa.trim()" class="flex gap-2">
                            <button type="button" class="tombol tombol-sekunder tombol-kecil grow whitespace-nowrap sm:grow-0" @click="pilihSemua(true)">Centang semua</button>
                            <button type="button" class="tombol tombol-sekunder tombol-kecil grow whitespace-nowrap sm:grow-0" @click="pilihSemua(false)">Kosongkan</button>
                        </div>
                    </div>

                    <p v-if="kelasPeserta.length === 0" class="mt-3 text-base text-slate-600">Tidak ada siswa dengan nama itu.</p>

                    <!-- Kotak centang kelas tidak di dalam <summary>, karena
                         mengetuknya ikut membuka dan menutup daftarnya. -->
                    <ul v-else class="daftar mt-3">
                        <li v-for="baris in kelasPeserta" :key="baris.kelas.id">
                            <div class="flex items-stretch">
                                <label class="flex min-h-12 min-w-0 cursor-pointer items-center gap-3 py-2 pr-2 pl-4">
                                    <input
                                        type="checkbox"
                                        class="h-5 w-5 shrink-0 accent-merek-700"
                                        :checked="kelasPenuh(baris.kelas)"
                                        :indeterminate="kelasSebagian(baris.kelas)"
                                        @change="centangKelas(baris.kelas, $event)"
                                    >
                                    <span class="truncate text-base font-semibold">{{ baris.kelas.nama }}</span>
                                </label>
                                <button
                                    type="button"
                                    class="flex min-h-12 grow items-center justify-end gap-3 py-2 pr-4 pl-2 text-base text-slate-600 hover:bg-slate-50"
                                    :aria-expanded="dibuka(baris.kelas)"
                                    :aria-controls="'siswa-kelas-' + baris.kelas.id"
                                    @click="bukaTutup(baris.kelas)"
                                >
                                    <span class="sr-only">Siswa {{ baris.kelas.nama }},</span>
                                    <!-- Kelas yang dibagi menulis sesinya di judul tiap bagian. -->
                                    <span v-if="banyakSesi && ! baris.dibagi" class="hidden items-center gap-1.5 whitespace-nowrap sm:flex">
                                        <span
                                            class="size-2 rounded-full"
                                            :class="WARNA_SESI[sesiKelas[baris.kelas.id] ?? 0].titik"
                                            aria-hidden="true"
                                        />
                                        Sesi {{ (sesiKelas[baris.kelas.id] ?? 0) + 1 }}
                                    </span>
                                    <span class="tabular-nums">{{ jumlahDipilih(baris.kelas) }}/{{ baris.kelas.siswa.length }}</span>
                                    <Ikon
                                        nama="panah"
                                        :kelas="'h-5 w-5 shrink-0 text-slate-500 transition-transform motion-reduce:transition-none' + (dibuka(baris.kelas) ? ' rotate-90' : '')"
                                    />
                                </button>
                            </div>

                            <ul
                                v-show="dibuka(baris.kelas)"
                                :id="'siswa-kelas-' + baris.kelas.id"
                                class="divide-y divide-slate-100 border-t border-slate-100"
                            >
                                <template v-for="bagian in baris.bagian" :key="bagian.id">
                                    <li
                                        v-if="baris.dibagi && bagian.siswa.length"
                                        class="flex flex-wrap items-center gap-x-1.5 bg-slate-50 py-2 pr-4 pl-12 text-sm text-slate-700"
                                    >
                                        <span
                                            v-if="banyakSesi"
                                            class="size-2 shrink-0 rounded-full"
                                            :class="WARNA_SESI[sesiKelas[bagian.id] ?? 0].titik"
                                            aria-hidden="true"
                                        />
                                        <span class="font-semibold whitespace-nowrap">Absen {{ bagian.absen }}</span>
                                        <span v-if="ruangBagian[bagian.id]" class="whitespace-nowrap">· {{ ruangBagian[bagian.id] }}</span>
                                        <span v-if="banyakSesi" class="whitespace-nowrap">· Sesi {{ (sesiKelas[bagian.id] ?? 0) + 1 }}</span>
                                    </li>
                                    <li v-for="satu in bagian.siswa" :key="satu.id">
                                        <label class="flex min-h-11 cursor-pointer items-center gap-3 py-2 pr-4 pl-12">
                                            <input
                                                type="checkbox"
                                                class="h-5 w-5 shrink-0 accent-merek-700"
                                                :checked="terpilih.has(satu.id)"
                                                @change="alih(satu.id)"
                                            >
                                            <span v-if="baris.dibagi" class="w-6 shrink-0 text-base text-slate-500 tabular-nums">{{ satu.urut }}</span>
                                            <span class="min-w-0 grow text-base">{{ satu.nama }}</span>
                                            <span v-if="sudah.has(satu.id)" class="pil shrink-0 bg-amber-50 px-2 py-0.5 text-sm text-amber-900">Sudah dijadwalkan</span>
                                        </label>
                                    </li>
                                </template>
                            </ul>
                        </li>
                    </ul>
                </template>
            </section>
        </form>

        <!-- Di luar formulir, supaya Enter di isian nama ruang tidak
             mengirim jadwal. -->
        <KartuPopup v-if="aturNama" @tutup="aturNama = false">
            <template #judul>
                <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">Nama ruang</h2>
            </template>

            <ul class="mt-4 space-y-4">
                <li v-for="satu in ruangBisaDiganti" :key="satu.id">
                    <label :for="'nama-ruang-' + satu.id" class="label-kecil">
                        {{ satu.kelas.map(labelBagian).join(', ') }} · {{ satu.jumlah }} siswa
                    </label>
                    <input
                        :id="'nama-ruang-' + satu.id"
                        v-model="namaRuang[satu.id]"
                        type="text"
                        maxlength="50"
                        list="daftar-ruangan"
                        class="isian mt-1"
                        :placeholder="satu.bawaan"
                        @keydown.enter.prevent="aturNama = false"
                    >
                </li>
            </ul>
            <datalist id="daftar-ruangan">
                <option v-for="nama in ruangan" :key="nama" :value="nama" />
            </datalist>

            <template #tombol>
                <button type="button" class="tombol tombol-utama" @click="aturNama = false">Selesai</button>
            </template>
        </KartuPopup>

        <!-- Kelas besar dibagi ke dua ruang menurut absen, keputusan pemilik
             produk 27 November 2026. Absen dihitung dari seisi kelas, jadi
             jumlahnya bukan jumlah siswa paket ini. -->
        <KartuPopup v-if="aturBagi" @tutup="aturBagi = false">
            <template #judul>
                <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">Bagi kelas ke dua ruang</h2>
            </template>

            <ul class="mt-2 divide-y divide-slate-100">
                <li v-for="kelas in kelasBisaDibagi" :key="kelas.id" class="py-3">
                    <label class="flex min-h-11 cursor-pointer items-center gap-3">
                        <span class="min-w-0 grow">
                            <span class="block text-base font-semibold wrap-break-word">{{ kelas.nama }}</span>
                            <span class="block text-sm text-slate-600">{{ kelas.jumlah }} siswa</span>
                        </span>
                        <span class="shrink-0 text-base">Dua ruang</span>
                        <input
                            type="checkbox"
                            role="switch"
                            class="sakelar"
                            :checked="batas[kelas.id] !== undefined"
                            @change="alihBagi(kelas, $event.target.checked)"
                        >
                    </label>

                    <div v-if="batas[kelas.id] !== undefined" class="mt-2 space-y-1">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <label :for="'batas-' + kelas.id" class="text-base">Ruang pertama absen 1 sampai</label>
                            <input
                                :id="'batas-' + kelas.id"
                                :value="batas[kelas.id]"
                                type="text"
                                inputmode="numeric"
                                maxlength="3"
                                class="isian w-20"
                                @input="ubahBatas(kelas, $event)"
                                @blur="rapikanBatas(kelas)"
                                @keydown.enter.prevent="rapikanBatas(kelas)"
                            >
                        </div>
                        <p class="text-base text-slate-600">
                            Ruang kedua absen {{ batasBagian(kelas, batas[kelas.id]) + 1 }} sampai {{ kelas.jumlah }}
                        </p>
                    </div>
                </li>
            </ul>

            <template #tombol>
                <button type="button" class="tombol tombol-utama" @click="aturBagi = false">Selesai</button>
            </template>
        </KartuPopup>

        <!-- Hanya satu dari Ringkasan dan bilah bawah yang digambar, supaya
             tombol Jadwalkan tidak muncul dua kali. -->
        <template v-if="tahunAjaran && paket.length && layarXl" #samping>
            <section class="kartu">
                <h2 class="text-lg font-semibold">Ringkasan</h2>

                <template v-if="dipilih">
                    <p class="mt-2 flex items-start gap-2 text-base text-slate-600">
                        <Ikon nama="sesi" kelas="mt-0.5 h-5 w-5 shrink-0" />
                        <span v-if="kelompok[0].waktu">
                            {{ kelompok[0].waktu.tanggal }}<template v-if="! banyakSesi">, {{ kelompok[0].waktu.mulai }} - {{ kelompok[0].waktu.selesai }}</template>
                        </span>
                        <span v-else>Tanggal belum diisi</span>
                    </p>

                    <dl class="mt-4 grid grid-cols-3 gap-2">
                        <div class="flex flex-col-reverse rounded-xl bg-slate-50 px-3 py-2">
                            <dt class="text-sm text-slate-600">siswa</dt>
                            <dd class="angka-besar">{{ isian.siswa_id.length }}</dd>
                        </div>
                        <div class="flex flex-col-reverse rounded-xl bg-slate-50 px-3 py-2">
                            <dt class="text-sm text-slate-600">ruang</dt>
                            <dd class="angka-besar">{{ banyakRuang }}</dd>
                        </div>
                        <div class="flex flex-col-reverse rounded-xl bg-slate-50 px-3 py-2">
                            <dt class="text-sm text-slate-600">sesi</dt>
                            <dd class="angka-besar">{{ kelompok.length }}</dd>
                        </div>
                    </dl>

                    <ul v-if="banyakSesi" class="mt-4 space-y-3">
                        <li v-for="(satu, urut) in kelompok" :key="urut">
                            <div class="flex items-center gap-2 text-sm">
                                <span class="size-2 shrink-0 rounded-full" :class="WARNA_SESI[urut].titik" aria-hidden="true" />
                                <span class="font-semibold whitespace-nowrap">Sesi {{ urut + 1 }}</span>
                                <span v-if="satu.waktu" class="min-w-0 text-slate-600">{{ satu.waktu.mulai }} - {{ satu.waktu.selesai }}</span>
                                <span class="ml-auto font-semibold tabular-nums">{{ satu.siswa.length }}</span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full" :class="WARNA_SESI[urut].titik" :style="{ width: persenSesi(satu) + '%' }" />
                            </div>
                        </li>
                    </ul>
                </template>

                <button
                    type="submit"
                    form="formulir-jadwal"
                    class="tombol tombol-utama mt-5 w-full"
                    :disabled="! siap || isian.processing"
                >
                    Jadwalkan ujian
                </button>
                <p v-if="alasan" class="mt-2 text-sm text-slate-600">{{ alasan }}</p>
            </section>
        </template>

        <template v-if="tahunAjaran && paket.length && ! layarXl" #kaki>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-base text-slate-600">
                    <template v-if="siap">
                        {{ isian.siswa_id.length }} siswa di {{ banyakRuang > 1 ? banyakRuang + ' ruang' : jadwal[0].ruangan }}<template v-if="banyakSesi"> dalam {{ kelompok.length }} sesi ({{ kelompok.map((satu) => satu.siswa.length).join(' dan ') }} siswa)</template>,
                        {{ kelompok[0].waktu.tanggal }}
                        <template v-if="banyakSesi">{{ kelompok.map((satu) => satu.waktu.mulai).join(', ') }}</template>
                        <template v-else>{{ kelompok[0].waktu.mulai }} - {{ kelompok[0].waktu.selesai }}</template>
                    </template>
                    <template v-else>{{ alasan }}</template>
                </p>

                <button
                    type="submit"
                    form="formulir-jadwal"
                    class="tombol tombol-utama"
                    :disabled="! siap || isian.processing"
                >
                    Jadwalkan
                </button>
            </div>
        </template>
    </Utama>
</template>
