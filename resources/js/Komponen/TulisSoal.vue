<script setup>
import { useForm } from '@inertiajs/vue3'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, useTemplateRef, watch } from 'vue'
import { kecilkanGambar } from '../gambar.js'
import { bacaDraf, dariDataUrl, keDataUrl, simpanDraf } from '../soal/draf.js'
import { gantiJenis, hapusPilihan, kunciTerpilih, lembarDariSoal, lembarKosong, PALING_SEDIKIT, pilihanTerisi, tahanPosisi, tandaiKunci, yangKurang } from '../soal/lembar.js'
import { contohPgk } from '../soal/pgk.js'
import { datar } from '../soal/rumus.js'
import { tipeBoleh } from '../soal/tipe.js'
import { bisaDitulis, pecahSoal, sisipkan, teksTempelan, tempelTeks } from '../soal/tempel.js'
import { layarSm } from '../layar.js'
import { tanya } from '../tanya.js'
import Ikon from './Ikon.vue'
import PapanRumus from './PapanRumus.vue'
import PratinjauSiswa from './PratinjauSiswa.vue'

const props = defineProps({
    paketId: { type: Number, required: true },
    nomorBerikut: { type: Number, required: true },
    acakPilihan: { type: Boolean, default: false },
    durasi: { type: Number, default: null },
    cerita: { type: Array, default: () => [] },
    target: { type: Number, default: null },
    // Target soal tercapai. Formulir soal baru diganti kartu, soal lama tetap
    // bisa diubah.
    penuh: { type: Boolean, default: false },
    // Soal tersimpan yang dipilih dari papan nomor atau daftar soal, lengkap
    // dengan nomornya. Selama terisi, formulir berisi soal itu untuk diubah.
    sunting: { type: Object, default: null },
    // Tipe soal yang dicentang operator. Kosong berarti semua boleh.
    jenisBoleh: { type: Array, default: null },
})

const emit = defineEmits(['selesai', 'batal'])

// Huruf mengikuti kebiasaan naskah ujian, dan jumlahnya dibatasi lima supaya
// tetap sama dengan template Excel. Dua jalur input harus menghasilkan soal
// yang bentuknya sama persis.
const HURUF = ['A', 'B', 'C', 'D', 'E']
const PALING_BANYAK = 5

const JENIS = { pg: 'Pilihan ganda', pgk: 'PG kompleks', kategori: 'PG kategori', esai: 'Esai' }

// PG kategori selalu Benar lalu Salah, ditulis server sendiri. Lembar hanya
// menyimpan kuncinya.
const PILIHAN_KATEGORI = ['Benar', 'Salah']

// Draf perangkat dan lembar baru yang bertipe terlarang jatuh ke tipe boleh
// pertama. Soal lama tetap tipenya, supaya soal hasil Salin ke jenjang lain
// bisa dibuka dan dibuang.
function jenisAwal(jenis = 'pg') {
    const boleh = tipeBoleh(props.jenisBoleh)

    return boleh.includes(jenis) ? jenis : boleh[0]
}

// Soal yang belum tersimpan dari kunjungan sebelumnya, misalnya Chrome HP
// tertutup sendiri saat jaringan mati. Dibaca di setup, bukan onMounted,
// supaya formulirnya tidak sempat tampil kosong lalu terisi sendiri.
const draf = bacaDraf(props.paketId)
const dikembalikan = ref(Boolean(draf))

function isiDariDraf() {
    // hapus_gambar hanya dipakai saat mengubah soal lama, tetapi wajib ada
    // sejak awal karena useForm hanya mengirim kunci yang ada di isian awal.
    const kosong = { ...lembarKosong(jenisAwal(draf?.jenis)), hapus_gambar: false }

    try {
        const pilihan = draf?.pilihan ?? kosong.pilihan

        return ! draf ? kosong : {
            ...kosong,
            teks: draf.teks ?? '',
            pilihan,
            kunci: draf.kunci ?? kosong.kunci,
            tetap: draf.tetap ?? [],
            gambar: draf.gambar ? dariDataUrl(draf.gambar) : null,
            gambar_pilihan_baru: pilihan.map((teks, nomor) => (draf.gambar_pilihan?.[nomor] ? dariDataUrl(draf.gambar_pilihan[nomor]) : null)),
            gambar_pilihan_lama: pilihan.map(() => null),
        }
    } catch {
        return kosong
    }
}

const isian = useForm(isiDariDraf())

// Pratinjau gambar tiap pilihan, sejajar dengan pilihan. Data URL untuk
// gambar baru supaya ikut tersimpan di draf, alamat server untuk gambar lama.
// Tidak di dalam isian, karena isian ikut terkirim utuh.
const pratinjauPilihan = ref(isian.pilihan.map((teks, nomor) => (isian.gambar_pilihan_baru[nomor] ? draf.gambar_pilihan[nomor] : null)))
// Data URL, bukan alamat blob, supaya gambar yang sama bisa ikut tersimpan
// di draf dan langsung tampil lagi sesudah halamannya dibuka ulang.
const gambarBaru = ref(isian.gambar ? draf.gambar : null)
const menyiapkanGambar = ref(false)

// Soal selanjutnya yang ditekan saat jaringan mati. Isiannya tetap di layar
// dan di draf, tinggal ditekan lagi begitu jaringan kembali.
const terputus = ref(false)

// Formulir ini hanya menulis soal lepas sejak 16 Oktober 2026. Soal
// dihubungkan ke cerita sesudah tersimpan, dari kartu Buat soal cerita di
// daftar soal. Cerita hanya tampil di sini untuk soal lama yang diubah.
const ceritaAktif = computed(() => props.cerita.find((satu) => satu.id === props.sunting?.stimulus_id) ?? null)

// Isian dan draf soal baru tidak disentuh selama kartu tampil, supaya
// kembali utuh begitu satu soal dikeluarkan.
const tanpaFormulir = computed(() => props.penuh && ! props.sunting)

const jenisTampil = computed(() => Object.fromEntries(Object.entries(JENIS).filter(
    ([kunci]) => tipeBoleh(props.jenisBoleh).includes(kunci) || kunci === isian.jenis,
)))

const kategori = computed(() => isian.jenis === 'kategori')
const berpilihan = computed(() => isian.jenis !== 'esai' && ! kategori.value)
const ganda = computed(() => isian.jenis === 'pgk')

// Contoh Cara menilai dari kunci soal ini sendiri, permintaan pemilik produk
// 13 Desember 2026. Pilihan kosong dibuang saat disimpan, jadi hurufnya
// dihitung dari pilihan yang terisi saja, sama dengan yang dilihat siswa.
const contohNilai = computed(() => {
    const terisi = isian.pilihan.map((_, nomor) => nomor).filter((nomor) => pilihanTerisi(isian, nomor))
    const huruf = (nomor) => HURUF[terisi.indexOf(nomor)]
    const kunci = terisi.filter((nomor) => kunciTerpilih(isian, nomor)).map(huruf)

    return kunci.length ? contohPgk(kunci, terisi.map(huruf)) : []
})
const bolehTambah = computed(() => isian.pilihan.length < PALING_BANYAK)
const bolehHapus = computed(() => isian.pilihan.length > PALING_SEDIKIT)
const kurang = computed(() => yangKurang(isian))

// Di layar selebar laptop pratinjau selalu tampil di kolom kanan. Di layar
// yang lebih sempit ia baru dibuka kalau diminta, supaya form tidak memanjang.
const pratinjauTerbuka = ref(false)

const pratinjau = computed(() => ({
    jenis: isian.jenis,
    teks: isian.teks,
    pilihan: kategori.value
        ? PILIHAN_KATEGORI.map((teks) => ({ teks, gambar: null }))
        : isian.pilihan.map((teks, nomor) => ({ teks, gambar: pratinjauPilihan.value[nomor] })),
    gambar: gambarBaru.value,
    durasi: props.durasi,
    nomor: props.sunting?.nomor ?? props.nomorBerikut,
    stimulus: ceritaAktif.value,
}))

// Gambar, gembok, dan hapus per pilihan jarang dipakai dan menghimpit kotak
// pilihan sampai tinggal 78 piksel di HP 320 piksel. Di HP ketiganya baru
// muncul lewat tombol Atur pilihan. Di layar lebar selalu tampil.
const aturPilihan = ref(false)

// Kursor langsung di kotak pertanyaan. Guru yang mengetik puluhan soal tidak
// perlu meraih tetikus tiap kali lembar berikutnya terbuka.
const kotakTeks = useTemplateRef('kotakTeks')
const kotakGambar = useTemplateRef('kotakGambar')

onMounted(() => kotakTeks.value?.focus())

// Papan simbol rumus diingat terbuka atau tertutup per perangkat, dibaca di
// setup supaya tidak berkedip. Mulai tertutup, karena guru mapel tanpa rumus
// tidak perlu melihat dua puluhan tombol simbol.
const KUNCI_PAPAN = 'papan-rumus'
const papanRumus = ref(bacaPapan())
const arahKetik = ref(null)
const kotakAktif = shallowRef(null)
const peringatanTempel = ref(null)

function bacaPapan() {
    try {
        return localStorage.getItem(KUNCI_PAPAN) === '1'
    } catch {
        return false
    }
}

function aturPapan(buka) {
    papanRumus.value = buka
    arahKetik.value = null

    try {
        localStorage.setItem(KUNCI_PAPAN, buka ? '1' : '0')
    } catch {
        // Diabaikan. Papannya hanya tidak diingat sampai halaman berikutnya.
    }
}

// Simbol dari papan masuk ke kotak yang terakhir dipilih guru, atau ke kotak
// soal kalau kotak itu sudah hilang, misalnya pilihannya baru dihapus.
const kotakTujuan = () => (kotakAktif.value?.isConnected ? kotakAktif.value : kotakTeks.value)

function catatKotak(peristiwa) {
    if (bisaDitulis(peristiwa.target)) {
        kotakAktif.value = peristiwa.target
    }
}

// Papan klip yang hanya berisi gambar, misalnya tangkapan layar rumus
// bertumpuk, jadi gambar soal. Kalau ada teksnya juga, seperti sel Excel
// yang ikut membawa gambar, yang dipakai teksnya.
function tempel(peristiwa) {
    const data = peristiwa.clipboardData
    const gambar = [...data.files].find((satu) => satu.type.startsWith('image/'))

    if (gambar && bisaDitulis(peristiwa.target) && ! data.getData('text/plain').trim()) {
        peristiwa.preventDefault()

        // Ditempel di kotak pilihan, jadi gambar pilihan itu.
        if (peristiwa.target.dataset.nomor !== undefined) {
            pasangGambarPilihan(Number(peristiwa.target.dataset.nomor), gambar)
        } else {
            pasangGambar(gambar)
        }

        return
    }

    if (tempelBerpilihan(peristiwa)) {
        return
    }

    peringatanTempel.value = tempelTeks(peristiwa)?.peringatan ?? null
}

// Soal beserta pilihannya yang ditempel di kotak soal, misalnya satu nomor
// dari naskah Word, dipecah ke kotak masing masing lewat pecahSoal. Hanya
// selama kotak pilihan masih kosong, supaya pilihan yang sudah diketik guru
// tidak tertimpa. Terjemahan rumus Word tetap jalan lewat teksTempelan.
function tempelBerpilihan(peristiwa) {
    if (peristiwa.target !== kotakTeks.value || ! berpilihan.value || isian.pilihan.some((teks, nomor) => pilihanTerisi(isian, nomor))) {
        return false
    }

    const data = peristiwa.clipboardData
    const terjemahan = teksTempelan(data.getData('text/html'), data.getData('text/plain'))
    const pecah = pecahSoal(terjemahan?.teks ?? data.getData('text/plain'))

    if (! pecah) {
        return false
    }

    peristiwa.preventDefault()

    if (pecah.teks) {
        sisipkan(kotakTeks.value, pecah.teks)
    }

    isian.pilihan = pecah.pilihan
    isian.gambar_pilihan_baru = pecah.pilihan.map(() => null)
    isian.gambar_pilihan_lama = pecah.pilihan.map(() => null)
    pratinjauPilihan.value = pecah.pilihan.map(() => null)
    isian.tetap = []
    isian.kunci = ganda.value ? pecah.kunci : (pecah.kunci.length === 1 ? pecah.kunci[0] : null)
    peringatanTempel.value = terjemahan?.peringatan ?? null

    return true
}

// Kotak soal dan kotak pilihan memanjang mengikuti tulisannya. Lewat
// scrollHeight, bukan field-sizing: content, yang belum dikenal Chrome lama.
function tinggikan(kotak) {
    kotak.style.height = 'auto'
    kotak.style.height = kotak.scrollHeight + kotak.offsetHeight - kotak.clientHeight + 'px'
}

// Dihitung ulang tiap lebar kotaknya berubah, misalnya HP diputar atau bilah
// samping dibuka. Lewat ResizeObserver, bukan peristiwa resize jendela,
// karena isi halaman ikut menyempit pelan pelan selama bilah samping
// bergerak, dan diukur di tengahnya kotak pilihan pernah terbaca hampir 2000
// piksel. Hanya kalau lebarnya berubah, supaya tinggi yang baru disetel tidak
// memicu pengukuran lagi tanpa henti.
const pengamat = typeof ResizeObserver === 'undefined'
    ? null
    : new ResizeObserver((isi) => isi.forEach(({ target }) => {
        if (target.lebarTerakhir !== target.clientWidth) {
            target.lebarTerakhir = target.clientWidth
            tinggikan(target)
        }
    }))

const vTumbuh = {
    mounted(kotak) {
        tinggikan(kotak)
        pengamat?.observe(kotak)
    },
    updated: tinggikan,
    unmounted: (kotak) => pengamat?.unobserve(kotak),
}

onBeforeUnmount(() => pengamat?.disconnect())

// Pilihan tetap satu baris di server dan di template Excel, jadi baris baru
// yang ikut tertempel diganti spasi.
function ubahPilihan(nomor, peristiwa) {
    isian.pilihan[nomor] = peristiwa.target.value.replace(/\s*\n\s*/g, ' ')
}

// Enter di kotak pilihan pindah ke pilihan berikutnya, dan di pilihan
// terakhir menyimpan, supaya menulis puluhan soal tidak perlu tetikus.
function enterPilihan(peristiwa, nomor) {
    if (peristiwa.isComposing) {
        return
    }

    peristiwa.preventDefault()

    const berikut = formulir.value?.querySelectorAll('[data-pilihan]')[nomor + 1]

    if (berikut) {
        berikut.focus()
    } else {
        simpan()
    }
}

// Alt+A sampai Alt+E menjadikan pilihan itu kunci, Alt+B dan Alt+S untuk
// PG kategori. Dibaca dari code, karena Option di Mac mengganti hurufnya.
function kunciLewatPapanKetik(peristiwa) {
    if (! peristiwa.altKey || peristiwa.ctrlKey || peristiwa.metaKey || ! peristiwa.code?.startsWith('Key')) {
        return
    }

    const huruf = peristiwa.code.slice(3)
    const nomor = kategori.value ? ({ B: 0, S: 1 }[huruf] ?? -1) : HURUF.indexOf(huruf)

    if (nomor < 0 || (! kategori.value && (! berpilihan.value || nomor >= isian.pilihan.length))) {
        return
    }

    peristiwa.preventDefault()
    tandaiKunci(isian, nomor)
}

function tambahPilihan() {
    if (bolehTambah.value) {
        isian.pilihan.push('')
        isian.gambar_pilihan_baru.push(null)
        isian.gambar_pilihan_lama.push(null)
        pratinjauPilihan.value.push(null)
    }
}

// Pratinjaunya ikut bergeser bersama gambar di lembar, lewat hapusPilihan.
function hapusSatuPilihan(nomor) {
    if (bolehHapus.value) {
        pratinjauPilihan.value.splice(nomor, 1)
        hapusPilihan(isian, nomor)
    }
}

// Gambar di pilihan jawaban, sejak 19 November 2026. Lewat kecilkanGambar
// seperti gambar soal, jadi foto HP tidak melewati batas unggah.
async function pasangGambarPilihan(nomor, asli) {
    menyiapkanGambar.value = true
    const berkas = await kecilkanGambar(asli)

    isian.gambar_pilihan_baru[nomor] = berkas
    isian.gambar_pilihan_lama[nomor] = null
    pratinjauPilihan.value[nomor] = await keDataUrl(berkas)
    menyiapkanGambar.value = false
}

function pilihGambarPilihan(nomor, peristiwa) {
    if (peristiwa.target.files[0]) {
        pasangGambarPilihan(nomor, peristiwa.target.files[0])
    }

    peristiwa.target.value = ''
}

function buangGambarPilihan(nomor) {
    isian.gambar_pilihan_baru[nomor] = null
    isian.gambar_pilihan_lama[nomor] = null
    pratinjauPilihan.value[nomor] = null
}

function pilihGambar(peristiwa) {
    if (peristiwa.target.files[0]) {
        pasangGambar(peristiwa.target.files[0])
    }
}

async function pasangGambar(asli) {
    menyiapkanGambar.value = true
    isian.gambar = await kecilkanGambar(asli)
    gambarBaru.value = await keDataUrl(isian.gambar)
    menyiapkanGambar.value = false
}

// Gambar soal lama ada di server, jadi membuangnya perlu dikabarkan.
function buangGambar() {
    isian.gambar = null
    isian.hapus_gambar = Boolean(props.sunting)
    gambarBaru.value = null

    if (kotakGambar.value) {
        kotakGambar.value.value = ''
    }
}

// Dibaca tombol Kirim di halaman paket. Soal yang setengah ditulis hilang
// begitu paketnya terkirim, jadi Kirim menunggu formulir ini kosong.
const adaIsian = computed(() => Boolean(isian.teks.trim()
    || isian.pilihan.some((teks) => teks.trim())
    || gambarBaru.value
    || pratinjauPilihan.value.some(Boolean)))

// Soal baru yang setengah jadi disisihkan selama guru mengubah soal lama,
// lalu kembali utuh sesudah Simpan atau Batal, pilihan pemilik produk 16
// Oktober 2026. Draf perangkatnya tidak ditimpa selama disisihkan, jadi yang
// hilang kalau halamannya tertutup hanya perubahan soal lama yang belum
// disimpan. Soal aslinya tetap utuh di server.
let sisihan = null
const sisihanBerisi = ref(false)
const formulir = useTemplateRef('formulir')

// Mengetuk nomor soal belum tentu ingin mengubahnya, keputusan pemilik produk
// 21 November 2026. Simpan perubahan baru hidup kalau isiannya berbeda dari
// saat soal dibuka. File gambar terbaca {} lewat JSON, jadi gambar baru dan
// Buang gambar tetap terhitung berubah.
const awalSunting = ref('')
const berubah = computed(() => Boolean(props.sunting) && JSON.stringify(isian.data()) !== awalSunting.value)

// Dibaca tombol Kirim di halaman paket. Soal lama yang hanya dibuka tidak
// menahan Kirim. Yang menahan perubahan yang belum disimpan dan soal baru yang
// setengah ditulis, kecuali selama target tercapai karena formulirnya
// tersembunyi dan drafnya kembali begitu satu soal dikeluarkan.
const belumDisimpan = computed(() => (props.sunting
    ? berubah.value || (sisihanBerisi.value && ! props.penuh)
    : adaIsian.value && ! props.penuh))

function isiLembar(data, gambar, pratinjau = data.pilihan.map(() => null)) {
    isian.clearErrors()
    Object.assign(isian, data)
    gambarBaru.value = gambar
    pratinjauPilihan.value = [...pratinjau]
    peringatanTempel.value = null
    terputus.value = false
    arahKetik.value = null
}

watch(() => props.sunting?.id, async (id) => {
    if (! id) {
        if (sisihan) {
            isiLembar(sisihan.data, sisihan.gambarBaru, sisihan.pratinjauPilihan)
            sisihan = null
            sisihanBerisi.value = false
        }

        return
    }

    if (! sisihan) {
        tulisDraf()
        sisihan = { data: isian.data(), gambarBaru: gambarBaru.value, pratinjauPilihan: [...pratinjauPilihan.value] }
        sisihanBerisi.value = adaIsian.value
    }

    const lembar = lembarDariSoal(props.sunting)

    isiLembar(
        { ...lembar, hapus_gambar: false },
        props.sunting.gambar,
        lembar.gambar_pilihan_lama.map((nama, nomor) => (nama ? props.sunting.pilihan[nomor].gambar : null)),
    )
    awalSunting.value = JSON.stringify(isian.data())

    // Daftar soal ada di bawah formulir, jadi formulirnya digulir masuk
    // layar. Kursor hanya dipasang di layar lebar, karena di HP papan ketik
    // langsung naik menutupi soal yang mau diperiksa.
    await nextTick()
    formulir.value?.scrollIntoView({ block: 'start', behavior: 'smooth' })

    if (layarSm.value) {
        kotakTeks.value?.focus({ preventScroll: true })
    }
})

// Dipanggil halaman paket sebelum pindah ke soal lain, kembali ke soal baru,
// atau menyalin soal. Perubahan yang belum disimpan ditawarkan untuk disimpan
// dulu, pilihan pemilik produk 21 November 2026. Kembali atau menutup kartu
// berarti tetap di soal ini. Kalau soalnya belum lengkap, simpan berhenti dan
// tulisan yang kurang tetap tampil di samping tombol.
async function bolehPindah() {
    if (! berubah.value) {
        return true
    }

    if (! await tanya('Perubahan soal ' + props.sunting.nomor + ' belum disimpan.', { tombol: 'Simpan', batal: 'Kembali' })) {
        return false
    }

    return simpan()
}

// Batal memang berarti membuang, jadi tidak ikut tawaran simpan.
async function batal() {
    if (berubah.value && ! await tanya('Buang perubahan soal ' + props.sunting.nomor + '?', { tombol: 'Buang', bahaya: true })) {
        return
    }

    emit('batal')
}

// Tombol simpan mati selama ini terisi, dan alasannya tampil di sampingnya.
const alasanMati = computed(() => (props.sunting && ! berubah.value ? 'Belum ada yang diubah' : kurang.value))

defineExpose({ belumDisimpan, bolehPindah })

// Draf ditulis setengah detik sesudah guru berhenti mengetik, supaya HP murah
// tidak menulis gambar ratusan KB tiap ketukan. Yang masih menunggu jeda
// langsung ditulis begitu halaman disembunyikan, karena Android mematikan
// Chrome di latar tanpa memberi kesempatan lagi.
let jedaDraf = null

function tulisDraf() {
    clearTimeout(jedaDraf)
    jedaDraf = null

    if (sisihan) {
        return
    }

    simpanDraf(props.paketId, adaIsian.value
        ? {
            jenis: isian.jenis,
            teks: isian.teks,
            pilihan: isian.pilihan,
            kunci: isian.kunci,
            tetap: isian.tetap,
            gambar: gambarBaru.value,
            gambar_pilihan: pratinjauPilihan.value,
        }
        : null)
}

watch([() => isian.data(), gambarBaru, pratinjauPilihan], () => {
    clearTimeout(jedaDraf)
    jedaDraf = setTimeout(tulisDraf, 500)
}, { deep: true })

function tulisKalauTersembunyi() {
    if (document.visibilityState === 'hidden' && jedaDraf) {
        tulisDraf()
    }
}

onMounted(() => document.addEventListener('visibilitychange', tulisKalauTersembunyi))

onBeforeUnmount(() => {
    document.removeEventListener('visibilitychange', tulisKalauTersembunyi)

    if (jedaDraf) {
        tulisDraf()
    }
})

async function kosongkan() {
    if (! await tanya('Kosongkan soal ini?', { tombol: 'Kosongkan', bahaya: true })) {
        return
    }

    lembarBerikutnya()
    dikembalikan.value = false
}

// Inertia memakai ulang komponen halaman yang namanya sama, jadi sesudah
// menyimpan isian lamanya masih menempel. Tanpa dikosongkan sendiri, guru
// akan mengetik soal berikutnya di atas soal yang baru saja dia simpan.
//
// Jenis soal sengaja dibiarkan. Guru yang menulis dua puluh
// pilihan ganda berturut turut tidak perlu memilih jenisnya dua puluh kali.
function lembarBerikutnya() {
    const kosong = lembarKosong(jenisAwal(isian.jenis))

    isian.clearErrors()
    isian.jenis = kosong.jenis
    isian.teks = kosong.teks
    isian.pilihan = kosong.pilihan
    isian.gambar_pilihan_baru = kosong.gambar_pilihan_baru
    isian.gambar_pilihan_lama = kosong.gambar_pilihan_lama
    pratinjauPilihan.value = kosong.pilihan.map(() => null)
    isian.kunci = ganda.value ? [] : null
    isian.tetap = []
    buangGambar()
    peringatanTempel.value = null
    arahKetik.value = null
    kotakTeks.value?.focus()
}

// Mengembalikan janji true kalau tersimpan, supaya pindah nomor lewat kartu
// Simpan baru jalan sesudah soalnya benar benar sampai.
function simpan() {
    if (alasanMati.value || isian.processing || menyiapkanGambar.value) {
        return Promise.resolve(false)
    }

    const diubah = props.sunting

    terputus.value = false

    // Inertia menulis larik di FormData tanpa nomor (pilihan[]), dan PHP
    // menomori berkas terpisah dari isian teks. Larik gambar pilihan yang
    // bolong akan menempelkan gambar ke pilihan yang salah, jadi keduanya
    // dikirim bernomor sebagai objek.
    const bernomor = (larik) => Object.fromEntries((larik ?? []).flatMap((isi, nomor) => (isi ? [[nomor, isi]] : [])))

    isian.transform((data) => ({
        ...data,
        gambar_pilihan_baru: bernomor(data.gambar_pilihan_baru),
        gambar_pilihan_lama: bernomor(data.gambar_pilihan_lama),
    }))

    return new Promise((selesai) => isian.post('/guru/paket/' + props.paketId + '/soal' + (diubah ? '/' + diubah.id : ''), {
        forceFormData: true,
        preserveScroll: true,
        // False supaya Inertia tidak meneruskannya sebagai galat. Isiannya
        // tidak disentuh, jadi guru cukup menekan lagi.
        onNetworkError: () => {
            terputus.value = true

            return false
        },
        // Jalan sesudah onSuccess, jadi hanya menjawab false untuk kiriman
        // yang ditolak, putus, atau galat.
        onFinish: () => selesai(false),
        onSuccess: () => {
            selesai(true)

            // Draf soal baru yang disisihkan jangan ikut dihapus.
            if (diubah) {
                emit('selesai')

                return
            }

            // Saat itu juga, bukan menunggu jeda. Kalau halamannya tertutup
            // dalam setengah detik, soal yang sudah tersimpan kembali sebagai
            // draf dan tersimpan dua kali.
            simpanDraf(props.paketId, null)
            dikembalikan.value = false
            lembarBerikutnya()
        },
    }))
}
</script>

<template>
    <div class="gap-6 xl:grid xl:grid-cols-[minmax(0,1fr)_22rem] xl:items-start">
        <!-- Soal berhenti di target, keputusan pemilik produk 21 November
             2026. Hijau karena semua soalnya sudah tersimpan. -->
        <div v-if="tanpaFormulir" class="kartu flex items-center gap-3 xl:col-start-1 xl:row-start-1">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-tombol bg-emerald-100 text-emerald-700">
                <Ikon nama="centang" kelas="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <p class="text-base font-semibold">Target {{ target }} soal tercapai</p>
                <p class="text-sm text-slate-600">Ketuk nomor soal untuk mengubahnya.</p>
            </div>
        </div>

        <form
            v-else
            ref="formulir"
            class="kartu scroll-mt-24 space-y-6 xl:col-start-1 xl:row-start-1"
            @submit.prevent="simpan"
            @keydown.ctrl.enter.prevent="simpan"
            @keydown.meta.enter.prevent="simpan"
            @keydown="kunciLewatPapanKetik"
            @paste="tempel"
            @focusin="catatKotak"
        >
            <div
                v-if="dikembalikan && ! sunting"
                role="status"
                class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2"
            >
                <p class="text-base text-amber-900">Soal yang belum tersimpan dikembalikan.</p>
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="kosongkan">Kosongkan</button>
            </div>

            <!-- Hanya tipe yang dicentang operator, ditambah tipe soal yang
                 sedang dibuka. Satu tipe saja berarti tidak ada yang dipilih. -->
            <div v-if="Object.keys(jenisTampil).length > 1" class="grid grid-cols-2 gap-1.5 sm:flex sm:flex-wrap sm:gap-2" role="group" aria-label="Jenis soal">
                <button
                    v-for="(nama, kunci) in jenisTampil"
                    :key="kunci"
                    type="button"
                    class="tombol tombol-kecil px-2 text-center text-sm leading-tight sm:px-4 sm:text-base"
                    :class="isian.jenis === kunci ? 'tombol-utama' : 'tombol-sekunder'"
                    :aria-pressed="isian.jenis === kunci"
                    @click="gantiJenis(isian, kunci)"
                >
                    {{ nama }}
                </button>
            </div>
            <p v-if="isian.errors.jenis" class="text-base text-red-700">{{ isian.errors.jenis }}</p>

            <!-- Soal yang sedang diubah tetap di ceritanya. Cerita diatur dari
                 daftar soal, jadi kartunya tanpa tombol. -->
            <div v-if="ceritaAktif" class="rounded-xl border border-merek-200 bg-merek-50 p-4">
                <p class="text-base font-semibold text-merek-800">{{ ceritaAktif.nama }}</p>
                <p class="mt-1 line-clamp-2 whitespace-pre-line text-base text-slate-700">{{ datar(ceritaAktif.teks) }}</p>
            </div>

            <!-- Satu bingkai berisi bilah alat, kotak soal, dan gambar soal,
                 pilihan pemilik produk 19 November 2026. Gambarnya di bawah
                 kalimat soal, sama dengan letaknya di HP siswa. -->
            <div>
                <label for="teks" class="label-kecil block">
                    Soal nomor {{ sunting?.nomor ?? nomorBerikut }}
                </label>

                <div class="bingkai-isian mt-2" :class="{ 'bingkai-isian-salah': isian.errors.teks }">
                    <div class="flex flex-wrap items-center gap-1 border-b border-slate-200 bg-slate-50 px-1.5 py-1">
                        <!-- Input berkas disembunyikan di balik tombol. Matriks dan
                             rumus bertumpuk lain tetap lewat gambar, yang juga bisa
                             langsung ditempel dengan Ctrl+V. -->
                        <label v-if="! gambarBaru" class="tombol-alat cursor-pointer">
                            <Ikon nama="gambar" kelas="h-5 w-5" />
                            {{ menyiapkanGambar ? 'Menyiapkan gambar' : 'Gambar' }}
                            <input
                                ref="kotakGambar"
                                type="file"
                                accept="image/*"
                                class="sr-only"
                                @change="pilihGambar"
                            >
                        </label>
                        <button
                            type="button"
                            class="tombol-alat"
                            aria-controls="papan-rumus"
                            :aria-expanded="papanRumus"
                            @click="aturPapan(! papanRumus)"
                        >
                            <Ikon nama="rumus" kelas="h-5 w-5" />
                            {{ papanRumus ? 'Tutup rumus' : 'Rumus' }}
                        </button>
                    </div>

                    <PapanRumus
                        v-if="papanRumus"
                        id="papan-rumus"
                        v-model:arah="arahKetik"
                        class="border-b border-slate-200 p-2"
                        :kotak="kotakTujuan"
                    />

                    <textarea
                        id="teks"
                        ref="kotakTeks"
                        v-model="isian.teks"
                        v-tumbuh
                        rows="3"
                        class="block w-full resize-none bg-transparent px-4 py-3 text-base leading-relaxed focus-visible:outline-none"
                        :placeholder="kategori ? 'Satu pernyataan' : 'Tulis soal, atau tempel soal beserta pilihannya'"
                    />

                    <div v-if="gambarBaru" class="flex flex-wrap items-end gap-3 px-4 pb-4">
                        <img :src="gambarBaru" alt="Gambar soal" class="max-h-64 rounded-lg border border-slate-200">
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="buangGambar">
                            Buang gambar
                        </button>
                    </div>
                </div>

                <p v-if="isian.errors.teks" class="mt-1 text-base text-red-700">
                    {{ isian.errors.teks }}
                </p>
                <p v-if="isian.errors.gambar" class="mt-1 text-base text-red-700">{{ isian.errors.gambar }}</p>
            </div>

            <!-- Bagian jawaban. Isinya berganti mengikuti jenis soal. -->
            <div v-if="berpilihan">
                <p class="flex flex-wrap items-baseline justify-between gap-x-4">
                    <span class="text-base font-medium">Ketuk huruf {{ ganda ? 'semua jawaban' : 'jawaban' }} yang benar</span>
                    <span class="hidden text-sm text-slate-500 lg:inline">Enter ke pilihan berikutnya · Alt+huruf jadi kunci</span>
                </p>

                <!-- Cara menilai PG kompleks, tertutup sampai diketuk supaya
                     tidak mengganggu guru yang sudah paham. -->
                <details v-if="ganda" class="group mt-1">
                    <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-1 text-sm text-slate-600 [&::-webkit-details-marker]:hidden">
                        Nilai sebagian ·
                        <span class="font-semibold text-merek-700">Cara menilai</span>
                        <Ikon nama="panah" kelas="h-4 w-4 text-merek-700 transition-transform group-open:rotate-90 motion-reduce:transition-none" />
                    </summary>
                    <div class="mb-2 rounded-xl bg-slate-50 p-3 text-sm">
                        <table v-if="contohNilai.length" class="w-full max-w-sm">
                            <thead>
                                <tr class="text-left text-slate-500">
                                    <th class="pb-1 font-medium">Siswa memilih</th>
                                    <th class="pb-1 text-right font-medium">Dapat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="satu in contohNilai" :key="satu.pilih">
                                    <td class="py-0.5">{{ satu.pilih }}</td>
                                    <td class="py-0.5 text-right font-semibold tabular-nums">{{ satu.dapat }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-else class="text-slate-600">Tandai kunci dulu untuk melihat contoh.</p>
                        <p class="mt-2 text-slate-600">Tiap pilihan salah mengurangi nilai. Tidak pernah minus.</p>
                    </div>
                </details>

                <p v-if="isian.errors.pilihan" class="mt-1 text-base text-red-700">
                    {{ isian.errors.pilihan }}
                </p>
                <p v-if="isian.errors.kunci" class="mt-1 text-base text-red-700">
                    {{ isian.errors.kunci }}
                </p>

                <div class="mt-3 space-y-2">
                    <div v-for="(kosong, nomor) in isian.pilihan" :key="nomor">
                    <div class="flex flex-wrap items-start gap-2 sm:flex-nowrap">
                        <!-- Bulatan huruf menggantikan radio bawaan, pilihan
                             pemilik produk 19 November 2026. Bulat untuk PG dan
                             persegi untuk PG kompleks, sama dengan layar siswa. -->
                        <button
                            type="button"
                            class="mt-0.5 flex size-11 shrink-0 items-center justify-center border-2 text-base font-semibold transition-colors duration-150 motion-reduce:transition-none"
                            :class="[
                                ganda ? 'rounded-md' : 'rounded-full',
                                kunciTerpilih(isian, nomor)
                                    ? 'border-merek-700 bg-merek-700 text-white'
                                    : 'border-slate-300 bg-white text-slate-700 hover:border-merek-600 hover:text-merek-700',
                            ]"
                            :aria-pressed="kunciTerpilih(isian, nomor)"
                            :aria-label="'Jadikan ' + HURUF[nomor] + ' jawaban benar'"
                            @click="tandaiKunci(isian, nomor)"
                        >
                            {{ HURUF[nomor] }}
                        </button>

                        <!-- Satu bingkai berisi tulisan lalu gambar, seperti
                             tombol pilihan di HP siswa, pilihan pemilik produk
                             19 November 2026. Bingkainya .bingkai-isian, sama
                             dengan kotak soal, jadi garis fokusnya milik bingkai. -->
                        <div
                            class="bingkai-isian relative min-w-0 basis-0 grow"
                            :class="kunciTerpilih(isian, nomor) ? 'border-merek-700 bg-merek-50' : ''"
                        >
                            <textarea
                                v-tumbuh
                                data-pilihan
                                :data-nomor="nomor"
                                rows="1"
                                class="block min-h-12 w-full resize-none bg-transparent px-4 py-3 text-base focus-visible:outline-none"
                                :class="kunciTerpilih(isian, nomor) ? 'pr-20' : ''"
                                :value="isian.pilihan[nomor]"
                                :enterkeyhint="nomor < isian.pilihan.length - 1 ? 'next' : 'done'"
                                :aria-label="'Pilihan ' + HURUF[nomor]"
                                @input="ubahPilihan(nomor, $event)"
                                @keydown.enter.exact="enterPilihan($event, nomor)"
                            />
                            <span
                                v-if="kunciTerpilih(isian, nomor)"
                                class="pointer-events-none absolute top-3.5 right-4 text-sm font-semibold text-merek-700"
                                aria-hidden="true"
                            >Kunci</span>

                            <!-- Ubin tetap 128x96 dengan gambar object-contain,
                                 jadi foto tegak dan lebar sama tinggi. Mengetuk
                                 ubin mengganti gambar, bulatan x membuang. Di
                                 dalam ubin, karena bingkainya overflow-hidden. -->
                            <div v-if="pratinjauPilihan[nomor]" class="px-4 pb-3">
                                <div class="relative inline-block">
                                    <label
                                        class="flex h-24 w-32 cursor-pointer items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-white p-1 transition-colors hover:border-merek-400"
                                        title="Ganti gambar"
                                    >
                                        <img :src="pratinjauPilihan[nomor]" :alt="'Gambar pilihan ' + HURUF[nomor]" class="max-h-full max-w-full object-contain">
                                        <span class="sr-only">Ganti gambar pilihan {{ HURUF[nomor] }}</span>
                                        <input type="file" accept="image/*" class="sr-only" @change="pilihGambarPilihan(nomor, $event)">
                                    </label>
                                    <!-- Bulatan 28 piksel, area sentuhnya 44 piksel. -->
                                    <button
                                        type="button"
                                        class="absolute -top-2 -right-2 flex size-11 items-start justify-end"
                                        :aria-label="'Buang gambar pilihan ' + HURUF[nomor]"
                                        title="Buang gambar"
                                        @click="buangGambarPilihan(nomor)"
                                    >
                                        <span class="flex size-7 items-center justify-center rounded-full bg-black/75 text-white hover:bg-red-700">
                                            <Ikon nama="tutup" kelas="h-4 w-4" />
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Di HP tiga tombol ini turun ke bawah kotak, rata kanan,
                             karena di samping kotak mereka menjepitnya jadi 84
                             piksel dan tulisan terlipat per suku kata. -->
                        <div
                            class="shrink-0 gap-2 max-sm:basis-full max-sm:justify-end"
                            :class="aturPilihan || (isian.tetap ?? []).includes(nomor) ? 'flex' : 'hidden sm:flex'"
                        >
                        <!-- Gambar pilihan, 19 November 2026. Bisa juga ditempel
                             langsung dengan Ctrl+V di kotak pilihannya. -->
                        <label
                            class="h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-tombol border border-slate-200 text-slate-400 hover:text-slate-700 sm:flex"
                            :class="aturPilihan ? 'flex' : 'hidden'"
                            :title="'Gambar untuk pilihan ' + HURUF[nomor]"
                        >
                            <Ikon nama="gambar" kelas="h-5 w-5" />
                            <span class="sr-only">Gambar untuk pilihan {{ HURUF[nomor] }}</span>
                            <input type="file" accept="image/*" class="sr-only" @change="pilihGambarPilihan(nomor, $event)">
                        </label>

                        <!-- Pilihan selalu diacak di layar siswa. Gembok menahan
                             satu pilihan di posisinya, misalnya "Semua benar" di E.
                             Gembok yang terkunci selalu tampil, juga di HP. -->
                        <button
                            type="button"
                            class="h-11 w-11 shrink-0 items-center justify-center rounded-tombol border sm:flex"
                            :class="[
                                aturPilihan || (isian.tetap ?? []).includes(nomor) ? 'flex' : 'hidden',
                                (isian.tetap ?? []).includes(nomor)
                                    ? 'border-amber-300 bg-amber-100 text-amber-900'
                                    : 'border-slate-200 text-slate-400 hover:text-slate-700',
                            ]"
                            :aria-pressed="(isian.tetap ?? []).includes(nomor)"
                            :aria-label="'Tahan pilihan ' + HURUF[nomor] + ' di posisinya'"
                            :title="(isian.tetap ?? []).includes(nomor) ? 'Tidak diacak' : 'Tahan di posisi ini'"
                            @click="tahanPosisi(isian, nomor)"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path
                                    v-if="(isian.tetap ?? []).includes(nomor)"
                                    fill-rule="evenodd"
                                    d="M10 2a4 4 0 0 0-4 4v2H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-1V6a4 4 0 0 0-4-4Zm2 6V6a2 2 0 1 0-4 0v2h4Z"
                                    clip-rule="evenodd"
                                />
                                <path
                                    v-else
                                    fill-rule="evenodd"
                                    d="M14 6a2 2 0 1 0-4 0v2h5a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-6a2 2 0 0 1 2-2h3V6a4 4 0 1 1 8 0 1 1 0 1 1-2 0Z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                        </button>

                        <button
                            v-if="bolehHapus"
                            type="button"
                            class="h-11 w-11 shrink-0 items-center justify-center rounded-tombol border border-slate-200 text-xl text-slate-500 hover:text-red-700 sm:flex"
                            :class="aturPilihan ? 'flex' : 'hidden'"
                            :aria-label="'Hapus pilihan ' + HURUF[nomor]"
                            :title="'Hapus pilihan ' + HURUF[nomor]"
                            @click="hapusSatuPilihan(nomor)"
                        >
                            &times;
                        </button>
                        </div>
                    </div>
                    </div>
                </div>

                <div class="mt-2 flex flex-wrap gap-x-6">
                    <button
                        v-if="bolehTambah"
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        @click="tambahPilihan"
                    >
                        + Tambah pilihan
                    </button>
                    <button
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil sm:hidden"
                        :aria-pressed="aturPilihan"
                        @click="aturPilihan = ! aturPilihan"
                    >
                        {{ aturPilihan ? 'Selesai' : 'Atur pilihan' }}
                    </button>
                </div>
            </div>

            <div v-if="kategori">
                <p class="text-base font-medium">Kunci</p>
                <p v-if="isian.errors.kunci" class="mt-1 text-base text-red-700">
                    {{ isian.errors.kunci }}
                </p>
                <div class="mt-3 grid grid-cols-2 gap-2 sm:flex" role="group" aria-label="Kunci">
                    <button
                        v-for="(nama, nomor) in PILIHAN_KATEGORI"
                        :key="nama"
                        type="button"
                        class="tombol sm:min-w-32"
                        :class="isian.kunci === nomor ? 'tombol-utama' : 'tombol-sekunder'"
                        :aria-pressed="isian.kunci === nomor"
                        @click="tandaiKunci(isian, nomor)"
                    >
                        {{ nama }}
                    </button>
                </div>
            </div>

            <!-- Esai tidak punya bagian jawaban. Skornya diberi guru sesudah
                 ujian, keputusan pemilik produk 12 Oktober 2026. -->

            <p
                v-if="peringatanTempel"
                role="status"
                class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
            >
                {{ peringatanTempel }}
            </p>

            <!-- Tombol gambar pindah ke bilah alat kotak soal sejak 19
                 November 2026, jadi di sini tinggal pratinjau dan simpan. -->
            <div class="flex flex-col gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:flex-wrap sm:items-center sm:pt-5">
                <button
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil xl:hidden"
                    :aria-expanded="pratinjauTerbuka"
                    @click="pratinjauTerbuka = ! pratinjauTerbuka"
                >
                    {{ pratinjauTerbuka ? 'Tutup pratinjau' : 'Lihat di HP siswa' }}
                </button>

                <!-- Tombolnya bertulisan Soal selanjutnya, permintaan
                     pemilik produk 3 Oktober 2026, karena sesudah disimpan
                     lembarnya memang langsung kosong untuk soal berikutnya.
                     Saat mengubah soal lama jadi Simpan perubahan. Hal pertama yang masih kurang tampil di dekatnya, di atas
                     tombol di HP dan di kirinya di layar lebar. -->
                <div class="flex flex-col gap-1.5 sm:ml-auto sm:flex-row sm:items-center sm:gap-3">
                    <p v-if="alasanMati" id="yang-kurang" class="text-center text-sm text-slate-600 sm:text-right">{{ alasanMati }}</p>
                    <!-- Perubahan soal lama tidak disimpan di perangkat. -->
                    <p v-else-if="terputus" role="status" class="text-center text-sm text-amber-800 sm:text-right">
                        Belum terkirim, jaringan terputus.{{ sunting ? '' : ' Soal ini aman di perangkat ini.' }}
                    </p>
                    <span v-else class="hidden text-sm text-slate-500 2xl:inline">Ctrl+Enter untuk simpan</span>

                    <div class="flex gap-2">
                        <button v-if="sunting" type="button" class="tombol tombol-sekunder grow sm:grow-0" @click="batal">
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="tombol grow sm:shrink-0 sm:grow-0"
                            title="Ctrl+Enter"
                            :class="alasanMati ? 'tombol-sekunder text-slate-600' : 'tombol-utama'"
                            :aria-describedby="alasanMati ? 'yang-kurang' : undefined"
                            :disabled="Boolean(alasanMati) || isian.processing || menyiapkanGambar"
                        >
                            {{ sunting ? 'Simpan perubahan' : 'Soal selanjutnya' }}
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <!-- Papan nomor selalu tampil. Yang disembunyikan di layar sempit hanya
             pratinjaunya, supaya formulir tidak memanjang. Di layar lebar ia
             merentang dua baris supaya tetap menempel di samping daftar soal. -->
        <aside class="mt-3 space-y-3 sm:mt-4 sm:space-y-4 xl:sticky xl:top-6 xl:col-start-2 xl:row-span-2 xl:row-start-1 xl:mt-0">
            <slot name="nomor" />

            <section v-if="! tanpaFormulir" class="xl:block" :class="{ hidden: ! pratinjauTerbuka }" aria-label="Pratinjau di HP siswa">
                <PratinjauSiswa v-bind="pratinjau" :jumlah="target" :acak-pilihan="acakPilihan" />
            </section>
        </aside>

        <div v-if="$slots.daftar" class="mt-3 sm:mt-6 xl:col-start-1 xl:row-start-2 xl:mt-0">
            <slot name="daftar" />
        </div>
    </div>
</template>
