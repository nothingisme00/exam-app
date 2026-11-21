import { ref } from 'vue'

// Satu sumber untuk batas HP dan layar lebar di JavaScript, sama dengan
// awalan sm: di Tailwind (640 piksel). Dipakai tata letak dan halaman yang
// harus menggambar sesuatu di tempat berbeda di HP, bukan sekadar
// menyembunyikannya lewat kelas.
//
// Dipasang sekali di tingkat modul. Nilainya sudah benar sebelum halaman
// pertama tergambar, jadi tidak ada yang melompat sesudah halaman tampil.
const media = window.matchMedia('(min-width: 40rem)')

export const layarSm = ref(media.matches)

media.addEventListener('change', (peristiwa) => {
    layarSm.value = peristiwa.matches
})

// Batas layar lebar 1024 piksel, sama dengan lg:. Dipakai bilah samping:
// di atasnya bilah tertutup jadi deret ikon yang tetap bisa dipakai, di
// bawahnya hilang dan inert. Reaktif supaya ikut kalau jendela diubah ukuran.
const mediaLg = window.matchMedia('(min-width: 64rem)')

export const layarLg = ref(mediaLg.matches)

mediaLg.addEventListener('change', (peristiwa) => {
    layarLg.value = peristiwa.matches
})

// Batas 1280 piksel, sama dengan xl:, tempat kolom kanan celah samping mulai
// duduk di samping isi. Dipakai Jadwalkan ujian, yang tombolnya di kartu
// Ringkasan kolom kanan mulai lebar ini dan di bilah bawah di bawahnya.
const mediaXl = window.matchMedia('(min-width: 80rem)')

export const layarXl = ref(mediaXl.matches)

mediaXl.addEventListener('change', (peristiwa) => {
    layarXl.value = peristiwa.matches
})

// Papan ketik HP sedang terbuka, dipakai nav bawah guru supaya sembunyi
// selama mengetik. Di Chrome lama papan ketik mengecilkan jendela, lalu nav
// dan bilah kaki ikut naik di atasnya sampai kotak soal tinggal sejengkal.
// Chrome baru tidak mengecilkan jendela, dan di sana nav memang tertutup
// papan ketik, jadi tidak perlu ditebak.
//
// Ditebak dari tinggi jendela, bukan dari fokus. Kotak soal sudah difokus
// TulisSoal saat halaman dibuka, jadi ketukan guru sesudahnya tidak memicu
// focusin, dan tombol kembali Android menutup papan ketik tanpa melepas
// fokus. Bilah alamat yang muncul dan hilang hanya sekitar 56 piksel, jadi
// batasnya 150. Lebar yang berubah berarti HP diputar, dan patokan tingginya
// diulang dari sana.
let lebarJendela = window.innerWidth
let tinggiPenuh = window.innerHeight

export const papanKetikTerbuka = ref(false)

window.addEventListener('resize', () => {
    if (window.innerWidth !== lebarJendela) {
        lebarJendela = window.innerWidth
        tinggiPenuh = window.innerHeight
    }

    tinggiPenuh = Math.max(tinggiPenuh, window.innerHeight)
    papanKetikTerbuka.value = window.innerHeight < tinggiPenuh - 150
})
