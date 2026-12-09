<script setup>
import { Link, router, usePage } from '@inertiajs/vue3'
import { computed, nextTick, onMounted, onUnmounted, ref, useSlots, useTemplateRef, watch } from 'vue'
import { bacaBilahTertutup, bacaKelompokBuka, bacaPil, simpanBilahTertutup, simpanKelompokBuka, simpanPil } from '../bilah.js'
import { belumDilihat, tandaiDilihat } from '../dikembalikan.js'
import { layarLg, layarSm, papanKetikTerbuka } from '../layar.js'
import { JEDA_PERIKSA_DETIK, isiKartu, perluTampil, periksaPembaruan, tandaiDitutup } from '../pembaruan.js'
import { segarBerkala } from '../segar.js'
import { buangSemuaDraf } from '../soal/draf.js'
import { jawabPertanyaan, pertanyaan } from '../tanya.js'
import TombolTahan from '../Komponen/TombolTahan.vue'
import { bacaTema, pasangTema, simpanTema } from '../tema.js'
import Ikon from '../Komponen/Ikon.vue'
import KartuPembaruan from '../Komponen/KartuPembaruan.vue'
import KartuPopup from '../Komponen/KartuPopup.vue'

// Tiga tingkat yang selalu sama di semua layar. Bilah samping untuk pindah
// tempat, judul halaman sebagai tulisan terbesar, lalu isi.
//
// Kolom kanan lewat celah samping dipakai untuk kalender dan penjelasan
// singkat. Ia selalu turun ke bawah isi utama di layar sempit, jadi tidak
// pernah mendesak pekerjaan utama.
//
// Siswa tidak punya menu sama sekali, jadi bilah sampingnya tidak dibuat dan
// halamannya kembali menjadi satu kolom di tengah.
//
// Guru di bawah 1024 piksel memakai nav bawah, bukan bilah samping,
// keputusan pemilik produk 11 Oktober 2026. Menunya empat pintu sejak Nilai
// ditambah 28 Oktober 2026, jadi masih muat sebaris di bawah layar HP.
//
// Judul duduk rata kanan di bilah atas putih. Celah pita memberi pita putih
// kedua di bawahnya. Celah kaki memberi bilah bawah yang menempel, untuk
// ringkasan dan tombol maju.
const props = defineProps({
    judul: { type: String, required: true },
    keterangan: { type: String, default: '' },
    lebar: { type: String, default: 'max-w-3xl' },
    // Tulisan kecil di atas judul staf, misalnya nama sekolah dan hari di
    // beranda guru sejak 4 Desember 2026. Guru di HP memakainya sebagai
    // pengganti nama sekolah.
    atasJudul: { type: String, default: '' },
    // False di halaman tulis soal, supaya bilah Kirim tidak memakan layar HP
    // selama papan ketik terbuka, pilihan pemilik produk 19 November 2026.
    kakiSaatMengetik: { type: Boolean, default: true },
    // Kolom kanan ikut turun saat digulir mulai 1280 piksel. Dipakai Jadwalkan
    // ujian, yang tombol Jadwalkan-nya duduk di kartu Ringkasan di sana.
    sampingMenempel: { type: Boolean, default: false },
})

const slot = useSlots()
const lebarIsi = () => (slot.samping ? 'max-w-7xl' : props.lebar)

const halaman = usePage()
const pengguna = computed(() => halaman.props.pengguna)
const kelompok = computed(() => halaman.props.tautan ?? [])
const adaMenu = computed(() => kelompok.value.length > 0)

// Mode gelap staf, diingat per perangkat lewat kuki di resources/js/tema.js.
const gelap = ref(bacaTema())

function gantiTema() {
    gelap.value = ! gelap.value
    simpanTema(gelap.value)
    pasangTema(pengguna.value?.peran, gelap.value)
}

// Dibaca di setup lewat layarLg yang sudah benar sebelum halaman tergambar,
// jadi tidak ada bilah samping yang sempat muncul di HP guru.
const navBawah = computed(() => pengguna.value?.peran === 'guru' && ! layarLg.value)
const pakaiBilah = computed(() => adaMenu.value && ! navBawah.value)

// Isi bulatan Akun saya di bilah atas guru di HP.
const hurufAwal = computed(() => (pengguna.value?.nama ?? '').trim().charAt(0).toUpperCase())

// Tiap butir diberi nomor urut di seluruh kelompok, untuk mencari butirnya
// saat diklik supaya pil bisa langsung pindah ke sana.
const menu = computed(() => {
    let urut = 0

    return kelompok.value.map((satu) => ({
        ...satu,
        butir: satu.butir.map((butir) => ({ ...butir, urut: urut++ })),
    }))
})

// Butir mana yang berwarna aktif, dipisahkan dari butir mana yang halamannya
// sedang dibuka. Server baru menjawab sesudah halaman tiba, sedangkan pil
// putihnya sudah pindah sejak diklik. Tanpa pemisahan ini butir yang diklik
// bertulisan putih di atas pil putih, dan butir lama bertulisan merek-800 di
// atas latar bilah merek-800. Keduanya hilang selama menunggu server.
//
// Warnanya berganti seketika saat diklik, keputusan pemilik produk 3 Oktober
// 2026. Versi yang menunggu 320 ms sampai pil tiba sudah dibuat di hari yang
// sama lalu dibatalkan, jadi jangan dipasang kembali tanpa bertanya. Harganya
// disadari: selama pil masih meluncur, tulisan merek-800 butir tujuan duduk
// di latar merek-800 dan tidak terbaca.
//
// Dibaca di setup, bukan onMounted. Kalau dibaca sesudah halaman tergambar,
// tiap kali pindah halaman butir aktifnya sempat putih lalu berganti sendiri.
const urutSedang = computed(() => {
    for (const satu of menu.value) {
        for (const butir of satu.butir) {
            if (butir.sedang) {
                return butir.urut
            }
        }
    }

    return null
})

const urutWarna = ref(urutSedang.value)

// Nama dan logo di kepala bilah samping. Servernya yang memilih antara
// nama sekolah dan nama aplikasi, karena superadmin tidak punya sekolah.
const merek = computed(() => halaman.props.merek)

// Bilah hanya melebar dan menyempit, keputusan pemilik produk 3 Oktober
// 2026. Di layar lebar bilah yang tertutup tinggal deret ikon 64 piksel yang
// tetap bisa dipakai, dan terbuka melebar jadi 288 piksel sambil mendorong
// isi ke kanan. Di HP deret ikon memakan terlalu banyak layar, jadi bilah
// tertutup hilang seluruhnya dan terbuka melebar dari nol menutupi halaman
// dengan latar gelap di belakangnya. Keadaannya diingat per perangkat.
const layarLebar = () => layarLg.value

// Dibaca di sini, bukan di onMounted. Kalau dibaca sesudah halaman
// tergambar, bilahnya sempat muncul lalu menutup sendiri, dan tiap pindah
// halaman orang melihat animasi menutup yang tidak dia minta.
const bilahTertutup = ref(bacaBilahTertutup(layarLebar()))

function aturBilah(tertutup) {
    bilahTertutup.value = tertutup
    simpanBilahTertutup(tertutup)
}

// Membuka melambat di ujung seperti laci, menutup lebih cepat. Kelas
// transisi ikut keadaan tujuan, jadi buka dan tutup memakai gerak masing
// masing. Dipakai lebar bilah, latar gelap, dan isi halaman.
const gerak = computed(() => (bilahTertutup.value
    ? 'duration-200 ease-tarik motion-reduce:transition-none'
    : 'duration-320 ease-laci motion-reduce:transition-none'))

// Pil putih butir aktif adalah satu benda di belakang butir, supaya bisa
// meluncur dari menu lama ke menu baru. Ia bergerak saat butir diklik,
// sebelum halaman baru tiba, jadi di jaringan lambat orang langsung tahu
// klik-nya diterima. Letaknya disimpan karena tiap halaman memasang ulang
// tata letak ini, lalu halaman baru meluncurkannya dari letak lama kalau
// butir aktifnya ternyata lain, misalnya pindah lewat tautan di isi.
const daftarMenu = useTemplateRef('daftarMenu')
const pil = ref(null)

// Pil ikut menjorok ke butir anak sejak 6 Desember 2026, jadi tepi kirinya
// dari offsetLeft butir. Tepi kanannya selalu tepi daftar, jadi tidak perlu
// lebar yang berubah selama bilah melebar.
function taruhPil(butir, meluncur) {
    // Butir di kelompok yang dilipat tidak punya letak, jadi tanpa pil.
    if (! butir || butir.offsetParent === null) {
        pil.value = null

        return
    }

    pil.value = { atas: butir.offsetTop, kiri: butir.offsetLeft, tinggi: butir.offsetHeight, meluncur }
    simpanPil(butir.offsetTop)
}

// Butir yang sedang dibuka, atau induknya kalau kelompoknya dilipat atau
// bilahnya tinggal deret ikon.
function butirAktif() {
    const aktif = daftarMenu.value?.querySelector('[aria-current="page"]')

    return aktif?.offsetParent ? aktif : daftarMenu.value?.querySelector('[data-induk-aktif]')
}

// Tinggi butir berganti 44 ke 40 piksel di 1024, jadi letaknya dihitung ulang.
const taruhUlang = () => taruhPil(butirAktif(), false)

// Kelompok berjudul tampil sebagai butir induk berikon yang dibuka untuk
// melihat anaknya, keputusan pemilik produk 6 Desember 2026 yang mengganti
// judul kelompok kecil 3 Desember. Kelompok yang belum pernah dipilih
// terbuka kalau berisi halaman yang sedang dibuka. Di deret ikon anaknya
// tidak tampil, karena tidak punya ikon.
const kelompokBuka = ref(bacaKelompokBuka())
const deretIkon = computed(() => bilahTertutup.value && layarLg.value)
const adaHalaman = (satu) => satu.butir.some((butir) => butir.urut === urutSedang.value)
const adaWarna = (satu) => satu.butir.some((butir) => butir.urut === urutWarna.value)

// Halaman yang dibuka lewat tautan di isi bisa milik kelompok yang dilipat.
// Kelompoknya dibuka supaya pil dan butir aktifnya tetap terlihat.
for (const satu of menu.value) {
    if (satu.judul && adaHalaman(satu) && kelompokBuka.value[satu.judul] === false) {
        kelompokBuka.value = { ...kelompokBuka.value, [satu.judul]: true }
        simpanKelompokBuka(kelompokBuka.value)
    }
}

const terbuka = (satu) => ! satu.judul || (! deretIkon.value && (kelompokBuka.value[satu.judul] ?? adaHalaman(satu)))

// Pil duduk di induk selama anaknya tersembunyi, jadi tulisannya putih.
const indukDiPil = (satu) => adaWarna(satu) && ! terbuka(satu)

// Letak butir bergeser saat kelompok dibuka atau dilipat, dan saat bilah
// berganti dengan deret ikon, jadi pilnya ditaruh ulang. Induk yang diketuk
// di deret ikon membuka bilahnya sekaligus kelompok itu.
function alihKelompok(satu) {
    const buka = deretIkon.value || ! terbuka(satu)

    kelompokBuka.value = { ...kelompokBuka.value, [satu.judul]: buka }
    simpanKelompokBuka(kelompokBuka.value)

    if (deretIkon.value) {
        aturBilah(false)
    }

    nextTick(taruhUlang)
}

watch(bilahTertutup, () => nextTick(taruhUlang))

onMounted(() => {
    const aktif = butirAktif()
    const lama = bacaPil()

    // Di HP bilah yang tertutup tidak terlihat, jadi pil langsung ditaruh.
    // Deret ikon di layar lebar terlihat, jadi pilnya tetap meluncur.
    if (! aktif || lama === null || lama === aktif.offsetTop || (bilahTertutup.value && ! layarLg.value)) {
        taruhPil(aktif, false)
    } else {
        pil.value = { atas: lama, kiri: aktif.offsetLeft, tinggi: aktif.offsetHeight, meluncur: false }
        requestAnimationFrame(() => requestAnimationFrame(() => taruhPil(aktif, true)))
    }

    window.addEventListener('resize', taruhUlang)
})

onUnmounted(() => window.removeEventListener('resize', taruhUlang))

// Kartu Ada yang baru untuk guru dan operator, keputusan pemilik produk 19
// November 2026. Dari prop saat masuk atau pindah halaman, artinya kode
// terbaru sudah terpakai. Dari pemeriksaan tiap menit kalau versi baru
// terpasang selagi halaman ini terbuka, dan saat itu kartunya menyuruh
// memuat ulang. Soal yang sedang diketik dan nilai yang belum terkirim sudah
// tersimpan di perangkat, jadi muat ulang tidak menghilangkannya.
//
// Dibandingkan lewat versi hasil bangun, bukan id catatan, supaya setiap
// pemasangan dikabarkan walaupun catatannya belum ditulis.
const bukaKartu = (pembaruan, baru) => ({ pembaruan, isi: isiKartu(pembaruan), baru })
const kartuPembaruan = ref(perluTampil(halaman.props.pembaruan) ? bukaKartu(halaman.props.pembaruan, false) : null)

function tutupPembaruan(muatUlang) {
    tandaiDitutup(kartuPembaruan.value.pembaruan)
    kartuPembaruan.value = null

    if (muatUlang) {
        window.location.reload()
    }
}

// Pop up paket dikembalikan operator, sekali per pengembalian di perangkat
// ini, keputusan pemilik produk 22 November 2026. Lebih dari satu paket
// tampil berurutan, satu kartu per paket. Duduk paling akhir di rantai kartu,
// jadi tidak pernah bertumpuk dengan pesan kuning atau kartu Ada yang baru.
const kartuDikembalikan = ref(belumDilihat(halaman.props.paketDikembalikan))

function tutupDikembalikan(perbaiki) {
    const paket = kartuDikembalikan.value

    tandaiDilihat(paket, halaman.props.paketDikembalikan)
    kartuDikembalikan.value = belumDilihat(halaman.props.paketDikembalikan)

    // Alamat persis, bukan awalan. Dulu /guru/paket/12 dianggap sudah di
    // paket 1, jadi Perbaiki paket diam saja. Audit 25 November 2026.
    const alamat = '/guru/paket/' + paket.id

    if (perbaiki && halaman.url.split('?')[0] !== alamat) {
        router.visit(alamat)
    }
}

let hentikanPeriksa = null

onMounted(() => {
    if (! ['guru', 'operator'].includes(pengguna.value?.peran)) {
        return
    }

    hentikanPeriksa = segarBerkala(async () => {
        const terbaru = await periksaPembaruan()

        if (terbaru && terbaru.versi !== halaman.props.pembaruan?.versi && perluTampil(terbaru)) {
            kartuPembaruan.value = bukaKartu(terbaru, true)
        }
    }, JEDA_PERIKSA_DETIK)
})

onUnmounted(() => hentikanPeriksa?.())

// Tablet guru yang diputar melewati 1024 piksel berganti dari nav bawah ke
// bilah samping. Pilnya baru bisa ditaruh sesudah bilahnya tergambar.
watch(layarLg, () => nextTick(taruhUlang))

// Nav bawah sembunyi selama papan ketik HP terbuka, lihat layar.js.
const navTampil = computed(() => navBawah.value && ! papanKetikTerbuka.value)

// Di HP bilah bisa ditutup dengan menggeser ke kiri, dan bilahnya mengikuti
// jari. Geseran baru dianggap mendatar sesudah 10 piksel, supaya menggulir
// menu ke bawah tidak ikut menggeser bilah. Dilepas lewat sepertiga lebar
// atau dengan sentakan cepat, bilahnya menutup. Membuka dari tepi layar
// sengaja tidak ada, karena tepi kiri HP Android dipakai gerakan kembali.
const geser = ref(null)
let sentuh = null

function mulaiSentuh(peristiwa) {
    if (layarLebar() || bilahTertutup.value) {
        return
    }

    const jari = peristiwa.touches[0]
    sentuh = { x: jari.clientX, y: jari.clientY, waktu: peristiwa.timeStamp, mendatar: null }
}

function gerakSentuh(peristiwa) {
    if (! sentuh) {
        return
    }

    const jari = peristiwa.touches[0]
    const dx = jari.clientX - sentuh.x
    const dy = jari.clientY - sentuh.y

    if (sentuh.mendatar === null) {
        if (Math.abs(dx) < 10 && Math.abs(dy) < 10) {
            return
        }

        sentuh.mendatar = Math.abs(dx) > Math.abs(dy)
    }

    if (sentuh.mendatar) {
        geser.value = Math.min(0, dx)
    }
}

function akhirSentuh(peristiwa) {
    if (! sentuh) {
        return
    }

    const dx = geser.value ?? 0
    const kecepatan = dx / Math.max(1, peristiwa.timeStamp - sentuh.waktu)

    sentuh = null
    geser.value = null

    if (dx < -96 || (dx < -24 && kecepatan < -0.4)) {
        aturBilah(true)
    }
}

// Di HP tombol celah aksi pindah dari bilah atas ke baris pertama isi, yang
// ikut tergulir. Dulu tombolnya turun ke baris kedua bilah atas yang
// menempel dan memakan sampai 160 piksel layar HP. Layar siswa tidak berubah.
const aksiDiAtas = layarSm

// Di layar sempit bilah yang terbuka menutupi halaman tujuan, jadi ia
// menutup begitu orang memilih menu. Di layar lebar ia tetap, karena tidak
// menutupi apapun. Ditutup saat butir ditekan, bukan dengan mengawasi
// alamat, karena tiap halaman Inertia memasang ulang tata letak ini dan
// pengawas di tata letak yang baru tidak pernah melihat alamatnya berubah.
function pilihMenu(peristiwa, urut = null) {
    // Ctrl atau Shift membuka tab lain, jadi halaman ini tidak pindah.
    const tabLain = peristiwa && (peristiwa.ctrlKey || peristiwa.metaKey || peristiwa.shiftKey || peristiwa.button !== 0)

    if (urut !== null && ! tabLain) {
        urutWarna.value = urut
        taruhPil(daftarMenu.value?.querySelector('[data-urut="' + urut + '"]'), true)
    } else if (! tabLain) {
        // Akun saya di blok bawah beralas bg-white sendiri, bukan pil. Tanpa
        // ini pil tertinggal di butir menu lama dan ada dua benda putih
        // sekaligus selama halaman berjalan.
        urutWarna.value = null
        taruhPil(null)
    }

    if (! tabLain && ! layarLebar()) {
        aturBilah(true)
    }
}

// Soal setengah jadi tidak boleh tertinggal di PC lab yang dipakai
// bergantian, jadi drafnya ikut dibuang.
function keluar() {
    buangSemuaDraf()
    router.post('/keluar')
}

// Kabar berhasil melayang di pojok lalu hilang sendiri, supaya simpan
// otomatis tidak mendorong isi halaman turun naik. Objek props diganti di
// setiap respons, jadi "Tersimpan." yang sama dua kali tetap muncul lagi.
//
// Pesan kuning sengaja tidak ikut melayang. Isinya perintah yang harus
// dibaca, misalnya paket sudah dikunci, jadi muncul sebagai kartu yang baru
// hilang setelah ditutup.
const kabar = ref(null)
const pesan = ref(null)
// Alamat tombol Urungkan, misalnya sesudah soal dikeluarkan dari paket.
// Kabarnya bertahan 8 detik supaya sempat ditekan.
const urungkan = ref(null)
let jedaKabar = null

watch(() => halaman.props, (props) => {
    if (props.pesan) {
        pesan.value = props.pesan
    }

    if (! props.berhasil) {
        return
    }

    kabar.value = props.berhasil
    urungkan.value = props.urungkan ?? null
    clearTimeout(jedaKabar)
    // Pesan panjang seperti "Cetak ulang kartunya" butuh waktu dibaca.
    jedaKabar = setTimeout(() => (kabar.value = null), urungkan.value ? 8000 : Math.max(3000, props.berhasil.length * 80))
}, { immediate: true })

function tekanUrungkan() {
    const alamat = urungkan.value

    kabar.value = null
    urungkan.value = null
    router.post(alamat, {}, { preserveScroll: true })
}
</script>

<template>
    <!-- Kelas rapi memasang kartu dan sudut gaya menu putih di app.css untuk
         semua peran, termasuk beranda dan layar selesai siswa sejak 28
         November 2026. Kelas staf hanya latar dan mode gelap. -->
    <div class="rapi min-h-screen" :class="{ staf: adaMenu }">
        <!-- Latar gelap hanya di layar sempit, tempat bilah menutupi halaman.
             Menekannya sama dengan menekan tombol buka tutup. -->
        <Transition
            enter-from-class="opacity-0"
            leave-to-class="opacity-0"
            enter-active-class="transition-opacity duration-320 ease-laci motion-reduce:transition-none"
            leave-active-class="transition-opacity duration-200 ease-tarik motion-reduce:transition-none"
        >
            <div
                v-if="pakaiBilah && ! bilahTertutup"
                class="fixed inset-0 z-30 bg-black/40 lg:hidden"
                :style="geser !== null ? { opacity: 1 + geser / 288, transition: 'none' } : null"
                @click="aturBilah(true)"
            />
        </Transition>

        <!-- Satu tombol buka tutup berupa ikon tiga garis, keputusan pemilik
             produk 6 Desember 2026 yang membatalkan ubin singkatan sekolah 4
             Desember. Letaknya sama dengan pengganjal di kepala bilah dan di
             bilah atas. Paling depan di urutan Tab. -->
        <button
            v-if="pakaiBilah"
            type="button"
            class="fixed top-4 left-2 z-45 flex size-12 items-center justify-center rounded-xl text-slate-700 hover:bg-white hover:text-slate-900"
            aria-controls="bilah-samping"
            :aria-expanded="! bilahTertutup"
            :aria-label="bilahTertutup ? 'Tampilkan menu' : 'Sembunyikan menu'"
            :title="bilahTertutup ? 'Tampilkan menu' : 'Sembunyikan menu'"
            @click="aturBilah(! bilahTertutup)"
        >
            <Ikon nama="menu" kelas="h-6 w-6" />
        </button>

        <!-- Hanya melebar dan menyempit: 64 ke 288 piksel di layar lebar, 0
             ke 288 di HP. Tulisan memudar lewat teks-bilah selama ringkas,
             dan tidak ada yang bergerak naik turun. Di HP yang tertutup ia
             inert, jadi Tab tidak masuk ke tautan yang tidak terlihat. Deret
             ikon di layar lebar tidak boleh inert, karena tetap dipakai.
             Selama digeser jari, gaya sebaris mengalahkan kelas transisi
             supaya bilah menempel di jari. -->
        <aside
            v-if="pakaiBilah"
            id="bilah-samping"
            class="fixed inset-y-0 left-0 z-40 flex touch-pan-y flex-col overflow-hidden border-r border-slate-200 bg-langit transition-[width,transform]"
            :class="[gerak, bilahTertutup ? 'bilah-ringkas w-0 lg:w-16' : 'w-72']"
            :style="geser !== null ? { transform: 'translateX(' + geser + 'px)', transition: 'none' } : null"
            :inert="bilahTertutup && ! layarLg"
            @touchstart.passive="mulaiSentuh"
            @touchmove.passive="gerakSentuh"
            @touchend="akhirSentuh"
            @touchcancel="akhirSentuh"
        >
            <!-- Biru muda pucat tetap untuk semua sekolah sejak 6 Desember 2026,
                 lewat token langit, bukan warna sekolah. Tulisannya kelas slate
                 biasa, jadi ikut terbalik sendiri di mode gelap.

                 Nama sekolah dan peran hanya di sini, tidak di bilah atas,
                 keputusan pemilik produk 1 Oktober 2026. Tingginya dipatok
                 h-20, sama dengan bilah atas halaman, supaya keduanya segaris
                 dan nama dua baris tidak rapat ke tepi atas layar. Jarak
                 kelompok dan kaki bilah sengaja rapat supaya menu operator
                 muat di tinggi 720. -->
            <div class="flex h-20 shrink-0 items-center gap-3 px-2">
                <!-- Tempat tombol buka tutup yang melayang di atasnya. -->
                <span class="h-12 w-12 shrink-0" aria-hidden="true" />

                <!-- Sengaja tanpa logo, karena ubin logo menghimpit nama
                     sekolah. Logo tetap tampil di layar masuk. Lebarnya
                     dipatok supaya nama dua baris tidak terlipat ulang
                     selama bilah melebar. -->
                <div class="teks-bilah w-52 shrink-0">
                    <p class="line-clamp-2 text-base leading-tight font-semibold text-slate-900" :title="merek.nama">
                        {{ merek.nama }}
                    </p>
                    <p class="mt-0.5 truncate text-sm leading-tight text-slate-500" :title="pengguna.nama">
                        {{ pengguna.nama }}
                    </p>
                </div>
            </div>

            <nav class="grow overflow-x-hidden overflow-y-auto px-2 pt-1 pb-2">
                <div ref="daftarMenu" class="relative">
                    <!-- Lebarnya dikurangi tepi kiri, jadi tepi kanan pil selalu
                         tepi daftar walaupun ia menjorok ke butir anak. -->
                    <div
                        v-if="pil"
                        class="pointer-events-none absolute top-0 left-0 rounded-tombol bg-merek-700"
                        :class="pil.meluncur ? 'transition-[transform,width] duration-320 ease-laci motion-reduce:transition-none' : ''"
                        :style="{
                            height: pil.tinggi + 'px',
                            width: 'calc(100% - ' + pil.kiri + 'px)',
                            transform: 'translate(' + pil.kiri + 'px, ' + pil.atas + 'px)',
                        }"
                        aria-hidden="true"
                    />

                    <div v-for="(satu, urutan) in menu" :key="urutan" :class="urutan > 0 ? 'mt-1' : ''">
                        <!-- Butir induk berikon, keputusan pemilik produk 6
                             Desember 2026, mirip aplikasi TKA. Diketuk membuka
                             anaknya di bawah. Di deret ikon anaknya tidak
                             tampil, dan mengetuk induk membuka bilah beserta
                             kelompoknya. Butir wajib relative supaya di atas
                             pil, dan data-induk-aktif menampung pil selama
                             anaknya tersembunyi. -->
                        <button
                            v-if="satu.judul"
                            type="button"
                            class="butir-bilah relative flex min-h-11 w-full items-center gap-3 rounded-tombol px-3 py-2 text-base whitespace-nowrap lg:min-h-10"
                            :class="indukDiPil(satu)
                                ? 'font-semibold text-white'
                                : adaWarna(satu)
                                    ? 'font-semibold text-slate-900 hover:bg-white'
                                    : 'text-slate-700 hover:bg-white hover:text-slate-900'"
                            :title="bilahTertutup ? satu.judul : undefined"
                            :data-induk-aktif="adaHalaman(satu) ? '' : undefined"
                            :aria-expanded="terbuka(satu)"
                            :aria-controls="'kelompok-' + urutan"
                            @click="alihKelompok(satu)"
                        >
                            <Ikon
                                :nama="satu.ikon ?? 'lainnya'"
                                :kelas="'h-6 w-6 shrink-0' + (adaWarna(satu) && ! indukDiPil(satu) ? ' text-merek-700' : '')"
                            />

                            <span class="teks-bilah shrink-0">{{ satu.judul }}</span>

                            <span class="teks-bilah ml-auto flex shrink-0">
                                <Ikon nama="panah" :kelas="'h-4 w-4 transition-[rotate] motion-reduce:transition-none' + (terbuka(satu) ? ' rotate-90' : '')" />
                            </span>
                        </button>

                        <!-- Anak menjorok dengan garis tuntun dan titik, tanpa
                             ikon. Garisnya border, bukan elemen absolute, supaya
                             offsetParent butir tetap daftarMenu dan pil tetap
                             tepat letaknya. -->
                        <Transition enter-from-class="opacity-0" enter-active-class="transition-opacity duration-150 ease-muncul motion-reduce:transition-none">
                        <ul
                            v-show="terbuka(satu)"
                            :id="'kelompok-' + urutan"
                            class="space-y-1"
                            :class="satu.judul ? 'mt-1 ml-6 border-l border-slate-300 pl-2' : ''"
                        >
                            <li v-for="butir in satu.butir" :key="butir.alamat">
                                <!-- 40 piksel di layar lebar supaya deret ikon
                                     operator muat di tinggi 720 piksel. Di layar
                                     sempit tetap 44 karena dipakai jari.
                                     Butir yang sedang dibuka duduk di atas pil
                                     biru warna sekolah bertulisan putih, supaya
                                     letak orang terbaca sekilas.
                                     Warnanya dari urutWarna supaya berganti
                                     seketika saat diklik, tetapi aria-current tetap
                                     dari server karena itu halaman yang sungguhan
                                     dibuka, dan butirAktif mencarinya untuk
                                     menaruh pil. -->
                                <Link
                                    :href="butir.alamat"
                                    class="butir-bilah relative flex min-h-11 w-full items-center gap-3 rounded-tombol px-3 py-2 text-base whitespace-nowrap lg:min-h-10"
                                    :class="butir.urut === urutWarna
                                        ? 'font-semibold text-white'
                                        : 'text-slate-700 hover:bg-white hover:text-slate-900'"
                                    :title="bilahTertutup ? butir.nama : undefined"
                                    :data-urut="butir.urut"
                                    :aria-current="butir.sedang ? 'page' : undefined"
                                    @click="pilihMenu($event, butir.urut)"
                                >
                                    <span
                                        v-if="satu.judul"
                                        class="size-1.5 shrink-0 rounded-full"
                                        :class="butir.urut === urutWarna ? 'bg-white' : 'bg-slate-400'"
                                        aria-hidden="true"
                                    />
                                    <Ikon
                                        v-else
                                        :nama="butir.ikon"
                                        kelas="h-6 w-6 shrink-0"
                                    />

                                    <span class="teks-bilah shrink-0">{{ butir.nama }}</span>
                                </Link>
                            </li>
                        </ul>
                        </Transition>
                    </div>
                </div>
            </nav>

            <div class="space-y-1 px-2 pt-1 pb-3">
                <!-- Guru boleh mengganti kata sandi dari tabel akun guru.
                     Sengaja di blok akun, bukan butir menu, supaya menu guru
                     tidak bertambah lagi, sesuai PRD 11.5. -->
                <Link
                    v-if="pengguna.peran === 'guru'"
                    href="/guru/akun"
                    class="butir-bilah flex min-h-11 w-full items-center gap-3 rounded-tombol px-3 py-2 text-base whitespace-nowrap lg:min-h-10"
                    :class="halaman.url.startsWith('/guru/akun')
                        ? 'bg-merek-700 font-semibold text-white'
                        : 'text-slate-700 hover:bg-white hover:text-slate-900'"
                    :title="bilahTertutup ? 'Akun saya' : undefined"
                    @click="pilihMenu"
                >
                    <Ikon nama="guru" kelas="h-6 w-6 shrink-0" />
                    <span class="teks-bilah shrink-0">Akun saya</span>
                </Link>

                <button
                    type="button"
                    class="butir-bilah flex min-h-11 w-full items-center gap-3 rounded-tombol px-3 py-2 text-base font-medium whitespace-nowrap text-red-700 hover:bg-white hover:text-red-800"
                    :title="bilahTertutup ? 'Keluar' : undefined"
                    @click="keluar"
                >
                    <Ikon nama="keluar" kelas="h-6 w-6 shrink-0" />
                    <span class="teks-bilah shrink-0">Keluar</span>
                </button>
            </div>
        </aside>

        <div
            class="flex min-h-screen flex-col transition-[padding]"
            :class="[gerak, pakaiBilah ? (bilahTertutup ? 'lg:pl-16' : 'lg:pl-72') : '', { 'pb-16': navBawah }]"
        >
            <!-- Bilah atas halaman, selalu tampil dan menempel di atas, atas
                 permintaan pemilik produk 1 Oktober 2026. Untuk staf isinya
                 tombol buka tutup selama bilah samping tertutup, lalu judul
                 halaman di kanan, tanpa nama sekolah. Tingginya minimal h-20,
                 sama dengan kepala bilah, supaya keduanya segaris. Siswa tidak
                 punya menu, jadi untuknya tetap ada logo, nama sekolah, dan
                 tombol Keluar.

                 Guru di HP tidak punya bilah samping, jadi bilah atasnya
                 membawa warna sekolah sendiri: garis tipis di atas, bulatan
                 huruf awal, lalu nama sekolah dan judul rata kiri. Keputusan
                 pemilik produk 11 Oktober 2026, karena tanpa itu layar guru
                 di HP putih semua dan terasa kaku.

                 Sejak 27 November 2026 bilah atas staf tembus pandang tanpa
                 garis bawah lewat kepala-staf, dengan judul besar rata kiri
                 yang sejajar dengan isi halaman. Tetap menempel, jadi celah
                 samping yang menempel dan scroll-mt-24 tidak berubah. -->
            <header class="kepala-halaman sticky top-0 z-20" :class="adaMenu ? 'kepala-staf' : 'border-b border-slate-200 bg-white'">
                <div v-if="navBawah" class="h-1 bg-merek-700" aria-hidden="true" />

                <!-- 80 piksel, sama dengan kepala bilah samping. Siswa 79
                     ditambah garis bawah 1 piksel. Jarak antar isi dirapatkan
                     di HP supaya tombol buka tutup, judul, dan satu tombol muat
                     dalam satu baris. Guru di HP cukup 64 piksel, karena tidak
                     ada kepala bilah yang perlu disejajarkan. Baris judul staf
                     selebar dan sejajar dengan main, supaya judul segaris dengan isi
                     yang di tengah. -->
                <div
                    class="flex flex-wrap items-center gap-y-2 py-2"
                    :class="[
                        navBawah
                            ? 'min-h-16 gap-x-3 px-4 sm:px-6'
                            : ['gap-x-2 sm:gap-x-4', adaMenu ? 'min-h-20 pr-4 pl-2 sm:px-6 xl:px-10' : 'min-h-[79px] px-4 sm:px-6'],
                        adaMenu ? ['mx-auto w-full', lebarIsi()] : '',
                    ]"
                >
                    <div v-if="! pakaiBilah || bilahTertutup" class="flex shrink-0 items-center gap-3" :class="{ 'lg:hidden': pakaiBilah }">
                        <!-- Tempat tombol buka tutup yang melayang di atasnya,
                             hanya di HP. Di layar lebar tombolnya duduk di
                             deret ikon. -->
                        <span v-if="pakaiBilah" class="h-12 w-12 shrink-0" aria-hidden="true" />

                        <!-- Guru dengan nav bawah tidak punya tombol tiga
                             garis. Tempatnya dipakai Akun saya, supaya nav
                             bawah tidak bertambah lagi, sesuai PRD 11.5. Keluar
                             ada di halaman itu. Bentuknya bulatan huruf awal
                             nama, dan bercincin selama halamannya dibuka. -->
                        <Link
                            v-if="navBawah"
                            href="/guru/akun"
                            class="flex size-11 shrink-0 items-center justify-center rounded-full bg-merek-700 text-lg font-semibold text-white"
                            :class="{ 'ring-2 ring-merek-200 ring-offset-2': halaman.url.startsWith('/guru/akun') }"
                            aria-label="Akun saya"
                            title="Akun saya"
                            :aria-current="halaman.url.startsWith('/guru/akun') ? 'page' : undefined"
                        >
                            {{ hurufAwal }}
                        </Link>

                        <img v-if="merek.logo && ! adaMenu" :src="merek.logo" alt="" class="h-8 w-8 shrink-0 object-contain">

                        <!-- Hanya siswa, dan hanya di layar lebar. Di HP
                             tempatnya dipakai judul halaman. -->
                        <div v-if="! adaMenu" class="hidden w-52 min-w-0 border-r border-slate-200 pr-4 sm:block lg:w-auto lg:max-w-md xl:max-w-xl">
                            <p class="truncate text-base font-semibold" :title="merek.nama">{{ merek.nama }}</p>
                            <p class="truncate text-base text-slate-600" :title="pengguna.nama">{{ pengguna.nama }} · {{ pengguna.sebutan }}</p>
                        </div>
                    </div>

                    <!-- Judul tanpa ubin ikon. Staf rata kiri dan text-2xl
                         sejak 27 November 2026, membatalkan rata kanan 1
                         Oktober 2026. Siswa tetap rata kanan. Ia mengalah dan
                         terpotong kalau sempit, tetapi tidak di bawah 128
                         piksel. Kalau tombolnya lebih lebar, tombolnya yang
                         turun ke baris kedua. Pil keadaan seperti tenggat
                         duduk di samping judul. Guru di HP punya nama sekolah
                         di atas judul, keputusan pemilik produk 11 Oktober
                         2026. -->
                    <div class="flex min-w-32 flex-1" :class="{ 'justify-end': ! adaMenu }">
                        <div class="min-w-0" :class="{ 'text-right': ! adaMenu }">
                            <p v-if="atasJudul" class="truncate text-sm text-slate-600" :title="atasJudul">{{ atasJudul }}</p>
                            <p v-else-if="navBawah" class="truncate text-sm text-slate-600" :title="merek.nama">{{ merek.nama }}</p>

                            <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-0.5" :class="{ 'justify-end': ! adaMenu }">
                                <!-- Judul staf boleh dua baris dan sedikit lebih
                                     kecil di HP, supaya nama paket yang panjang
                                     tidak terpotong titik tiga. -->
                                <h1
                                    class="min-w-0 font-bold tracking-tight"
                                    :class="adaMenu
                                        ? ['line-clamp-2 text-xl leading-tight wrap-break-word', atasJudul ? 'sm:text-3xl' : 'sm:text-2xl']
                                        : 'truncate text-lg leading-snug'"
                                    :title="judul"
                                >
                                    {{ judul }}
                                </h1>
                                <slot name="status" />
                            </div>
                            <p v-if="keterangan" class="hidden truncate text-slate-600 sm:block" :class="adaMenu ? 'text-sm' : 'text-base'" :title="keterangan">
                                {{ keterangan }}
                            </p>
                        </div>
                    </div>

                    <!-- Boleh pindah baris dan terlipat kalau tombolnya lebih
                         lebar dari layar, kalau tidak halaman bisa digeser ke
                         samping di HP. -->
                    <div v-if="$slots.aksi && (aksiDiAtas || ! adaMenu)" class="flex max-w-full flex-wrap items-center gap-2">
                        <slot name="aksi" />
                    </div>

                    <!-- Mode gelap, hanya staf, keputusan pemilik produk 27
                         November 2026. Di bilah atas, bukan bilah samping,
                         karena menu operator sudah pas di tinggi 720 dan guru
                         di HP tidak punya bilah samping. -->
                    <!-- Kotak nama di kanan atas beranda guru sejak 4 Desember
                         2026, hanya layar lebar. Di HP guru sudah punya
                         bulatan Akun saya di kiri. -->
                    <div v-if="$slots.profil" class="hidden shrink-0 lg:flex">
                        <slot name="profil" />
                    </div>

                    <button
                        v-if="adaMenu"
                        type="button"
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900"
                        :aria-label="gelap ? 'Mode terang' : 'Mode gelap'"
                        :title="gelap ? 'Mode terang' : 'Mode gelap'"
                        @click="gantiTema"
                    >
                        <Ikon :nama="gelap ? 'matahari' : 'bulan'" kelas="h-6 w-6" />
                    </button>

                    <button
                        v-if="! adaMenu"
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil shrink-0"
                        @click="keluar"
                    >
                        Keluar
                    </button>
                </div>
            </header>

            <!-- Pita warna sekolah seperti layar masuk, dipakai layar siswa
                 sejak 10 Oktober 2026. Kartu pertama menumpang tepi bawahnya
                 lewat margin negatif di <main>, jadi halaman tidak menulis
                 margin negatif sendiri. -->
            <div v-if="$slots.pita" class="pita-bulatan">
                <div class="mx-auto w-full px-4 pt-6 pb-20 sm:px-6 xl:px-10" :class="lebarIsi()">
                    <slot name="pita" />
                </div>
            </div>

            <!-- Isi di tengah. Sempat rata kiri mengikuti pratinjau menu putih,
                 lalu dikembalikan ke tengah di hari yang sama 27 November 2026
                 karena layar 1920 menyisakan separuh kanan kosong. -->
            <main
                class="mx-auto w-full grow px-4 py-6 sm:px-6 lg:py-8 xl:px-10"
                :class="[lebarIsi(), { 'relative -mt-20 lg:-mt-22': $slots.pita }]"
            >
                <p
                    v-if="halaman.props.pengumuman"
                    class="mb-6 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-base text-blue-900"
                >
                    {{ halaman.props.pengumuman }}
                </p>

                <div v-if="$slots.aksi && ! aksiDiAtas && adaMenu" class="-mt-2 mb-4 flex flex-wrap items-center gap-2">
                    <slot name="aksi" />
                </div>

                <div v-if="$slots.samping" class="gap-8 xl:flex xl:items-start xl:gap-12">
                    <div class="min-w-0 grow">
                        <slot />
                    </div>

                    <aside
                        class="mt-8 shrink-0 space-y-6 xl:mt-0 xl:w-72 2xl:w-80"
                        :class="{ 'xl:sticky xl:top-24': sampingMenempel }"
                    >
                        <slot name="samping" />
                    </aside>
                </div>

                <slot v-else />
            </main>

            <!-- Bilah bawah yang menempel, untuk ringkasan dan tombol maju
                 seperti Lanjut dan Ajukan. Jangan membuat bilah bawah fixed
                 sendiri di halaman, pakai celah ini. Di HP guru ia duduk
                 tepat di atas nav bawah, dan turun ke dasar selama nav
                 sembunyi karena papan ketik terbuka. -->
            <div
                v-if="$slots.kaki"
                v-show="kakiSaatMengetik || ! papanKetikTerbuka"
                class="sticky z-20 border-t border-slate-200 bg-white shadow-[0_-8px_24px_-16px_rgb(15_23_42/0.3)]"
                :class="navTampil ? 'bottom-16' : 'bottom-0'"
            >
                <div class="mx-auto w-full px-4 py-3 sm:px-6 xl:px-10" :class="lebarIsi()">
                    <slot name="kaki" />
                </div>
            </div>
        </div>

        <!-- Nav bawah guru di bawah 1024 piksel. Putih dengan ikon aktif di
             pil biru muda, pilihan pemilik produk 11 Oktober 2026 sesudah
             versi biru tua seperti bilah samping ditolak di hari yang sama.
             Garis atasnya juga yang memisahkan nav dari bilah kaki putih.
             Pilnya tidak meluncur, karena butirnya bersebelahan. Warna
             berganti saat diklik lewat urutWarna, bukan pilihMenu, karena
             pilihMenu menyimpan keadaan bilah samping yang dipakai di laptop.
             Kolom isi diberi pb-16 supaya baris terakhir tidak tertutup. -->
        <nav
            v-if="navBawah"
            v-show="! papanKetikTerbuka"
            class="fixed inset-x-0 bottom-0 z-30 flex h-16 border-t border-slate-200 bg-white"
            aria-label="Menu"
        >
            <Link
                v-for="butir in menu.flatMap((satu) => satu.butir)"
                :key="butir.alamat"
                :href="butir.alamat"
                class="butir-bilah flex min-w-0 flex-1 flex-col items-center justify-center gap-1 px-1"
                :class="butir.urut === urutWarna
                    ? 'font-semibold text-merek-800'
                    : 'font-medium text-slate-600 hover:text-slate-900'"
                :aria-current="butir.sedang ? 'page' : undefined"
                @click="urutWarna = butir.urut"
            >
                <span
                    class="flex h-8 w-14 items-center justify-center rounded-tombol"
                    :class="{ 'bg-merek-100 text-merek-700': butir.urut === urutWarna }"
                >
                    <Ikon :nama="butir.ikon" kelas="h-6 w-6" />
                </span>

                <span class="max-w-full truncate text-xs leading-4">{{ butir.nama }}</span>
            </Link>
        </nav>

        <!-- Di tengah bawah, karena tombol Lanjut dan Ajukan ada di kanan
             bawah dan judul halaman di atas. Di HP guru naik di atas nav
             bawah. -->
        <div
            class="pointer-events-none fixed inset-x-4 z-50 flex justify-center"
            :class="navBawah ? 'bottom-22' : 'bottom-6'"
            role="status"
        >
            <Transition
                enter-from-class="translate-y-2 opacity-0"
                leave-to-class="translate-y-2 opacity-0"
                enter-active-class="transition duration-200 ease-out motion-reduce:transition-none"
                leave-active-class="transition duration-300 ease-in motion-reduce:transition-none"
            >
                <p
                    v-if="kabar"
                    class="flex items-center gap-2 rounded-xl bg-emerald-800 px-4 py-3 text-base font-medium text-white shadow-lg"
                >
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path
                            fill-rule="evenodd"
                            d="M16.7 5.3a1 1 0 0 1 0 1.4l-7.5 7.5a1 1 0 0 1-1.4 0L3.3 9.7a1 1 0 1 1 1.4-1.4l3.8 3.8 6.8-6.8a1 1 0 0 1 1.4 0Z"
                            clip-rule="evenodd"
                        />
                    </svg>
                    {{ kabar }}
                    <!-- Hanya tombol ini yang bisa diketuk. Kabarnya sendiri
                         tetap tembus supaya tidak menghalangi halaman.
                         Tombolnya putih, karena tindakan tidak pernah hijau. -->
                    <button
                        v-if="urungkan"
                        type="button"
                        class="pointer-events-auto ml-2 min-h-11 rounded-tombol bg-white px-3 font-semibold text-slate-900 hover:bg-slate-100"
                        @click="tekanUrungkan"
                    >
                        Urungkan
                    </button>
                </p>
            </Transition>
        </div>

        <KartuPopup v-if="pertanyaan" @tutup="jawabPertanyaan(false)">
            <p class="text-base">{{ pertanyaan.isi }}</p>
            <p v-if="pertanyaan.tahan" id="keterangan-tahan" class="mt-2 text-sm text-slate-600">Tekan dan tahan tombol {{ pertanyaan.tombol }} sampai penuh.</p>

            <template #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="jawabPertanyaan(false)">{{ pertanyaan.batal }}</button>
                <TombolTahan v-if="pertanyaan.tahan" :tulisan="pertanyaan.tombol" keterangan="keterangan-tahan" @selesai="jawabPertanyaan(true)" />
                <button
                    v-else
                    type="button"
                    class="tombol"
                    :class="pertanyaan.bahaya ? 'tombol-bahaya' : 'tombol-utama'"
                    @click="jawabPertanyaan(true)"
                >
                    {{ pertanyaan.tombol }}
                </button>
            </template>
        </KartuPopup>

        <KartuPopup v-else-if="pesan" @tutup="pesan = null">
            <p class="border-l-4 border-amber-400 pl-4 text-base text-slate-900">{{ pesan }}</p>

            <template #tombol>
                <button type="button" class="tombol tombol-utama" @click="pesan = null">
                    Mengerti
                </button>
            </template>
        </KartuPopup>

        <KartuPembaruan v-else-if="kartuPembaruan" :key="kartuPembaruan.pembaruan.versi + kartuPembaruan.baru" :isi="kartuPembaruan.isi" :wajib="kartuPembaruan.baru" @tutup="tutupPembaruan" />

        <KartuPopup v-else-if="kartuDikembalikan" :key="kartuDikembalikan.kunci" @tutup="tutupDikembalikan(false)">
            <p class="text-lg font-semibold text-slate-900">Paket dikembalikan operator</p>
            <p class="mt-1 text-base text-slate-700">{{ kartuDikembalikan.nama }}</p>
            <p
                v-if="kartuDikembalikan.catatan"
                class="mt-3 whitespace-pre-line border-l-4 border-red-400 pl-4 text-base text-slate-900"
            >{{ kartuDikembalikan.catatan }}</p>

            <template #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="tutupDikembalikan(false)">
                    Nanti
                </button>
                <button type="button" class="tombol tombol-utama" @click="tutupDikembalikan(true)">
                    Perbaiki paket
                </button>
            </template>
        </KartuPopup>
    </div>
</template>
