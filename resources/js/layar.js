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
