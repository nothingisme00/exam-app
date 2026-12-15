# DESIGN.md — Panduan dan prompt mockup

Aplikasi Ujian Sekolah · pendamping `PRD.md`
Versi 1.0 · 19 September 2026

Berkas ini dipakai dua arah. Ke AI lain sebagai prompt pembuat mockup, dan ke Claude Code nanti sebagai acuan saat menerjemahkan mockup jadi komponen Vue.

---

## 1. Cara memakai berkas ini

**Minta mockup dalam bentuk HTML statis dengan Tailwind CSS, bukan React.** Ini keputusan penting. Aplikasinya memakai Vue 3, jadi mockup React harus ditulis ulang dari nol. Mockup HTML dengan Tailwind bisa disalin hampir apa adanya ke template Vue, karena Vue memakai HTML biasa.

Alat yang cocok: Claude (artifact HTML), v0.dev dengan permintaan eksplisit HTML bukan React, atau AI apapun yang bisa mengeluarkan satu berkas HTML utuh.

**Satu layar satu permintaan.** Jangan meminta tujuh belas layar sekaligus. Hasilnya akan dangkal dan tidak konsisten. Kerjakan berurutan sesuai daftar prioritas di bagian 5.

**Alurnya tiga langkah.** Tempel Prompt Pembuka di bagian 2 sekali di awal percakapan. Lalu tempel prompt layar satu per satu. Setelah tiap layar jadi, periksa dengan daftar di bagian 7 sebelum lanjut.

---

## 2. Prompt pembuka

Tempel blok ini sekali di awal percakapan dengan AI pembuat mockup.

```
Saya sedang membuat mockup tampilan untuk aplikasi ujian sekolah di Indonesia.
Kamu akan membuatkan layar demi layar. Untuk setiap permintaan layar, keluarkan
SATU berkas HTML utuh yang bisa langsung dibuka di browser.

ATURAN KELUARAN
- HTML statis biasa dengan Tailwind CSS lewat CDN. JANGAN React, Vue, atau
  framework apapun. Hasilnya akan disalin ke template Vue, jadi harus HTML murni.
- JavaScript hanya seperlunya untuk memperlihatkan interaksi, misalnya membuka
  panel atau berpindah keadaan. Tanpa pustaka tambahan.
- Semua teks dalam Bahasa Indonesia.
- Isi dengan data contoh yang realistis untuk SMK di Indonesia. Nama siswa
  Indonesia, mata pelajaran nyata, soal yang masuk akal. Jangan Lorem ipsum,
  jangan "Item 1 Item 2".

KONTEKS PRODUK
Aplikasi ujian untuk SMK. Dipakai untuk UTS dan UAS, hanya tiga sampai
empat kali setahun. Lebih dari 500 siswa mengerjakan serentak. Siswa memakai HP
pribadi kelas bawah dan PC lab sekolah. Jaringan sekolah sering terputus.
Penggunanya guru yang tidak akrab teknologi dan siswa yang sedang tegang.

PRINSIP DESAIN
1. Satu layar satu tugas utama. Halaman utama tiap peran menjawab satu
   pertanyaan saja: apa yang harus saya kerjakan sekarang. Bukan dasbor penuh
   kartu statistik.
2. Mobile first. Rancang untuk lebar 360 piksel dulu, baru lebarkan untuk layar
   besar. Patokan perangkat adalah Android RAM 2 GB dengan layar 6 inci.
3. Bahasa Indonesia penuh tanpa istilah teknis. Bukan "sinkronisasi" tapi
   "tersimpan". Bukan "submit" tapi "kumpulkan". Bukan "login" tapi "masuk".
   Bukan "error" tapi kalimat yang menjelaskan apa yang harus dilakukan.
4. Tenang dan berkontras tinggi. Banyak siswa mengerjakan di ruang terang
   dengan kecerahan layar rendah. Hindari abu abu tipis di atas putih.
5. Sedikit pilihan. Satu tombol utama per layar, sisanya kecil dan sekunder.

SISTEM DESAIN (pakai persis ini di semua layar)

Layar staf menu putih sejak 27 November 2026, pilihan pemilik produk, dan
bilahnya putih mengikuti rancangan Opsi A sejak 14 Desember 2026. Untuk
operator, guru, dan superadmin aturan di bawah ditimpa begini: bilah samping
putih dengan butir aktif merek-700 tebal di atas pil merek-50, bilah atas tembus
pandang tanpa garis dengan judul text-2xl sejajar tepi kiri isi yang di tengah, kartu
daftar dan tabel bergaris 1 piksel bersudut 16 piksel dengan bayangan halus,
tombol dan isian 10 piksel, lencana bulat penuh, latar #F6F7FB.

Sejak 28 November 2026 kartu, sudut, dan lencana itu juga dipakai layar siswa
di luar soal: daftar ujian, layar selesai, layar masuk, halaman link pengawas,
dan kartu keadaan di layar ujian (Mulai mengerjakan, Terkunci, Waktu habis,
kotak Kumpulkan). Bilah atas siswa tetap putih padat, latarnya tetap #F3F5F9,
dan tanpa mode gelap. Soal, pilihan jawaban, papan nomor, dan bilah bawah layar
ujian tetap memakai aturan di bawah.

Staf juga punya mode gelap sejak 27 November 2026, lewat tombol bulan di
pojok kanan atas, bawaannya terang. Abu netral, tidak hitam: latar #232427,
kartu #2E2F33, garis #404247, tulisan #E6E6E8, tulisan kedua #AEB0B5. Tombol
utama tetap warna sekolah bertulisan putih. Halaman tidak menulis kelas dark:,
warnanya dibalik sekali di app.css.

Warna. Warna merek ditulis sebagai token di `resources/css/app.css`, sisanya
memakai nama kelas Tailwind bawaan:
- Warna utama: merek-700 (#2A62B8), biru sedang. Hover merek-800. Teks
  di atasnya putih. Latar tipisnya merek-50, garis tepinya merek-200.
- Satu warna tindakan untuk staf dan siswa, lewat kelas tombol-utama, sejak
  keputusan pemilik produk 27 September 2026.
- Sengaja bukan hijau. Di layar siswa hijau emerald berarti tersimpan dan
  terisi, dan tombol Kumpulkan yang hijau gampang terbaca sebagai aman
  padahal tidak bisa dibatalkan.
- Latar halaman: token latar (#F3F5F9), abu kebiruan yang sangat muda.
  Latar kartu dan bilah bawah: putih.
- Warna sekolah dipakai di bilah samping (merek-800) dan di pita
  pita-bulatan (merek-700, dengan motif bulatan lembar jawaban di sisi
  kanan). Pita itu ada di layar masuk, dan sejak 10 Oktober 2026 juga di
  daftar ujian dan layar selesai siswa lewat celah pita di Utama.vue.
  Tulisan di atasnya putih. Hanya tempat tempat itu tampilan boleh berani.
- Daftar ujian siswa berupa kartu tiket sejak 10 Oktober 2026: potongan
  kiri berisi jam mulai, berwarna merek-700 untuk ujian yang bisa dikerjakan
  sekarang dan merek-50 untuk lainnya, lalu tindakannya di bawah garis putus
  putus. Sejak 17 November 2026 kartu tiket hanya untuk ujian sekarang, atau
  ujian terdekat kalau ruangnya belum dibuka. Ujian lain berupa daftar ringkas
  berjudul Berikutnya dan Sudah dikumpulkan, dan token terbuka di dalam kartu
  tiket tanpa bingkai dalam.
- Garis tepi: slate-200 (#E2E8F0).
- Teks utama: slate-900 (#0F172A). Teks sekunder: slate-600 (#475569).
  Jangan memakai slate-400 ke bawah untuk teks yang harus dibaca.
- Berhasil dan tersimpan: emerald-600 (#059669).
- Menunggu dan perlu perhatian: amber-500 (#F59E0B).
- Bahaya dan bermasalah: red-600 (#DC2626). HANYA untuk layar pengawas, guru,
  panitia, dan admin. TIDAK PERNAH muncul di layar siswa saat ujian.

Huruf:
- Isi dan judul memakai satu huruf, Inter, sejak 30 September 2026. Judul
  cukup ditebalkan lewat kelas font-semibold, bukan huruf kedua.
- Di Inter, I besar dan l kecil tergambar sama. Fitur cv05 dan cv08 yang
  membedakannya tidak ada di berkas Fontsource, sudah dicoba. Inter resmi
  yang lengkap sekitar 350 KB, terlalu berat untuk HP siswa.
- Disimpan di server sendiri lewat paket Fontsource dan dibangun Vite ke
  /build/, jadi ikut disimpan service worker. Jangan memuat Google Fonts,
  karena gagal saat jaringan mati di tengah ujian.
- Browser hanya mengunduh potongan latin, sekitar 48 KB sekali lalu
  tersimpan. Sampai hurufnya tiba, teks tampil dengan huruf sistem.
- Ukuran dasar 16 piksel (text-base). Jangan pernah di bawah itu untuk teks
  yang dibaca pengguna, karena browser HP akan memperbesar sendiri saat mengetik
  dan tata letak jadi kacau.
- Teks soal ujian 18 piksel (text-lg) dengan leading-relaxed.

Bentuk dan jarak:
- Sudut agak tegas sejak 1 Oktober 2026, atas permintaan pemilik produk
  yang menilai sudut membulat sebelumnya berlebihan, lalu dinaikkan sedikit
  di hari yang sama. Nilainya ditulis sekali lewat token radius di @theme
  app.css, jadi kelas rounded-lg sampai rounded-4xl di halaman ikut: isian
  dan ubin 6 piksel, kartu, daftar, tabel, dan dialog 8 piksel. Lencana dan
  pil keadaan juga 6 piksel. Tombol 8 piksel sejak 9 Oktober 2026 lewat
  token sendiri rounded-tombol, termasuk kelompok pilihan seperti jenis soal,
  tombol ikon, dan butir menu bilah samping. rounded-full
  hanya untuk bentuk yang memang bulat, misalnya titik status, batang
  kemajuan, dan lingkaran
  pilihan ganda di layar ujian yang dibedakan dari kotak pilihan ganda
  kompleks.
- Judul halaman menyatu dengan bilah atas putih yang menempel di atas dan
  selalu tampil, sejak 1 Oktober 2026 atas permintaan pemilik produk.
  Tingginya 80 piksel, sama dengan kepala bilah samping, supaya garis
  bawahnya segaris. Di kiri tombol tiga garis (hanya saat bilah samping
  tertutup). Untuk staf tanpa nama sekolah dan peran, karena keduanya ada di
  kepala bilah samping, sejak 1 Oktober 2026 atas permintaan pemilik produk.
  Layar siswa tetap menampilkan logo dan nama sekolah. Di kanan judul rata kanan tanpa ubin ikon,
  keterangan di bawahnya (hanya di layar lebar), lalu tombol.
- Pil keadaan seperti tenggat setoran berupa pil kecil di samping judul,
  dalam baris yang sama. Di HP ia turun ke bawah judul kalau tidak muat dan
  boleh terpotong di ujung.
- Di HP judul dan tombol berbagi satu baris, dan
  judulnya terpotong tetapi tidak di bawah 128 piksel. Tombol yang lebih
  lebar turun ke baris kedua. Tombol di bilah atas memakai tombol-kecil,
  bukan selebar layar.
- Celah kaki, untuk ringkasan dan tombol maju seperti Lanjut dan Ajukan,
  menempel di bawah layar. Jangan membuat bilah bawah fixed sendiri di
  halaman.
- Tidak ada teks bergaya tautan, yaitu tulisan biru yang bergaris bawah saat
  disentuh, sejak 5 Oktober 2026 atas permintaan pemilik produk. Kelas
  tautan sudah dihapus. Tindakan pendamping yang tidak boleh berebut
  perhatian memakai tombol sekunder kecil (tombol tombol-sekunder
  tombol-kecil), dan tindakan yang menghapus atau membatalkan memakai
  tombol bahaya kecil (tombol tombol-bahaya tombol-kecil). Satu
  pengecualian: judul kolom tabel yang bisa diurutkan, di halaman Setoran
  soal, tidak berbingkai dan hanya berlatar abu tipis saat disentuh, karena
  kepala tabel berisi deretan kotak sulit dibaca.
- Label dan judul bagian ditulis huruf biasa, bukan huruf kapital, sejak 30
  September 2026. Kecuali judul kolom tabel, yang kapital kecil 12 piksel di
  semua halaman sejak 15 Desember 2026. Huruf kapital kecil abu abu membuat halaman terasa seperti
  formulir kantor.
- Garis tepi yang memisahkan, bukan bayangan. Kartu, daftar, tabel, dan
  tombol semuanya rata tanpa bayangan sejak 3 Oktober 2026, karena pemilik
  produk menilai benda berbayangan terlihat melayang. Token shadow-kartu
  sudah dihapus. Bayangan hanya untuk yang memang berada di atas halaman,
  yaitu kartu popup, kabar hijau berhasil, bilah tombol bawah yang
  menempel, dan daftar kotak pilihan yang terbuka.
- Tombol turun satu piksel saat ditekan dan warnanya berganti halus dalam
  150 milidetik. Semua gerak mati kalau perangkat minta gerakan dikurangi.
- Layar pengerjaan soal siswa tidak mendapat pita, motif, maupun gerak baru.
  Siswa sedang tegang, dan layar itu harus setenang mungkin.
- Jarak memakai skala Tailwind bawaan. Padding kartu p-4 di HP, p-6 di layar besar.
- Lebar isi maksimal max-w-3xl dan ditengahkan pada layar besar. Halaman
  daftar boleh max-w-none. Sejak 29 November 2026 Jadwal ujian memenuhi
  layar dengan kolom kanan 288 piksel yang ikut turun saat digulir, mulai
  lebar isi 1152 piksel. Itu contoh untuk halaman daftar berikutnya.

Bilah samping staf:
- Semua tombol buka tutup memakai ikon tiga garis. Ikonnya digambar
  langsung sebagai SVG di `Komponen/IkonMenu.vue`, tanpa pustaka ikon,
  karena satu ikon tidak sebanding dengan berkas tambahan yang harus
  diunduh di jaringan sekolah yang lemah.
- Tombol hanya berisi ikon wajib punya aria-label. Tanpa itu pengguna
  pembaca layar hanya mendengar kata tombol.
- Bilah samping putih sejak 14 Desember 2026, rancangan Opsi A pilihan
  pemilik produk. Sebelumnya biru muda pucat token langit (6 Desember), biru
  tua token tinta (4 Desember), putih (27 November), warna sekolah merek-800
  (30 September), dan sebelum itu tinta biru kehitaman.
- Kepala bilah: ubin 38 piksel berisi logo atau singkatan sekolah, nama
  sekolah tebal, lalu Panel operator. Kaki bilah: bulatan huruf, nama, peran,
  dan tombol ikon keluar merah.
- Tulisan di bilah slate-700, nama sekolah slate-900, sentuh berlatar
  slate-100. Butir aktif merek-700 tebal di atas pil merek-50.
- Judul kelompok menu kapital kecil 11 piksel berjarak huruf, selalu terbuka
  tanpa lipatan, dan semua butir berikon 20 piksel. Di deret ikon judulnya
  jadi garis tipis.
- Sejak 3 Oktober 2026 bilah hanya melebar dan menyempit, atas permintaan
  pemilik produk. Di layar lebar yang tertutup jadi deret ikon 64 piksel
  dan terbuka 288 piksel. Di HP yang tertutup hilang dan terbuka melebar
  dari nol. Tulisan memudar di deret ikon, dan tidak ada yang bergerak naik
  turun. Buka 320 milidetik melambat di ujung, tutup 200 milidetik, mati
  sendiri kalau perangkatnya minta gerakan dikurangi.
- Pil butir aktif meluncur ke butir yang diklik, butir mengecil sedikit
  saat ditekan, dan di HP bilah bisa ditutup dengan menggeser ke kiri.
- Tombol buka tutup bilah ikon tiga garis di pojok kiri atas, sejak 6
  Desember 2026 menggantikan ubin singkatan sekolah 4 Desember.
- Keadaannya diingat per perangkat lewat `resources/js/bilah.js`. Yang
  belum pernah memilih mulai dengan bilah tampil di layar lebar dan
  tersembunyi di HP.
- Keadaan itu wajib dibaca sebelum halaman tergambar, bukan sesudahnya.
  Kalau dibaca sesudah, bilahnya sempat muncul lalu menutup sendiri, dan
  tiap pindah halaman orang melihat animasi yang tidak dia minta.
- Yang berbeda hanya akibat ukuran layar. Di layar lebar bilah mendorong
  isi ke kanan. Di layar sempit bilah menutupi halaman dengan latar gelap
  di belakangnya, menutup saat latar itu diketuk, dan menutup begitu orang
  memilih menu, karena kalau tidak ia menutupi halaman tujuan.
- Selama tersembunyi di HP bilahnya inert, jadi Tab tidak masuk ke tautan
  yang tidak terlihat. Deret ikon di layar lebar tetap bisa dipakai.
- Paling atas tombol tiga garis untuk buka tutup, lalu nama
  sekolah dan peran. Tanpa logo, atas permintaan pemilik produk 1 Oktober 2026,
  karena ubin logo menghimpit nama sekolah. Logo tetap tampil di layar
  masuk. Paling bawah satu tombol Keluar bergaris dan bertulisan,
  tanpa blok akun.
- Jarak di bilah sengaja rapat supaya seluruh menu operator muat di tinggi
  720 piksel.
- Tiap butir menu selalu berisi ikon lalu tulisan. Garis pemisah di
  antaranya dibuang 27 November 2026.
- Menu dipilah jadi kelompok berjudul huruf biasa, misalnya Ujian dan Data
  induk. Butir yang sedang dibuka berupa pil merek-50 bertulisan dan berikon
  merek-700 tebal, supaya letak orang terbaca sekilas.
- Siswa tidak punya menu sama sekali, jadi halamannya satu kolom tanpa bilah.
- Guru di bawah 1024 piksel memakai nav bawah, bukan bilah samping, sejak
  11 Oktober 2026. Tingginya 64 piksel, putih dengan garis atas slate-200,
  tiap butir ikon di atas tulisan kecil. Butir aktif ikonnya merek-700 di
  pil biru muda merek-100 dengan tulisan merek-800 tebal, butir lain
  slate-600. Versi biru tua seperti bilah samping ditolak pemilik produk di
  hari yang sama. Tetap tiga pintu: Akun saya berupa bulatan merek-700
  berisi huruf awal nama di pojok kiri bilah atas, dan Keluar ada di
  halaman Akun saya.
- Bilah atas guru di bawah 1024 piksel diawali garis merek-700 4 piksel,
  tingginya 64 piksel, dan rata kiri: bulatan huruf awal, lalu nama
  sekolah kecil slate-600 di atas judul. Peran lain dan guru di laptop
  tetap memakai bilah atas 80 piksel dengan judul rata kanan. Bilah bawah
  halaman duduk tepat di atas nav, dan nav sembunyi selama papan ketik
  terbuka.

Beranda staf:
- Judul halaman text-2xl. Di kanannya boleh ada satu pil keadaan, misalnya
  Tahap 2 dari 4. Pil bukan tombol dan tidak boleh terlihat bisa ditekan.
- Kolom kanan beranda guru dan superadmin berisi kalender bulanan dengan
  titik di tanggal penting dan daftar keterangannya di bawah, sejak 3
  Oktober 2026 menggantikan pintasan. Ia baru
  muncul di 1280 piksel ke atas, selebar 288 piksel, dan 320 piksel di
  1536 ke atas. Di bawah 1280 ia turun ke bawah isi utama.
- Sejak 3 Oktober 2026 layar staf punya dua patokan yang sama penting:
  HP 360 piksel (diperiksa juga di 320 dan 412) dan laptop 1366 kali 768,
  karena tidak semua guru dan operator punya laptop. Aturan di HP:
  - Bilah atas cukup tombol menu dan judul. Tombol celah aksi pindah ke
    baris pertama isi halaman yang ikut tergulir.
  - Tabel yang harus digeser ke samping jadi kartu per baris, lewat kartu
    khusus seperti di TabelPaket atau kelas tabel-hp dengan data-label.
  - Tombol yang jarang dipakai di tiap baris, misalnya gembok pilihan
    jawaban dan tombol geser soal, baru muncul lewat tombol Atur.
  - Tiap baris daftar cukup satu tombol Ubah. Hapus dan tindakan jarang
    lainnya ada di dalam formulir Ubah, di HP maupun laptop.
  - Tidak ada daftar yang digulir di dalam halaman yang juga digulir.
  - Semua yang bisa diketuk minimal 44 piksel, termasuk tombol kecil
    (kelas tombol-kecil) dan papan nomor soal.
  - Pilih berkas lewat Komponen/PilihBerkas.vue, bukan kotak bawaan
    browser.
- Patokan laptop adalah 1366 kali 768, bukan monitor besar.
  Di lebar itu bilah samping 256 piksel ditambah kolom kanan menyisakan
  sekitar 700 piksel untuk isi utama, dan itu justru panjang baris yang
  enak dibaca. Jangan melebarkannya lagi.
- Seluruh menu harus muat tanpa terpotong di tinggi 720 piksel. Karena itu
  butir menu 40 piksel di layar lebar, bukan 44. Aturan 44 piksel tetap
  berlaku di layar sempit yang dipakai dengan jari.
- Beranda operator berbentuk tahapan berurutan bernomor, karena
  pekerjaannya memang berurutan. Hanya satu tahap yang disorot.
- Beranda guru dan superadmin berbentuk daftar pekerjaan, bukan tahapan,
  karena pekerjaan keduanya berulang dan tidak berurutan.

Komponen:
- Tombol utama: bg-merek-700 text-white rounded-tombol px-5 py-3 text-base
  font-semibold tanpa bayangan, tinggi minimal 48 piksel,
  selebar layar di HP. Nonaktifnya abu slate-200, bukan biru pudar. Tidak
  ada tombol hitam.
- Tombol sekunder: bg-white border border-slate-300 text-slate-900,
  ukuran sama, latar merek-50 saat disentuh tetikus.
- Tombol untuk menambah sesuatu diawali ikon tambah dari Komponen/Ikon.vue.
- Kotak isian: border border-slate-300 rounded-xl px-4 py-3 text-base, saat
  fokus bergaris merek-600 dengan cincin merek-100. Label di atas, bukan
  placeholder. Placeholder tidak boleh menggantikan label.
- Kotak pilihan: kotak isian dengan panah chevron sendiri. Di Chrome 135 ke
  atas daftarnya kartu putih berbayangan yang memudar turun, pilihan setinggi
  44 piksel dengan centang di kanan. Chrome lama tetap memakai daftar
  bawaannya.
- Kartu: bg-white border-2 border-slate-200/80 rounded-2xl p-5, p-6 di layar
  besar. Tanpa bayangan. Bingkai luar 2 piksel sejak 5 Oktober 2026, sama
  untuk daftar dan tabel, karena 1 piksel dinilai pemilik produk terlalu
  tipis. Garis antar baris di dalamnya tetap 1 piksel.
- Sakelar: satu pengaturan nyala mati, misalnya Acak urutan soal atau Akun
  masih aktif, memakai kelas sakelar pada input checkbox dengan
  role="switch". Menyala merek-700, mati slate-300. Memilih dari daftar dan
  kunci jawaban tetap kotak centang. Sejak 3 Oktober 2026.
- Daftar putih bergaris antar baris memakai kelas daftar. Tabel memakai
  wadah-tabel dan baris judul kepala-tabel.
- Keadaan kosong lewat Komponen/Kosong.vue: ikon dalam bulatan, judul, satu
  baris, lalu tombol. Nada beres (centang hijau) untuk kosong yang berarti
  kabar baik, misalnya tidak ada yang perlu ditindak.
- Lencana status: rounded-sm px-3 py-1 text-sm font-semibold dengan titik
  kecil di depan, latar tipis, dan teks gelap dari keluarga warna yang sama.
- Semua area yang bisa ditekan minimal 44 kali 44 piksel.

Batang gulir:
- Disembunyikan di seluruh aplikasi atas keputusan pemilik produk 21
  September 2026. Menggulir tetap jalan lewat roda tetikus, sentuhan, dan
  papan ketik.
- Yang hilang adalah petunjuk bahwa masih ada isi di bawah. Karena itu
  daftar dan menu yang bisa melebihi tinggi layar sebaiknya diberi penanda
  lain, misalnya jumlah baris atau tombol berikutnya.
- Aturannya ditulis dua kali, yang baku dan yang webkit, karena Chrome lama
  di HP siswa belum mengenal yang baku.

AKSESIBILITAS
- Rasio kontras teks minimal 4,5 banding 1.
- Setiap kotak isian punya label yang terhubung.
- Fokus papan ketik harus terlihat jelas, jangan dihilangkan.
- Jangan menyampaikan makna hanya lewat warna. Status selalu disertai teks.

Balas "siap" saja, lalu tunggu permintaan layar pertama dari saya.
```

---

## 3. Aturan wajib yang berlaku di semua layar

Aturan ini bukan selera. Melanggarnya menimbulkan masalah nyata di hari ujian.

**Kata gagal dan kata error tidak boleh muncul di layar siswa selama ujian.** Satu siswa yang melihat kata gagal akan membuat satu ruangan ikut panik dalam waktu kurang dari satu menit. Kegagalan jaringan ditampilkan sebagai "tersimpan di perangkat, sedang dikirim".

**Tombol kumpulkan tidak boleh berdekatan dengan tombol berikutnya.** Pasti ada yang salah pencet dan itu langsung jadi pekerjaan pengawas.

**Hitung mundur tidak boleh berkedip atau beranimasi.** Cukup berubah warna sekali di lima menit terakhir.

**Tidak ada konfirmasi saat pindah soal.** Siswa pindah soal ratusan kali.

**Pilihan jawaban adalah tombol selebar layar, bukan lingkaran radio kecil.** Seluruh baris bisa ditekan.

**Gambar soal bisa diketuk untuk diperbesar.** Wajib, karena soal jurusan DKV berisi foto dan desain yang tidak terbaca di layar enam inci.

**Tidak ada peringkat siswa di manapun.** Satu pengecualian sejak 6 Desember 2026: guru boleh mengurutkan Rekap nilai menurut nilai lewat judul kolom, tetapi bawaannya nomor absen dan tidak ada nomor peringkat yang ditulis.

---

## 4. Keadaan yang harus ikut dibuat

Mockup yang hanya menampilkan keadaan ideal tidak berguna, karena justru keadaan tidak ideal yang paling sering terjadi. Untuk setiap layar, minta juga keadaan berikut bila relevan.

- Kosong, misalnya bank soal yang belum berisi apapun
- Sedang memuat. Pindah halaman dan menyimpan sudah diurus pop up Mohon tunggu
  untuk seluruh aplikasi, lihat CLAUDE.md bagian Tampilan. Layar hanya perlu
  keadaan sendiri kalau ia mengambil isi sesudah tampil, seperti papan pantau.
- Jaringan terputus
- Isian yang salah beserta pesannya
- Daftar yang sangat panjang, misalnya 200 siswa

---

## 5. Daftar layar dan urutan pengerjaan

Kerjakan berurutan. Enam layar pertama yang paling menentukan, sisanya menyusul.

| Urutan | Layar | Peran |
| --- | --- | --- |
| 1 | Pengerjaan soal | Siswa |
| 2 | Papan nomor soal dan konfirmasi kumpulkan | Siswa |
| 3 | Papan pantau ruangan | Pengawas |
| 4 | Beranda guru | Guru |
| 5 | Pratinjau impor template | Guru |
| 6 | Koreksi esai | Guru |
| 7 | Masuk | Siswa |
| 8 | Daftar ujian dan konfirmasi mulai | Siswa |
| 9 | Selesai dan hasil | Siswa |
| 10 | Buka sesi dan token | Pengawas |
| 11 | Bank soal | Guru |
| 12 | Perakitan paket | Guru |
| 13 | Hasil dan analisis butir soal | Guru |
| 14 | Papan pantau pengumpulan soal | Panitia |
| 15 | Penjadwalan sesi dan penempatan peserta | Panitia |
| 16 | Impor siswa | Admin |
| 17 | Cetak kartu ujian | Admin |

---

## 6. Prompt per layar

### Layar 1 — Pengerjaan soal (siswa)

```
Buatkan layar pengerjaan soal ujian untuk siswa. Ini layar terpenting di seluruh
aplikasi dan hampir selalu dibuka di HP.

Satu soal per layar, bukan gulir panjang berisi semua soal.

Bagian atas menempel dan berisi empat hal saja, dari kiri ke kanan:
- Nomor soal, tulis "Soal 7 dari 40"
- Sisa waktu, tulis "01:12:35"
- Titik kecil berwarna dengan teks pendek di sampingnya: titik hijau dengan
  tulisan "Tersimpan", atau titik kuning dengan tulisan "Menunggu kirim"
- Tombol Muat ulang berupa ikon panah melingkar 44 piksel, sejak 19 November
  2026. Menggambar ulang soal dan mengirim jawaban tanpa memuat ulang halaman

Isi layar:
- Teks soal ukuran 18 piksel, leading-relaxed
- Gambar soal di bawah teks, sudut membulat, ada penanda kecil bahwa gambar bisa
  diketuk untuk diperbesar
- Pilihan jawaban sebagai tombol selebar layar, tinggi minimal 56 piksel, jarak
  antar tombol 12 piksel. Setiap tombol berisi huruf A sampai E di dalam lingkaran
  kecil di kiri, lalu teks pilihannya. Seluruh baris bisa ditekan.
- Pilihan yang terpilih: latar blue-50, garis tepi blue-600 setebal 2 piksel,
  huruf di lingkaran jadi putih di atas blue-700

Bagian bawah menempel, tiga tombol sejajar:
- Kiri: "Sebelumnya", tombol sekunder
- Tengah: "Tandai ragu", tombol sekunder, berubah jadi amber saat aktif
- Kanan: "Berikutnya", tombol utama
Di atas ketiganya ada satu tombol lebar sekunder bertuliskan "Daftar soal".

TIDAK BOLEH ADA tombol kumpulkan di layar ini.
Hitung mundur tidak berkedip dan tidak beranimasi. Ia duduk di pil abu dan
berganti sekali ke kuning (amber-100, tulisan amber-900) di lima menit
terakhir, bukan merah.

Buat empat keadaan dalam satu berkas, dipisah dengan judul kecil:
1. Soal pilihan ganda tanpa gambar, belum dijawab
2. Soal pilihan ganda dengan gambar, sudah dijawab, ditandai ragu
3. Soal pilihan ganda kompleks, boleh lebih dari satu jawaban, dengan keterangan
   "Pilih semua jawaban yang benar" di atas pilihan, dan penanda terpilih berupa
   kotak centang bukan lingkaran
4. Soal esai, dengan kotak teks besar dan penghitung kata di pojok kanan bawah

Gunakan soal DKV yang realistis, misalnya tentang tipografi dan fotografi.
```

### Layar 2 — Papan nomor soal dan konfirmasi kumpulkan (siswa)

```
Buatkan dua hal dalam satu berkas.

PERTAMA, papan nomor soal. Muncul sebagai lembar yang naik dari bawah layar
menutupi sekitar 70 persen tinggi layar, dengan latar gelap transparan di belakangnya.

Isinya:
- Judul "Daftar soal" dan tombol tutup di kanan atas
- Keterangan warna dalam satu baris: kotak kecil hijau "Terisi 32", kotak kecil
  putih bergaris "Kosong 5", kotak kecil kuning "Ragu 3"
- Kisi nomor soal 1 sampai 40, lima kolom di HP, setiap nomor kotak 48 piksel
  dengan sudut membulat. Terisi berlatar emerald-100 bergaris emerald-600. Kosong
  berlatar putih bergaris slate-300. Ragu berlatar amber-100 bergaris amber-500.
  Nomor yang sedang dibuka punya garis tepi blue-700 tebal.
- Di paling bawah, menempel, tombol lebar "Kumpulkan jawaban" berwarna blue-700

KEDUA, dialog konfirmasi kumpulkan. Muncul di tengah layar.
- Judul "Kumpulkan jawaban sekarang?"
- Kalimat "Masih ada 5 soal yang belum kamu jawab." Kalau semua terjawab,
  kalimatnya "Semua soal sudah kamu jawab."
- Kalimat kedua "Setelah dikumpulkan, jawaban tidak bisa diubah lagi."
- Dua tombol bertumpuk: "Ya, kumpulkan" sebagai tombol utama di atas, dan
  "Batal, kembali mengerjakan" sebagai tombol sekunder di bawah

Tombol batal harus lebih mudah dijangkau ibu jari daripada tombol kumpulkan.
```

### Layar 3 — Papan pantau ruangan (pengawas)

```
Buatkan layar pantau ruangan untuk pengawas ujian. Dibuka di HP atau laptop.

Empat bagian, masing masing dengan judul sendiri (keputusan 9 Oktober 2026):

1. Token: token enam digit yang selalu muat di HP 360 piksel, dengan tombol
   "Perbesar" di samping judul yang menampilkannya selebar layar, mudah
   dibaca dari jarak dua meter sambil menulis di papan tulis. Di bawahnya
   nama ruang dan jam, masing masing satu baris.
2. Keadaan siswa: empat kotak angka "Terputus 1", "Belum masuk 1",
   "Mengerjakan 27", "Selesai 1" dalam satu kartu, 2x2 di HP. Menekannya
   menyaring daftar, menekan lagi kembali ke semua. Terputus berwarna merah
   muda kalau isinya lebih dari nol.
3. Daftar siswa beserta jumlahnya, 30 baris. Yang bermasalah otomatis
   berada di atas.
4. Akhiri ujian: "Cetak daftar hadir" lalu "Tutup sesi", di bawah daftar dan
   jauh dari tombol penyaring.

Setiap siswa satu kartu terpisah dengan jarak di antaranya, bukan baris dalam
satu kotak, dan semua kartu memakai kerangka yang sama, dari atas:
- Nama siswa tebal dengan lencana keadaan di kanan: "Mengerjakan" hijau,
  "Terputus" merah, "Belum masuk" kuning, "Selesai" biru. Username kecil di
  bawah nama
- "32/40 jawaban" dan "sisa 25 menit" sebaris, lalu batang kemajuan
- Peringatan satu per baris, misalnya "Tanpa kabar 4 menit" dan "Keluar
  halaman 2 kali"
- Tombol selalu paling bawah. Baris terputus langsung menampilkan "Izinkan
  masuk ulang", baris tidak hadir langsung menampilkan "Tandai hadir". Tombol
  "Bantu" selalu di ujung kanan dan selalu bernama Bantu, membuka lembar dari
  bawah layar HP berisi "Izinkan masuk ulang", "Kumpulkan sekarang", dan
  "Buka kembali", masing masing dengan satu baris akibatnya. Baris yang hanya
  punya Bantu seluruhnya bisa diketuk. Jangan ada tombol kecil di samping
  nama, karena menghimpit nama di HP.
- Warna kartu mengikuti warna lencana keadaannya, satu tingkat lebih pucat:
  Terputus merah muda, Belum masuk kuning muda, Mengerjakan hijau muda,
  Selesai biru muda, Tidak hadir abu muda. Tanpa garis kiri.

Sertakan juga dialog "Buka kembali ujian" yang muncul saat pengawas menekan
tombolnya, berisi:
- Nama siswa
- Pilihan alasan berupa tombol pil: perangkat rusak, listrik padam, jaringan
  bermasalah, salah tekan kumpulkan, lainnya
- Kotak catatan yang wajib diisi kalau memilih lainnya
- Satu baris "Lanjut 10 menit lagi", yaitu sisa waktu siswa saat HP-nya
  terakhir mengirim. Tidak ada pilihan menit sejak 9 Oktober 2026
- Peringatan kecil "Tercatat atas nama Anda."
- Tombol "Buka kembali ujian" dan "Batal"

Sertakan tampilan untuk layar lebar juga, di mana daftar peserta jadi tabel
berjudul kolom Siswa, Keadaan, Jawaban, Tindakan, dengan Token dan Keadaan
siswa di kolom kiri.
```

### Layar 4 — Beranda guru

```
Buatkan halaman utama guru. Isinya daftar pekerjaan, BUKAN dasbor statistik.
Tidak boleh ada kartu berisi angka total soal, total siswa, atau grafik apapun.

Bagian atas: sapaan "Halo, Pak Alfattah" dan mata pelajaran yang diampu.

Lalu daftar pekerjaan yang menunggu, setiap baris berupa kartu:
- "Soal UAS Ganjil belum dikumpulkan · Matematika X · batas 5 Oktober"
  dengan lencana kuning "8 hari lagi" dan tombol "Isi bank soal"
- "112 jawaban esai menunggu koreksi · DKV XII · UAS Ganjil"
  dengan tombol "Mulai koreksi"
- "Paket UTS Genap ditolak panitia · perlu diperbaiki"
  dengan lencana merah dan tombol "Lihat catatan"

Kalau tidak ada pekerjaan, tampilkan keadaan kosong yang ramah, bukan halaman
kosong, dengan kalimat "Tidak ada yang perlu dikerjakan sekarang."

Di bawah daftar pekerjaan, tiga pintu besar berdampingan, masing masing berupa
kartu dengan ikon sederhana, judul, dan satu baris keterangan:
- "Bank Soal" — Kumpulan soal mata pelajaran Anda
- "Paket Ujian" — Rakit dan ajukan paket ujian
- "Hasil" — Nilai dan analisis soal

TIDAK LEBIH DARI TIGA PINTU. Jangan menambah menu lain.
```

### Layar 5 — Pratinjau impor template (guru)

```
Buatkan layar pratinjau setelah guru mengunggah template Excel berisi soal.
Ini langkah kedua dari tiga langkah: unggah, periksa, simpan.

Bagian atas:
- Nama berkas yang diunggah dan jumlah soal terbaca, "Template_Soal_Pilihan_Ganda.xlsx
  · 48 soal terbaca"
- Kalau ada kesalahan, kotak peringatan kuning berisi ringkasan "3 baris perlu
  diperbaiki sebelum bisa disimpan" dan daftar kesalahannya, masing masing
  MENUNJUK BARIS YANG TEPAT, contoh:
  "Baris 14 · kunci jawabannya E tetapi pilihan E kosong"
  "Baris 22 · kolom SOAL kosong"
  "Baris 31 · gambar soal31.jpg belum diunggah"
  Setiap kesalahan bisa diklik untuk melompat ke soalnya.

Isi utama: daftar soal hasil pembacaan, ditampilkan sebagai soal yang sudah jadi,
bukan sebagai tabel Excel. Setiap soal berupa kartu berisi nomor, teks soal,
pilihan A sampai E dengan kunci ditandai centang hijau, dan lencana kecil berisi
bab dan level. Kartu yang bermasalah bergaris merah dan bisa disunting langsung
di tempat.

Bagian bawah menempel: tombol "Simpan 48 soal ke bank soal" berwarna blue-700,
nonaktif selama masih ada kesalahan, dengan keterangan kenapa nonaktif. Di
sebelahnya tombol sekunder "Batal".

Sertakan juga keadaan kedua di berkas yang sama: semua soal terbaca tanpa
kesalahan, kotak peringatan diganti kotak hijau "Semua soal terbaca dengan benar".
```

### Layar 6 — Koreksi esai (guru)

```
Buatkan layar koreksi jawaban esai. Layar ini dirancang untuk kecepatan, karena
guru harus mengoreksi 200 jawaban berturut turut.

Koreksi dilakukan PER SOAL, bukan per siswa. Nama siswa DISEMBUNYIKAN.

Hierarki: jawaban siswa paling menonjol, tombol skor tepat di bawahnya, soal
hanya konteks.

Bilah atas: judul "Koreksi esai", nama paket, dan pil "Esai 3 dari 5".

Di bawahnya deretan tombol kecil "Esai 1" sampai "Esai 5". Yang dibuka berwarna
utama. Tiap tombol membawa kotak kuning kecil berisi jumlah jawaban yang masih
menunggu, atau centang kalau sudah habis.

Kartu soal berlatar warna sekolah paling muda: baris kecil "Esai 3 · Skor
maksimal 5", lalu teks soal lengkap.

Kartu jawaban putih:
- "Peserta 47" tebal, tanpa nama dan tanpa nomor induk, dengan lencana kuning
  "Belum dinilai" atau hijau "Skor 4"
- Jawaban siswa dalam kotak berlatar slate-50 dengan teks 18 piksel, satu
  tingkat lebih besar dari tulisan lain di layar
- Garis tipis, lalu "Skor" dan tombol bulat 0 sampai 5 berjajar satu baris.
  Skor yang sudah diberi berwarna utama penuh. Di HP tombolnya kisi enam kolom,
  tiap tombol tidak kurang dari 44 piksel
- Satu baris kecil di layar lebar: "Bisa juga tekan angka di papan ketik"
- "Skor lain" untuk skor pecahan, dengan tombol sekunder kecil "Simpan"

Bilah bawah menempel: tombol "Sebelumnya", di tengah "Jawaban 47 dari 112"
dengan batang kemajuan dan "46 sudah dinilai", lalu "Lewati dulu". Di HP kedua
tombolnya hanya ikon panah.

Sertakan keadaan kedua: seluruh 112 jawaban sudah dinilai, tampilkan ringkasan
rata rata skor, satu tombol utama "Lanjut ke Esai 4" (atau "Kembali ke hasil"
kalau semua esai sudah habis), dan tombol sekunder "Lihat lagi jawabannya".
```

### Layar 7 — Masuk (siswa)

```
Buatkan halaman masuk untuk siswa. Dibuka di HP, sering dalam keadaan tegang dan
terburu buru.

Sangat sederhana. Isinya hanya:
- Nama sekolah dan logo kecil di atas
- Judul "Masuk Ujian"
- Kotak isian "NISN" dengan label di atasnya, dan atur agar papan ketik angka
  yang muncul di HP
- Kotak isian "Kata sandi" dengan tombol mata untuk menampilkan isinya
- Kalimat kecil di bawah kedua isian: "NISN dan kata sandi ada di kartu ujian Anda"
- Tombol utama lebar "Masuk"

TIDAK ADA tautan lupa kata sandi, tidak ada daftar akun baru, tidak ada menu.
Kata sandi dicetak di kartu ujian, jadi fitur itu memang tidak ada.

Sertakan keadaan kedua: kesalahan masuk. Kotak merah di atas isian bertuliskan
"NISN atau kata sandi tidak cocok. Periksa lagi kartu ujian Anda, atau minta
bantuan pengawas." Jangan menulis kata error atau kode apapun.
```

### Layar 8 — Daftar ujian dan konfirmasi mulai (siswa)

```
Buatkan tiga tahap dalam satu berkas.

PERTAMA, daftar ujian hari ini. Setiap ujian berupa kartu besar berisi nama mata
pelajaran, jam mulai, jumlah soal, dan durasi. Kartu ujian yang sudah bisa
dikerjakan berwarna terang dengan tombol "Mulai". Kartu yang belum waktunya
berwarna redup dengan keterangan "Mulai pukul 10.00" dan tanpa tombol. Kartu yang
sudah selesai punya lencana hijau "Sudah dikumpulkan".

KEDUA, layar memasukkan token. Satu kotak isian besar untuk enam digit angka,
dibuat sebagai enam kotak terpisah yang berpindah sendiri saat diketik. Papan
ketik angka. Di atasnya kalimat "Masukkan token yang ditulis pengawas di papan
tulis". Tombol utama "Lanjut".

KETIGA, layar konfirmasi sebelum mulai. Ini layar penting yang mencegah siswa
memulai ujian yang salah. Isinya daftar rapi:
- Nama siswa dan kelasnya
- Mata pelajaran
- Jumlah soal
- Durasi
Lalu kotak peringatan kuning: "Waktu mulai berjalan begitu Anda menekan tombol
di bawah dan tidak bisa dihentikan."
Tombol utama lebar "Mulai mengerjakan" dan tombol sekunder "Kembali".
```

### Layar 9 — Selesai dan hasil (siswa)

```
Buatkan tiga keadaan dalam satu berkas.

PERTAMA, berhasil dikumpulkan. Tanda centang hijau besar, judul "Jawaban berhasil
dikumpulkan", nama mata pelajaran, waktu pengumpulan, dan kalimat "Nilai akan
muncul setelah guru merilisnya." Tombol sekunder "Kembali ke daftar ujian".

KEDUA, sedang dikirim karena jaringan terputus. Ikon netral bukan ikon bahaya,
judul "Jawaban Anda aman tersimpan", kalimat "Sedang dikirim ke server. Jangan
tutup aplikasi ini. Pengiriman akan berjalan sendiri begitu jaringan kembali."
Ada tombol "Coba kirim lagi". TIDAK BOLEH ADA kata gagal, error, atau warna merah.

KETIGA, nilai sudah dirilis. Angka nilai besar di tengah, di bawahnya "Benar 34
dari 40 soal", nama mata pelajaran dan tanggalnya. TIDAK ADA peringkat kelas,
tidak ada perbandingan dengan siswa lain, tidak ada grafik.
```

### Layar 10 — Buka sesi dan token (pengawas)

```
Buatkan layar yang dibuka pengawas sebelum ujian dimulai.

Keadaan pertama, sesi belum dibuka:
- Nama sesi, ruangan, jadwal, jumlah peserta terdaftar
- Kotak besar di tengah berisi kalimat "Token belum dibuka" dan tombol utama
  sangat lebar "Buka sesi dan tampilkan token"
- Peringatan kecil "Buka token hanya setelah semua siswa duduk di tempatnya"

Keadaan kedua, sesi sudah dibuka:
- Token enam digit dalam ukuran raksasa, memenuhi lebar layar, dengan jarak antar
  angka yang lega supaya mudah disalin ke papan tulis
- Di bawahnya "Tulis token ini di papan tulis"
- Tombol sekunder "Lihat daftar peserta"
- Waktu sesi berakhir
```

### Layar 11 — Bank soal (guru)

```
Buatkan halaman bank soal.

Bagian atas: judul "Bank Soal · Matematika", jumlah soal, dan tombol utama
"Tambah soal".

Tombol tambah soal membuka pilihan berupa dua kartu BERDAMPINGAN DAN SETARA,
bukan menu turun:
- "Ketik satu soal" dengan keterangan "Isi langsung di aplikasi"
- "Unggah template Excel" dengan keterangan "Isi di rumah tanpa internet, lalu
  unggah. Unduh templatenya di sini."
Kedua kartu berukuran sama. Jangan mengecilkan yang kedua.

Penyaring dalam satu baris yang bisa digulir mendatar di HP: bab, jenis soal,
level, dan kotak pencarian.

Daftar soal, setiap soal berupa kartu ringkas berisi potongan teks soal maksimal
dua baris, lencana bab, lencana jenis, lencana level, dan penanda kecil kalau soal
punya gambar. Di kanan ada tombol sunting dan tombol tiga titik.

Sertakan keadaan kosong: bank soal belum berisi apapun. Tampilkan ajakan yang
jelas dengan dua tombol yang sama seperti di atas, bukan halaman kosong.
```

### Layar 12 — Perakitan paket (guru)

```
Buatkan layar merakit paket ujian dari bank soal.

Dua kolom di layar lebar, bertumpuk di HP.

Kiri, pengaturan paket:
- Nama paket, jenis ujian, durasi menit
- Sakelar acak urutan soal dan acak urutan pilihan, keduanya menyala secara bawaan
- Sakelar izinkan siswa melihat nilai

Kanan, dua cara memilih soal dalam bentuk tab:
- Tab "Otomatis": baris aturan yang bisa ditambah, tiap baris berbunyi
  "Ambil [15] soal dari bab [Tipografi] level [Aplikasi]". Di bawahnya ringkasan
  "Total 40 soal · bobot 45" dan tombol "Ambil soal".
- Tab "Pilih sendiri": daftar soal dengan kotak centang.

Di bawah, daftar soal terpilih yang bisa diurutkan, menampilkan nomor, potongan
soal, bab, dan bobot yang bisa diubah.

Bagian bawah menempel: ringkasan "40 soal · total bobot 45 · durasi 90 menit"
dan dua tombol, "Simpan sebagai draf" sekunder dan "Ajukan ke panitia" utama.

Sertakan juga keadaan paket yang sudah terkunci: seluruh isian menjadi tidak bisa
diubah, ada pita di atas bertuliskan "Paket terkunci sejak 1 Desember. Isi tidak
bisa diubah lagi."
```

### Layar 13 — Hasil dan analisis butir soal (guru)

```
Buatkan halaman hasil ujian untuk guru, dua tab "Rekap nilai" dan "Analisis
soal" sebagai kotak bersambung dua kolom sama lebar, satu baris sampai 270 piksel.

TAB PERTAMA, rekap nilai. Satu kartu ringkasan berisi angka berlabel "Rata rata",
"Sudah dinilai 28 dari 30", dan "Esai menunggu" kalau ada, dengan tombol
"Unduh rekap Excel". Lalu tabel berisi nama siswa, NISN, jumlah benar, lama
pengerjaan, nilai, dan tombol "Lihat jawaban", dengan penanda kecil di bawah
nama untuk siswa yang ujiannya pernah dibuka kembali. Mulai urut nomor absen,
bukan nilai, karena urutan nilai terbaca seperti peringkat. Sejak 6 Desember 2026
judul kolom Nama, Waktu, dan Nilai bisa ditekan untuk mengurutkan, dan di HP
lewat kotak Urutkan. Kotak cari nama atau
NISN kalau siswanya lebih dari sepuluh. Di bawah 768 piksel, tabel berubah jadi
daftar kartu: nama dan nilai sebaris, keterangan di bawahnya, lalu tombol
"Lihat jawaban" selebar kartu. Tidak ada rekap per bab.

TAB KEDUA, analisis butir soal. INI BAGIAN PENTING.

Sejak 6 Desember 2026 berupa papan nomor dan rincian satu soal, bukan satu
kartu besar per soal yang memanjang belasan layar.

Di paling atas, kartu ringkasan berisi tiga angka: Perlu diperiksa, Perlu
diperbaiki, dan Baik. Kalau ada yang perlu diperiksa, satu kalimat merah di
bawahnya menyebut bahwa biasanya kunci jawabannya salah ketik.

Lalu papan nomor soal urut nomor, enam sebaris di HP dan di kolom kiri mulai
1024 piksel. Ubin merah muda untuk perlu diperiksa, kuning untuk perlu
diperbaiki, putih untuk baik. Yang terpilih bercincin warna sekolah.

Di kanan, rincian satu soal. Yang terbuka pertama kali adalah soal paling
bermasalah. Isinya:
- "Soal 7" sesuai nomor soal sungguhan, lencana keadaan dan jenis, lalu teks
  soal utuh
- Kotak Tingkat kesukaran dan Daya beda, masing masing angka dua desimal,
  label, batang berskala dengan garis batas label, dan saran tindakan.
  Kotak daya beda tidak ada kalau peserta kurang dari 30
- "Benar 8 dari 10 siswa"
- Sebaran pilihan: bulatan huruf (kunci hijau), teks pilihan, batang, dan
  persen. Kunci bertulisan "Kunci", pilihan yang dipilih kurang dari 5 persen
  bertulisan "Hampir tidak dipilih"
- Tombol "Perbaiki kunci", lalu tombol soal sebelum dan sesudahnya. Panah kiri
  dan kanan di papan ketik juga pindah soal

Jangan menampilkan angka tanpa label dan tanpa saran tindakan.

Sertakan keadaan peserta kurang dari 30: bagian daya beda disembunyikan dan
diganti kalimat "Peserta belum cukup untuk menghitung daya beda."
```

### Layar 14 — Papan pantau pengumpulan soal (panitia)

```
Buatkan papan pantau pengumpulan soal untuk panitia ujian. Ini yang menggantikan
tagihan lewat WhatsApp.

Bagian atas: "UAS Ganjil 2026/2027 · tenggat 1 Desember 2026", sisa hari, dan
ringkasan besar "18 dari 27 sudah setor".

Isi utama berupa tabel: nama guru, mata pelajaran, kelas, jumlah soal terkumpul,
dan status. Status berupa lencana: hijau "Sudah setor", kuning "Sebagian, 20 dari
40 soal", merah "Belum setor". Yang belum setor berada di atas.

Di setiap baris yang belum setor ada tombol kecil "Ingatkan".
Di atas tabel ada tombol "Ingatkan semua yang belum setor".

Di HP, tabel berubah jadi daftar kartu.
```

### Layar 15 — Penjadwalan sesi dan penempatan peserta (panitia)

```
Buatkan layar membuat sesi ujian dan menempatkan peserta.

PENTING: satu sesi berarti SATU RUANG pada satu waktu, bukan satu kelas. Satu
ruang boleh berisi siswa dari beberapa kelas yang mengerjakan paket berbeda beda.

Bagian pertama, membuat sesi:
- Nama ruangan, tanggal, jam mulai, jam selesai. Nama sesi tidak ditanyakan
  sejak 13 Oktober 2026, server menulisnya dari jenis ujian, ruang, dan jam
- Pilihan pengawas dari daftar guru

Bagian kedua, menempatkan peserta. Ini bagian yang harus dibuat cepat:
- Tombol "Tambah peserta" membuka panel berisi: pilih kelas, pilih paket ujian,
  lalu pilih siswa dengan kotak centang serta tombol "Pilih semua" dan isian
  "ambil nomor absen 1 sampai 20"
- Setelah ditambahkan, peserta muncul di daftar dikelompokkan menurut paket,
  contoh "Paket DKV XII · 20 siswa" dan "Paket TKJ XII · 15 siswa"
- Di atas daftar, ringkasan "35 peserta · kapasitas ruang 40"

Bagian bawah menempel: tombol "Simpan sesi" dan "Batal".
```

### Layar 16 — Impor siswa (admin)

```
Buatkan layar impor data siswa dari Excel, tiga langkah dalam satu berkas.

LANGKAH SATU, unggah. Area seret dan lepas yang besar, tombol "Pilih berkas", dan
tautan "Unduh template Excel" yang menonjol. Di bawahnya keterangan kolom yang
dibutuhkan: NISN, Nama, Kelas.

LANGKAH DUA, pratinjau. Tabel berisi data terbaca dengan baris bermasalah ditandai
merah dan pesan yang menunjuk barisnya, contoh "Baris 12 · NISN sudah terdaftar
atas nama Rina Sari". Ringkasan di atas: "148 siswa siap diimpor · 3 baris perlu
diperbaiki". Tombol simpan nonaktif selama masih ada kesalahan.

LANGKAH TIGA, selesai. Ringkasan "148 akun siswa berhasil dibuat", dan kotak
penting berwarna biru: "Kata sandi setiap siswa dibuat otomatis dan hanya bisa
dilihat lewat kartu ujian. Cetak kartunya sekarang." dengan tombol "Cetak kartu
ujian per kelas".
```

### Layar 17 — Cetak kartu ujian (admin)

```
Buatkan halaman cetak kartu ujian siswa, dirancang untuk kertas A4.

Satu halaman A4 berisi 8 kartu, dua kolom empat baris, dengan garis potong tipis
di antaranya.

Setiap kartu berisi:
- Kop seperti daftar hadir: logo sekolah di kiri kalau ada, lalu di tengah
  "KARTU PESERTA UJIAN", nama sekolah, dan "Tahun Pelajaran 2026/2027",
  ditutup garis tebal
- Data berderet dengan titik dua: Nama (tebal), Kelas, NISN, Username,
  Kata sandi
- Username dan kata sandi ditulis dengan huruf monospace tebal yang lebih
  besar dengan jarak antar huruf yang lega
- Catatan kartu dari Tampilan sekolah di bawah garis putus putus
- Tanpa alamat masuk, keputusan pemilik produk 13 Oktober 2026

Sertakan gaya cetak @media print yang menghilangkan bayangan dan warna latar,
serta tombol "Cetak" yang tidak ikut tercetak.

Di atas halaman cetak, sediakan penyaring kelas dan tombol cetak.
```

---

## 7. Cara memeriksa hasil mockup

Periksa setiap layar dengan daftar ini sebelum lanjut ke layar berikutnya.

- Buka di lebar 360 piksel. Tidak ada gulir mendatar dan tidak ada teks terpotong
- Tidak ada teks di bawah 16 piksel
- Setiap area yang bisa ditekan minimal 44 piksel
- Tidak ada istilah teknis dalam bahasa Inggris di teks yang dilihat pengguna
- Tidak ada kata gagal, error, atau warna merah di layar siswa saat ujian
- Data contohnya realistis, bukan Lorem ipsum
- Keadaan tidak ideal ikut dibuat, bukan hanya keadaan sempurna
- Warna dan ukuran sesuai sistem desain di bagian 2, tidak mengarang sendiri

Kalau ada yang melenceng, koreksi dengan kalimat pendek yang menunjuk aturannya,
misalnya "Teks keterangannya slate-400, terlalu tipis. Ganti slate-600 sesuai
sistem desain."

---

## 8. Setelah mockup jadi

Simpan seluruh berkas HTML dalam folder `mockup/` di dalam proyek. Claude Code
akan membacanya saat menerjemahkan ke komponen Vue.

Mockup adalah acuan tampilan, bukan acuan perilaku. Perilaku sebenarnya ada di
`PRD.md`, terutama bagian 9 tentang mesin ujian tahan putus. Kalau mockup dan PRD
berbeda, PRD yang menang.
