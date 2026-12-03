// Halaman ujian yang masih terlihat tetapi tidak lagi dipegang siswa,
// keputusan pemilik produk 30 November 2026: jendela melayang, layar dibelah
// dua, Chrome yang dijadikan jendela kecil, layar notifikasi, Gemini, atau
// tombol Windows di PC lab. Halamannya tidak tersembunyi dan tidak lepas dari
// layar penuh, jadi dulu tidak terbaca keluar halaman. Halaman web tidak bisa
// melarangnya, hanya tahu.
//
// Peristiwa blur di Ujian.vue menangkapnya seketika. Pemeriksa ini dipanggil
// tiap detik untuk yang tidak memberi peristiwa apa pun, misalnya HP yang
// dibuka kuncinya oleh pengawas padahal jendela melayangnya masih terbuka, atau
// layar yang dibelah tanpa merebut pegangan.

// Jendela yang tinggal kurang dari ini dibanding ukuran terbesarnya berarti
// dibelah atau dikecilkan. Bilah alamat Chrome Android yang muncul dan hilang
// sekitar 8 persen, layar dibelah dua sekitar separuh.
const BATAS_LUAS = 0.8

// Dua detik berturut, supaya peralihan sesaat seperti papan ketik yang sedang
// menutup atau HP yang diputar tidak mengunci.
const BERTURUT = 2

// aktif false untuk iPhone, 2 Desember 2026. Siswa iPhone terkunci beberapa
// detik setelah soal muncul tanpa menyentuh apa pun, karena bilah alamat
// Safari mengubah tinggi jendela dan pegangannya tidak bisa dipercaya. iPhone
// tidak punya jendela melayang maupun layar dibelah dua, jadi penjaga ini
// tidak menjaga apa pun di sana. Pindah aplikasi tetap mengunci. Perangkat
// lain tetap dijaga walaupun layar penuh dilonggarkan 3 Desember 2026.
export function buatPenjaga({ win = window, dok = document, aktif = true } = {}) {
    if (! aktif) {
        return () => false
    }

    let pernahDipegang = false
    const luasTerbesar = { tegak: 0, datar: 0 }
    let berturut = 0

    return function dilepas(soalTampil) {
        // Titik layar, bukan piksel CSS, supaya Ctrl+ di PC lab dan zoom
        // halaman Chrome Android tidak terbaca mengecil. screen.width tidak
        // dipakai untuk luas karena tidak ikut berubah saat halaman diperbesar.
        const rasio = win.devicePixelRatio || 1
        const luas = win.innerWidth * win.innerHeight * rasio * rasio
        const dipegang = dok.hasFocus()

        // Ukuran terbesar dicatat per arah layar sejak layar penuh dilonggarkan
        // 3 Desember 2026. Tanpa layar penuh, bilah alamat dan bilah status
        // memakan bagian besar tinggi layar mendatar, jadi HP yang hanya
        // diputar bisa terbaca mengecil. Arahnya dari layar fisik, yang tidak
        // berubah saat jendelanya dibelah atau dikecilkan.
        const arah = win.screen?.width > win.screen?.height ? 'datar' : 'tegak'

        luasTerbesar[arah] = Math.max(luasTerbesar[arah], luas)

        if (dipegang) {
            pernahDipegang = true
        }

        // Kartu Mulai mengerjakan dan layar terkunci tidak berisi soal, dan
        // peralihan dari kartu ke soal tidak boleh terbaca mengecil.
        if (! soalTampil) {
            berturut = 0

            return false
        }

        // Papan ketik HP lama mengecilkan jendela, jadi selama kotak tulis
        // dipegang ukurannya tidak dibaca.
        const mengetik = ['INPUT', 'TEXTAREA'].includes(dok.activeElement?.tagName)
        const mengecil = ! mengetik && luas < luasTerbesar[arah] * BATAS_LUAS

        // Peramban yang tidak pernah melapor dipegang, misalnya sebagian
        // WebView di dalam aplikasi lain, tidak boleh mengunci semua siswanya.
        berturut = (pernahDipegang && ! dipegang) || mengecil ? berturut + 1 : 0

        return berturut >= BERTURUT
    }
}
