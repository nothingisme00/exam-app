<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import KartuPopup from '../../Komponen/KartuPopup.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import DaftarRuang from '../../Komponen/DaftarRuang.vue'
import Utama from '../../Layouts/Utama.vue'
import { cocokCari } from '../../hadir.js'
import {
    bagianKelas,
    bagiKelas,
    batasBagian,
    jamBerikutnya,
    kelompokPaket,
    papanSesi,
    riwayatBaru,
    susunanDiJam,
    susunanTerakhir,
    susunJadwal,
} from '../../jadwal.js'
import { layarXl } from '../../layar.js'

// Jalur pendek menjadwalkan ujian: pilih paket, tulis kapan, lalu siswanya
// sudah tercentang dari kelas tujuan pilihan gurunya. Jam selesai dihitung
// dari durasi paket, jadi tidak ditanyakan.
//
// Tiap kelas mulanya ujian di ruangnya sendiri, karena siswa kebanyakan ujian
// di kelasnya (21 November 2026). Menggabung kelas cukup menyeret kartunya ke
// kotak ruang lain di papan Pembagian ruang (28 November 2026), dan nama ruang
// bisa diganti, misalnya Lab Komputer. Siswanya boleh dibagi ke beberapa sesi
// per kelas utuh sejak 16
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
// 2026, keputusan pemilik produk. Papan juga menawarkan ruang yang sudah
// dijadwalkan ujian lain di jam itu dan ruang kelas lain, dan server
// menumpang jadwal yang nama ruang dan jam mulainya sama.
const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    // Terisi sesudah Jadwalkan: jam mapel berikutnya, dan jam tadi untuk
    // jenjang lain di jam yang sama.
    isianAwal: { type: Object, default: () => ({ mulai: '', sebelumnya: '' }) },
    paket: { type: Array, required: true },
    // Paket yang langsung terpilih, dari ?paket= di alamat.
    paketAwal: { type: Number, default: null },
    ruangan: { type: Array, required: true },
    // Jadwal yang bisa ditumpangi, { ruangan, mulai, siswa, mapel }.
    jadwalAda: { type: Array, default: () => [] },
    // Semua kelas tahun ajaran aktif, { id, nama, tingkat }.
    kelasLain: { type: Array, default: () => [] },
    // Ruang terakhir tiap siswa di UTS atau UAS semester ini, { siswa_id: ruangan }.
    ruangTerakhir: { type: Object, default: () => ({}) },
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
// diganti. Keduanya dan batas di atas diambil dari jadwal terakhir tiap kelas
// lewat susunanTerakhir sejak 28 November 2026, jadi tetap teringat sesudah
// halaman dimuat ulang dan di perangkat lain. Dulu hanya selama halaman ini
// terbuka.
const rumah = ref({})
const namaRuang = ref({})

const gantiPaket = ref(false)
const cariPaket = ref('')
const cariSiswa = ref('')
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
const belumPenuh = (kelompok) => kelompok.paket.some((butir) => ! butir.penuh)
const jenjang = ref((kelompokJenjang.value.find(belumPenuh) ?? kelompokJenjang.value[0])?.kunci ?? null)
const jenjangAktif = computed(() => kelompokJenjang.value.find((satu) => satu.kunci === jenjang.value) ?? kelompokJenjang.value[0])
const daftarTerbuka = computed(() => ! dipilih.value || gantiPaket.value)

// Umum, Jurusan, Agama di dalam jenjang, pilihan pemilik produk 28 November
// 2026. Mulanya kategori pertama yang masih punya paket belum terjadwal.
function kategoriAwal(kelompok) {
    return ((kelompok?.kategori ?? []).find(belumPenuh) ?? kelompok?.kategori[0])?.kunci ?? null
}

const kategori = ref(kategoriAwal(jenjangAktif.value))
const kategoriAktif = computed(() => {
    const daftar = jenjangAktif.value?.kategori ?? []

    return daftar.find((satu) => satu.kunci === kategori.value) ?? daftar[0]
})

function pilihJenjang(kunci) {
    jenjang.value = kunci
    kategori.value = kategoriAwal(jenjangAktif.value)
}

// Sesudah memilih, daftar paket dilipat jadi satu baris paket terpilih. Judulnya
// nama paket lengkap, karena tombol jenjangnya ikut tersembunyi.
const paketTampil = computed(() => {
    if (! daftarTerbuka.value) {
        const satu = kelompokJenjang.value.flatMap((kelompok) => kelompok.paket).find((butir) => butir.id === dipilih.value.id)

        return [{ ...satu, judul: satu.nama }]
    }

    // Selama mencari, seluruh jenjang tanpa saring kategori, supaya mapel yang
    // dicari tidak tersembunyi di kategori lain.
    const kata = cariPaket.value.trim().toLowerCase()

    return kata === ''
        ? kategoriAktif.value?.paket ?? []
        : (jenjangAktif.value?.paket ?? []).filter((satu) => (satu.nama + ' ' + satu.judul).toLowerCase().includes(kata))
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
    kategori.value = jenjangAktif.value?.paket.find((satu) => satu.id === id)?.kategori ?? null
    isian.siswa_id = siswaPaket.value.filter((satu) => ! sudah.value.has(satu.id)).map((satu) => satu.id)
    isian.jam = [isian.jam[0]]
    pakaiSusunanAwal()
    gantiPaket.value = false
    cariPaket.value = ''
    cariSiswa.value = ''
    terbuka.value = new Set()
    mulaiBaru()
    bagiUlang()
}

// Kelas yang dibagi dua ruang di jadwal terakhirnya tetap dibagi, lalu tiap
// bagian kembali ke ruang terakhirnya. Kelas yang di jam ini sudah ditempatkan
// operator untuk ujian lain, misalnya siswa Kristen yang teman sekelasnya
// ujian Agama Islam, ikut ruang kelasnya itu (1 Desember 2026). Yang kedua
// hanya kalau jamnya satu dan sudah terisi.
function pakaiSusunanAwal() {
    const susunan = susunanTerakhir(kelasPaket.value, props.ruangTerakhir)
    const diJam = isian.jam.length === 1 && isian.jam[0]
        ? susunanDiJam(kelasPaket.value, props.jadwalAda, isian.jam[0])
        : { rumah: {}, batas: {} }

    for (const kelas of kelasPaket.value) {
        if (diJam.rumah[kelas.id]) {
            delete susunan.rumah[kelas.id]
            delete susunan.rumah[kelas.id + ':2']
            delete susunan.batas[kelas.id]
        }
    }

    const semuaBatas = { ...susunan.batas, ...diJam.batas }

    batas.value = Object.fromEntries(kelasPaket.value
        .map((kelas) => [kelas.id, batasBagian(kelas, semuaBatas[kelas.id])])
        .filter(([, akhir]) => akhir !== null))
    rumah.value = { ...susunan.rumah, ...diJam.rumah }
    namaRuang.value = susunan.nama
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

    // Jam lain bisa berarti ruang kelas lain di jam itu. Pindahan operator
    // tidak pernah ditimpa, jadi hanya selama Urungkan masih mati.
    if (isian.jam.length === 1 && ! bisa.value.urungkan) {
        pakaiSusunanAwal()
        bagiUlang()
    }
}

function tambahSesi() {
    isian.jam.push(jamBerikutnya(isian.jam.at(-1), dipilih.value.durasi_menit))
    mulaiBaru()
    bagiUlang()
}

function hapusSesi(urut) {
    isian.jam.splice(urut, 1)
    mulaiBaru()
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

// Pembagian ruang berupa daftar ruang seperti papan pengumuman, satu per sesi.
// Kelas diketuk lalu dipindahkan lewat satu lembar, tanpa diseret, keputusan
// pemilik produk 29 November 2026. Bagian yang semua siswanya dilepas tidak
// tampil, tetapi ruangnya tetap bisa dipilih di lembar Pindahkan.
const bagianPapan = computed(() => bagianPaket.value.map((bagian) => ({
    id: bagian.id,
    nama: bagian.nama,
    label: bagian.label,
    absen: bagian.absen,
    jumlah: jumlahDipilih(bagian),
})))

const adaDiRuang = computed(() => bagianPapan.value.some((bagian) => bagian.jumlah > 0))

const kelasDiLuarPaket = computed(() => {
    const milik = new Set((dipilih.value?.kelas ?? []).map((kelas) => kelas.id))

    return props.kelasLain.filter((kelas) => ! milik.has(kelas.id))
})

const papan = computed(() => isian.jam.map((jam, sesi) => papanSesi({
    bagian: bagianPapan.value,
    rumah: rumah.value,
    nama: namaRuang.value,
    sesiKelas: sesiKelas.value,
    sesi,
    ada: props.jadwalAda,
    jam,
    kelasLain: kelasDiLuarPaket.value,
})))

// Nama ruang tiap bagian, dari daftar sesinya sendiri. Dibaca susunJadwal dan
// judul bagian di langkah Peserta.
const ruangBagian = computed(() => Object.fromEntries(papan.value.flatMap((satu) => satu.terisi.flatMap((ruang) => ruang.kelas.map((id) => [id, ruang.nama])))))

// Kata Sesi tidak dipakai di layar sejak 29 November 2026, jamnya saja,
// keputusan pemilik produk. Di kode tetap bernama sesi.
function labelJam(urut) {
    const mulai = kelompok.value[urut]?.waktu?.mulai

    return mulai ? 'Pukul ' + mulai : 'Jam belum diisi'
}

const sesiPapan = computed(() => kelompok.value.map((satu, urut) => ({
    judul: labelJam(urut),
    titik: WARNA_SESI[urut].titik,
})))

const belumDapatRuang = computed(() => papan.value.flatMap((satu) => satu.belum))

// ---- Urungkan dan Ulangi, keputusan pemilik produk 28 November 2026 ----
// Yang disimpan hanya susunan ruang. Jam dan centang siswa tidak ikut.

const riwayat = riwayatBaru()
const bisa = ref({ urungkan: false, ulangi: false })

// Disalin lewat JSON, karena structuredClone menolak objek reaktif Vue.
function keadaanRuang() {
    return JSON.parse(JSON.stringify({
        rumah: rumah.value,
        sesiKelas: sesiKelas.value,
        namaRuang: namaRuang.value,
        batas: batas.value,
    }))
}

function perbaruiRiwayat() {
    bisa.value = { urungkan: riwayat.bisaUrungkan, ulangi: riwayat.bisaUlangi }
}

function catat() {
    riwayat.simpan(keadaanRuang())
    perbaruiRiwayat()
}

function pakai(keadaan) {
    if (keadaan) {
        rumah.value = keadaan.rumah
        sesiKelas.value = keadaan.sesiKelas
        namaRuang.value = keadaan.namaRuang
        batas.value = keadaan.batas
    }

    perbaruiRiwayat()
}

function urungkan() {
    pakai(riwayat.urungkan(keadaanRuang()))
}

function ulangi() {
    pakai(riwayat.ulangi(keadaanRuang()))
}

// Susunan ruang mulai dari awal lagi: paket atau jumlah sesi berganti, dan
// sesudah Jadwalkan.
function mulaiBaru() {
    riwayat.kosongkan()
    perbaruiRiwayat()
}

// Ctrl+Z dan Ctrl+Y (atau Ctrl+Shift+Z), kecuali selagi mengetik.
function pintasan(peristiwa) {
    const sasaran = peristiwa.target

    if (! (peristiwa.ctrlKey || peristiwa.metaKey) || ! dipilih.value
        || sasaran.closest?.('input, textarea, select, [contenteditable]')) {
        return
    }

    const huruf = peristiwa.key.toLowerCase()

    if (huruf === 'z' && ! peristiwa.shiftKey) {
        peristiwa.preventDefault()
        urungkan()
    } else if (huruf === 'y' || (huruf === 'z' && peristiwa.shiftKey)) {
        peristiwa.preventDefault()
        ulangi()
    }
}

onMounted(() => window.addEventListener('keydown', pintasan))
onBeforeUnmount(() => window.removeEventListener('keydown', pintasan))

// ---- Perubahan dari daftar ruang, semuanya tercatat di riwayat ----

function masukkan(ids, ruang, sesi) {
    catat()

    for (const id of ids) {
        rumah.value[id] = ruang
        sesiKelas.value[id] = sesi
    }
}

function keluarkan(ids) {
    catat()

    for (const id of ids) {
        rumah.value[id] = null
    }
}

function gantiNama(id, nama) {
    if ((namaRuang.value[id] ?? '') === nama) {
        return
    }

    catat()
    namaRuang.value[id] = nama
}

function ubahBagi(kelas, nyala) {
    catat()
    alihBagi(kelas, nyala)
}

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

// Kelas yang belum dapat ruang tidak dihitung sebagai ruang.
const banyakRuang = computed(() => new Set(jadwal.value.map((satu) => satu.ruangan).filter(Boolean)).size)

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
    Boolean(dipilih.value) && waktuLengkap.value && isian.siswa_id.length > 0 && sesiKosong.value === -1 && ! belumDapatRuang.value.length,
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

    if (belumDapatRuang.value.length) {
        return belumDapatRuang.value.map((satu) => satu.label).join(', ') + ' belum dapat ruang.'
    }

    return sesiKosong.value === -1 ? '' : labelJam(sesiKosong.value) + ' belum ada siswanya.'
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
            // dari isianAwal yang baru. Susunan ruangnya ikut ruangTerakhir
            // yang baru dikirim server.
            onSuccess: () => {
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
                mulaiBaru()
                aturBagi.value = false
                window.scrollTo(0, 0)
            },
        })
}

// Dari tombol Jadwalkan di Periksa paket dan beranda, 3 Desember 2026: paketnya
// langsung terpilih beserta jenjang dan kategorinya.
if (props.paketAwal) {
    pilihPaket(props.paketAwal)
}
</script>

<template>
    <Utama atas-judul="Manajemen ujian · Jadwal ujian" judul="Jadwalkan ujian" lebar="max-w-4xl" samping-menempel>
        <template #aksi>
            <Link href="/operator/sesi" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali ke jadwal
            </Link>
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
                    v-if="daftarTerbuka && (kelompokJenjang.length > 1 || (jenjangAktif?.kategori.length ?? 0) > 1 || paket.length > PAKET_TANPA_CARI)"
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
                            @click="pilihJenjang(satu.kunci)"
                        >
                            <span v-if="satu.kunci === null">{{ satu.nama }}</span>
                            <span v-else><span class="sr-only sm:not-sr-only">Kelas </span>{{ satu.nama.replace('Kelas ', '') }}</span>
                        </button>
                    </div>

                    <div
                        v-if="jenjangAktif.kategori.length > 1 && cariPaket.trim() === ''"
                        role="group"
                        aria-label="Kelompok mapel"
                        class="flex flex-wrap gap-2"
                    >
                        <button
                            v-for="satu in jenjangAktif.kategori"
                            :key="satu.kunci"
                            type="button"
                            class="tombol tombol-kecil grow basis-0 px-2 sm:grow-0 sm:basis-auto sm:px-4"
                            :class="kategoriAktif.kunci === satu.kunci ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="kategoriAktif.kunci === satu.kunci"
                            @click="kategori = satu.kunci"
                        >
                            {{ satu.nama }}
                            <span class="text-sm font-normal opacity-80">{{ satu.paket.length }}</span>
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
                            <span v-if="banyakSesi" class="whitespace-nowrap">· {{ kelompok.length }} jam mulai</span>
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
                                {{ banyakSesi ? labelJam(urut) : 'Mulai' }}
                            </label>
                            <button
                                v-if="banyakSesi"
                                type="button"
                                class="-mr-1.5 flex size-11 items-center justify-center rounded-tombol text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                                :aria-label="'Hapus ' + labelJam(urut).toLowerCase()"
                                :title="'Hapus ' + labelJam(urut).toLowerCase()"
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
                    Tambah jam
                </button>

                <p v-if="sesiKosong !== -1 && isian.siswa_id.length" class="text-base text-amber-800">
                    {{ labelJam(sesiKosong) }} belum ada siswanya. Pindahkan satu kelas ke sana, atau hapus jam itu.
                </p>

                <!-- Daftar ruang seperti papan pengumuman. Satu pil satu
                     kelas, atau satu bagian kalau kelasnya dibagi dua ruang
                     lewat Bagi kelas. Pil diketuk lalu dipindahkan lewat
                     lembar, keputusan pemilik produk 29 November 2026. -->
                <div v-if="adaDiRuang" class="border-t border-slate-200 pt-5">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <h3 class="mr-auto text-base font-semibold">Pembagian ruang</h3>
                        <button
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil px-3"
                            :disabled="! bisa.urungkan"
                            title="Urungkan (Ctrl+Z)"
                            @click="urungkan"
                        >
                            <Ikon nama="ulang" kelas="h-5 w-5" />
                            Urungkan
                        </button>
                        <button
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil px-3"
                            :disabled="! bisa.ulangi"
                            title="Ulangi (Ctrl+Y)"
                            @click="ulangi"
                        >
                            <Ikon nama="ulang" kelas="h-5 w-5 -scale-x-100" />
                            Ulangi
                        </button>
                        <button
                            v-if="kelasBisaDibagi.length"
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil"
                            @click="aturBagi = true"
                        >
                            Bagi kelas
                        </button>
                    </div>

                    <DaftarRuang
                        :papan="papan"
                        :sesi="sesiPapan"
                        :ruangan="ruangan"
                        @masukkan="masukkan"
                        @keluarkan="keluarkan"
                        @ganti-nama="gantiNama"
                    />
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
                    Pilih paket lain, atau tempatkan pesertanya sendiri lewat Jadwal susulan.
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
                                        {{ labelJam(sesiKelas[baris.kelas.id] ?? 0) }}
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
                                        <span v-if="banyakSesi" class="whitespace-nowrap">· {{ labelJam(sesiKelas[bagian.id] ?? 0) }}</span>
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
                            @change="ubahBagi(kelas, $event.target.checked)"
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
                            <dt class="text-sm text-slate-600">jam mulai</dt>
                            <dd class="angka-besar">{{ kelompok.length }}</dd>
                        </div>
                    </dl>

                    <ul v-if="banyakSesi" class="mt-4 space-y-3">
                        <li v-for="(satu, urut) in kelompok" :key="urut">
                            <div class="flex items-center gap-2 text-sm">
                                <span class="size-2 shrink-0 rounded-full" :class="WARNA_SESI[urut].titik" aria-hidden="true" />
                                <span class="font-semibold whitespace-nowrap">{{ satu.waktu ? satu.waktu.mulai + ' - ' + satu.waktu.selesai : 'Jam belum diisi' }}</span>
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
