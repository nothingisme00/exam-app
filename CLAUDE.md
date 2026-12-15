# Aplikasi Ujian Sekolah

Sumber kebenaran ada di dua berkas. Baca keduanya sebelum mengerjakan apapun.

- `PRD.md` untuk keputusan produk dan tahapan pengerjaan
- `skema_database.sql` untuk bentuk database

Kalau kode berbeda dengan kedua berkas itu, yang salah adalah kodenya. Kalau
permintaan bertentangan dengan PRD, katakan dan tanyakan dulu, jangan diam diam
mengikuti permintaan.

## Perkakas di komputer ini

PHP dan PostgreSQL tidak ada di PATH dan tidak terdaftar sebagai layanan Windows.

- PHP 8.4 ada di `C:\php84\php.exe`. Jangan memakai `php` biasa, itu versi 8.2
  milik XAMPP dan ditolak Laravel 13
- PostgreSQL 18 ada di `%USERPROFILE%\pgsql18`, memakai porta 5433, dan harus
  dinyalakan sendiri setiap komputer dihidupkan

Cara menyalakan dan daftar perintah ada di `PANDUAN.md`.

## Tampilan

Sistem desainnya ada di `DESIGN.md` bagian 2 dan sudah ditegakkan di kode.
Bentuk dasar tombol, isian, kartu, dan lencana ditulis sekali di
`resources/css/app.css`. Jangan menyusun ulang deretan kelas Tailwind di tiap
halaman, pakai kelas yang sudah ada di sana.

Menu staf berupa bilah samping, kecuali guru di bawah 1024 piksel yang memakai
nav bawah sejak 11 Oktober 2026, lihat bagian nav bawah guru di akhir berkas.
Isinya datang dari satu tempat saja yaitu
`HandleInertiaRequests`, dalam bentuk kelompok berjudul. Siswa tidak punya
menu, jadi halamannya tetap satu kolom tanpa bilah.

Pengawas dari link juga tidak punya bilah samping, sesuai PRD bagian 11.4 yang
menyebutnya satu halaman tanpa menu. Pekerjaannya hanya memantau ruangnya
sendiri dan mencetak daftar hadir, dan cetak daftar hadir sudah berupa tombol di
papan pantau. Jadi peran `pengawas` yang jatuh ke menu kosong di
`HandleInertiaRequests` itu disengaja, bukan peran yang terlewat. Ditanyakan
lagi 4 Oktober 2026 dan pemilik produk tetap memilih tanpa menu. Jangan
membuatkan menunya tanpa bertanya. Ada tesnya di `LinkPengawasTest`.

Tombol buka tutupnya memakai ikon tiga garis dari `Komponen/IkonMenu.vue`,
SVG yang digambar langsung tanpa pustaka ikon. Satu ikon tidak sebanding
dengan berkas tambahan yang harus diunduh di jaringan sekolah yang lemah.
Tombol yang hanya berisi ikon wajib punya `aria-label`.

**Bilah samping hanya melebar dan menyempit** sejak 3 Oktober 2026, atas
permintaan pemilik produk yang menilai bilah meluncur terlalu kaku. Ini
membatalkan keputusan 1 Oktober yang menghapus deret ikon.

| | Layar lebar (1024 ke atas) | HP dan tablet |
| --- | --- | --- |
| Tertutup | deret ikon 64 piksel, isi `lg:pl-16` | lebar 0, `inert` |
| Terbuka | 288 piksel, isi `lg:pl-72` | 288 piksel menutupi halaman, latar gelap |

Deret ikon sengaja tidak ada di HP karena 64 dari 360 piksel terlalu mahal.
Tidak ada yang bergerak naik turun, yang berubah hanya lebar. Buka 320 ms
`ease-laci`, tutup 200 ms `ease-tarik`, keduanya token di `@theme`, lewat
computed `gerak` di `Utama.vue`. Batas 1024 piksel dibaca dari `layarLg` di
`resources/js/layar.js`.

Yang ikut:

1. **Tombol tiga garis lagi sejak 6 Desember 2026,** `Ikon nama="menu"`
   bertulisan `slate-700` tanpa latar, membatalkan ubin singkatan sekolah 4
   Desember 2026. Lihat bagian bilah biru muda di akhir berkas. Kalimat
   berikut sejarahnya. **Satu tombol tiga garis yang diam
   dan tetap tiga garis,** di
   `fixed top-4.5 left-2`, keputusan pemilik produk. Panah yang sempat ada
   di hari yang sama dibatalkan. Tombolnya abu tua `slate-700` sejak bilah
   samping putih 27 November 2026. Pengganjal `w-12` ada di kepala bilah
   dan di bilah atas HP supaya tulisan di sebelahnya tidak bergeser.
2. **Pil aktif meluncur.** Satu `div` pil di belakang semua butir, bukan
   `bg-white` di tiap butir. Ia bergerak di `pilihMenu` begitu butir
   diklik, sebelum halaman baru tiba, dan letaknya disimpan lewat
   `simpanPil` di `bilah.js`. Halaman baru meluncurkannya dari letak lama
   kalau butir aktifnya lain, misalnya pindah lewat tautan di isi. Di
   deret ikon pilnya otomatis jadi kotak 48 piksel.
3. **Geser jari ke kiri menutup bilah di HP,** dan bilahnya mengikuti
   jari. Lepas lewat sepertiga lebar atau sentakan cepat menutup. Membuka
   dari tepi layar sengaja tidak ada karena dipakai gerakan kembali
   Android.
4. Butir sedikit mengecil saat ditekan lewat kelas `butir-bilah`. Butir
   yang muncul berurutan sempat ada di hari yang sama dan sudah dibuang.

Hal yang gampang rusak:

1. **Semua tulisan di bilah wajib kelas `teks-bilah`,** yang transparan
   selama `bilah-ringkas`. Tanpa itu ujung tulisan mengintip di tepi deret
   ikon. Transparan, bukan `v-if`, supaya nama butir tetap terbaca pembaca
   layar.
2. **Deret ikon tidak boleh `inert`.** `inert` hanya kalau tertutup dan
   bukan layar lebar.
3. **Nama sekolah lebarnya dipatok `w-52`,** supaya tidak terlipat ulang
   selama bilah melebar. Judul kelompok `h-6` yang tak terlihat di deret ikon
   sudah diganti tombol lipat dan garis pemisah sejak 3 Desember 2026, lihat
   bagian menu berkelompok di akhir berkas.
4. **Butir menu wajib `relative`,** kalau tidak pil yang `absolute`
   tergambar di atasnya dan menutupi tulisan.
5. **Akun saya milik guru di luar pil** dan memakai `bg-merek-50`
   sendiri, karena ada di blok bawah, bukan di `<nav>`.

**Nama sekolah dan peran staf hanya di kepala bilah samping,** tidak di
bilah atas putih, baik bilah terbuka maupun tertutup, atas permintaan
pemilik produk 1 Oktober 2026. Layar siswa tetap menampilkan logo dan nama
sekolah di bilah atas, karena siswa tidak punya bilah samping. Guru di bawah
1024 piksel juga, sejak 11 Oktober 2026, karena di sana bilah sampingnya
sudah diganti nav bawah. Lihat bagian nav bawah guru di akhir berkas.

Yang berbeda hanya akibat ukuran layar, dan tiga hal ini sengaja:

1. Di layar lebar bilah mendorong isi lewat `lg:pl-16` dan `lg:pl-72`. Di layar sempit
   bilah menutupi halaman dengan latar gelap, dan mengetuk latar itu
   menutupnya.
2. Di layar sempit bilah menutup begitu butir menu ditekan, lewat
   `pilihMenu`. Ditutup saat ditekan, bukan dengan mengawasi alamat, karena
   tiap halaman memasang ulang `Utama.vue` dan pengawas alamat di tata letak
   yang baru tidak pernah terpicu. Ini pernah salah.
3. Yang belum pernah memilih mulai dengan bilah tampil di layar lebar dan
   tersembunyi di HP, lewat `bacaBilahTertutup(layarLebar)`.

Selama tersembunyi di HP bilahnya `inert`, jadi Tab tidak masuk ke tautan
yang tidak terlihat.

**Bilah samping putih dengan kelompok yang selalu terbuka sejak 14 Desember
2026,** lihat bagian tampilan operator mengikuti rancangan Opsi A di akhir
berkas. Sebelumnya biru muda pucat sejak 6 Desember 2026, lihat bagian bilah biru muda dan menu gaya aplikasi pemerintah di akhir
berkas. Sebelumnya biru tua sejak 4 Desember 2026, lihat bagian beranda guru
mengikuti gambar contoh, lalu putih sejak 27 November 2026, lihat bagian
tampilan staf menu putih. Paragraf berikut sejarah yang lebih lama.

**Bilah memakai warna sekolah `merek-800` sejak 30 September 2026,**
jadi ikut kelima palet. Dulu tinta biru kehitaman, dan pemilik produk
menilainya tidak menyatu dengan latar terang. Token `tinta`,
`tinta-aktif`, dan `tinta-garis` sudah dihapus. Tulisan redup di bilah
memakai putih tembus (`white/70` ke atas), bukan abu slate, karena abu
slate-400 berkontras di bawah 4,5 banding 1 di atas merek-800.

**Butir aktif duduk di atas pil** bertulisan dan berikon `merek-700`,
supaya letak orang terbaca sekilas dan tidak menyatu dengan latar bilah.
Pilnya `merek-50` sejak bilah putih 27 November 2026, dulu putih di atas
bilah biru. Pilnya satu benda yang meluncur, lihat gerak bilah di atas.

**Keadaan sembunyi wajib dibaca di `setup`, bukan di `onMounted`.** Ini
pernah salah. Dibaca sesudah halaman tergambar membuat bilahnya sempat
muncul lalu menutup sendiri, jadi tiap pindah halaman orang melihat
animasi menutup yang tidak dia minta.

**Batang gulir disembunyikan di seluruh aplikasi** atas keputusan pemilik
produk 21 September 2026. Menggulir tetap jalan lewat roda tetikus,
sentuhan, dan papan ketik.

Yang hilang adalah petunjuk bahwa masih ada isi di bawah. Kalau nanti ada
daftar panjang yang orang bisa lewatkan tanpa sadar, beri penanda lain
seperti jumlah baris atau tombol berikutnya, jangan mengembalikan batang
gulirnya sendirian tanpa bertanya.

**Tidak ada kotak bawaan browser** atas keputusan pemilik produk 27
September 2026. Konfirmasi lewat `await tanya(isi, { tombol, bahaya })` dari
`resources/js/tanya.js`, bukan `confirm()`. Tulisan tombolnya menyebut
tindakannya, misalnya Hapus, bukan OK. Pesan kuning `pesan` dari server juga
muncul sebagai kartu yang harus ditutup. Keduanya lewat satu
`Komponen/KartuPopup.vue` yang dipasang sekali di `Utama.vue`. Kabar hijau
berhasil tetap melayang lalu hilang sendiri.

**Pop up Mohon tunggu** sejak 5 Oktober 2026, atas permintaan pemilik produk
yang ingin pop up memuat tetapi tetap ringan. Kartu putih kecil di tengah
layar dengan lingkaran CSS berwarna sekolah, muncul kalau pindah halaman atau
menyimpan lebih lama dari 400 ms. Skeleton dan garis memuat sudah ditawarkan
dan tidak dipilih. Kotaknya di `app.blade.php`, CSS-nya `.popup-memuat` di
`app.css`, dan yang memunculkannya `resources/js/memuat.js` lewat
`data-memuat` di `<html>`, diuji `tests/js/memuat.test.js`. Hal yang gampang
rusak:

1. **Tidak mengunci layar.** `pointer-events: none`, jadi klik tembus ke
   halaman. Di jaringan sekolah satu kiriman bisa macet lama, dan pop up yang
   mengunci membuat orang terjebak sampai memuat ulang.
2. **Hanya kunjungan yang `showProgress`-nya menyala.** Penyegaran papan
   pantau dan beranda Pengawasan lewat `router.reload` berjalan async dengan
   `showProgress` mati, dan pop up di sana membuat layar pengawas berkedip
   tiap 30 detik. Jangan menumpang kelas `nprogress-busy` milik Inertia,
   karena kelas itu tetap dipasang untuk kunjungan yang garisnya
   disembunyikan.
3. **Kotaknya di luar aplikasi Vue,** supaya tidak ikut dipasang ulang setiap
   pindah halaman seperti `Utama.vue`.
4. **Garis memuat bawaan Inertia dimatikan** lewat `progress: false` di
   `app.js`, supaya tidak ada dua tanda memuat sekaligus.
5. Layar pengerjaan soal siswa tidak pernah memunculkannya, karena hanya
   memakai `fetch` dan pindah lewat `window.location.href`.
6. Formulir di dalam `KartuPopup` menutupi pop up ini, karena `<dialog>` duduk
   di lapisan teratas browser. Diterima, karena Popover API yang bisa
   menembusnya belum dikenal Chrome lama dan tombolnya sudah mati selama
   menyimpan.

**Tiap butir menu selalu berisi ikon dan tulisannya.**

Nama ikon tiap butir menu disusun server bersama menunya di
`HandleInertiaRequests`, bukan dipetakan lagi di layar. Gambarnya ada di
`Komponen/Ikon.vue`, SVG yang digambar langsung tanpa pustaka ikon.

Keadaan sembunyi itu diingat per perangkat lewat `resources/js/bilah.js`.
Tanpa ingatan itu bilahnya terbuka lagi setiap pindah halaman, karena
tiap halaman Inertia memasang ulang tata letaknya. Pembacaan penyimpanan
dibungkus `try` karena bisa ditolak di jendela penyamaran, dan gagal
mengingat tidak boleh membuat halaman berhenti. Ada tesnya di
`tests/js/bilah.test.js`.

**Gaya Berwarna sejak 30 September 2026,** menggantikan Gaya Minimalis
Bersih 27 September. Pemilik produk menilai tampilan sebelumnya kaku dan
membosankan, lalu memilih arah ini dari dua pratinjau yang ditempel ke
halaman sungguhan. Isinya:

1. Warna sekolah ada di bilah samping. Judul halaman duduk di bilah atas
   putih, lihat bagian bilah atas di bawah.
2. **Untuk staf dibatalkan 27 November 2026:** kartu bergaris 1 piksel,
   bersudut 16 piksel, dan berbayangan halus, lihat bagian tampilan staf
   menu putih di akhir berkas. Layar siswa tetap seperti di bawah.
   **Kartu, daftar, dan tabel rata tanpa bayangan** sejak 3 Oktober 2026,
   karena pemilik produk menilai kartu berbayangan terlihat melayang. Token
   `shadow-kartu` sudah dihapus. Yang memisahkan kartu dari latar tinggal
   garis tepi `slate-200/80` dan beda warna, karena latar halaman abu
   kebiruan muda sedangkan kartunya putih. **Garis tepinya 2 piksel sejak 5
   Oktober 2026** atas permintaan pemilik produk yang menilai 1 piksel
   terlalu tipis, di `.kartu`, `.daftar`, `.wadah-tabel`, dan tiruan layar
   masuk di `AturTampilanSekolah.vue` yang ditulis langsung. Kotak angka
   `PapanPantau.vue` dan `HariIni.vue` sudah diganti tombol penyaring sejak 9
   Oktober 2026. Hanya bingkai luar.
   Garis antar baris di dalam daftar dan tabel, dan kotak kecil di dalam
   kartu, sengaja tetap 1 piksel atas pilihan pemilik produk, supaya daftar
   panjang tidak terlihat penuh garis. Yang masih berbayangan hanya lima
   benda yang memang berada di atas halaman: kartu popup `KartuPopup.vue`,
   pop up Mohon tunggu, kabar hijau berhasil, daftar kotak pilihan yang
   terbuka, dan bilah tombol bawah yang
   menempel, yang bayangannya mengarah ke atas untuk memberi tahu isi
   halaman tergulir di bawahnya. Tombol `rounded-tombol` dan turun satu piksel saat ditekan. **Tombol rata tanpa
   bayangan** sejak 3 Oktober 2026, termasuk butir menu aktif, dengan alasan
   yang sama. Jangan
   mengembalikan bayangan ke kartu maupun tombol tanpa bertanya. Sejak 1 Oktober 2026
   sudutnya agak tegas lewat token radius di `@theme`: `rounded-lg` dan
   `rounded-xl` jadi 6 piksel, `rounded-2xl` jadi 8 piksel. Tombol 8 piksel
   lewat token sendiri sejak 9 Oktober 2026, lihat bagian 9 Oktober di
   bawah. Lencana dan pil keadaan `rounded-md`. `rounded-full` sengaja tidak
   disentuh, karena lingkaran pilihan ganda di layar ujian harus tetap
   bulat supaya beda dari kotak pilihan ganda kompleks.
3. Judul bagian dan label ditulis huruf biasa, bukan huruf kapital kecil.
4. Keadaan kosong lewat `Komponen/Kosong.vue`, bukan `kartu text-center`
   yang ditulis ulang. Tombol Tambah diawali ikon `tambah`.
5. Layar masuk, link pengawas, dan halaman perawatan memakai
   `Layouts/Tamu.vue`. Sejak 13 Desember 2026 bentuknya mengikuti gambar
   contoh pemilik produk, bukan `pita-bulatan` lagi, lihat bagian layar masuk
   baru di akhir berkas.

Kelompok pilihan seperti jenis soal memakai tombol biasa yang berjajar, dan
yang terpilih `tombol-utama`. Kelas `tombol-pil` sudah dihapus 9 Oktober 2026.

**Pengaturan nyala mati berupa sakelar** sejak 3 Oktober 2026, atas
permintaan pemilik produk: kelas `sakelar` pada `input type="checkbox"`
dengan `role="switch"`. Memilih dari daftar (soal bank, siswa sesi, daftar
hadir) dan kunci pilihan ganda kompleks sengaja tetap kotak centang, karena
sakelar di tiap baris terbaca seperti menyalakan sesuatu, bukan memilih.

Hal yang gampang rusak:

1. **Warna pita `pita-bulatan` wajib `merek-700`,** karena
   `WarnaSekolahTest` hanya menjamin tulisan putih terbaca di atas warna itu.
2. **Motif ditulis tanpa `mask-image` dan tanpa elemen semu.** Cincinnya
   ditutup `linear-gradient` merek dari kiri. Chrome lama di HP siswa belum
   mengenal `mask-image` tanpa awalan.
3. **`:focus-visible` ada di `@layer base`.** Kalau dipindah keluar
   lapisan, aturan itu menang atas semua kelas dan kotak isian mendapat dua
   tanda fokus.
4. **Layar pengerjaan soal siswa tidak mendapat pita, motif, maupun gerak
   baru.** Pilihan jawabannya hanya berganti warna halus. Satu pengecualian
   atas permintaan pemilik produk: tanda air nama dan kelas, lihat bagian 10
   Oktober 2026 tentang tanda air.
5. **Pratinjau layar masuk di `Komponen/AturTampilanSekolah.vue` meniru `Tamu.vue`.**
   Kalau layar masuk berubah, tiruannya ikut disesuaikan.

**Sejak 27 November 2026 bilah atas staf tembus pandang dan judulnya
text-2xl rata kiri,** lihat bagian tampilan staf menu putih di akhir
berkas. Bagian ini sekarang hanya berlaku utuh untuk layar siswa.

**Judul halaman menyatu dengan bilah atas putih** sejak 1 Oktober 2026,
atas permintaan pemilik produk. Tidak ada lagi pita judul berwarna
terpisah. Bilah atas `kepala-halaman` di `Utama.vue` menempel di atas dan
selalu tampil, baik bilah samping terbuka maupun tertutup. Isinya dari
kiri: tombol tiga garis (hanya saat bilah samping tertutup, karena saat
terbuka ia sudah ada di kepala bilah), lalu di kanan judul beserta pil `status` dan keterangan, lalu celah `aksi`.
Judulnya rata kanan dan tanpa ubin ikon, keputusan pemilik produk 1
Oktober 2026. Jangan mengembalikan ubin ikon atau memindahkan judul ke
kiri tanpa bertanya. Satu pengecualian sejak 11 Oktober 2026: guru di bawah
1024 piksel rata kiri dengan nama sekolah di atas judul, lihat bagian nav
bawah guru. Hal yang gampang rusak:

1. **Tingginya 80 piksel, sama dengan kepala bilah `h-20`,** supaya garis
   bawah keduanya segaris. Bilah atas memakai `min-h-[79px]` karena garis
   bawahnya menambah satu piksel. Kalau salah satunya diubah, ukur ulang.
2. **Di bawah 640 piksel celah `aksi` tidak di bilah atas.** Sejak 3
   Oktober 2026 isinya digambar di baris pertama isi halaman yang ikut
   tergulir, lewat `aksiDiAtas` di `Utama.vue` yang membaca `layarSm` dari
   `resources/js/layar.js`. Dulu tombolnya turun ke
   baris kedua bilah atas yang menempel dan memakan sampai 160 piksel
   layar HP. Celahnya hanya digambar di satu tempat, jangan digambar dua
   kali dengan `hidden`. Layar siswa tidak ikut. Judul tetap dibatasi
   `min-w-32` di layar lebar. Tombol di celah `aksi` memakai
   `tombol-kecil`, bukan `w-full`. Keterangan disembunyikan di HP.
3. **Celah `status` duduk di samping judul** dalam baris yang sama. Baris
   judulnya `flex-wrap` dan `.kepala-halaman .pil` memakai `truncate`.
   Tanpa keduanya judul dan pil saling memotong sampai tinggal satu huruf,
   atau pil melebarkan halaman.
4. **Celah `kaki` menempel di bawah layar** lewat `sticky`, bukan `fixed`
   di tiap halaman. `PratinjauImpor.vue` dulu punya bilah `fixed` sendiri
   dan sudah dipindah ke `kaki`.
5. Kabar hijau berhasil melayang di tengah bawah.

`Utama.vue` juga punya celah `pita` untuk pita warna sekolah di bawah bilah
atas, dipakai daftar ujian dan layar selesai siswa sejak 10 Oktober 2026.
Lihat bagian layar siswa lebih hidup di bawah.

**`.daftar` dan `.wadah-tabel` wajib `relative`.** Tulisan `sr-only` di
kepala tabel berposisi absolute, dan tanpa leluhur berposisi ia lolos dari
pemotong overflow. Halaman Paket ujian di HP pernah bisa digeser 466 piksel
ke samping karenanya.

**Halaman paket guru hanya punya satu bilah judul** sejak 29 September 2026, karena
pemilik produk merasa dua pita dengan empat tombol berbingkai bertumpuk
terlalu ramai. Tidak ada tombol Daftar paket, karena menu Paket ujian di
bilah samping sudah melakukannya. Ambil dari bank dan Unggah Excel berupa
tombol `tombol-sekunder tombol-kecil` di baris pertama isi, dan Hapus paket
tombol `tombol-bahaya` di bawah halaman yang selalu lewat konfirmasi
`tanya`, atas permintaan pemilik produk 3 Oktober 2026. Sebelumnya
ketiganya kelas `tautan`. Kembali ke soal di halaman bank, unggah, dan
periksa impor sempat tetap `tautan`, dan sejak 5 Oktober 2026 ikut jadi
tombol sekunder kecil, lihat bagian 5 Oktober tentang teks bergaya tautan.

**Paket guru tanpa langkah** sejak 3 Oktober 2026, atas permintaan pemilik
produk. Langkah Soal dan Ajukan beserta `LangkahPaket.vue` dan alamat
`?langkah=` sudah dihapus. Halaman paket hanya halaman tulis soal, dan
tombol **Kirim** di bilah bawah langsung mengajukan paket ke operator.
Jangan mengembalikan langkah atau tab tanpa bertanya.

Kirim mati sampai `alasanBelumKirim` di `PerakitanPaket.vue` kosong, dan
alasannya tampil kecil di samping tombol supaya guru tahu kenapa:

1. Belum ada soal, atau belum mencapai target operator kalau sudah diisi.
   Target boleh diisi operator kapan saja selama paket draf, dan sejak 5
   Oktober 2026 biasanya sudah terisi sejak paketnya lahir.
2. Skor esai 100 atau lebih padahal masih ada soal pilihan. Sama dengan
   `BobotOtomatis::periksa`, yang tetap penjaga terakhir di `ajukan`.
3. Formulir tulis soal masih berisi soal yang belum disimpan, dibaca dari
   `adaIsian` yang diekspos `TulisSoal.vue`. Tanpa itu soal setengah jadi
   hilang begitu paketnya terkirim.

**Satu warna tindakan untuk staf dan siswa,** bawaannya biru sedang
`merek-700`, ditulis sebagai token di `resources/css/app.css`. Sejak 30
September 2026 operator memilih satu dari lima palet sekolah lewat
`data-warna`, lihat bagian 30 September di bawah. Kelas `tombol-siswa`
sudah dilebur ke `tombol-utama` atas keputusan pemilik produk 27
September 2026. Tidak ada tombol hitam.

Yang tetap dijaga dari keputusan 21 September: **tindakan tidak pernah
hijau.** Di layar siswa hijau emerald berarti tersimpan dan terisi, dan
tombol Kumpulkan yang hijau gampang terbaca sebagai aman padahal tidak
bisa dibatalkan. Jadi hijau hanya untuk tersimpan, benar, dan berhasil.

**Satu huruf Inter untuk isi dan judul** sejak 30 September 2026,
menggantikan Plus Jakarta Sans dan Poppins atas pilihan pemilik produk.
Jangan menambah huruf kedua untuk judul, cukup `font-semibold`. I besar
dan l kecil tergambar sama, dan fitur `cv05` serta `cv08` yang
membedakannya tidak ikut di berkas Fontsource, jadi menyetelnya lewat CSS
tidak berpengaruh apa apa. Dipasang dari paket Fontsource di `app.js`, bukan
Google Fonts, supaya dibangun Vite ke `/build/` dan ikut disimpan
`pekerja-ujian.js`. Kalau dari Google Fonts, memuat ulang halaman ujian
saat jaringan mati kehilangan hurufnya.

**Beranda guru dan superadmin punya kolom kanan** lewat celah `samping` di
`Utama.vue`, berisi **kalender bulanan** (`Komponen/Kalender.vue`) sejak 3
Oktober 2026, menggantikan kartu pintasan yang isinya sama persis dengan
menu bilah samping. Tanggal bertanda disusun `App\Support\TanggalPenting`:
guru mendapat batas pengumpulan soal dan jadwal ujian paket buatannya
sendiri, superadmin mendapat hari langganan tiap sekolah berakhir. Semuanya
dikirim sekali untuk setahun, jadi ganti bulan tidak bertanya ke server.
Susunan bulannya di `resources/js/kalender.js`, dirangkai dari angka dan
bukan `toISOString`, karena UTC menggeser tanggal di WIB. Ada tesnya di
`tests/js/kalender.test.js`. Judul halaman boleh
punya satu pil keadaan lewat celah `status`, misalnya tenggat setoran.
Beranda operator sengaja tidak memakai kolom kanan sampai 19 November 2026,
lihat bagian grafik ringkasan beranda operator di akhir berkas.

**Patokan layar staf ada dua sejak 3 Oktober 2026: HP 360 piksel dan
laptop 1366 kali 768,** atas permintaan pemilik produk karena tidak semua
guru dan operator punya laptop. Periksa juga 320 dan 412. Aturan HP
lengkapnya di `DESIGN.md` bagian beranda staf. Yang gampang rusak:

1. **Tabel yang lebih lebar dari HP jadi kartu.** `TabelPaket.vue` punya
   daftar kartu sendiri untuk HP. Tabel lain cukup kelas `tabel-hp` di
   `app.css` dengan `data-label` di tiap sel. Kelas itu memakai
   `max-width`, bukan sintaks rentang, supaya Chrome lama yang tidak
   mengenal rentang tetap menumpuk tabelnya.
2. **Tombol jarang di tiap baris disembunyikan di HP** dan muncul lewat
   tombol: Tahan atau hapus pilihan di `TulisSoal.vue`, Atur urutan di
   `DaftarSoal.vue`. Gembok pilihan yang sedang terkunci tetap tampil,
   supaya guru tahu pilihan itu tidak diacak.
3. **Satu tombol Ubah per baris** di Siswa, Mapel, dan Tahun ajaran, di HP
   maupun laptop. Hapus dan Kata sandi baru ada di dalam formulir Ubah,
   keputusan pemilik produk 3 Oktober 2026.
4. **Ketuk soal di daftar soal menggulir ke formulir,** karena sejak 16
   Oktober 2026 ketukan itu membuka soalnya di formulir untuk diubah, dan
   daftarnya ada di bawah formulir. Tanpa itu ketukannya seperti tidak
   berbuat apa apa.
5. **Pilih berkas tanpa kotak bawaan browser** yang menulis "Choose File":
   isian `sr-only` di dalam `<label>`, seperti `Komponen/UnggahExcel.vue`
   untuk Excel di tiga layar impor. `PilihBerkas.vue` dihapus 12 Oktober
   2026 karena tidak ada lagi yang memakainya.
6. **Batas HP 640 piksel di JavaScript hanya lewat `resources/js/layar.js`**
   (`layarSm`, sama dengan `sm:`). Dipakai kalau sesuatu harus digambar di
   tempat lain di HP, bukan sekadar disembunyikan. Jangan membuat
   `matchMedia` 640 piksel sendiri di halaman. Batas 1024 piksel untuk
   bilah samping juga di sana (`layarLg`) sejak 3 Oktober 2026.
7. **Tulis soal paket guru di HP:** tombol jenis soal jadi satu baris
   tiga kotak, atas pilihan pemilik produk 3 Oktober 2026.
8. **Papan nomor soal dan daftar soal terlipat di HP,** atas permintaan
   pemilik produk 3 Oktober 2026. Judul keduanya jadi tombol pembuka
   (`<h2>` berisi `<button aria-expanded>`) dengan ringkasan jumlah soal
   dan panah, dan isinya `v-show` lewat `layarSm`. Di layar lebar selalu
   terbuka tanpa tombol. Keduanya mulai tertutup tiap halaman dibuka, tidak
   diingat. Ketuk soal di daftar tetap menggulir ke formulir.

Kolom kanan baru
muncul di 1280 piksel ke atas, di bawah itu ia turun ke bawah isi utama.
Butir menu 40 piksel di layar lebar supaya seluruh menu muat di tinggi
720 piksel tanpa terpotong, sedangkan di layar sempit butirnya tetap 44
piksel karena dipakai dengan jari.

**Dibatalkan 3 Desember 2026:** menu operator sekarang urut kerja dengan
kelompok yang bisa dilipat, lihat bagian menu berkelompok di akhir berkas.
Paragraf berikut sejarahnya.

Menu operator dipilah dua kelompok saja yaitu Ujian dan Data induk. Guru
dan siswa ikut Data induk. Kelompok ketiga membuat menunya melebihi
tinggi layar laptop dan butir terakhir tertutup blok akun di bawah.
Pengaturan sengaja paling bawah Data induk, karena paling jarang dibuka.
Kalau menunya terpotong, butir itulah yang tertutup.

**Tahun ajaran dan Tampilan sekolah jadi satu butir Pengaturan sejak 4
Oktober 2026,** atas permintaan pemilik produk. Keduanya sama sama dibuka
sekali di awal tahun atau saat sekolah mulai berlangganan, jadi ditumpuk di
satu halaman yang tergulir, bukan tab. Halamannya `Pages/Operator/Pengaturan.vue`
yang tipis, isinya `Komponen/AturTahunAjaran.vue` dan
`Komponen/AturTampilanSekolah.vue`. Hal yang gampang rusak:

1. **Yang menyimpan tetap `TahunAjaranController` dan `TampilanController`,**
   beserta seluruh alamatnya. Yang pindah hanya pembacaan layar, ke
   `Operator\PengaturanController`. `GET /operator/tahun-ajaran` dan
   `GET /operator/tampilan` sudah tidak ada.
2. **Semua pengiriman memakai `preserveScroll`,** karena halamannya panjang
   dan tanpa itu menyimpan tampilan melempar operator kembali ke atas.
3. **Pratinjau layar masuk duduk di bawah kartu Identitas sekolah,** bukan di kolom
   kanan lewat celah `samping` seperti dulu, dan lebarnya dipatok `max-w-sm`
   supaya tidak melar selebar halaman.
4. **Judul bagian `h2`, judul kartu di dalamnya `h3`,** karena judul halaman
   sekarang Pengaturan.

**Kelas tidak punya butir menu sendiri sejak 4 Oktober 2026,** jadi Data
induk berkurang satu butir. Kelas ikut dibuat sendiri dari kolom KELAS saat
berkas siswa diimpor, dan PRD baris 137 menyebut pekerjaan operator sengaja
hanya impor siswa, mapel, dan akun guru. Yang tersisa untuk kelas hanya
pekerjaan memperbaiki yaitu ganti nama yang salah ketik, betulkan jenjang
dan jurusan, buat kelas kosong, dan hapus kelas kosong. Semuanya pindah ke
layar Siswa yang memang sudah berbentuk satu halaman per kelas, sebagai dua
tombol kecil Ubah kelas dan Tambah kelas di samping pemilih kelas. Digabung ke
Siswa, bukan ke Kelas, supaya tidak ada ketukan tambahan di depan pekerjaan
yang paling sering dibuka yaitu impor siswa dan cetak kartu ujian.
`Operator/Kelas.vue` beserta `GET /operator/kelas` sudah dihapus, tiga
alamat lainnya tetap. Hal yang gampang rusak:

1. **Formulir kelas digambar di luar rangkaian keadaan kosong,** supaya
   tetap bisa dibuka waktu sekolahnya belum punya satu kelas pun. Keadaan
   kosong Belum ada kelas membuka formulir itu di tempat, bukan menautkan ke
   halaman lain.
2. **Membuka salah satu formulir menutup yang lain.** Formulir siswa dan
   formulir kelas duduk di halaman yang sama, dan dua formulir terbuka
   sekaligus membingungkan.
3. **Wali kelas dipilih lagi di formulir kelas sejak 28 Oktober 2026,**
   karena rapor wali kelas membacanya. Sempat tidak diisi dari layar sejak 4
   Oktober. `KelasController::periksa` hanya menerima guru aktif sekolah itu.
   Lihat bagian buku nilai dan rapor di akhir berkas. Ada tesnya di
   `MapelKelasTest`.
4. **Pilihan tingkat 7 sampai 13,** sama dengan yang sudah diizinkan
   validasinya, supaya pelanggan SMP atau MTs bisa memakainya.

Butir 40 piksel itu lewat `lg:min-h-10` di `Utama.vue`. Sampai 30
September 2026 kodenya masih 44 piksel di semua layar, dan baru
dibetulkan saat butir Tampilan sekolah ditambah.

Itupun belum cukup. Nama sekolah yang dua baris membuat isi bilah 20
piksel lebih tinggi dari ruangnya, dan Tampilan sekolah tertutup tombol
Keluar. Sejak 30 September 2026 jarak kepala, antar kelompok, dan kaki
bilah dirapatkan, dan judul kelompok `h-6`.

Kepala bilah dan bilah atas sama sama 80 piksel dengan isi di tengah, jadi
tombol tiga garis tidak terlihat bergeser saat bilah dibuka tutup. Dulu 72
piksel, dan pemilik produk menilai nama sekolah dua baris terlalu rapat ke
tepi atas layar. Delapan piksel tambahannya diambil dari jarak atas menu
(`pt-1`) dan jarak antar kelompok (`mt-2`). Di 1366x720 menu operator dulu
pas 580 dari 580 piksel tanpa sisa sama sekali. Sejak butir Kelas dihapus
dan Tahun ajaran dilebur ke Pengaturan pada 4 Oktober 2026, ada sisa dua
butir yaitu 80 piksel. Rapor (28 Oktober) dan Simulasi (22 November 2026)
memakai keduanya, jadi menu operator 11 butir kembali pas 580 dari 580
piksel tanpa sisa. Diukur lewat browse: butir Pengaturan berakhir di 620
piksel, tombol Keluar mulai di 664. **Sejak 3 Desember 2026 kelompok bisa
dilipat,** jadi menu terbuka jauh lebih pendek. Deret ikon tetap menampilkan
semua butir. Sejak Hasil ujian ditambah 3 Desember 2026 isinya 12 butir, dan
diukur lewat browse di 1366x720 butir terakhir berakhir di 635 piksel, tombol
Keluar mulai di 664, tanpa gulir. Butir ke 13 perlu diukur lagi. Lihat bagian
menu berkelompok di akhir berkas.

**Beranda operator berupa papan paket** sejak 27 September 2026, disusun
`App\Support\BerandaOperator`. Menggantikan tahapan berurutan atas
permintaan pemilik produk supaya beranda hanya berisi urusan soal. Isinya
dari atas:

1. Pil tenggat setoran di judul, merah kalau sudah lewat.
2. **Alur kerja** sejak 12 November 2026, atas permintaan pemilik produk yang
   ingin alur pengerjaan operator terbaca ringkas. Ini sengaja mengembalikan
   sebagian tahapan berurutan yang diganti 27 September. Sudah ditanyakan dan
   pemilik produk tetap memilihnya, dengan bentuk daftar bernomor berstatus di
   paling atas. Enam langkah: Data induk, Ketentuan soal, Periksa paket,
   Jadwal ujian, Hari ujian, Nilai dan rapor. Tiap langkah satu kalimat
   pendek dan tombol Buka. Disusun `BerandaOperator::alur` dari paket dan
   periode yang sudah dimuat, ditambah satu query jadwal. Yang gampang rusak:
   langkah pertama yang `selesai` false tersorot dengan tombol utama, Nilai dan
   rapor tidak pernah bercentang (`selesai` null), dan hijau hanya untuk
   centang selesai. **Pita kuning data induk sudah dilebur ke langkah 1**,
   jadi kalimat dan tombolnya kini di sana. Jangan menambah kalimat penjelasan
   di tiap langkah.
   Tombol langkah 1 menuju halaman kekurangan **pertama** lewat prop
   `alamatDataInduk` dari `BerandaOperator::kurangDataInduk`: Pengaturan
   untuk tahun ajaran, Mata pelajaran, Siswa untuk kelas dan siswa, Guru.
   Sampai 12 November 2026 tombolnya selalu ke Pengaturan, dan pemilik produk
   mendarat di Tampilan sekolah padahal yang kurang mapel dan siswa. Hari itu
   seluruh tautan ikut disisir. Dua lagi yang dibetulkan: Isi target membuka
   panel aturan `PeriksaPaket.vue` kalau target kosong walaupun durasi terisi,
   dan `return_url` Tripay menuju `#langganan`. Tombol baru yang menunjuk
   halaman lain wajib dicek tulisannya terhadap isi halaman tujuannya.
3. Satu baris kemajuan, yaitu soal terkumpul dibanding total target. Sejak
   19 November 2026 pindah ke tengah donat kartu Ringkasan.
   Soal yang melebihi target sengaja tidak dihitung, supaya satu paket
   yang kelebihan tidak menutupi paket lain yang masih kosong.
4. Perlu tindakan: paket kurang soal yang tenggatnya lewat, paket yang
   diajukan, dan paket tanpa target. Masing masing dengan satu tombol.
5. Semua paket dengan batang soal per target dan jalur status, terbaru
   dibuat paling atas sejak 21 November 2026.

Pemilik produk minta halaman ini tidak kosongan dan tidak terlihat seperti
hasil generator. Jangan menambah deretan kartu angka besar. Tiap angka di
sini harus bisa ditindaklanjuti dari barisnya sendiri. Sejak 14 Desember
2026 ada empat kartu angka yang masing masing tautan ke halamannya, lihat
bagian tampilan operator mengikuti rancangan Opsi A di akhir berkas.

**Penempatan peserta memperingatkan paket yang tidak cocok dengan kelas.**
Tiap paket di rinci sesi membawa `kelas_ids`, yaitu kelas tujuan yang
dipilih guru di tabel `paket_kelas`. Paket yang cocok naik ke atas dan langsung
terpilih kalau hanya satu. Ini sengaja hanya peringatan, bukan larangan,
karena ujian susulan dan kelas gabungan itu sah.

**Jalur utama menjadwalkan ujian adalah Jadwalkan ujian** sejak 4 Oktober
2026, atas permintaan pemilik produk yang menilai alur lama terbalik dari cara
sekolah berpikir. Menunya ikut berganti nama jadi Jadwal ujian. Operator
memilih satu paket terkunci, menulis tanggal dan jam, lalu siswa kelas tujuan
paket itu sudah tercentang, mulanya satu ruang per kelas sejak 21 November
2026, lihat bagian ruang per kelas di akhir berkas. Layarnya
`Pages/Operator/JadwalkanUjian.vue`, servernya `jadwalkan` dan `simpanJadwal`
di `Operator\SesiUjianController`. Hal yang gampang rusak:

1. **Alamat `sesi/jadwalkan` wajib di atas `sesi/{sesi}`** di `routes/web.php`,
   sama seperti `staf/akun-guru`.
2. **Jam selesai dihitung dari `paket.durasi_menit`,** tidak ditanyakan.
   Mengunci paket sudah menolak paket tanpa durasi, jadi angkanya pasti ada.
3. **Ruang dan jam yang sudah dipakai ditumpangi, bukan dibuatkan sesi
   kedua.** Satu ruang hanya punya satu token, dan `periksa` memang sudah
   menolak dua sesi di satu ruang pada jam yang sama. Sesi yang sudah dibuka
   ditolak, karena tokennya sudah terbit.
4. **Siswa yang sudah dijadwalkan untuk paket yang sama tidak ikut
   tercentang,** supaya kelas yang dibagi dua ruang tidak tergandakan.
   Daftarnya dibaca dari `peserta_ujian` dan dikirim sebagai
   `sudah_dijadwalkan`.
5. **Tombol Jadwalkan di luar `<form>`,** di kartu Ringkasan celah `samping`
   mulai 1280 piksel dan di celah `kaki` di bawahnya, jadi formulirnya diberi
   id dan tombolnya memakai atribut `form`. Lihat bagian rancang ulang
   Jadwalkan ujian di akhir berkas.
6. **Membuat sesi kosong tetap ada,** untuk ruang campuran. Sejak 3 Desember
   2026 ia bagian terlipat Ruang kosong saja di bawah halaman Jadwal susulan,
   dan tombol Jadwal susulan membuka formulir susulan, lihat bagian susulan
   sekali isi di akhir berkas. Jangan dihapus.

**Papan setoran soal berbentuk papan analitik** sejak 4 Oktober 2026, atas
permintaan pemilik produk. Sejak 5 Oktober 2026 dua bagian: Ketentuan, satu
baris per jenis ujian, lalu Pengumpulan. Pemilik produk sempat ditawari
menghapus menunya karena beranda operator menampilkan baris yang sama, dan
memilih mempertahankannya.

**Pengumpulan disusun ulang sore 5 Oktober 2026** karena pemilik produk
menilainya kurang rapi dan sulit dimengerti. Dari atas: pilihan jenis ujian di
samping judul, satu kartu kemajuan seperti beranda operator, tombol keadaan
yang sekaligus berisi angkanya (Belum setor 1), kotak cari, lalu tabel lima
kolom Paket, Guru, Soal, Keadaan, Lihat yang mengikuti `TabelPaket.vue`. Kartu
tiga angka (guru belum selesai, soal terkumpul, paket lengkap per jenis) dan
kolom Mapel, Jenis, Jenjang, Target, Kurang sudah dibuang. Pemilik produk
memilih angka di tombol dari dua pratinjau, bukan tiga kotak angka besar.
**Kolom Jenjang kembali 13 Oktober 2026** atas permintaan pemilik produk, dan
urutan kolomnya jadi Jenjang, Guru, Paket, Soal, Status. Judul Keadaan berganti
Status atas tulisan pemilik produk sendiri.
Jenjang berisi "Kelas XII" saja, bukan nama kelas tujuan seperti
XII DKV 1 yang ditawarkan dan tidak dipilih. Jenjang di tulisan kecil bawah
nama paket ikut dibuang supaya tidak tertulis dua kali, kecuali di kartu HP
yang tidak punya kolom. Diurutkan lewat `tingkat_angka`, bukan tulisannya,
karena tulisan romawi menaruh Kelas IX sebelum Kelas VII. Di hari yang sama
ditambah kotak pilihan jenjang di samping kotak cari, lewat `jenjang` di
`saring`. Seperti kotak cari, ia hanya menyaring tabel, tidak mengubah angka di
pilihan status maupun batang kemajuan. Paket tanpa jenjang hanya tampil di
Semua jenjang. Judul kolom yang tidak sedang dipakai mengurutkan bertanda ↕
abu, supaya terbaca bisa ditekan.

**Penyaring status jadi kotak pilihan 13 Oktober 2026,** atas permintaan
pemilik produk supaya Status, Jenjang, dan kotak cari muat satu baris. Dulu
deretan empat tombol berangka yang terlipat dua baris. Ini membatalkan
pilihan 5 Oktober tentang angka di tombol.
Hal yang gampang rusak:

1. **Angka per keadaan duduk di pilihan penyaringnya sendiri,** "Belum setor
   (1)", jadi tiap angka tetap menyaring tabelnya tanpa ditulis dua kali.
   Jangan mengembalikan kartu angka terpisah di atasnya. Angkanya hanya
   terbaca saat kotaknya dibuka, dan itu diterima pemilik produk.
2. **Tenggat dibaca semua, bukan `->first()`.** `periode_setoran` berisi satu
   baris per jenis ujian, dan layar yang hanya membaca baris pertama membuat
   sekolah yang mengisi UTS dan UAS kehilangan salah satunya. Sejak 12
   November 2026 beranda operator dan beranda guru juga membaca per jenis
   ujian. Dulu tenggat UTS yang lewat ikut menandai paket UAS lewat tenggat
   di Perlu tindakan, dan tagihan guru untuk paket UAS menyebut tenggat UTS.
   Pil tenggat di judul beranda operator menyebut tenggat terdekat yang belum
   lewat, atau yang terakhir lewat kalau semuanya sudah lewat. Tesnya di
   `BerandaOperatorTest` dan `PekerjaanGuruTest`.
3. **Urutan, penyaring, dan angka ada di `resources/js/setoran.js`,** bukan
   di dalam komponennya, dan diuji `tests/js/setoran.test.js`. Sejak 21
   November 2026 bawaannya paket terbaru dibuat paling atas, lihat bagian di
   akhir berkas. Judul Status yang ditekan mengurutkan keadaan menurut
   artinya yaitu belum, sebagian, sudah, bukan abjad.
   Angkanya dihitung `ringkas` di layar, bukan di server, supaya ikut
   pilihan jenis ujian. Soal yang melebihi target tidak dihitung, sama
   dengan `BerandaOperator`. Kolom Soal diurutkan menurut kekurangannya dan
   mulai dari yang paling kurang (`turunDulu`).
4. **Di HP tiap paket satu kartu,** sama dengan `TabelPaket`, jadi
   pengurutan lewat judul kolom hanya ada di layar lebar. Penyaring dan
   kotak cari tetap jalan di HP. Pilihan jenis ujian hanya tampil kalau
   tagihannya berisi lebih dari satu jenis ujian, dan bentuknya kotak
   bersambung di samping judul, terpisah dari baris penyaring tabel.
5. **Ketentuan tidak satu kartu dengan angka,** sejak 5 Oktober 2026. Dulu
   tenggat duduk di kolom seperempat lebar di samping tiga angka, tulisannya
   terlipat per kata, dan pemilik produk menilainya berantakan. Sekarang
   `ul.daftar` seperti halaman Mata pelajaran, satu baris untuk **tiap** jenis
   ujian termasuk yang Belum diatur, dengan tombol Ubah atau Atur dan empat
   kotak berlabel Tenggat, Target soal, Dikerjakan siswa, Durasi yang sama
   persis dengan label isian formulirnya. Jangan kembali ke satu kalimat
   bertitik, karena di HP terlipat per potongan.
6. **Formulir terbuka di baris jenis ujiannya sendiri,** tanpa pilihan jenis
   ujian. Dulu ada pilihan itu, dan angka UAS ikut tersimpan ke UTS kalau
   operator menggantinya sesudah formulir dibuka. Hapus ketentuan di bawah
   garis dalam formulir lewat `tanya`, alamatnya
   `DELETE /operator/setoran/{jenis}`, dan tidak mengubah paket yang sudah
   mewarisi angkanya.
7. **Kemajuan, tombol, dan tabel hanya tampil kalau ada paket bertarget.**
   Tanpa itu angkanya nol semua dan tidak ada yang bisa ditindaklanjuti,
   jadi yang tampil hanya keadaan kosong.

Guru dan superadmin memakai daftar pekerjaan dengan gaya kartu. Guru
mengampu beberapa mata pelajaran yang keadaannya berbeda beda, dan
pekerjaan superadmin berulang tiap bulan.

**Logo sekolah diunggah operator** lewat bagian Tampilan sekolah di halaman
Pengaturan sejak 30 September 2026. Lambang huruf awal lewat
`App\Support\Inisial` yang dulu tercatat di sini sudah tidak ada di kode.

Nama, logo, nama aplikasi, dan warna datang dari satu prop `merek`. Kepala
bilah samping memakai nama dan warnanya, layar siswa juga logonya. Prop
itu disusun `TampilanSekolah::merek`, dan servernya yang
memilih antara sekolah dan aplikasi. Jangan mengembalikan pemilihan itu ke
layar lewat rantai `??`, karena prop kosong tidak selalu sampai ke Vue
sebagai `null` dan superadmin kebagian kotak kosong.

## Keadaan sekarang

**Tahap nol selesai** kecuali satu hal. Migrasi tujuh belas tabel, model
beserta relasinya, autentikasi empat peran, dan layar operator untuk tahun ajaran,
mata pelajaran, kelas, akun guru, pengampu, data siswa, serta cetak
kartu ujian sudah jalan dan ada tesnya.

**Impor siswa dari Excel jalan sejak 27 September 2026**, setelah sempat
ditunda. Satu berkas untuk seluruh sekolah dengan kolom KELAS, lewat
`/operator/siswa/impor`, tiga langkah seperti impor soal. Satu pintunya
`App\Support\ImporSiswa`, dan `periksa` dipanggil lagi saat menyimpan karena
kiriman dari layar tidak dipercaya. Dua hal yang disengaja:

1. Template dibuat per sekolah. Kolom KELAS berupa daftar dari lembar
   tersembunyi `Daftar kelas`, karena rumus daftar Excel dibatasi 255 huruf.
   Daftar itu sengaja tidak menolak isian lain, karena kelas yang belum ada
   ikut dibuat di tahun ajaran aktif. Sejak 3 Oktober 2026 jenjangnya dibaca
   dari awal nama kelas, bukan dari kolom TINGKAT yang sudah dibuang. Layar
   periksa menandai kelas baru dengan lencana biru supaya salah ketik
   seperti X TKJ1 ketahuan sebelum disimpan.
2. NISN yang sudah terdaftar dilewati, bukan ditolak, supaya berkas yang
   sama aman diunggah ulang. NISN yang terbaca angka diberi nol di depan
   sampai sepuluh digit.

Menyimpan 500 akun makan sekitar 30 detik karena bcrypt, dulu dua menit
sebelum biayanya diturunkan ke 10 pada 4 Oktober 2026, jadi
`set_time_limit(0)` di controllernya memang disengaja.

**Tahap satu selesai.** Bank soal guru jalan lewat dua jalur. Mengetik di
aplikasi adalah jalur utama, dan mengunggah template Excel dengan pratinjau
tiga langkah jadi jalur kedua untuk guru yang menyiapkan soal di rumah
tanpa internet.

Layar menulis soal dibuat seperti mengisi formulir daring atas permintaan
pemilik produk 21 September 2026. Jenis soal dipilih dari satu daftar dan
bagian jawaban berganti mengikutinya. Pilihan ganda dan pilihan ganda
kompleks memakai baris pilihan yang bisa ditambah dan dihapus, dua sampai
lima mengikuti template Excel. Sejak 3 Oktober 2026 lembar baru langsung
berisi lima pilihan A sampai E (`lembarKosong` di `soal/lembar.js`), dan
pilihan yang dibiarkan kosong dibuang saat disimpan. Esai tidak punya kolom
jawaban sama sekali.

Dua hal yang membuat menulis puluhan soal berturut turut jadi cepat, dan
keduanya gampang hilang kalau layarnya dirombak lagi:

1. Tombol `Simpan lalu tulis lagi` membawa kembali ke formulir kosong
   dengan mapel, jenis, bab, level, dan tingkat soal sebelumnya. Keterangan
   itu ikut di alamatnya, bukan di sesi, supaya halaman yang dimuat ulang
   tetap benar.
2. Isian soalnya dikosongkan sendiri lewat `onSuccess`. Inertia memakai
   ulang komponen halaman yang namanya sama, jadi tanpa itu guru mengetik
   soal berikutnya di atas soal yang baru saja dia simpan. Ini pernah
   terjadi dan hanya ketahuan waktu layarnya dibuka sungguhan.

**Bab, level, kelas, dan bobot bukan milik tiap butir soal.** Keempatnya
ada di satu bilah di atas, berjudul berlaku untuk semua soal yang Anda
tulis di sini, dan diatur sekali di awal. Kartu soalnya sendiri cuma
berisi pertanyaan, jenis, jawaban, dan gambar.

Ini keputusan pemilik produk dan bukan sekadar selera. Menanyakan empat
keterangan tiap butir membuat guru berhenti di soal kelima, dan jalur
mengetik di aplikasi akan kalah lagi oleh Excel. Jangan mengembalikannya
ke dalam kartu soal.

Dua penyesuaian yang menyertainya:

1. Skor maksimal esai dulu di dalam kotak jawaban. Sejak 12 Oktober 2026
   isian itu tidak ada sama sekali, lihat bagian skor esai di akhir berkas.
2. Bab memakai `datalist` berisi bab yang sudah pernah dipakai di mapel
   itu. Tanpa itu guru menulis Aljabar, aljabar, dan Bab Aljabar sebagai
   tiga bab berbeda, dan perakitan paket otomatis jadi kacau.

Menghapus satu baris pilihan menggeser nomor pilihan di bawahnya, jadi kunci
jawaban ikut digeser di `hapusPilihan`. Tanpa itu kunci diam diam menunjuk
pilihan lain dan guru tidak akan pernah sadar sampai nilai keluar salah. Yang sudah ada: penyaring bab, jenis, level, dan pencarian;
unggah gambar yang dikecilkan ke lebar 800 piksel dan diubah ke WebP;
penomoran versi soal yang sudah pernah diujikan; serta peringatan soal kembar
lewat `sidik_teks`.

**Gambar dikecilkan di browser guru sebelum dikirim** lewat
`resources/js/gambar.js`, sejak 29 September 2026. Foto kamera HP sering
melewati batas unggah PHP 2 MB dan dibuang sebelum aplikasi sempat
melihatnya. Hasilnya WebP selebar 800 piksel. Pintu gambar di browser (tulis
soal, soal cerita, dan logo sekolah) wajib lewat sana. Unggah gambar terpisah
di impor Excel sudah dihapus 12 Oktober 2026. Pintu keempat sejak 12 Oktober 2026, gambar yang ditempel langsung di
template Excel, tidak lewat browser dan dikecilkan server lewat
`GambarSoal::simpanIsi`. Folder `public/storage` dibuat lewat PowerShell seperti di `PANDUAN.md`,
bukan `artisan storage:link` yang di Windows mengaku berhasil padahal gagal.

Satu utang kecil yang tercatat: gambar yang sudah diunggah tetapi pratinjau
impornya ditinggalkan guru akan menetap di `storage/app/public/soal` tanpa
pemilik. Belum ada pembersihnya.

**Tahap dua selesai.** Guru merakit paket dari bank soal, otomatis lewat aturan
bab dan level atau memilih sendiri, lalu mengajukannya. Panitia memeriksa,
mengunci, atau mengembalikan. Panitia juga menjadwalkan sesi ruang, menempatkan
peserta dari beberapa kelas dengan paket berbeda dalam satu ruang, dan memantau
setoran soal lewat papan yang dihitung dari tabel `pengampu`.

Dua keputusan pemilik produk tanggal 20 September 2026 sudah dikerjakan:

1. **Catatan penolakan paket.** Kolom `paket_ujian.catatan_panitia` ditambah
   lewat migrasi, dan `skema_database.sql` ikut diperbarui. Panitia menuliskan
   apa yang harus diperbaiki, guru membacanya di layar perakitan, dan
   catatannya hilang sendiri begitu paket diajukan ulang.
2. **Pilihan ganda kompleks.** Sudah bisa diketik, diimpor lewat template
   tersendiri dengan kunci ditulis `A,C,E`, dan dirakit ke paket. Penilaian
   proporsionalnya tetap di tahap empat sesuai PRD bagian 7.7, dan layar
   pengerjaan siswa di tahap tiga sudah harus menampung jawaban lebih dari satu.

**Tahap tiga sebagian besar selesai.** Mesin ujian sudah jalan di kedua sisi.

Sisi server: enam alamat sesuai PRD bagian 10, seluruhnya lewat satu middleware
`PesertaUjianAktif` yang memeriksa kepemilikan, token sesi, status, dan waktu.
Tidak ada satupun pemeriksaan yang diulang di dalam controller. Paket soal
disusun satu pintu lewat `PaketSoalUntukPerangkat` yang tidak pernah memilih
kolom `benar`. Mengumpulkan bersifat idempoten dan menilai pilihan ganda di
server. Penilaian pilihan ganda kompleks dan esai menyusul di tahap empat.

Sisi perangkat: IndexedDB lewat `resources/js/ujian/penyimpanan.js`, mesin
sinkronisasi dengan jeda 20 detik dan mundur 5, 10, 20, 40 detik di
`mesin.js`, hitung mundur memakai jam perangkat yang dikoreksi selisih jam
server, dan service worker `public/pekerja-ujian.js` supaya halaman pengerjaan
tetap terbuka saat jaringan mati.

Pengawas: papan pantau menyegar tiap 30 detik dengan empat keadaan, tombol
izinkan masuk ulang, dan buka kembali yang wewenangnya dipisah sesuai PRD
bagian 7.6 beserta salinan beku jawaban dan catatan audit.

**Dua bug waktu yang ditemukan dan diperbaiki di tahap ini.** Keduanya diam
diam menggeser setiap titik waktu berjam jam:

1. Zona waktu sambungan PostgreSQL berbeda dari aplikasi. Sekarang dipaksa
   sama lewat `APP_TIMEZONE` di `config/database.php`, dan ada tesnya di
   `tests/Feature/WaktuServerTest.php`.
2. Aplikasi memakai UTC padahal sekolahnya WIB, jadi jam di layar operator dan
   pengawas salah tujuh jam. `APP_TIMEZONE` sekarang `Asia/Jakarta`.

**Mesin ujian punya tesnya sendiri.** Jalankan `npm test`. Vitest dipasang
khusus untuk ini, karena mesin ujian seluruhnya berjalan di HP siswa dan tidak
bisa dijaga `artisan test`. Yang diuji adalah antrian jawaban, sinkronisasi
saat jaringan mati lalu pulih, hitung mundur, urutan saat mengumpulkan, dan
larangan kata gagal di layar siswa.

Tes itu langsung menemukan tiga bug yang sudah diperbaiki:

1. `fetch` yang gagal karena jaringan mati melempar galat yang tidak
   tertangkap, sehingga satu kedipan jaringan menghentikan mesin diam diam.
2. Hitung mundur memakai jam dinding perangkat, jadi siswa yang memundurkan
   jam HP mendapat tambahan waktu. Sekarang memakai jam monoton yang tidak
   bisa disetel, dan disetel ulang setiap sinkronisasi yang berhasil.
3. Selisih jam tidak ikut disimpan, jadi halaman yang dimuat ulang menghitung
   sisa waktu dari waktu mulai, bukan dari sekarang.

**Yang masih perlu dicoba manual di HP sungguhan** sebelum uji coba satu
kelas: memuat ulang halaman saat jaringan benar benar mati, yang bergantung
pada service worker dan tidak tercakup tes di atas. Sudah dicoba di Chromium
pada 30 September 2026 dan menemukan bug, lihat bagian 30 September tentang
ringan dan aman. HP Android murah sungguhan tetap belum.

**Tahap empat sebagian besar selesai.**

Penilaian: pilihan ganda otomatis, pilihan ganda kompleks proporsional, esai
oleh guru. Nilai akhir memakai satu rumus yaitu total skor dibagi total bobot
dikali seratus, dan ditahan selama masih ada esai yang belum dikoreksi supaya
tidak ada nilai setengah jadi yang terlanjur dirilis.

Koreksi esai per soal bukan per siswa, nama siswa disembunyikan, dan menekan
angka di papan ketik langsung memberi skor lalu pindah ke jawaban berikutnya.

Analisis butir soal lengkap dengan tingkat kesukaran, daya beda, dan
efektivitas pengecoh. Setiap angka datang bersama label dan saran tindakannya,
soal yang paling bermasalah naik ke atas, dan daya beda disembunyikan kalau
peserta kurang dari tiga puluh. Kunci yang salah bisa diperbaiki dan nilai
seluruh peserta dihitung ulang sekaligus dengan pencatatan di jejak audit.

Satu hal yang perlu keputusan pemilik produk. Rumus pilihan ganda kompleks
sudah diputuskan 16 November 2026, lihat bagian rumus PG kompleks di akhir
berkas.

1. **Berkas ekspor e-Rapor.** Belum dibuat. PRD bagian 7.8 menyebut bentuknya
   harus persis mengikuti template impor e-Rapor yang dipakai sekolah, dan
   template itu belum tersedia. Sementara ini yang bisa diunduh baru rekap
   Excel biasa. Mintalah template itu ke bagian kurikulum.

**Tahap lima dilewatkan** atas keputusan pemilik produk. Isinya uji coba
lapangan dan pelatihan pengawas, bukan pekerjaan kode.

**Sisa pekerjaan kode sudah ditutup semua.**

- **Paket terkunci disegel.** Isi paket yang sudah dikunci tidak bisa dibaca
  siapapun termasuk guru pembuatnya sampai jadwal ujiannya tiba, dan setiap
  percobaan membuka halamannya tercatat sebagai `lihat_paket_terkunci`. Ini
  melengkapi keempat kejadian wajib di `log_audit`, yang sebelumnya baru tiga.
- **Nilai revisi.** Membuka kembali ujian yang nilainya sudah dirilis menyimpan
  nilai lama di jejak audit beserta tanggalnya, mematikan penanda dirilis, dan
  mengosongkan nilai supaya siswa tidak melihat angka yang sudah basi.
- **Beranda guru** sekarang daftar pekerjaan sungguhan sesuai PRD bagian 11.5,
  yaitu paket yang dikembalikan operator, esai yang menunggu koreksi, dan
  tagihan setoran soal beserta sisa harinya. Bukan kartu statistik.
- **Pembersih gambar yatim.** `php artisan ujian:bersihkan-gambar`, dengan
  `--lihat-saja` untuk memeriksa dulu. Utang dari tahap satu sudah lunas.

## Perubahan besar 20 September 2026: banyak sekolah

Pemilik produk memutuskan aplikasi ini melayani lebih dari satu sekolah
dalam satu pemasangan. PRD bagian 3 sudah diperbarui, dan skema ikut
berubah. Ini bukan penambahan fitur biasa, jadi baca bagian ini sebelum
menyentuh apapun yang berhubungan dengan peran atau sekolah.

**Peran sekarang ada empat:** superadmin, operator, guru, siswa. Sejak 29
September 2026 bertambah peran kelima, pengawas, yang hanya lahir dari link
pengawas. Lihat bagian link pengawas di bawah.

- `admin` dan `panitia` dilebur menjadi `operator`. Migrasi
  `2026_09_20_000200_ubah_susunan_peran` mengubah tipe ENUM sekaligus
  memindahkan baris lama, jadi tidak ada akun yang hilang.
- Alamat `/admin` dan `/panitia` sekarang satu, yaitu `/operator`.
  Controllernya di `app/Http/Controllers/Operator`, halamannya di
  `resources/js/Pages/Operator`.
- `superadmin` adalah pemilik sistem dan bukan warga sekolah manapun, jadi
  `pengguna.sekolah_id` miliknya kosong. Keunikan identitasnya dijaga
  indeks `superadmin_identitas`, karena UNIQUE biasa tidak menjaga NULL.

**Yang hilang karena peleburan.** PRD bagian 7.6 semula punya tiga tingkat
wewenang buka kembali yaitu pengawas, panitia, lalu admin untuk sesi yang
sudah ditutup resmi. Sekarang tinggal dua. Yang tetap dijaga adalah batas
terpenting, yaitu pengawas tidak pernah boleh menyentuh jawaban yang sudah
dikumpulkan. Ada di `app/Support/WewenangPengawas.php` beserta alasannya.

**Superadmin tidak punya jalan apapun ke soal, jawaban, atau nilai.** Ini
disengaja dan jangan diubah. Pemilik aplikasi tidak boleh punya kemampuan
mengubah nilai sekolah yang membayarnya.

**Masuk sekarang menanyakan sekolah**, tetapi hanya kalau sekolah aktifnya
lebih dari satu. Di sekolah tunggal layar masuk tidak berubah sedikitpun,
karena menambah satu langkah di layar masuk siswa pada pagi hari ujian
jauh lebih mahal daripada kelihatannya.

**Langganan.** Kolom `sekolah.berlangganan_sampai` dan
`sekolah.catatan_langganan` ditambah. Middleware `langganan` membuat layar
operator dan guru hanya bisa dibaca ketika masa berlangganan habis.

Dua hal yang tidak boleh dilupakan:

1. Middleware itu tidak pernah dipasang di alamat siswa maupun mesin ujian.
   Tanggal langganan bisa terlewat di tengah pekan ujian, dan mengunci
   sekolah pada pagi hari ujian jauh lebih merugikan daripada kehilangan
   bayaran beberapa hari. Ada tesnya di `BanyakSekolahTest`.
2. Kolom kosong berarti belum ada batas, dan itu dianggap berlaku. Kalau
   kosong diperlakukan sebagai habis, setiap sekolah yang tanggalnya belum
   sempat diisi ikut terkunci.

Pengelolaan langganan selengkapnya ada di bagian layar superadmin di bawah.

## Layar superadmin

Diperdalam atas permintaan pemilik produk. Lima layar, masing masing satu
pekerjaan.

| Layar | Isinya |
| --- | --- |
| Beranda | Sekolah yang perlu ditindaki di atas, sisanya di bawah, dengan tiga angka ringkasan |
| Sekolah | Daftar, tambah sekolah beserta operator pertamanya, dan halaman rinci berisi empat tab |
| Langganan | Yang jatuh tempo dan pemasukan dua belas bulan terakhir |
| Paket | Harga, lama, dan batas tiap paket |
| Pengaturan | Jati diri aplikasi, aturan langganan, pengumuman, mode perawatan |
| Jejak | Catatan setiap tindakan superadmin, bisa disaring |

**Empat tabel baru.** `paket_langganan`, `langganan`, `pengaturan`, dan
`jejak_superadmin`. Alasan masing masing ada di komentar migrasi
`2026_09_20_000300_tambah_langganan_dan_pengaturan` dan di
`skema_database.sql` bagian 10.

**Perpanjangan menyambung, tidak menimpa.** `App\Support\PerpanjangLangganan`
adalah satu satunya pintu. Periode baru mulai sehari sesudah periode yang
masih berjalan berakhir, jadi sekolah yang membayar lebih awal tidak
kehilangan sisa hari yang sudah dibayarnya. Kalau sudah lewat, mulai hari
ini, karena hari yang terlewat tidak perlu ikut dibayar.

Kolom `sekolah.berlangganan_sampai` tetap dipakai sebagai tanggal berlaku
yang sesungguhnya, karena middleware `langganan` membacanya di setiap
permintaan dan tidak boleh menghitung ulang riwayat tiap kali. Sejak 13
Oktober 2026 kolom itu hanya ditulis `PerpanjangLangganan`, lihat bagian
langganan superadmin di akhir berkas.

**Batas paket tidak pernah memblokir.** Sekolah yang melewati batas siswanya
hanya ditandai di layar superadmin. Memblokir penambahan siswa di tengah
tahun ajaran merugikan siswanya, bukan sekolahnya. Yang menagih tetap
manusia.

**Mode perawatan tidak pernah menyentuh siswa.** Middleware `perawatan`
hanya dipasang di kelompok alamat operator dan guru. Superadmin juga
dikecualikan, kalau tidak dia tidak bisa mematikannya kembali. Ada tesnya
di `tests/Feature/Superadmin/PengaturanTest.php`.

**Pengumuman juga tidak pernah sampai ke siswa.** Siswa yang membacanya di
tengah ujian akan bertanya ke pengawas, dan satu ruangan ikut terganggu.

**Jejak superadmin bukan log_audit.** PRD bagian 12 mengunci `log_audit`
pada empat kejadian ujian dan tidak boleh bertambah. Tindakan superadmin
masuk `jejak_superadmin` lewat `App\Support\JejakSuperadminPencatat`.
Nama pelaku dan nama sekolah ikut disalin supaya jejaknya tetap terbaca
setelah akun atau sekolahnya dihapus.

**Berhenti berlangganan: operator mengunduh dulu, baru superadmin
mengarsipkan.** Mengarsipkan tidak menghapus apapun, bisa dibatalkan, dan
langsung mengeluarkan semua akun sekolah itu. `App\Support\EksporSekolah`
membuat satu berkas Excel berisi siswa, guru, bank soal, paket ujian, dan
nilai. Kata sandi tidak pernah ikut, termasuk kata sandi kartu siswa, karena
berkas itu berpindah lewat surel dan akan tersebar selamanya.

Sejak 30 September 2026 yang mengunduh adalah operator sekolah itu sendiri,
lewat `/operator/unduh-data` di bawah bagian Tampilan sekolah. Dulu tombol
ini milik superadmin, padahal berkasnya berisi teks soal dan nilai. Jangan
mengembalikannya ke layar superadmin. Soal dari paket yang masih disegel
dibuang dari berkas lewat `SegelPaket::tersegel`, karena operator pun tidak
boleh membacanya.

**Sejak 13 Oktober 2026 sekolah membayar sendiri lewat payment gateway,**
lihat bagian langganan dibayar lewat payment gateway di akhir berkas.
Pencatatan tangan di sini tetap ada untuk sekolah yang transfer biasa.

## Jangan menyimpan objek di cache

Laravel 13 memasang `cache.serializable_classes` bernilai `false`, artinya
tidak ada satupun kelas yang boleh dibuka kembali dari cache. Gunanya
menutup serangan rantai objek kalau `APP_KEY` bocor. Jangan dilonggarkan.

Akibatnya apapun yang disimpan ke cache harus berupa angka, teks, atau
larik biasa. Objek yang disimpan akan kembali sebagai
`__PHP_Incomplete_Class` dan meledak di tempat yang jauh dari sumbernya.

**Ini pernah terjadi.** Jeda masuk berulang di `LoginController` menyimpan
objek waktu ke cache. Tesnya hijau, tetapi layar masuk sungguhan melempar
TypeError dari Carbon. Sekarang yang disimpan angka detik.

Penyebab tesnya lolos: `phpunit.xml` memakai penyimpan cache `array`, yang
menyimpan objek apa adanya tanpa pernah membuat berurutan. Sekarang
`CACHE_STORE` di `phpunit.xml` adalah `database`, sama dengan yang dipakai
sungguhan. Jangan dikembalikan ke `array`.

**Yang tersisa dan bukan pekerjaan kode:**

1. Template impor e-Rapor dari bagian kurikulum, sebelum ekspornya bisa dibuat.
2. Mencoba memuat ulang halaman ujian di HP sungguhan saat jaringan mati.
   Di Chromium sudah lulus sejak 30 September 2026.

## Perubahan besar 21 September 2026: bank soal dihapus

Pemilik produk memutuskan konsep bank soal yang dipakai ulang tidak jadi
dipakai, karena membingungkan guru. Soal sekarang ditulis langsung di dalam
satu paket ujian dan hidup di situ saja. PRD bagian 7.2 dan 7.3 sudah
diperbarui.

Bank soal kembali pada 29 September dalam bentuk lain yang tidak menyentuh
cara menulis ini. Lihat bagian 29 September di bawah.

**Yang hilang.** Layar `/guru/bank-soal` beserta seluruh alamatnya,
`BankSoalController`, `BankSoal.vue`, `SoalFormulir.vue`, perakitan otomatis
lewat aturan bab dan level, dan pemilihan soal lama ke dalam paket. Menu guru
tinggal tiga yaitu Beranda, Paket ujian, Hasil.

**Yang menggantikan.** Kartu `resources/js/Komponen/TulisSoal.vue` di halaman
perakitan paket. Guru memilih jenis soal, kolom jawaban muncul menyesuaikan,
dan begitu disimpan lembarnya kosong lagi dengan kursor kembali ke kotak
pertanyaan. Logikanya ada di `resources/js/soal/lembar.js` dan diuji
`tests/js/lembar.test.js`, bukan di dalam komponennya, karena kesalahan
penggeseran kunci jawaban tidak kelihatan di layar dan baru ketahuan sesudah
nilai keluar.

Sisi server satu pintu lewat `App\Support\SoalDalamPaket`. Menulis soal dan
memasukkannya ke paket adalah satu transaksi. Kalau dipisah, ada keadaan di
mana soal sudah tersimpan tetapi belum masuk paket dan guru tidak punya cara
melihatnya lagi.

**Impor Excel ikut pindah ke dalam paket.** Alamatnya sekarang
`/guru/paket/{paket}/unggah` dan `/guru/paket/{paket}/impor`. Mata pelajaran
ikut paketnya jadi tidak ditanyakan lagi. Tiga langkah unggah, periksa, simpan
tidak berubah.

**Penjaga hak atas paket pindah ke trait** `MengampuMapel`, yaitu
`pastikanBolehAtasPaket` dan `tolakKalauBukanDraf`. Layar perakitan dan layar
impor memakai aturan yang sama persis, jadi paket yang sudah diajukan tidak
bisa kedatangan soal lewat pintu belakang impor.

**Satu bug lama ikut ketahuan.** `rapikanUrutan` mengurutkan lewat alias
`pivot_urutan` padahal `pluck` tidak ikut memilih kolom pivot, jadi
mengeluarkan soal dari paket selalu gagal. Sekarang memakai nama kolom
aslinya dan ada tesnya. Sejak 30 September fungsinya pindah ke
`UrutanSoal::rapikan`.

## Perubahan besar 27 September 2026: operator yang membuat paket

**Dibatalkan sebagian 3 Oktober 2026: guru yang membuat paket.** Lihat
bagian 3 Oktober di bawah. `/operator/paket/baru` dan
`Operator/PaketBaru.vue` sudah dihapus. Yang tetap berlaku dari bagian ini:
aturan paket milik operator, diatur lewat `Komponen/AturanPaket.vue` di
halaman periksa paket sampai paket dikunci, berisi durasi, soal ditulis guru
(sekarang boleh kosong), soal dikerjakan siswa, acak soal, dan nilai
terlihat.

**Jenis ujian hanya UTS dan UAS.** TKA dihapus atas keputusan pemilik
produk. Daftarnya satu di `PaketUjian::JENIS_UJIAN`, dipakai layar paket dan
layar setoran soal. Ulangan harian (`PaketUjian::ULANGAN`) ditambah 30
Oktober 2026 di luar daftar itu, lihat bagian ulangan harian di akhir berkas.

**Guru mengisi soal** di satu halaman lalu menekan Kirim. Wizard dua
langkah Soal dan Ajukan dihapus 3 Oktober 2026. Guru tidak bisa mengubah bobot, durasi, atau mengatur acak.
Papan nomor menyebut 12 dari 30 soal kalau operator memberi target, atau
12 soal saja kalau targetnya kosong.

**Soal pengacak.** Kedua jumlah soal menghitung semua jenis termasuk esai.
Esai tidak pernah diundi, semua siswa mendapat semua esai. Yang diundi hanya
soal non-esai, sekali saat siswa mulai, lewat `App\Support\PengundiSoal`, dan
hasilnya disimpan di `peserta_ujian.soal_terpilih`. Sejak 23 November 2026
undiannya per tipe soal, lihat bagian poin per tipe soal di akhir berkas.

Jalan ke soal milik satu siswa hanya lewat `PesertaUjian::soalDikerjakan()`.
Paket untuk perangkat, penerimaan jawaban, penilaian, dan analisis butir
semuanya lewat sana. Kalau ada kode baru yang memakai `$peserta->paket->soal()`
langsung, ia akan ikut menghitung soal pengacak yang tidak pernah diterima
siswa itu, dan nilainya jadi salah diam diam. Peserta lama bernilai kosong
dan dianggap menerima semua soal.

**Bobot dihitung otomatis** oleh `App\Support\BobotOtomatis` saat operator
mengunci. Skor esai tetap dari guru, sisanya dari 100 dibagi ke soal
non-esai yang dikerjakan satu siswa, jadi total bobot tiap siswa tepat 100.
Sejak 23 November 2026 dibagi menurut tipe soal, bukan rata, lihat bagian
poin per tipe soal di akhir berkas.
Karena bisa pecahan, `paket_soal.bobot` sekarang `numeric(6,2)`. Pemeriksaan
yang sama dipakai saat guru mengajukan, supaya paket tidak macet di meja
operator.

**Urutan pilihan selalu diacak** sesuai PRD bagian 16. Sakelarnya hilang dari
layar, kolom `acak_pilihan` tetap ada tetapi tidak dibaca lagi.

**Setoran soal dihitung per paket** dari target yang ditulis operator.
Isian soal minimal di layar setoran dihapus. Tenggatnya tetap satu per jenis
ujian.

**Pilihan yang ditahan.** Guru menekan gembok di baris pilihan, dan pilihan
itu tidak ikut diacak di layar siswa, disimpan di `pilihan_soal.tetap`.
Pengacaknya di `PaketSoalUntukPerangkat::acakPilihan`, yang hanya menukar
pilihan di antara tempat yang tidak ditahan. Penanda tetap tidak dikirim ke
perangkat. Tanda gembok ikut bergeser saat pilihan di atasnya dihapus, lewat
`hapusPilihan` di `lembar.js`, dan ada tesnya. Template Excel belum punya
kolom untuk menahan pilihan.

**Menghapus paket** lewat satu pintu `App\Support\HapusPaket`. Guru boleh
menghapus paket draf miliknya yang belum punya peserta, walaupun statusnya
dikembalikan ke draf. Sejak 5 Oktober 2026 operator boleh menghapus paket
apapun termasuk yang sudah diujikan, lihat bagian 5 Oktober di bawah. Soal di
dalamnya ikut terhapus, kecuali yang masih dipakai paket lain.

**Soal cerita berkelompok.** Teks induknya di tabel `stimulus` milik satu
paket, soalnya menunjuk lewat `soal.stimulus_id`. Di layar guru selalu
disebut **cerita**. Sebutan "bacaan" sempat dipakai 3 Oktober 2026 lalu
dibatalkan pemilik produk di hari yang sama, jadi jangan dipakai lagi.

Sejak 16 Oktober 2026 soal dihubungkan ke cerita sesudah ditulis, dari
kartu `Komponen/AturCerita.vue` di daftar soal. Ini membatalkan keputusan 3
Oktober 2026 yang menulis cerita di formulir tulis soal lewat sakelar Soal
cerita, lihat bagian cerita dihubungkan sesudah ditulis di akhir berkas.

Template Excel punya kolom CERITA paling kanan. Baris yang ceritanya sama
persis jadi satu cerita di `ImporSoalController::simpan`. Sejak 12 Oktober
2026 kolom dikenali lewat namanya, jadi letaknya tidak lagi penting, lihat
bagian 12 Oktober tentang impor soal di bawah.

Tiga aturan yang dijaga tes di `tests/Feature/Api/SoalCeritaTest.php`:

1. Soal cerita selalu ikut seperti esai. `PengundiSoal` hanya mengundi soal
   lepas, jadi jumlah soal tiap siswa tetap sama.
2. Soal satu cerita selalu berurutan. `PaketSoalUntukPerangkat::kelompokkan`
   mengacak kelompoknya sebagai satu kesatuan, bukan soal satu per satu.
3. `BobotOtomatis::periksa` menolak mengunci kalau esai dan soal cerita saja
   sudah melebihi jumlah yang dikerjakan siswa.

Bacaannya ikut dikirim di tiap soal kelompoknya sebagai `stimulus`. Tes
penjaga isi paket di `MulaiUjianTest` sudah mengizinkan kunci itu, dan ia
tidak pernah berisi apapun tentang jawaban benar.

Urutan soal tersimpan sendiri begitu digeser. Tidak ada tombol simpan
terpisah, karena dulu sering terlewat sebelum guru menekan Ajukan.

Teks di layar guru dan operator sengaja dipangkas habis. Jangan menambah
paragraf penjelasan di bawah isian. Kalau perlu penjelasan, cukup satu baris
atau placeholder. Informasinya datang dari angka, centang, batang kemajuan,
dan pratinjau, bukan dari kalimat.

Sejak 5 Oktober 2026 aturannya ditegakkan di seluruh layar guru dan operator,
atas penilaian pemilik produk bahwa kalimat seperti "UTS tahun ini target 30
soal, siswa mengerjakan 25, durasi 45 menit." dan "Boleh lebih dari satu
kelas, asal satu jenjang." terlalu gamblang dan lebay:

| Kalimat | Diganti |
| --- | --- |
| Menjelaskan yang sudah terlihat dari judul, tombol, atau label | Dibuang, termasuk subjudul halaman dan isi keadaan kosong yang tombolnya sudah jelas |
| Contoh isian | `placeholder` berupa contohnya saja, misalnya MTK |
| Boleh dikosongkan | `placeholder` Tidak wajib |
| Batas panjang username dan kata sandi | `placeholder` dari `resources/js/batasAkun.js`, misalnya 8 sampai 20 huruf |
| Data yang ditulis sebagai kalimat | Kotak berlabel (`dl`), misalnya ketentuan di Paket baru |
| Aturan pilihan seperti satu jenjang | Tanda visual, misalnya jenjang lain memudar |

`Isian.vue` punya prop `placeholder` untuk input bawaannya. Isian yang memakai
slot menulis `placeholder` langsung di elemennya.

Yang **tetap** ditulis sebagai kalimat: pesan salah, akibat yang tidak bisa
dibatalkan (hitung ulang nilai, buka kembali), keadaan (isi disegel, jawaban
mentah sudah dibuang), siapa yang harus bertindak (Operator belum memasukkan
...), aturan berkas Excel (Isi mulai baris 2), dan perintah untuk pengawas di
hari ujian. Layar siswa tidak ikut aturan ini. Layar superadmin ikut sejak
13 Oktober 2026, atas permintaan pemilik produk.

Empat hal di layar menulis soal yang gampang rusak kalau dirombak:

1. Tombol simpan bertulisan **Soal selanjutnya** sejak 3 Oktober 2026, atas
   permintaan pemilik produk. Hal pertama yang masih kurang, misalnya Pilih
   jawaban benar, tampil sebagai tulisan kecil di dekatnya lewat
   `yangKurang` di `soal/lembar.js`, bukan lagi sebagai tulisan tombol.
   Jangan dihapus, karena tanpa itu guru tidak tahu kenapa tombolnya mati.
   Ctrl+Enter menyimpan. Pemeriksaan di server tetap penjaga terakhir.
2. `Komponen/PratinjauSiswa.vue` meniru `Pages/Siswa/Ujian.vue` dan sengaja
   tidak menandai kunci, karena siswa memang tidak melihatnya. Kalau layar
   siswa berubah, pratinjaunya ikut disesuaikan. Tanda air nama dan kelas
   sengaja tidak ditiru, karena pratinjau tidak punya siswa.
3. Kabar berhasil melayang di tengah bawah lalu hilang sendiri, supaya simpan
   otomatis tidak mendorong isi halaman. Pesan kuning sengaja tetap berupa
   pita yang menetap karena isinya perintah.
4. Layar perakitan mengirim pilihan beserta kuncinya supaya guru bisa
   memeriksa soalnya sendiri. Ini layar guru pemilik paket, bukan perangkat
   siswa, dan tetap kosong selama paketnya disegel.

**Papan nomor soal** di kolom kanan di atas pratinjau, sejak 29 September
2026, lewat `Komponen/NomorSoal.vue` dan `soal/nomor.js`. Hijau tersimpan,
biru sedang ditulis, putih belum, sama artinya dengan papan nomor siswa.
Kemajuan terhadap target ada di sini, bukan di bilah atas. Sejak 16 Oktober
2026 klik nomor tersimpan membuka soal itu di formulir untuk diubah, lihat
bagian soal yang sudah ditulis bisa diubah lagi di akhir berkas. Tombol
Kembali ke soal n di bawah papan dihapus di hari yang sama atas permintaan
pemilik produk, jadi keterangan warna selalu tampil.

**Daftar soal ringkas** di kolom kiri di bawah formulir, lewat
`Komponen/DaftarSoal.vue` dan celah `daftar` di TulisSoal. Kolom kanan
merentang dua baris grid supaya papan nomor dan pratinjau tetap menempel di
samping daftar. Satu baris per soal dengan kuncinya langsung terbaca, misalnya
"PG · Kunci: 56", karena dulu guru harus membuka soal satu per satu untuk
memeriksanya. Klik baris sama dengan klik papan nomor. Tombol naik, turun,
dan keluarkan berupa ikon, masing masing dengan `aria-label` dan `title`.

**Yang belum dikerjakan dan perlu keputusan:**

1. **Bab, level kognitif, dan tingkat.** Sudah tidak ditanyakan lagi di layar
   manapun, dan sejak 12 Oktober 2026 juga tidak di template Excel. Kolomnya
   masih ada di tabel `soal` dan selalu kosong untuk soal baru. Pembersihan
   kolom tabel belum dikerjakan.
   `AnalisisButir::perBab` sudah dihapus 11 Oktober 2026 bersama Rekap per
   bab. Jenjang sekarang dibaca dari `paket_ujian.tingkat`, jadi
   `soal.tingkat` tetap tidak dipakai.
2. ~~Menyunting soal yang sudah ditulis.~~ Dikerjakan 16 Oktober 2026, lihat
   bagian soal yang sudah ditulis bisa diubah lagi di akhir berkas.
## Perubahan 29 September 2026: bank soal otomatis dan jenjang paket

Satu guru biasanya mengajar mapel yang sama di beberapa jenjang. Pemilik
produk minta soal lama bisa dipakai lagi tanpa diketik ulang, tetapi tanpa
mengembalikan gudang yang harus diisi lebih dulu. PRD bagian 7.2 dan 7.3
sudah diperbarui.

**Jenjang paket.** Kolom `paket_ujian.tingkat`. Sejak 3 Oktober 2026 diisi
dari kelas tujuan yang dipilih guru saat membuat paket, bukan dipilih
operator lagi. Tulisannya selalu lewat `PaketUjian::namaTingkat`, yaitu
"Kelas X". Paket lama yang jenjangnya tidak bisa ditebak dibiarkan kosong
dan hanya muncul di pil Semua.

**Bank soal.** Guru tetap menulis soal di paket. Dari halaman paket ada
tombol Ambil dari bank ke `/guru/paket/{paket}/bank`, layar
`Pages/Guru/AmbilDariBank.vue`. Tidak ada menu terpisah, dan menu guru
tetap tiga.

Tiga aturan yang dijaga `tests/Feature/Guru/BankSoalTest.php`:

1. **Soal disalin, bukan dipakai bersama**, lewat `SoalDalamPaket::salin`
   yang memanggil `tulis` untuk tiap soal. `perbaikiKunci` di
   `HasilController` mengubah baris pilihan langsung, jadi baris yang dipakai
   dua paket diam diam mengubah kunci paket lain yang nilainya mungkin sudah
   dirilis. Jangan mengganti salinan dengan `attach` soal yang sama.
2. **Hanya soal sendiri**, keputusan pemilik produk. Bukan soal seluruh
   guru mapel itu.
3. **Paket tersegel dibuang** dari sumber lewat `SegelPaket::tersegel`,
   kalau tidak bank jadi pintu belakang membaca paket terkunci.

Ketiganya ditulis sekali di `App\Support\BankSoal::isi`, dipakai layar daftar
dan dipakai ulang saat menyalin karena id yang dikirim layar tidak dipercaya.
Cerita ikut disalin sekali per cerita, dan berkas gambar dipakai bersama
karena tidak pernah dihapus bersama soalnya.

**Bank menyebut soal yang masih disegel** sejak 5 Oktober 2026. Pemilik produk
bertanya kenapa bank kosong padahal paketnya sudah dikunci operator. Soalnya ada,
hanya disegel sampai ujiannya mulai, tetapi layar menulis "Belum ada soal Anda
di paket lain". Sekarang `BankSoal::jumlahTersegel` mengirim angkanya sebagai
prop `tersegel`, dan layar menulis "6 soal masih disegel. Bisa diambil setelah
ujiannya dimulai." Kalimatnya sengaja sependek itu atas permintaan pemilik
produk. Membuka segel untuk bank ditawarkan dan ditolak, sesuai aturan 3 di
atas. Hal yang gampang rusak:

1. **Yang dikirim hanya angka, bukan isi soal.** Jangan menambah nama paket
   atau teks soal ke prop itu.
2. **`calon` dipakai bersama `ambil` dan `jumlahTersegel`,** supaya isi bank
   dan hitungan segelnya selalu membaca paket yang sama.
3. **Menu Bank soal tetap tidak ada.** Pintunya tombol Ambil dari bank di
   paket draf. Kalau guru bertanya di mana banknya, itu jawabannya.

**Layar Ambil dari bank dirancang ulang 11 Oktober 2026** dari tangkapan HP
pemilik produk. Kartu paket asal berupa `<details>` dengan panah yang berputar
(`group-open:rotate-90`, Tailwind 4 memakai properti `rotate`, bukan
`transform`) dan lencana "5 dipilih", baris soal berlatar `merek-50` kalau
dipilih, dan bilah bawah menulis "Paket jadi 5 dari 30 soal" dari prop
`paket.target`. Hal yang gampang rusak:

1. **Lencana PG tidak dipakai.** Dulu berulang di tiap baris. Baris kedua
   hanya untuk PG kompleks, Esai, Cerita, Gambar, dan Sudah ada.
2. **Pilih semua disembunyikan selama mencari,** supaya tidak ikut memilih
   soal yang tidak terlihat. Hitungan dipilih dan Pilih semua selalu membaca
   isi paket utuh lewat `utuh`, bukan hasil cari.
3. **Penyaring jenjang hanya kalau nilai `tingkat` paket asal lebih dari
   satu, termasuk yang kosong.** Kalau paket lama tanpa jenjang tidak ikut
   dihitung, penyaringnya hilang padahal soal paket itu tersaring tanpa jalan
   menampilkannya.
4. **Nomor soal dihitung sebelum dicari,** jadi nomornya tetap nomor di paket
   asal.

**Kartu detail soal beserta kuncinya** di layar bank dan tampilan baca saja
paket, permintaan pemilik produk 11 Oktober 2026, lewat satu komponen
`Komponen/DetailSoal.vue` yang membungkus `KartuPopup`. Hal yang gampang
rusak di layar bank:

1. **Detail diambil saat diketuk, bukan ikut di isi bank.** Prop `detail`
   adalah `Inertia::optional` dari `?lihat=`, dimuat lewat
   `router.reload({ only: ['detail'] })`. `asal` dan `tersegel` dibungkus
   `fn () =>` supaya permintaan itu tidak menghitung ulang seluruh bank.
   Jangan menambahkan pilihan ke `BankSoal::isi`.
2. **`BankSoal::satu` lewat `ambil`,** jadi soal guru lain, paket tersegel, dan
   paket di luar jendela semester bernilai null. Jangan menulis query soal
   sendiri di controller.
3. **Mengetuk teks soal membuka detail, bukan mencentang.** Kotak centang punya
   `label` sendiri di kiri dengan area sentuh 44 piksel, dan kartunya punya
   tombol Pilih soal ini atau Batal pilih.
4. **`ReloadRequest` bawaan Inertia tidak mengirim tajuk `X-Inertia`,** jadi
   tes detail di `BankSoalTest` menulis tajuk permintaan sebagiannya sendiri
   dan wajib memeriksa kunci `detail` ada, kalau tidak prop yang belum ada pun
   terbaca null dan tesnya lulus kosong.

## Perubahan 29 September 2026: pertolongan hari ujian

Pemilik produk minta reset login, reset selesai, dan paksa selesai untuk
siswa yang sedang ujian. PRD bagian 7.6.1 dan 11.4 sudah diperbarui.

| Permintaan | Tombol di layar | Keterangan |
| --- | --- | --- |
| Reset login | Izinkan masuk ulang | Sudah ada. Sekarang juga muncul untuk siswa yang masih mengerjakan |
| Reset selesai | Buka kembali | Sudah ada. **Tidak ada ulang dari nol**, alasannya di PRD 7.6 |
| Paksa selesai | Kumpulkan sekarang | Baru, alamat ketujuh `/api/pengawas/peserta/{id}/kumpulkan` |

Ketiganya ada di satu komponen `Komponen/BarisPeserta.vue`, dipakai papan
pantau per ruang dan halaman baru `/pengawas/peserta` untuk operator yang
mencari siswa lewat nama atau NISN di semua ruang. Pintunya kotak cari di
beranda Papan pantau ruang, bukan butir menu, supaya menu operator tetap muat
di tinggi 720 piksel. Baris keduanya disusun satu pintu
`App\Support\KeadaanPeserta::daftar`.

**Semuanya sengaja di luar middleware langganan dan perawatan.** Alamat
`/operator` jadi hanya baca saat langganan habis, dan pertolongan pada pagi
hari ujian tidak boleh ikut terkunci. Jangan memindahkan halaman cari ke
kelompok `/operator`. Ada tesnya di `CariPesertaTest`.

**Operator melihat semua ujian hari ini** sejak 1 Oktober 2026, atas
permintaan pemilik produk. Beranda `/pengawas` untuk operator hanya berisi
sesi yang `jadwal_mulai`-nya hari ini, semua ruang, dan tiap ruang membawa
`ringkasan` angka keadaan. Tombol Semua siswa hari ini membuka papan gabungan
`/pengawas/hari-ini` (`SesiController::hariIni`, `Pages/Pengawas/HariIni.vue`)
berisi semua siswa hari ini dengan `BarisPeserta`, pil per sesi, dan cari di
layar. Guru dan pengawas dari link tidak berubah, tetap hanya ruangnya
sendiri. Tesnya di `HariIniTest`. Tiga hal yang gampang rusak:

1. **Angka per ruang dan papan gabungan lewat `KeadaanPeserta::daftar`,**
   satu panggilan untuk semua ruang. Jangan menghitung terputus dengan
   aturan sendiri, nanti beranda dan papan pantau berbeda pendapat.
2. **Menyegar tiap 30 detik lewat `router.reload`,** bukan alamat API baru,
   karena alamat API dikunci tujuh.
3. **Pil penyaring per sesi, bukan per nama ruangan,** karena satu ruang
   bisa dipakai dua sesi di hari yang sama. Tulisannya "Ruang 1 · 07:30".

Baris peserta membawa `sesi_dibuka`. Siswa di sesi yang belum dibuka disebut
Belum masuk tanpa tombol Tandai hadir, karena daftar hadirnya belum diisi.
Dulu halaman cari menyebut mereka Tidak hadir.

**Satu pintu menutup pengerjaan:** `App\Support\KumpulkanPeserta::tutup`.
Dipakai perangkat siswa, tombol Kumpulkan sekarang, dan Tutup sesi, supaya
tidak ada jalan yang lupa memanggil `PenilaiOtomatis`.

Tiga hal yang gampang rusak:

1. **Pengumpul dicatat di `peserta_ujian.dikumpulkan_oleh_id`, bukan
   `log_audit`**, karena log itu dikunci empat kejadian. Kosong berarti
   perangkat sendiri atau waktu habis. Buka kembali mengosongkannya lagi.
2. **Tutup sesi mengumpulkan siswa yang waktunya sudah lewat lebih dari
   `PesertaUjianAktif::KELONGGARAN_DETIK`.** Tanpa kelonggaran itu kiriman
   terakhir perangkat yang masih di jalan didahului penutupan dan jawabannya
   hilang. Sebelum ini siswa yang HP-nya mati saat waktu habis tertahan di
   `mengerjakan` tanpa nilai selamanya. Sejak 5 Oktober 2026 aturannya di
   `App\Support\TutupSesi`, dipakai tombol dan penutup otomatis, lihat
   bagian 5 Oktober di bawah.
3. **`sudah_dikumpulkan` termasuk `KODE_BERHENTI` di `ujian/mesin.js`.**
   Tanpa itu perangkat yang ujiannya dikumpulkan pengawas terus mengirim
   diam diam, dan siswa mengira jawabannya masih diterima.

Konfirmasi Kumpulkan sekarang menyebut "38 dari 40 jawaban tersimpan",
karena HP mengirim paling cepat tiap 20 detik dan jawaban yang belum sampai
tidak ikut dinilai. Pengawas mencocokkan angka itu dengan siswanya dulu.

**Satu bug lama ikut ketahuan.** Papan pantau memanggil `sortBy` dengan
pembanding yang hanya membaca satu baris, padahal Laravel memanggilnya
dengan dua baris `($a, $b)`. Akibatnya siswa yang terputus tidak pernah
naik ke atas. Sekarang ada tesnya di `PengawasTest`.

**Pindah perangkat melanjutkan jawaban dari server** sejak 29 September 2026,
sesuai PRD 9.5 yang sebelumnya belum dikerjakan. `POST /api/ujian/mulai`
sekarang ikut mengirim `jawaban` milik siswa itu sendiri beserta
`versi_lokal`-nya, tanpa skor.

Sebelum ini perangkat baru mulai dari versi satu. `PenerimaJawaban`
mengabaikan versi yang lebih kecil tetapi tetap menyebutnya diterima, jadi
titik status siswa hijau padahal jawaban yang diganti di HP baru tidak
pernah tersimpan. Nilai jadi salah diam diam. Jangan menghapus nomor versi
dari kiriman itu.

`mesin.mulai` juga tidak lagi memanggil `bersihkan()`. Jawaban lokal yang
belum terkirim digabung lewat `gabungkan`, dengan aturan versi lebih besar
yang menang, lalu ditulis bersama paket dalam satu transaksi lewat
`simpanPaket`. Jawaban milik peserta lain di perangkat yang sama, misalnya
di PC lab, tetap dibuang. Tesnya di `PindahPerangkatTest` dan
`tests/js/mesin.test.js`.

Beranda siswa memilih tombol per ujian. Kalau ujiannya masih terbuka di
perangkat ini tombolnya Lanjutkan ujian. Kalau terbuka di perangkat lain
(`perlu_izin`), siswa diminta memanggil pengawas, bukan disuruh menunggu.

## Perubahan 29 September 2026: daftar hadir sebelum token

Token sudah per ruang sejak awal, karena sesi berarti satu ruang pada satu
jam. Tapi token bukan bukti hadir. Siapapun di ruangan bisa memotret papan
tulis dan mengirimnya ke teman di rumah yang punya kartu sendiri. PRD 7.1
dan 7.4 sudah diperbarui.

**Token terbit sesudah daftar hadir.** Papan pantau sesi yang belum dibuka
menampilkan daftar nama yang mulai kosong sejak 16 November 2026, lihat bagian
akhir berkas. Pengawas mencentang siswa yang ada di ruangan, lalu
`Pengawas\SesiController::buka` menerima
`tidak_hadir` dan mengisi `peserta_ujian.hadir` bersama terbitnya token.
Untuk pengawas, tombol Buka sesi di beranda pengawasan sengaja hanya tautan
ke papan pantau, supaya tidak ada jalan membuka sesi tanpa melihat daftar itu.
Operator boleh membuka langsung tanpa daftar hadir sejak 9 Oktober 2026, lihat
bagian hak operator membuka dan menutup ruang di bawah.

`PesertaUjianAktif` menolak siswa yang `hadir`-nya salah dengan kode
`belum_hadir`, walaupun tokennya benar. Yang terlambat, atau ditambahkan
operator sesudah sesi dibuka, ditandai lewat tombol Tandai hadir.

**Tandai hadir sengaja memakai alamat izinkan masuk ulang.** Keduanya berarti
hal yang sama, yaitu pengawas menjamin siswa ini boleh masuk sekarang dari
perangkat yang dia pegang. Jadi alamat API tetap tujuh.

**Bug token bentrok ikut ditutup.** Pintu masuk dulu mengambil sesi berjalan
pertama yang tokennya cocok, tanpa melihat sekolah atau kepesertaan. Dua
ruang yang kebetulan bertoken sama membuat siswa di salah satunya ditolak
"belum terdaftar", dan dengan banyak sekolah peluangnya beberapa persen per
jam ujian. Sekarang pencarian dimulai dari kepesertaan siswa itu. Tesnya di
`KehadiranTest`.

Bantuan tes `MembuatSesiUjian` membuat peserta bawaan sudah `hadir`, karena
sesinya dibuat langsung dalam keadaan berjalan dengan token.

**Daftar hadir bisa dicetak** sejak 30 September 2026 lewat
`/pengawas/sesi/{sesi}/daftar-hadir`, dari papan pantau dan halaman rinci
sesi operator. Bentuknya halaman Blade `daftar-hadir.blade.php` yang berdiri
sendiri seperti kartu ujian. Wewenangnya `bolehMemantau`, jadi pengawas lewat
link hanya bisa mencetak di jam tugasnya. Alamatnya sengaja di kelompok
`/pengawas` supaya tetap bisa dicetak saat langganan habis. Sebelum sesi
dibuka kolom kehadiran kosong untuk diisi tangan, sesudahnya yang tidak
dicentang tertulis Tidak hadir.

Kolomnya Nomor, NISN, Nama, Kelas, Tanda tangan, Keterangan. Mapel dan
nomor sesi ditulis sekali di atas tabel sejak 9 Oktober 2026, bukan kolom,
lihat bagian 9 Oktober di bawah.
Kolom kedua dulu **Username** atas permintaan pemilik produk, dan sejak 27
November 2026 diganti **NISN** atas permintaan pemilik produk sendiri, lihat
bagian daftar hadir lebih rapi di akhir berkas. Jangan dikembalikan ke username
tanpa bertanya.

## Perubahan 29 September 2026: link pengawas per ruang

Pengawas bisa guru atau orang luar. Operator membuat satu link per ruang di
halaman rinci sesi, menyalinnya, lalu mengirimnya sendiri. Pengawas membuka
link, mengetik namanya, dan dibuatkan akun peran `pengawas` yang dipasang
sebagai `sesi_ujian.pengawas_id`. PRD bagian 3 sudah diperbarui.

Bentuk ini dipilih supaya semua wewenang tetap satu pintu di
`WewenangPengawas` dan semua jejak (`buka_kembali.oleh_id`,
`log_audit.aktor_id`, `dikumpulkan_oleh_id`) tercatat atas nama orangnya
tanpa mengubah tabel jejak. Isian Pengawas yang dulu memilih guru dihapus,
karena dua cara untuk hal yang sama membingungkan operator.

Link berfungsi seperti kunci, jadi ada tiga pengaman di
`Pengawas\LinkController` dan `WewenangPengawas::dalamJamTugas`:

1. Hanya berlaku mulai 30 menit sebelum sesi sampai sesi selesai. Akun
   pengawas di luar jam itu ditolak `bolehMemantau`. Sejak 4 Oktober 2026
   akhirnya lewat `WewenangPengawas::akhirTugas`, yang mundur sampai siswa
   terakhir di ruang itu selesai kalau ada yang waktunya melewati jam sesi.
   Sejak 1 Desember 2026 pengawas yang sudah memegang ruang memegangnya
   sampai ruang itu tertutup sendiri, lihat bagian Tutup sesi menunggu siswa
   terakhir di akhir berkas.
2. Terkunci di HP pertama lewat kuki `perangkat_pengawas`. Yang disimpan di
   `sesi_ujian.perangkat_pengawas` hanya sidik SHA-256-nya.
3. Mengganti link mengosongkan `pengawas_id`, jadi pengawas lama langsung
   kena 403 tanpa perlu daftar hitam apapun.

Tiga hal yang gampang rusak:

1. **Operator yang membuka link tidak boleh mengklaimnya.** Kalau boleh,
   operator yang mengecek linknya sendiri mengunci link itu ke laptopnya dan
   pengawas aslinya ditolak.
2. **`pengawas_id` tidak boleh ikut divalidasi di formulir jadwal**
   `Operator\SesiUjianController::periksa`. Kalau ikut, menyimpan jadwal
   mengosongkan pengawas yang sudah membuka link.
3. **Alamat buat link ada di kelompok `/pengawas`, bukan `/operator`,**
   supaya tidak ikut terkunci middleware langganan pada pagi ujian.
4. **Kartu Link pengawas di rinci jadwal membaca jamnya dari
   `WewenangPengawas`,** lewat `sudah_bisa_dibuka`, `berlaku_sampai`, dan
   `lewat` di `Operator\SesiUjianController::lihat`, jam yang sama persis
   dengan pintu link di `LinkController::halangan`. Kalimatnya ditulis
   lengkap, misalnya "Belum ada pengawas yang membuka link ini. Sudah bisa
   dibuka sekarang sampai ...". Dulu tertulis "Belum dibuka · bisa dibuka
   mulai 08:05" walaupun jam itu sudah lewat, dan pada 5 Oktober 2026
   pemilik produk mengira linknya belum aktif. Jangan dipendekkan lagi.

Data awal sengaja tidak membuat akun pengawas, karena akun itu tidak punya
kata sandi yang bisa diketik. `DataAwalTest` mengecualikannya.

## Perubahan 30 September 2026: tampilan per sekolah

Aplikasi dijual ke sekolah lain, jadi operator mengatur tampilan sekolahnya
sendiri lewat bagian Tampilan sekolah di menu Pengaturan: logo, warna, nama
aplikasi, sebutan UTS dan UAS, dan lima tempat pesan. PRD bagian 7.1 dan
7.10 sudah diperbarui.

**Satu pintu `App\Support\TampilanSekolah`.** Nilai bawaan di `BAWAAN`,
daftar warna di `WARNA`, lalu `merek`, `sebutan`, `tamu`, `alamatMasuk`,
dan `simpanLogo`. Isinya di kolom `sekolah.tampilan` bertipe jsonb. Kunci
yang tidak ada berarti bawaan, dan `TampilanController` tidak pernah
menyimpan isian kosong, jadi mengosongkan isian berarti kembali ke bawaan.

Hal yang gampang rusak:

1. **Layar pengerjaan soal hanya ikut warnanya.** `Siswa/Ujian.vue` tidak
   memakai logo, nama aplikasi, maupun pesan operator. Bagian atasnya
   tetap sesuai PRD 11.2, empat hal sejak 19 November 2026.
2. **Warna lewat `data-warna` di tag html.** Ditulis `app.blade.php` dari
   `merek.warna`, supaya halaman ujian yang disimpan service worker ikut
   membawanya, lalu dipasang lagi oleh `pasangMerek` di `resources/js/merek.js`
   setiap pindah halaman karena masuk dan keluar tidak memuat ulang
   halaman. Paletnya blok `[data-warna]` di `app.css`, sengaja di luar
   `@layer`. Biru ditulis ulang sebagai blok walaupun sama dengan `@theme`,
   karena pil warna dan pratinjau memasang `data-warna` pada dirinya
   sendiri. `tests/Unit/WarnaSekolahTest.php` menjaga tiap warna di daftar
   punya palet dan tulisannya terbaca.
3. **Rute `{sekolahMasuk}` wajib paling akhir** di `routes/web.php`, supaya
   `/masuk` dan `/siswa` selalu menang. `Route::bind` di atasnya mengikat
   kode ke sekolah aktif dalam huruf kecil. Superadmin menolak kode yang
   sama dengan awal alamat terdaftar, dihitung dari `Route::getRoutes()`.
4. **Sekolah tamu hanya untuk yang belum masuk.** Superadmin tidak punya
   sekolah, dan di pemasangan bersekolah tunggal dia pernah hampir
   kebagian merek sekolah itu. Ada tesnya di `MerekBilahTest`.
5. **Kata gagal dan error ditolak** di empat pesan yang dibaca siswa lewat
   `TANPA_KATA_PANIK` di `TampilanController`. Pesan guru tidak.
6. **Sebutan hanya untuk tulisan.** Layar memakai `sebutUjian` dari
   `resources/js/sebutan.js`, Excel memakai `TampilanSekolah::sebutan`.
   Yang dikirim ke server dan tersimpan tetap `UTS` dan `UAS`.
7. **Prop halaman selesai bernama `pesanSelesai`, bukan `pesan`.** `pesan`
   adalah prop bersama untuk pesan kuning dan akan muncul sebagai kartu
   popup.
8. **Isian di halaman Tampilan mulai kosong** kalau nilainya sama dengan
   bawaan, dan kalimat bawaan hanya jadi placeholder. Kalau dijadikan isi
   awal, menyimpan halaman itu membekukan kalimat bawaan sebagai kalimat
   sekolah.
9. **Logo** diperkecil sampai sisi terpanjang 256 piksel, jadi WebP dengan
   latar transparan tetap transparan, ke folder `storage/app/public/logo`.
   Nama berkasnya selalu baru supaya tembolok HP langsung berganti, dan
   berkas lamanya dihapus. Di pita berwarna layar masuk logo duduk di ubin
   putih, karena logo transparan yang gelap hilang di atas warna. Bilah
   samping sengaja tanpa logo sejak 1 Oktober 2026, karena ubinnya
   menghimpit nama sekolah.
10. **`merek` dan `sebutan` dibungkus `fn () =>`** di `HandleInertiaRequests`,
    karena `share` jalan juga di alamat API ujian yang dipanggil puluhan
    kali per detik.

Keluar sekarang kembali ke alamat masuk sekolahnya sendiri, karena PC lab
dipakai bergantian oleh siswa sekolah yang sama.

## Perubahan 30 September 2026: blok cerita dan soal yang ditahan

Pemilik produk minta Grouping dan Lock N. Grouping ternyata sudah ada
sebagai soal cerita, jadi yang dikerjakan hanya tampilannya. Lock N baru.
PRD bagian 7.3 sudah diperbarui.

**Satu pintu `App\Support\UrutanSoal`** untuk urutan soal dalam paket:
`kelompokkan`, `urutkan`, `acak`, dan `rapikan`. Dipakai layar guru, layar
operator, dan `PaketSoalUntukPerangkat`, supaya nomor yang dilihat guru
sama dengan nomor yang dilihat siswa. Pasangannya di layar adalah
`resources/js/soal/urutan.js`, diuji `tests/js/urutan.test.js`.

**Blok cerita.** Soal satu cerita selalu bersebelahan di `paket_soal`.
`UrutanSoal::rapikan` dipanggil setiap soal ditulis, disusun, dikeluarkan,
atau dimasukkan ke cerita, jadi soal yang dimasukkan ke cerita pindah ke
akhir bloknya. Paket lama yang
terpencar tetap tampil sebagai blok karena `lihat` membaca lewat `urutkan`.
Di `DaftarSoal.vue` cerita punya baris judul, digeser utuh, dan anggotanya
hanya bergeser di dalam ceritanya.

**Soal yang ditahan** lewat kolom `paket_soal.tetap`, tersimpan lewat alamat
`susun` yang sudah ada.

**Sejak 3 Oktober 2026 guru mengaturnya di satu kartu modal,** bukan gembok
kecil di tiap baris, atas permintaan pemilik produk supaya guru langsung
paham. Tombol Pilih soal yang tidak diacak di `DaftarSoal.vue` membuka
`Komponen/AturTidakDiacak.vue`, berbentuk tabel atas permintaan pemilik
produk: kiri nomor urut sekarang dan teks soal (satu cerita satu baris),
kanan isian Tampil di nomor. Isian yang diisi berarti soal itu tidak diacak,
isian kosong bertulisan samar "Diacak" berarti diacak. Tidak ada kotak
centang. Isiannya `type="text"` berpapan ketik angka, bukan `type="number"`,
karena panah bawaan browser menutupi tulisan Diacak, dan selain angka
dibuang. Fokus awal kartu di judul supaya papan ketik HP tidak langsung naik.
Yang diubah hanya salinan sementara sampai Simpan ditekan, jadi daftar di
belakangnya tidak bergerak. Di daftar soal, soal yang tidak diacak bernomor
kuning.

Satu pintunya `susunTetap` di `soal/urutan.js`, yang menyusun ulang seluruh
paket sekaligus dari pasangan soal dan nomor tujuannya. Jangan diganti
memindah satu per satu, karena memindah satu soal menggeser nomor soal yang
sudah dipindah lebih dulu. Soal yang tidak dicentang mengisi nomor kosong,
dan yang muat didahulukan supaya cerita panjang tidak menggeser nomor
tujuan. Nomor yang tetap tidak bisa dipakai, misalnya dua soal minta nomor
yang sama, bergeser ke nomor sesudahnya, dan kartu menuliskan "jadi nomor 9"
sebelum disimpan. `KartuPopup.vue` membatasi tinggi isinya dan menggulirnya
sendiri supaya tombol Simpan tidak keluar layar HP.

Tidak ada kolom nomor tujuan. "Muncul di nomor 7" berarti soal itu ada di
nomor 7 daftar guru dan bertanda `tetap`, karena `UrutanSoal::acak` menahan
soal itu di tempatnya untuk semua siswa. Tanda `tetap` ikut berpindah bersama
soalnya saat digeser. Sempat ada versi "Soal 1 sampai N" di hari yang sama,
dan pemilik produk membatalkannya karena guru harus bisa memilih soal mana
saja.

Empat hal yang gampang rusak:

1. **Pembatas, bukan slot.** `UrutanSoal::acak` memotong daftar di tiap
   kelompok yang ditahan lalu mengacak tiap potongan sendiri. Jangan
   diganti cara tukar tempat seperti gembok pilihan jawaban, karena blok
   cerita yang panjangnya berbeda akan menggeser nomor soal yang ditahan.
   Ada tesnya di `SoalBergembokTest`.
2. **Ditahan berarti selalu ikut.** `PengundiSoal::selaluIkut` berisi esai,
   soal cerita, dan soal yang ditahan, dipakai juga `BobotOtomatis`. Jangan
   menulis ulang aturan itu di tempat lain.
3. **Urutan pemakaian angka acak dijaga.** Pilihan diacak lebih dulu
   menurut urutan guru, baru kelompok soal. Tanpa gembok, `acak` tetap satu
   kali `shuffleArray`, jadi seed lama menghasilkan urutan yang sama.
4. **Cerita ditahan kalau salah satu anggotanya ditahan,** di server dan di
   layar (`ditahan` di `soal/urutan.js`). Layar menyetel semua anggota sekaligus, dan
   soal yang dimasukkan ke cerita itu ikut tertahan tanpa disetel.

Penanda `tetap` tidak dikirim ke perangkat. Bank soal tidak menyalinnya,
karena salinan selalu masuk di akhir paket tujuan. Template Excel belum
punya kolomnya.

## Perubahan 30 September 2026: ringan dan aman untuk banyak sekolah

Pemilik produk minta aplikasi ringan dan tanpa celah keamanan sebelum dipakai
2 sampai 5 sekolah. Hostingnya sudah diputuskan di PRD bagian 5.2 dan 5.3,
skripnya di folder `deploy/`, dan langkahnya di PANDUAN.md bagian Memasang di
server. Tidak ada aplikasi yang bisa dijamin tanpa celah. Yang dijaga adalah
celah yang sudah diketahui ditutup dan ada tesnya.

**Bug memuat ulang saat jaringan mati, ditemukan dan diperbaiki.** Tombol
Mulai ujian di `Pages/Siswa/Beranda.vue` dulu memakai `router.visit`. Kunjungan
Inertia hanya mengambil JSON, jadi service worker tidak pernah menyimpan
halaman ujian, `app.js`, maupun CSS-nya. Di perangkat yang baru pertama kali
dipakai, memuat ulang saat jaringan mati berakhir di halaman galat Chrome.
Sudah dicoba di Chromium sebelum dan sesudah perbaikan. Sekarang tombol itu
memakai `window.location.href`. Jangan dikembalikan ke `router.visit`.

**Halaman dimuat per potongan.** `app.js` memakai `import.meta.glob` tanpa
`eager`, jadi HP siswa tidak ikut mengunduh layar operator dan guru. Ukurannya
turun dari 118 KB jadi 65 KB terkompresi. Potongan yang pernah dibuka disimpan
service worker, dan itulah sebabnya perbaikan di atas wajib ada.

Hal lain yang gampang rusak:

1. **Pembatas di `api/ujian/mulai` wajib di depan middleware `peserta`.**
   Token salah ditolak di sana lebih dulu, jadi kalau pembatasnya di
   belakang, tebakan token tidak pernah terhitung. Dihitung per akun, bukan
   per IP, karena satu sekolah keluar lewat satu IP. Balasan 429 diberi kode
   `terlalu_sering` di `ujian/kirim.js` supaya layar siswa tidak menyebutnya
   jaringan terputus.
2. **`AkunMasihAktif` membandingkan tegas dengan `false`.** Model yang baru
   dibuat tanpa mengisi `aktif` membawa null. Alamat JSON dibalas 401, bukan
   dialihkan, karena `fetch` di HP mengikuti pengalihan dan menerima 200
   berisi halaman masuk.
3. **`KumpulkanPeserta::tutup` satu transaksi.** Dulu status dikumpulkan
   tersimpan lebih dulu, dan kalau penilaian terputus siswa itu tertahan
   tanpa nilai selamanya karena penjaga idempotennya tidak menilai ulang.
4. **`PenerimaJawaban` memangkas soal yang diulang dalam satu kiriman,**
   menyisakan yang versinya paling tinggi. Kiriman tidak ditolak, karena
   perangkat yang ditolak akan mengulang selamanya.
5. **Indeks `peserta_siswa`.** Setiap kiriman jawaban mencari kepesertaan
   lewat `siswa_id`, dan tanpa indeks ini tabelnya dibaca utuh.
6. **Semua pintu gambar memakai `GambarSoal::ATURAN`,** yaitu tulis soal,
   soal cerita, dan logo. Gambar yang ditempel di template
   Excel tidak lewat aturan unggah, jadi `GambarSoal::simpanIsi` memeriksa
   sisinya sendiri sebelum dibuka GD. Nama gambar yang dikirim balik dari
   layar pratinjau impor diperiksa `GambarSoal::sah`. Gambar pipih dijaga
   supaya tingginya tidak jatuh ke nol saat dikecilkan.
7. **Teks diawali tanda sama dengan ditulis sebagai teks** di
   `EksporSekolah` dan `RekapNilaiExcel`, kalau tidak Excel menjalankannya
   sebagai rumus.
8. **`DatabaseSeeder` menolak jalan di produksi.** Superadmin pertama di
   server dibuat lewat `php artisan ujian:buat-superadmin`. Sejak 12 Oktober
   2026 batasnya sama dengan akun lain, kata sandi 8 sampai 20 huruf.
9. **Tajuk keamanan di `TajukKeamanan`,** dipasang untuk semua balasan. CSP
   penuh untuk skrip belum, karena butuh nonce Vite. HSTS hanya lewat HTTPS
   supaya laptop tetap bisa memakai HTTP.
10. **`BersihkanGambarSoal` ikut menghitung gambar cerita** dan terjadwal
    tiap Minggu pukul 02.00. Dulu ia menghapus gambar cerita sehari sesudah
    diunggah.
11. **`tests/Feature/IsolasiSekolahTest.php` adalah jaring pemisahan
    sekolah.** Setiap alamat baru yang berparameter model wajib ditambahkan
    satu baris di sana. Terbukti menangkap kebocoran saat satu penjaga
    dimatikan sementara.
12. **`APP_ENV=local` di server membuka devtools Inertia,** yang merekam isi
    setiap halaman ke disk dan membukanya untuk siapapun. `deploy/pasang.sh`
    menolak jalan kalau `.env` bukan produksi. Alamat `storage/{path}` bawaan
    Laravel dimatikan di `config/filesystems.php` karena tidak dipakai.

**Yang dicatat dan belum dikerjakan,** perlu keputusan pemilik produk:

1. ~~Hak guru tidak dibatasi tahun ajaran.~~ Tertutup 3 Oktober 2026, karena
   hak guru sekarang hanya atas paket buatannya sendiri.
2. ~~Operator bisa mereset kata sandi operator lain di sekolah yang sama, dan
   mematikan akunnya.~~ Tertutup 12 November 2026: menu Guru hanya berisi
   guru, dan akun operator hanya lewat superadmin. Lihat bagian menu Guru
   hanya guru di akhir berkas.
3. Halaman `/masuk` menampilkan daftar semua sekolah pelanggan.
4. ~~Superadmin belum memakai verifikasi dua langkah.~~ Tertutup 13 Oktober
   2026, lihat bagian kode dari HP di akhir berkas.
5. Kalau kelak memakai Cloudflare di depan VPS, wajib menyetel trusted proxies
   untuk alamat Cloudflare. Tanpa itu jeda masuk menghitung semua orang sebagai
   satu IP. Sejak 13 Oktober 2026 `bootstrap/app.php` hanya mempercayai
   `127.0.0.1`, untuk Cloudflare Tunnel beta di laptop (`beta.bat`, PANDUAN.md
   bagian Beta). Tanpa baris itu alamat aset tertulis `http://` dan diblokir
   browser di alamat tunnel.

## Perubahan 3 Oktober 2026: operator cukup mengisi data, guru membuat paket

Pemilik produk ingin pekerjaan operator sesingkat mungkin dan guru gaptek
tidak merasa ribet. Ini membatalkan dua keputusan lama: operator yang
membuat paket (27 September) dan halaman Siapa mengajar apa (30 September).
PRD 3, 7.1, 7.2, 7.3, 7.4, dan 15 sudah diperbarui. Migrasinya
`2026_10_03_000100_guru_membuat_paket`.

**Pekerjaan operator tinggal tiga:** template siswa (NISN, NAMA, KELAS,
JURUSAN), template guru (NAMA), dan daftar mapel. Durasi dan jumlah soal
ditetapkan sekali per jenis ujian sejak 5 Oktober 2026, lihat bagian 5
Oktober di bawah, jadi sesudah guru mengajukan operator tinggal membaca
soalnya lalu mengunci.

**Username dibuat sistem** lewat `KataSandiKartu::usernameBaru`: empat huruf
tanpa i, l, o, s, z, b lalu lima angka tanpa 0 dan 1, misalnya hkrt48297.
Kolom `pengguna.identitas` tetap nama masuk. NISN pindah ke kolom baru
`pengguna.nomor_induk`. Guru tidak punya nomor induk sejak kolom NIP dibuang
di hari yang sama, karena guru sekolah swasta kebanyakan tidak punya NIP.

**Tidak ada yang masuk dengan NISN**, keputusan pemilik produk di
hari yang sama. Migrasi `2026_10_03_000200_username_untuk_akun_lama`
memberi username baru ke siswa dan guru yang `identitas`-nya masih sama
dengan `nomor_induk`. Kata sandinya tetap, tapi kartu siswa lama wajib
dicetak ulang. Username guru tidak bisa diketik operator di rinci guru.
Yang mengetik angka saja di layar masuk mendapat petunjuk memakai username,
tanpa membaca database supaya tidak membocorkan NISN mana yang terdaftar.

**Template siswa lima kolom.** Jenjang dibaca dari awal nama kelas lewat
`ImporSiswa::tingkatDariNama` (X TKJ 1, XII-RPL, 7A), jadi kolom TINGKAT dan
NO ABSEN dibuang. Kelas baru tanpa awalan jenjang ditolak di barisnya.
JURUSAN mengisi `kelas.jurusan`, untuk kelas lama hanya kalau masih kosong.

**Akun guru dan tabel akun guru.** `ImporGuru` dan `TemplateGuru` tinggal
NAMA, dan tabelnya berkolom Nomor, Nama, Username, Kata sandi. Tanpa NIP,
satu satunya tanda pengenal guru tinggal namanya, jadi nama yang sudah
terdaftar dan nama yang diulang di dalam satu berkas sama sama dilewati
supaya berkas yang sama aman diunggah ulang. Dua guru bernama sama persis
jadi satu akun, dan layar periksa menandainya sebelum disimpan. Kata sandi guru sekarang disimpan terkunci di `kata_sandi_kartu`
seperti siswa, supaya tabel `/operator/staf/akun-guru` (`akun-guru.blade.php`)
bisa dibuka kapan saja dan disimpan sebagai PDF lewat jendela cetak.
Sejak 12 November 2026 lembarnya berkop resmi kembar dengan
`laporan-nilai.blade.php` (logo, Arial, tahun pelajaran, kotak keterangan
berderet titik dua, kepala kolom biru muda), atas permintaan pemilik produk.
Tanda tangan dan kolom Tanda terima ditawarkan dan tidak dipilih.
**Ini keputusan sadar pemilik produk** walaupun siapapun yang memegang tabel
itu bisa masuk sebagai guru dan membaca soalnya. Jangan dianggap kelalaian
dan jangan dibalik tanpa bertanya. Akun operator tetap tidak disimpan apa
adanya.

Guru boleh mengganti kata sandinya di `/guru/akun` (`Guru\AkunController`),
tidak wajib. Begitu diganti, `kata_sandi_kartu` dikosongkan dan tabel
menulis Tidak tersimpan. Masuk sebagai guru memakai "ingat saya" lewat
`pengguna.remember_token`, jadi kata sandi hanya diketik saat ganti HP.
Siswa sengaja tidak diingat karena PC lab dipakai bergantian.

Cara masuk lain yang sudah ditawarkan dan ditolak pemilik produk: nama saja
atau nama dan kelas (bukan rahasia), nama dan PIN (harus diingat), link
pribadi lewat WA atau kartu QR (ribet), dan masuk dengan Google.

**Guru membuat paket** di `/guru/paket/baru` (`Pages/Guru/PaketBaru.vue`):
mapel dari daftar operator, jenis ujian, dan kelas tujuan dari tabel baru
`paket_kelas`. Semua kelas tujuan wajib satu jenjang, dan `paket_ujian.tingkat`
diisi dari situ. Durasi dan jumlah soal datang dari ketentuan jenis ujian
sejak 5 Oktober 2026, dan sejak 10 Oktober 2026 paket belum bisa dibuat
tanpa target soal, lihat bagian 10 Oktober di bawah. `paket_ujian.durasi_menit`
tetap boleh NULL dan mengunci menolak paket tanpa durasi. Target soal per
paket juga tetap boleh dikosongkan operator lewat `AturanPaket.vue`.
Nama paket terisi sendiri berbentuk "UTS - Matematika - Kelas X" sejak 12
Oktober 2026, atas permintaan pemilik produk. Bagian kelasnya jenjang, bukan
daftar nama kelas, supaya tetap pendek walaupun kelasnya banyak. Sejak 28
November 2026 paket untuk sebagian kelas menyebut nama kelasnya, lihat
bagian nama paket menyebut tujuan kelasnya di akhir berkas.

**Hak guru lewat pembuat paket, bukan mapel.** Trait `MengampuMapel` diganti
`Guru\MemilikiPaket`, yang memeriksa `paket.dibuat_oleh`. Guru lain bermapel
sama tidak bisa membuka paket itu. Tabel `pengampu` beserta
`MengajarController`, `PembagianMengajar`, dan `Pengguna::mapelDiampu`
sudah dihapus.

Hal yang gampang rusak:

1. **NISN dibaca dari `nomor_induk`, nama masuk dari `identitas`.**
   Kartu, ekspor, rekap nilai, dan pencarian pengawas sudah memisahkan
   keduanya. Kode baru yang menyebut NISN wajib membaca `nomor_induk`.
   Kolomnya tetap ada dan tetap unik per sekolah lewat indeks bersyarat,
   sekarang hanya dipakai siswa. NIP guru yang terlanjur tersimpan tidak
   dihapus, hanya berhenti dibaca dan berhenti diisi.
2. **Jumlah soal dikerjakan yang kosong berarti semua soal,** sama seperti
   di `BobotOtomatis`. Yang wajib sebelum mengunci hanya durasi.
3. **Alamat `staf/akun-guru` dan `staf/impor` wajib di atas `staf/{staf}`**
   di `routes/web.php`.

Tesnya di `tests/Feature/Operator/ImporSiswaTest.php`, `ImporGuruTest.php`,
`StafTest.php`, `AturanPaketTest.php`, `tests/Feature/Guru/PaketBaruTest.php`,
dan `AkunTest.php`.

## Perubahan 4 Oktober 2026: audit beban dan keandalan

Pemilik produk minta aplikasi diperiksa supaya tidak ada kerja berulang yang
membuat server sesak. Yang diukur jumlah query per alamat lewat tes, bukan
ditebak. Kiriman jawaban tiga soal turun dari 20 jadi 15 query, enam di
antaranya pembatas laju. Kumpulkan 40 soal turun dari 172 query dan 40
commit terpisah jadi 15 query.

Hal yang gampang rusak:

1. **`tandaiTerkirim` mencatat versi yang dikirim, bukan versi sekarang.**
   Dulu jawaban yang diganti selagi kiriman sebelumnya masih di jalan ikut
   ditandai terkirim. Layar menyebut Tersimpan, padahal server menyimpan
   jawaban lama dan nilainya dihitung dari situ. Tesnya di
   `tests/js/mesin.test.js`.
2. **Denyut sinkron di `mesin.js` menelan galat tiap putaran.** Tanpa itu
   satu galat penyimpanan perangkat memutus denyut selamanya.
3. **`PenerimaJawaban` menulis semua jawaban dalam satu `upsert`,** dan
   pemeriksaan versinya ada di dalam pernyataan itu lewat `case when
   excluded.versi_lokal >= jawaban.versi_lokal`. Jangan dikembalikan ke
   `firstOrNew` per soal. Selain tiga query per jawaban, cara itu membiarkan
   kiriman sinkron yang masih di jalan menimpa jawaban lebih baru yang
   dibawa Kumpulkan.
4. **Pembatas `mulai` dan `sinkron` wajib berawalan beda.** `throttle:10,1`
   tanpa awalan hanya memakai nomor akun sebagai kunci, jadi keduanya dulu
   berbagi satu hitungan dan siswa yang salah ketik token beberapa kali
   ditolak saat mengirim jawaban pertamanya. Sejak 27 November 2026 lewat
   nama di `batas:mulai,10` dan `batas:sinkron,20`, lihat bagian audit keenam
   di akhir berkas.
5. **Baris esai kosong di `HasilController` dibuat satu pernyataan** lewat
   `insertOrIgnoreUsing`. Dulu `firstOrCreate` per peserta per soal esai,
   dipanggil per paket setiap daftar Hasil dibuka.
6. **Layar pengawasan menyegar lewat `resources/js/segar.js`,** bukan
   `setInterval`. Muat ulang Inertia berjalan async tanpa batas dan tidak
   saling membatalkan, jadi server yang lambat dulu dibanjiri permintaan
   yang menumpuk. Putaran berikutnya baru dijadwalkan sesudah yang
   sebelumnya selesai, dan tab tersembunyi tidak menyegar.
7. **Pembanding `sortBy` berisi larik selalu dua argumen,** `($a, $b)`.
   Bug yang dulu ditemukan di `KeadaanPeserta` ternyata juga ada di
   `AnalisisButir`, `BerandaOperator`, dan `SetoranSoal`, dan baru terlihat
   di daftar yang lebih dari dua baris.
8. **Service worker hanya menyimpan balasan yang berhasil,** dan halaman
   ujian yang dibalas 5xx diganti salinan tersimpan. Dulu galat 502 atau
   gambar yang sempat gagal ikut tersimpan lalu disajikan terus.

Empat hal yang sempat dicatat di sini sudah diputuskan pemilik produk di
hari yang sama dan dikerjakan, lihat bagian berikutnya.

## Perubahan 4 Oktober 2026: siswa terlambat, kabar saat diam, bcrypt

PRD 3, 5.3, 7.4, 8, 9.2, 9.3, 10, dan 11.4 sudah diperbarui. Migrasinya
`2026_10_04_000100_tambah_sampai_jam_sesi_ke_peserta_ujian`.

**Siswa terlambat.** Yang hadir sejak sesi dibuka selalu mendapat waktu
penuh walaupun mulainya terlambat. Yang datang terlambat ditandai hadir
lewat tulisan "Tandai hadir, beri waktu:" dan dua tombol menit di
`BarisPeserta.vue`, misalnya 60 menit sampai jam sesi atau 90 menit penuh.
Pemilik produk memilih tombol berangka menit karena paling mudah dipahami
pengawas. Pilihannya dikirim lewat alamat izinkan masuk ulang yang sudah
ada, jadi alamat API tetap tujuh.

**Kabar saat diam.** HP yang tidak punya jawaban untuk dikirim tetap
mengirim kabar kosong sekitar semenit sekali (`KABAR_DIAM_DETIK`), supaya
papan pantau tidak menyebut siswa yang lama berpikir sebagai terputus. Sejak
18 November 2026 tiap 10 detik, lihat bagian sinkron lebih cepat di akhir
berkas.

**Acakan jeda.** Denyut 20 detik (5 detik sejak 18 November 2026) jadi 20 sampai 24 detik, jeda gagal
ditambah paling banyak separuhnya. Tidak pernah dikurangi.

**bcrypt 10,** bukan 12. Server sungguhan wajib mengubah `.env` sendiri.

Hal yang gampang rusak:

1. **Jam selesai sesi hanya menahan siswa yang belum mulai,** di
   `PesertaUjianAktif::periksaKeadaan`. Sesudah mulai, yang menentukan
   `waktu_selesai` miliknya beserta `KELONGGARAN_DETIK`. Jangan
   mengembalikan pemeriksaan `jadwal_selesai` untuk siswa yang sudah mulai.
   Tanpa ini siswa yang dipotong tepat di jam sesi kehilangan kelonggaran
   satu menitnya, dan buka kembali sesudah jam sesi tidak berguna.
2. **`peserta_ujian.sampai_jam_sesi` hanya diisi untuk siswa
   `belum_masuk`** dan baru dibaca saat `mulai` menetapkan `waktu_selesai`.
   Bawaannya false, artinya waktu penuh. Waktu siswa yang sudah mengerjakan
   tidak pernah diubah dari tombol ini.
3. **Dua tombol menit hanya muncul kalau `waktu_bisa_dipotong`,** yang
   disusun `KeadaanPeserta`. Kalau durasi penuh masih muat sebelum jam
   sesi, tetap satu tombol Tandai hadir.
4. **`WewenangPengawas::akhirTugas`** dipakai `dalamJamTugas` dan
   `LinkController::halangan`. Jangan membaca `jadwal_selesai` langsung
   untuk jam tugas pengawas lagi.
5. **`buatMesin` menerima `acak`** supaya tes bisa memastikan panjang
   jeda. Tes jam palsu yang menunggu kabar diam wajib ikut memalsukan
   `performance`, karena kabar itu diukur dengan jam monoton.
6. **Hash ulang bcrypt saat masuk** menulis ke `kata_sandi` lewat cast
   `hashed`. Ada tesnya di `MasukTest`, karena jalur itu belum pernah
   berjalan sebelum biayanya diturunkan.

Tesnya di `tests/Feature/Api/SiswaTerlambatTest.php`, `PengawasTest`,
`LinkPengawasTest`, `SinkronUjianTest`, `MasukTest`, dan
`tests/js/mesin.test.js`.

## Perubahan 4 Oktober 2026: umur data dan penyimpanan server

Pemilik produk khawatir penyimpanan membengkak begitu banyak sekolah memakai
aplikasi. Yang diukur lewat kode, bukan ditebak: dari lima sekolah tabel
`jawaban` tumbuh sekitar 1,3 GB setahun sedangkan gambar soal hanya sekitar
0,3 GB, dan tidak ada satupun data yang pernah dibuang. Disk VPS 40 GB.

**Bank soal bukan penyebabnya.** Soal itu teks dan menyalinnya murah, dan
berkas gambar sudah dipakai bersama antar salinan. Yang bank soal rusak justru
kecepatan, lihat butir jendela tahun ajaran di bawah. PRD bagian 5.4 sudah
diperbarui, migrasinya `2026_10_04_000200_tambah_jawaban_dibuang_pada_ke_paket_ujian`.

**Jawaban mentah dibuang sebulan sesudah ujian terakhir satu paket selesai.**
Satu pintunya `App\Support\BuangJawabanLama`, dipakai perintah terjadwal
`ujian:buang-jawaban-lama` dan tombol operator di halaman periksa paket.
Operator boleh menekan lebih awal, karena datanya milik sekolah. Hal yang
gampang rusak:

1. **`alasanTolak` berlaku di kedua jalur, `bolehDibuang` hanya jalur
   terjadwal.** Yang kedua menambahkan tenggang sebulan. Jangan menyatukan
   keduanya, nanti tombol operator ikut menunggu sebulan.
2. **Tenggangnya dihitung dari `max(sesi_ujian.jadwal_selesai)`,** bukan sesi
   pertama, supaya ujian susulan ikut terhitung.
3. **Tidak pernah dibuang selama masih ada esai yang `skor`-nya kosong.**
   Guru yang lambat mengoreksi tidak boleh kehilangan jawaban siswanya.
4. **`peserta_ujian.soal_terpilih` tidak ikut dibuang.** `PengundiSoal`
   menolak mengundi ulang, jadi mengosongkannya membuat ujian yang dibuka
   kembali menyajikan soal berbeda. Ukurannya cuma sekitar 220 byte.
5. **`HasilController::esaiBelumDikoreksi` wajib berhenti untuk paket yang
   sudah dibuang.** Fungsi itu membuat baris esai kosong tiap daftar Hasil
   dibuka, jadi tanpa penjaganya barisnya tumbuh kembali dan pembuangannya
   tidak ada gunanya. Ini ditemukan lewat tes, bukan lewat layar.
6. **Angka analisis butir soal sengaja tidak diselamatkan,** keputusan pemilik
   produk sesudah ditawari menyimpan ringkasannya seharga 200 byte per soal.
   Jadi analisis butir jadi jendela sebulan dan kolom jumlah benar di rekap
   hilang untuk ujian lama. Layar rekap mengatakannya satu baris lewat prop
   `jawabanDibuang`, bukan menampilkan tabel kosong. Jangan membuatkan
   ringkasannya tanpa bertanya.

**Nama berkas gambar adalah sidik `sha256` isinya** sejak sekarang, bukan ULID
acak, jadi gambar yang isinya sama persis otomatis jadi satu berkas. Polanya
sama dengan `sidik_teks` untuk soal kembar. **`GambarSoal::sah` wajib menerima
dua bentuk nama sekaligus,** sidik baru dan ULID lama, kalau tidak seluruh
gambar soal yang sudah tersimpan dianggap tidak sah dan hilang dari layar.
Penyimpanan objek terpisah ditolak pemilik produk karena ada tagihan per GB
dan gambar bisa jadi kotak kosong di tengah ujian.

**Soal yang dikeluarkan dari paket benar benar dihapus** lewat
`App\Support\SoalYatim`, dipakai `hapusSoal` dan `HapusPaket`. Dulu hanya
kaitannya yang dilepas, dan barisnya tinggal selamanya tanpa terlihat layar
manapun, bahkan tidak di bank soal yang membaca lewat paket. Lebih buruk,
baris yatim itu masih mencatat nama gambarnya jadi `BersihkanGambarSoal`
menyangka gambarnya masih dipakai. Saat perbaikan ini dibuat, 9 dari 12 baris
soal di database dev adalah yatim beserta 30 baris pilihan jawaban.
**Sejak 19 November 2026 `hapusSoal` hanya melepas kaitannya,** supaya kabar
Urungkan bisa memasangnya lagi. Barisnya dihapus saat soal berikutnya
dikeluarkan dari sesi yang sama, atau oleh penyapu mingguan. Lihat bagian
seret, salin, dan urungkan di akhir berkas. `HapusPaket` tetap menghapus
langsung.

**Penyapu mingguan menyapu baris soal yatim dulu, baru gambar,** dan urutan itu
wajib. Gambar baru bebas sesudah baris pemiliknya hilang.

**Jawaban esai dipotong di `PenerimaJawaban::BATAS_TEKS`,** bukan ditolak,
mengikuti aturan yang sama dengan pilihan palsu. Perangkat yang ditolak akan
mengulang selamanya dan layar siswa dilarang menyebut kegagalan. `maxlength`
di `Siswa/Ujian.vue` wajib sama angkanya, supaya siswa jujur tidak pernah
kehilangan tulisan yang sempat dia ketik.

**Bank soal dibatasi empat semester terakhir** lewat `BankSoal::JENDELA_SEMESTER`.
Dulu ia membaca seluruh riwayat guru tanpa batas dan tanpa paginasi, lengkap
pilihan dan ceritanya, lalu dijalankan dua kali tiap pengambilan. Tahun kelima
itu ribuan soal masuk memori PHP lalu dikirim sekaligus ke HP guru. Tiga hal
yang menyertainya:

1. **Dua jalur baca yang berbeda bebannya.** `isi` untuk layar daftar tanpa
   pilihan jawaban, `untukSalin` dengan pilihan dan cerita. Layar daftar hanya
   menampilkan teks, jenis, gambar, dan penanda cerita.
2. **Tahun ajaran paket tujuan selalu ikut,** supaya paket lama yang baru
   disentuh lagi tetap melihat soal dari zamannya.
3. **`SegelPaket::tersegelBanyak` satu query untuk semua paket,** dan
   `tersegel` memakainya juga supaya aturannya hanya ada satu implementasi.
   Dulu satu query per paket kandidat.

**Cadangan tidak lagi mengirim ulang semuanya tiap malam.** `deploy/cadangan.sh`
memisahkan dua awalan: `dump/TANGGAL/` untuk dump database yang tetap utuh tiap
malam dan disimpan dua pekan, dan `berkas/` untuk unggahan yang hanya
ditambahi. Dua hal yang gampang rusak:

1. **`rclone copy`, bukan `sync`.** `sync` menghapus di tujuan apa yang sudah
   tidak ada di sumber, jadi satu kecelakaan di server ikut menghapus
   cadangannya.
2. **Pembuangan umur dibatasi ke awalan `dump` saja.** Kalau menyasar seluruh
   tujuan, gambar yang masih dipakai ikut terhapus karena umur berkasnya
   memang tua.

**Sekolah yang berhenti berlangganan dihapus manual superadmin,** tanpa
tenggang otomatis, lewat `App\Support\HapusSekolah` dan hanya untuk sekolah
yang sudah diarsipkan. Mengarsipkan tetap tidak menghapus apapun. **Urutan
hapusnya yang penting:** peserta ujian, sesi ujian, paket ujian, soal, baru
sekolahnya. Delapan kunci asing memakai `RESTRICT`, jadi rantai CASCADE dari
`sekolah` akan ditolak database begitu sekolah itu pernah menggelar satu ujian.
Jejaknya dicatat sebelum barisnya hilang supaya nomor sekolahnya masih sah, dan
FK `jejak_superadmin` yang SET NULL mengosongkannya sendiri sesudahnya.

Alamat hapus sekolah sengaja tidak ditambahkan ke `IsolasiSekolahTest`, karena
jaring itu khusus kebocoran antar sekolah lewat alamat guru, operator, dan
pengawas, sedangkan superadmin memang berwenang atas semua sekolah. Penjaga
perannya diuji di `HapusSekolahTest`.

Tesnya di `tests/Feature/BuangJawabanLamaTest.php`,
`tests/Feature/Guru/SoalYatimTest.php`,
`tests/Feature/Superadmin/HapusSekolahTest.php`, `BersihkanGambarTest`,
`GambarSoalTest`, `BankSoalTest`, `SoalCeritaTest`, `SinkronUjianTest`, dan
`PemakaianTest`.

## Perubahan 5 Oktober 2026: ketentuan paket per jenis ujian

**Target soal, soal dikerjakan, dan durasi ditetapkan sekali per jenis
ujian,** atas permintaan pemilik produk. Dulu ketiganya kosong sampai
operator membuka halaman periksa paket, jadi guru menulis soal tanpa tahu
berapa yang diminta, dan paketnya belum ikut ditagih di papan setoran yang
hanya membaca paket bertarget. Sekarang operator mengisinya di formulir
halaman Setoran soal bersama tenggat, lalu tiap paket yang dibuat guru lahir
membawa ketiganya. Wewenangnya tidak berpindah ke guru, hanya waktunya yang
bergeser ke lebih awal. PRD 7.3 dan 7.9 sudah diperbarui, migrasinya
`2026_10_05_000100_ketentuan_paket_per_jenis_ujian`.

Tempatnya `periode_setoran`, karena tabel itu sudah satu baris per jenis
ujian per tahun ajaran dan sudah menyimpan tenggat setoran. Kolom
`jumlah_soal_min` yang berhenti diisi sejak 27 September 2026 cuma berganti
nama jadi `jumlah_soal_ditulis` dan jadi nullable, lalu
`jumlah_soal_dikerjakan` dan `durasi_menit` ditambah di sebelahnya. Ketiganya
senama dengan kolom di `paket_ujian` karena nilainya memang disalin ke sana.

Hal yang gampang rusak:

1. **Ini nilai bawaan, bukan aturan yang hidup terus.** Mengubah ketentuan
   tidak menyentuh paket yang sudah ada, dan operator tetap bisa menimpa per
   paket lewat `AturanPaket.vue` sampai paket dikunci. Jangan membuatnya
   menghitung ulang paket lama. **Dibatalkan sebagian 17 November 2026:**
   operator ditanya saat menyimpan dan boleh menerapkannya ke paket lama,
   lihat bagian ketentuan diterapkan ke paket lama di akhir berkas. Tanpa
   pilihan itu perilakunya tetap seperti di sini.
2. **Angka kosong berarti belum ditetapkan.** Sejak 10 Oktober 2026 target
   soal yang kosong membuat guru belum bisa membuat paket jenis ujian itu,
   lihat bagian 10 Oktober di bawah. Dikerjakan siswa dan durasi yang kosong
   tetap boleh. `PapanSetoranController::simpan` menulis ketiga kolom satu
   per satu, bukan dari seluruh isian, supaya isian yang dikosongkan benar
   benar mencabut ketentuannya.
3. **Aturan `lte:jumlah_soal_ditulis` kembar di dua tempat,** yaitu
   `PapanSetoranController::simpan` dan `Operator\PaketUjianController::aturan`.
   Keduanya menulis kolom yang sama dan tidak boleh berbeda pendapat. Kalau
   satu diubah, ubah yang lain.
4. **Papan nomor dan tombol Kirim tidak disentuh.** `NomorSoal.vue` dan
   `alasanBelumKirim` sudah membaca `paket.jumlah_soal_ditulis`, jadi keduanya
   langsung berbunyi "0 dari 40 soal" begitu paketnya lahir bertarget.
5. **Angkanya ditampilkan di layar paket baru, bukan jadi isian.** Kotak
   berlabel di bawah pil jenis ujian, dari prop `ketentuan`. Guru tidak
   boleh mengubahnya, sesuai PRD bagian 7.3.
6. **Paket baru sekarang biasanya sudah bisa dikunci.** Panel aturan di
   `PeriksaPaket.vue` mulai tertutup karena durasinya sudah terisi, dan itu
   disengaja. `BobotOtomatis::periksa` tetap menolak mengunci kalau soalnya
   lebih sedikit dari jumlah dikerjakan, jadi angka bawaan yang terlalu besar
   tetap ketahuan sebelum ujian.

Tesnya di `tests/Feature/Guru/PaketBaruTest.php` dan
`tests/Feature/Operator/PapanSetoranTest.php`.

## Perubahan 5 Oktober 2026: operator boleh menghapus paket yang sudah diujikan

**Operator boleh menghapus paket apapun, termasuk yang sudah dikunci dan
sudah diujikan,** atas keputusan pemilik produk sesudah ditunjukkan bahwa
peserta beserta jawaban, nilai, rekap, dan analisis butirnya ikut hilang dan
tidak bisa dibatalkan. Ini membatalkan keputusan 27 September 2026 bahwa
paket seperti itu tidak bisa dihapus siapapun. Aturan guru tidak berubah.
PRD 7.3 sudah diperbarui. Tidak ada migrasi.

Pemicunya tombol Hapus paket yang hilang begitu saja tanpa kalimat apapun
begitu paketnya dikunci atau punya peserta. Operator sempat menyangka ada
aturan menunggu satu bulan. Tidak ada. Tenggang satu bulan hanya milik
penyapu terjadwal `ujian:buang-jawaban-lama`.

`HapusPaket` sekarang punya dua method bernama, `alasanTolakGuru` dan
`alasanTolakOperator`, menggantikan satu method dengan larik status yang
diizinkan, supaya aturan tiap peran terbaca di satu tempat.

Hal yang gampang rusak:

1. **Peserta dihapus lebih dulu, di dalam transaksi `HapusPaket::hapus`.**
   `peserta_ujian.paket_id` satu satunya kunci asing ke paket yang memakai
   RESTRICT. Jawaban dan salinan beku buka kembali ikut CASCADE dari peserta.
   Urutannya wajib di depan `SoalYatim::bersihkan`, karena pembersih itu
   melewatkan soal yang masih punya jawaban. Kalau dibalik, soal yang pernah
   dijawab tinggal jadi yatim. Sudah dibuktikan dengan membalik urutannya
   sebentar dan melihat tesnya merah.
2. **Sesi ujian tidak boleh ikut terhapus.** Paket menempel di tiap peserta,
   bukan di sesinya, karena satu ruang boleh berisi siswa dari beberapa
   paket. Peserta paket lain di ruang yang sama wajib tetap utuh. Ini
   penjaga terpenting di sini.
3. **Satu satunya yang menahan operator adalah siswa yang sedang
   mengerjakan.** Ini soal keselamatan, bukan kebijakan, karena perangkat
   siswa kehilangan kepesertaannya saat itu juga. **Sedang mengerjakan
   berarti perangkatnya masih boleh mengirim,** yaitu status `mengerjakan`
   dan `waktu_selesai` ditambah `PesertaUjianAktif::KELONGGARAN_DETIK`
   belum lewat, sama dengan `PesertaUjianAktif::periksaKeadaan` dan
   kebalikan persis dari siswa yang dikumpulkan Tutup sesi. Status saja
   tidak cukup, karena tertahan selamanya kalau sesinya tidak pernah
   ditutup. Ini pernah terjadi di hari yang sama: waktu siswa paket UAS
   Matematika habis 3 Oktober malam, sesinya tidak ditutup, dan dua hari
   kemudian paketnya masih tidak bisa dihapus.
   **`BuangJawabanLama::alasanTolak` sengaja tetap membaca status saja.**
   Membuang jawaban siswa yang tertahan berarti membuang jawaban yang belum
   pernah dinilai. Kalimat penolakannya tetap wajib sama persis dengan milik
   `HapusPaket`, karena layar menulisnya sekali saja kalau kembar.
4. **Tombolnya di dua tempat menurut berat akibatnya,** lewat computed
   `hapusBerat` di `Operator/PeriksaPaket.vue`. Paket draf dan diajukan yang
   belum dipakai tetap dihapus dari bilah judul. Paket terkunci atau yang
   sudah diujikan dihapus dari baris aksi kartu ringkasan, di sebelah Buang
   jawaban, karena tombol merah yang membawa nilai siswa di bilah judul tiap
   paket terlalu gampang tersenggol.
5. **Konfirmasinya menyebut jumlah soal dan peserta,** dibaca dari
   `paket.jumlah_soal`, bukan panjang daftar soal, karena daftar itu kosong
   selama paketnya disegel.
6. **Alasan tolaknya dikirim sebagai prop `belumBisaHapus`,** mengikuti pola
   `belumBisaDikunci` dan `belumBisaBuangJawaban`. Jangan kembali ke tombol
   yang hilang tanpa kalimat.
7. **`log_audit.obyek_id` tidak punya kunci asing,** jadi jejak buka kembali
   dan ubah nilai tetap tinggal walaupun paketnya hilang. Itu disengaja.

Dua pagar lain sempat dipertimbangkan dan ditolak. Mewajibkan Buang jawaban
dulu justru menjebak, karena pembuangan itu menolak selama masih ada esai
belum dikoreksi. Mewajibkan mengetik nama paket butuh komponen baru, sedangkan
`tanya` tidak punya isian teks.

Tesnya di `tests/Feature/HapusPaketTest.php`.

## Perubahan 5 Oktober 2026: sesi yang lupa ditutup dan nilai di beranda siswa

Ditemukan saat paket UAS Matematika di database dev tidak bisa dihapus.
Sesinya berakhir 4 Oktober tengah malam tanpa pernah ditutup, siswanya
tertahan berstatus mengerjakan tanpa nilai, dan sesinya tidak terlihat lagi
di mana pun kecuali lewat alamat yang diketik. Pemilik produk menyetujui
ketiga perbaikan di bawah. PRD 7.6.1 dan 7.7 sudah diperbarui. Tidak ada
migrasi.

**Sesi yang lupa ditutup ditutup sendiri** lewat `ujian:tutup-sesi-lewat`, tiap
menit sejak 13 November 2026 (dulu tiap jam, lihat bagian akhir berkas). Satu pintunya `App\Support\TutupSesi`, dipakai juga tombol Tutup sesi di
`Pengawas\SesiController::tutup`. Hal yang gampang rusak:

1. **Jedanya sejam sesudah `WewenangPengawas::akhirTugas`,** bukan sesudah
   jam selesai sesi. Akhir tugas mundur sampai siswa terakhir selesai kalau
   ada yang dibuka kembali melewati jam sesi. Jeda itu memberi pengawas
   kesempatan menekan Buka kembali, karena sesudah ditutup wewenang itu
   tinggal milik operator. Konstantanya `TutupSesi::JEDA_MENIT`.
2. **Hanya sesi berstatus `berjalan`.** Sesi yang tidak pernah dibuka berarti
   ujiannya tidak terjadi di ruang itu, dan itu urusan operator.
3. **Perintahnya menyaring `jadwal_selesai` di database dulu,** baru membaca
   akhir tugas tiap sesi. Akhir tugas tidak pernah lebih awal dari jam sesi,
   jadi tiap menit yang dibaca utuh hanya sesi yang memang sudah lewat.

**Tombol Papan pantau di rinci sesi operator,** `Operator/SesiRinci.vue`.
Beranda Papan pantau hanya berisi ujian hari ini, jadi tanpa tombol ini siswa
dari ujian kemarin tidak bisa ditolong lagi, misalnya dibuka kembali.

**Sakelar Siswa boleh melihat nilai sekarang benar benar menahan.** Dulu
`tampilkan_nilai` tidak dibaca di mana pun yang sampai ke siswa. Tombol Rilis
menandai semua siswa `dirilis` dan beranda menampilkan nilai hanya dari tanda
itu, padahal PRD 7.3 menyebut operator yang menentukannya. Hal yang gampang
rusak:

1. **Angkanya tidak dikirim sama sekali kalau tidak diizinkan,** bukan
   disembunyikan layar. Beranda siswa mengirim `nilai_terlihat`, dan `nilai`,
   `jumlah_benar`, serta `jumlah_soal` kosong kalau itu salah. Kunci
   `dirilis` sudah tidak dikirim ke layar siswa, supaya tidak ada yang
   memakainya lagi untuk menampilkan nilai.
2. **`nilai_menyusul` mengikuti sakelar,** supaya layar tidak menulis "Nilai
   muncul setelah guru merilisnya" padahal nilainya tidak akan muncul.
3. **Bawaan sakelarnya mati,** jadi siswa hanya melihat nilai dari paket yang
   sakelarnya dinyalakan operator. Itu sesuai PRD dan disengaja.
4. **Konfirmasi Rilis di `Guru/Hasil.vue` membaca sakelar yang sama,** dan
   tidak lagi selalu menulis siswa langsung bisa melihat nilainya.

**Nilai ujian sebelumnya di beranda siswa,** prop `nilaiLalu` di
`Siswa\UjianController::nilaiLalu`. Dulu beranda hanya berisi ujian mulai
kemarin, jadi nilai yang dirilis beberapa hari sesudah ujian tidak pernah
terlihat. Hal yang gampang rusak:

1. **Batasnya kebalikan persis dari daftar ujian,** `whereDate('jadwal_mulai',
   '<', now()->subDay())` lawan `>=`. Jangan diubah salah satunya saja, nanti
   satu ujian muncul dua kali atau hilang dari keduanya.
2. **Daftar terpisah di bawah, bukan digabung ke daftar ujian,** supaya layar
   pagi hari ujian tidak tergeser oleh nilai lama.
3. **Hanya nilainya, tanpa jumlah benar.** Jawaban mentah dibuang sebulan
   sesudah ujian jadi angka benarnya akan salah, dan menghitungnya butuh satu
   query per ujian saat ratusan siswa membuka beranda bersamaan.
4. **Dibatasi tahun ajaran aktif** supaya tidak tumbuh selamanya.

Tesnya di `tests/Feature/TutupSesiLewatTest.php`,
`tests/Feature/Siswa/BerandaSiswaTest.php`, `KoreksiEsaiTest`, dan
`KumpulkanOlehPengawasTest`.

## Perubahan 5 Oktober 2026: jadwal yang tertinggal bisa diubah operator

Paket yang dihapus operator meninggalkan jadwalnya, karena satu ruang boleh
berisi siswa dari beberapa paket. Jadwal itu jadi kosong dan biasanya sudah
ditutup, lalu formulirnya terkunci karena dulu hanya jadwal `terjadwal` yang
bisa diubah. Pemilik produk ditawari jadwal ikut terhapus bersama paket dan
tombol Hapus jadwal, dan **menolak keduanya**. Yang diminta: jadwal tetap ada
tapi bisa diubah. Beberapa jam kemudian di hari yang sama **tombol Hapus
jadwal diminta juga**, lihat butir 6. Jadwal tetap tidak ikut terhapus
otomatis bersama paketnya. PRD 7.4 sudah diperbarui. Tidak ada migrasi.

Penjelasannya sempat diulang empat kali sebelum dipahami. Yang akhirnya
berhasil adalah perumpamaan lembar soal dan pengumuman di papan: paket ujian
itu lembar soalnya, jadwal ujian itu pengumuman ruangnya, dan membuang lembar
soal tidak mencopot pengumumannya. Pakai perumpamaan itu kalau pemilik produk
bertanya lagi soal hubungan paket dan jadwal.

Hal yang gampang rusak:

1. **Dua tanda berbeda di `Operator/SesiRinci.vue`.** `jadwalBisaDiubah`
   untuk formulir jadwal, yaitu `terjadwal`, atau `ditutup` dan belum pernah
   dikerjakan siswa. `bisaDiubah` untuk bagian Peserta, tetap hanya
   `terjadwal`. Jadi operator mengubah jadwalnya dulu, baru mengisi siswanya.
2. **Menyimpan jadwal yang ditutup membukanya lagi.** Status jadi
   `terjadwal`, token dan `token_dibuka_pada` kosong, supaya pengawas
   membukanya seperti jadwal baru dan daftar hadir diisi ulang.
3. **`sampai_jam_sesi` peserta dikembalikan ke `false`** saat dibuka lagi.
   Tanpa itu tanda terlambat dari jadwal lama terbawa dan waktu siswa itu
   dipotong ke jam sesi yang baru.
4. **Jadwal yang sedang berjalan tetap terkunci,** karena tokennya sudah di
   papan tulis. Yang kosong ditutup sendiri oleh `ujian:tutup-sesi-lewat`,
   dan sesudah itu bisa diubah.
5. **Penjaganya sekarang di server juga,** lewat `alasanJadwalTerkunci` di
   `Operator\SesiUjianController`. Dulu `update` tidak memeriksa status sama
   sekali, jadi jadwal yang sudah dikerjakan siswa bisa diubah lewat kiriman
   langsung. Ini ketahuan dari tes merah, bukan dari layar.
6. **Jadwal bisa dihapus operator sejak sore hari yang sama,** keputusan
   pemilik produk yang membatalkan pilihannya beberapa jam sebelumnya.
   Tombol Hapus jadwal di paling bawah `Operator/SesiRinci.vue`, lewat
   `tanya` yang menyebut nama jadwal dan jumlah siswanya. Penjaganya
   `alasanTidakBisaDihapus`, berpasangan dengan `alasanJadwalTerkunci` dan
   memakai `sudahDikerjakan` yang sama: jadwal yang sudah dikerjakan siswa
   dan jadwal yang sedang berjalan ditolak. Yang kedua baru, dulu jadwal
   berjalan yang belum ada siswa mulai masih bisa dihapus padahal tokennya
   sudah di papan tulis. Siswa `belum_masuk` ikut keluar lewat CASCADE,
   akunnya tetap. Tombolnya tetap tampil dengan alasan lewat prop
   `belumBisaHapus`, sama dengan halaman periksa paket.
7. **`pengawas_id` dan link pengawas tidak disentuh** saat jadwal dibuka lagi,
   sesuai aturan link pengawas bahwa menyimpan jadwal tidak boleh
   mengosongkan pengawas.

Tesnya di `tests/Feature/Operator/SesiUjianTest.php`.

## Perubahan 5 Oktober 2026: tidak ada lagi teks bergaya tautan

Pemilik produk tidak ingin ada teks yang berperilaku seperti tautan saat
disentuh tetikus, yaitu tulisan biru yang bergaris bawah, dan minta semuanya
jadi tombol sejauh memungkinkan. Ini membatalkan aturan lama di `DESIGN.md`
bahwa tindakan pendamping memakai kelas `tautan`. Kelas `.tautan` sudah
dihapus dari `app.css`. Tidak ada perubahan server.

| Dulu | Sekarang |
| --- | --- |
| `tautan` | `tombol tombol-sekunder tombol-kecil` |
| `tautan text-red-700` | `tombol tombol-bahaya tombol-kecil` |

Tiga puluh pemakaian di sembilan belas berkas diganti sekaligus, ditambah dua
tautan bergaris bawah yang ditulis langsung: Atur data induk di pita kuning
beranda operator dan daftar kesalahan di `Guru/PratinjauImpor.vue`. Yang jadi
tombol bahaya adalah Hapus tahun ajaran, Hapus logo, Hapus mata pelajaran,
Ganti link pengawas, Hapus kelas, dan Hapus siswa.

Hal yang gampang rusak:

1. **Jangan membuat gaya tautan lagi,** termasuk `underline` atau
   `hover:underline` yang ditulis langsung. Tindakan apapun memakai kelas
   tombol. `<Link>` dan `<a>` tetap boleh dipakai untuk pindah halaman,
   asal kelasnya tombol.
2. **Satu pengecualian disengaja: judul kolom yang bisa diurutkan** di
   `Operator/PapanSetoran.vue`. Tidak berbingkai, hanya berlatar `slate-100`
   saat disentuh dan tulisannya ikut abu `.kepala-tabel`, karena kepala tabel
   berisi deretan kotak sulit dibaca. Tetap tanpa garis bawah.
3. **Kelas tambahan yang khusus untuk tautan sudah dibuang,** yaitu
   `text-sm`, `min-h-0`, dan `-mt-2`. Ukuran tombol datang dari
   `tombol-kecil` yang tinggi sentuhnya 44 piksel, sama dengan tautan dulu.
4. **Variabel `tautan` di `Superadmin/Jejak.vue`** adalah tautan halaman
   berikutnya dari paginasi Laravel dan memang sudah berupa tombol. Bukan
   sisa kelas yang terlewat.

## Perubahan 5 Oktober 2026: ujian dari rumah

Siswa yang sakit atau berhalangan boleh mengerjakan dari rumah, **tanpa
pengawas sama sekali**, keputusan pemilik produk. Ini sengaja melonggarkan
PRD 7.1 bahwa bukti hadir adalah centang pengawas, untuk siswa itu saja. Guru
yang mengawasi lewat video call dan susulan di sekolah saja sudah ditawarkan
dan tidak dipilih, begitu juga nilai yang ditahan sampai guru setuju. PRD 7.1,
7.4, 8, 9.3, 10.3, 11.4, dan 12 sudah diperbarui. Migrasinya
`2026_10_05_000200_tambah_dari_rumah_ke_peserta_ujian`.

**Alurnya direvisi sore hari yang sama.** Versi pertama menganggap orang tua
melapor ke operator sebelum ujian, dan pemilik produk membetulkan bahwa yang
pertama tahu kursi kosong adalah pengawas. Dua pilihan yang ditawarkan saat
revisi dan tidak dipilih: pengawas menekan Izinkan dari rumah sendiri, dan
waktu siswa dipotong (pilihan menit seperti siswa terlambat, atau sampai ruang
selesai).

Perumpamaan yang dipakai saat menjelaskan ke pemilik produk: surat izin yang
ditempel operator di buku absen. Siswanya tetap tercatat di ruang semula,
hanya di samping namanya tertulis Dari rumah.

Isinya:

1. **Pengawas melapor dengan menghapus centang** di daftar hadir, tanpa
   tombol baru.
2. **Operator melihat pita kuning** di beranda Pengawasan berisi jumlah siswa
   tidak hadir hari ini, prop `tidakHadir` di `Pengawas\SesiController::index`.
   Tombol Lihat membuka `/pengawas/hari-ini?tidak-hadir=1`, yang langsung
   tersaring lewat `hanyaTidakHadir`.
3. **Operator menekan Izinkan dari rumah** di `Komponen/BarisPeserta.vue`.
   Menumpang alamat izinkan masuk ulang dengan `dari_rumah: true`, sama
   seperti Tandai hadir, jadi alamat API tetap tujuh. Isinya `dari_rumah`,
   `hadir`, dan `sampai_jam_sesi` false.
4. **Paket sama dengan teman seruangnya dan waktunya selalu penuh** sejak ia
   mulai, walaupun izinnya datang di tengah ujian. Teman yang sudah keluar
   ruangan bisa mengirim jawaban lewat WA, dan itu diterima dengan sadar.
5. **Tanpa token.** Beranda siswa menyembunyikan kotak token dan mengirim
   token kosong.
6. **`peserta_ujian.jumlah_keluar`** melunasi janji PRD 12 yang belum dibuat,
   untuk semua siswa. `Siswa/Ujian.vue` mendengar `visibilitychange`, lalu
   `catatKeluar` di `ujian/mesin.js` menaikkan angkanya dan mengirimnya
   sebagai `keluar` bersama sinkron dan kumpulkan. Tampil di papan pantau,
   rekap nilai guru, dan kolom catatan `RekapNilaiExcel`.
7. **Nilainya sama,** hanya bertanda Dari rumah di rekap dan Excel.

Hal yang gampang rusak:

1. **Satu aturan tidak hadir, `KeadaanPeserta::tidakHadir`:** ruang sudah
   dibuka, siswa belum masuk, dan tidak dicentang. Dipakai baris papan pantau
   (`tidak_hadir`), pita operator, dua tombol menit siswa terlambat, dan
   penjaga izin dari rumah. `BarisPeserta.vue` membaca `orang.tidak_hadir`,
   jangan menghitung ulang aturan itu di layar.
2. **Izin hanya untuk siswa yang belum masuk di ruang yang sudah dibuka dan
   belum ditutup,** tercentang maupun tidak sejak 3 Desember 2026, lihat
   bagian Izinkan dari rumah untuk siswa yang tercentang di akhir berkas.
   Ditolak 422 di `Api\PengawasController::izinkanDariRumah` kalau tidak.
   Karena itu siswa dari rumah tidak pernah ada di daftar hadir yang belum
   dibuka, dan `Pengawas\SesiController::buka` maupun daftar hadir di
   `PapanPantau.vue` sengaja tidak mengenal `dari_rumah`.
3. **Membuka ulang jadwal yang ditutup mengosongkan `dari_rumah`** di
   `Operator\SesiUjianController::update`, bersebelahan dengan
   `sampai_jam_sesi`. Tanpa itu aturan butir 2 bobol, karena jadwal kembali
   `terjadwal` dengan siswa yang sudah diizinkan untuk tanggal lama.
4. **Hanya operator yang memberi izin,** lewat
   `WewenangPengawas::bolehIzinkanDariRumah`. Pengawas ruang dan pengawas
   dari link ditolak 403.
5. **Pita hanya menghitung ruang yang belum ditutup,** karena siswa di ruang
   yang ditutup tidak bisa ditolong lagi. Hitungannya dari
   `KeadaanPeserta::daftar` yang sudah dipanggil beranda, tanpa query baru.
6. **Token kosong hanya sah untuk `dari_rumah`,** di
   `PesertaUjianAktif::lewatTokenRuangan`. Ruangnya tetap wajib
   `berjalan`. Pemeriksaan perangkat kedua dan `periksaKeadaan` dipakai
   bersama, jangan dipisah jadi jalur kedua.
7. **Jumlah keluar selalu diambil yang terbesar** di
   `Api\UjianController::jumlahKeluar`, dan ikut tersimpan di `save` yang
   sudah ada, jadi kiriman jawaban tidak bertambah query. `mulai` membalas
   `jumlah_keluar`, dan `mesin.mulai` memakai angka terbesar dari server dan
   perangkat ini.
8. **Layar yang mati sendiri ikut terhitung keluar.** Karena itu tidak ada
   hukuman otomatis, sesuai PRD 12. Jangan dijadikan alasan menolak atau
   memotong nilai.

Yang sengaja tidak dibuat: pencatat siapa operator yang memberi izin, tombol
batal izin, penahan layar menyala, dan batas jumlah izin per siswa. Siswa yang
ternyata datang terlambat ke sekolah tetap bisa ditandai hadir dan masuk lewat
token seperti biasa.

Tesnya di `tests/Feature/Api/DariRumahTest.php`, `SesiUjianTest`, dan
`tests/js/mesin.test.js`.

## Perubahan 5 Oktober 2026: rumus dari Word dan papan Rumus

Guru matematika, fisika, dan kimia menyalin soal dari Word, dan kotak soal
yang berupa `textarea` biasa membuat pangkat hilang (x2, H2O) atau rumus
Insert Equation masuk sebagai `x^2` dan `∫_0^2▒〖x^2 dx〗`. Pemilik produk
memilih rumus dirapikan otomatis saat ditempel, ditambah tombol untuk menulis
rumus sendiri. Ini menggantikan aturan PRD 7.2 bahwa semua rumus ditempel
sebagai gambar. Tidak ada migrasi, soal tetap teks polos.

**Satu pintunya `resources/js/soal/tempel.js`,** diuji `tests/js/tempel.test.js`.
Saat guru menekan Ctrl+V, yang dibaca versi HTML papan klip, lalu ditulis ulang
memakai huruf pangkat Unicode (x², H₂O, ∫₀²). Pecahan bertumpuk sejak 19
November 2026, lihat bagian di akhir berkas. `@paste` dipasang sekali di `<form>` `TulisSoal.vue` dan di
daftar `Guru/PratinjauImpor.vue`. Jalur Excel lewat `App\Support\TeksRumus`
di `BacaTemplateSoal`, diuji `tests/Unit/TeksRumusTest.php` dan
`ImporSoalTest`.

**Tombol Rumus** di samping label Soal nomor membuka `Komponen/PapanRumus.vue`:
x² dan x₂ yang bekerja seperti tombol yang sama di Word (blok lalu tekan, atau
tekan lalu ketik), dan simbol √ π ° ± × ÷ ≤ ≥ ≠ ≈ ∞ ∠ ∫ ∑, huruf Yunani, serta
panah kimia. Terbuka atau tertutupnya diingat per perangkat lewat
`localStorage` kunci `papan-rumus`, mulai tertutup.

Contoh papan klip sungguhan dari Word dan Excel 16 ada di
`tests/js/contoh-tempel`, diambil lewat otomasi COM, bukan ditulis dari
ingatan. Kalau perlu contoh baru, ambil dengan cara yang sama. .NET membaca
`HTML Format` sebagai ANSI padahal isinya UTF-8, jadi balik dulu lewat
kode halaman 1252.

Hal yang gampang rusak:

1. **Nama tag dibaca dari `nodeName`, bukan `localName`.** Chrome menyimpan
   `m:f` utuh, happy-dom memisahkan awalannya jadi `f`, dan `m:sup` jadi
   tertukar dengan `<sup>` biasa. Hasil tes dan Chrome sudah dibandingkan
   dengan contoh yang sama dan sama persis.
2. **Gambar cadangan rumus Word dibuang dengan menghitung kedalaman,** di
   `buangCadangan`. Bloknya `<![if !msEquation]>` berisi bersyarat lain, jadi
   pola biasa berhenti di `<![endif]>` yang salah. Gambar `file:///` di luar
   blok itu, termasuk MathType, memunculkan peringatan kuning, karena tanpa
   itu kalimat soal tertempel bolong tanpa guru sadar.
3. **Tempel biasa tidak disentuh.** Terjemahan hanya jalan kalau HTML-nya
   berisi rumus, `<sup>`, `<sub>`, atau gambar lokal (`PERLU_DIBACA`). Kalau
   hasilnya sama dengan teks polosnya, tempel bawaan browser yang jalan.
4. **Peta huruf hanya blok pangkat dan indeks Unicode ditambah ¹²³.** Inter
   tidak memuat blok itu jadi hurufnya diambil dari huruf bawaan HP, dan huruf
   pangkat di luar blok seperti ᵃ belum tentu ada di Android lama. Kalau ada
   huruf tanpa versi kecil, ditulis utuh `x^(q+1)`, tidak dicampur.
5. **Peta hurufnya kembar di `rumus.js` dan `TeksRumus.php`,** dengan contoh
   tes yang sama. Kalau satu diubah, ubah yang lain.
6. **NFKC hanya per huruf rumus miring** (U+1D400 ke atas dan ℎ), karena ke
   seluruh teks ia juga meratakan ² jadi 2.
7. **Menyisipkan lewat `execCommand('insertText')`,** supaya Ctrl+Z guru tetap
   jalan dan `v-model` ikut berubah. `setRangeText` hanya cadangan.
8. **Tombol papan wajib `@mousedown.prevent`,** kalau tidak kursor lepas dari
   kotak soal dan papan ketik HP turun tiap simbol ditekan. Kotak tujuannya
   dikirim sebagai fungsi `kotakTujuan`, karena kotak pilihan yang terakhir
   dipilih bisa sudah dihapus.
9. **Papan klip yang hanya berisi gambar jadi gambar soal,** atau gambar
   cerita kalau kotak cerita yang dipilih. Kalau ada teksnya juga, teks yang
   menang, karena menyalin sel Excel ikut membawa gambar sel itu.
10. **`BacaTemplateSoal` tidak lagi memakai `setReadDataOnly(true)`.** Di mode
    itu PhpSpreadsheet membuang format sel. Sudah dibuktikan dengan membalik
    perbaikannya sebentar dan melihat tes impornya merah.
11. **`tests/js/persiapan.js` memakai `??=` untuk `document`,** supaya tiruan
    kuki tidak menimpa dokumen happy-dom di `tempel.test.js`.

Mode pangkat lewat kurung sejak 19 November 2026, lihat bagian rumus lebih
lengkap di akhir berkas, jadi catatan composition di bawah sudah tidak berlaku.
Belum dicoba di HP sungguhan: huruf yang disusun papan ketik HP
(composition) tidak lewat `insertText`, jadi mode pangkat di HP mungkin hanya
mengubah angka dan tanda. Simbol papan dan huruf pangkat juga belum dilihat di
Android lama. Kalau ada yang jadi kotak kosong, buang dari `SIMBOL` atau peta
hurufnya.

## Perubahan 9 Oktober 2026: layar pengawas ringkas dan daftar hadir

Pemilik produk minta layar pengawas sederhana, setiap tombolnya bisa dipakai,
dan tanpa kalimat panjang. Di hari yang sama papan pantau satu ruang
dirancang ulang untuk HP 360 piksel, karena siswa pertama baru muncul sekitar
570 piksel dari atas: token mono terpotong, Cetak daftar hadir menebalkan
bilah atas yang menempel, pil penyaring terlipat empat baris, dan tombol Bantu
di samping nama menghimpit nama jadi dua baris. Pemilik produk memilih
rancangan ulang itu sebagai dasar saat kedua pekerjaan digabung. Aturan
wewenang tidak berubah. PRD 11.4 sudah diperbarui. Tidak ada migrasi.

**Sejak 8 Desember 2026 kotak Keadaan siswa diganti pil penyaring dan daftar
siswa jadi kisi kartu,** lihat bagian papan pantau mengikuti contoh desain di
akhir berkas. Paragraf berikut sejarahnya.

**Papan pantau berupa empat bagian berjudul** sejak sore hari yang sama,
pilihan pemilik produk dari dua pratinjau karena susunan sebelumnya dinilai
sangat berantakan dan sulit dibedakan antarbagian. Dari atas: **Token**
(judul dengan tombol Perbesar ke layar penuh, kartu berisi token, ruang, dan
jam), **Keadaan siswa** (empat kotak angka yang sekaligus penyaring, dalam
satu kartu supaya terbaca satu kelompok, 2×2 di HP, sejajar mulai `md`, satu
kolom mulai `xl`), **Daftar siswa** beserta jumlahnya, lalu **Akhiri ujian**
berisi Cetak daftar hadir dan Tutup sesi. Mulai 1280 piksel dua bagian
pertama menempel di kolom kiri, dan dua bagian terakhir di kolom kanan, jadi
Tutup sesi selalu di bawah daftar, jauh dari tombol penyaring. **Sejak 20
November 2026 bagian Token dilebur ke kartu sesi di paling atas,** lihat
bagian rancang ulang papan pantau di akhir berkas.

**Baris Terputus dan Tidak hadir langsung bertombol, baris lain lewat lembar
Bantu.** Dulu tiap siswa yang mengerjakan membawa tiga tombol, jadi ruang 30
siswa berisi 90 tombol. Hal yang gampang rusak di `Komponen/BarisPeserta.vue`:

1. **Tombol dibaca dari keadaan tiap penyegaran,** lewat `tindakanLangsung`
   dan `adaLembar`, bukan disalin sekali. Siswa yang tersambung lagi kembali
   tenang. Baris tanpa tombol langsung seluruhnya satu tombol yang membuka
   lembar Bantu. Jangan menaruh tombol kecil di samping nama lagi.
   **Semua baris satu kerangka:** nama dan lencana, username, lalu jawaban
   dan sisa menit sebaris dengan batang kemajuan, lalu peringatan satu per
   baris, lalu baris tombol yang selalu paling bawah. **Tombol pembuka lembar
   selalu bernama Bantu** dan duduk di ujung kanan, bukan ikon "···" atau
   Tindakan lain.
   **Tiap siswa satu kartu terpisah** berjarak `space-y-2`, permintaan pemilik
   produk di hari yang sama, karena baris yang hanya dipisah garis tipis
   terbaca satu blok. Jadi daftar siswa di layar pengawas tidak memakai
   `.daftar`, termasuk daftar hadir bercentang sebelum sesi dibuka.
   **Warna kartu mengikuti lencana keadaan** lewat `WARNA_KARTU`, pilihan
   pemilik produk dari contoh yang ditempel di browser, supaya keadaan seisi
   ruang terbaca dari warna kartu saja: Terputus merah muda, Belum masuk
   kuning muda, Mengerjakan hijau muda, Selesai biru muda, Tidak hadir abu
   muda. Satu tingkat lebih pucat dari lencana (`-50` dan bingkai `-200`)
   supaya lencananya tetap terlihat. Selesai memakai biru umum, bukan
   `merek`, karena lencananya juga biru umum. **Jangan menambah garis kiri
   atau bingkai warna sekolah,** keduanya sudah dicoba di hari yang sama dan
   ditolak. Daftar hadir bercentang sebelum sesi dibuka tetap netral, karena
   semua siswanya belum masuk.
   **Jangan memakai `.meta` di baris siswa,** karena titik pemisahnya pindah
   ke awal baris begitu keterangannya terlipat di HP.
2. **Tombol yang ditolak server atau tidak berguna tidak digambar.** Izinkan
   masuk ulang dan Tandai hadir tidak ada di sesi yang ditutup, karena siswa
   tidak bisa masuk ke sesi yang tidak `berjalan`. Kumpulkan mengikuti
   `bolehMengumpulkan`. Buka kembali milik pengawas membaca kunci
   `pengawas_boleh_buka_kembali` dari `KeadaanPeserta`, yang dihitung
   `WewenangPengawas::pengawasBolehBukaKembali`, method yang sama dengan yang
   dipakai `bolehBukaKembali`. Jangan menulis ulang aturan itu di layar.
3. **Angka 38 dari 40 tetap ada di konfirmasi Kumpulkan,** karena pengawas
   wajib mencocokkannya dengan siswanya dulu.
4. **Lembar Bantu memakai `KartuPopup` dengan prop `lembar`,** yang menempel
   di bawah layar HP dan kembali ke tengah mulai 640 piksel. Tombolnya
   menutup lembar dulu sebelum `tanya`, supaya tidak ada dua kartu bertumpuk.
5. **Dibatalkan 8 Desember 2026:** kartu siswa selalu bersusun di dalam kisi
   `.kisi-siswa`, dan `KepalaDaftarPeserta.vue` sudah dihapus. Kalimat
   berikut sejarahnya. **Susunan baris diukur dari lebar barisnya lewat `@container`, bukan
   lebar layar,** karena papan pantau menaruh daftar di kolom kanan sedangkan
   Cari peserta dan Semua siswa hari ini selebar halaman. Mulai baris 832
   piksel (`@min-[52rem]`) keempat bagiannya berjajar seperti tabel dengan
   kolom `minmax(0,1fr)_9rem_11rem_18rem`, sehingga Izinkan masuk ulang dan
   Bantu muat sebaris. Angka itu dipilih supaya laptop 1366 dengan menu
   samping tetap mendapat tabel, dan karena itu Semua siswa hari ini dan Cari
   peserta selebar `max-w-5xl`. Di `max-w-4xl` daftarnya hanya 816 piksel dan
   jatuh ke susunan HP. Chrome lama tanpa container query tetap mendapat
   susunan HP.
   **Judul kolom lewat `Komponen/KepalaDaftarPeserta.vue`,** tulisan tanpa
   latar di `li` pertama daftar yang wajib `@container`, berbingkai
   transparan 2 piksel menyamai bingkai kartu. Templat kolomnya kembar dengan
   `BarisPeserta`, jadi kalau satu diubah ubah yang lain.
6. **Buka kembali tidak punya pilihan menit** sejak sore hari yang sama,
   lihat bagian Buka kembali 9 Oktober di bawah. Pil 5, 10, 15, dan 30
   beserta `batasTambahanMenit` sudah dibuang.
7. **`diam_menit` hanya terisi untuk siswa yang terputus,** dibaca dari kabar
   terakhir yang sama dengan penentu keadaan terputus di `KeadaanPeserta`.

Hal yang gampang rusak di `Pages/Pengawas/PapanPantau.vue`:

1. **Token memakai Inter `tabular-nums`, bukan `font-mono`.** Mono
   `text-6xl` selebar 330 piksel, dan angka terakhirnya terpotong di HP.
2. **Urutan DOM sama dengan urutan di HP:** kartu sesi di atas, lalu kolom
   kiri berisi Keadaan siswa, kolom kanan berisi Daftar siswa dan Akhiri ujian. Di bawah
   `xl` keduanya menumpuk. Trik `contents` dan `order` yang dulu menaruh
   Tutup sesi di bawah sudah tidak dipakai.
3. **Kembali lewat celah `aksi` hanya untuk yang bukan pengawas,** karena
   PRD 11.4 menyebut pengawas dari link satu halaman, dan celah itu menebalkan
   bilah atas yang menempel di HP pengawas.

**`HariIni.vue` tetap memakai tombol penyaring berangka**
`Komponen/SaringKeadaan.vue` (berbentuk pil sejak 8 Desember 2026 dan ikut
dipakai papan pantau), pola yang dulu juga dipakai Setoran soal sampai
diganti kotak pilihan 13 Oktober 2026. Keempatnya selalu tampil walaupun nol supaya letaknya tidak melompat,
dan angkanya dihitung **sebelum** saringan keadaan, kalau tidak memilih
Terputus membuat angka tombol lain jadi nol. Pilihan ruang di halaman itu
jadi kotak pilihan di samping kotak cari, karena dua kelompok pil bertumpuk
terbaca satu kelompok.

**Cetak daftar hadir** atas permintaan pemilik produk di hari yang sama.
Sejak 22 November 2026 operator mencetaknya sebelum ujian, sekaligus per hari
atau per ruang, lihat bagian di akhir berkas:

1. **Mapel, hari, pukul, ruang, dan nomor sesi ditulis sekali di atas tabel,**
   bukan kolom, pilihan pemilik produk dari tiga pratinjau. Ruang gabungan
   dua mapel dicetak satu lembar per mapel sejak 18 November 2026, lihat
   bagian daftar hadir per mapel di akhir berkas.
2. **Nomor sesi dihitung sendiri** di `Pengawas\SesiController::nomorSesi`,
   yaitu urutan jam mulai hari itu di tahun ajaran yang sama. Semua ruang yang
   mulai 07:30 jadi Sesi 1, yang mulai 10:00 jadi Sesi 2. Tidak ada kolom
   nomor sesi di database.
3. **Keterangan di bawah tabel** berisi tiga jumlah: seharusnya hadir, tidak
   hadir, dan hadir, dalam satuan orang. Sebelum sesi dibuka dua yang terakhir
   berupa garis kosong. Siswa Dari rumah terhitung tidak hadir di ruang.
4. **Satu lembar A4 sampai 40 siswa.** Tinggi baris `tinggiBaris` dihitung
   controller dari `RUANG_BARIS_MM` dibagi jumlah siswa, dibatasi 5 sampai 9
   mm, lalu dipasang sebagai `--tinggi-baris`. Angka 200 mm ditakar dengan
   mencetak ke PDF lewat Chrome tanpa layar untuk 20, 30, 36, 38, 39, dan 40
   siswa. **Jarak baris dan jarak sel tabel sengaja rapat** (`line-height`
   1,2 dan padding 0,2 mm). Tanpa itu tulisan memaksa baris 5,6 mm dan ruang
   38 siswa melempar blok tanda tangan pengawas sendirian ke lembar kedua.
   Kalau kop, blok keterangan, atau ukuran huruf diubah, takar ulang.
5. Lebih dari 40 siswa lanjut ke lembar kedua dengan kepala tabel terulang,
   dan blok keterangan tidak terbelah.
6. **Seluruh lembar memakai Arial,** termasuk kolom Username, dan kepala
   kolom berwarna biru muda `#dbeafe` dengan tulisan rata tengah, ketiganya
   pilihan pemilik produk di hari yang sama. Dulu hurufnya huruf bawaan komputer yang mencetak (Segoe UI di
   Windows), jadi hasilnya bisa berbeda tiap komputer. Takaran A4 di butir 4
   diulang dengan Arial dan 41 siswa pun masih selembar. Jangan diganti Inter
   tanpa bertanya, karena halaman ini berdiri sendiri tanpa berkas huruf
   aplikasi.

Tesnya di `tests/Feature/Api/PengawasTest.php` dan
`tests/Feature/Pengawas/DaftarHadirTest.php`.

## Perubahan 9 Oktober 2026: Buka kembali memberi lagi sisa waktu

Pemilik produk bertanya cara kerja Buka kembali, lalu memutuskan tombol itu
sama dengan reset login tanpa pilihan menit. **Siswa mendapat lagi sisa
waktunya saat HP-nya terakhir mengirim, dihitung dari jam tombol ditekan.**
HP Budi mati 08.50, waktunya habis 09.00, dibuka 09.05, Budi lanjut sampai
09.15. Pilihan yang ditawarkan dan tidak dipilih: tidak bisa dibuka kalau
waktunya habis, dan pengawas tetap memilih menit dari jam sekarang. PRD 7.6, 10,
dan 16 sudah diperbarui. Migrasinya
`2026_10_09_000100_longgarkan_tambahan_menit_buka_kembali`.

Dua bug lama ikut tertutup. Menit pilihan pengawas dulu ditambahkan ke jam
habis yang lama, jadi siswa yang dibuka lima menit sesudah waktunya habis
kehilangan lima menit, dan yang dibuka lebih lama dari tambahannya tidak bisa
masuk sama sekali. Tombol ini juga dipakai menambah waktu siswa yang masih
mengerjakan, dan karena `token_sesi` dikosongkan HP-nya menerima
`token_salah`, yang bukan `KODE_BERHENTI`, jadi layar terus menulis sedang
dikirim tanpa jamnya bertambah.

Hal yang gampang rusak:

1. **Satu aturan di `KeadaanPeserta::menitBukaKembali`,** dipakai papan pantau
   lewat kunci `menit_buka_kembali` dan `Api\PengawasController::bukaKembali`.
   `null` berarti tidak bisa dibuka, yaitu siswa yang belum masuk atau yang
   HP-nya masih mengirim. `BarisPeserta.vue` membaca kunci itu, jangan
   menghitung ulang di layar. Wewenang siapa yang boleh tetap di
   `WewenangPengawas` dan tidak berubah. Sejak 30 November 2026 waktu yang
   tetap dipakai HP tanpa sinyal dipotong saat siswa masuk lagi, lihat bagian
   pemeriksaan kecurangan siswa di akhir berkas.
2. **`terakhir_sinkron` dipindah ke jam tombol ditekan** saat dibuka. Tanpa
   itu membuka sekali lagi sebelum siswanya sempat masuk menghitung ulang dari
   jam HP-nya mati, dan menitnya bertambah tiap tombol ditekan. Akibatnya baris
   itu tertulis Mengerjakan sampai dua menit sesudah dibuka, lalu Terputus kalau
   siswanya belum masuk.
3. **Paling sedikit satu menit,** karena kiriman terakhir bisa jatuh di
   kelonggaran sesudah waktu habis, dan kolomnya CHECK minimal 1.
4. **CHECK `buka_kembali.tambahan_menit` sekarang 1 sampai 480,** sama dengan
   batas `durasi_menit`. Salah tekan Kumpulkan di awal ujian panjang bisa
   punya sisa lebih dari 120 menit, dan dulu simpanannya ditolak database.
   Sudah dibuktikan dengan menjalankan tesnya tanpa migrasi itu.

Buka kembali sesudah ruang ditutup sempat tercatat belum dikerjakan, karena
pintu masuk siswa hanya untuk ruang `berjalan` dan siswanya tertahan
Mengerjakan. Sudah diputuskan di hari yang sama: operator membuka lagi
ruangnya dulu, lihat bagian berikutnya.

Tesnya di `tests/Feature/Api/PengawasTest.php`.

## Perubahan 9 Oktober 2026: hak operator membuka dan menutup ruang

Pemilik produk minta operator diberi hak khusus atas buka dan tutup ruang.
Ditawari tiga bentuk dan memilih ketiganya, lalu membetulkan yang ketiga:
pengawas **tetap** bisa membuka dan menutup ruangnya seperti biasa ("bisa
operator bisa juga pengawas"). Yang bertambah hanya dua hak operator. PRD 7.4,
7.6.1, dan 11.4 sudah diperbarui. Tidak ada migrasi dan tidak ada alamat baru.

1. **Buka sesi langsung dari kartu ruang di beranda Pengawasan,** tanpa daftar
   hadir, misalnya pengawasnya belum datang. Semua siswa dianggap hadir. Yang
   diterima dengan sadar: ruang itu kehilangan bukti hadir PRD 7.1. Tombol
   Daftar hadir di sebelahnya tetap menuju papan pantau. Kartu ruang yang
   berjalan sekarang menyebut tokennya, karena operator yang membuka dari
   kantor perlu menyampaikannya ke ruang.
2. **Buka lagi ruang yang sudah ditutup,** di kartu Sesi sudah ditutup pada
   papan pantau. Untuk siswa yang HP-nya mati dan baru datang sesudah ruangnya
   ditutup: operator menekan Buka lagi, lalu Buka kembali di baris siswanya.

Hal yang gampang rusak:

1. **Daftar hadir hanya diisi saat ruangnya masih `terjadwal`,** di
   `Pengawas\SesiController::buka`. Membuka lagi ruang yang `ditutup` memakai
   daftar lama, kalau tidak siswa yang tidak datang ikut tercentang dan bisa
   masuk dari rumah lewat token baru. `token_dibuka_pada` diisi ulang tiap kali
   dibuka. Membuka ulang jadwal yang ditutup lewat formulir jadwal tetap jalan
   seperti dulu, karena jadwalnya kembali `terjadwal` dan itu jadwal baru.
2. **Ruang yang ditutup hanya bisa dibuka lagi lewat
   `WewenangPengawas::bolehBukaLagi`.** Dulu `buka` tidak memeriksa status,
   jadi guru pengawas bisa membuka lagi ruang yang ditutup lewat kiriman
   langsung, padahal PRD 7.6 menyebut ruang yang ditutup urusan operator.
3. **Menekan Buka sesi di ruang yang sudah dibuka membalas `pesan` kuning,**
   bukan hijau. Pengawas yang masih mencentang saat operator membuka dari
   kantor wajib tahu centangnya tidak dipakai, karena sesudah dibuka tidak ada
   jalan menghapus hadir.
4. **Ruang yang dibuka sesudah jamnya selesai dipegang pengawas sejam sejak
   dibuka,** lewat `WewenangPengawas::akhirTugas` yang membaca
   `token_dibuka_pada` kalau lebih akhir dari `jadwal_selesai`
   (`TUGAS_SESUDAH_DIBUKA_LAGI_MENIT`). Pintu link pengawas, papan pantau,
   kartu Link pengawas di rinci jadwal, dan `TutupSesi::sudahLewat` semuanya
   membaca dari sana. Ditemukan pemilik produk di hari yang sama: link
   pengawas baru untuk ruang yang dibuka lagi langsung ditolak sebagai sudah
   selesai, dan penutup tiap jam akan langsung menutup lagi ruangnya sebelum
   siswanya sempat dibuka kembali. Ruang yang dibuka sebelum jam selesainya
   tidak berubah. Helper `sesiBerakhir` di `TutupSesiLewatTest` ikut mengisi
   `token_dibuka_pada`, karena `MembuatSesiUjian` mengisinya lima menit lalu.
5. **Status dan token di `PapanPantau.vue` ikut penyegaran berkala** dari
   `hasil.isi.sesi`, dan ikut props lewat `watch` sesudah tombol di halaman itu
   ditekan. Dulu dibaca dari props sekali, jadi pengawas yang halamannya
   terbuka saat operator membuka dari kantor melihat token tanpa tombol Tutup
   sesi sampai memuat ulang.
6. **Prop `bisaBukaLagi` tidak membaca status sesi,** hanya perannya, karena
   ruangnya bisa ditutup orang lain selagi halaman operator terbuka.
7. **Pengawas dari link yang menekan Tutup sesi diantar ke halaman linknya,**
   yang menulis Sesi ini sudah selesai, di `SesiController::tutup`. Dulu ia
   dikembalikan ke papan pantau yang sudah tertutup untuknya dan jatuh ke
   halaman 403. Kalau operator membuka lagi ruangnya, link yang sama
   membawanya kembali. `tutupSesi` di `PapanPantau.vue` sengaja tanpa
   `onSuccess: segarkan`, karena penyegaran itu masih jalan sesudah halamannya
   berganti dan melempar 403 ke konsol.

Sesudah jam selesai ruang, Buka lagi hanya menolong siswa yang sudah pernah
mulai, karena `PesertaUjianAktif` tetap menahan yang belum mulai. Untuk mereka
tetap jadwal susulan. Sesudah dibuka lagi, ruangnya tidak lagi ditutup, jadi
guru pengawasnya kembali bisa menekan Buka kembali sesuai aturan biasa.

Tesnya di `tests/Feature/Pengawas/BukaSesiTest.php`,
`tests/Feature/TutupSesiLewatTest.php`, dan `LinkPengawasTest`.

## Perubahan 9 Oktober 2026: audit keamanan kedua

Pemilik produk minta seluruh aplikasi diperiksa lagi sesudah perubahan hak
operator. Pemeriksaannya membaca semua alamat, middleware, controller, mesin
ujian di HP, dan service worker. Yang ditemukan dan diperbaiki dicatat di
bawah per temuan. PRD bagian 12 ikut diperbarui.

**1. Segel paket tembus lewat layar Hasil.** Daftar Hasil guru menampilkan
semua paket terkunci, termasuk yang belum diujikan, dengan tombol Rekap nilai.
Tab Analisis butir di sana menampilkan semua soal, pilihan, dan jawaban
benarnya, tanpa tercatat. Koreksi esai menampilkan teks soal esai, dan
Perbaiki kunci bisa mengubah kunci paket yang sudah diperiksa operator. Hal
yang gampang rusak:

1. **Semua alamat `/guru/hasil/{paket}/...` lewat `tolakKalauTersegel`** di
   `Guru/HasilController`, sesudah `pastikanBolehAtasPaket`. Percobaannya
   tercatat `lihat_paket_terkunci` seperti di layar paket. Alamat baru di
   layar Hasil wajib ikut memanggilnya.
2. **Daftar Hasil membawa `tersegel`** dari `SegelPaket::tersegelBanyak`, satu
   query untuk semua paket. `Guru/Hasil.vue` menulis Disegel sampai ujian
   dimulai dan tidak menggambar Rekap nilai maupun Rilis nilai.

Tesnya di `tests/Feature/PaketTerkunciTest.php`.

**2. Siswa yang dibuka kembali di ruang tertutup tertahan tanpa nilai.**
Tombol Buka kembali milik operator ada di Cari peserta dan Semua siswa hari
ini, yang tidak punya tombol Buka lagi. Siswanya tidak bisa masuk karena
ruangnya tertutup, dan penutup tiap jam hanya melihat ruang berjalan. Pemilik
produk memilih **Buka kembali di ruang yang sudah ditutup ikut membuka lagi
ruangnya**, dari dua pilihan, yang lain tetap dua tombol dengan pengingat.
Hal yang gampang rusak:

1. **Satu pintu membuka ruang, `App\Support\BukaRuang::buka`,** dipakai Buka
   sesi, Buka lagi, dan Buka kembali. Sesinya dibaca ulang dengan
   `lockForUpdate`, jadi operator dari kantor dan pengawas di ruang yang
   menekan bersamaan tidak lagi menerbitkan dua token. Daftar hadir hanya
   diisi kalau ruangnya `terjadwal`. Jangan menulis lagi pembuka ruang di
   controller.
2. **`Api\PengawasController::bukaKembali` membalas `token`** kalau ruangnya
   ikut dibuka, dan `BarisPeserta.vue` menulisnya di baris siswa itu dengan
   warna sekolah, bukan di `catatan` yang merah. Alamat API tetap tujuh.
   Wewenangnya tidak berubah: untuk ruang yang ditutup hanya operator yang
   sampai ke sana, lewat `WewenangPengawas::pengawasBolehBukaKembali`.
3. **`TutupSesi::kumpulkanTertahanDiRuangTertutup`** dipanggil
   `ujian:tutup-sesi-lewat` tiap jam, sesudah menutup sesi yang lewat. Ia
   menutup celah lama: siswa yang masih punya waktu saat ruangnya ditutup
   dibiarkan lanjut, dan kalau tidak pernah kembali dulu tertahan selamanya.
   Aturan siapa yang dikumpulkan satu dengan `TutupSesi::tutup`, lewat
   `kumpulkanYangLewat`.
4. **Tutup sesi menolak ruang `terjadwal`.** Tombolnya hanya ada di ruang
   berjalan, tapi kiriman langsung dulu menutup ruang tanpa daftar hadir,
   lalu Buka lagi membuat semua siswanya tidak hadir. Ruang yang sudah
   ditutup tetap boleh ditutup ulang, karena itu tidak merusak apapun.

Tesnya di `tests/Feature/Api/PengawasTest.php`,
`tests/Feature/TutupSesiLewatTest.php`, dan `BukaSesiTest`.

**3. Mengganti kata sandi tidak mengeluarkan perangkat lain.** Guru masuk
dengan ingat saya yang berlaku lama, jadi orang yang sempat masuk memakai kata
sandi dari tabel akun guru tetap bisa masuk walaupun guru sudah mengganti kata
sandinya atau operator menekan Kata sandi baru. Hal yang gampang rusak:

1. **`AuthenticateSession` bawaan Laravel dipasang di kelompok web** lewat
   `bootstrap/app.php`. Ia menyimpan sidik kata sandi di sesi dan cookie ingat
   saya, lalu mengeluarkan yang tidak cocok lagi. Berlaku untuk semua peran
   dan semua pintu ganti kata sandi tanpa kode di tiap controller. Siswa yang
   kata sandinya diganti operator di tengah ujian ikut keluar, jawabannya aman
   di perangkat, dan ia masuk lagi dengan kata sandi baru. Sejak 22 November
   2026 lewat turunannya `App\Http\Middleware\AuthenticateSession`, lihat
   bagian sisa akun yang terhapus di akhir berkas.
2. **`Guru\AkunController::kataSandi` memanggil `Auth::login` dengan remember
   sesudah menyimpan,** supaya cookie ingat saya di HP itu ikut baru. Tanpa
   itu HP yang mengganti ikut keluar begitu sesinya habis.
3. **`be` di `tests/TestCase.php` membuang `password_hash_web` dari sesi
   tes.** Sesi tes dipakai bersama sepanjang satu tes, jadi akun kedua yang
   dipasang lewat `actingAs` dikira memakai kata sandi lama. Di aplikasi
   sungguhan berganti akun selalu lewat masuk, keluar, atau link pengawas, dan
   ketiganya memperbarui sidiknya di akhir permintaan. Satu pengecualian
   ditemukan 22 November 2026: akun yang dihapus selagi masuk, lihat akhir
   berkas.
4. Mengubah biaya bcrypt di `.env` membuat sidik setiap akun berganti saat ia
   masuk berikutnya, jadi perangkat lain akun itu keluar sekali. Itu wajar.

Tesnya di `tests/Feature/SesiSesudahGantiKataSandiTest.php`.

**4. Nomor pilihan membocorkan urutan tulisan guru.** Nomor baris pilihan ikut
terkirim ke HP siswa, dan dulu berurutan sesuai urutan guru menulisnya. Siswa
yang membuka alat pengembang bisa mengurutkannya lalu tahu mana pilihan A asli,
jadi kunci ketahuan kalau guru terbiasa menaruh jawaban benar di A karena tahu
pilihan selalu diacak. Ini melanggar aturan 1 tentang penanda tersembunyi. Hal
yang gampang rusak:

1. **`PenulisSoal::tulisPilihan` menyimpan pilihan dalam urutan acak** lewat
   `Random\Randomizer`. Huruf A sampai E tetap dari kolom `urutan`. Jangan
   pernah mengurutkan pilihan lewat nomor baris, termasuk lewat relasi
   `pilihan` tanpa `orderBy('urutan')` atau `sortBy('urutan')`, karena relasi
   itu tidak berurutan.
2. **Migrasi `2026_10_09_000200_acak_nomor_pilihan_soal` menyusul pilihan
   lama,** hanya untuk soal yang belum diunduh siswa manapun. HP yang sudah
   memegang paket mengirim jawaban dengan nomor lama, dan server membuang
   nomor yang tidak dikenal sebagai pilihan palsu. Jalankan di luar jam ujian.
   Turunnya sengaja kosong.
3. **Tesnya menghitung dua puluh soal** karena pengacakannya sungguhan.
   Peluang lebih dari lima yang kebetulan tetap berurutan jauh di bawah satu
   per sejuta.

Tesnya di `tests/Feature/Guru/NomorPilihanTest.php`.

**5. Soal dan jawaban siswa sebelumnya terbuka di PC lab yang sama.** Beranda
siswa menampilkan kartu Ada ujian yang belum selesai di perangkat ini untuk isi
perangkat yang tidak ada di daftar ujian siswa yang masuk, yang di PC bersama
justru milik siswa sebelumnya. Halaman pengerjaan memuatnya tanpa memeriksa
pemilik, dan memuat ulang sengaja tidak menghubungi server. Isinya tertinggal
setiap kali ujian berakhir bukan lewat tombol Kumpulkan siswa: Kumpulkan
sekarang oleh pengawas, PC mati lalu pindah perangkat, atau waktu habis saat
jaringan mati. Hal yang gampang rusak:

1. **Isi perangkat mencatat pemiliknya.** `mulai` membalas `siswa_id` dan
   tersimpan bersama paket. Beranda dan halaman pengerjaan menerima prop
   `siswaId`, dan `muatDariPerangkat(siswaId)` serta beranda memanggil
   `bersihkan` kalau pemiliknya lain atau belum tercatat, sama dengan aturan
   yang sudah ada di `mulai`. Pemanggil `muatDariPerangkat` wajib menyebut
   nomor siswanya.
2. **`buangSoal` di `ujian/penyimpanan.js`** mengosongkan lemari `soal`,
   daftar soal di catatan sesi (soalnya tersimpan dua kali), dan jawaban yang
   sudah terkirim. Jawaban yang belum terkirim dan nomor pesertanya tetap
   ada, aturan 7, supaya `mulai` sesudah Buka kembali masih menggabungkannya.
3. **Dipanggil di dua tempat:** ketiga kode berhenti lewat `berhenti` di
   `mesin.js`, karena ketiganya hanya bisa dilanjutkan lewat `mulai` yang
   memuat ulang paket, dan halaman masuk lewat `buangSoalKalauLewat` kalau
   waktu ujian yang tersimpan sudah lewat. Yang kedua untuk PC yang mati di
   tengah ujian dan tidak pernah menerima kode berhenti.
4. **Lanjutkan di beranda hanya kalau soalnya masih ada.** Kalau sudah
   dibuang, `muatDariPerangkat` mengembalikan false dan siswanya memakai token
   lagi lewat pengawas.
5. Prop `siswaId` ikut tersimpan di halaman pengerjaan yang disimpan service
   worker. Siswa lain yang membuka halaman itu saat jaringan mati menerima
   salinan milik pembuka terakhir. Diterima, karena masuk sendiri sudah butuh
   jaringan. Data lama tanpa `siswa_id` dianggap milik orang lain, jadi
   pasang di luar jam ujian.

Tesnya di `tests/js/mesin.test.js` bagian perangkat yang dipakai bergantian,
`MulaiUjianTest`, dan `BerandaSiswaTest`.

**6. Perbaikan kecil.**

1. **Papan pantau tidak mengirim NISN.** `KeadaanPeserta::daftar` hanya
   menyertakan `nomor_induk` kalau diminta `denganNisn`, dan yang memintanya
   hanya `SesiController::hariIni` untuk kotak cari Semua siswa hari ini. HP
   pengawas dari link bisa milik orang luar sekolah.
2. **Beranda pengawas dari link tidak menampilkan ruang yang ditutup,** karena
   papan pantaunya sudah tertutup untuknya. Guru dan operator tidak berubah.
3. **Keluarkan soal memastikan soalnya milik paket itu,** 404 kalau bukan.
   Dulu soal yatim sekolah lain bisa terhapus lewat paket draf sendiri.
4. **`IsolasiSekolahTest` hanya menerima 403 dan 404.** Dulu pengalihan
   dengan kesalahan isian ikut dianggap ditolak, jadi controller baru yang
   memeriksa isian sebelum memeriksa sekolah lolos dari jaring. Saat
   diperketat semua alamat sudah lulus, artinya semuanya memeriksa sekolah di
   baris pertama. Pertahankan begitu.

Tesnya di `PengawasTest`, `HariIniTest`, `LinkPengawasTest`, `SoalYatimTest`,
dan `IsolasiSekolahTest`.

**Catatan desain yang tidak diubah, perlu keputusan pemilik produk:**
superadmin bisa membuat akun operator dan mengganti kata sandi operator di
sekolah manapun lewat `Superadmin\SekolahController`, lalu masuk sebagai
operator. Itu jalan tidak langsung ke soal dan nilai, walaupun tercatat di
Jejak. Aturan "superadmin tidak punya jalan apapun ke soal, jawaban, atau
nilai" hanya berlaku di tingkat alamat. Jangan dipersempit tanpa bertanya,
karena operator yang lupa kata sandi tidak punya penolong lain.

## Perubahan 9 Oktober 2026: tombol lebih bulat dan kotak pilihan

Pemilik produk minta semua tombol sedikit lebih bulat dan dropdown lebih bagus
dan halus. Ditanyakan dulu: sudutnya dipilih 8 piksel dari tiga pilihan, dan
yang dimaksud dropdown adalah kotak pilihan `<select>`, bukan bagian yang
dilipat seperti Nomor soal di HP. Tidak ada perubahan server.

**Tombol 8 piksel lewat token `--radius-tombol`** di `@theme`, kelasnya
`rounded-tombol`. Dipakai `.tombol`, `.pilihan-tindakan`, tombol ikon yang
ditulis langsung (tombol tiga garis, ganti bulan di kalender, gembok dan hapus
pilihan di tulis soal, tombol ikon di daftar soal), kotak angka penyaring papan
pantau, butir menu bilah samping beserta pilnya, dan tombol Cetak di tiga
halaman Blade. Kelas `tombol-pil` dihapus karena sudutnya sudah sama.

Hal yang gampang rusak:

1. **Jangan menaikkan sudut tombol lewat `--radius-xl`.** Token itu juga milik
   kotak isian, pita kuning, dan pilihan jawaban siswa.
2. **Yang sengaja tetap 6 piksel:** kotak isian, baris pilihan jawaban dan papan
   nomor di layar ujian siswa (layar itu dijaga tenang, dan
   `PratinjauSiswa.vue` menirunya), papan nomor soal guru karena ubin 28 piksel
   jadi terlalu bulat, lencana, dan pil keadaan. Tombol `.tombol` di layar
   siswa tetap ikut 8 piksel.

**Kotak pilihan satu aturan `select.isian` di `app.css`.** Semua `<select>`
sudah memakai `.isian`, jadi halaman tidak disentuh. Panah chevron SVG ditulis
sekali di variabel `--panah-pilihan`, dipakai sebagai latar kotak dan sebagai
`::picker-icon`. Chrome 135 ke atas memakai `appearance: base-select`: daftarnya
kartu putih berbayangan yang memudar turun 200 ms `--ease-laci`, panah berputar
saat terbuka, pilihan setinggi 44 piksel berlatar `merek-50` saat disentuh atau
disorot papan ketik, dan centang di kanan. Sejak 10 Oktober 2026 centangnya
garis SVG tebal lewat `mask` berwarna `merek-700`, atas permintaan pemilik
produk yang menilai centang bawaan berupa huruf tipis kurang tegas. Hal yang
gampang rusak:

1. **Semua aturan `base-select` wajib di dalam `@supports (appearance:
   base-select)`.** Chrome lama di HP siswa tetap memakai daftar bawaannya dan
   hanya mendapat panah baru. Layar masuk siswa memakai kotak pilihan sekolah.
2. **Tulis `select.isian:open::picker(select)`, bukan
   `::picker(select):popover-open`.** Lightning CSS di build Tailwind membuang
   bentuk kedua beserta `@starting-style`-nya tanpa pesan apapun, jadi daftarnya
   muncul tanpa gerak. Ketahuan dengan mencari `starting-style` di CSS hasil
   `npm run build`. Kalau menambah selektor baru di sini, periksa hasil build.
3. **Lebar daftar dipatok `anchor-size(self-inline)`,** selebar kotaknya, dan
   pilihan `white-space: normal`. Tanpa itu nama paket panjang di rinci jadwal
   melebarkan daftar sampai keluar tepi kanan HP 360 piksel.
4. **Pilihan panjang yang terpilih terlipat di dalam kotak, bukan terpotong.**
   Memotong dengan titik tiga sudah dicoba dan gagal, karena tulisan di dalam
   kotak itu milik browser. `flex-shrink: 0` di `::picker-icon` menjaga panahnya
   tidak mengecil.
5. **Bingkai hover ditulis `:not(:focus, .isian-salah)`,** karena selektornya
   lebih kuat dari `.isian:focus` dan `.isian-salah`. Tanpa itu bingkai biru
   fokus dan bingkai merah kotak yang salah hilang begitu disentuh tetikus.

## Perubahan 10 Oktober 2026: guru tahu jumlah soal sejak membuat paket

Pemilik produk bertanya dari mana guru tahu berapa soal yang dibuat dan berapa
yang diacak. Angkanya sudah datang dari ketentuan jenis ujian sejak 5 Oktober,
tetapi kalau operator belum mengisinya layar Paket baru diam saja dan paketnya
lahir tanpa target. Di database dev UTS dan UAS sama sama Belum diatur. PRD 7.3
sudah diperbarui. Tidak ada migrasi.

**Paket belum bisa dibuat selama target soal jenis ujiannya kosong,** pilihan
pemilik produk dari dua yang ditawarkan. Yang lain, tetap boleh dibuat dengan
tulisan belum ditetapkan, tidak dipilih. Tombol di `Guru/PaketBaru.vue` mati
dan bertulisan "Operator belum menetapkan jumlah soal UAS", dan
`Guru\PaketUjianController::store` menolaknya di `jenis_ujian`.

**Yang dimaksud diacak adalah soal pengacak.** Guru menulis 30, siswa
mengerjakan 25, urutannya diacak, dan 5 sisanya diundi per siswa. Itu sudah
sama dengan `PengundiSoal`, yang kurang hanya angkanya. Layar Paket baru
sekarang empat kotak: Target soal, Dikerjakan siswa, Pengacak, Durasi. Papan
nomor menulis "Siswa mengerjakan 25 · 5 pengacak".

Hal yang gampang rusak:

1. **Yang wajib hanya target soal.** Dikerjakan siswa yang kosong berarti
   semua soal dan pengacaknya nol, durasi boleh menyusul. Jangan mewajibkan
   keduanya tanpa bertanya.
2. **Formulir ketentuan operator tidak ikut diwajibkan,** supaya isian yang
   dikosongkan tetap mencabut ketentuan. Target yang kosong terbaca di Setoran
   soal sebagai tanda strip.
3. **`kurang` memeriksa ketentuan paling dulu,** sebelum mapel dan kelas,
   karena hanya operator yang bisa memperbaikinya.
4. **Paket draf lama tanpa target tidak diisi otomatis.** Operator mengisinya
   per paket lewat `AturanPaket.vue`.

Tesnya di `tests/Feature/Guru/PaketBaruTest.php`.

## Perubahan 10 Oktober 2026: tanda air di layar pengerjaan

**Nama dan kelas siswa tercetak tipis berulang menutupi seluruh layar
pengerjaan soal,** atas permintaan pemilik produk, supaya foto atau tangkapan
layar soal yang tersebar menunjuk pemotretnya. Ditanyakan dulu dan pemilik
produk memilih: hanya `Pages/Siswa/Ujian.vue`, bukan beranda dan layar
selesai, dan di atas semua isi, bukan di belakang soal. PRD 11.2 dan 12 sudah
diperbarui. Tidak ada migrasi.

Bentuknya satu `<svg>` berpola yang miring 30 derajat, bukan deretan `span`,
jadi menutupi layar berapapun lebarnya tanpa menambah elemen. Hanya tampil di
keadaan `siap`, karena keadaan lain tidak menampilkan soal. Hal yang gampang
rusak:

1. **`pointer-events-none` dan `z-50`.** Yang pertama supaya pilihan jawaban
   dan tombol tetap bisa ditekan. Yang kedua di atas lapisan tertinggi yaitu
   gambar diperbesar `z-40`. Kalau menambah lapisan baru di layar ini,
   tanda air tetap paling atas.
2. **Warna lewat atribut `fill` dan `fill-opacity`,** bukan kelas Tailwind
   berpengubah tembus seperti `fill-slate-900/7`, karena kelas itu memakai
   `color-mix` yang belum dikenal Chrome lama di HP siswa. Kepekatannya satu
   angka, 0,07.
3. **Lebar petak ditaksir dari jumlah huruf,** `lebarTandaAir`, 11 piksel per
   huruf. Isi petak pola terpotong di tepi petaknya, jadi nama panjang yang
   ditulis kapital semua wajib muat. Jangan memperkecil angka itu tanpa
   mencoba nama kapital panjang.
4. **Nama dan kelas datang lewat prop halaman,** bukan lewat balasan `mulai`
   dan IndexedDB. Halaman ini disimpan service worker dengan cara jaringan
   dulu, dan tanda air hanya tampil kalau isi perangkat milik `siswaId` dari
   prop yang sama, jadi namanya selalu nama pemilik soal yang sedang tampil.
5. **Kelasnya kelas di tahun ajaran aktif,** lewat `whereRelation` di
   `Siswa\UjianController::ujian`, karena siswa yang naik kelas punya baris
   `anggota_kelas` di beberapa tahun. Kalau kosong, tanda air hanya nama.
6. **`PratinjauSiswa.vue` sengaja tidak ikut,** karena pratinjau guru tidak
   punya siswa.

Tesnya di `tests/Feature/Siswa/BerandaSiswaTest.php`.

## Perubahan 10 Oktober 2026: layar siswa lebih hidup

Pemilik produk menilai layar siswa kaku dan membosankan. Penyebabnya, layar
masuk sudah memakai pita warna sekolah, tetapi begitu masuk siswa tiba di
daftar ujian yang serba putih. Pemilik produk memilih dari pratinjau teks:
pita sapaan dengan kartu tiket untuk daftar ujian, dan layar soal dirapikan
tetapi tetap tenang. PRD 11.3 dan DESIGN.md sudah diperbarui. Tidak ada
migrasi.

**Daftar ujian** (`Pages/Siswa/Beranda.vue`): pita "Halo, Siti Rahma" dengan
kelas dan hari, lalu tiap ujian satu kartu tiket (sejak 17 November 2026 hanya
ujian sekarang, lihat bagian ruang tunggu siswa di akhir berkas). Potongan kiri berisi jam
dan tanggal, berwarna `merek-700` untuk ujian yang bisa dikerjakan sekarang
(`sekarang`), dan tindakannya di bawah garis putus putus. Token berupa enam
kotak. **Layar selesai** memakai pita yang sama dengan centang hijau.

**Layar soal** (`Pages/Siswa/Ujian.vue`): huruf A sampai E di penanda
pilihan, kalimat pilihan ganda kompleks di atas pilihan, jam dalam pil,
bilah bawah dua baris, dan hitungan di keterangan papan nomor. Tanpa latar,
pita, motif, atau gerak baru.

Hal yang gampang rusak:

1. **Pita lewat celah `pita` di `Utama.vue`,** yang memasang `pita-bulatan`
   dan memberi `<main>` margin negatif supaya kartu pertama menumpang tepi
   bawahnya. Halaman tidak menulis margin negatif sendiri. Angka `pb-20`
   pita dan `-mt-20 lg:-mt-22` main berpasangan, karena `main` memakai `py-6`
   dan `lg:py-8`.
2. **Hari dan tanggal ditulis server** (`hariIni`, `jam`, `tanggal`), bukan
   `toLocaleDateString`, karena data bahasa Indonesia di Chrome lama belum
   tentu ada. Kelas dibaca lewat `kelasSekarang`, yang sama dengan tanda air.
3. **Token adalah satu isian tak terlihat di atas enam kotak tampilan.**
   Jangan diganti enam isian yang melompat sendiri. `isiToken` membuang
   selain angka supaya token yang ditempel dengan spasi tetap terbaca, dan
   `kursorKeUjung` menjaga angka baru selalu di ujung, karena mengetuk kotak
   pertama menaruh kursor di tengah isian yang tak terlihat.
4. **Potongan kiri `w-20`, bukan `w-24`,** supaya lencana dan durasi tidak
   terlipat di HP 320 piksel. Durasi dibungkus `whitespace-nowrap`.
5. **Huruf pilihan dari urutan tampil** (`HURUF[urut]`), yang sudah diacak
   server. Jangan membacanya dari `urutan` pilihan guru.
6. **Terpilih bergaris dua piksel lewat `ring-1`,** bukan `border-2`, supaya
   baris tidak bergeser satu piksel saat dipilih.
7. **Jam kuning, bukan merah,** di lima menit terakhir
   (`AMBANG_MENIPIS_DETIK`). Dulu `text-red-700`, padahal merah tidak pernah
   muncul di layar siswa.
8. **Bilah bawah dua baris:** Sebelumnya dan Berikutnya berpanah di atas,
   Ragu berbendera dan Nomor soal berhitungan di bawah. Tiga tombol sebaris
   tidak muat ditambah ikon di 360 piksel. Tombolnya memakai `px-3` dan
   `px-4` supaya muat di 320 piksel. Tombol Kumpulkan tidak pernah di bilah
   bawah, lihat bagian 19 November tentang pemeriksaan sisi siswa. Di 320
   piksel dengan jam berjam dan Sedang dikirim, judul bilah atas terlipat
   dua baris, dan itu diterima.
9. **`PratinjauSiswa.vue` ikut meniru** huruf pilihan dan letak kalimat
   pilihan ganda kompleks.

Tesnya di `tests/Feature/Siswa/BerandaSiswaTest.php`.

## Perubahan 11 Oktober 2026: guru melihat dan mengoreksi jawaban siswa

Pemilik produk bertanya bagaimana guru melihat dan mengoreksi jawaban siswa.
Penelusurannya menemukan dua lubang yang sudah ada sejak commit pertama, dan
satu keputusan baru. PRD 7.7 dan 11.5 sudah diperbarui. Tidak ada migrasi.

1. **Layar Koreksi esai tidak punya pintu.** Tombol Mulai koreksi di beranda
   hanya membawa ke daftar Hasil, dan di sana hanya ada lencana tanpa tombol.
   Sekarang ada alamat `GET /guru/hasil/{paket}/koreksi`
   (`HasilController::mulaiKoreksi`) yang membuka esai pertama yang masih
   menunggu, atau esai pertama kalau semuanya sudah dinilai. Tombol Koreksi
   esai di `Guru/Hasil.vue` dan `PekerjaanGuru::esaiMenunggu` menuju ke sana.
2. **Jawaban yang sudah dinilai tidak bisa dilihat lagi.** Sekarang layar
   selesai punya tombol Lihat lagi jawabannya, jawaban berskor bertanda
   lencana Skor 3, dan tombol angka yang sama dengan skornya ditandai.
3. **Lembar jawaban per siswa,** keputusan pemilik produk untuk sengketa
   nilai. Tombol Lihat jawaban di tiap baris `Guru/RekapNilai.vue` membuka
   `GET /guru/hasil/{paket}/peserta/{peserta}` (`HasilController::lembar`,
   `Pages/Guru/LembarJawaban.vue`). Isinya pilihan siswa, kunci, dan benar
   salahnya, lalu jawaban esai dengan isian skor. Nama siswa tampil di sini,
   sedangkan Koreksi esai tetap tanpa nama sesuai PRD 7.7.

Hal yang gampang rusak:

1. **`beriSkor` di `KoreksiEsai.vue` wajib `preserveState: true`.**
   `router.post` di Inertia 3 memasang ulang komponen kalau tidak, jadi
   `onSuccess` yang memindah nomor tidak pernah berbuat apa apa dan guru yang
   membetulkan skor lama terlempar ke layar selesai. Aturan sesudah tersimpan:
   ke jawaban kosong pertama, kalau tidak ada lagi dan jawaban tadi memang
   kosong ke layar selesai, kalau tadi sedang mengganti skor lama ke jawaban
   berikutnya.
2. **Lembar membaca soal lewat `PesertaUjian::soalDikerjakan()`,** supaya soal
   pengacak yang tidak pernah diterima siswa itu tidak tampil sebagai soal yang
   dia kosongkan. Pilihan diurutkan lewat `urutan`, bukan nomor baris.
3. **Skor dari lembar dikirim ke `simpanSkor` yang sama,** jadi batas skor,
   `PenilaiOtomatis::hitung`, dan catatan `ubah_nilai` untuk nilai yang sudah
   dirilis tetap satu pintu. Jangan membuat alamat simpan kedua.
4. **`mulaiKoreksi` dan `lembar` memanggil `esaiBelumDikoreksi` lebih dulu,**
   karena beranda bisa membuka pintu koreksi tanpa melewati daftar Hasil, dan
   siswa yang tidak menulis esai tetap butuh barisnya untuk diberi nol.
5. **Keduanya lewat `tolakKalauTersegel` dan menolak paket yang jawabannya
   sudah dibuang.** Alamatnya sudah masuk `IsolasiSekolahTest` dan
   `PaketTerkunciTest`.
6. **Lencana Jawaban siswa dan Kunci turun ke bawah teks pilihan di HP.**
   Kalau di kanan, dua lencana menjepit teks pilihan jadi satu kata per baris
   di 360 piksel.

**Esai baru dinilai sesudah ujian selesai,** revisi pemilik produk di hari
yang sama. Selesai berarti semua ruang yang berisi peserta paket itu sudah
ditutup, termasuk ruang susulan, dan tidak ada lagi siswa yang mengerjakan.
Ditawari juga "sesudah siswa itu mengumpulkan" dan tidak dipilih. Satu
pintunya `App\Support\KoreksiEsai::alasanBelumBisa`. Dulu layar koreksi
terbuka begitu segel paket terbuka, dan menampilkan jawaban siswa yang masih
menulis. Hal yang gampang rusak:

1. **Pemeriksaannya wajib di `simpanSkor`,** bukan hanya di layar. Itu
   penjaga terakhir untuk Koreksi esai dan lembar jawaban sekaligus.
   `mulaiKoreksi`, `koreksi`, `index`, `lembar`, dan
   `PekerjaanGuru::esaiMenunggu` membaca alasan yang sama.
2. **Urutan pemeriksaan: segel, jawaban dibuang, baru ujian selesai.**
   `BuangJawabanLamaTest` dan `PaketTerkunciTest` bergantung pada pesan
   masing masing.
3. **Ruang `terjadwal` yang `jadwal_selesai`-nya sudah lewat tidak ditunggu.**
   Siswa di sana sudah tidak bisa masuk, dan tanpa pengecualian ini satu ruang
   yang lupa dihapus mengunci penilaian selamanya.
4. **Siswa `mengerjakan` di ruang yang sudah ditutup ikut ditunggu.** Siswa
   yang dibuka kembali boleh lanjut walaupun ruangnya ditutup.
5. **Buka kembali mengosongkan skor esai siswa itu** di
   `Api\PengawasController::bukaKembali`, karena kiriman jawaban tidak pernah
   menyentuh `skor` dan teksnya bisa berubah. `bekukan` ikut menyimpan `skor`
   supaya skor lamanya tetap tercatat di `jawaban_beku`.
6. **Daftar Hasil dan lembar menulis alasannya,** termasuk ruang mana yang
   belum ditutup. Jangan menyembunyikan tombol Koreksi esai tanpa kalimat.
7. **`MembuatSesiUjian` membuat ruang yang sedang berjalan,** jadi tes yang
   memberi skor esai wajib menutup ruangnya dulu.

Tesnya di `tests/Feature/Guru/LembarJawabanTest.php`, `KoreksiEsaiTest`,
`PekerjaanGuruTest`, `IsolasiSekolahTest`, `PaketTerkunciTest`, dan
`tests/Feature/Api/PengawasTest.php`.

**Layar Koreksi esai dirancang ulang** sore hari yang sama, atas permintaan
pemilik produk supaya hierarkinya jelas. `DESIGN.md` Layar 6 sudah
diselaraskan. Dari atas: deretan tombol Esai 1, Esai 2 dengan kotak kuning
jumlah yang menunggu, kartu soal berlatar `merek-50` sebagai konteks, kartu
jawaban putih sebagai pusat perhatian dengan tombol skor tepat di bawah
jawabannya, lalu bilah bawah lewat celah `kaki`. Hal yang gampang rusak:

1. **Jawaban siswa `text-lg`,** satu tingkat lebih besar dari tulisan lain.
   Itu satu satunya yang dibaca guru ratusan kali.
2. **Tombol skor `grid-cols-5` di 320 piksel, `grid-cols-6` mulai 360,** lalu
   `sm:size-12` satu baris. Di bawah itu tombolnya kurang dari 44 piksel.
   Yang terpilih `bg-merek-700` penuh, bukan tint pucat.
3. **"Skor lain" tombol sekunder kecil,** bukan tombol utama. Dulu tombol
   utamanya justru milik isian ini, padahal yang dipakai hampir selalu tombol
   angka. Kirimannya dijaga `skor !== ''`, karena `Number('')` bernilai nol.
4. **Bilah bawah berisi Sebelumnya, posisi, dan Lewati.** Di HP tombolnya
   hanya ikon dengan `aria-label` dan tulisan `sr-only sm:not-sr-only`.
5. **`pindahKe` menggulir kartu jawaban masuk layar** kalau tepi atasnya
   tertutup bilah atas, lewat `nextTick`. Kartunya `scroll-mt-24`.
6. **Layar selesai satu tombol utama:** Lanjut ke esai berikutnya yang masih
   menunggu, atau Kembali ke hasil kalau semua sudah habis. Dulu ada satu
   tombol bertulisan sama untuk tiap esai yang menunggu.
7. **Esai dinomori urutannya di antara soal esai,** "Esai 2", bukan nomor
   soal di paket, karena `daftarEsai` tidak membawa nomor soal.

**Halaman Rekap nilai ditata ulang** malam hari yang sama, sesudah pemilik
produk mengirim tangkapan HP 270 piksel yang berantakan, dan **Rekap per bab
dihapus** karena guru tidak perlu melihatnya. `AnalisisButir::perBab` ikut
dihapus. PRD 7.8 sudah diperbarui. Hal yang gampang rusak di
`Guru/RekapNilai.vue`:

1. **Tab kotak bersambung dua kolom** bertulisan Rekap nilai dan Analisis soal,
   dirapatkan di bawah 320 piksel supaya satu baris sampai 270 piksel.
2. **Daftar siswa pola `TabelPaket`:** kartu di HP, tabel mulai `md`, bukan
   `sm`, karena di 640 piksel kolomnya tidak muat tanpa digeser.
3. **Urut nama hanya di layar,** lewat `localeCompare` dengan `'id'`. Urutan
   nilai terbaca seperti peringkat. `AnalisisButir::rekap` dan berkas Excel
   tetap urut nilai.
4. **Keterangan siswa bukan `.meta`,** tiap potongan `whitespace-nowrap`,
   supaya "19 menit" tidak terpotong dan titik pemisah tidak pindah ke awal
   baris.
5. **Butir analisis membawa `nomor`** dari urutan `UrutanSoal::urutkan`
   sebelum diurutkan menurut masalahnya. Dulu layar menulis "1." untuk soal
   paling bermasalah. Nomornya sama dengan lembar jawaban.
6. **Keterangan pilihan turun ke bawah batang** lewat `col-span-2 col-start-2`.
   "Pengecoh tidak berfungsi" diganti "Hampir tidak dipilih", dan kunci
   bertulisan Kunci, bukan hanya hijau.
7. **Paragraf e-Rapor dibuang dari layar guru.** Itu urusan pemilik produk
   dengan bagian kurikulum, catatannya tetap di bagian yang tersisa di atas.

**Tampilan baca saja paket guru** (`PerakitanPaket.vue`, paket diajukan atau
terkunci) ikut ditata ulang malam itu dari tangkapan 270 piksel. Satu kartu
berisi lencana keadaan dan kotak berlabel Soal, Dikerjakan siswa, Durasi, lalu
`ol.daftar` satu soal per baris: teks soal selebar baris, di bawahnya **hanya
satu baris kunci** yang dipotong kalau panjang, "Kunci C · Siswa kelas X ...",
hurufnya urutan tulisan guru. PG kompleks cukup hurufnya, esai cukup "Esai"
sejak 12 Oktober 2026 (dulu "Esai · skor maksimal 10"). Jenis, nama cerita, dan bobot sempat ikut tampil lalu dibuang di
malam yang sama karena pemilik produk menilainya terlalu banyak tulisan. Jangan
dikembalikan. Dulu bobot duduk di kanan dan teks soal terjepit dua kata.
**Tiap baris satu `<button>` yang membuka `DetailSoal.vue`** dari data
`susunan` yang sudah ada, tanpa bertanya ke server. Teks soal `line-clamp-2`
dan gambarnya hanya di kartu. Di HP cukup ikon panah, tombol tiruan Detail
baru muncul mulai `sm`, karena di kanan baris HP ia menjepit teks soal. **`ringkasan.total_bobot` dibuang dari
`Guru\PaketUjianController::lihat`.** Dengan soal pengacak yang berjumlah 100
adalah bobot tiap siswa, bukan seluruh paket, dan angkanya dulu tampil
117.44000000000001. Jangan dikembalikan. Sejak 23 November 2026 gantinya
poin per tipe soal lewat prop `penilaian`, lihat bagian di akhir berkas.

## Perubahan 11 Oktober 2026: nav bawah guru di HP

**Guru di bawah 1024 piksel memakai nav bawah, bukan bilah samping,** atas
permintaan pemilik produk. Peran lain ditanyakan dan tidak cocok: operator
punya 8 butir, superadmin 6 dan bekerja di laptop, siswa dan pengawas sengaja
tanpa menu. Pemilik produk memilih lima hal dari pilihan yang ditawarkan:

1. **Hanya di bawah 1024 piksel** (`layarLg`). Di laptop bilah samping guru
   tetap seperti dulu. Semua ukuran layar ditawarkan dan tidak dipilih.
2. **Bilah `kaki` bertumpuk di atas nav bawah,** bukan nav yang hilang di
   halaman itu, karena halaman tulis soal tidak punya jalan kembali selain
   menu.
3. **Akun saya jadi tombol di pojok kiri bilah atas,** di tempat tombol
   tiga garis, berupa bulatan huruf awal nama sejak butir 5. Keluar dan nama sekolah pindah ke halaman Akun saya. Akun
   sebagai butir keempat ditawarkan dan tidak dipilih, supaya nav bawah tetap
   tiga pintu sesuai PRD 11.5. Sejak 28 Oktober 2026 butir keempatnya Nilai,
   lihat bagian buku nilai dan rapor di akhir berkas.
4. **Navnya putih dengan ikon aktif di pil biru muda** (`merek-100`, tulisan
   `merek-800` tebal, butir lain `slate-600`). Versi pertama berwarna biru
   tua `merek-800` seperti bilah samping dengan pil putih, dan pemilik produk
   kurang suka di hari yang sama. Dua pratinjau lain tidak dipilih: putih
   dengan garis biru di atas, dan bilah biru melayang membulat. Jangan
   kembali ke biru tua tanpa bertanya.
5. **Bilah atas guru di HP putih bergaris warna sekolah,** karena sesudah
   nav bawah jadi putih pemilik produk menilai bilah atasnya kaku dan
   membosankan: tinggal ikon orang di kiri dan judul di kanan, dan warna
   sekolah hilang dari layar guru di HP. Dari atas: garis `merek-700` 4
   piksel, lalu bulatan `merek-700` berisi huruf awal nama guru sebagai
   tombol Akun saya, lalu nama sekolah kecil abu di atas judul, **rata
   kiri**. Ini sengaja membatalkan dua keputusan 1 Oktober 2026 untuk guru di
   HP saja, yaitu judul rata kanan dan nama sekolah hanya di kepala bilah
   samping. Dua pratinjau lain tidak dipilih: bilah atas biru bermotif
   bulatan seperti layar masuk, dan pita besar yang ikut tergulir seperti
   daftar ujian siswa. Operator, superadmin, siswa, dan guru di laptop
   ditawari ikut dan tidak dipilih, karena bilah samping mereka sudah
   membawa warna sekolah.

Semuanya di `Utama.vue`. Server tidak berubah kecuali satu nama butir. Hal
yang gampang rusak:

1. **`pakaiBilah` lawan `adaMenu`.** `pakaiBilah` menentukan bilah samping,
   tombol tiga garis, latar gelap, dan `lg:pl-*`. `adaMenu` tetap dipakai
   tempat yang membedakan staf dari siswa, yaitu padding bilah atas, celah
   `aksi`, logo, dan tombol Keluar siswa. Kalau tertukar, layar siswa ikut
   berubah.
2. **Blok kiri bilah atas dibuka `! pakaiBilah || bilahTertutup`,** bukan
   `adaMenu`. Guru yang pernah membuka bilah di laptop menyimpan keadaan
   terbuka, dan dengan `adaMenu` tombol akunnya hilang di HP.
3. **Nav bawah tidak memanggil `pilihMenu`.** Fungsi itu menyimpan bilah
   tertutup ke `localStorage` dan mengubah keadaan bilah di laptop. Warna
   butir berganti lewat `urutWarna` saja. Pilnya tidak meluncur.
4. **Kolom isi `pb-16` dan `kaki` `bottom-16`** selama nav bawah ada, supaya
   baris terakhir dan bilah Kirim tidak tertutup. Kabar hijau naik ke
   `bottom-22`.
5. **Nav sembunyi selama papan ketik terbuka** lewat `papanKetikTerbuka` di
   `resources/js/layar.js`, yang membaca tinggi jendela turun lebih dari 150
   piksel tanpa lebarnya berubah. Di Chrome lama papan ketik mengecilkan
   jendela, dan nav ditambah bilah Kirim ikut naik sampai kotak soal tinggal
   sejengkal. **Jangan diganti pendengar `focusin`.** Itu sudah dicoba di hari
   yang sama dan gagal di browser: `TulisSoal` memfokus kotak soal saat
   halaman dibuka, jadi ketukan guru sesudahnya tidak memicu `focusin`, dan
   tombol kembali Android menutup papan ketik tanpa melepas fokus. Chrome baru
   tidak mengecilkan jendela, dan di sana nav memang tertutup papan ketik.
6. **Butir guru di hari mengawas bernama Pengawasan,** sama dengan judul
   halaman tujuannya, bukan Papan pantau ruang seperti di menu operator.
   Nama panjang itu selebar sekitar 115 piksel, sedangkan satu dari empat
   butir di HP 320 hanya 80 piksel.
7. **Tombol Keluar di Akun saya `lg:hidden`,** karena di laptop Keluar sudah
   ada di bilah samping.
8. **Bentuk bilah atas guru di HP hanya lewat `navBawah`,** bukan
   `adaMenu`, kalau tidak judul operator ikut pindah ke kiri. Garis warnanya
   elemen sendiri di dalam `<header>`, bukan `border-t`, supaya warnanya
   tidak bertarung dengan `border-slate-200` milik header. Tingginya
   `min-h-16`, bukan `min-h-[79px]`, karena angka 80 piksel hanya untuk
   segaris dengan kepala bilah samping yang di HP guru tidak ada. Huruf awal
   dari computed `hurufAwal`, dan bulatannya bercincin `merek-200` selama
   halaman Akun saya dibuka.

Diperiksa lewat browser di 320, 360, 1000, dan 1366, termasuk tinggi jendela
yang diturunkan 300 piksel seperti papan ketik, bilah alamat 56 piksel, dan HP
diputar. Koreksi esai, Ambil dari bank, dan pratinjau impor belum dilihat
dengan data sungguhan, tetapi ketiganya memakai celah `kaki` yang sama dengan
bilah Kirim yang sudah diperiksa. Tesnya di `BerandaTest`.

## Perubahan 12 Oktober 2026: impor soal dan template Excel dirapikan

Pemilik produk minta alur impor soal diperiksa dan template dibuat bersih.
Pemeriksaannya menemukan bug yang diam diam merusak soal. Pemilik produk
memilih MATERI dan LEVEL dibuang dari template, dan jenis soal dibaca dari
berkas, bukan dipilih guru. PRD bagian 15 sudah diperbarui. Tidak ada
migrasi.

**Sore harinya template diubah jadi bentuk menurun seperti Word,** atas
permintaan pemilik produk supaya guru hanya fokus mengetik soal. Lembar
berkolom `NO | BAGIAN | ISI`, satu soal satu blok baris dengan urutan
`CERITA, SOAL, GAMBAR, A..E, KUNCI` (esai `CERITA, SOAL, GAMBAR`, SKOR
MAKSIMAL dibuang saat digabung dengan keputusan skor esai di bawah), satu blok contoh lalu 100 blok kosong bernomor. Pemilik produk
memilih kolom NO tetap ada, kolom NO dan BAGIAN dikunci, dan cerita
berikutnya cukup ditulis `SAMA`. Bentuk mendatar satu baris satu soal yang
dipakai pagi hari ditawarkan dan tidak dipilih, tetapi pembacanya tetap ada
untuk berkas lama. Halaman unggah berisi tiga tombol unduh lalu satu pilih
berkas.

Hal yang gampang rusak:

1. **Dua bentuk dibaca satu pintu.** `BacaTemplateSoal::cariJudul` mencari
   baris yang punya SOAL (mendatar) atau BAGIAN dan ISI (menurun) di 20 baris
   pertama. `bacaMendatar` dan `bacaMenurun` sama sama menghasilkan isian
   lewat `susunIsi`, jadi pemeriksaan kunci, gambar, dan cerita hanya ditulis
   sekali. Nama dirapikan `namaBagian`, jadi `PILIHAN A` dan `A` sama. Jangan
   kembali membaca menurut letak.
2. **Awal blok menurun:** baris CERITA, atau SOAL kalau blok yang sedang
   dibaca sudah punya SOAL. Baris tanpa nama bagian diabaikan. Nomor baris
   soal yang ditunjuk pesan kesalahan adalah baris SOAL-nya.
3. **Kolom NO dan BAGIAN dikunci lewat proteksi lembar tanpa kata sandi.**
   `setFormatCells/Rows/Columns(false)` wajib tetap ada, kalau tidak guru tidak
   bisa memformat pangkat atau menaikkan tinggi baris. Blok contoh ikut
   terkunci supaya tidak ditimpa. Sudah dicoba lewat Excel: kolom BAGIAN dan
   blok contoh menolak diketik, kolom ISI menerima.
4. **`SAMA` di CERITA** diganti cerita soal sebelumnya di `jalankan`.
   Kalau soal sebelumnya tanpa cerita, pesannya dikirim sebagai
   `pesan_cerita`, yang ikut menahan Simpan di layar periksa karena cerita
   tidak bisa diperbaiki di sana.
5. **`TemplateSoal::barisBlok`** satu satunya hitungan letak blok, dipakai
   template dan tes. Template PG dibuat sekitar 0,7 detik dan berukuran
   sekitar 19 KB.
6. **Jenis dibaca dari berkas.** KUNCI berarti PG, dan PGK kalau nama lembar
   atau baris di atas judul menyebut KOMPLEKS. Tanpa KUNCI, berkas dianggap
   esai kalau nama lembar atau baris di atas judul menyebut ESAI, atau kalau
   masih ada SKOR MAKSIMAL dari berkas lama.
   Di bentuk menurun nama itu dibaca dari kolom BAGIAN. Karena itu nama lembar
   di `TemplateSoal::buat` jangan diganti. Berkas tanpa keduanya ditolak di
   `berkas`. Dulu berkas PG yang dikirim sebagai PGK tersimpan diam diam
   sebagai PGK.
7. **Kunci utuh atau kosong.** Satu huruf yang salah atau menunjuk pilihan
   kosong mengosongkan seluruh kunci, dan pesannya dikirim sebagai
   `pesan_kunci`. Dulu `A,C` dengan C kosong terbaca A saja, layar periksa
   yang menghitung ulang sendiri menganggapnya sah, dan soal tersimpan dengan
   satu kunci. Pemisah koma, spasi, titik koma, dan titik diterima.
8. **Kolom ISI berformat teks.** Sel SKOR MAKSIMAL yang dulu dikecualikan
   sudah tidak ada. Sudah dicoba lewat Excel sungguhan: `1/2` di sel
   General jadi 46024, di template tetap `1/2`.
9. **Contoh dilewati lewat teks SOAL-nya,** yang sama persis dengan
   `TemplateSoal::CONTOH`. Contoh di berkas mendatar yang ditimpa guru ikut
   terbaca. Kalau teks SOAL contoh diubah, contoh di berkas lama ikut terbaca
   sebagai soal yang bisa dibuang guru di layar periksa.
10. **Bobot PG dan PGK tidak dibaca dari layar periksa.** `simpan` memilih
    isian satu per satu, bukan meneruskan kiriman utuh, jadi `bab`, `level`,
    dan `tingkat` kiriman layar diabaikan. Skor esai juga tidak dibaca lagi,
    tiap esai bernilai 10.
11. **Nama berkas di GAMBAR tidak dicocokkan lagi** sejak unggah gambar
    terpisah dihapus di hari yang sama. Tulisan di GAMBAR tanpa gambar
    tertempel jadi `pesan_berkas` yang menyuruh menempel gambarnya.
12. **Cerita dirapikan spasinya** di `rapikanCerita` sebelum dibandingkan,
    baris baru tetap dijaga.

**Malamnya gambar boleh ditempel langsung di Excel,** atas pertanyaan
pemilik produk. Pemilik produk memilih batas berkas template naik dari 2 MB ke
10 MB, dan gambar di baris CERITA jadi gambar cerita. Cara lama, nama berkas
di GAMBAR lalu unggah gambar, dihapus di hari yang sama, lihat bagian unggah
gambar terpisah dihapus di akhir berkas. PRD 7.2 dan bagian 15 sudah
diperbarui. Hal yang gampang rusak:

13. **Gambar dipasangkan lewat sel pojok kiri atasnya** di
    `BacaTemplateSoal::tempelan`, memakai `letak` yang disusun kedua
    pembaca. Gambar melayang (`getDrawingCollection`) dan "Place in Cell"
    Excel 365 (`getInCellDrawingCollection`) sama sama dibaca. Gambar di
    luar blok soal diabaikan, dan isinya baru dibaca untuk soal yang memang
    terbaca supaya blok kosong tidak meninggalkan berkas.
14. **Sel "Place in Cell" berisi objek gambar, bukan teks.** `sel` dan `teks`
    mengembalikan teks kosong untuknya. Dulu objek itu diubah paksa jadi teks
    dan guru mendapat halaman galat.
15. **Excel menyimpan gambar tempelan sebagai PNG berpalet warna,** dan
    `imagewebp` menolaknya. `GambarSoal::simpanIsi` memanggil
    `imagepalettetotruecolor` dulu. Ketahuan saat mencoba tempel lewat Excel
    sungguhan, dan juga menolong unggahan GIF kecil.
16. **`pesan_berkas`** berisi kesalahan yang hanya bisa dibetulkan di Excel:
    `SAMA` tanpa cerita sebelumnya, dua gambar di satu soal atau di CERITA,
    gambar yang tidak terbaca, dan gambar di CERITA tanpa tulisan cerita.
    Layar periksa menampilkannya apa adanya dan menahan Simpan.
17. **Lembar yang dikunci wajib `setObjects(false)`,** kalau tidak gambar
    tidak bisa ditempel. Sudah dicoba lewat Excel: tempel dari papan klip ke
    lembar yang dikunci berhasil dan pojok kiri atasnya tepat di sel yang
    dipilih.
18. **Batas 10 MB ada di tiga tempat:** `max:10240` di `ImporSoalController`,
    `upload_max_filesize` dan `post_max_size` di `deploy/siapkan-server.sh`,
    dan `client_max_body_size` di `deploy/nginx.conf`. Server yang sudah
    terpasang dan laptop ini diubah sendiri, langkahnya di `PANDUAN.md`.
    Batas satu kiriman 20 MB juga dibaca `BATAS_KIRIMAN` di
    `resources/js/berkas.js`, lihat bagian unggah banyak berkas.

Yang sengaja belum dibuat: berkas Excel berkata sandi atau rusak yang lolos
aturan `mimes` masih berakhir di halaman galat, karena tidak ada contoh untuk
mengujinya. "Place in Cell" belum dicoba di Excel sungguhan, karena Excel di
laptop ini versi 2016 yang belum mengenalnya. Bentuk berkasnya diuji lewat
PhpSpreadsheet.

Tesnya di `tests/Feature/Guru/ImporSoalTest.php` dan `GambarSoalTest`.

## Perubahan 12 Oktober 2026: batas panjang username dan kata sandi

**Username 4 sampai 12 huruf, kata sandi 8 sampai 20 huruf,** satu aturan
untuk semua akun dan semua layar, pilihan pemilik produk. Dulu layar masuk
hanya membatasi username 50 huruf, formulir akun hanya minimal 8 untuk kata
sandi, dan superadmin minimal 12. PRD bagian 7.1 sudah diperbarui. Tidak ada
migrasi.

Pertanyaan pertama yang menyodorkan tiga pasang angka beserta risikonya
membuat pemilik produk bingung. Yang berhasil: contoh kartu ujian Siti,
username hkrt48297 (9 huruf) dan kata sandi k7m2pq9x (8 huruf), lalu dua
pilihan saja.

Hal yang gampang rusak:

1. **Angkanya kembar di dua tempat:** `App\Support\BatasAkun` untuk server
   dan `resources/js/batasAkun.js` untuk `maxlength` dan `placeholder`.
   Kalau satu diubah, ubah yang lain. `BatasAkunTest` menjaga username dan
   kata sandi buatan `KataSandiKartu` tetap masuk batas.
2. **Pintunya enam,** semuanya memakai `BatasAkun::username()`,
   `kataSandi()`, dan `pesan()`: `LoginController::store`,
   `Guru\AkunController::kataSandi`, `Operator\AkunController::kataSandi`
   (sejak 12 November 2026, menggantikan pintu operator di
   `Operator\StafController`), `Superadmin\SekolahController` (sekolah baru, operator
   baru, kata sandi operator), dan perintah `ujian:buat-superadmin`. Pintu
   baru yang menerima username atau kata sandi ketikan wajib ikut, dan
   ditambahkan ke `BatasAkunTest`.
3. **Di layar hanya `maxlength`, bukan `minlength`.** `minlength` ditolak
   browser lewat kotak bawaannya sendiri, padahal aplikasi ini tidak memakai
   kotak bawaan browser. Yang terlalu pendek ditolak server dengan pesan
   Indonesia.
4. **Tombol Ganti kata sandi operator di rinci sekolah superadmin mati
   selama kurang dari 8 huruf,** karena baris itu tidak menampilkan pesan
   salah dari server.
5. **Kata sandi lama di Akun saya guru tidak dibatasi server,** karena yang
   diperiksa hanya cocok atau tidak. Kotaknya tetap `maxlength` 20, sama
   dengan layar masuk.
6. **Akun lama di luar batas tidak bisa masuk** sampai diganti. Di database
   dev semua username sudah masuk batas. Kata sandi lama tidak bisa
   diperiksa karena hanya tersimpan sebagai hash, jadi operator yang lama
   memakai kata sandi lebih dari 20 huruf perlu diganti kata sandinya oleh
   superadmin. Akun pengawas dari link (username 21 huruf) dibiarkan, karena
   dibuat sistem dan tidak pernah diketik. Akun guru uji beban berganti nama
   jadi `gurubeban1` dan seterusnya.

Tesnya di `tests/Feature/BatasAkunTest.php` dan `BuatSuperadminTest`.

## Perubahan 12 Oktober 2026: skor esai tanpa skor tertinggi

**Guru tidak lagi menulis skor tertinggi saat membuat soal esai,** atas
permintaan pemilik produk: skor esai siswa diisi guru sesudah ujian
dikumpulkan. Isian Skor tertinggi di `TulisSoal.vue` dan kolom SKOR MAKSIMAL di
template Excel esai sudah dibuang. **Tiap esai bernilai 10,** jadi guru memberi
skor 0 sampai 10 lewat tombol yang sudah ada di Koreksi esai dan lembar
jawaban. Angka 10 awalnya diambil dari bawaan `SoalDalamPaket::bobotBawaan`
dan tombol skor Koreksi esai yang berhenti di 10, lalu dipastikan pemilik
produk di hari yang sama dari tiga pilihan. Dua yang tidak dipilih: 20 per
esai, dan porsi esai diatur operator per jenis ujian. Jangan mengganti
angkanya tanpa bertanya. PRD 7.3, 7.7, dan lampiran template sudah
diperbarui. Tidak ada migrasi.

Hal yang gampang rusak:

1. **Server tidak pernah membaca `bobot` dari kiriman.**
   `SoalDalamPaket::tulis` selalu memakai `bobotBawaan`, termasuk untuk impor
   dan salinan bank. Kiriman lama yang masih membawa `bobot: 15` tetap jadi 10.
   Bobot PG dan PGK sebelum dikunci juga selalu 1, karena
   `BobotOtomatis::terapkan` menimpanya saat paket dikunci.
2. **Esai di paket lama boleh bernilai lain.** `KoreksiEsai.vue`,
   `LembarJawaban.vue`, `HasilController::simpanSkor`, dan `BobotOtomatis`
   tetap membaca `paket_soal.bobot`, jangan diganti angka 10 tetap. Esai lama
   yang diambil dari bank jadi 10 di paket barunya.
3. **Berkas esai lama tetap terbaca.** Sejak digabung dengan template menurun,
   kolom dan bagian dikenali lewat namanya, jadi SKOR MAKSIMAL di berkas lama
   cukup tidak dibaca. Esai dikenali di `BacaTemplateSoal::jenis` lewat
   sebutan ESAI di nama lembar, atau lewat SKOR MAKSIMAL kalau nama lembarnya
   sudah diganti guru. `geserEsai` yang sempat ada sudah tidak dipakai.
4. **Sepuluh esai menghabiskan nilai.** Paket yang esainya bernilai 100 atau
   lebih padahal masih ada soal lain ditolak dikunci dan Kirim mati, dengan
   kalimat "Esai terlalu banyak". Guru tidak bisa lagi mengurangi skornya,
   jadi kalimatnya tidak menyebut skor.
5. **Layar menulis soal tidak menyebut skor esai lagi.** Daftar soal cukup
   "Esai", tampilan baca saja paket cukup "Esai", dan `DetailSoal.vue` menulis
   "Dinilai guru sesudah ujian". Layar Periksa soal impor juga tidak punya
   isian bobot lagi, termasuk untuk PG, karena bobot PG selalu ditimpa saat
   dikunci.

Tesnya di `tests/Feature/Guru/PaketUjianTest.php`, `ImporSoalTest`, dan
`tests/js/lembar.test.js`.

## Perubahan 12 Oktober 2026: audit ketiga

Pemilik produk minta seluruh kode diperiksa lagi. Pekerjaan 11 Oktober
(koreksi esai, lembar jawaban, detail bank soal, tanda air) dibuat sejajar
dengan audit 9 Oktober dan belum pernah diaudit. Tidak ada temuan yang
membocorkan soal atau kunci. Yang ditemukan bug yang bisa menghapus nilai atau
membuat halaman galat. Tidak ada migrasi.

Hal yang gampang rusak:

1. **Sesudah jawaban dibuang, tidak ada yang boleh menghitung ulang nilai.**
   `PenilaiOtomatis::hitung` membaca jawaban mentah, jadi sesudah
   `BuangJawabanLama` ia menghapus nilai. `HasilController::perbaikiKunci`
   menolak lewat `pesan`, dan `Api\PengawasController::bukaKembali` membalas
   422, karena operator boleh membuang lebih awal lalu menekan Buka kembali di
   hari yang sama. Jalan baru yang memanggil `hitung` atau `KumpulkanPeserta`
   wajib memeriksa `jawaban_dibuang_pada` juga.
2. **Perbaiki kunci hanya memakai pilihan milik soal itu,** dan pilihan ganda
   biasa tepat satu kunci, keputusan pemilik produk hari ini. Dulu pilihan dari
   soal lain membuat semua pilihan salah dan seluruh siswa nol, dan kotak
   centang membolehkan dua kunci. `RekapNilai.vue` memakai tombol bulat untuk
   PG biasa, PG kompleks tetap kotak centang. `kunciBaru` tetap larik.
3. **Ubah siswa hanya mengganti kelas di tahun ajaran yang sama,** lewat
   `detach` kelas tahun itu lalu `attach`. Dulu `sync` membuang kelas semester
   lalu, jadi daftar hadir dan ekspor ujian lama kehilangan kelasnya. Jangan
   kembali ke `sync` di relasi `kelas` siswa.
4. **Materi panjang dari Excel tidak lagi menggagalkan impor,** karena
   rombakan impor di hari yang sama berhenti meneruskan `bab` sama sekali.
   Kolom `soal.bab` hanya `varchar(100)`, jadi kalau `bab` kelak diteruskan
   lagi, batasi dulu panjangnya.
5. **Hapus mapel dan hapus tahun ajaran memeriksa semua kunci asing RESTRICT.**
   Paket kosong menahan mapel, paket dan jadwal menahan tahun ajaran. Dulu
   yang diperiksa hanya soal dan kelas, jadi operator mendapat halaman galat.
6. **Buang jawaban juga menunggu esai yang dikosongkan siswa,** lewat
   `BuangJawabanLama::adaEsaiKosongBelumDinilai`. Baris jawaban esai kosong
   baru dibuat saat guru membuka layar Hasil, jadi dulu esai itu lolos dan
   nilai siswanya kosong selamanya.

~~Dicatat dan tidak diubah: Rilis nilai masih bisa ditekan sebelum ruang susulan
selesai.~~ Dikerjakan 25 November 2026 atas permintaan pemilik produk, lihat
bagian empat bug lama di akhir berkas.

Tesnya di `AnalisisButirTest`, `Api\PengawasTest`, `SiswaKartuTest`,
`MapelKelasTest`, `TahunAjaranTest`, dan `BuangJawabanLamaTest`.

## Perubahan 12 Oktober 2026: unggah sampai tiga berkas Excel

**Langkah "2. Pilih berkas yang sudah diisi" menerima sampai tiga berkas
sekaligus, bisa diseret ke halaman, dan menampilkan batang kemajuan unggah,**
atas permintaan pemilik produk. Berlaku di Unggah Excel soal guru, Impor
siswa, dan Impor guru. Pemilik produk memilih dari pertanyaan: ketiga layar
ikut, total satu kiriman tetap 20 MB tanpa mengubah server, dan satu batang
kemajuan untuk semua berkas. Batang per berkas ditawarkan dan tidak dipilih.
PRD 7.1 dan 7.2 sudah diperbarui. Tidak ada migrasi.

Di impor soal, tiga berkas biasanya tiga template berlainan jenis. Soalnya
jadi satu daftar Periksa soal dengan judul per berkas, dan tiap soal disimpan
dengan jenisnya sendiri.

Hal yang gampang rusak:

1. **Satu komponen `Komponen/UnggahExcel.vue`** untuk ketiga layar, lewat
   `v-model` larik berkas, `kemajuan` dari `isian.progress` Inertia, dan
   `mengirim`. Logikanya di `resources/js/berkas.js` (`tambahBerkas`,
   `melebihiKiriman`, `ukuran`, `pesanSalah`), diuji `tests/js/berkas.test.js`.
   Berkas yang diseret tidak disaring atribut `accept`, jadi `tambahBerkas`
   yang membuang selain xlsx.
2. **Seluruh kotak putus putus adalah `<label>` isian berkasnya,** tanpa
   tombol Pilih berkas Excel, atas permintaan pemilik produk sore 12 Oktober
   2026 dengan contoh gambar: ikon unggah, judul tebal, keterangan kecil, latar
   `merek-50` dan bingkai `merek-200`. Kotaknya tampil di HP juga karena ia
   sendiri tombolnya. Ikon `unggah` ditambah di `Ikon.vue`. `PilihBerkas.vue`
   sudah dihapus karena sesudah unggah gambar terpisah hilang tidak ada lagi
   yang memakainya.
3. **Hanya tulisan "atau tarik berkas" yang `pointer-fine:`.** Di HP
   keterangannya cukup batas jumlah berkas. Chromium tanpa layar melapor
   `pointer: fine` walaupun jendelanya 360 piksel, jadi tulisan itu tetap
   terlihat waktu diperiksa lewat browse.
4. **Ketiga kiriman memakai `showProgress: false`,** supaya pop up Mohon
   tunggu tidak muncul bersamaan dengan batang kemajuan. Kemajuannya tetap
   jalan, karena `useForm` mengisi `progress` dari `xhr.upload.onprogress`
   untuk setiap kiriman FormData.
5. **`BATAS_KIRIMAN` 18 MB, bukan 20.** Dua MB disisakan untuk gambar dan
   pembungkus kiriman. Kiriman yang melewati `post_max_size` ditolak Laravel
   dengan 413 sebelum sampai ke aplikasi, tanpa pesan yang bisa dibaca orang,
   jadi tombol kirim mati lebih dulu. Kalau batas server diubah, ubah angka
   ini juga.
6. **Nama berkas hanya ditulis kalau berkasnya lebih dari satu.** Server
   mengisi `berkas` di tiap soal, baris, dan kesalahan, `null` untuk berkas
   tunggal, jadi kalimat berkas tunggal tidak berubah sama sekali. Rujukan
   antarbaris di impor operator lewat `ImporSiswa::letak`, misalnya "NISN
   sudah ada di kelas-x.xlsx baris 9", dan `kembar` di impor guru sekarang
   berisi teks itu, bukan angka baris. NISN dan nama guru yang kembar di dua
   berkas tetap tertangkap.
7. **Jenis soal dikirim per soal.** Alamat simpan impor membaca
   `soal.*.jenis`, dan `ValidasiSoalImpor::periksa` tidak lagi menerima jenis
   terpisah. Prop `jenis` di `PratinjauImpor.vue` sudah dibuang.
8. **Soal di layar periksa dikenali lewat `ke`,** urutannya saat tiba, bukan
   `baris`, karena nomor baris dari dua berkas bisa sama. Dipakai `:key`,
   `id`, `dibuka`, `lompat`, `buang`, dan nama radio kunci. Tabel impor
   operator memakai urutan sebagai kunci karena alasan yang sama.
9. **Tombol unduh template berupa ubin `pilihan-tindakan`** dengan ikon
   `unduh` di ubin `merek-50`, judul tebal, dan keterangan Unduh .xlsx, di
   ketiga layar impor. Atas permintaan pemilik produk di hari yang sama supaya
   langkah pertama lebih terlihat. Dulu tombol sekunder biasa. Di HP ketiga
   template guru bertumpuk, bukan tiga kotak sebaris.
10. **Berkas yang bukan template ditolak semua sekaligus dengan namanya,**
    misalnya "Berkas siswa.xlsx bukan template soal", walaupun berkas lain
    terbaca. Gambar tempelan dari berkas yang sudah terbaca sebelum penolakan
    ditinggalkan untuk disapu `ujian:bersihkan-gambar`.

Diperiksa lewat browse di 1366 dan 360 piksel: unggah PG dan Esai sekaligus,
seret lepas berkas bukan Excel dan berkas keempat, kemajuan yang ditiru lewat
`XMLHttpRequest.send` karena browse tidak bisa memperlambat jaringan, isi
kiriman simpan, dan Impor siswa dua berkas dengan NISN kembar. Belum dicoba
menyeret berkas sungguhan dari Windows Explorer, karena browse hanya bisa
meniru peristiwa seretnya.

Tesnya di `tests/Feature/Guru/ImporSoalTest.php`, `ImporSiswaTest`,
`ImporGuruTest`, dan `tests/js/berkas.test.js`.

## Perubahan 12 Oktober 2026: unggah gambar terpisah dihapus

**Halaman Unggah Excel tinggal dua langkah,** unduh template lalu pilih
berkas. Bagian "Gambar yang ditulis namanya (kalau ada)" dihapus atas
keputusan pemilik produk, yang khawatir dua cara memasukkan gambar
membingungkan guru: yang sudah menempel gambar di Excel bisa mengira harus
mengunggahnya lagi. Ini membatalkan kalimat "cara lama tetap jalan" di PRD 7.2
dan lampiran template, yang sudah diperbarui. Tidak ada migrasi.

Cara lama itu menulis nama berkas gambar di GAMBAR lalu mengunggah gambarnya
terpisah, dan server mencocokkan lewat nama. Template baru sejak sore hari
yang sama sudah tidak pernah menyebutnya.

Hal yang gampang rusak:

1. **Tulisan di GAMBAR tanpa gambar tertempel jadi `pesan_berkas`,**
   "GAMBAR berisi nama grafik.png. Tempel gambarnya langsung di Excel", di
   `BacaTemplateSoal::jalankan`. Pesan itu menahan Simpan di layar periksa,
   jadi berkas lama tidak pernah tersimpan dengan soal yang kehilangan
   gambarnya diam diam. Kunci `nama_gambar` sudah tidak dikirim.
2. **`BacaTemplateSoal::jalankan` hanya menerima jalur berkas.** Parameter
   gambar, pencocokan tanpa akhiran, `pasangGambar`, dan
   `ImporSoalController::simpanGambar` sudah dihapus. Gambar soal impor hanya
   datang dari tempelan Excel lewat `GambarSoal::simpanIsi`.
3. **`resources/js/gambar.js` tetap,** karena dipakai tulis soal, soal
   cerita, dan logo sekolah. Hanya alasan lama mempertahankan nama berkas yang
   dibuang dari komentarnya dan tesnya.
4. **`Komponen/PilihBerkas.vue` dihapus,** karena pemakai terakhirnya adalah
   pemilih gambar ini.

**Yang belum dicoba dan wajib dicoba pemilik produk sebelum uji coba di
sekolah:** tempel satu gambar di template memakai program yang benar benar
dipakai guru, misalnya WPS Office atau Excel di laptop mereka, unggah, dan
pastikan gambarnya tampil di layar periksa. Sejauh ini baru Excel 2016 yang
dicoba. Google Sheets dan "Place in Cell" Excel 365 juga belum. Kalau ada
program yang tempelannya tidak terbaca, unggah gambar terpisah bisa
dikembalikan dari git, commit sebelum perubahan ini.

Tesnya `test_nama_gambar_di_kolom_gambar_disuruh_ditempel` di
`tests/Feature/Guru/ImporSoalTest.php`.

## Perubahan 13 Oktober 2026: kata sandi guru mudah diingat

Pemilik produk minta reset kata sandi guru dengan kata sandi baru yang tetap
acak tetapi mudah diingat. Resetnya sudah ada sejak 3 Oktober, yaitu tombol
Buat kata sandi baru di rinci guru milik operator, jadi yang diganti hanya
bentuk kata sandinya dan cara menampilkannya. PRD 7.1 sudah diperbarui. Tidak
ada migrasi.

**Kata sandi guru buatan sistem berupa dua kata lalu dua angka,** misalnya
manggamerah47, lewat `KataSandiKartu::guru()`. Pemilik produk memilihnya dari
dua pilihan. Yang tidak dipilih: satu kata lalu empat angka seperti
mangga4729. Berlaku di ketiga pintu guru, yaitu `StafController::store`,
`StafController::kataSandi`, dan `ImporGuru::simpan`.

**Sesudah reset, kata sandinya langsung muncul** di kartu popup "Kata sandi
baru Budi Santoso: manggamerah47", dan tetap tercatat di tabel akun guru.

Hal yang gampang rusak:

1. **Siswa tetap `KataSandiKartu::buat()`,** delapan huruf acak, karena
   kata sandinya dibaca dari kartu, bukan diingat.
2. **Daftar kata `BENDA` dan `SIFAT` hanya huruf a sampai z,** empat sampai
   tujuh huruf, jadi hasilnya 10 sampai 15 huruf dan masuk `BatasAkun`. Angka
   memakai `ANGKA_USERNAME` tanpa 0 dan 1. Kata yang bisa terbaca kasar kalau
   digabung, misalnya burung, pisang, susu, melon, dan besar, sengaja dibuang.
   Jangan menambahkannya. `BatasAkunTest` mengulang 500 kali untuk menjaga
   panjang dan bentuknya.
3. **Balasan reset memakai `pesan`, bukan `berhasil`,** karena `berhasil`
   melayang lalu hilang sendiri sebelum operator sempat mencatat kata
   sandinya. `pesan` jadi kartu bertombol Mengerti di `Utama.vue`. Sejak 29
   Oktober 2026 membuat akun guru di `StafController::store` juga begitu,
   berisi username dan kata sandinya, karena pemilik produk mencoba masuk di
   beta memakai nama guru dan mengira akunnya rusak. Impor guru tetap ke
   tabel akun guru.
4. **Kata sandi ini jauh lebih mudah ditebak dari yang lama,** sekitar 100
   ribu kemungkinan lawan ratusan miliar. Yang menahan tebakan adalah username
   acak yang juga harus diketahui dan jeda masuk di `LoginController`. Jangan
   memendekkan daftar kata atau membuang angkanya.
5. Kata sandi guru lama tidak diganti. Bentuk baru hanya untuk akun baru dan
   reset sesudah tanggal ini.

Tesnya di `tests/Feature/BatasAkunTest.php`, `Operator/StafTest`, dan
`Operator/ImporGuruTest`.

## Perubahan 13 Oktober 2026: mapel umum dan jurusan

SMK punya mapel umum seperti Matematika dan mapel jurusan seperti Desain
Grafis yang hanya untuk kelas DKV. Pemilik produk memilih empat hal dari
pertanyaan berbentuk contoh:

1. **Layar guru cukup satu kotak Mata pelajaran yang dipilah**, berjudul Umum
   lalu satu judul per jurusan. Dua tombol Umum dan Jurusan di atas kotak
   ditawarkan dan tidak dipilih.
2. **Jurusan dipilih operator dari data kelas,** bukan diketik.
3. **Satu mapel satu jurusan.** PKK DKV dan PKK TKJ dua mapel.
4. **Mapel jurusan hanya menampilkan kelas jurusan itu.** Semua kelas dengan
   kelas jurusan lain memudar ditawarkan dan tidak dipilih.

PRD 7.1 dan 7.3 sudah diperbarui. Migrasinya
`2026_10_13_000100_tambah_jurusan_ke_mapel`. **Sejak 13 November 2026
jurusan dicocokkan ke siswa, bukan ke kelas,** jadi butir 2 dan 3 di bawah
sudah tidak berlaku, lihat bagian jurusan dan agama per siswa di akhir berkas.
Hal yang gampang rusak:

1. **Satu kolom `mapel.jurusan`, kosong berarti Umum.** Tidak ada kolom
   kategori. Di formulir `Operator/Mapel.vue` kategorinya satu kotak pilihan
   bertingkat: Umum, lalu `optgroup` Jurusan berisi DKV, TKJ, dan
   seterusnya yang menjorok, atas permintaan pemilik produk supaya umum dan
   jurusan terbedakan di dalam daftarnya. Dua tombol
   berjajar Umum dan Jurusan sempat dibuat di hari yang sama, dan pemilik
   produk menilainya ambigu karena bentuknya sama dengan Simpan dan Batal
   tepat di bawahnya. Jangan kembali ke tombol berjajar di formulir yang
   tombol tindakannya dekat.
2. **Jurusan dicocokkan persis dengan `kelas.jurusan`.** Pilihannya prop
   `pilihanJurusan` dari jurusan semua kelas sekolah itu, dan
   `MapelController::periksa` menolak jurusan lain lewat `Rule::exists`.
   Kalau jurusan kelas diganti lewat impor atau formulir kelas, mapelnya
   tidak ikut berganti dan kelasnya hilang dari pilihan guru.
3. **Penjaga terakhir di `Guru\PaketUjianController::store`,** sesudah
   pemeriksaan satu jenjang. Kelas tanpa jurusan juga ditolak untuk mapel
   jurusan.
4. **Kotak mapel guru polos kalau belum ada satu pun mapel jurusan,** lewat
   `kelompokMapel` yang bernilai null. Sekolah tanpa jurusan tidak melihat
   judul Umum sama sekali.
5. **`jenjangTampil`, bukan `jenjang`,** dipakai template dan
   `tingkatTerpilih` di `Guru/PaketBaru.vue`. Kelas yang tersaring saat mapel
   diganti dilepas lewat `watch`, supaya tidak terkirim tanpa terlihat.
6. **Judul `optgroup` digaya di `app.css`** di dalam blok `base-select`,
   kecil abu, dan pilihan di dalamnya menjorok 1,75rem. Tanpa itu judulnya
   terbaca seperti satu pilihan lagi. Berlaku untuk semua kotak pilihan
   berkelompok, termasuk kotak mapel guru. Selektor pilihan di dalamnya
   sengaja lebih lemah dari `:checked` dan `:hover`. Chrome lama di HP
   memakai daftar bawaannya sendiri, dan itu belum dilihat di HP sungguhan.

Bank soal, setoran soal, rekap, impor soal, dan daftar paket tidak berubah.

Diperiksa lewat browse di 360 dan 1366 piksel dengan kelas TKJ sementara di
database dev yang sudah dihapus lagi. Tesnya di `MapelKelasTest` dan
`PaketBaruTest`.

## Perubahan 13 Oktober 2026: nama jadwal otomatis dan daftar per hari

Pemilik produk bingung untuk apa isian Nama sesi. Isian itu hanya label: kop
daftar hadir, judul papan pantau, halaman masuk link pengawas, dan beranda
siswa. Semua isinya sudah ada di ruang dan jam. Pemilik produk memilih dua hal.
Tidak ada migrasi.

1. **Nama jadwal tidak ditanyakan lagi,** baik di formulir Jadwal susulan
   maupun di rinci jadwal. Server menulisnya `UAS · Ruang 3 · 07:30`, atau
   `Ruang 3 · 07:30` kalau belum ada siswanya. Tetap ada tetapi tidak wajib
   ditawarkan dan tidak dipilih.
2. **Daftar Jadwal ujian dikelompokkan per hari.** Tiap baris menyebut jam,
   ruang, keadaan, mapel dari paket siswanya, jumlah siswa, dan pengawas.
   Tombol "Buat sesi kosong" jadi "Jadwal susulan".

Hal yang gampang rusak:

1. **Satu pembuat nama, `namaSesi` di `Operator\SesiUjianController`,**
   dipanggil `store`, `simpanJadwal` (hanya sesi baru, yang ditumpangi tidak
   diganti), `update`, dan `tambahPeserta`. Jenis ujiannya dari paket siswa
   pertama. Pintu baru yang mengubah ruang, jam, atau siswa jadwal wajib ikut
   memanggilnya.
2. **Kolom `sesi_ujian.nama` tetap NOT NULL,** jadi nama diisi sebelum baris
   pertama disimpan. Nama lama yang diketik operator baru berganti begitu
   jadwalnya disimpan ulang atau ditambah siswa.
3. **Mapel daftar satu query** lewat join peserta, paket, dan mapel di `index`.
   Jangan memuat `peserta.paket.mapel`, karena itu membaca semua baris peserta.
4. **Daftar wajib urut `jadwal_mulai` lalu `ruangan`,** karena
   `susunJadwalHari` di `resources/js/jadwal.js` memakai urutan itu untuk hari,
   sesi, dan ruang. Sejak 27 November 2026 daftarnya dikelompokkan per hari lalu
   per sesi, lihat bagian Jadwal ujian per sesi di akhir berkas.

Tesnya di `tests/Feature/Operator/SesiUjianTest.php`.

## Perubahan 13 Oktober 2026: kartu ujian berkop

Pemilik produk minta kartu ujian berbentuk seperti kartu ujian sekolah pada
umumnya dengan tempat logo, dan baris "Masuk lewat" dibuang. Dipilih dari dua
pratinjau: kop dan tabel, tanpa kotak foto 3x4. Sekolah tanpa logo cukup
tulisan di tengah, kotak kosong bertulisan Logo tidak dipilih. Tidak ada
migrasi.

Kartunya di `resources/views/kartu.blade.php`: kop berlogo, judul KARTU
PESERTA UJIAN, nama sekolah, dan Tahun Pelajaran dari `kelas.tahunAjaran`,
lalu Nama, Kelas, NISN, Username, dan Kata sandi berderet dengan titik dua.
**Sejak 18 November 2026 berbingkai ganda, delapan kartu per lembar, dan
bertanda tangan kepala sekolah,** lihat bagian di akhir berkas. Butir 1 dan 2
di bawah sudah tidak berlaku.

Hal yang gampang rusak:

1. **Kopnya kembar dengan `daftar-hadir.blade.php`,** termasuk pengimbang
   selebar logo di kanan yang hanya digambar kalau logonya ada. Tanpa
   pengimbang tulisan kop bergeser ke kanan.
2. **Delapan kartu per lembar A4** dengan `@page` 10 mm, ditakar lewat PDF
   Chrome tanpa layar dengan logo dan nama sekolah yang terlipat dua baris.
   Hurufnya diperbesar sedikit di hari yang sama atas permintaan pemilik
   produk, jadi tinggi kartu 65 mm dari batas sekitar 67 mm. Nama sekolah
   12,5 piksel, karena di 13 piksel ia terlipat tiga baris dan kartunya 70
   mm. Kalau menambah baris atau membesarkan huruf lagi, takar ulang. Lebih
   besar dari ini berarti enam kartu per lembar, dan itu perlu ditanyakan.
3. **Alamat masuk tidak dicetak sebagai tulisan.** Sejak 20 November 2026
   ikut sebagai QR, lihat bagian QR di kartu ujian di akhir berkas. Di
   pemasangan banyak sekolah, siswa yang membuka `/masuk` tanpa kode sekolah
   tetap ditanya sekolahnya.
4. Di layar di bawah 600 piksel kartunya satu kolom. Kertas tetap dua kolom.

Tesnya `test_kartu_ujian_berkop_tanpa_alamat_masuk` di
`tests/Feature/Operator/SiswaKartuTest.php`.

## Perubahan 13 Oktober 2026: pesan salah berbahasa Indonesia

Pemilik produk melihat layar masuk menulis "validation.required". Aplikasi
memakai `APP_LOCALE=id`, tetapi folder `lang/` tidak pernah dibuat, jadi
setiap aturan isian tanpa pesan khusus menampilkan kodenya mentah di semua
layar. Halaman galat juga masih bawaan Laravel berbahasa Inggris. Tidak ada
migrasi.

1. **Satu kalimat pendek: isiannya dan batasnya,** misalnya "Username wajib
   diisi." atau "Nama maksimal 100 huruf.", sama dengan
   `BatasAkun::PESAN_USERNAME`. Tanpa saran seperti "Muat ulang halaman lalu
   coba lagi", tanpa contoh, tanpa "hubungi operator". Versi pertama di hari
   yang sama memakai kalimat kedua berisi saran, dan pemilik produk menilainya
   terlalu panjang dan terasa buatan AI. Halaman galat ikut aturan ini,
   misalnya "Halaman tidak ditemukan."
2. **`lang/id/validation.php` berisi pesan semua aturan yang dipakai,** dan
   nama kolom di
   `attributes` ditulis seperti label layarnya (`nomor_induk` jadi NISN).
   Kolom yang tidak terdaftar ditulis Laravel dengan garis bawah jadi spasi.
   Aturan baru yang belum ada di berkas itu wajib ditambahkan, dan
   `PesanSalahTest` ikut diberi barisnya. `lang/id/pagination.php` untuk
   tombol halaman di Jejak superadmin.
3. **Halaman galat di `resources/views/errors`.** `4xx` dan `5xx` menulis
   pesannya, `halaman` bentuknya. Berkas per kode (403, 404, 419, 429, 500,
   503, dan seterusnya) wajib ada walaupun hanya `@include`, karena tampilan
   bawaan Laravel per kode menang atas cadangan `4xx`.
4. **Pesan asli galat tidak pernah ditampilkan, kecuali 409.** Pesan 404
   bawaan menyebut nama model, dan pesan 5xx bisa berisi rincian dalam. 409
   satu satunya yang ditulis aplikasi sendiri (Belum ada tahun ajaran).
5. **419 kembali ke halaman sebelumnya dengan `pesan` kuning** lewat
   `respond` di `bootstrap/app.php`, kecuali alamat `api/*` dan JSON yang
   tetap 419 supaya mesin ujian tidak berubah.

Tesnya di `tests/Feature/PesanSalahTest.php`.

## Perubahan 13 Oktober 2026: langganan dibayar lewat payment gateway

Pemilik produk ingin menjual aplikasi dengan langganan dan belum paham cara
kerjanya, jadi dijelaskan dulu dengan perumpamaan mesin tiket parkir. Ia
memilih: sekolah bayar **per semester**, diperpanjang **otomatis** begitu
lunas, mendaftar ke gateway **perorangan dengan KTP**, dan **biaya admin
ditanggung sekolah**. Ini membatalkan "pembayaran di luar aplikasi, keputusan
sadar" di bagian layar superadmin. PRD bagian 3 sudah diperbarui. Migrasinya
`2026_10_13_000200_tambah_referensi_bayar_ke_langganan`.

Alurnya: operator membuka bagian Langganan di menu Pengaturan
(`Komponen/AturLangganan.vue`), memilih cara bayar dan surel bukti, lalu
dialihkan lewat `Inertia::location` ke halaman bayar Tripay. Tripay memanggil
`POST /bayar/kabar`, dan kabar lunas dicatat lewat
`PerpanjangLangganan::tambah` tanpa pencatat. Kalau kabar itu tidak pernah
tiba, superadmin masih bisa mencatatnya dengan tangan.

**Yang belum dikerjakan pemilik produk,** dan tanpa ini tombol Bayar mati:

1. Mendaftar Tripay sebagai perorangan, dan memastikan syarat serta tarifnya.
   Saat diputuskan, pencarian belum menemukan sumber resmi soal itu.
2. Menyetel biaya kanal dibebankan ke pelanggan di dasbor Tripay.
3. Mengisi `TRIPAY_*` di `.env` (lihat `.env.example`). Alamat callback
   tidak perlu diisi di dasbor, karena dikirim `callback_url` di tiap tagihan.
4. Membuat paket 6 bulan di menu Paket superadmin dan memasangnya di tiap
   sekolah lewat Paket sekolah ini di tab Langganan rincian sekolah.
5. Mencoba sekali di mode uji (sandbox) lewat alamat beta Cloudflare Tunnel.
   Belum pernah dicoba ke Tripay sungguhan. Tesnya memakai `Http::fake`.

Hal yang gampang rusak:

1. **Satu satunya kelas yang mengenal gateway adalah
   `App\Support\PembayaranGateway`.** Ganti gateway berarti ganti kelas ini
   saja. Daftar kanal `METODE` ditulis tetap dan wajib dicocokkan dengan kanal
   yang menyala di dasbor merchant.
2. **`POST /operator/langganan/bayar` sengaja di luar middleware `langganan`,**
   karena sekolah yang masanya habis justru yang paling perlu membayar.
   Tetap di dalam `perawatan` dan `peran:operator`. Ada tesnya.
3. **`/bayar/kabar` tanpa akun dan tanpa CSRF** (`preventRequestForgery` di
   `bootstrap/app.php`). Pengamannya hanya `kabarSah`, HMAC-SHA256 isi mentah
   dengan private key, dibandingkan lewat `hash_equals`. Jangan dilonggarkan.
4. **Tidak ada tabel tagihan.** Nomor sekolah dan paket ikut di `merchant_ref`
   (`L-{sekolah}-{paket}-{acak}`) yang kembali di kabar bertanda tangan.
5. **Kabar ganda ditahan indeks unik `langganan.referensi_bayar`,** bukan
   dengan memeriksa lebih dulu. Pelanggarannya ditangkap dan tetap dibalas
   berhasil, supaya Tripay berhenti mengulang. Kabar yang bukan lunas juga
   dibalas berhasil.
6. **Harga yang dicatat adalah harga paket saat kabar tiba,** bukan
   `amount_received`. Ditandai `ponytail:` di controllernya.
7. **Pengingat di beranda operator** muncul kalau sisa hari kurang dari atau
   sama dengan `ambang_peringatan_hari` superadmin. Angkanya dari
   `PerpanjangLangganan::ringkasan`, dipakai juga kartu Langganan.
8. **Tombol Bayar mati tanpa paket aktif berharga, atau tanpa kunci di
   `.env`.** Kartunya lalu menulis Hubungi pengelola aplikasi.
9. Kuitansi PDF sengaja belum dibuat, karena Tripay mengirim bukti bayar ke
   surel yang diisi operator.
10. **`PerpanjangLangganan::tambah` membaca ulang sekolah dengan
    `lockForUpdate` di dalam transaksi.** Dulu tanggal mulai dihitung dari
    model yang dikirim pemanggil, jadi dua pembayaran yang tiba bersamaan
    menyambung dari tanggal lama yang sama dan satu semester hilang. Tes
    berurutan di `BayarLanggananTest` tidak bisa membuktikan balapan ini.
11. **Masa uji coba lewat `LANGGANAN_TANPA_BATAS=true`** (`app.langganan_tanpa_batas`),
    permintaan pemilik produk di hari yang sama. Menyala di `.env` laptop dan
    `.env.production` beta. Yang dilewati hanya middleware `langganan`, jadi
    pembayaran, pengingat, dan lencana Sudah habis tetap tampil. `deploy/pasang.sh`
    menolak memasang kalau sakelarnya menyala.

Diperiksa lewat browse di 1366 dan 360 piksel dengan kunci dan paket sementara
yang sudah dihapus lagi. Tesnya di `tests/Feature/Operator/BayarLanggananTest.php`.

## Perubahan 13 Oktober 2026: langganan superadmin dirapikan, dan kode dari HP

Pemilik produk minta layar langganan superadmin diperiksa supaya mudah dipakai,
jelas tanpa kalimat panjang, alurnya benar, dan aman. Ia memutuskan sekolah
baru wajib diberi tanggal berakhir, dan superadmin memakai kode dari Google
Authenticator. PRD bagian 3 dan 12 sudah diperbarui. Migrasinya
`2026_10_13_000300_tambah_dua_langkah_ke_pengguna`.

**Tanggal berlaku hanya berubah lewat riwayat, satu pintu
`PerpanjangLangganan`:** `tambah` (bayar), `awal` (masa awal sekolah baru,
gratis), `batalkan`. Hal yang gampang rusak:

1. **Formulir Keterangan rincian sekolah tidak boleh membawa
   `berlangganan_sampai`.** Dulu membawanya, dan formulir yang terbuka sebelum
   kabar Tripay tiba menimpa perpanjangannya waktu disimpan. Validasi
   `SekolahController::update` juga tidak menerimanya. Ada tesnya di
   `BanyakSekolahTest`.
2. **Sekolah baru wajib `berlangganan_sampai`** (`after_or_equal:today`, dengan
   pesan sendiri karena pesan bawaan menulis "today"), dicatat sebagai baris
   Masa awal seharga 0. Sekolah lama yang tanggalnya kosong tetap tanpa batas.
3. **Batalkan hanya periode terakhir yang dicatat tangan** (`alasanTolakBatal`).
   Urutan "terakhir" wajib sama di sana dan di `SekolahController::riwayat`
   (`sampai` lalu `id`, turun). Sesudah dibatalkan, tanggal mundur ke
   `max(sampai)` sisanya, atau `mulai` kurang sehari kalau tidak ada sisa, jadi
   tidak pernah jadi tanpa batas.
4. **Paket sekolah dipilih lewat `PUT /superadmin/sekolah/{sekolah}/paket`**,
   tanpa mencatat periode. Tombol Bayar operator butuh paket ini.
5. **Paket yang tidak ditawarkan tetap bisa dibayar** sekolah lamanya.
   `PerpanjangLangganan::ringkasan` tidak membaca `aktif`. Hapus paket yang
   pernah dipakai hanya berhenti menawarkan, dan layar Paket menulisnya jujur
   lewat `bisa_dihapus`.
6. **Kata sandi operator dari superadmin dibuat sistem** (`KataSandiKartu::operator`,
   16 huruf acak sejak 11 November 2026) dan tampil di kartu `pesan`, tidak
   disimpan apa adanya.
7. **Semua kiriman di `SekolahRinci.vue` memakai `preserveState: true`.** Tanpa
   itu tiap Simpan memasang ulang halaman dan tab kembali ke Langganan. Hash
   alamat sempat direncanakan dan tidak dipakai, karena `back()` membuangnya.
8. **Pesan langganan habis di middleware dibedakan menurut peran.** Operator
   disuruh membayar di Pengaturan dan diberi `kontak_bantuan` kalau ada, guru
   disuruh meminta operator.
9. **Kabar Tripay yang tanda tangannya salah dicatat `Log::warning`.**
10. **`phpunit.xml` mengunci `LANGGANAN_TANPA_BATAS`, `TRIPAY_*`, dan
    `SUPERADMIN_DUA_LANGKAH`.** Sakelar uji coba di `.env` laptop sempat ikut
    terbaca tes dan membuat tes penguncian langganan gagal.

**Kode dari HP superadmin (TOTP RFC 6238).** `App\Support\KodeDuaLangkah` ditulis
sendiri dan diuji dengan contoh RFC di `tests/Unit/KodeDuaLangkahTest.php`.
Alurnya di `DuaLangkahController`. Hal yang gampang rusak:

1. **Wajib lewat middleware `dua-langkah`** di kelompok `/superadmin`.
   Superadmin tanpa kode diarahkan ke `/superadmin/dua-langkah`, yang berada di
   kelompok terpisah tanpa middleware itu. Selama belum dinyalakan, kata sandi
   saja cukup untuk masuk, jadi nyalakan begitu server dipasang.
2. **`LoginController::store` mengeluarkan lagi superadmin yang punya kode**
   lewat `DuaLangkahController::tunggu`. Ia belum masuk sampai `/masuk/kode`
   cocok. Sesi menunggu berlaku 5 menit, tebakan dibatasi `throttle:5,1,kode`.
3. **Langkah yang sudah dipakai ditolak lewat satu `update` bersyarat** di
   `pakai`, supaya dua kiriman bersamaan dengan kode sama tidak sama sama lolos.
4. **Rahasia disimpan cast `encrypted` dan `hidden`.** Rahasia calon menunggu
   di sesi sampai kodenya cocok, supaya memuat ulang tidak mengganti QR.
5. **Waktu dibaca lewat `now()`, bukan `time()`,** supaya `travel` di tes ikut.
6. **QR digambar di browser lewat `qrcode-generator`** (npm, versi tetap), bukan
   `bacon/bacon-qr-code`, karena Composer tidak ada di laptop ini. Pustakanya
   hanya masuk potongan `DuaLangkah`, sekitar 22 KB.
7. **HP hilang:** pakai kode cadangan, lihat bagian berikutnya. Kalau
   cadangannya juga hilang, `php artisan ujian:matikan-dua-langkah USERNAME`
   dari server, yang ikut membuang kode cadangannya.
8. `config('app.superadmin_dua_langkah')` bawaannya true. Hanya `phpunit.xml`
   yang mematikannya, dan `DuaLangkahTest` menyalakannya sendiri.

Diperiksa lewat browse di 1366 dan 360 piksel di server kedua berpekerja 4
(porta 8011): penyiapan QR, masuk dengan kode, rincian sekolah, tab yang tetap
sesudah Simpan, dan halaman Langganan. Akun superadmin laptop sudah dimatikan
kodenya lagi, jadi pemilik produk memindai QR dengan HP sendiri saat masuk
berikutnya. Tesnya di `DuaLangkahTest`, `KodeDuaLangkahTest`,
`Superadmin/LanggananTest`, `BanyakSekolahTest`, `BatasAkunTest`, dan
`BayarLanggananTest`.

## Perubahan 13 Oktober 2026: kode cadangan superadmin

Pemilik produk bertanya bagaimana kalau superadmin tidak bisa membuka
Google Authenticator. Jalan keluar satu satunya waktu itu perintah server, dan
pemilik produk memilih menambah kode cadangan sekali pakai supaya HP yang
hilang tidak langsung berarti membuka server. PRD bagian 12 sudah diperbarui.
Migrasinya `2026_10_13_000400_tambah_kode_cadangan_ke_pengguna`.

**Delapan kode sepuluh huruf, misalnya `hkrt4-8297m`,** dibuat
`KodeDuaLangkah::cadanganBaru` saat kode dari HP dinyalakan, dan bisa dibuat
ulang dari kartu Kode cadangan di Pengaturan superadmin. Halaman
`Superadmin/KodeCadangan.vue` menampilkannya sekali dengan tombol Salin. Di
layar masuk, tombol "HP tidak ada? Pakai kode cadangan" di `MasukKode.vue`
mengganti papan ketik dan isiannya. Hal yang gampang rusak:

1. **Yang disimpan hanya sidik HMAC-SHA256 dengan `APP_KEY`,** lewat
   `KodeDuaLangkah::sidikCadangan`, di kolom jsonb `dua_langkah_cadangan` yang
   `hidden`. Kode aslinya hanya lewat flash sesi `kode_cadangan` untuk satu
   permintaan, jadi memuat ulang halamannya mengalihkan ke Pengaturan.
   Mengganti `APP_KEY` membuat semua kode cadangan tidak berlaku.
2. **Satu isian untuk dua macam kode.** `DuaLangkahController::masuk`
   membaca 6 angka sebagai kode dari HP, selain itu sebagai kode cadangan.
   Tanda hubung, spasi, dan huruf besar diabaikan sidiknya. Pembatas
   `throttle:5,1,kode` dipakai bersama.
3. **Kode dicoret lewat satu `update` bersyarat** di `pakaiCadangan`, memakai
   `@> jsonb_build_array(?::text)`, bukan operator `?` yang bertabrakan
   dengan tanda isian PDO. Polanya sama dengan `pakai`.
4. **Pengaturan hanya menerima jumlah sisanya** (`sisaCadangan`), tidak
   pernah sidiknya. Kosong berarti belum dibuat, untuk akun yang menyalakan
   kode sebelum fitur ini.
5. **Masuk dengan kode cadangan tercatat di Jejak** (`kode_cadangan_dipakai`)
   dan membalas `pesan` sisa kodenya. Mulai sisa dua pesannya ikut menyuruh
   membuat kode baru.
6. **Tidak ada tombol Cetak,** karena `Utama.vue` belum punya gaya cetak dan
   bilah sampingnya ikut tercetak. Kotak kodenya `select-all`, dan Salin
   memakai clipboard yang hanya ada di HTTPS dan localhost.

Diperiksa lewat browser di 360 dan 1366 piksel: menyalakan kode dari HP,
halaman delapan kode, memuat ulang, masuk dengan kode cadangan berhuruf besar,
pesan Sisa 7, dan kartu di Pengaturan. Tesnya di `DuaLangkahTest` dan
`KodeDuaLangkahTest`.

## Perubahan 16 Oktober 2026: daftar nilai cetak

Pemilik produk minta guru bisa mencetak nilai siswa sesudah selesai memeriksa,
bentuknya mirip daftar hadir. Ia memilih empat hal: satu kelas satu lembar,
kolom Benar ikut (lama mengerjakan dan nilai berhuruf tidak dipilih), tombol
mati sampai esai selesai (boleh dicetak kapan saja tidak dipilih), dan tanda
tangan guru saja (kepala sekolah tidak dipilih). PRD 7.8 sudah diperbarui.
Tidak ada migrasi.

Tombol Cetak daftar nilai di kartu ringkasan `Guru/RekapNilai.vue`, alamatnya
`GET /guru/hasil/{paket}/cetak` (`HasilController::cetak`), halamannya
`resources/views/laporan-nilai.blade.php`. Hal yang gampang rusak:

1. **Kotak keterangan kembar dengan `daftar-hadir.blade.php`.** Kalau satu
   diubah, ubah yang lain. Kopnya tidak lagi kembar sejak kop daftar hadir
   dibuat lebih padat 28 November 2026.
2. **Kelas dibaca di tahun ajaran paket,** lewat kunci `kelas` yang ditambah ke
   `AnalisisButir::rekap`, bukan tahun ajaran aktif. Paket semester lalu tetap
   tercetak dengan kelas waktu ujiannya.
3. **Keterangan satu sumber dengan kolom CATATAN Excel,** lewat
   `RekapNilaiExcel::catatan` yang sekarang public. Siswa yang tidak
   mengumpulkan ditulis Tidak ikut ujian dan tidak ikut rata rata.
4. **Satu alasan tombol mati, `alasanBelumBisaCetak`,** dipakai prop
   `belumBisaCetak` dan alamat cetaknya. Isinya `KoreksiEsai::alasanBelumBisa`
   ditambah esai yang belum diberi skor, dengan kalimat sendiri karena paket
   tanpa esai juga ikut ditahan. Akibatnya ruang susulan yang jamnya belum
   lewat ikut menahan cetak, dan itu disengaja.
5. **Urut kelas lalu nama,** tanpa nilai tertinggi atau terendah, karena DESIGN.md
   melarang peringkat. Nomor mulai dari 1 di tiap kelas.
6. **Kolom Benar hilang sesudah jawaban dibuang,** sama dengan layar rekap.
7. Tiap kelas `.lembar` sendiri dengan `break-before: page`. Baris setinggi
   tulisannya, tanpa `--tinggi-baris`, karena tidak ada kolom tanda tangan.
   **Jarak sel 0,3 mm wajib tetap rapat.** Dengan 1 mm, kelas 36 siswa
   melempar keterangan dan tanda tangan sendirian ke lembar kedua. Ditakar
   lewat PDF Chrome tanpa layar: 40 siswa, empat di antaranya dua baris karena
   nama dan keterangan panjang, masih selembar bersama tanda tangan. Kalau kop,
   blok keterangan, atau ukuran huruf diubah, takar ulang.

Tesnya di `tests/Feature/Guru/LaporanNilaiTest.php`, `IsolasiSekolahTest`, dan
`PaketTerkunciTest`.

## Perubahan 16 Oktober 2026: soal yang sedang ditulis tersimpan di perangkat

Pemilik produk bertanya apakah tulis soal punya simpan otomatis, karena
jaringan sekolah sering mati. Soal yang sudah ditekan Soal selanjutnya memang
sudah di server, tetapi soal yang sedang diketik hilang kalau halamannya
tertutup, dan menekan tombol saat jaringan mati tidak memberi kabar apa pun.
Pemilik produk memilih soal yang sedang diketik aman di perangkat. Menumpuk
beberapa soal saat jaringan mati lalu mengirimnya sendiri ditawarkan dan tidak
dipilih. Penjelasan yang berhasil: soal yang sudah disimpan sudah masuk map di
kantor, soal yang sedang diketik masih kertas di meja guru, dan sekarang
kertasnya dijepit. PRD 7.2 sudah diperbarui. Tidak ada perubahan server.

Satu pintunya `resources/js/soal/draf.js`, diuji `tests/js/draf.test.js`,
dipakai `Komponen/TulisSoal.vue`. Kuncinya `draf-soal-{paket}` di
`localStorage`, satu draf per paket. Hal yang gampang rusak:

1. **Draf dibaca di `setup`, bukan `onMounted`,** lalu jadi isi awal
   `useForm`. Cerita yang sudah dihapus dibuang dari `stimulus_id`. Draf yang
   rusak jatuh ke lembar kosong lewat `try`, bukan menghentikan halaman.
2. **Gambar disimpan sebagai data URL,** dan `gambarBaru` serta
   `gambarCeritaBaru` sekarang data URL, bukan alamat blob. Satu nilai yang
   sama dipakai pratinjau dan draf, lalu `dariDataUrl` mengembalikannya jadi
   berkas untuk FormData. Kalau penyimpanan penuh, draf ditulis ulang tanpa
   gambar supaya tulisannya tetap selamat.
3. **Ditulis 500 ms sesudah berhenti mengetik,** dan yang masih menunggu
   langsung ditulis saat `visibilitychange` ke tersembunyi dan saat komponen
   dilepas. Android mematikan Chrome di latar tanpa kesempatan lagi.
4. **`onSuccess` menghapus draf saat itu juga,** bukan menunggu jeda. Kalau
   halamannya tertutup dalam setengah detik sesudah menyimpan, soal yang sama
   kembali sebagai draf dan tersimpan dua kali.
5. **`onNetworkError` mengembalikan false** supaya Inertia tidak
   meneruskannya sebagai galat, lalu menulis "Belum terkirim, jaringan
   terputus. Soal ini aman di perangkat ini." di tempat `yangKurang`. Tombol
   simpan `sm:shrink-0`, kalau tidak tulisan itu menjepitnya jadi dua baris.
6. **Draf yang dikembalikan ikut menahan Kirim,** karena `adaIsian` sudah
   membacanya. Pita kuning "Soal yang belum tersimpan dikembalikan." punya
   tombol Kosongkan yang lewat `tanya`.
7. **Ketiga tombol Keluar memanggil `buangSemuaDraf`:** `Utama.vue`,
   `Guru/Akun.vue`, dan `Perawatan.vue`. Tombol Keluar baru wajib ikut.
8. Halaman paket guru tetap tidak disimpan service worker, jadi membukanya
   saat jaringan mati tetap gagal. Drafnya muncul begitu halaman dibuka lagi
   saat jaringan kembali. Draf hanya di perangkat itu.

Diperiksa lewat browse di 1366 dan 360 piksel: soal bergambar kembali sesudah
dimuat ulang, server kedua di porta 8010 dimatikan lalu tombol ditekan,
tulisan terputus muncul dan isian tetap, server dinyalakan lagi lalu tombol
ditekan dan soal tersimpan sekali beserta gambarnya, dan Keluar membuang
drafnya. Tombol Kosongkan belum diklik lewat browser.

## Perubahan 16 Oktober 2026: waktu habis saat jaringan mati

Pemilik produk bertanya bagaimana layar siswa menangani jaringan putus dan HP
mati. Hampir semuanya sudah ditangani mesin ujian. Satu celah ditemukan dan
dibetulkan atas pilihan pemilik produk: waktu habis tepat saat WiFi mati. Dulu
`detik()` di `Siswa/Ujian.vue` mengumpulkan sekali saja di 00:00, pesannya
hanya tampil di jendela Kumpulkan yang tertutup, soal masih bisa diubah, dan
kalau WiFi pulih lebih dari semenit kemudian server membalas `waktu_habis`
sementara jawaban menit terakhir tertinggal di HP tanpa ada yang tahu. PRD 9.6
sudah diperbarui. Tidak ada perubahan server.

Hal yang gampang rusak:

1. **Denyut mengumpulkan sesudah waktu habis.** `putaran()` di
   `ujian/mesin.js` memanggil `kumpulkan` kalau `sisaDetik()` nol, selain itu
   `sinkron`. `kumpulkan` menaikkan `gagalBerturut`, jadi coba ulangnya ikut
   jeda 5, 10, 20, 40 detik beserta acakan, supaya 500 HP yang waktunya habis
   bersamaan tidak menyerbu server saat jaringan pulih. Denyut berhenti begitu
   `keadaan.selesai` atau `kodeBerhenti` terisi.
2. **Pindah ke layar selesai lewat `keadaan.selesai`,** di pendengar mesin,
   bukan di fungsi `kumpulkan` halaman, karena kumpulan yang diterima bisa
   datang dari denyut. Urutan PRD 9.6 tetap: `bersihkan` dulu, baru tanda
   selesai.
3. **Layar Waktu habis** muncul selama `sisa === 0` tanpa kode berhenti, dan
   menggantikan seluruh layar soal termasuk tanda air. Soal tidak bisa diubah
   lagi sesudah 00:00.
4. **Layar kode berhenti menyebut jawaban yang tertinggal** lewat
   `pesanTertinggal(isi.tertunda)` di `ujian/pesan.js`, untuk kode apapun.
   Jalan pulihnya Buka kembali lalu token, dan `gabungkan` di `mesin.mulai`
   mengirim jawaban itu. Jangan membuang jawaban yang belum terkirim di
   `berhenti`. Kalimat baru untuk siswa ditulis di `pesan.js` supaya ikut
   dijaga `tests/js/pesan.test.js`.

Diperiksa lewat browse di 360 piksel dengan server kedua porta 8010 dan ruang
yang jam selesainya beberapa detik lagi (`sampai_jam_sesi`): layar Waktu habis
muncul di 00:00 saat server mati, jaringan pulih dalam semenit langsung
terkumpul bersama jawabannya, dan jaringan pulih sesudah lewat semenit menulis
"Ada 1 jawaban yang belum terkirim. Panggil pengawas." Tesnya di
`tests/js/mesin.test.js` dan `tests/js/pesan.test.js`.

## Perubahan 16 Oktober 2026: soal yang sudah ditulis bisa diubah lagi

Pemilik produk minta nomor soal yang diklik memunculkan soal itu lagi supaya
bisa diubah. Ini menutup butir "Menyunting soal yang sudah ditulis" yang lama
tercatat belum dikerjakan. Pemilik produk memilih soal baru yang setengah jadi
disisihkan dulu, seperti kertas yang digeser ke samping meja. Dua pilihan lain
tidak dipilih: ditanya dulu lalu dikosongkan, dan wajib menyimpan soal baru
dulu. PRD 7.2 sudah diperbarui. Tidak ada migrasi.

Guru mengetuk nomor hijau di papan nomor atau baris di daftar soal. Formulir
berisi soal itu, label jadi "Ubah soal nomor 2", dan tombolnya Batal serta
Simpan perubahan. Pratinjau HP siswa yang dulu menampilkan soal tersimpan
secara baca saja sudah tidak ada, karena pratinjaunya kini mengikuti formulir.
Alamatnya `POST /guru/paket/{paket}/soal/{soal}`
(`Guru\PaketUjianController::ubahSoal`, `SoalDalamPaket::ubah`). Hal yang
gampang rusak:

1. **Diubah di barisnya sendiri, bukan versi baru.** Paket draf tidak pernah
   punya peserta, karena operator tidak bisa mengembalikan paket yang sudah
   dipakai, dan bank soal selalu menyalin. Soal yang dipakai paket lain atau
   sudah punya jawaban ditolak dengan `pesan`, dan itu hanya mungkin di data
   dari sebelum 29 September 2026. Jangan melonggarkan penjaga itu tanpa
   membuat versi baru sesuai aturan 4.
2. **Cerita tidak pernah dibaca dari kiriman.** `ubah` memakai
   `$soal->stimulus_id`. Cerita dan anggotanya diatur dari kartu
   `AturCerita.vue` di daftar soal sejak sore hari yang sama.
3. **Bobot `paket_soal` ikut ditulis ulang,** supaya PG yang diganti jadi
   esai bernilai 10 di Kirim dan `BobotOtomatis`.
4. **`hapus_gambar` wajib ada di isian awal `useForm`,** karena `data()`
   Inertia hanya membaca kunci yang ada sejak formulir dibuat. Gambar baru
   menang atas `hapus_gambar`, dan tanpa keduanya gambar lama tetap.
5. **Soal yang diubah dicatat lewat id di `PerakitanPaket.vue`, bukan urutan,**
   supaya tetap soal yang sama walaupun daftar disusun ulang. Soal yang
   dikeluarkan lepas sendiri dari formulir.
6. **Soal baru disisihkan di memori `TulisSoal`, draf perangkatnya tidak
   ditimpa.** `tulisDraf` berhenti selama `sisihan` terisi, dan jeda draf
   yang masih menunggu ditulis dulu sebelum disisihkan. Perubahan soal lama
   tidak disimpan di perangkat, jadi tulisan jaringan terputus tidak lagi
   menyebut aman di perangkat. `onSuccess` mengubah soal lama tidak boleh
   memanggil `simpanDraf(null)`, nanti draf soal baru ikut terhapus.
7. **Pindah soal atau Batal lewat `bolehPindah`,** yang membandingkan isian
   dengan saat soal dibuka lewat `JSON.stringify` dan menanyakan "Buang
   perubahan soal 2?" kalau berbeda. Sejak 21 November 2026 pindah nomor
   menawarkan Simpan dan hanya Batal yang menanyakan Buang, lihat bagian
   mengetuk nomor bukan berarti mengubah di akhir berkas.
8. **Kursor hanya dipasang mulai 640 piksel,** supaya papan ketik HP tidak
   langsung menutupi soal yang mau diperiksa.
9. **`lembarDariSoal` di `soal/lembar.js`** membaca kunci dan gembok dari
   urutan pilihan yang sudah urut huruf dari server.

Diperiksa lewat browse di 1366 dan 360 piksel di paket 10 database dev: buka
dari papan nomor dan dari daftar soal, Batal dengan perubahan memunculkan
kartu Buang, Batal tanpa perubahan langsung kembali, Simpan perubahan
tersimpan dengan kunci tetap, dan soal baru setengah jadi kembali utuh beserta
drafnya di perangkat. Soal yang dicoba adalah soal cerita, dan kartu
ceritanya tampil tanpa tombol. Teks soal 1 paket itu dikembalikan seperti
semula sesudahnya. Mengganti dan membuang gambar belum dicoba lewat browser,
hanya lewat tes. Tesnya di `tests/Feature/Guru/PaketUjianTest.php`,
`IsolasiSekolahTest`, dan `tests/js/lembar.test.js`.

## Perubahan 16 Oktober 2026: cerita dihubungkan sesudah ditulis

Pemilik produk tidak mau tombol "Selesai, soal berikutnya bukan soal cerita"
ada di dalam kartu cerita di formulir tulis soal, dan memilih dari tiga
pilihan: soal ditulis lepas dulu, lalu dihubungkan ke cerita dari daftar
soal. Dua yang tidak dipilih: satu kotak pilihan Cerita di atas formulir yang
bertahan untuk soal berikutnya, dan sakelar Soal cerita saja tanpa tombol
Selesai. Ini membatalkan keputusan 3 Oktober 2026 yang menulis cerita di
formulir supaya guru tidak perlu tiga langkah. PRD 7.3 sudah diperbarui.
Tidak ada migrasi.

Formulir tulis soal tidak punya urusan cerita lagi: sakelar, kotak cerita,
gambar cerita, kartu cerita yang menempel, dan tombol Selesai sudah dibuang,
jadi semua soal baru lahir lepas. Di daftar soal ada tombol Buat soal cerita
(hanya kalau masih ada soal lepas), dan tombol Tambah soal di judul cerita
berganti Ubah. Keduanya membuka `Komponen/AturCerita.vue`: kotak Cerita,
gambar cerita, lalu daftar soal berkotak centang. Alamatnya
`POST /guru/paket/{paket}/cerita` dan `POST /guru/paket/{paket}/cerita/{stimulus}`,
satu method `Guru\PaketUjianController::simpanCerita`, isinya
`SoalDalamPaket::aturCerita`. Hal yang gampang rusak:

1. **Hanya soal lepas dan anggota cerita itu yang boleh dicentang,** di kartu
   maupun di server. Kiriman yang menyebut soal cerita lain atau soal paket
   lain ditolak di `soal`, supaya layar yang basi tidak diam diam merampas
   soal cerita lain.
2. **Anggota lama yang tidak dicentang kembali jadi soal lepas,** lalu
   `UrutanSoal::rapikan` mengumpulkan soal satu cerita di tempat anggota
   pertamanya. Paling sedikit satu soal, karena cerita kosong dihapus lewat
   ikon tong sampah.
3. **Gambar cerita disimpan sesudah semua pemeriksaan lolos,** supaya
   kiriman yang ditolak tidak meninggalkan berkas yatim. Gambar baru menang
   atas `hapus_gambar`, sama dengan `SoalDalamPaket::ubah`. Pesan gambar
   dipakai bersama lewat `SoalDalamPaket::PESAN_GAMBAR`.
4. **`SoalDalamPaket::tulis` tetap menerima `stimulus_id`,** karena impor
   Excel membuat ceritanya sendiri lalu menunjuknya, begitu juga salinan bank
   soal. Yang dibuang hanya isian `cerita` dan `gambar_cerita` beserta
   `ceritaBaru()`.
5. **Kotak cerita di kartu ikut tempel rumus dan tempel gambar,** sama dengan
   formulir tulis soal, lewat `tempelTeks`.
6. **Draf soal di perangkat tidak lagi menyimpan cerita.** Draf lama yang
   masih membawa `cerita` atau `pakai_cerita` cukup diabaikan.

Nama cerita tetap dihitung dari semua baris `stimulus` paket itu, termasuk
cerita kosong yang soalnya sudah dikeluarkan. Paket 10 di database dev punya
dua cerita kosong seperti itu, jadi cerita yang terlihat bernama Cerita 3.
Belum diubah.

Diperiksa lewat browse di 1366 dan 360 piksel di paket 10: formulir tanpa
sakelar, dua soal lepas ditulis lalu dijadikan cerita, Ubah cerita menambah
dan melepas soal, dan soal cerita yang diubah menampilkan kartu ceritanya.
Data ujinya sudah dibuang lagi. Tesnya di `tests/Feature/Api/SoalCeritaTest.php`,
`PaketUjianTest`, `IsolasiSekolahTest`, dan `tests/js/draf.test.js`.

## Perubahan 28 Oktober 2026: buku nilai guru dan rapor wali kelas

Pemilik produk minta fitur semacam e-Rapor untuk wali kelas yang memakai nilai
dari aplikasi ini. Ini memperluas cakupan aplikasi, jadi PRD 3, 7.8, 11.5, 14,
dan 16 diperbarui dan ada bagian baru 7.11. Migrasinya
`2026_10_28_000100_tambah_buku_nilai_dan_rapor`, dan alasan tiap tabelnya di
`skema_database.sql` bagian 11. Ekspor ke e-Rapor Kemendikdasmen tetap
menunggu template.

Perumpamaan yang dipakai dengan pemilik produk: **buku nilai** adalah satu
mapel di satu kelas, misalnya Matematika XII DKV 1. Guru mengambilnya dari
rak, mengisinya, lalu menyerahkannya ke wali kelas lewat Kirim.

Keputusan pemilik produk, ditanyakan satu per satu: rapor dicetak dari
aplikasi ini dan nilainya juga dipindah ke e-Rapor resmi, nilai harian diketik
guru di beberapa kolom dan **kolom kosong dihitung nol**, bobot harian, UTS,
dan UAS ditetapkan guru per buku, guru mengambil bukunya sendiri, guru boleh
mengganti angka UTS dan UAS dengan angka aslinya tetap tercatat, buku yang UAS
siswanya kosong **tetap bisa dikirim**, kalimat capaian terisi dari tiga
rentang nilai (bawaan 85 dan 70, boleh diubah guru) dan bisa diganti per
siswa, wali kelas dipilih operator, ekskul diisi wali kelas dengan predikat
Sangat baik, Baik, Cukup, guru menekan Kirim dan wali kelas bisa Kembalikan,
ada rapor tengah semester dengan alur yang sama, tanda tangan kepala sekolah
dan tanggal diisi operator, siswa tidak melihat rapor di aplikasi, nilai
harian tanpa Excel, operator punya papan kemajuan, dan formatnya umum
Kurikulum Merdeka.

Satu menu baru untuk guru, **Nilai**, jadi nav bawah guru empat butir, lima di
hari mengawas. Operator mendapat butir **Rapor** di kelompok Ujian, dan menu
operator di 1366x720 masih muat tanpa terpotong (diukur 580 dari 580 piksel).

Hal yang gampang rusak:

1. **Rumus kembar di `App\Support\NilaiRapor` dan `resources/js/nilai.js`,**
   dengan contoh tes yang sama di `tests/Unit/NilaiRaporTest.php` dan
   `tests/js/nilai.test.js`. Layar memakai salinan JS supaya nilai akhir
   langsung berubah saat diketik. Yang masuk rapor selalu hitungan server.
2. **Rapor hanya membaca `nilai_rapor`,** salinan beku yang ditulis saat Kirim.
   Kirim tengah semester tidak mengunci buku, karena nilai harian berjalan
   terus. Kirim akhir semester mengunci lewat `dikirim_akhir_pada`, dan
   penulisan sesudahnya ditolak server lewat `tolakKalauTerkunci`, bukan hanya
   dimatikan di layar. Kembalikan menghapus salinan jenis itu.
3. **UTS dan UAS dibaca `NilaiRapor::nilaiUjian` lewat `DISTINCT ON`,** dari
   paket bermapel sama di tahun ajaran kelas itu siapapun pembuatnya, status
   dikumpulkan, pengumpulan terakhir menang. Nilai kosong berarti esai belum
   dikoreksi dan tertulis Menunggu koreksi esai. Tidak menunggu tanda
   dirilis. Angka pengganti ada di `nilai_buku`, tidak pernah menimpa
   `peserta_ujian`.
4. **`BukuNilai::$attributes` wajib sama dengan DEFAULT di skema.** Model yang
   baru dibuat tidak membaca ulang nilai bawaan database, dan tanpa itu
   bobotnya kosong sehingga nilai akhir terhitung kosong. Ini ketahuan dari
   tes rapor.
5. **Satu buku satu guru dijaga `UNIQUE (kelas_id, mapel_id)`.** `ambil`
   mengambil alih buku yang dilepas operator lewat `update` bersyarat
   `guru_id` kosong, lalu membuat buku di dalam `DB::transaction` supaya
   pelanggaran indeks unik tidak merusak transaksi luar di PostgreSQL. Sesudah
   itu pemegangnya dibaca ulang dan guru lain diberi tahu namanya.
6. **Isi nilai satu kolom sekali buka** (`Guru/BukuNilai.vue`), bukan tabel
   yang digeser ke samping. Enter turun ke siswa berikutnya, isiannya
   `type="text" inputmode="numeric"`, dan `saringAngka` membuang selain angka
   serta membatasi 100. Fokus otomatis hanya mulai 640 piksel.
7. **Simpan sendiri lewat antrean** di `nilai.js`: dikirim sekaligus 800 ms
   sesudah berhenti mengetik dengan `preserveState`, disimpan di
   `localStorage` kunci `draf-nilai-{buku}` sampai server menerima, dan
   `onNetworkError` mencoba lagi tiap sepuluh detik dengan pita kuning.
   `buangTerkirim` hanya membuang perubahan yang angkanya sama dengan yang
   dikirim. `buangSemuaDraf` di `soal/draf.js` sekarang membuang semua kunci
   berawalan `draf-`, termasuk draf nilai.
8. **Buku yang tidak bisa diubah selalu menampilkan Ringkasan** lewat
   `tabTampil`. Dulu tab Isi nilai tetap tampil sesudah Kirim akhir ditekan di
   halaman yang sama. Ketahuan lewat browse.
9. **Judul halaman buku berisi mapel dan kelas,** karena keterangan judul
   disembunyikan di HP dan guru yang memegang beberapa kelas harus tahu buku
   mana yang terbuka.
10. **Mapel yang belum dipegang dibaca dari `paket_kelas`** di
    `KemajuanRapor::untuk`, yaitu mapel yang punya paket untuk kelas itu tetapi
    belum punya buku. Tidak ada daftar mapel per kelas yang diisi operator.
    Satu pintu ini dipakai layar wali kelas dan papan operator.
11. **Cetak rapor menunggu semua buku terkirim dan tidak ada mapel yang belum
    dipegang,** lewat `KemajuanRapor::alasanBelumBisaCetak`, sama di tombol
    dan di alamat cetaknya.
12. **Kenaikan hanya disimpan di rapor akhir semester genap.** Kelas terakhir
    menulis Lulus: IX, XIII, dan XII kecuali sekolahnya punya kelas XIII.
13. **Kepala sekolah, NIP, dan kota di `sekolah.tampilan`,** tanggal rapor di
    `tahun_ajaran.tanggal_rapor_tengah` dan `tanggal_rapor_akhir`.
14. **`rapor.blade.php` satu siswa satu `.lembar`.** Kopnya kembar dengan
    `laporan-nilai.blade.php`. Ditakar lewat PDF
    Chrome tanpa layar: dua mapel muat selembar, 16 mapel dengan kalimat
    capaian tiga baris jadi dua halaman, kepala tabel terulang, dan tanda
    tangan tidak terbelah. Huruf sengaja tidak dikecilkan.
15. **Hapus mapel memeriksa buku nilai,** karena `buku_nilai.mapel_id` tanpa
    CASCADE. Sengaja NO ACTION, bukan RESTRICT, supaya `HapusSekolah` lewat
    CASCADE tetap jalan.
16. **`log_audit` tidak ditambah,** sesuai PRD 12.
17. **`isi` melewati perubahan yang tidak sah, bukan menolaknya,** yaitu siswa
    yang bukan anggota kelas dan kolom yang bukan milik buku itu. Ditemukan saat
    pemeriksaan bug hari yang sama: antrean basi di HP, misalnya kolom yang
    dihapus dari laptop, dulu dibalas 422 dan dikirim ulang tiap 800 ms
    selamanya. Layar juga membuang perubahan yang ditolak validasi lewat
    `onError`, mengirim paling banyak 200 sekali kirim, dan tidak menjalankan
    simpan otomatis di buku yang tidak bisa diubah.
18. **Kenaikan mengikuti jenjang di server.** Kelas terakhir hanya menerima
    Lulus dan Tidak lulus, kelas lain hanya Naik dan Tidak naik. Dulu kiriman
    langsung bisa menyimpan Naik untuk XII dan rapornya tercetak "Naik ke"
    tanpa kelas.
19. **Butir ekskul ditulis nama dan predikatnya saja,** bukan disebar utuh.
    Validasi Laravel sudah membuang kunci lain di tiap butir, dan itu sudah
    dibuktikan dengan membalik perbaikannya sebentar, jadi ini lapis kedua
    supaya tidak bergantung pada setelan itu. Tesnya
    `test_butir_ekskul_tidak_bisa_menunjuk_kelas_lain`.

Yang sengaja tidak dibuat: unggah nilai harian dari Excel, rapor di layar
siswa, peringkat kelas, dan pencatat siapa yang mengembalikan buku.

Diperiksa lewat browse di 360 dan 1366 piksel dengan data dev: operator
memilih wali kelas, mengisi kepala sekolah dan tanggal rapor, guru mengambil
buku, mengetik nilai, server porta 8010 dimatikan di tengah mengetik lalu
dinyalakan dan nilainya terkirim sendiri, Kirim tengah dan akhir, wali kelas
mengisi ketidakhadiran, catatan, dan ekskul, lalu mencetak ke PDF. Data
ujinya tertinggal di database dev: dua buku nilai XII DKV 1 milik Budi yang
sudah terkirim. Tesnya di `tests/Feature/Guru/BukuNilaiTest.php`,
`tests/Feature/Guru/RaporTest.php`, `tests/Feature/Operator/PapanRaporTest.php`,
`MapelKelasTest`, `BerandaTest`, `IsolasiSekolahTest`, `HapusSekolahTest`,
`tests/Unit/NilaiRaporTest.php`, dan `tests/js/nilai.test.js`.

## Perubahan 29 Oktober 2026: nama aplikasi bawaan

**Sekolah yang belum mengisi Nama aplikasi memakai nama aplikasi dari
Pengaturan superadmin,** bukan nama sekolahnya, atas permintaan pemilik produk
karena aplikasinya dijual ke banyak sekolah. Nama finalnya akan diketik pemilik
produk sendiri di Pengaturan superadmin, jadi bawaan di kode tetap "Ujian
Sekolah" (`Pengaturan::BAWAAN`). Beberapa calon nama ditawarkan (Tuntas,
Lembar, Ruang Ujian, dan lainnya) dan belum ada yang dipilih. PRD 7.10 sudah
diperbarui. Tidak ada migrasi.

Hal yang gampang rusak:

1. **Yang berubah hanya `merek.aplikasi`,** di `TampilanSekolah::merek`.
   `merek.nama` tetap nama sekolah, karena kepala bilah samping, bilah atas
   siswa, dan tulisan kecil di bawah judul layar masuk membacanya.
2. **`bawaan.nama_aplikasi` di halaman Pengaturan operator datang dari
   Pengaturan superadmin,** ditimpa di `Operator\PengaturanController`, bukan
   dari `TampilanSekolah::BAWAAN` yang tetap kosong. Dipakai placeholder kotak
   Nama aplikasi dan pratinjau layar masuk di `AturTampilanSekolah.vue`.
3. **`Pengaturan::lupakan()` dipanggil di `tests/TestCase.php`.** Pengaturan
   diingat statis sepanjang proses tes, jadi tanpa itu nama yang disimpan satu
   tes terbawa ke tes berikutnya dan tes yang mengharapkan "Ujian Sekolah"
   bergantung pada urutan jalan.

Tesnya di `tests/Feature/Operator/TampilanTest.php`.

## Perubahan 30 Oktober 2026: ulangan harian

Pemilik produk bertanya bagaimana aplikasi dipakai untuk ulangan harian tiap
bulan, padahal PRD bagian 2 menulis "Bukan ulangan harian". Dipaksa lewat
jalur UTS, operator harus mengunci dan menjadwalkan ratusan paket tiap bulan,
dan nilai ulangan yang dikumpulkan sesudah UTS menimpa nilai UTS di buku
nilai. Pemilik produk memilih empat hal dari pertanyaan berbentuk kejadian
(Bu Rina, Siti):

1. **Guru memegang ulangan harian sendiri:** menulis soal, menjadwalkan,
   membuka token di kelasnya. Lewat operator seperti UTS tidak dipilih.
2. **Nilainya masuk buku nilai sendiri** sebagai kolom harian dengan angka
   pengganti. Diketik guru sendiri tidak dipilih.
3. **Batalkan jadwal** selama token belum dibuka, lalu paket kembali draf.
   Tidak bisa diubah sama sekali tidak dipilih.
4. **Sakelar Siswa boleh melihat nilai diatur guru.** Tidak pernah tidak
   dipilih.

PRD 2, 3, 4, 7.3, 7.4, 7.11, 11.5, 11.6, dan 14 sudah diperbarui, dan ada
bagian baru 7.12. Migrasinya `2026_10_30_000100_tambah_ulangan_harian`,
hanya `kolom_nilai.paket_id`. Jenisnya cukup `UH` di
`paket_ujian.jenis_ujian` yang tanpa CHECK. Sebutannya selalu Ulangan harian
lewat `TampilanSekolah::sebutan`, tidak bisa diganti sekolah.

Alurnya: Paket baru jenis Ulangan harian, tulis soal, tombol Jadwalkan di
bilah bawah menuju `/guru/paket/{paket}/jadwal`
(`Guru\JadwalUlanganController`, `Pages/Guru/JadwalUlangan.vue`), pilih kelas,
tanggal, jam, dan durasi. Ruangnya bernama kelas itu dan `pengawas_id`-nya
guru itu, jadi menu Pengawasan muncul sendiri lewat
`HandleInertiaRequests::mengawasHariIni` dan wewenangnya sudah ada di
`WewenangPengawas::bolehMemantau`.

Hal yang gampang rusak:

1. **`PaketUjian::JENIS_UJIAN` tetap UTS dan UAS.** Daftar itu milik operator,
   setoran soal, dan `NilaiRapor::nilaiUjian`. Guru menerima
   `[PaketUjian::ULANGAN, ...JENIS_UJIAN]`, dengan UH di depan supaya bawaan
   `.at(-1)` di `PaketBaru.vue` tetap UAS.
2. **Satu pintu mengunci paket, `App\Support\KunciPaket`,** dipakai operator
   mengunci UTS dan guru menjadwalkan ulangan pertama. `alasanIsi` memeriksa
   paket kosong lalu `BobotOtomatis::periksa`. Pemeriksaan durasi tetap milik
   operator, karena guru mengisinya di formulir jadwal.
3. **Ruang ulangan dikenali lewat pesertanya,** `SesiUjian::adalahUlangan` dan
   scope `bukanUlangan`, tanpa kolom di `sesi_ujian`. Aman karena guru selalu
   membuat ruang baru, operator ditolak menumpang ke ruang ulangan di
   `simpanJadwal`, dan `Rule::exists` di `simpanJadwal` serta `tambahPeserta`
   menolak paket UH.
4. **Operator dibalas 404 untuk paket dan ruang ulangan** lewat
   `pastikanBoleh` di `Operator\PaketUjianController` dan
   `Operator\SesiUjianController`, dan daftar Paket ujian, Jadwal ujian,
   Jadwalkan, serta `BerandaOperator::paket` memakai `bukanUlangan()`.
   **Pengawasan sengaja tidak disaring**, supaya operator tetap bisa menolong.
   `Pengawas\SesiController::link` membalas 403 untuk ruang ulangan, karena
   link itu mengosongkan `pengawas_id` dan mencopot gurunya.
5. **Segel tidak diubah.** Paket yang sudah dijadwalkan tersegel bagi gurunya
   sampai jam ulangan. Halaman Jadwal tidak pernah membawa soal, jadi tidak
   memanggil `SegelPaket::catatPercobaan`, dan `Guru/PaketUjian.vue`
   menautkan ulangan yang bukan draf ke halaman itu. Jangan menambahkan soal
   ke prop halaman Jadwal.
6. **`simpan` dan `batal` mengunci baris paket dulu, baru ruang.**
   `BukaRuang` hanya mengunci ruang, jadi tidak ada kunci melingkar.
   Pelanggaran indeks unik ruang dan jam ditangkap di luar
   `DB::transaction`, sama dengan `BukuNilaiController::ambil`.
7. **Siswa yang tidak bisa dijadwalkan lagi** dihitung `sudah`: sudah mulai
   atau mengumpulkan, atau masih punya ruang berjalan atau terjadwal yang jam
   selesainya belum lewat. Yang tidak datang di ruang yang sudah ditutup bisa
   dijadwalkan lagi untuk susulan. Durasi hanya ditanyakan di jadwal pertama.
8. **`ajukan` menolak paket UH,** kalau tidak paketnya macet di meja operator
   yang tidak pernah melihatnya.
9. **Kolom ulangan dibuat `NilaiRapor::siapkanKolomUlangan`,** dipanggil
   `BukuNilaiController::lihat` **sebelum** `load('kolom')` dan `kirim`
   sebelum `alasanBelumKirim`. Syaratnya ada siswa kelas itu yang
   mengumpulkan, jadi ulangan yang belum terjadi tidak menurunkan rata rata
   harian. Lewat `insertOrIgnore` dengan indeks unik buku dan paket. Buku yang
   terkunci tidak bertambah kolom.
10. **Angka di `harian` untuk kolom ulangan adalah angka pengganti,** angka
    dari ulangan di `ulangan`. Rumusnya `nilaiHarian` kembar di `NilaiRapor`
    dan `resources/js/nilai.js`, dengan contoh yang sama di
    `tests/Unit/NilaiRaporTest.php` dan `tests/js/nilai.test.js`. PHP memakai
    penjumlahan larik, bukan `array_merge`, dan JS membaca `ulangan` lewat
    `Object.entries` karena larik kosong tiba sebagai `[]`.
11. **Esai ulangan yang belum dikoreksi menahan Kirim,** tidak seperti UTS
    yang bagiannya dilewati, karena kolom harian kosong dihitung nol.
12. **Kolom ulangan tidak bisa dihapus,** karena dibuat lagi begitu buku
    dibuka. Ganti nama tetap boleh. Sejak 25 November 2026 hanya ulangan
    buatan pemegang buku yang masuk, dan kolom ulangan guru lain yang
    terlanjur ada boleh dihapus, lihat bagian empat bug lama di akhir berkas.

Yang diterima dengan sadar dan belum dikerjakan: guru bisa membuka token
lebih awal dari jamnya, dan sesudah itu jadwalnya tidak bisa dibatalkan.
Satu paket untuk beberapa kelas di hari berjauhan membuat koreksi esai kelas
pertama menunggu kelas terakhir, sama dengan UTS.

Dugaan bahwa `tambahKolom` gagal di PostgreSQL karena `max` lewat relasi yang
berurutan ternyata keliru. Tes `test_kolom_baru_ditambah_di_ujung` lulus
tanpa perubahan apapun.

Diperiksa lewat browse di 360 dan 1366 piksel di server porta 8020 dengan
data uji yang sudah dibuang lagi: jadwalkan, batalkan, jadwalkan lagi, menu
Pengawasan, buka token dari HP guru, siswa masuk dengan token dan
mengerjakan, lalu kolom UH 30 Okt di buku nilai Matematika XII DKV 1. Buku
itu sempat dibuka kuncinya selama pemeriksaan dan sudah dikembalikan ke
tanggal kirim akhir semula. Database beta belum dimigrasi.

Tesnya di `tests/Feature/Guru/UlanganHarianTest.php`,
`tests/Feature/Operator/UlanganHarianOperatorTest.php`, `BukuNilaiTest`,
`IsolasiSekolahTest`, `tests/Unit/NilaiRaporTest.php`, dan
`tests/js/nilai.test.js`.

## Perubahan 11 November 2026: audit keamanan keempat

Pemilik produk minta seluruh aplikasi diaudit lewat skill security-audit.
Auditnya dihentikan sebelum selesai atas permintaan pemilik produk sendiri:
dua gelombang pemeriksa sudah jalan, tetapi pengujian ulang tiap temuan oleh
penguji terpisah belum. Gantinya, tiap perbaikan dimulai dengan tes yang merah
dulu di kode lama. Laporannya ditulis sebagai audit sebagian di luar repo.
Pemilik produk memilih empat kelompok dari lima. PRD 12 sudah diperbarui.
Tidak ada migrasi.

**Ujian dan nilai.** Hal yang gampang rusak:

1. **Kumpulkan yang membawa jawaban lebih baru dari yang tersimpan dibalas
   `sudah_dikumpulkan`,** kalau pesertanya sudah dikumpulkan pengawas atau
   Tutup sesi. Dulu dibalas berhasil, lalu HP menghapus jawaban yang tidak
   pernah dinilai. Sekarang jawabannya tetap di HP dan layar menyebut jumlah
   yang tertinggal, jalannya Buka kembali. Kiriman ulang yang versinya sudah
   tersimpan tetap dibalas berhasil, supaya Kumpulkan tetap idempoten.
   Pembandingnya `PenerimaJawaban::adaYangBelumTersimpan`.
2. **Tahap `mulai` di `PesertaUjianAktif` satu transaksi,** dan baris peserta
   dibaca `lockForUpdate` di `lewatTokenRuangan`. Dua ketukan Mulai yang
   bertabrakan dulu bisa mengirim soal berbeda dari yang dinilai. Pemeriksaan
   tetap di middleware, sesuai aturan 3.
3. **Perbaiki kunci hanya untuk paket `terkunci` dan `selesai`,** dan menolak
   soal yang dipakai lebih dari satu paket. `aturCerita` dan `hapusCerita`
   ikut menolak soal bersama lewat `SoalDalamPaket::adaYangDipakaiPaketLain`.
   Soal bersama hanya ada di data dari sebelum bank soal menyalin.
4. **Segel terbuka dari jadwal yang ruangnya sudah dibuka,** lewat
   `whereNotNull('sesi_ujian.token_dibuka_pada')` di `SegelPaket`. Dulu
   operator bisa membuat jadwal bertanggal lampau, membaca soal tanpa
   tercatat, lalu menghapus jadwalnya. Fixture tes yang membuat paket sudah
   diujikan wajib mengisi kolom itu, seperti `BukaRuang` sungguhan.
5. **Catatan `lihat_paket_terkunci` menyimpan `asal` dari `Sec-Fetch-Site`,**
   supaya tautan jebakan dari situs lain bisa dibedakan dari guru yang
   sengaja membuka.

**Akun dan masuk.** Hal yang gampang rusak:

1. **Kode dari HP superadmin berlaku per sesi.** `WajibDuaLangkah` menuntut
   tanda `dua_langkah_lulus` di sesi, berisi `KodeDuaLangkah::sidikSesi` dari
   rahasia akun. Dulu sesi kata sandi saja di perangkat lain ikut lolos begitu
   kode dinyalakan. Tanda yang tidak cocok lagi, misalnya sesudah kode
   dimatikan dari server, langsung mengeluarkan sesinya. Halaman penyiapan
   memakai `dua-langkah:penyiapan`. `nyalakan` menolak akun yang sudah punya
   kode, lalu menghapus sesi lain akun itu, begitu juga
   `ujian:matikan-dua-langkah` yang ikut mengosongkan `remember_token`.
   Penghapusan sesi hanya jalan dengan penyimpan sesi `database`. Tes yang
   masuk sebagai superadmin memakai `sebagaiPemilikLulusKode` di
   `DuaLangkahTest`.
2. **Kata sandi operator dari superadmin 16 huruf acak** lewat
   `KataSandiKartu::operator()`. Dulu memakai pola guru yang hanya sekitar
   seratus ribu kemungkinan.
3. **Satu akun hanya diperiksa satu percobaan masuk sekaligus,** lewat
   `Cache::add` kunci `:sedang` selama 10 detik di `LoginController::store`,
   dan hitungan gagal lewat `Cache::increment`. Bukan `Cache::lock`, karena
   kunci database membatalkan transaksi PostgreSQL di tes. Dulu permintaan
   serentak sama sama lolos sebelum jedanya tercatat.
4. **Formulir Keterangan sekolah tidak menyalakan sekolah arsip.**
   `SekolahController::update` membuang `aktif` selama `diarsipkan_pada` terisi.

**Beban server.** Hal yang gampang rusak:

1. **Ketiga pembaca Excel berhenti di `ImporSiswa::BATAS_BARIS`, 5000 baris,**
   lewat `ImporSiswa::barisTerakhir` yang dihitung sekali sebelum loop. Satu
   sel terisi di baris 8000 dulu membuat berkas 6 KB dibaca 25 detik.
2. **Impor soal dan salin bank merapikan urutan sekali per kiriman,** lewat
   `SoalDalamPaket::tulis(..., rapikan: false)` lalu `UrutanSoal::rapikan`.
   Simpan impor soal paling banyak 300 soal, impor siswa 3000, impor guru 500,
   karena keduanya memakai `set_time_limit(0)`.
3. **Template soal guru hanya xlsx,** dan `BacaTemplateSoal` dipatok ke
   pembaca Xlsx. Pembaca xls membuka gambar lewat GD sebelum batas sisinya
   diperiksa. Impor siswa dan guru tetap menerima xls karena tidak membaca
   gambar. Pemilih berkas di layar tetap menerima xls, servernya yang menolak
   dengan kalimat yang menyuruh memakai xlsx.
4. **`/bayar/kabar` menolak kiriman di atas 16 KB, memotong `merchant_ref` di
   log jadi 64 huruf, dan dibatasi `throttle:60,1,kabar`.**

**PC lab dipakai bergantian.** Hal yang gampang rusak:

1. **Riwayat Inertia dienkripsi hanya lewat HTTPS,** lewat
   `Inertia::encryptHistory($request->secure())` di `HandleInertiaRequests`,
   dan `Inertia::clearHistory()` di `LoginController::destroy` sesudah
   `invalidate`. Di HTTP biasa selain localhost browser tidak punya
   `crypto.subtle`, dan Inertia berhenti pindah halaman kalau enkripsinya
   dinyalakan. Akibatnya laptop yang melayani lewat HTTP di jaringan sekolah
   tidak terlindungi dari tombol Kembali. Belum dilihat di alamat HTTPS
   sungguhan, karena server uji di laptop memakai HTTP.
2. **Halaman Masuk membuang semua kunci `draf-`** lewat `buangSemuaDraf`.
   Akibatnya guru yang sesinya habis lalu masuk lagi kehilangan soal yang
   belum disimpan di perangkat itu. Diterima, karena draf berisi kunci
   jawaban dan PC lab dipakai bergantian.
3. **Service worker hanya menyimpan `/storage/soal/` yang diminta layar
   `/siswa/ujian`,** dibaca dari `clientId`. Permintaan tanpa `clientId`
   tetap disimpan seperti dulu, supaya gambar ujian di perangkat lama tidak
   hilang saat jaringan mati. Nama simpanan naik ke `ujian-v2` supaya gambar
   guru yang terlanjur tersimpan ikut terhapus, jadi pasang di luar jam ujian.
4. **`/up` rute sendiri di `routes/web.php` yang membalas teks `OK`,** tanpa
   kelompok web supaya pemantau tidak membuat baris sesi. Wajib di atas
   alamat masuk sekolah, yang kalau tidak menelan `/up`. Halaman bawaan
   Laravel memuat skrip CDN pihak ketiga tanpa versi tetap.

Diperiksa lewat browse di server porta 8020: `/up` membalas teks tanpa kuki,
draf di localStorage hilang begitu halaman Masuk dibuka sedangkan `papan-rumus`
tetap, dan gambar soal yang diminta dari halaman Masuk tidak masuk Cache
Storage sementara aset `/build/` tetap tersimpan. Gambar yang diminta layar
ujian belum dilihat lewat browser.

**Ditunda dan perlu keputusan pemilik produk:**

1. ~~Ulangan harian guru lain masuk buku nilai yang bukan miliknya dan bisa
   menahan Kirim.~~ Dikerjakan 25 November 2026, lihat bagian empat bug lama
   di akhir berkas. `KemajuanRapor::untuk` ternyata tidak perlu diubah,
   karena hanya membaca mapel dari paket.
2. Buku nilai yang dilepas operator tetap mencetak nilai beku pemegang lama.

Jeda masuk di jaringan bersama, proses PHP yang tertahan gagal masuk, dan CVE
dependensi sempat ada di daftar ini dan dikerjakan di hari yang sama, lihat
bagian berikutnya.

Tesnya di `KumpulkanOlehPengawasTest`, `KumpulkanUjianTest`, `MulaiUjianTest`,
`AnalisisButirTest`, `tests/Feature/Guru/SoalBersamaTest.php`,
`PaketTerkunciTest`, `BankSoalTest`, `DuaLangkahTest`, `BatasAkunTest`,
`MasukTest`, `ArsipTest`, `tests/Feature/BatasBarisImporTest.php`,
`ImporSoalTest`, `ImporSiswaTest`, `ImporGuruTest`, `BayarLanggananTest`, dan
`tests/Feature/HalamanUpTest.php`.

## Perubahan 11 November 2026: jeda masuk di jaringan bersama dan CVE dependensi

Tiga sisa audit keamanan keempat, dikerjakan atas permintaan pemilik produk di
hari yang sama. PRD 12 sudah diperbarui. Tidak ada migrasi.

**Perangkat yang pernah berhasil masuk diberi kuki penanda `perangkat_masuk`,**
berisi nomor acak perangkat dan sidik sha1 username yang pernah berhasil masuk
di situ, paling banyak 20, yang terakhir di depan. Gagal masuk dari perangkat
yang dikenal akunnya dihitung dengan kunci `perangkat:{id}`, bukan IP. Dulu
teman satu wifi sekolah yang sengaja salah ketik username orang lain bisa
menahan akun itu 60 detik terus menerus, karena satu sekolah keluar lewat satu
IP. Perumpamaannya kartu "perangkat dikenal": yang memegangnya antre di loket
sendiri.

**Gagal masuk lebih dari 100 per menit dari satu IP ditolak sebelum kata sandi
dicocokkan,** angka pilihan pemilik produk dari tiga (300 dan tanpa batas tidak
dipilih). Tiap gagal masuk menahan satu proses PHP sekitar 0,4 detik lewat
Timebox Laravel di dua `Auth::attempt`, dan username yang berganti tiap kali
tidak pernah kena jeda, jadi satu IP bisa memenuhi seluruh proses server semua
sekolah. Yang diterima dengan sadar: siswa yang membanjiri dari wifi sekolah
membuat perangkat yang belum dikenal di sekolah itu ikut ditolak sampai semenit.

Hal yang gampang rusak:

1. **Perangkat yang dikenal akunnya tidak dihitung batas per IP.** Itu satu
   satunya yang membuat batas ini aman dipasang di sekolah yang keluar lewat
   satu IP. Kukinya dikunci `EncryptCookies`, jadi jangan dimasukkan ke
   pengecualian enkripsi kuki.
2. **Kuki satu akun tidak berlaku untuk akun lain.** Yang dicocokkan sidik
   username yang diketik, bukan sekadar ada kukinya.
3. **Kukinya ditulis sebelum cabang kode dari HP superadmin,** karena kata
   sandinya sudah terbukti benar.
4. **Batas per IP dicatat lewat `RateLimiter::hit` hanya saat gagal.** Masuk
   yang berhasil tidak dihitung, jadi 500 siswa yang masuk bersamaan di pagi
   ujian tidak mendekati batasnya.
5. **`ujian:bersihkan-cache` tiap malam pukul 01.30** menghapus baris cache
   yang kedaluwarsa. Penyimpan cache database hanya menghapusnya kalau kuncinya
   dibaca lagi, dan username asal dari percobaan gagal tidak pernah dibaca
   lagi. Laravel tidak punya penyapu untuk penyimpan database.
6. **Tes yang mengirim banyak percobaan masuk menyetel
   `auth.timebox_duration` jadi 0** di `JedaMasukTest`. Kata sandinya wajib
   8 huruf ke atas, kalau tidak ditolak validasi sebelum dihitung dan tesnya
   lulus kosong. Itu sempat terjadi.

**CVE dependensi diperiksa lewat internet.** `npm audit` menemukan 7, semuanya
alat pengembangan dan pembuat aset (Vite, Vitest, happy-dom, concurrently,
source-map-js), tidak ada yang terkirim ke perangkat. Dibetulkan lewat
`npm audit fix` dan happy-dom naik ke versi besar 21, yang hanya dipakai tes
JS. `composer audit --locked` menemukan 9 di `symfony/http-foundation`,
`http-kernel`, `mime`, `routing` (8.1.6 dan 8.1.7 jadi 8.1.10 sampai 8.1.11)
dan `league/commonmark` (2.10.1 jadi 2.10.7), dibetulkan lewat
`composer update` paket itu saja dengan `--with-dependencies`. Keduanya
sekarang 0. Composer tidak terpasang di laptop ini, jadi `composer.phar`
resmi diunduh ke scratchpad, sidiknya dicocokkan dengan yang diterbitkan
getcomposer.org, lalu dijalankan dengan `C:\php84\php.exe`. Server mendapat
versi baru lewat `composer install` dan `npm ci` di `deploy/pasang.sh`.

Tesnya di `tests/Feature/JedaMasukTest.php` dan `MasukTest`. Tes banjir sudah
dibuktikan merah dengan melonggarkan batasnya ke 1000 sebentar.

## Perubahan 12 November 2026: menu Guru hanya guru

Pemilik produk bertanya kenapa menu Guru berisi akun operator. Halamannya
dulu bernama "Guru dan operator", mencampur keduanya, dan operator bisa
membuat, mematikan, serta mereset kata sandi operator lain. Itu menyimpang
dari PRD bagian 3, yang memberi operator akun guru saja dan akun operator ke
superadmin. Pemilik produk memilih mengikuti PRD. Dua pilihan lain tidak
dipilih: tetap campur tetapi dipisah dua judul, dan sekadar mengganti nama
menunya. Tidak ada migrasi.

Hal yang gampang rusak:

1. **`StafController` hanya mengenal guru.** `pastikanGuru` membalas 404 untuk
   operator, termasuk akun operator yang sedang masuk. `store` selalu membuat
   guru dan mengabaikan `peran`, `identitas`, serta `kata_sandi` dari
   kiriman lama. Jangan mengembalikan pilihan peran di formulir Tambah guru.
2. **Kata sandi operator sendiri lewat kartu Akun saya** di paling bawah
   Pengaturan (`Komponen/AturAkunSaya.vue`, `id="akun"`), alamatnya
   `PUT /operator/akun/kata-sandi` (`Operator\AkunController::kataSandi`).
   Wajib kata sandi lama, dan memanggil `Auth::login` dengan remember sesudah
   menyimpan, sama dengan `Guru\AkunController`. Dulu satu satunya jalan ke
   sana adalah baris dirinya di daftar Guru.
3. **Nama, username, dan email operator tidak bisa diubah dari layar
   manapun sekarang.** Dulu lewat baris dirinya di daftar Guru. Tab Operator
   superadmin hanya menambah, mengganti kata sandi, dan menyalakan atau
   mematikan. Surel bukti bayar tetap diketik di kartu Langganan. Kalau
   pemilik produk butuh mengganti nama operator, tambahkan di tab superadmin,
   bukan di layar operator.

Tesnya di `tests/Feature/Operator/StafTest.php`,
`tests/Feature/Operator/AkunTest.php`, dan `BatasAkunTest`.

**Di hari yang sama daftarnya jadi tabel** seperti Excel, atas permintaan
pemilik produk: No, Nama, Username, Kata sandi, Mapel, Wali kelas, Paket,
Status, dengan empat penyaring (cari nama atau username, wali kelas, mapel,
status). Di HP tabelnya tertumpuk lewat `.tabel-hp`. Hal yang gampang rusak:

1. **Guru apa dibaca sendiri, bukan diisi operator.** Mapel dari gabungan
   `buku_nilai` (lewat kelas) dan `paket_ujian` di tahun ajaran aktif, wali
   kelas dari `kelas.wali_kelas_id` di tahun aktif, di `StafController::index`
   dengan tiga query untuk semua guru. Diisi operator ditawarkan dan tidak
   dipilih, karena membatalkan keputusan 3 Oktober 2026 menghapus pengampu.
   Guru yang belum memegang buku nilai atau membuat paket tertulis strip.
2. **Kata sandi tidak ikut saat halaman dibuka.** Baris hanya membawa
   `sandi_tersimpan`. Kata sandinya lewat prop `sandi` yang
   `Inertia::optional` dari `?lihat=`, dimuat `router.reload({ only: ['sandi'] })`
   saat ikon mata diketuk, pola yang sama dengan `detail` di bank soal. Hanya
   guru sekolah itu. Jangan menambahkan `kata_sandi_kartu` ke isi `daftar`.
   **Ikon mata baru berganti di `onSuccess`,** sesudah kata sandinya tiba, dan
   tombolnya mati selama memuat. Dulu ikon langsung berganti selagi menunggu,
   pemilik produk mengetuk lagi, dan ketukan kedua menutupnya. Kata sandi yang
   sudah diambil diingat di `sandiDiketahui`, jadi membuka lagi tidak bertanya
   ke server. Tulisannya `font-mono` berlebar tetap `min-w-[15ch]` supaya kolom
   di kanannya tidak bergeser saat titik berganti kata sandi.
3. **Penyaring di `resources/js/guru.js`,** diuji `tests/js/guru.test.js`.
   Pilihan mapel hanya mapel yang muncul di data.
4. **Nomor urut di HP tertulis "No 1"** lewat `data-label`. Menyembunyikannya
   dengan `max-sm:hidden!` tidak bisa, karena `!important` di lapisan
   komponen `.tabel-hp` menang atas `!important` di lapisan utilitas.

Tesnya di `tests/Feature/Operator/DaftarGuruTest.php`.

## Perubahan 12 November 2026: impor mata pelajaran dari Excel

Atas permintaan pemilik produk, mata pelajaran bisa ditambah lewat Excel
dengan template yang simpel tanpa banyak teks. Kolomnya NAMA, KODE, JURUSAN,
sama dengan formulir, pilihan pemilik produk dari tiga. NAMA dan JURUSAN saja
dengan kode buatan sistem, dan NAMA saja, tidak dipilih. PRD bagian 15 sudah
diperbarui. Tidak ada migrasi.

Tiga langkah seperti impor guru di `/operator/mapel/impor`
(`ImporMapelController`, `App\Support\ImporMapel`, `App\Support\TemplateMapel`,
`Pages/Operator/ImporMapel.vue`). Tombol Impor dari Excel ada di samping
Tambah mata pelajaran. Hal yang gampang rusak:

1. **Template polos.** Judul di baris 1, isi mulai baris 2
   (`TemplatePolos::BARIS_MULAI`), tanpa petunjuk dan tanpa baris contoh.
   Keterangan singkat ada di lembar kedua Cara mengisi, lihat bagian
   berikutnya.
2. **Kolom dikenali lewat judulnya** di `ImporMapel::baca`, bukan letaknya.
3. **JURUSAN wajib jurusan yang ada di data kelas,** dicocokkan tanpa peduli
   huruf besar lalu disimpan dengan ejaan kelasnya, karena mapel jurusan
   dicocokkan persis dengan `kelas.jurusan`. Daftarnya satu sumber
   `ImporMapel::jurusan`, dipakai juga `pilihanJurusan` di formulir mapel.
   Daftar pilihan di template ada di lembar tersembunyi `Daftar jurusan`
   tanpa pesan penolakan, jadi salah ketik ditangkap layar periksa.
4. **Kode yang terdaftar atau kembar dilewati, bukan ditolak,** tanpa peduli
   huruf besar, seperti NISN dan nama guru.
5. **Alamat `mapel/impor` wajib di atas `mapel/{mapel}`** di `routes/web.php`.

Tesnya di `tests/Feature/Operator/ImporMapelTest.php`.

## Perubahan 12 November 2026: template siswa, guru, dan mapel polos

Pemilik produk minta semua template dan impor dibuat sesimpel mungkin dengan
keterangan cara mengisi yang ringkas. Ditanya dua hal dan memilih: keterangan
di **lembar kedua "Cara mengisi"**, bukan satu baris di atas judul dan bukan
komentar sel, dan **template soal guru tidak disentuh**. PRD bagian 15 sudah
diperbarui. Tidak ada migrasi.

Template siswa, guru, dan mapel sekarang satu bentuk lewat
`App\Support\TemplatePolos`: judul kolom di baris 1, isi mulai baris 2, tanpa
petunjuk, tanpa baris contoh, dan tanpa kolom NO. Siswa `NISN | NAMA | KELAS |
JURUSAN`, guru `NAMA`, mapel `NAMA | KODE | JURUSAN`. Hal yang gampang rusak:

1. **Pembaca mencari baris judul lewat `TemplatePolos::baca`,** di 20 baris
   pertama, bukan membaca dari baris tetap. Judul dikenali tanpa peduli huruf
   besar dan tanpa keterangan dalam kurung, jadi `JURUSAN (boleh kosong)` di
   template lama tetap JURUSAN.
2. **Berkas template lama tetap terbaca.** Judulnya di baris 7 dengan baris
   contoh di baris 8, jadi kalau judul ditemukan di baris 7 isinya dibaca mulai
   baris 9 (`BARIS_JUDUL_LAMA`). Tanpa itu baris contoh Budi Santoso dan Siti
   Rahma ikut jadi akun. Kolom NO di berkas lama guru tetap dibaca supaya baris
   bernomor dengan nama kosong tetap dilaporkan.
3. **Berkas tanpa judul wajib ditolak** dengan kalimat "Berkas ini bukan
   template guru. Unduh templatenya lalu salin isinya ke sana." Pemeriksaan
   panjang berkas `ImporSiswa::barisTerakhir` tetap dipanggil lebih dulu,
   supaya berkas raksasa ditolak sebelum dicari judulnya.
4. **Lembar Cara mengisi berisi tiga sampai lima baris pendek.** Jangan
   memindahkan petunjuk kembali ke lembar data.
5. Layar impor menulis "Isi mulai baris 2." kalau berkasnya kosong.

Tesnya di `ImporSiswaTest`, `ImporGuruTest`, `ImporMapelTest`, dan
`BatasBarisImporTest`.

## Perubahan 12 November 2026: layar penuh dan bunyi keluar halaman

Pemilik produk bertanya kenapa layar ujian tidak penuh dan papan pantau tidak
berbunyi saat siswa pindah tab. Keduanya belum pernah dibuat. Dipilih dari
pertanyaan: layar penuh yang lepasnya ikut terhitung, bunyi beserta tanda
merah di kartu, dan kabar keluar dikirim saat itu juga. Yang tidak dipilih:
layar penuh tanpa dihitung, tanda tanpa bunyi, dan kabar yang tetap ikut denyut.
PRD 11.2, 11.4, dan 12 sudah diperbarui. Server tidak berubah, tidak ada
migrasi, alamat API tetap tujuh.

Hal yang gampang rusak:

1. **Layar penuh lewat `resources/js/ujian/layarPenuh.js`,** yang membaca
   bentuk biasa dan awalan `webkit` karena Chrome lama di HP siswa hanya
   mengenal awalan itu. `dengarkan` hanya memasang satu peristiwa, karena
   Chrome baru mengirim keduanya dan satu kali keluar terbaca dua kali.
   Diuji `tests/js/layarPenuh.test.js`.
2. **Ketukannya di layar soal, bukan tombol Mulai ujian di beranda.** Tombol
   itu wajib `window.location.href`, dan layar penuh lepas setiap halaman
   berganti. Karena itu `Siswa/Ujian.vue` mulai dengan kartu Mulai mengerjakan,
   dan sesudah lepas kartu Kembali ke layar penuh. Soal dan tanda air tidak
   digambar selama kartu tampil. Tanpa merah dan tanpa kata gagal.
3. **Browser yang menolak tidak menampilkan kartunya lagi** lewat
   `layarPenuhDitolak`, supaya siswa di WebView aplikasi lain tidak terjebak.
   Browser tanpa layar penuh (iPhone) tidak berubah sama sekali.
4. **Satu kejadian tidak dihitung dua kali.** Pindah aplikasi bisa memicu
   `visibilitychange` dan lepas layar penuh sekaligus, jadi keduanya lewat
   `catatKeluar` di halaman yang mengabaikan kejadian kedua dalam 2 detik.
   Lepas layar penuh hanya dihitung kalau halamannya masih terlihat, dan
   tidak dihitung sesudah selesai atau waktu habis.
5. **Kabar keluar dikirim saat itu juga** dari `catatKeluar` di
   `ujian/mesin.js`. Jeda 10 detik yang sempat menahannya dibuang di hari yang
   sama, karena sejak keluar halaman mengunci, keluar berikutnya tidak dihitung
   sampai pengawas mengizinkan. Lihat bagian kunci keluar halaman di bawah.
6. **Muat pertama papan pantau tidak berbunyi.** `keluarBaru` di
   `resources/js/keluarHalaman.js` hanya membandingkan dengan penyegaran
   sebelumnya. Diuji `tests/js/keluarHalaman.test.js`.
7. **`siapkanBunyi` di `resources/js/bunyi.js` wajib dari ketukan,** karena
   browser menolak suara dari halaman yang belum disentuh. Sakelar Bunyi
   sudah dibuang 13 November 2026, alarmnya selalu nyala, lihat bagian alarm
   keluar halaman di akhir berkas. Bunyinya oscillator, tanpa
   berkas suara. **Alarmnya sirene keras 10 detik,** permintaan pemilik produk
   di hari yang sama: gelombang kotak bergantian 960 dan 640 Hz tiap 0,25
   detik, gain 0,9, dijadwalkan sekaligus lewat `setValueAtTime`. Siswa kedua
   yang keluar selagi berbunyi memulai ulang sirene, tidak menumpuknya. Sudah
   dilihat dan pindah halaman memanggil `hentikanBunyi`. Kerasnya tetap
   dibatasi volume HP pengawas.
8. **Cincin merah kartu dibaca dari `orang.terkunci` di `BarisPeserta.vue`,**
   kunci dari server, bukan garis kiri yang sudah ditolak 9 Oktober 2026. Pita
   "baru saja keluar halaman" dan bunyinya hanya milik `PapanPantau.vue`, lewat
   `ditandai` di halaman itu. Semua siswa hari ini dan Cari peserta tidak
   berbunyi, tetapi ikut menampilkan lencana Terkunci.
   **Siswa yang terkunci paling atas di daftar** sejak 22 November 2026,
   permintaan pemilik produk, lewat pembanding pertama di `sortBy`
   `KeadaanPeserta::daftar`, jadi ketiga layar itu ikut. Nomor urut tidak
   berubah karena dari `nomorUrut`. Begitu Izinkan lanjut ditekan, siswanya
   turun lagi. Tesnya `test_yang_terkunci_keluar_halaman_paling_atas` di
   `PengawasTest`.
9. Papan pantau tidak menyegar selama tab tersembunyi, jadi sirene hanya
   terdengar kalau layar HP pengawas menyala. Sejak 13 November 2026 HP
   pengawas di latar dikabari lewat notifikasi, lihat bagian alarm keluar
   halaman di akhir berkas.

Diperiksa lewat browse di 360 piksel di server porta 8020 dengan ruang uji
sementara yang sudah dihapus lagi: kartu Mulai mengerjakan, masuk layar penuh,
lepas layar penuh langsung mengirim sinkron dan server mencatat satu kali,
lalu papan pantau operator dengan sakelar menyala memanggil oscillator, pita
merah, dan cincin kartu dalam satu penyegaran. Paket 10 sempat dikunci untuk
uji itu dan sudah kembali draf. Belum dicoba di HP Android sungguhan: lepas
layar penuh lewat tombol kembali, bunyi di HP pengawas, dan satu kali pindah
aplikasi terhitung satu. Tesnya di `tests/js/layarPenuh.test.js`,
`tests/js/keluarHalaman.test.js`, dan `tests/js/mesin.test.js`.

## Perubahan 12 November 2026: kunci keluar halaman

Pemilik produk minta siswa yang ketahuan keluar halaman tidak bisa langsung
lanjut, tetapi menunggu konfirmasi pengawas. Ini sengaja membatalkan sebagian
PRD 12 tentang tanpa hukuman otomatis. Sudah ditunjukkan bahwa layar yang mati
sendiri dan telepon masuk ikut mengunci, dan pemilik produk tetap memilih:
kunci dengan layar ditahan menyala, pemicunya pindah aplikasi atau tab dan
lepas layar penuh, HP terbuka sendiri sesudah diizinkan tanpa siswa mengetik,
dan siswa dari rumah ikut terkunci dengan operator yang membuka. Yang tidak
dipilih: tanpa kunci, kunci tanpa menahan layar, hanya pindah aplikasi, siswa
mengetik token lagi, dan siswa dari rumah tidak dikunci. PRD 9.5, 11.2, 11.4,
dan 12 sudah diperbarui. Migrasinya
`2026_11_12_000100_tambah_terkunci_ke_peserta_ujian`.

**Membukanya lewat alamat izinkan masuk ulang yang sudah ada, jadi alamat API
tetap tujuh.** Tombol Izinkan lanjut mengosongkan `token_sesi` dan
`terkunci`. Kiriman HP berikutnya dibalas `token_salah`, dan HP yang terkunci
membaca itu sebagai tanda diizinkan lalu memanggil `mulai` sendiri dengan
`token_ruang`. Sebelum diizinkan, `mulai` ditolak `sesi_pindah` oleh
`PesertaUjianAktif` yang sudah ada. Hal yang gampang rusak:

1. **`peserta_ujian.terkunci` diisi server** di `Api\UjianController::sinkron`
   begitu `keluar` lebih besar dari yang tersimpan, dan dikosongkan
   `izinkanMasukUlang` serta `bukaKembali`. `KeadaanPeserta::daftar` hanya
   mengirimnya untuk siswa `mengerjakan`. Tandanya di server supaya papan
   pantau yang dimuat ulang dan layar operator tetap tahu siapa yang menunggu.
2. **`token_ruang` dan `terkunci` di catatan sesi IndexedDB,** ditulis
   `mesin.mulai`. Memuat ulang halaman tetap terkunci.
   **HP yang tidak bisa masuk sendiri meminta token ruang,** lewat
   `keadaan.perluToken` dan `bukaDenganToken`, dengan isian di layar terkunci
   dan kalimat `PESAN_PERLU_TOKEN`. Terjadi kalau `token_ruang` tidak ada,
   yaitu siswa yang mulai sebelum perubahan ini, atau kalau `mulai` dibalas
   `token_salah` karena operator membuka lagi ruang yang ditutup dengan token
   baru. Ditemukan pemilik produk di beta sore hari yang sama: siswa yang mulai
   15.42 dibuka kembali 16.13 dan tertahan selamanya. Selama `perluToken`,
   denyut tidak memanggil `mulai` lagi supaya `batas:mulai,10` tidak
   habis oleh token basi.
3. **`bukaKunci` di `ujian/mesin.js` dipanggil hanya kalau `token_salah` dan
   sedang terkunci,** dari `sinkron` dan `kumpulkan`. Sesudah `mulai` ia
   memanggil `muatDariPerangkat`, jadi objek mesin dibuat sebagai `const mesin`
   sebelum dikembalikan. Jawaban yang belum terkirim ikut lewat `gabungkan`.
4. **Selama terkunci denyutnya 4 detik dan selalu mengirim**
   (`JEDA_TERKUNCI_DETIK`), sekitar 15 kali semenit di bawah
   `batas:sinkron,20`. Sejak 18 November 2026, dulu 10 detik di bawah 10
   semenit, karena pemilik produk melihat siswa harus memuat ulang sesudah
   diizinkan. **HP yang terkunci tidak ikut jeda gagal yang memanjang** (5
   sampai 40 detik), dan **`sesi_pindah` saat HP terkunci mencoba masuk tidak
   menghentikan mesin**, HP tetap terkunci dan mencoba lagi. HP yang tidak
   terkunci dan dikalahkan HP lain tetap berhenti. Kalau pembatasnya diubah,
   takar ulang. `catatKeluar` menjadwal ulang denyut
   yang sedang berjalan, kalau tidak pertanyaan pertama sesudah terkunci masih
   menunggu jeda 20 detik yang lama. `matikan` mengosongkan `denyut` supaya
   mesin yang belum dinyalakan tidak ikut dijadwalkan.
5. **Keluar lagi selama terkunci tidak dihitung,** supaya alarm pengawas tidak
   berbunyi berulang untuk siswa yang sama.
6. **Siswa dari rumah yang terkunci hanya dibuka operator,** lewat
   `WewenangPengawas::bolehIzinkanDariRumah` di `izinkanMasukUlang`, dan
   tombolnya di `BarisPeserta.vue` hanya digambar untuk operator.
7. **Layar terkunci di `Siswa/Ujian.vue` tanpa tombol,** di rantai template
   sesudah waktu habis dan sebelum kartu layar penuh. Kalimatnya
   `PESAN_TERKUNCI` dan `LANGKAH_TERKUNCI` di `ujian/pesan.js`, dijaga
   `pesan.test.js`. Waktu tetap berjalan selama terkunci. Sore hari yang sama
   pemilik produk menilai versi pertamanya terlalu polos, jadi isinya dari
   atas: Soal dikunci dan jam, ikon `gembok` di bulatan `merek-50`, judul
   Panggil pengawas, kotak `merek-700` berisi nama dan kelas supaya pengawas
   yang mendekat tahu siapa yang dicarinya di papan pantau, tiga langkah
   bernomor, lalu jumlah soal terjawab dengan titik tersimpan di bawah. Tanpa
   merah, tanpa gerak, dan tanpa warna tembus seperti `white/80`, karena
   layar ujian dijaga tenang dan Chrome lama belum mengenal `color-mix`.
8. **Layar ditahan menyala lewat `navigator.wakeLock`,** diminta saat halaman
   siap dan setiap halaman terlihat lagi, dibungkus `try`. Hanya di https dan
   Chrome yang cukup baru. Laptop yang melayani lewat http di jaringan sekolah
   tidak mendapatkannya, jadi di sana layar yang mati sendiri tetap mengunci.
   Sejak 30 November 2026 lewat `resources/js/ujian/layarMenyala.js` yang
   meminta lagi tiap detik, lihat bagian pemeriksaan kecurangan siswa di akhir
   berkas.

Diperiksa lewat browse di 360 piksel di server porta 8020 dengan ruang uji
sementara yang sudah dihapus lagi: lepas layar penuh mengunci dan server
mencatat `terkunci`, memuat ulang tetap terkunci, sesudah izin dari server
soal muncul lagi sendiri dengan token perangkat baru, dan papan pantau operator
menampilkan lencana Terkunci, cincin merah, dan tombol Izinkan lanjut yang
membuka kuncinya. Paket 10 sempat dikunci untuk uji itu dan sudah kembali
draf. Belum dicoba di HP Android sungguhan lewat https: layar tetap menyala
dan pindah aplikasi mengunci. Tesnya di `tests/Feature/Api/KunciKeluarTest.php`,
`tests/js/mesin.test.js`, dan `tests/js/pesan.test.js`.

## Perubahan 13 November 2026: jurusan dan agama per siswa

Pemilik produk minta guru dan operator memilih sasaran lewat centang jenjang,
jurusan, dan agama. Ditanya beberapa kali karena gambarannya berubah: sekolah
pemilik produk punya **satu kelas berisi beberapa jurusan** (X TLM/DKV/SPA),
dan ujian agama berjalan di kelas yang sama pada jam yang sama dengan soal
berbeda. Keputusannya: jurusan dan agama menempel di siswa, agama dari kolom
AGAMA Excel, enam agama resmi, operator menandai mapel agama seperti mapel
jurusan, mapel umum selalu satu kelas penuh, halaman Siswa tetap satu kelas,
dan buku nilai serta rapor ikut. PRD 7.1, 7.3, 7.4, 7.11, dan lampiran
template sudah diperbarui. Migrasinya
`2026_11_13_000100_jurusan_dan_agama_per_siswa`, yang mengisi jurusan siswa
lama dari kelas terakhirnya.

Contoh yang membuat pemilik produk bingung dan perlu dihindari: lab yang muat
32 siswa. Ujian di sekolahnya tidak di lab. Centang per kelas di Jadwalkan
ujian akhirnya dibuat tanpa pemilik produk sempat memahaminya, jadi
tunjukkan layarnya sebelum dianggap selesai.

Hal yang gampang rusak:

1. **Satu pintu `App\Support\SasaranMapel`:** `saring` untuk kueri siswa,
   `berlaku` untuk siswa yang sudah dimuat, `ringkasKelas` satu query untuk
   jumlah siswa per jurusan dan agama tiap kelas, `jumlahCocok`, dan
   `jurusanSekolah`. Kembarannya `jumlahCocok` dan `sasaranMapel` di
   `resources/js/mapel.js`. Paket baru, jadwal operator, jadwal ulangan, buku
   nilai, dan rapor semuanya membaca dari sini. Jangan membandingkan
   `kelas.jurusan` dengan `mapel.jurusan` lagi.
2. **`kelas.jurusan` hanya isi awal.** Siswa yang jurusannya dikosongkan di
   formulir atau Excel mengikuti jurusan kelasnya. Kelas baru dari impor hanya
   diberi jurusan kalau seluruh barisnya satu jurusan.
3. **Kesalahan "jurusan kelas ditulis berbeda" di impor sudah dibuang,**
   karena kelas campuran itu sah.
4. **Siswa terdaftar dilengkapi, bukan ditimpa.** `lengkapi` di
   `ImporSiswa::periksa` hanya berisi jurusan atau agama yang masih kosong.
   `simpan` mengembalikan `['baru', 'dilengkapi']`.
5. **Mapel paling banyak satu sasaran** lewat `prohibits:jurusan` di
   `MapelController::periksa`. Kotak Kategori di `Operator/Mapel.vue`
   memakai satu nilai `jurusan:DKV` atau `agama:Islam` lewat computed
   `kategori`. Pilihan jurusan dari `jurusanSekolah`, jadi jurusan yang hanya
   tertulis di siswa juga bisa dipilih.
6. **Kelas tujuan wajib punya siswa yang cocok,** di
   `Guru\PaketUjianController::store` dan `BukuNilaiController::ambil`, dengan
   pesan "X DKV 2 tidak punya siswa Kristen.". Mapel umum tidak diperiksa.
7. **Rinci jadwal operator tetap peringatan, bukan larangan.** Siswa yang
   tidak cocok tidak ikut Pilih semua dan Ambil rentang, tetapi bisa
   dicentang sendiri, sama dengan aturan kelas tujuan.
8. **Buku nilai lewat `NilaiRapor::siswa`,** dipakai `baris`, `isi`, dan
   `capaian`. `kirim` ikut karena membaca `baris`. `KemajuanRapor` tidak
   diubah, jadi cetak rapor tetap menunggu semua buku kelas itu.
9. **Rapor menyaring buku per siswa lewat `berlaku`,** dan mapel agama tetap
   kelompok Umum.
10. **Kotak centang lewat `Komponen/Centang.vue` dan kelas `.centang` di
    `app.css`.** Keadaan nyala lewat kelas `centang-nyala`, bukan `:has`,
    karena Chrome lama. Centang terkunci sudah dibuang sore hari yang sama,
    lihat bagian Untuk siapa di bawah.
11. **Jenjang terpilih disimpan sendiri** lewat model `tingkat` di
    `Komponen/PilihSasaran.vue`, bukan dibaca dari kelas yang tercentang,
    supaya daftar kelas tidak hilang saat kelas terakhir dilepas.
12. **Halaman Siswa pindah kelas dengan `preserveState`** supaya centang
    tidak hilang, dan pindah sendiri ke kelas pertama yang masih tampil
    kalau kelas yang terbuka ikut tersaring.

Yang belum dikerjakan: ulangan harian guru di kelas campuran memakai nama
kelas sebagai ruang, jadi Agama Islam dan Agama Kristen di kelas yang sama
pada jam yang sama ditolak sebagai bentrok. Kartu ujian dan papan pantau
belum menyebut jurusan atau agama.

Jurusan dicocokkan sama persis, jadi "DKV" dan "Desain Komunikasi Visual"
terbaca dua jurusan. Kelas XII DKV 1 di data dev berjurusan tulisan panjang,
dan saat uji browse siswa berjurusan DKV tampil di sebelahnya sebagai centang
terpisah. Sekolah perlu menyeragamkan tulisannya lewat Excel atau formulir.

Diperiksa lewat browse dengan kelas X TLM/DKV/SPA sementara yang sudah
dihapus lagi: Paket baru di 360 piksel untuk mapel Agama Kristen, dan halaman
Siswa di 1366 piksel dengan centang Islam. Jadwalkan ujian, buku nilai, dan
cetak rapor hanya lewat tes. Tesnya di `tests/Feature/SasaranMapelTest.php`,
`ImporSiswaTest`, `SiswaKartuTest`, `MapelKelasTest`, `PaketBaruTest`,
`SesiUjianTest`, `UlanganHarianTest`, `BukuNilaiTest`, `RaporTest`,
`PesanSalahTest`, dan `tests/js/mapel.test.js`.

## Perubahan 13 November 2026: alarm keluar halaman selalu nyala dan sampai ke latar

Pemilik produk melaporkan alarm keluar halaman tidak berbunyi, sangat telat,
pita merah tidak muncul, dan sakelar Bunyi lupa. Ia memilih: alarm selalu
nyala tanpa sakelar, penyegaran yang ringan tetapi cepat, layar HP pengawas
ditahan menyala, dan alarm tetap sampai saat pengawas membuka aplikasi lain
lewat notifikasi HP (Web Push) tanpa pustaka. Hanya papan pantau satu ruang,
bukan Semua siswa hari ini. Realtime lewat websocket ditolak karena butuh
proses server tambahan yang dilarang PRD bagian 5. PRD 11.4 dan 12 sudah
diperbarui. Migrasinya `2026_11_13_000200_tambah_notifikasi_pengawas`.

Penyebab utama pita tidak muncul ada di HP siswa: `catatKeluar` menunggu tulis
IndexedDB dulu baru mengirim, dan Chrome Android membekukan halaman begitu
siswa pindah aplikasi, jadi kabarnya baru berangkat saat siswa kembali. Kalau
siswa lama di aplikasi lain, papan pantau tidak pernah menandainya.

Hal yang gampang rusak:

1. **Kabar keluar berangkat sebelum `await` apapun** di `catatKeluar`
   (`ujian/mesin.js`), sebagai kiriman sinkron khusus `{ perubahan: [], keluar }`
   dengan `keepalive: true` lewat parameter keempat `kirim`. Tanpa jawaban,
   jadi aman berjalan bersama sinkron yang masih di jalan. Jangan
   mengembalikannya ke `sinkron()` biasa, yang pulang kosong selama
   `sedangKirim`. Tesnya di `tests/js/mesin.test.js`.
2. **Papan pantau bertanya ringkas tiap 5 detik** lewat `?ringkas=1` di alamat
   `pantau` yang sudah ada, jadi alamat API tetap tujuh. Balasannya hanya
   `penanda` dari `KeadaanPeserta::penanda`, satu query agregat. Daftar
   lengkap diambil kalau penandanya berubah, gagal dibaca, atau tiap putaran
   keenam (`perluSegarPenuh` di `keluarHalaman.js`), karena keadaan terputus
   dan angka terjawab tidak ikut penanda. Beranda Pengawasan dan Semua siswa
   hari ini ikut tiap 5 detik sejak 2 Desember 2026, lihat bagian layar
   pengawasan operator tiap 5 detik di akhir berkas.
3. **Alarm tanpa sakelar dan tanpa tombol.** `siapkanBunyi` dipanggil di
   setiap `click` dan `keydown` di fase tangkap, bukan sekali, karena konteks
   suara jatuh ke `suspended` sesudah HP terkunci. **Wajib `click`, bukan
   `pointerdown`:** di layar sentuh Chrome baru menganggap ketukan sebagai
   izin bunyi saat jari diangkat. Versi pertama memakai `pointerdown` dan
   kartu kuning Nyalakan alarm, dan pemilik produk menilai kartu itu masih
   sakelar, jadi kartunya dibuang di hari yang sama. Izin notifikasi diminta
   di `bukaSesi`, atau di ketukan pertama kalau ruangnya sudah berjalan saat
   halaman dibuka (`mintaIzinNotifikasi`, sekali per halaman). `bunyikan`
   membangunkan konteks yang jatuh dulu. Kunci `bunyi-pantau` di
   `localStorage` tidak dibaca lagi.
4. **Satu satunya kelas yang mengenal Web Push adalah
   `App\Support\NotifikasiPengawas`,** ditulis sendiri: enkripsi isi RFC 8291
   dan tanda tangan VAPID RFC 8292 lewat OpenSSL. Dijaga contoh resmi RFC 8291
   lampiran A di `tests/Unit/NotifikasiPengawasTest.php`. Kalau satu byte
   salah, layanan push menerima kirimannya tetapi HP membuangnya diam diam.
5. **Alamat langganan hanya dari layanan push yang dikenal** (`LAYANAN`,
   https, tanpa port dan tanpa user). Server mengirim ke alamat pemberian HP
   pengawas, yang bisa orang luar sekolah, jadi tanpa ini server bisa disuruh
   mengirim ke jaringan dalam. Kunci HP diperiksa `kunciSah`.
6. **Alamat simpan `POST /pengawas/sesi/{sesi}/notifikasi`** di kelompok
   `/pengawas`, bukan `/api`, dan memeriksa `bolehMemantau` sebelum isian.
   Barisnya per ruang di tabel `notifikasi_pengawas` (model
   `LanggananNotifikasi`, karena nama `NotifikasiPengawas` sudah milik kelas
   pendukungnya). Wewenang diperiksa lagi tiap mengirim, jadi pengawas yang
   linknya diganti tidak dikabari. Balasan 404 dan 410 menghapus barisnya.
7. **Pemicunya hanya saat `terkunci` berubah dari false ke true** di
   `Api\UjianController::sinkron`, lewat `defer()` supaya HP siswa tidak ikut
   menunggu layanan push. Tes wajib `withoutDefer()`.
8. **Kunci VAPID di `.env`,** `NOTIFIKASI_KUNCI_PUBLIK` dan
   `NOTIFIKASI_KUNCI_RAHASIA` dalam base64url mentah, dari
   `php artisan ujian:buat-kunci-notifikasi`. Kosong berarti mati, dan
   `phpunit.xml` mengosongkannya. Laptop Windows butuh
   `NOTIFIKASI_OPENSSL_CONF=C:/php84/extras/ssl/openssl.cnf`, kalau tidak
   `openssl_pkey_new` gagal. Sudah diisi di `.env` dan `.env.production`.
9. **Service worker `pekerja-ujian.js` punya penangan `push` dan
   `notificationclick`.** Tiap kabar diberi tag sendiri supaya siswa kedua
   tidak menimpa yang pertama tanpa bunyi, dan jendela yang terbuka dikabari
   lewat `postMessage` supaya papan pantau langsung menyegar. Mengetuk
   notifikasi memfokuskan papan pantau ruang itu atau membukanya.
10. **Layar HP pengawas ditahan menyala** lewat `navigator.wakeLock` di
    `PapanPantau.vue`, disalin dari layar ujian. Hanya lewat https. Sejak 30
    November 2026 lewat modul yang sama dengan layar ujian,
    `resources/js/ujian/layarMenyala.js`, yang meminta lagi tiap 15 detik.

Diperiksa lewat browse di 360 piksel di server porta 8020 dengan ruang uji
sementara yang sudah dihapus lagi: tanpa sakelar, tanya ringkas tiap sekitar
6 detik, dan pita merah muncul 2,4 detik sesudah hitungan keluar siswa naik.
Browse tanpa layar tidak menampilkan kotak izin notifikasi. **Belum dicoba di
HP Android sungguhan lewat alamat beta https:** izin notifikasi, notifikasi
yang tiba saat pengawas membuka WA, ketuk notifikasi membuka papan pantau, dan
kabar keluar `keepalive` saat siswa pindah aplikasi. Tesnya di
`tests/Unit/NotifikasiPengawasTest.php`,
`tests/Feature/Pengawas/NotifikasiKeluarTest.php`, `PengawasTest`,
`IsolasiSekolahTest`, `tests/js/mesin.test.js`, `tests/js/bunyi.test.js`, dan
`tests/js/keluarHalaman.test.js`.

## Perubahan 13 November 2026: ruang yang lewat tertutup tiap menit dan Waktu habis

Pemilik produk melihat ruang X Farmasi A 14.30 sampai 15.15 di beta masih
tertulis Sedang berjalan pukul 22.12, dengan satu siswa tertahan
`mengerjakan` tanpa nilai. Penutup otomatis hanya jalan tiap jam tepat dan
hanya selama penjadwal menyala, dan sore itu laptopnya sempat mati. Pemilik
produk memutuskan ruang yang lewat waktunya tertutup sendiri walaupun tidak
ada yang membuka halaman, dan selama jeda sejam lencananya Waktu habis. PRD
7.6.1 sudah diperbarui. Tidak ada migrasi.

Hal yang gampang rusak:

1. **`ujian:tutup-sesi-lewat` tiap menit dengan `withoutOverlapping(10)`** di
   `routes/console.php`. `schedule:work` memanggil `schedule:run` baru tiap
   menit, jadi jadwal baru langsung terpakai tanpa memulai ulang beta. Jeda
   sejam `TutupSesi::JEDA_MENIT` tidak berubah. Tesnya mencocokkan ekspresi
   `* * * * *` di `TutupSesiLewatTest`. Kuncinya 10 menit sejak 29 November
   2026, lihat bagian audit ketujuh di akhir berkas.
2. **`jalankan.bat` ikut menyalakan penjadwal,** jendela bernama sama dengan
   milik `beta.bat` supaya `matikan.bat` ikut mematikannya. Dulu database dev
   tidak pernah menutup ruang sendiri.
3. **Lencana Waktu habis lewat kunci `waktu_habis`,** dari
   `TutupSesi::waktuHabis`, yaitu `berjalan` dan akhir tugasnya sudah lewat.
   Dipakai daftar Jadwal ujian, beranda Pengawasan, dan jadwal ulangan
   harian. `status` sengaja tetap `berjalan`, supaya tombol dan token selama
   jeda sejam tetap jalan. Memakai `akhirTugas`, bukan `jadwal_selesai`,
   supaya ruang yang dibuka lagi dan siswa yang dibuka kembali tidak ikut
   tertulis Waktu habis.

Diperiksa di beta: ruang itu tertutup dan siswanya dikumpulkan dalam semenit
oleh penjadwal yang sedang menyala. Lencana dilihat lewat browse di 360 dan
1366 piksel dengan ruang uji sementara yang sudah dihapus lagi.

## Perubahan 13 November 2026: centang semua di daftar hadir

Atas permintaan pemilik produk, daftar hadir sebelum Buka sesi punya satu
tombol yang bergantian **Centang semua** dan **Hapus semua centang**, di baris
"Siswa 10" di atas daftar (`alihSemua` di `PapanPantau.vue`). Kartu siswa tetap
bisa diketuk utuh satu per satu. Di hari yang sama bilah bawah Buka sesi
dibungkus `mx-auto max-w-2xl`, karena isi celah `kaki` mengikuti lebar halaman
`max-w-7xl` dan tombolnya terlempar jauh ke kiri dari daftar hadir di layar
lebar. Tidak ada perubahan server.

**Sejak 16 November 2026 daftar hadir mulai kosong,** atas permintaan pemilik
produk supaya pengawas benar benar melihat tiap siswa, lihat bagian di akhir
berkas.

## Perubahan 13 November 2026: alamat gambar tanpa nama domain

Logo sekolah tampil rusak di beta. Penyebabnya `url` cakram `public` di
`config/filesystems.php` disusun dari `APP_URL`, yang di `.env.production`
beta bernilai `https://localhost`, jadi HP yang membuka alamat tunnel diminta
mengambil gambar dari dirinya sendiri. Gambar soal kena hal yang sama, karena
`GambarSoal::url` dan `TampilanSekolah::merek` sama sama memakai
`Storage::disk('public')->url`. Sekarang `url` cakram itu `/storage` saja,
jadi gambar selalu ikut alamat yang sedang dibuka. **Jangan dikembalikan ke
`APP_URL`.** Tidak ada yang memakai alamat gambar di luar browser, misalnya
surel atau berkas Excel. Diperiksa dengan mengambil logo beta lewat porta 8010.

## Perubahan 13 November 2026: Untuk siapa dirapikan dan kelas tujuan bisa diubah

Pemilik produk bertanya bagaimana guru mengarahkan paket ke siswa tertentu,
dan minta tampilan serta alurnya dirapikan. Ia memilih jenjang jadi tombol
pilih satu seperti Jenis ujian (tetap kotak centang tidak dipilih), dan kelas
tujuan tampil di halaman paket dengan tombol Ubah selama paket draf (tampil
saja, dan tidak perlu, tidak dipilih). PRD 7.3 sudah diperbarui. Tidak ada
migrasi. Alamat baru `PUT /guru/paket/{paket}` (`PaketUjianController::ubah`).

Paket baru sekarang dua kartu berjudul, Untuk siapa lalu Ujian, dengan
tombol Buat paket di celah `kaki` bersama jumlah siswa dan kelas. Alasan tombol
mati ditulis kecil di sebelahnya, pola tombol Kirim, bukan lagi jadi tulisan
tombolnya. **Urutan kartu Untuk siapa: Jenjang, Mata pelajaran, Kelas,** atas
koreksi pemilik produk di hari yang sama karena jenjang yang dipilih pertama
dulu duduk di bawah mapel. Kotak mapel lewat celah bawaan PilihSasaran. Hal
yang gampang rusak:

1. **Satu komponen `Komponen/PilihSasaran.vue`** untuk Paket baru dan kartu
   `Komponen/UbahKelasTujuan.vue`. Model `kelasIds` dan `tingkat`, dan
   `jumlahSiswa` diekspos untuk bilah bawah Paket baru (`ringkasan` false).
2. **Di HP jenjang tiga kotak sebaris bertulisan X, XI, XII,** dengan "Kelas"
   `sr-only sm:not-sr-only`. "Kelas XII" utuh terlipat sendirian ke baris kedua
   di 360 piksel.
3. **Sasaran berupa Lencana "Hanya siswa Kristen" di samping judul Kelas.**
   Centang terkunci beserta prop `terkunci` dan `.centang-kunci` sudah dibuang.
   Jumlah siswa di tiap baris kelas tidak mengulang sasarannya.
4. **Server satu aturan lewat `aturanKelas`, `PESAN_KELAS`, dan
   `periksaKelas`,** dipakai `store` dan `ubah`, dan pilihan kelas lewat
   `pilihanJenjang`, dipakai `baru` dan `lihat`. Kelas `ubah` dibaca dari tahun
   ajaran paketnya, bukan tahun aktif.
5. **`pilihanKelas` di halaman paket adalah `Inertia::optional`,** dimuat
   `router.reload({ only: ['pilihanKelas'] })` saat Ubah diketuk, supaya halaman
   paket tidak menghitung siswa semua kelas tiap dibuka. `untuk` selalu ikut.
6. **Jenis ujian tidak bisa diubah,** karena ketentuannya diwarisi saat paket
   lahir. Penjaganya `tolakKalauBukanDraf`. Mapel bisa diubah sejak 21
   November 2026, lihat bagian mapel paket draf di akhir berkas.
7. **Nama ikut berganti jenjang hanya kalau masih nama buatan sistem** saat
   kartu Ubah dibuka, aturan yang sama dengan Paket baru.
8. **Semua jenjang selalu tampil,** karena dipilih sebelum mapel. Yang
   disaring sasaran hanya kelasnya, dan jenjang tanpa siswa yang cocok
   menulis "Belum ada siswa Kristen di Kelas X". Sekolah dengan satu jenjang
   langsung terpilih. Mengganti mapel sesudah jenjang dipilih mencentang
   ulang semua kelas yang cocok.
9. **`pilihJenjang` menghitung kelasnya dari jenjang yang diketuk,** bukan dari
   `kelasTampil`, karena model `tingkat` baru berganti sesudah halaman induk
   menerimanya. Tanpa itu jenjang yang terpilih sendiri tidak mencentang
   apa apa.
10. **`Centang.vue` memakai `:checked` dan `@change`, bukan `v-model`.**
    Arahan v-model checkbox menyetel keadaan awal sesudah dipasang, jadi kelas
    yang muncul lalu langsung dicentang dalam satu putaran (mapel agama ke
    mapel umum) bergambar kosong padahal bingkainya biru dan ikut terkirim.
    Ketahuan lewat browse.

Diperiksa lewat browse di 320, 360, dan 1366 piksel dengan kelas, siswa
Kristen, dan mapel Agama Kristen sementara yang sudah dihapus lagi: Paket baru,
buat paket ulangan harian, kartu Ubah ganti ke jenjang XI dan namanya ikut,
lalu tampilan baca saja. Tesnya di `PaketBaruTest` dan `IsolasiSekolahTest`.

## Perubahan 16 November 2026: PG kategori

Jenis soal keempat atas permintaan pemilik produk: **satu soal satu
pernyataan, dijawab Benar atau Salah.** Dipilih dari pertanyaan: tulisan
pilihan selalu Benar dan Salah (guru boleh mengganti tidak dipilih), di HP
siswa bertumpuk seperti PG (dua tombol berjajar tidak dipilih), bobot sama
dengan PG (setengah PG tidak dipilih), dan template Excel keempat langsung
dibuat. Satu soal berisi beberapa pernyataan seperti AKM sempat ditanyakan
dan pemilik produk memilih satu pernyataan. Beberapa pernyataan dari satu
bacaan cukup lewat soal cerita. PRD 7.2, 7.7, dan bagian 15 sudah diperbarui.
Migrasinya `2026_11_16_000100_tambah_jenis_soal_kategori`, hanya nilai enum
`kategori` di `jenis_soal`.

Soalnya disimpan sebagai soal pilihan dengan dua baris `pilihan_soal`, urutan
0 Benar dan 1 Salah, keduanya `tetap`. Karena itu penilaian, paket untuk
perangkat, layar siswa, analisis butir, lembar jawaban, dan bank soal tidak
diubah sama sekali. Hal yang gampang rusak:

1. **Satu pintu `PenulisSoal::tulis`** menulis Benar dan Salah beserta
   gemboknya untuk `kategori`, apapun isi kiriman. Ketik, impor, dan salin bank
   semuanya lewat sana. `PenulisSoal::PILIHAN_KATEGORI` dipakai juga pembaca
   template dan daftar pilihan KUNCI di template.
2. **Urutan Benar dulu dijaga `tetap`,** bukan aturan khusus di
   `PaketSoalUntukPerangkat`. Jangan membuat cabang `kategori` di pengacak.
   Tesnya `test_pg_kategori_selalu_tampil_benar_lalu_salah` di `MulaiUjianTest`.
3. **Kunci dari layar dan impor berupa angka 0 atau 1,** diperiksa
   `SoalDalamPaket::periksaPilihan` dan `ValidasiSoalImpor`. `lembar.js`
   menyimpan pilihan kosong untuk `kategori`, supaya soal yang diganti jadi PG
   tidak membawa Benar dan Salah sebagai pilihan.
4. **Huruf B di template kategori berarti Benar,** dibaca
   `BacaTemplateSoal::susunKategori`. Jenisnya dikenali lewat sebutan KATEGORI
   di nama lembar, diperiksa sebelum KOMPLEKS. Nama lembar `Soal PG Kategori`
   di `TemplateSoal` jangan diganti.
5. **Perbaiki kunci di Rekap nilai memakai tombol bulat** untuk semua jenis
   kecuali PG kompleks, dan `HasilController::perbaikiKunci` menolak dua kunci.
6. Tampilan baca saja paket menulis "Kunci Benar", bukan "Kunci A", lewat
   `kunciBaca` di `PerakitanPaket.vue`. Daftar soal sudah menulis teks
   kuncinya sendiri.

Yang diterima dengan sadar: unggah tetap paling banyak tiga berkas sekaligus,
jadi guru yang memakai keempat template mengunggah dua kali.

Tesnya di `PaketUjianTest`, `PenilaianTest`, `MulaiUjianTest`,
`ImporSoalTest`, `AnalisisButirTest`, dan `tests/js/lembar.test.js`.

## Perubahan 16 November 2026: rumus PG kompleks

Rumus pola AKM yang belum pernah dikonfirmasi diganti pilihan pemilik produk:

```
poin = bobot × benar dipilih ÷ (jumlah kunci + salah dipilih)
```

Dipilih lewat contoh buah merah, kunci A, C, E dari lima pilihan. Tepat dapat
1,00, A C dapat 0,67, A C ditambah Pisang dapat 0,50, centang semua dapat
0,60, semua salah dapat 0. Dua yang tidak dipilih: dipotong banyak (rumus
lama, satu salah menghapus satu benar, centang semua 0,33) dan tidak dipotong
(pecahan murni, centang semua 1,00). Pemilik produk sempat memilih pecahan
murni sebelum diberi tahu bahwa centang semua jadi penuh. Kalau menjelaskan
rumus lagi, pakai contoh buah merah dengan nilai tiap siswa di kotak pratinjau
pertanyaan, karena tabel di teks balasan tertutup kotak pertanyaan.

Hal yang gampang rusak:

1. **Satu tempat, `PenilaiOtomatis::skorProporsional`.** Tidak pernah minus
   dan tidak butuh `max(0, ...)`.
2. **Nilai lama tidak dihitung ulang.** Peserta yang dikumpulkan sebelum
   tanggal ini tetap bernilai rumus lama sampai `PenilaiOtomatis::hitung`
   dipanggil lagi, misalnya lewat Perbaiki kunci.

PRD 7.7 sudah diperbarui. Tidak ada migrasi. Tesnya di `PenilaianTest`.

## Perubahan 16 November 2026: repo hanya berisi aplikasi

Atas permintaan pemilik produk sebelum dipasang di server. Yang keluar dari
repo dan alasannya:

1. **Video tutorial** pindah ke `05 - Kerja GIM\11_Tutorial_Aplikasi_CBT\video-tutorial`
   dengan repo git lokal sendiri tanpa remote. Dulu ikut terpasang di server
   lewat `git pull` walaupun tidak dipakai aplikasi. Riwayatnya sampai
   `eb5eb49` tetap di repo ini.
2. **Proposal** ke `05 - Kerja GIM\Proposal`, karena berisi harga untuk sekolah.
3. **Dihapus:** dua gambar rancangan lama, `contoh-data` yang bentuknya sudah
   beda dengan template sekarang, dan `AGENTS.md` yang sudah ketinggalan dari
   berkas ini. `.claude/tdd-guard/data/test.json` berhenti dilacak.

`PANDUAN-VPS.txt` dan `CATATAN INFRASTRUKTUR.txt` sekarang di `deploy/`.
`deploy/env-produksi.contoh` memuat blok `TRIPAY_*` dengan alamat sungguhan,
karena bawaan `config/services.php` adalah mode uji dan kunci yang diisi tanpa
alamatnya diam diam membayar ke sandbox.

## Perubahan 16 November 2026: impor siswa memilah kelas

Sekolah mengisi template siswa dengan KELAS berisi jenjang saja (X, XI, XII)
dan jurusan di JURUSAN, lalu seluruh kelas X masuk satu kelas bernama X.
Pemilik produk memilih jenjang digabung dengan jurusan, X dan DKV masuk X DKV,
dan jurusan yang punya beberapa kelas ditandai Perbaiki. Membagi X FARMASI rata
ke A dan B menurut nama ditawarkan dan tidak dipilih, karena kelas tercetak di
kartu ujian dan daftar hadir dan dipakai Jadwalkan ujian. PRD bagian 15 sudah
diperbarui. Tidak ada migrasi.

Satu pintunya `ImporSiswa::kelasTujuan`, dipanggil sekali per baris di awal
`periksa`. Hal yang gampang rusak:

1. **Nama tujuan dipakai di semua langkah sesudahnya,** termasuk
   `$jurusanDiBerkas`, `$kelasBaru`, dan `jurusan_kelas`. Kalau salah satunya
   membaca isi mentah KELAS lagi, kelas baru X DKV kehilangan jurusannya.
2. **Urutan cocok: nama persis, lalu satu satunya kelas berakhiran satu huruf
   atau angka sampai dua digit** (X DKV 1, X FARMASI A), lalu kelas baru.
   Lebih dari satu berarti salah.
3. **Baris yang salah tetap bernama kelas X, bukan X FARMASI,** supaya kiriman
   ulang dari layar ke `simpan` juga ditolak. `periksa` kedua membaca nama
   tujuan yang dikirim balik sebagai nama lengkap, jadi hasilnya sama.
4. **Jenjang tanpa JURUSAN tetap kelas jenjang itu,** seperti sebelumnya.
5. Layar periksa mengurutkan kelompok menurut jenjang lalu nama kelas.
6. **Keadaan kosong Belum ada kelas di halaman Siswa punya tombol Impor dari
   Excel,** di sebelah Tambah kelas. Dulu tombol impor hanya tampil sesudah
   ada kelas, padahal impor yang membuat kelasnya, jadi operator sekolah baru
   terpaksa membuat kelas palsu dulu.

Dicoba dengan berkas sekolah 331 siswa terhadap kelas X DKV, X FARMASI A dan
B, X LAYKES A dan B, X SPA, X TLM sementara di dalam transaksi yang dibatalkan:
113 baris X FARMASI dan X LAYKES ditandai Perbaiki, sisanya terpilah, dan
delapan kelas XI dan XII dibuat baru. Layar periksa belum dilihat lewat browse.
Tesnya di `ImporSiswaTest`.

## Perubahan 16 November 2026: nomor sesi di layar operator

Pemilik produk minta "sistem gelombang" untuk jadwal ujian, memilih tiga bentuk
dikerjakan bertahap, dan memilih sebutan **Sesi** di semua tempat, bukan
Gelombang. Tahap 1 ini: ruang yang mulai pada jam yang sama di hari yang sama
satu sesi, 07.30 Sesi 1 dan 10.00 Sesi 2, tampil di daftar Jadwal ujian dan
beranda Pengawasan selain di daftar hadir. Tahap 2 (siswa satu paket dibagi ke
beberapa jam di ruang yang sama) dan tahap 3 (satu ruang beberapa mapel
berurutan dalam sehari) belum dikerjakan. PRD 7.4 sudah diperbarui. Tidak ada
migrasi.

Satu pintunya `App\Support\NomorSesi::untuk`, menggantikan
`Pengawas\SesiController::nomorSesi`. Hal yang gampang rusak:

1. **Yang dihitung selalu semua ruang sekolah hari itu,** lewat satu query,
   bukan hanya ruang yang sedang ditampilkan. Guru yang hanya melihat ruang
   10.00 miliknya tetap membaca Sesi 2.
2. **Ruang ulangan harian tidak dihitung dan bernomor null,** lewat
   `bukanUlangan`. Dulu ulangan jam 06.30 menggeser semua ruang UAS 07.30 jadi
   Sesi 2 di daftar hadir. Daftar hadir ruang ulangan tidak menulis Sesi.
3. **Nomornya dihitung, tidak disimpan.** Mengubah jam satu ruang bisa
   menggeser nomor ruang lain di hari itu, dan itu disengaja.

Tesnya di `tests/Feature/NomorSesiTest.php` dan `DaftarHadirTest`.

## Perubahan 16 November 2026: satu paket dibagi ke beberapa sesi

Tahap 2 dari tiga bentuk "gelombang" yang dipilih pemilik produk. Di layar
Jadwalkan ujian operator menekan Tambah sesi, dan siswa satu paket dibagi ke
beberapa sesi di ruang yang sama. Dipilih dari pertanyaan: **kelas utuh**
(rata urut nama dan jumlah diisi sendiri tidak dipilih), dan **jam sesi
berikutnya terisi sendiri** dari jam selesai sesi sebelumnya ditambah 30
menit, bisa diubah. PRD 7.4 sudah diperbarui. Tidak ada migrasi. Tahap 3
(satu ruang beberapa mapel berurutan) belum dikerjakan.

Hal yang gampang rusak:

1. **Kiriman `simpanJadwal` berbentuk daftar `sesi`,** masing masing
   `jadwal_mulai` dan `siswa_id`, sejak hari ini. Satu sesi tetap bentuk yang
   paling sering. `jadwal_mulai` dan `siswa_id` di akar kiriman sudah tidak
   dibaca. Batasnya `SESI_PALING_BANYAK`, kembar dengan konstanta di
   `JadwalkanUjian.vue`.
2. **Semua pemeriksaan jalan sebelum transaksi, lalu semua sesi tersimpan
   dalam satu transaksi.** Sesi kedua yang menumpang ruang yang sudah dibuka
   membatalkan sesi pertama juga, supaya operator yang membetulkannya tidak
   menggandakan sesi pertama.
3. **Sesi yang mulai sebelum sesi sebelumnya selesai ditolak** di
   `sesi.N.jadwal_mulai`, karena siswanya duduk di kursi yang sama. Siswa
   yang sama di dua sesi ditolak di `sesi`.
4. **Pembagian dan jam di `resources/js/jadwal.js`,** diuji
   `tests/js/jadwal.test.js`. `jamBerikutnya` disusun dari angka, bukan
   `toISOString`, karena UTC menggeser jam di WIB. `bagiKelas` menaruh kelas
   terbesar lebih dulu di sesi yang paling sepi.
5. **Pembagian dihitung ulang hanya saat paket atau jumlah sesi berganti,**
   lewat `bagiUlang`, supaya kelas yang dipindah operator tidak kembali
   sendiri. Mengubah jam satu sesi menggeser semua sesi sesudahnya lewat
   `ubahJam`.
6. **Satu kelas tidak bisa dipecah.** Paket yang hanya punya satu kelas tidak
   bisa dibagi dua sesi dari layar ini, dan layar menulis sesi mana yang
   belum ada siswanya. Itu akibat pilihan kelas utuh. Sejak 27 November 2026
   kelas bisa dibagi dua ruang lewat Bagi kelas, dan tiap bagiannya boleh di
   sesi berbeda, lihat bagian satu kelas dibagi dua ruang di akhir berkas.
7. **Beberapa sesi kembali ke daftar Jadwal ujian,** satu sesi tetap ke
   rinciannya.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020 dengan paket 10
yang dikunci sementara dan kelas uji berisi dua siswa, yang sudah dikembalikan
dan dihapus lagi. Tesnya di `SesiUjianTest` dan `tests/js/jadwal.test.js`.

## Perubahan 16 November 2026: wali kelas sesudah impor guru, dan mapel berikutnya

Pemilik produk bertanya di mana menetapkan wali kelas sesudah impor guru.
Jawabannya waktu itu hanya Siswa → pilih kelas → Ubah kelas, satu kelas sekali.
Pemilik produk memilih **keduanya**: tabel Atur wali kelas dan kolom WALI KELAS
di template guru. Di hari yang sama tahap 3 jadwal dikerjakan dalam bentuk
paling ringan, atas permintaan pemilik produk supaya tidak menambah kerjaan
operator. PRD 7.4, 7.11, dan lampiran template guru sudah diperbarui. Tidak
ada migrasi.

**Tabel Atur wali kelas** di `/operator/staf/wali-kelas`
(`KelasController::wali` dan `simpanWali`, `Pages/Operator/WaliKelas.vue`).
Pintunya tombol di halaman Guru dan pita kuning di papan Rapor kalau ada kelas
tanpa wali, bukan butir menu. Hal yang gampang rusak:

1. **Alamatnya wajib di atas `staf/{staf}`,** sama dengan `staf/akun-guru`.
2. **Aturan guru satu method `aturanWali`,** dipakai formulir kelas dan tabel
   ini: guru aktif sekolah itu.
3. **Kunci kiriman adalah nomor kelas,** jadi kelasnya diperiksa terpisah:
   semua harus kelas tahun ajaran aktif sekolah itu. Alamat ini tidak
   berparameter model, jadi penjaga antarsekolahnya di `WaliKelasTest`, bukan
   di `IsolasiSekolahTest`.

**Kolom WALI KELAS di template guru.** Hal yang gampang rusak:

1. **Lembar pilihan satu pintu `TemplatePolos::pilihan`,** dipakai template
   siswa, guru, dan mapel. Dulu kembar di `TemplateSiswa` dan `TemplateMapel`.
2. **Guru terdaftar dilewati tetapi wali kelasnya diisi,** dan wali lama kelas
   itu ditimpa. Layar periksa menulis "ganti dari" lewat `wali_lama`.
3. **Baris kembar dilewati utuh, termasuk wali kelasnya.** Guru yang ditulis
   dua kali dengan dua kelas hanya mendapat kelas di baris pertama.
4. **Guru nonaktif yang ditulis jadi wali ditolak** di barisnya, sama dengan
   `aturanWali`.
5. **`ImporGuru::simpan` mengembalikan `['baru', 'wali']`,** dan `wali` hanya
   menghitung kelas yang walinya benar benar berubah.

**Mapel berikutnya di ruang yang sama.** `simpanJadwal` selalu kembali ke
`/operator/sesi/jadwalkan?mulai=...`, dengan jam sesudah sesi terakhir
selesai ditambah 30 menit, kembar dengan jeda `jamBerikutnya`. Dulu satu sesi
ke rinciannya dan beberapa sesi ke daftar. Sejak 21 November 2026 alamatnya
tidak membawa `ruangan` lagi, karena susunan ruang diingat layarnya, lihat
bagian ruang per kelas di akhir berkas. Hal yang gampang rusak:

1. **`jadwalkan` membaca `mulai` sebagai `isianAwal`,** dan `mulai` yang
   bukan bentuk `2026-12-01T09:30` diabaikan.
2. **`useForm` mempertahankan isian lama** karena halaman tujuannya sama, jadi
   `onSuccess` di `simpan` mengisi ulang formulir dari `isianAwal` yang baru.
   Ketahuan lewat browse: tanpa itu paket dan jam lama tetap terisi.
3. **Link pengawas dibuat dari daftar Jadwal ujian → Buka,** karena halaman
   tidak lagi pindah ke rinci sesi sesudah menyimpan.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020 dengan paket 10
yang dikunci sementara dan kelas uji, yang sudah dikembalikan dan dihapus lagi.
Tesnya di `WaliKelasTest`, `ImporGuruTest`, dan `SesiUjianTest`.

## Perubahan 16 November 2026: kelas paralel lewat ROMBEL dan pindah banyak siswa

Pemilik produk bertanya bagaimana kelas paralel A dan B diatur terkait wali
kelas. Tiap kelas paralel sudah kelas terpisah dengan wali sendiri. Yang
ditambah atas pilihannya: kolom **ROMBEL** di template siswa, dan **pindah
banyak siswa sekaligus** di halaman Siswa. Impor ulang yang memindah kelas
siswa terdaftar ditawarkan dan tidak dipilih. PRD lampiran template siswa
sudah diperbarui. Tidak ada migrasi.

Hal yang gampang rusak:

1. **Template siswa enam kolom,** `NISN | NAMA | KELAS | JURUSAN | ROMBEL |
   AGAMA`, jadi daftar pilihan agama pindah ke kolom F. Berkas lama tanpa
   ROMBEL tetap terbaca karena kolom dikenali lewat judulnya.
2. **ROMBEL ditambahkan di ujung nama kelas dan dicocokkan persis** di
   `ImporSiswa::kelasTujuan`, tanpa tebakan kelas mirip, dan kelas yang belum
   ada dibuat. **KELAS yang sudah berakhiran rombel itu tidak ditambah lagi,**
   karena layar periksa mengirim balik nama kelas yang sudah tersusun. Tanpa
   penjaga ini simpan membuat `X FARMASI A A`.
3. **ROMBEL kosong memakai aturan lama:** nama persis, satu satunya kelas
   mirip, atau Perbaiki kalau mirip lebih dari satu. Pesannya sekarang
   menyebut hurufnya, "X FARMASI punya 2 kelas, isi ROMBEL A atau B".
4. **ROMBEL hanya huruf dan angka, paling banyak 5.**
5. **Pindah kelas lewat `POST /operator/siswa/pindah`** (`SiswaController::pindah`),
   di atas `siswa/{siswa}`. Kelas tujuan wajib kelas tahun ajaran aktif, dan
   yang dilepas hanya keanggotaan kelas di tahun ajaran aktif, sama dengan
   `update`. Jangan diganti `sync`. Nomor absen di kelas baru kosong.
6. **Centang di halaman Siswa dikosongkan setiap kelas tampilan berganti,**
   supaya tidak ada siswa kelas lain yang ikut terpindah tanpa terlihat.
   Pilih semua hanya memilih siswa yang sedang tampil sesudah penyaring.

Diperiksa lewat browse di 360 piksel di porta 8020 dengan dua kelas uji dan
berkas ber-ROMBEL, yang sudah dihapus lagi. Tesnya di `ImporSiswaTest` dan
`tests/Feature/Operator/PindahKelasTest.php`.

## Perubahan 16 November 2026: hapus semua di halaman impor

Pemilik produk minta cara cepat menghapus data yang terlanjur diimpor supaya
bisa unggah ulang, untuk **semua yang ada impornya**: siswa, guru, dan mapel.
Satu tombol bahaya Hapus semua di bawah formulir unggah tiap halaman impor,
lewat `Komponen/HapusSemuaImpor.vue` dan `tanya`. Alamatnya
`DELETE /operator/siswa/impor`, `/operator/staf/impor`, dan
`/operator/mapel/impor` (`HapusDataImporController`), isinya satu pintu
`App\Support\HapusDataImpor`. PRD lampiran template sudah diperbarui. Tidak
ada migrasi.

Hal yang gampang rusak:

1. **Yang sudah dipakai selalu dilewati,** karena banyak kunci asing ke siswa
   dan kelas memakai CASCADE dan menghapusnya diam diam membuang nilai. Siswa:
   peserta ujian, `nilai_buku`, `nilai_harian`, `nilai_rapor`, `rapor_siswa`.
   Guru: paket, soal, buku nilai, pengawas sesi. Mapel: paket, soal, buku
   nilai. Kelas: anggota, `paket_kelas`, buku nilai, rapor. Tabel baru yang
   menunjuk siswa, guru, kelas, atau mapel wajib ditambahkan ke sini.
2. **Subkueri `whereNotIn` wajib `whereNotNull`** lewat `HapusDataImpor::kolom`.
   NOT IN dengan NULL di subkueri membuat tidak ada baris yang lolos.
3. **Hapus siswa hanya kelas tahun ajaran aktif dan siswa tanpa kelas,**
   supaya siswa tahun lalu tidak ikut hilang.
4. **Wali kelas guru yang dihapus jadi kosong** lewat SET NULL di database.

Diperiksa lewat browse di 360 piksel dengan sekolah uji sementara yang sudah
dihapus lagi. Tesnya di `tests/Feature/Operator/HapusDataImporTest.php`.

## Perubahan 16 November 2026: daftar hadir mulai kosong

Pemilik produk minta daftar hadir di papan pantau sebelum Buka sesi tidak lagi
tercentang semua, supaya pengawas mencentang satu per satu siswa yang benar
benar duduk di ruangan, dan tampilannya dirapikan. Ini membalik PRD 7.4 yang
dulu menyebut semua nama sudah tercentang. Sudah ditanyakan dan dipilih: mulai
kosong, tombol Centang semua tetap ada, Buka sesi menanyakan dulu kalau masih
ada yang belum dicentang, dan tampilan ringkas satu kartu. Menghapus Centang
semua ditawarkan dan tidak dipilih. PRD 7.4 dan 11.4 sudah diperbarui. Server
tidak berubah, tidak ada migrasi. Ditanyakan lagi 22 November 2026 dan pemilik
produk tetap memilih mulai kosong, lihat bagian daftar hadir dicetak operator
di akhir berkas.

Hal yang gampang rusak di `Pages/Pengawas/PapanPantau.vue`:

1. **Yang disimpan `hadir`, bukan `tidakHadir`.** Siswa yang ditambah operator
   di tengah penyegaran ikut belum dicentang, dan itu disengaja. `jumlahHadir`
   dihitung dari `peserta`, supaya siswa yang dikeluarkan operator tidak ikut.
   Sejak 21 November 2026 `bukaSesi` mengirim `hadir` itu sendiri, bukan
   `tidak_hadir`, lihat bagian pemeriksaan sisi pengawas di akhir berkas.
2. **Buka sesi mati kalau belum ada satu pun yang dicentang,** dan menanyakan
   "3 siswa belum dicentang dan tidak bisa masuk. Buka sesi?" lewat `tanya`
   kalau sebagian. `mintaIzinNotifikasi` dipanggil sebelum `tanya`, selagi
   ketukannya masih dianggap browser.
3. **Hitungan "12 dari 30 hadir" dan batangnya ada di bilah bawah bersama
   Buka sesi** sejak 20 November 2026, bukan kartu di atas daftar. Cetak
   duduk di baris judul Daftar hadir. Dua kotak angka hadir dan tidak hadir
   sudah dibuang.
4. **Siswa yang dicentang berlatar `merek-50` bingkai `merek-200`,** yang belum
   putih. Lencana Tidak hadir dibuang, karena yang belum dicentang belum tentu
   tidak datang. Tetap satu kartu per siswa sesuai aturan 9 Oktober 2026.

## Perubahan 17 November 2026: pemeriksaan tombol pertolongan pengawas

Pemilik produk minta pemantauan dan tombol pengawas (reset dan lainnya)
dipastikan bekerja. Yang dibaca: ketujuh alamat API, `KeadaanPeserta`,
`WewenangPengawas`, `BukaRuang`, `TutupSesi`, `BarisPeserta.vue`,
`PapanPantau.vue`, dan mesin ujian di HP. Tiga bug ditemukan, tiap perbaikan
dimulai dari tes yang merah di kode lama. Tidak ada migrasi dan alamat API
tetap tujuh.

1. **HP yang tokennya dicabut selagi tidak terkunci meminta token ruang.**
   Pengawas menekan Izinkan masuk ulang atau Buka kembali untuk siswa yang
   tertulis Terputus, lalu HP-nya tersambung lagi. Dulu HP itu menerima
   `token_salah` selamanya sambil menulis Sedang dikirim, dan jawaban
   sesudahnya tidak pernah dinilai. Sekarang `sinkron` dan `kumpulkan` di
   `ujian/mesin.js` menyalakan `perluToken`, dan `Siswa/Ujian.vue` memakai
   layar terkunci dengan judul Ketik token ruang. **Sengaja tidak masuk
   sendiri** seperti HP terkunci, karena siswanya mungkin sudah pindah ke HP
   lain dan HP lama akan merebut tokennya lagi. HP yang kalah cepat menerima
   `sesi_pindah`. Sejak 30 November 2026 HP tidak mengirim apa pun selama
   layar itu, dan keluar halaman di sana tetap mengunci sesudah token
   diketik, lihat bagian pemeriksaan kecurangan siswa di akhir berkas.
2. **`waktuHabis` di `Ujian.vue` tidak berlaku selama `perluToken`.** Tanpa itu
   layar Waktu habis menutupi isian token dan kumpulannya ditolak terus.
3. **Hitungan keluar yang belum terlapor dibawa saat masuk lagi.** `mesin.mulai`
   mengirim `keluar` dan `peserta_id` dari isi perangkat, dan
   `Api\UjianController::mulai` mencatatnya tanpa mengunci, hanya kalau nomor
   pesertanya sama. Dulu siswa yang keluar halaman saat jaringan mati lalu
   diizinkan masuk ulang terkunci di server begitu hitungannya sampai lewat
   sinkron, padahal HP-nya terbuka. Alarm pengawas berbunyi, dan Izinkan
   lanjut sesudahnya membuat HP itu macet. `bacaSesi` di `mesin.mulai` wajib
   sebelum kiriman. **Dibalik 30 November 2026:** cara ini membuat keluar saat
   jaringan mati dan di layar Ketik token ruang tidak pernah mengunci, lihat
   bagian pemeriksaan kecurangan siswa di akhir berkas.
4. **Izinkan masuk ulang dan Tandai hadir ditolak 422 di ruang yang ditutup,**
   di `Api\PengawasController::izinkanMasukUlang`. Tombolnya memang tidak
   digambar, tapi kiriman langsung dulu mencabut token HP yang masih
   mengerjakan, atau menandai hadir siswa yang lalu ikut masuk begitu ruangnya
   dibuka lagi.

Dicatat dan tidak diubah:

1. Siswa yang masih punya waktu di ruang yang sudah ditutup lalu keluar
   halaman tetap terkunci sampai waktunya habis, karena masuk lagi butuh ruang
   berjalan. Jalannya operator menekan Buka lagi, baru Izinkan lanjut.
2. ~~Tandai hadir sesudah jam selesai ruang tetap bisa ditekan, padahal siswa
   yang belum mulai ditolak `di_luar_jadwal`.~~ Ditutup 21 November 2026.
3. ~~Dua ketukan Buka kembali yang bertabrakan membuat dua catatan tetapi
   `jumlah_buka_kembali` hanya naik satu.~~ Ditutup 21 November 2026.

Butir 2 dan 3 ditutup di bagian pemeriksaan sisi pengawas di akhir berkas.

Belum dilihat lewat browser maupun HP sungguhan. Tesnya di
`tests/js/mesin.test.js` bagian token perangkat dicabut dan
`tests/Feature/Api/KunciKeluarTest.php`.

## Perubahan 17 November 2026: salin paket ke jenjang lain

Guru yang mengajar mapel yang sama di beberapa jenjang minta paketnya bisa
disalin. Pemilik produk memilih: semua kelas jenjang lain tampil dan guru
mencentang sendiri (dari buku nilai dan diisi operator tidak dipilih, karena
tabel pengampu sudah dihapus 3 Oktober), beberapa jenjang sekaligus dengan
satu paket per jenjang, dan semua paket boleh disalin kecuali yang disegel.
Centang dua jenjang di satu paket sempat ditanyakan dan tidak dipilih, aturan
satu paket satu jenjang tetap. PRD 7.3 sudah diperbarui. Tidak ada migrasi.

Tombol Salin ke jenjang lain di `Guru/PerakitanPaket.vue`, di samping Ambil
dari bank untuk paket draf dan di samping lencana keadaan untuk paket baca
saja. Bukan di bilah judul, karena halaman paket sengaja satu bilah judul
tanpa tombol. Kartunya `Komponen/SalinKeJenjang.vue`, alamatnya
`POST /guru/paket/{paket}/salin` (`Guru\PaketUjianController::salin`). Hal
yang gampang rusak:

1. **Satu pembuat paket, `buatPaket`,** dipakai `store` dan `salin`, berisi
   pemeriksaan target soal dan warisan ketentuan jenis ujian. Dipanggil di
   dalam transaksi pemanggilnya.
2. **Segel diperiksa sebelum apapun,** lalu `SegelPaket::catatPercobaan`,
   karena menyalin berarti membaca isinya. Tombolnya juga tidak digambar
   selama `isiTersegel`.
3. **Jenjang paket asal ditolak** di `kelas_ids`, dan tiap jenjang lewat
   `periksaKelas` yang sama dengan Paket baru, jadi sasaran jurusan dan agama
   tetap dijaga. Kelas dari tahun ajaran aktif, bukan tahun paket asal.
4. **`SoalDalamPaket::salinPaket` tidak lewat `BankSoal`,** karena kepemilikan
   dan segel sudah diperiksa controller dan bank hanya membaca empat semester.
   Soal tetap baris baru lewat `salinSoal` yang dipakai bersama salinan bank,
   jadi aturan 1 bank soal tetap. Penanda `paket_soal.tetap` ikut disalin.
   Bobot esai ikut `bobotBawaan`, sama dengan salinan bank.
5. **Pilihan kelas lewat prop `pilihanSalin`,** `Inertia::optional` yang
   dimuat saat tombol diketuk, pola `pilihanKelas`.
6. Satu jenjang langsung ke paket barunya, lebih dari satu ke daftar paket.

Tesnya di `tests/Feature/Guru/SalinPaketTest.php` dan `IsolasiSekolahTest`.

## Perubahan 17 November 2026: tabel tidak terpotong dan detail soal operator

Pemilik produk mengirim tangkapan Paket ujian operator di laptop 1920 piksel:
kolom Soal, Peserta, dan tombol Lihat hilang di kanan. Halamannya dipatok
`max-w-5xl` dan 7 dari 9 kolom `TabelPaket.vue` dilarang terlipat, jadi
mapel seperti "Kreativitas, Inovasi, dan Kewirausahaan" mendorong tabel keluar
wadah, dan batang gulir yang disembunyikan membuatnya tidak bertanda. Pemilik
produk memilih halaman lebih lebar dan tulisan panjang terlipat (lebar tetap
dan hanya terlipat tidak dipilih), serta daftar soal ringkas dengan kartu
detail di Periksa paket (soal utuh langsung di daftar tidak dipilih). PRD 11.6
sudah diperbarui. Tidak ada migrasi.

Hal yang gampang rusak:

1. **`TabelPaket.vue` tanpa `min-w-4xl`,** dan yang boleh terlipat Nama paket,
   Mapel, Guru, Jenis. No, Status, Soal, Peserta, dan tombol tetap
   `whitespace-nowrap`. Jangan menambah nowrap ke kolom berisi nama.
2. **Semua halaman bertabel `lebar="max-w-none"`,** jadi memenuhi layar dan
   sama lebar, permintaan pemilik produk sore hari yang sama sesudah melihat
   Paket ujian selebar 1280 piksel dengan sisa kosong di layar 1920. Yaitu
   Paket ujian, Beranda operator, Setoran soal, Guru, Wali kelas, tiga layar
   impor, Rekap nilai, dan Buku nilai guru. Buku nilai hanya di tab
   Ringkasan, tab Isi nilai tetap `max-w-3xl` karena isinya kolom isian per
   siswa. Halaman bertabel baru wajib ikut. Diukur di 1920: isi semua
   halaman itu 1632 piksel dengan bilah terbuka.
3. **Tabel baru diukur sebelum dianggap selesai,** lewat
   `[...document.querySelectorAll('.wadah-tabel')].map(w => w.scrollWidth - w.clientWidth)`
   di 1366 dengan bilah terbuka dan di 1920, dengan isi terpanjang yang
   mungkin. Semuanya wajib 0. Diukur hari itu untuk Paket ujian, Beranda,
   Setoran soal, dan Guru.
4. **Periksa paket memakai `Komponen/IsiSoal.vue`,** badan kartu
   `DetailSoal.vue`, jadi bentuk soal dari
   `Operator\PaketUjianController::lihat` wajib sama dengan
   `BankSoalController::detail`: `gambar` lewat `GambarSoal::alamat`, `cerita`
   berupa `{ teks, gambar }`. Datanya sudah ikut di halaman. Segel tidak
   berubah. Daftar ringkas berkartu detail sudah diganti soal utuh 19 November
   2026, lihat bagian di akhir berkas.
5. Nama gambar tersimpan diawali `soal/`. Data uji yang ditulis tanpa awalan
   itu memberi gambar rusak, dan itu bukan bug layar.

Tesnya `test_operator_menerima_gambar_soal_dan_cerita` di
`tests/Feature/Operator/PersetujuanPaketTest.php`.

## Perubahan 17 November 2026: ketentuan diterapkan ke paket lama

Pemilik produk minta operator bisa mengubah ketentuan secara massal walaupun
guru sudah terlanjur membuat paket. Ini membatalkan sebagian keputusan 5
Oktober 2026 dan sudah ditanyakan. Pemilik produk memilih: ditanya tiap kali
menyimpan (selalu ikut dan tombol terpisah tidak dipilih), paket terkunci ikut
(hanya draf dan diajukan tidak dipilih), dan paket yang pernah diatur sendiri
ikut ditimpa (hanya yang angkanya masih sama tidak dipilih). PRD 7.9 sudah
diperbarui. Tidak ada migrasi.

Satu pintunya `App\Support\TerapkanKetentuan`, dipanggil
`Operator\PapanSetoranController::simpan` kalau kiriman membawa `terapkan`.
Layarnya `simpan` di `Operator/PapanSetoran.vue` lewat `tanya` dengan tombol
Terapkan dan Hanya paket baru. Hal yang gampang rusak:

1. **Paket yang ujiannya sudah berjalan tidak pernah disentuh,** yaitu ada
   siswa yang bukan `belum_masuk` atau ruangnya bukan `terjadwal`. Itu yang
   menjaga aturan 4 tentang paket yang sudah dipakai. Sejak 30 November 2026
   paket yang baru dijadwalkan ikut, lihat bagian Terapkan ke paket yang
   sudah dijadwalkan di akhir berkas. Dulu satu siswa terjadwal saja sudah
   membuatnya dilewati.
2. **Durasi kosong tidak menghapus durasi paket,** karena paket terkunci
   tanpa durasi tidak bisa diujikan. Target dan dikerjakan diterapkan apa
   adanya, sama dengan paket baru.
3. **Diajukan dan terkunci yang soalnya jadi kurang dari target, atau ditolak
   `KunciPaket::alasanIsi`, kembali ke draf** dengan kolom yang sama dengan
   `kembalikan` dan `catatan_panitia` "Ketentuan UAS berubah. Tulis 5 soal
   dulu, baru 3." Terkunci yang masih cukup dihitung ulang lewat
   `BobotOtomatis::terapkan`, karena bobot ikut jumlah dikerjakan.
4. **Balasan kuning kalau ada yang dikembalikan,** supaya operator tahu ada
   guru yang harus menulis lagi.
5. **Hanya ditanya kalau salah satu dari tiga angka berubah,** atau sejak 30
   November 2026 masih ada paket yang angkanya berbeda dari ketentuan
   (`paketLama[jenis].beda`), dan `paketLama[jenis].ikut` lebih dari nol.
   Tenggat saja tidak disalin ke paket.
6. `tanya` menerima `batal` untuk tulisan tombol kedua. Menutup kartunya sama
   dengan Hanya paket baru, ketentuannya tetap tersimpan.

Tesnya di `tests/Feature/Operator/PapanSetoranTest.php`.

## Perubahan 17 November 2026: durasi per jenjang

Pemilik produk bertanya cara memberi Kelas X 45 menit dan Kelas XI 30 menit.
Dulu durasi satu angka per jenis ujian, jadi paket XI diganti satu per satu
di Periksa paket, dan Terapkan ke paket lama menimpanya lagi. Pemilik produk
memilih durasi per jenjang, target soal dan dikerjakan siswa tetap satu
angka, dan paket yang sudah ada tidak berubah sendiri. PRD 7.3 dan 7.9 sudah
diperbarui. Migrasinya
`2026_11_17_000200_tambah_durasi_per_tingkat_ke_periode_setoran`.

Kolom jsonb `periode_setoran.durasi_per_tingkat`, misalnya `{"11": 30}`.
`durasi_menit` tetap dan artinya jadi durasi semua jenjang. Di formulir
Setoran soal tombol sekunder kecil **Beda per jenjang** membuka satu isian per
jenjang, hanya kalau jenjangnya lebih dari satu, dengan placeholder durasi
umum. Kotak Durasi di baris ketentuan menulis "45 menit · XI 30". Hal yang
gampang rusak:

1. **Satu pembaca `PeriodeSetoran::durasiUntuk`,** dipakai
   `Guru\PaketUjianController::buatPaket` (Paket baru dan Salin ke jenjang
   lain) dan `TerapkanKetentuan::terapkan`. Kembarannya `durasiUntuk` di
   `resources/js/setoran.js`, dipakai kotak Durasi Paket baru guru. Jenjang
   yang tidak tertulis dan paket lama tanpa jenjang jatuh ke `durasi_menit`.
2. **Terapkan menghitung durasi per paket** dari `paket.tingkat`. Durasi
   kosong tetap tidak menghapus durasi paket, jadi durasi umum kosong dengan
   XI 30 hanya mengubah paket XI.
3. **Isian jenjang yang kosong dibuang server,** dan peta kosong disimpan
   null. Kuncinya hanya 7 sampai 13 lewat `array:7,...,13`.
4. **Jenjang yang sudah tertulis tetap tampil di formulir** walaupun kelasnya
   sudah tidak ada, supaya menyimpan tidak membuang angkanya diam diam.
5. **`berubah` di `PapanSetoran.vue` ikut membandingkan peta,** supaya kartu
   Terapkan muncul walaupun yang diganti hanya durasi satu jenjang.

Yang belum dikerjakan, pilihan pemilik produk: paket yang menumpang ruang dan
jam yang sudah ada di `Operator\SesiUjianController::simpanJadwal` tidak
memundurkan `jadwal_selesai`. Paket XI 30 menit lalu paket X 45 menit di satu
ruang pukul 07.30 membuat jam selesai ruang 08.00, dan siswa X yang terlambat
terpotong ke jam itu. Siswa yang sudah mulai tidak terdampak. Membetulkannya
(jam selesai mundur ke paket terpanjang) ditawarkan dan tidak dipilih.
**Dikerjakan 28 November 2026** atas pilihan pemilik produk, lihat bagian
satu ruang berisi dua jenjang di akhir berkas.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020: formulir, kotak
Durasi, dan kartu Terapkan untuk UAS sekolah 3. Akun `operator` di database
dev ada di dua sekolah dan yang masuk lewat browse adalah sekolah 3. Data
ujinya sudah dikembalikan. Tesnya di `PapanSetoranTest`, `PaketBaruTest`,
`SalinPaketTest`, dan `tests/js/setoran.test.js`.

## Perubahan 17 November 2026: unduh soal ke Excel

Atas permintaan pemilik produk, soal paket bisa diunduh dalam bentuk template
impor, supaya guru bisa menyimpan cadangan, memperbaikinya di rumah, lalu
mengunggahnya lagi. Dipilih dari pertanyaan: satu tombol per jenis soal (zip
dan satu berkas banyak lembar tidak dipilih), gambar ikut ditempel, dan guru
serta operator sama sama bisa mengunduh. PRD bagian 15 sudah diperbarui.
Tidak ada migrasi.

Tombol Unduh Excel lewat `Komponen/UnduhSoal.vue`, di halaman paket guru
(draf dan baca saja) dan Periksa paket operator. Paket satu jenis langsung
mengunduh, paket campur membuka kartu pilihan jenis. Alamatnya
`GET /guru/paket/{paket}/unduh/{jenis}` (`ImporSoalController::unduh`) dan
`GET /operator/paket/{paket}/unduh/{jenis}` (`Operator\PaketUjianController::unduh`),
isinya satu pintu `App\Support\EksporSoal`. Hal yang gampang rusak:

1. **Berkasnya dibuat `TemplateSoal::buat($jenis, $soal)`,** template yang
   sama dengan unduhan kosong. Tanpa soal hasilnya tetap template kosong yang
   sama persis. Jumlah blok `max(JUMLAH_BLOK, jumlah soal)`.
2. **Tesnya pulang pergi:** berkas unduhan dibaca `BacaTemplateSoal::jalankan`
   dan wajib menghasilkan soal yang sama tanpa kesalahan. Kalau template atau
   pembacanya diubah, tes `EksporSoalTest` yang menjaga keduanya tetap cocok.
3. **Gambar ditempel sebagai PNG,** bukan WebP yang disimpan `GambarSoal`,
   karena Excel 2016 belum mengenal WebP. Pojok kiri atasnya wajib di sel ISI
   baris GAMBAR atau CERITA, karena pembaca memasangkan gambar lewat sana. Di
   baris CERITA gambarnya turun di bawah taksiran tinggi tulisan. Diunggah
   balik, gambarnya disimpan ulang sebagai WebP baru dengan nama berbeda.
4. **Kunci dibaca lewat `urutan`, bukan nomor baris pilihan,** sesuai audit 9
   Oktober 2026. PG kategori ditulis Benar atau Salah.
5. **Cerita ditulis lengkap di soal pertamanya dalam berkas itu, lalu `SAMA`.**
   Cerita yang soalnya campur jenis ditulis lengkap di tiap berkas, dan
   `ImporSoalController::simpan` menyatukan cerita yang teksnya sama.
6. **Segel diperiksa di kedua controller,** lalu `SegelPaket::catatPercobaan`,
   karena mengunduh berarti membaca isinya. Prop `unduhan` kosong selama
   disegel, jadi tombolnya tidak digambar. Paket ulangan harian 404 untuk
   operator lewat `pastikanBoleh`.
7. **Teks ditulis `TYPE_STRING`,** jadi soal berawalan `=` tidak jadi rumus.
8. Gembok pilihan, soal yang tidak diacak, dan bobot tidak ikut, karena
   template tidak punya tempatnya.

Diperiksa lewat browse di 360 piksel sebagai guru dan 1366 piksel sebagai
operator di porta 8020 dengan paket 21 database dev (19 PG dan 1 esai). Berkas
PG paket itu dibuka lewat Excel 2016 di laptop ini: gambar di baris GAMBAR,
lembar tetap terkunci. Membaca ulang berkas itu sempat menyimpan satu gambar
WebP baru di `storage/app/public/soal` database dev, yang disapu
`ujian:bersihkan-gambar`. Unggah balik lewat layar Unggah Excel belum diklik
lewat browser, hanya lewat tes. Tesnya di `tests/Feature/Guru/EksporSoalTest.php`
dan `IsolasiSekolahTest`.

## Perubahan 17 November 2026: ruang tunggu siswa

Pemilik produk menilai daftar ujian siswa sesudah masuk sesak. Penyebabnya:
semua ujian berupa kartu tiket yang sama besar, tiap kartu menumpuk tiga baris
keterangan, dan token terbuka di kotak berbingkai di dalam kartu dengan tata
tertib di kotak ketiga, jadi enam kotak token menyempit. Pemilik produk memilih
ujian sekarang paling menonjol dan token tetap di kartu tanpa kotak bertumpuk.
Lembar dari bawah layar ditawarkan dan tidak dipilih. Server tidak berubah,
tidak ada migrasi.

Isinya di `Pages/Siswa/Beranda.vue`: kartu tiket untuk ujian `utama`, lalu
daftar ringkas `ul.daftar` berjudul **Berikutnya** dan **Sudah dikumpulkan**,
satu baris per ujian berisi jam, mapel, keterangan, dan nilai kalau terlihat.
Hal yang gampang rusak:

1. **`utama` berisi semua ujian yang ruangnya berjalan** (`bisa_mulai` atau
   `perlu_izin`). Kalau tidak ada, ujian pertama yang belum dikumpulkan, supaya
   pagi hari sebelum ruang dibuka kartu besarnya tetap ujian terdekat dalam
   keadaan menunggu. `berikutnya` dan `selesai` membaca sisanya, jadi tiap
   ujian hanya muncul sekali.
2. **Mulai ujian disembunyikan selama token terbuka,** dan tombol Batal di
   samping Masuk dan mulai mengerjakan yang menutupnya. Tata tertib berupa
   judul kecil dan teks tanpa latar, dipisah garis tipis dari token.
3. **Keadaan menunggu punya tombol Periksa lagi** lewat
   `router.reload({ only: ['ujian'] })`. Halaman ini tidak menyegar sendiri,
   karena 500 siswa yang menyegar bersamaan membebani server. Jangan diganti
   penyegaran berkala tanpa bertanya.
4. **Lencana hanya untuk Sedang dikerjakan.** Belum dikerjakan dan Terkumpul
   sudah terbaca dari tombol dan judul bagiannya, dan di HP lencana itu
   menjepit kalimat jadi tiga baris.
5. Keterangan tiap potongannya `whitespace-nowrap`, supaya terlipat per
   potongan, bukan di tengah nama ruang.

Diperiksa lewat browse di 320, 360, dan 1366 piksel di porta 8020 dengan tiga
ruang uji sementara untuk satu siswa yang sudah dihapus lagi: ruang berjalan,
token terbuka (kotak 37 piksel di 320), keadaan menunggu, Periksa lagi sesudah
ruang dibuka, ujian berikutnya, dan ujian terkumpul tanpa nilai. Tata tertib,
ujian dari rumah, dan nilai yang terlihat belum dilihat lewat browser.

## Perubahan 18 November 2026: simulasi gladi bersih

Pemilik produk minta fitur simulasi untuk guru, pengawas, dan siswa dengan data
karangan. Ini belum ada di PRD, jadi ditanyakan dulu. Dipilih: gladi bersih
semua peran (siswa latihan soal sendiri dan sekolah demo untuk calon pembeli
tidak dipilih), dan operator yang membuatnya dari Pengaturan (superadmin dan
perintah di laptop tidak dipilih). PRD 7.13 dan 14 sudah diperbarui.
Migrasinya `2026_11_18_000100_tambah_latihan_ke_sekolah`.

Perumpamaan yang dipakai: kelas kosong yang dipinjam untuk gladi bersih.
Bangku, kartu, dan lembar soalnya tiruan, jadi data sekolah tidak tersentuh.

Bagian Simulasi di `Operator/Pengaturan.vue` lewat `Komponen/AturSimulasi.vue`,
alamatnya `/operator/simulasi` (`Operator\SimulasiController`), isinya satu
pintu `App\Support\SimulasiSekolah`. Isinya **sekolah tersendiri**, bukan kelas
tiruan di sekolah asli: satu guru latihan, siswa latihan (1 sampai 40), paket
UTS Matematika sembilan soal contoh yang sudah dikunci, paket UAS kosong untuk
mencoba menulis soal, dan satu ruang yang link pengawasnya langsung siap. Akun
latihan masuk lewat `/latihan-{id sekolah asli}`. Hal yang gampang rusak:

1. **Penanda `sekolah.latihan_untuk_id`, scope `Sekolah::sungguhan()`, bukan
   global scope,** karena `$pengguna->sekolah` milik akun latihan akan jadi
   null. Scope itu wajib di tempat yang mendaftar atau menghitung sekolah:
   pilihan sekolah dan sekolah bawaan di `LoginController`,
   `TampilanSekolah::tamu`, `DaftarSekolah`, dan Langganan superadmin. Tanpa
   itu layar masuk sekolah tunggal tiba tiba menanyakan sekolah. Tempat baru
   yang membaca daftar sekolah wajib ikut.
2. **`Route::bind('sekolah')` hanya sekolah sungguhan,** jadi superadmin 404
   di rincian sekolah latihan. `{sekolah}` hanya dipakai alamat superadmin.
   `Route::bind('sekolahMasuk')` sengaja tidak disaring, karena di sanalah
   akun latihan masuk.
3. **Kode `latihan-` ditolak superadmin** lewat `not_regex` di formulir
   Keterangan, supaya tidak bertabrakan dengan `SimulasiSekolah::kode`.
4. **Logo tidak disalin,** karena `hapusLogo` sekolah latihan akan menghapus
   berkas milik sekolah asli. Tampilan lain disalin.
5. **`HapusSekolah::hapus` menghapus sekolah latihannya lebih dulu,** dan
   empat langkah pertamanya dipisah jadi `hapusUjian`, dipakai Ulangi.
   Mengarsipkan sekolah mematikan `aktif` latihannya.
6. **Ulangi ujian membuang semua paket, ruang, dan jawaban latihan tetapi
   akunnya tetap,** jadi kartu yang sudah dicetak tetap berlaku.
7. **Sekolah latihan dibaca lewat `latihan()->first()`, bukan properti
   `latihan`.** Di tes objek akun dipakai ulang antarpermintaan, dan relasi
   yang sudah termuat null membuat simulasi kedua lolos lalu bertabrakan di
   indeks unik `kode`. Selalu dari sekolah operator, tidak pernah dari kiriman.
8. Kartu siswa latihan memakai `KartuController::tampilkan`, yang juga dipakai
   kartu biasa.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020: operator membuat
simulasi tiga siswa, pengawas masuk lewat link dan membuka sesi, siswa masuk
lewat `/latihan-1` dengan token sampai soal pertama, guru melihat kedua
paketnya, lalu Hapus simulasi bersih termasuk akun pengawas dari link. Koreksi
esai dan Ulangi belum diklik lewat browser, hanya lewat tes. Tesnya di
`tests/Feature/Operator/SimulasiTest.php`.

## Perubahan 18 November 2026: alamat sekolah di server dan link pengawas pendek

Pemilik produk membuka `/latihan-1` di server `ujian.asessmendigitalsekolah.web.id`
dan gagal. Ternyata **semua alamat sekolah `/{kode}` di server membalas 500**,
termasuk `/gim`, sejak commit pertama. Di laptop tidak pernah kelihatan.
Penyebabnya `php artisan optimize` di `deploy/pasang.sh`, yang menyimpan daftar
alamat dalam cache. Sesudah itu `routes/web.php` tidak dijalankan lagi, jadi
`Route::bind('sekolahMasuk')` yang ditulis di sana tidak terpasang, dan Laravel
mencari sekolah lewat nomor id berisi `gim` sampai PostgreSQL menolak.

**`Route::bind` wajib di `AppServiceProvider::boot`, bukan `routes/web.php`.**
Kedua pengikat (`sekolahMasuk` dan `sekolah` milik superadmin) sudah dipindah.
`AlamatTersimpanTest` menjalankan `route:cache`, memuat ulang aplikasi, lalu
meminta kode yang tidak ada dan wajib 404. Tes itu merah di kode lama dengan
galat yang sama dengan server. Tes itu sengaja tanpa `RefreshDatabase` dan
selalu `route:clear` di akhir. Jangan menjalankan `php artisan optimize` di
laptop selagi `php artisan test` jalan, karena cache konfigurasi membuat tes
mengabaikan `phpunit.xml`.

**Link pengawas pendek seperti bit.ly,** permintaan pemilik produk di hari yang
sama: `/p/k7m2pq` untuk satu ruang dan `/j/h4tw8r` untuk link bersama. Dipilih
keduanya dan enam huruf (delapan huruf ditawarkan dan tidak dipilih). Satu
pintunya `App\Support\LinkPengawas`: `kunciRuang`, `kunciBersama`, `ruang`, dan
`bersama`. Migrasinya `2026_11_18_000200_pendekkan_kunci_pengawas`. Hal yang
gampang rusak:

1. **Kolom `kunci_pengawas` wajib `varchar`, bukan `char(32)`,** karena char
   mengisi kunci enam huruf dengan spasi dan linknya rusak.
2. **Alamat lama `pengawas/masuk/{kunci}` dan `pengawas/jaga/{kunci}` tetap
   ada,** supaya link yang sudah terkirim lewat WA tetap jalan. Halamannya
   mengirim formulir ke alamat pendek.
3. **Membuka link dibatasi `throttle:120,1,link-pengawas` per IP,** di alamat
   lama dan baru. Enam huruf dari 31 huruf tanpa yang mirip hanya sekitar 887
   juta kemungkinan, dan batas inilah yang membuatnya tidak bisa ditebak. Jangan
   dibuang. Satu sekolah keluar lewat satu IP, jadi jangan diturunkan. Sampai 27
   November 2026 batasnya 60 dan kirimannya 10 semenit per IP untuk seluruh
   sekolah, lihat bagian audit keenam di akhir berkas.
4. **Jangan menulis `/pengawas/masuk/` atau `/pengawas/jaga/` sendiri,** pakai
   `LinkPengawas::ruang` dan `bersama`.
5. Kode sekolah minimal dua huruf, jadi `/p` dan `/j` tidak bertabrakan dengan
   alamat masuk sekolah.

Tesnya di `tests/Feature/AlamatTersimpanTest.php`, `LinkPengawasTest`, dan
`JagaTest`.

## Perubahan 18 November 2026: cetak dari HP, tombol kembali, alarm tanpa kotak

Tiga laporan pemilik produk di hari yang sama.

**Cetak daftar hadir dari HP berantakan.** Sore harinya pemilik produk
mengirim tangkapan layar: yang berantakan justru tampilan di layar HP sebelum
dicetak. Tabel lebih lebar dari layar, nama terlipat tiga baris, dan isian
patah per kata. **Empat lembar cetak (`daftar-hadir`, `laporan-nilai`,
`akun-guru`, `rapor`) sekarang selebar kertas di layar (`width: 190mm`,
`content-box`) dan diperkecil utuh** lewat skrip kecil di akhir halaman yang
memasang `zoom` di tiap `.lembar`, dihitung lagi saat layar diputar.
`@media print` memasang `zoom: 1 !important`, jadi cetakan tidak ikut kecil. Di
370 piksel tidak ada gulir ke samping dan bentuknya sama dengan kertas;
hurufnya kecil, pengawas mencubit untuk memperbesar. `kartu.blade.php` tidak
ikut, karena sudah satu kolom di bawah 600 piksel.

Perbaikan pagi harinya untuk cetakan tetap dipakai: Penyebab yang paling mungkin Chrome Android membesarkan huruf
sendiri (text autosizing) saat menyusun halaman untuk kertas. Kelima lembar
cetak (`daftar-hadir`, `kartu`, `laporan-nilai`, `akun-guru`, `rapor`) diberi
`text-size-adjust: 100%` di `html`. Daftar hadir juga `table-layout: fixed`, dan
`.lembar` di `@media print` dipatok `190mm`. PDF 40 siswa dari jendela 360
piksel di Chromium tetap selembar. Pencetakan Android sungguhan tidak bisa
ditiru Chromium, jadi kalau masih berantakan di HP, minta foto atau PDF-nya.

**Tombol kembali tidak bisa membawa siswa keluar dari layar terkunci.** Tiga
lapis, ketiganya wajib, karena Chrome melompati entri riwayat yang dibuat
tanpa ketukan:

1. `tanganiKembali` di `Siswa/Ujian.vue` menambah entri lagi selama `terkunci`
   atau `perluToken`, tanpa pindah soal.
2. `Siswa/Beranda.vue` langsung `location.replace('/siswa/ujian')` kalau isi
   perangkat milik siswa itu masih terkunci dan soalnya masih ada. Sengaja dari
   isi perangkat, bukan `terkunci` di server, karena siswa yang pindah HP tidak
   punya soal di HP barunya dan pengalihan dari server akan melempar beranda
   dan halaman ujian bolak balik tanpa henti.
3. **Halaman masuk `no-store`** lewat `cache.headers:no_store` di `GET masuk`
   dan `{sekolahMasuk}`, dan **`app.js` memuat ulang halaman yang dipulihkan
   dari bfcache** (`pageshow` dengan `persisted`). Tanpa keduanya tombol
   kembali menampilkan halaman masuk dari tembolok browser tanpa bertanya ke
   server, jadi pengalihan siswa yang sudah masuk ke beranda tidak terjadi. Ini
   ketahuan lewat browse.

Kembali terus sampai keluar dari Chrome tetap mungkin, dan itu sudah terhitung
keluar halaman.

**Alarm sampai walau pengawas membuka aplikasi lain, lewat kotak wajib.** Pagi
hari itu pemilik produk sempat memilih tanpa kotak apa pun, lalu sore harinya
bertanya apakah alarm bisa tetap jalan saat pengawas membuka WA. Sudah
dijelaskan bahwa itu hanya lewat notifikasi HP, dan Android mewajibkan kotak
Izinkan dari Chrome untuk semua aplikasi. Dipilih: notifikasi dinyalakan lagi,
didahului kotak aplikasi sendiri yang besar dan **tidak bisa ditutup**. Hal
yang gampang rusak:

1. **`Komponen/AlarmWajib.vue` menutupi papan pantau** selama
   `Notification.permission` bukan `granted`. Memakai `KartuPopup` tanpa
   menangani `tutup`, jadi Esc dan ketukan di latar tidak menutupnya. Jangan
   menambahkan tombol tutup.
2. **Tombol Nyalakan alarm memanggil `Notification.requestPermission`
   langsung,** lalu pendaftaran langganan jalan di belakang lewat
   `periksaIzin`. Kalau menunggu `nyalakanNotifikasi` utuh, kotaknya tertahan
   selama layanan push lambat menjawab.
3. **Lanjut tanpa alarm hanya ada saat Chrome sudah memblokir,** dan tidak
   diingat, jadi kotak muncul lagi tiap papan pantau dibuka. Izin dibaca ulang
   di `visibilitychange`, untuk pengawas yang membuka pengaturan Chrome lalu
   kembali.
4. **Kotak hanya muncul kalau `kunciNotifikasi` ada dan `notifikasiDidukung()`,**
   yaitu https dengan kunci `NOTIFIKASI_KUNCI_*` di `.env` server. Lewat http
   di jaringan sekolah tidak ada kotak, karena notifikasi memang tidak bisa
   jalan di sana. Server yang kuncinya kosong juga tanpa kotak, jadi pastikan
   kunci itu terisi di server. Sejak 21 November 2026 operator juga tanpa
   kotak dan tidak pernah dikabari, lihat bagian pemeriksaan sisi pengawas di
   akhir berkas.
5. **Suara disiapkan satu pendengar `click` dan `keydown` di `app.js`** untuk
   alamat berawalan `/p/`, `/j/`, dan `/pengawas`, bukan di papan pantau. Konteks
   suara `bunyi.js` hidup terus selama pindah halaman Inertia, jadi ketukan Masuk
   sebagai pengawas sudah menyiapkan alarm. Diperiksa lewat browse: konteks
   suaranya `running` begitu papan pantau terbuka, tanpa ketukan tambahan.
   Halaman siswa tidak ikut, supaya HP siswa tidak membuat konteks suara.
6. Papan pantau yang dimuat ulang baru membunyikan sirene sesudah ketukan
   pertama. Itu aturan browser. Notifikasi HP tetap datang tanpa ketukan.

Diperiksa lewat browse di 360 piksel dengan izin yang ditiru: kotak muncul
begitu papan pantau terbuka, Esc dan ketukan latar tidak menutupnya, izin
diterima menutupnya, izin ditolak memunculkan langkah pengaturan, dan memuat
ulang tanpa izin memunculkan kotak lagi. Bunyi notifikasi saat pengawas
membuka WA belum dicoba di HP sungguhan.

Nama siswa simulasi sekarang `Siswa Latihan 01` dan seterusnya, supaya urut
nama di daftar hadir tidak 1, 10, 11, ... 2.

## Perubahan 18 November 2026: siswa dan pengawas lebih cepat sinkron

Pemilik produk minta data siswa dan pengawas sinkron realtime. Ditawari dua
jalan dan memilih **dipercepat tanpa program baru di server**. Websocket
seketika tidak dipilih, karena butuh proses tambahan yang dilarang PRD bagian 5
dan jatuh ke cara lama kalau mati di pagi ujian. Jangan membuat websocket,
SSE, atau Reverb tanpa bertanya.

Yang berubah hanya tiga angka dan satu kolom penanda:

1. **`JEDA_SINKRON_DETIK` 20 jadi 5** di `ujian/mesin.js`. Denyut hanya
   memeriksa di HP dan baru mengirim kalau ada jawaban baru, hitungan keluar
   baru, atau sudah waktunya mengabari, jadi HP yang menjawab terus paling
   banyak 12 kali semenit di bawah `batas:sinkron,20`.
2. **`KABAR_DIAM_DETIK` 60 jadi 10.** Balasan untuk tombol pengawas
   (`sudah_dikumpulkan`, `token_salah`) sampai di HP yang diam dalam 10
   sampai 15 detik.
3. **`KeadaanPeserta::penanda` ikut jumlah baris `jawaban`** ruang itu,
   hitungan yang sama dengan terjawab di daftar. Papan pantau yang bertanya
   tiap 5 detik langsung mengambil daftar lengkap begitu jawaban masuk.
   Keadaan Terputus tetap disegarkan penuh tiap putaran keenam.
4. Jeda gagal (5, 10, 20, 40 detik) dan HP terkunci (4 detik) tidak berubah.

**Beban.** Satu sekolah 500 siswa plafonnya sekitar 50 kiriman ringan per
detik, kira kira dua kali sebelumnya saat semua siswa diam. Untuk lima sekolah
serentak (PRD 5.3) uji beban `tests/beban` wajib diulang sebelum sekolah kedua
masuk. Belum dijalankan.

Diperiksa lewat browse di 370 piksel: jawaban sampai di server sekitar 3 detik
sesudah dipilih, dan Kumpulkan sekarang dari server sampai di HP siswa yang
diam sekitar 9 detik tanpa memuat ulang. Papan pantau tidak dilihat bersamaan
karena browse hanya satu sesi, perubahan penandanya dijaga
`test_jawaban_baru_mengubah_penanda` di `PengawasTest`.

## Perubahan 18 November 2026: daftar hadir per mapel

Pemilik produk bertanya bagaimana daftar hadir pengawas di ruang gabungan, dan
membetulkan bahwa daftar hadir sekolah biasanya **per mapel yang diujikan**,
dengan mekanisme sesimpel mungkin. Satu lembar per kelas sempat dipilih lalu
diganti per mapel di hari yang sama. PRD 7.4 dan 11.4 sudah diperbarui. Tidak
ada migrasi dan alamat API tetap tujuh.

Satu mapel satu kelompok di HP pengawas, dan satu lembar di kertas. Tidak ada
isian baru, mapelnya dibaca dari paket tiap siswa. Agama Islam dan Agama
Kristen di kelas yang sama otomatis dua lembar. Hal yang gampang rusak:

1. **Ruang satu mapel tidak berubah,** termasuk dua kelas yang sama sama
   Matematika. Kolom Kelas tetap ada di lembar cetak karena itu.
2. **`KeadaanPeserta::daftar` membawa `mapel` dan `kelas`,** kelasnya dibaca
   di tahun ajaran sesi, bukan kelas siswa tahun lalu. Dua eager load
   tambahan, bukan query per baris.
3. **Pengelompokan di layar lewat `kelompokkanHadir` di `resources/js/hadir.js`,**
   diuji `tests/js/hadir.test.js`: mapel urut abjad, isinya urut kelas lalu
   nama. `PapanPantau.vue` menulis kelas di kartu hanya kalau kelas di ruang
   itu lebih dari satu.
4. **Di ruang gabungan baris Siswa 30 dan Centang semua seisi ruang
   disembunyikan,** karena tombolnya terbaca dobel dengan Centang semua mapel
   pertama. Tiap mapel punya hitungan "8 dari 15" dan tombolnya sendiri.
   Kartu hitungan di atas, `bukaSesi`, dan kiriman `tidak_hadir` tidak berubah.
5. **`daftarHadir` mengirim `lembar`,** satu butir per mapel berisi peserta,
   jumlah, hadir, tidak hadir, dan `tinggiBaris` sendiri. `jumlah` seisi ruang
   tetap untuk bilah `.atas`. Nomor mulai 1 di tiap lembar, dan
   `.lembar + .lembar` memakai `break-before: page` seperti `laporan-nilai`.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020 dengan ruang uji
sementara XII DKV 1 Bahasa Indonesia dan X TKJ 1 Matematika yang sudah dihapus
lagi, dan PDF-nya dua halaman. Tesnya di `DaftarHadirTest`, `PengawasTest`, dan
`tests/js/hadir.test.js`.

## Perubahan 18 November 2026: kartu ujian bingkai ganda

Pemilik produk minta kartu ujian meniru contoh gambar berbingkai ganda dengan
logo kiri dan kanan, tanda tangan kepala sekolah, dan pesan kiri bawah yang
ditebalkan supaya terbaca. Dipilih dari pertanyaan: baris Ruang dan Sesi di
contoh **dibuang** (kartu dicetak per kelas, ruang dan sesi berbeda tiap mapel),
logo kanan dari **isian baru Logo kedua** (Tut Wuri tetap di kode dan kanan
kosong tidak dipilih), dan **enam kartu per lembar** dengan tanda tangan, delapan sejak 19 November 2026 lewat huruf yang lebih kecil
(delapan tanpa tanda tangan tidak dipilih). Tidak ada migrasi.

Kalimat bawaan `catatan_kartu` diganti jadi "Bawa kartu ini setiap hari ujian.
Jangan berikan username dan kata sandi ke siapapun. Kartu hilang, minta kartu
baru ke pengawas." Sekolah yang menulis pesannya sendiri tidak berubah.

Hal yang gampang rusak:

1. **Logo kedua kunci `logo_kedua` di `sekolah.tampilan`,** dipasang lewat
   `POST` dan `DELETE /operator/tampilan/logo-kedua`, satu pintu dengan logo
   lewat parameter `$kunci` di `TampilanSekolah::simpanLogo` dan `hapusLogo`.
2. **`TampilanController::update` wajib membawa kedua logo** lewat
   `Arr::only(..., ['logo', 'logo_kedua'])`, kalau tidak Simpan tampilan
   menghapus logo kedua diam diam. `SimulasiSekolah` membuang keduanya dengan
   alasan yang sama dengan logo. Tesnya di `TampilanTest` dan `SimulasiTest`.
3. **Logo kedua sengaja tidak ada di `merek`,** karena prop itu dikirim ke
   semua halaman termasuk HP siswa. Pengaturan menerimanya sebagai prop
   `logoKedua`, kartu lewat `TampilanSekolah::alamatBerkas`. Daftar hadir,
   rapor, dan laporan nilai tidak memakainya, jadi kop kartu tidak lagi kembar
   dengan mereka.
   **Logo kedua di kiri dan logo sekolah di kanan,** ditukar atas permintaan
   pemilik produk di hari yang sama, kebalikan dari contoh gambarnya. Di kop
   daftar hadir, rapor, dan laporan nilai logo sekolah tetap di kiri.
4. **Kalau hanya satu logo yang ada, sisi lainnya kotak kosong selebar logo,**
   supaya judul tetap di tengah. Tanpa logo sama sekali, kop hanya tulisan.
5. **Tanda tangan memakai isian rapor** (kepala sekolah, NIP, kota) dengan
   tanggal hari kartu dicetak. Nama yang kosong dicetak titik titik untuk
   diisi tangan, dan bilah atas yang tidak tercetak menyebutnya.
6. **Kaki didorong ke dasar kartu** lewat flex kolom dan `margin-top: auto`,
   supaya kartu bernama pendek sejajar dengan sebelahnya. Kolom tanda tangan
   dipatok 36 mm, karena dengan `auto` nama kepala sekolah yang panjang
   menjepit pesan sampai kartunya setinggi 187 mm.
7. **Delapan kartu per lembar sejak 19 November 2026,** atas permintaan
   pemilik produk supaya kartu lebih rapat dan hurufnya lebih kecil (tetap
   enam ditawarkan dan tidak dipilih). Ditakar lewat PDF Chrome tanpa layar
   dengan `@page` 6 mm dan jarak 2 mm: judul PENILAIAN AKHIR SEMESTER, nama
   siswa, nama sekolah, dan nama kepala sekolah bergelar sama sama dua baris,
   dua logo, tanda tangan, dan pesan 150 huruf, kartunya 68,3 mm dari ruang
   69,7 mm per baris. Enam belas kartu jadi dua halaman, dengan maupun tanpa
   logo dan kepala sekolah. Hurufnya data 12,5 piksel, nama 13, username dan
   kata sandi 13,5, kop 10 sampai 12, pesan dan tanda tangan 9,5, dibesarkan
   sedikit di hari yang sama atas permintaan pemilik produk dengan tepi kertas
   dan jarak kartu yang dikecilkan. Sisanya tinggal 1,4 mm, jadi kalau huruf
   atau baris ditambah, takar ulang. **Sejak 20 November 2026 tepinya 4 mm,
   jaraknya 1,5 mm, dan kartu dipatok paling pendek 70 mm,** lihat bagian QR
   di kartu ujian di akhir berkas.

**Judul kartu menyebut ujiannya,** "KARTU PESERTA" lalu nama lengkap ujian di
baris kedua, permintaan pemilik produk di hari yang sama. Dipilih dari
pertanyaan: ujiannya dipilih di halaman cetak (otomatis tanpa tombol tidak
dipilih), dan nama lengkapnya isian baru di Sebutan ujian (nama tetap dari
aplikasi tidak dipilih). Hal yang gampang rusak:

1. **Pilihannya `?ujian=UTS` atau `UAS`** lewat tombol di bilah atas yang
   tidak tercetak, bertulisan sebutan sekolah (PTS, PAS). Selain itu,
   termasuk `UH`, diabaikan dan jatuh ke tebakan.
2. **Tebakannya jenis ujian paket terbaru untuk kelas itu** lewat
   `paket_kelas`, di `KartuController::ujian`, karena paket UAS dibuat sesudah
   paket UTS. Ulangan harian tidak dihitung. Belum ada paket berarti UTS.
3. **Nama lengkap dari `TampilanSekolah::namaLengkap`,** kunci
   `nama_lengkap_uts` dan `nama_lengkap_uas`, bawaannya Ujian Tengah Semester
   dan Ujian Akhir Semester, paling banyak 40 huruf. Ditulis kapital lewat CSS.
4. **Judul 12 piksel dan logo 10 mm** sejak 19 November 2026, supaya
   PENILAIAN AKHIR SEMESTER muat sebaris di antara dua logo. Kalau terlipat
   tiga baris, enam belas kartu tumpah ke halaman ketiga.
5. `KartuController::tampilkan` menerima `Request`, supaya kartu simulasi ikut
   membaca `?ujian` dan alamat tombolnya.

**Sebutan nomor induk kepala sekolah dipilih,** permintaan pemilik produk di
hari yang sama karena kepala sekolah swasta sering tidak punya NIP. Pilihannya
`TampilanSekolah::SEBUTAN_NOMOR_KEPALA`: NIP, NIY, NIPY, NUPTK, bawaannya NIP,
disimpan di `sebutan_nomor_kepala`. Nomornya tetap di `nip_kepala_sekolah`,
supaya isian lama tidak hilang. Tercetak di kartu ujian dan rapor.

Diperiksa lewat PDF Chrome tanpa layar dan tangkapannya, termasuk bingkai 320
dan 360 piksel tanpa gulir ke samping. Layar Pengaturan dengan dua baris logo,
isian nama lengkap, dan pilihan sebutan nomor belum dilihat lewat browser.
Tesnya di `SiswaKartuTest`, `TampilanTest`, `SimulasiTest`, dan `RaporTest`.

## Perubahan 18 November 2026: tanda tangan digital kepala sekolah

Operator mengunggah foto tanda tangan kepala sekolah di Pengaturan → Identitas
sekolah, latarnya dibuang otomatis, lalu dipasang di ruang tanda tangan kartu
ujian dan rapor, permintaan pemilik produk. Dipakai di keduanya, pilihan
pemilik produk (kartu saja tidak dipilih). Tidak ada migrasi.

Satu pintunya `App\Support\TandaTangan`: `simpan`, `hapus`, `alamat`, `jalur`,
dan `bersihkan`. Hal yang gampang rusak:

1. **Disimpan di cakram privat `local` (`storage/app/private/ttd`), bukan
   `public` seperti logo,** karena tanda tangan bisa dipakai memalsukan surat.
   Disajikan `GET /tanda-tangan-kepala` (`TandaTanganController`) hanya untuk
   operator dan guru, dengan sekolah dari akun yang masuk, tanpa parameter
   model. Jangan memindahkannya ke `public`.
2. **`deploy/cadangan.sh` menyalin `storage/app/private/ttd` sendiri,** karena
   cadangan berkas lain hanya `storage/app/public`.
3. **Latar dibuang dengan kertas setempat,** bukan satu warna kertas untuk
   seluruh foto. `kertasSetempat` mengambil persentil 90 tiap petak 32 piksel
   lalu menghaluskannya di antara titik tengah petak. Versi pertama memakai
   satu warna kertas, dan foto tiruan berbayang ditolak karena sisi gelapnya
   terbaca tinta. Kedalaman tinta dari persentil 99,95 selisih terhadap kertas
   setempat, karena goresan sering kurang dari satu persen foto. Di bawah 60
   ditolak dengan `TandaTangan::PESAN`. Goresan di bawah 20% kedalaman dibuang
   sebagai bintik kertas, tepi goresan setengah tembus dengan campuran kertas
   dikeluarkan supaya tidak berbayang putih. Foto 800 x 500 sekitar 0,6 detik.
4. **Dipotong rapat ke goresannya** dengan sisa 4 piksel dan disimpan PNG
   paling lebar 400 piksel, supaya letak di tengah ruang tanda tangan tepat.
5. **Letaknya tidak menambah tinggi kartu.** `<img>` absolute di dalam
   `.ruang`, tengah mendatar. Kartu: puncaknya pas di bawah tulisan Kepala
   Sekolah (`max-height` 6,2 mm, `bottom` -1,2 mm, ruang 5 mm sejak kartu
   jadi delapan per lembar). Puncaknya = tinggi ruang ditambah `bottom`,
   lebih dari itu menutupi tulisan Kepala Sekolah. Rapor: `max-height` 18,5 mm di ruang 16 mm. Pratinjau di
   `AturTampilanSekolah.vue` meniru kartu di atas latar kotak kotak, dengan
   tanggal dari prop `hariIni` yang ditulis server.
6. **`TampilanController::update` membawa `ttd_kepala`** bersama kedua logo,
   dan `SimulasiSekolah` membuangnya. Tesnya di `TandaTanganTest` dan
   `SimulasiTest`.

Diperiksa dengan foto tiruan berbayang bertinta biru di scratchpad dan kartu
lewat PDF Chrome tanpa layar. Belum dicoba dengan foto tanda tangan sungguhan
dari HP, dan rapor bertanda tangan belum dilihat tangkapannya. Tesnya di
`tests/Feature/Operator/TandaTanganTest.php`, `SiswaKartuTest`, dan `RaporTest`.

## Perubahan 19 November 2026: soal utuh dan komposisi di Periksa paket

Pemilik produk minta operator bisa melihat soal, kunci, dan tipe soal dari
paket yang diajukan guru, beserta komposisi tipe soalnya. Datanya sudah ada,
tetapi tampil sebagai daftar ringkas yang harus diketuk satu per satu. Pemilik
produk memilih soal utuh tanpa diketuk, membatalkan daftar ringkas 17 November
2026. Tidak ada migrasi.

Halaman `Operator/PeriksaPaket.vue` sekarang satu kartu per soal berisi nomor,
lencana jenis, bobot, lalu badan soal lewat `Komponen/IsiSoal.vue`: cerita,
teks, gambar, dan pilihan A sampai E dengan kunci hijau. Kartu ringkasan di atas
mendapat kotak berlabel komposisi tipe soal (Pilihan ganda 15, Esai 3) dan satu
baris jumlah soal cerita dan bergambar. Hal yang gampang rusak:

1. **`IsiSoal.vue` dipakai juga `DetailSoal.vue`,** jadi layar Ambil dari bank
   dan tampilan baca saja paket guru ikut berubah kalau komponen itu diubah.
   Peta `JENIS` diekspor dari sana, jangan ditulis ulang.
2. **Cerita ditulis sekali di soal pertamanya,** lewat `awalCerita` yang
   membaca `stimulus_id` di tiap soal dari `lihat`. Soal berikutnya menulis
   "Cerita sama dengan soal 3". Ini bergantung pada `UrutanSoal::urutkan` yang
   menjaga soal satu cerita berurutan.
3. **Komposisi dihitung di layar dari prop `soal`,** tanpa query baru. Selama
   paket disegel prop itu kosong, jadi komposisinya ikut tidak tampil.
4. Gambar `loading="lazy"`, karena paket bergambar dibuka di HP operator.
5. **Keterangan judul hanya nama guru,** atas permintaan pemilik produk di
   hari yang sama karena baris itu padat dan nama gurunya terpotong. Mapel dan
   jenis ujian tidak diulang karena sudah ada di nama paket. Kelas tujuan
   pindah ke kartu ringkasan sebagai "Untuk 8 kelas" beserta namanya, dengan
   angka dari `paket.jumlah_kelas` di `lihat`. Di HP kelas tujuan jadi
   terbaca, karena keterangan judul memang disembunyikan di sana.

## Perubahan 19 November 2026: pemeriksaan sisi siswa

Pemilik produk minta jalur siswa diperiksa lagi untuk bug, celah keamanan, dan
kesalahan tampilan. Kunci jawaban tetap aman. Yang diperbaiki di bawah, tiap
perbaikan dimulai dari tes yang merah di kode lama. Pemilik produk memutuskan
empat hal: tombol Muat ulang di bilah atas, tombol Kumpulkan juga di bawah soal
terakhir dan keduanya baru hidup di 10 menit terakhir, ujian terlewat
disembunyikan dari beranda, dan tidak ada kalimat peringatan kunci di kotak
token. PRD 9.4, 9.5, 9.6, 10.5, 11.2, 11.3, dan 12 sudah diperbarui. Tidak ada
migrasi dan alamat API tetap tujuh.

Hal yang gampang rusak:

1. **Middleware `peserta` menjalankan semua tahap di `DB::transaction`, dan
   `lewatTokenSesi` memakai `lockForUpdate()`.** Dulu hanya `mulai`, jadi
   kiriman sinkron yang sudah lolos pemeriksaan tetap menulis jawaban sesudah
   pengawas atau penutup otomatis mengumpulkan dan menilai, melanggar PRD 9.4.
   `KumpulkanPeserta::tutup` juga membaca ulang status dengan kunci dan berhenti
   kalau sudah dikumpulkan, supaya salinan basi tidak menilai dua kali dan
   menimpa jam kumpul. Tesnya `test_kiriman_dari_hp_mengunci_baris_pesertanya`
   dan `test_salinan_basi_tidak_menimpa_pengumpul`.
2. **`mulai` menerima `tujuan`, nomor kepesertaan yang dipilih siswa,** lewat
   `mesin.mulai(token, tujuan)` dari beranda dan dari HP terkunci yang masuk
   lagi. Dulu siswa dari rumah dengan dua ujian sehari mendapat kepesertaan
   pagi yang sudah dikumpulkan selama ruang pagi belum ditutup. **Bukan
   `peserta_id`,** karena isian itu milik hitungan keluar dari isi perangkat,
   yang bisa milik ujian lain, dan HP lama tetap mengirimnya begitu.
3. **Beranda siswa membuang kepesertaan `belum_masuk` yang ruangnya ditutup
   atau jam selesainya lewat.** Yang sudah mengerjakan tetap tampil, dan di
   ruang yang tidak berjalan ditulis "Panggil pengawas untuk melanjutkan".
4. **`kirim.js` punya `batasMs` dan `signal`.** Sinkron dibatasi 20 detik dan
   kumpulkan 60 detik, karena kiriman yang menggantung dulu menahan semua
   kiriman berikutnya lewat `sedangKirim`. **`mulai` dan kabar keluar
   `keepalive` sengaja tanpa batas:** mulai yang dibatalkan padahal sudah
   diterima server dibalas `sesi_pindah` saat diulang. Status 401 dan 419 jadi
   kode `perlu_masuk`, seperti 429 jadi `terlalu_sering`.
5. **Semua kiriman mesin lewat `kirimMesin`,** yang menyalakan
   `keadaan.perluMasuk` dan mematikannya lagi begitu ada kiriman diterima.
   Layar Masuk lagi di `Ujian.vue` menautkan ke `/siswa`. Selama layar itu,
   keluar halaman tidak dihitung, karena tombolnya sendiri meninggalkan halaman
   dan hitungannya akan mengunci siswa begitu ia masuk lagi.
6. **`kumpulkan` memakai satu janji selama masih berjalan.** Di 00:00 hitung
   mundur halaman dan denyut sama sama mengumpulkan. Batas 60 detik wajib tetap
   ada, kalau tidak satu kiriman yang menggantung menahan semua kumpulan.
7. **Tombol Muat ulang tidak memuat ulang halaman.** `mesin.muatUlang`
   membatalkan sinkron yang menggantung, menunggu `kirimanSinkron` selesai,
   lalu `sinkron({ paksa: true })`. Halamannya menaikkan `:key` di `<main>`
   supaya gambar yang gagal diminta lagi. Muat ulang lewat browser tetap
   terhitung keluar halaman, karena HP tidak bisa membedakannya dari menutup
   browser lalu membuka WA. Menarik layar ke bawah dimatikan lewat
   `overscroll-behavior-y: contain` di `html` dan `body` selama layar ujian
   terbuka.
8. **Tombol Kumpulkan hidup di 10 menit terakhir** (`MENIT_KUMPULKAN` di
   `Ujian.vue`), di lembar Nomor soal dan di bawah soal terakhir, dengan
   `pesanKumpulkanNanti`. Hanya di layar. Siswa yang menembusnya lewat alat
   pengembang hanya merugikan dirinya, dan pengawas yang menjaga ruangan.
9. **`bersihkan` dan `buangSoal` ikut membuang gambar `/storage/soal/` dari
   semua simpanan `caches`,** supaya siswa sesi berikutnya di PC lab tidak bisa
   membukanya. Dijaga `typeof caches` karena simpanan itu tidak ada lewat http.
10. **Gambar diperbesar seukuran aslinya** lewat `max-w-none
    min-w-[min(100%,48rem)] shrink-0` di lapisan `overflow-auto`. Tanpa
    `shrink-0` flex memampatkannya lagi selebar layar.
11. **Teks soal, cerita, dan pilihan `wrap-break-word`,** pilihan juga
    `min-w-0`. Tanpa itu alamat panjang melebarkan tombol keluar layar.
12. Beranda menampilkan kartu kuning `pesanTertinggalDiBeranda` kalau isi
    perangkat milik siswa itu sudah tanpa soal tetapi masih punya jawaban
    tertunda, karena memulai ujian lain di perangkat yang sama membuangnya.
    Bagian token jadi `<form>`, jadi Enter di papan ketik mengirim token.

Dicatat dan tidak diubah: kunci keluar halaman hanya ditegakkan di HP, jadi
siswa yang paham alat pengembang di PC lab bisa membukanya sendiri walaupun
papan pantau tetap menulis Terkunci. Menegakkannya di server berisiko membuang
jawaban siswa jujur yang belum terkirim saat terkunci. Halaman selesai butuh
jaringan, `/api/ujian/kumpulkan` tanpa pembatas laju, dan kiriman buatan yang
aneh dibalas 500 untuk pengirimnya sendiri.

Diperiksa lewat browse di 360 piksel di porta 8020 dengan siswa, paket, dan
ruang sementara yang sudah dihapus lagi: Enter di token, bilah atas empat hal
sebaris, alamat panjang tidak melebar, gambar diperbesar bisa digeser,
Kumpulkan mati lalu hidup sesudah sisa waktu diturunkan dan Muat ulang
ditekan, dan layar Masuk lagi sesudah `POST /keluar`. Belum dicoba di HP
sungguhan: tarik layar ke bawah dan Enter di papan ketik Android. Tesnya di
`SinkronUjianTest`, `KumpulkanOlehPengawasTest`, `DariRumahTest`,
`BerandaSiswaTest`, `tests/js/kirim.test.js`, `mesin.test.js`,
`kumpulkan.test.js`, dan `pesan.test.js`.

## Perubahan 19 November 2026: pecahan bertumpuk

Pemilik produk minta rumus matematika bisa memakai pecahan yang ditulis ke
bawah, bukan hanya sebaris. Dipilih dari pertanyaan: tanda `[[atas/bawah]]`
yang disisipkan tombol Pecahan (garis miring berkurung otomatis tidak dipilih,
karena soal lama dan tulisan biasa seperti (Senin)/(Selasa) ikut berubah), dan
pecahan dari Word yang ditempel ikut bertumpuk. PRD 7.2 dan lampiran template
soal sudah diperbarui. Soal tetap teks polos, server tidak berubah, tidak ada
migrasi, dan tidak ada pustaka rumus.

Satu pintunya `resources/js/soal/rumus.js`: `potong` mengubah teks jadi
potongan teks dan `{ atas, bawah }` bersarang, `datar` menulisnya ulang
sebaris berkurung, dan `kurung` yang pindah dari `tempel.js`. Gambarnya
`Komponen/TeksRumus.vue` dengan kelas `.pecahan` di `app.css`. Hal yang
gampang rusak:

1. **`rumus.js` ikut terunduh ke HP siswa, jadi jangan mengimpor `tempel.js`
   dari sana.** `tempel.js` yang mengimpor `rumus.js`. Potongan halaman siswa
   hanya bertambah `TeksRumus` sekitar 1,6 KB.
2. **Tampilan utuh memakai `<TeksRumus :teks>`, ringkasan yang dipotong
   `line-clamp` atau `title` memakai `datar()`.** Utuh: layar ujian siswa,
   `PratinjauSiswa`, `IsiSoal` (DetailSoal dan Periksa paket), lembar jawaban,
   teks soal Koreksi esai, Periksa soal impor, dan pilihan analisis butir.
   Ringkas: daftar soal beserta "Kunci: ...", Atur cerita, Atur tidak diacak,
   kartu cerita aktif, Ambil dari bank, tampilan baca saja paket, butir analisis,
   dan cerita di Periksa soal impor. Layar baru yang menampilkan teks soal atau
   pilihan wajib ikut aturan ini. Jawaban esai siswa tetap mentah.
3. **`TeksRumus` tanpa pembungkus,** jadi `<p>` induknya tetap memegang
   `whitespace-pre-line`, ukuran huruf, dan `wrap-break-word`. Anak tengah
   `.pecahan` adalah `sr-only` "per" untuk pembaca layar.
4. **`.pecahan` hanya `inline-flex` dan garis bawah,** tanpa `color-mix` dan
   `:has`, dan hurufnya tidak diperkecil karena layar siswa minimal 16 piksel.
5. **Tanda yang belum lengkap tampil apa adanya,** supaya tulisan setengah
   jadi di pratinjau tidak hilang. Pembelahnya garis miring pertama yang tidak
   bersarang dan tidak berkurung, jadi `[[(a/b)/c]]` terbelah di garis kedua.
6. **Tempel Word:** `m:f` dan `mfrac` bergaris jadi `[[atas/bawah]]`. Pecahan
   Word yang sebaris atau miring (`m:type` `lin`, `skw`, `noBar`) dan MathML
   `bevelled` atau `linethickness="0"` tetap sebaris. Pecahan di dalam pangkat
   atau indeks tetap sebaris lewat `datar` di `kecilkan`, `x^(1/2)`.
7. **Tombol Pecahan mencatat kotak tujuannya saat ditekan,** karena isian
   Atas ikut tercatat `catatKotak` di `TulisSoal` begitu dipilih. Kotak soal
   menyimpan letak kursor dan bloknya walau fokus pindah, jadi tulisan yang
   diblok jadi isi Atas lalu digantikan pecahannya. Enter di Atas pindah ke
   Bawah, Enter di Bawah menyisipkan, keduanya `.prevent` supaya formulir
   soal tidak terkirim.
8. Jalur Excel tidak berubah. Tandanya terbaca apa adanya dan ikut pulang
   pergi lewat Unduh Excel.
9. Kotak cerita di `AturCerita.vue` tidak punya papan Rumus. Pecahan di cerita
   lewat tempel dari Word atau mengetik tandanya.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan paket 20
database dev: tombol Pecahan tanpa blok dan dengan blok, Enter dan Batal,
pratinjau HP siswa dengan pecahan bersarang dan pilihan berpecahan, tanpa geser
ke samping. Draf perangkatnya sudah dibuang. Layar ujian siswa sungguhan belum
dilihat lewat browser, hanya lewat `PratinjauSiswa` yang memakai komponen dan
kelas yang sama. Tesnya di `tests/js/rumus.test.js`, `tests/js/tempel.test.js`,
dan `EksporSoalTest`.

## Perubahan 19 November 2026: rumus lebih lengkap

Sore hari yang sama pemilik produk minta pangkat apa saja (bukan hanya angka
dan n), logaritma, dan integral. Dipilih dari pertanyaan: pangkat **tetap mode
ketik seperti Word** (isian seperti Pecahan tidak dipilih), logaritma **²log 8**
dengan basis di kiri atas (log₂ 8 tidak dipilih), dan tambahan sigma dengan
batas, limit, akar bergaris atas, dan indeks apa saja. Indeks dibuat mode ketik
seperti pangkat, bukan isian seperti tulisan pilihannya, supaya tombol x² dan
x₂ yang bersebelahan bekerja sama. PRD 7.2 dan lampiran template soal sudah
diperbarui. Soal tetap teks polos, server dan Excel tidak berubah.

Tandanya ditulis di kepala `resources/js/soal/rumus.js`: `x^(a+b)` `x^2` untuk
pangkat, `U_(n+1)` `x_1` untuk indeks, `^(2)log 8`, `∫_(0)^(2)`, `∑_(i=1)^(n)`,
`lim_(x→0)`, dan `√(x+1)` `∛(8)` `⁵√(x)`. `potong` mengembalikan token berjenis
(`pecahan`, `pangkat`, `indeks`, `batas`, `akar`), dan `TeksRumus.vue`
menggambar tiap jenis. Peta huruf pangkat beserta `naik`, `turun`, dan `batas`
pindah ke `rumus.js`. Hal yang gampang rusak:

1. **`^` dan `_` hanya dibaca kalau diikuti kurung berpasangan, deretan angka,
   atau satu huruf.** Akibatnya tulisan biasa seperti `data_siswa` ikut
   terbaca indeks. Diterima karena jarang ada di teks soal. Akar hanya kalau
   diikuti kurung, jadi `√8` tetap teks biasa.
2. **Batas hanya terbentuk kalau pangkat atau indeks menempel langsung
   sesudah ∫∬∭∮∑∏ atau `lim`.** ∫ batasnya di samping kanan, ∑ ∏ dan lim di
   atas dan bawah. Urutan DOM lambang, dari, sampai supaya pembaca layar
   membacanya benar, dan batas atas dinaikkan lewat `order` di CSS.
3. **Logaritma tidak punya token sendiri.** Pangkat di depan `log` sudah
   tampil sebagai basis kiri atas.
4. **`.akar` dan `.batas-samping` `white-space: nowrap`,** kalau tidak lambang
   ∫ atau √ tertinggal sendirian di ujung baris HP sementara isinya turun.
   Tombol ∫ dan ∑ memakai spasi tak terpatahkan sesudah lambang untuk alasan
   yang sama.
5. **Mode x² dan x₂ menyisipkan `^()` atau `_()` dan menaruh kursor di
   dalamnya.** Menekan lagi mencari kurung tutup lewat `tutupKurung`: kosong
   dibuang, yang semua hurufnya punya huruf pangkat diganti Unicode (`^(2)`
   jadi `²`), lalu kursor keluar. `ketikKecil` dan `hurufKecil` sudah dibuang,
   jadi ketikan papan ketik HP yang menyusun kata kini ikut masuk pangkat.
6. **Keadaan mode dipegang `ketikan` di `PapanRumus.vue`, bukan dibaca dari
   `arah`,** karena nilai v-model baru kembali dari induk sesudah digambar
   ulang. Ini ketahuan lewat browse: penekanan cepat membuka kurung baru
   alih alih menutup. `arah` yang jadi null dari luar (simpan, tutup papan)
   hanya melupakan `ketikan`, kurungnya dibiarkan karena tetap tampil benar.
7. **Tombol berisian satu daftar `RUMUS`,** berisi label isian, yang wajib,
   isian yang diisi tulisan terblok (`blok`), dan `susun`. Ref isiannya lewat
   ref fungsi per urutan, karena larik ref bawaan v-for tidak menjamin urutan
   dan Enter pindah ke isian berikutnya. √ ∫ ∑ keluar dari deretan simbol biasa.
8. **Tempel Word dan MathML menulis ∫ ∑ ∏ dan lim dengan batas** lewat
   `bawahAtas` di `tempel.js`, jadi rumus Word `∫₀²` sekarang `∫_(0)^(2)`.
9. Potongan halaman siswa `TeksRumus` sekarang sekitar 2,1 KB terkompresi,
   tetap tanpa `tempel.js`.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan paket 20
database dev: mode x² dan x₂ termasuk pangkat dan indeks berturut turut, blok
lalu x², tiap tombol berisian, dan pratinjau HP siswa tanpa geser ke samping.
Draf perangkatnya sudah dibuang. Layar ujian siswa sungguhan dan HP Android
sungguhan belum dicoba. Tesnya di `tests/js/rumus.test.js` dan
`tests/js/tempel.test.js`.

## Perubahan 19 November 2026: kartu Buat paket di beranda guru

Guru yang belum membuat paket dulu melihat "Tidak ada yang perlu dikerjakan"
bercentang hijau, padahal operator sudah menagih soal, karena tagihan setoran
hanya dibaca dari paket yang sudah ada. Pemilik produk memilih: kartu muncul
untuk tiap jenis ujian yang target soalnya sudah diisi operator, dan hilang
begitu guru punya satu paket jenis itu. Tetap sampai semua mapel ada, dibaca
dari buku nilai, ditawarkan dan tidak dipilih. PRD 11.5 sudah diperbarui.
Tidak ada migrasi.

Satu pintunya `PekerjaanGuru::belumAdaPaket`, butir berjenis `paket_baru`
dengan lencana kuning Belum ada paket. Hal yang gampang rusak:

1. **Hanya jenis ujian yang `jumlah_soal_ditulis`-nya terisi.** Tanpa target
   guru belum bisa membuat paket, jadi tidak ditagih, dan keadaan kosong
   tetap tampil.
2. **Satu paket apapun mapel dan statusnya menghapus kartu,** termasuk paket
   terkunci. Aplikasi tidak tahu guru mengajar mapel apa sejak pengampu
   dihapus 3 Oktober 2026.
3. **Tombolnya ke `/guru/paket/baru?jenis=UAS`,** dan
   `Guru\PaketUjianController::baru` mengirim `jenisAwal` hanya untuk UTS dan
   UAS. Ulangan harian tidak punya `periode_setoran`, jadi tidak pernah
   ditagih.
4. Sisa hari dan tenggat lewat `PekerjaanGuru::tenggat`, dipakai juga
   tagihan setoran.

Tesnya di `PekerjaanGuruTest` dan `PaketBaruTest`.

## Perubahan 19 November 2026: ikon tab mengikuti logo sekolah

Dulu tab browser tanpa ikon, karena `public/favicon.ico` kosong. Atas
permintaan pemilik produk ikon tab sekarang logo yang diunggah operator di
Pengaturan. Sekolah tanpa logo dan superadmin mendapat bulatan huruf awal
berwarna sekolah, pilihan pemilik produk (ikon bawaan browser tidak dipilih).
Server tidak berubah, tidak ada migrasi.

Satu pintunya `ikonTab` di `resources/js/merek.js`, dipasang `pasangMerek`
bersama warna dan judul tab. Hal yang gampang rusak:

1. **`app.blade.php` menulis `<link rel="icon">` dari `merek.logo`, atau
   `data:,` kalau kosong,** supaya browser tidak meminta `favicon.ico` yang
   kosong. Logonya tidak ditambah kunci baru di prop `merek`.
2. **Warna bulatan dibaca dari `--color-merek-700` lewat
   `getComputedStyle`,** sesudah `data-warna` terpasang. Hex palet tetap hanya
   di `app.css`. Kalau terbaca kosong jatuh ke biru bawaan.
3. **`ikutiMerek` memakai `immediate: true`,** karena bulatan huruf hanya
   digambar di browser. Tanpa itu halaman pertama sekolah tanpa logo tidak
   punya ikon sampai pindah halaman.
4. **Huruf dari `merek.nama` dengan kata jenjang di depan dilewati** beserta
   Negeri atau Swasta, jadi SMK Swasta Galang Insan Mandiri berhuruf G, bukan
   S untuk semua SMK.

Diperiksa lewat browse di porta 8020: layar masuk berhuruf U, operator
sekolah 3 berganti C tanpa memuat ulang, dan logo sementara di sekolah 3 yang
sudah dilepas lagi. Tab sungguhan tidak terlihat di browse tanpa layar. Tesnya
di `tests/js/merek.test.js`.

## Perubahan 19 November 2026: grafik ringkasan beranda operator dan kertas yang dihemat

Dua permintaan pemilik produk. **Setoran soal** mendapat perkiraan kertas di
bawah batang kemajuan: "Setara 90 lembar kertas kalau dicetak". **Beranda
operator** mendapat kartu grafik Ringkasan di samping Alur kerja, berisi donat
status paket, batang soal per jenjang, batang soal per jenis ujian, dan baris
kertas yang sama. Ini sengaja membatalkan sebagian aturan beranda operator
("papan paket, bukan dasbor statistik", tanpa kolom kanan). Sudah ditanyakan,
dan pemilik produk setuju dengan syarat **grafiknya bisa diklik**: potongan,
baris legenda, dan batang menyaring tabel Semua paket lalu menggulir ke sana.
Tidak ada migrasi dan tidak ada pustaka grafik.

Pilihan yang tidak dipilih: kertas dihitung dari siswa yang sudah ujian, 20
soal per lembar, dan grafik yang hanya untuk dibaca.

Hal yang gampang rusak:

1. **Rumus kertas satu tempat, `lembarKertas` di `resources/js/setoran.js`:**
   tiap siswa sasaran mendapat `ceil(soal terkumpul / 10)` lembar soal
   ditambah satu lembar jawaban (`SOAL_PER_LEMBAR`). Soal terkumpul tidak
   melebihi target, dan paket tanpa soal atau tanpa target tidak dihitung.
   Menerima baris bertarget `minimal` (Setoran soal) dan `target` (beranda).
   **Sejak 21 November 2026 `hitungKertas` menggantikannya,** lihat bagian
   perkiraan kertas lebih akurat di akhir berkas.
2. **Siswa sasaran per paket lewat `SasaranMapel::jumlahSiswaPaket`,** satu
   query untuk semua paket, dipakai `SetoranSoal::tagihan` dan
   `BerandaOperator::paket` sebagai kunci `siswa`. Paketnya wajib memuat
   `kelas:kelas.id` dan mapel beserta jurusan dan agama. Jangan menghitung
   anggota kelas sendiri, nanti paket agama menghitung seisi kelas.
3. **Logika grafik di `resources/js/beranda.js`** (`perStatus`, `perJenjang`,
   `perJenis`, `saringPaket`), diuji `tests/js/beranda.test.js`. Urutan dan
   nama status kembar dengan `status()` di `TabelPaket.vue`: Dikembalikan adalah
   draf yang membawa catatan. Kalau satu diubah, ubah yang lain.
4. **Warna donat di `STATUS`** satu tingkat lebih pekat dari lencana
   `TabelPaket`, dan Draf sengaja abu. Legenda selalu bertulisan dan berangka,
   jadi warna bukan satu satunya penanda.
5. **Kartu batang "soal terkumpul" lama di beranda sudah dibuang,** angkanya
   pindah ke angka utama kartu Ringkasan. Jangan dikembalikan, nanti ditulis
   dua kali. Setoran soal tetap memakai batangnya.
6. **Batang jenjang dan jenis ujian hanya tampil kalau lebih dari satu,**
   kalau tidak angkanya sama dengan angka utama.
7. **Kartu Ringkasan sorotan utama, selebar halaman di paling atas,** di atas
   Alur kerja, permintaan pemilik produk di sore yang sama. Menggantikan dua
   kolom berdampingan yang dibuat siangnya. Isinya angka utama persen besar,
   donat tebal berujung bulat (tengahnya jumlah paket), batang, dan kotak
   kertas `merek-50`. Tiga kolom mulai `xl`, dua mulai `md`, satu di HP,
   lewat computed `susunan` yang membuang kolom kosong.
8. **Klik grafik menyaring tanpa menggulir.** Dulu langsung menggulir ke
   tabel, dan dengan kartu di paling atas operator kehilangan grafiknya.
   Baris pilihan di dasar kartu menulis "Terkunci · 2 paket" dengan tombol
   Lihat 2 paket yang menggulir (emit `lihat`) dan Lepas. Baris ini juga
   pengganti keterangan melayang di HP. Tombol "Terkunci · 2 ✕" di judul
   Semua paket tetap. Saringan tidak diingat dan tidak masuk alamat.
9. **Keterangan melayang hanya untuk tetikus dan papan ketik.** Fokus sesudah
   sentuhan dilewati lewat `lewatSentuhan`, karena Chrome di HP ikut
   memfokus tombol yang diketuk. Boleh berbayangan karena melayang di atas
   halaman, seperti lima benda di aturan bayangan.
10. **Persen selalu `persenBulat` di `beranda.js`, dibulatkan ke bawah.**
    Dengan `Math.round` 1109 dari 1110 tertulis 100%.
11. **Letak potongan donat dari `potonganDonat`.** Tiap potongan dikurangi
    celah dan dua ujung bulat. Porsi yang terlalu kecil jadi titik, dulu
    akhirnya jatuh sebelum awalnya dan busurnya tergambar terbalik. Titik
    digambar `l 0.01 0`, karena jalur sepanjang nol tidak digambar browser.
12. **Yang memudar hanya teman sekelompok pilihan,** jadi memilih status tidak
    memudarkan batang jenis ujian. Legenda hanya mati kalau jumlahnya nol dan
    tidak sedang dipilih.
13. **Gerak saat muncul sekali saja** lewat `muncul` di `onMounted`, 600 ms
    `ease-laci`, dan `motion-reduce:transition-none` di tiap elemen bergerak.
14. `BerandaOperator::paket` sekarang juga mengirim `jenjang`, yang sejak dulu
    dibaca kartu HP `TabelPaket` tetapi tidak pernah dikirim beranda.

Diperiksa lewat browse di porta 8020 sebagai operator sekolah 3 di 360, 1366,
dan 1920 piksel: keterangan melayang saat diarahkan, klik potongan Terkunci
menyaring tabel jadi dua paket tanpa menggulir, Lihat 2 paket menggulir,
ketukan di HP tanpa keterangan melayang, tanpa geser ke samping di HP, dan
`.wadah-tabel` 0. Data dev hanya satu jenjang, jadi batang jenjang belum
terlihat, dan porsi donat kecil hanya lewat tes.
Tesnya di `tests/js/beranda.test.js`, `tests/js/setoran.test.js`,
`SasaranMapelTest`, `PapanSetoranTest`, dan `BerandaOperatorTest`.

## Perubahan 19 November 2026: sisi guru lebih hidup

Pemilik produk minta sisi guru dimodernkan dan ditambah fungsinya. Dipilih dari
pertanyaan: beranda guru, daftar Paket ujian, dan lembar jawaban siswa (Hasil,
buku nilai, dan rapor tidak disentuh), kartu per paket di beranda (donat seperti
operator dan daftar saja tidak dipilih), pekerjaan baru Nilai siap dirilis, dan
tombol status berangka di Paket ujian (dikelompokkan jenis ujian tidak dipilih).
PRD 11.5 sudah diperbarui. Tidak ada migrasi.

**Tagihan kirim buku nilai dan rapor wali kelas dibatalkan di hari yang sama.**
Keduanya sempat dibuat, muncul sejak operator mengisi tanggal rapor, lalu pemilik
produk melihatnya di layar dan menolaknya: yang dimaksud modern bukan tagihan
tambahan. Jangan dikembalikan tanpa bertanya. Tesnya
`test_buku_nilai_dan_rapor_tidak_ditagih_walaupun_tanggal_rapor_terisi`. Arah
tampilan modern untuk guru menunggu gambar contoh dari pemilik produk.

Ini sengaja membalik komentar lama "bukan kartu statistik" di `PekerjaanGuru`.
Tiap kartu tetap satu tautan ke paketnya. Jangan menambah kartu angka yang tidak
bisa diketuk.

Hal yang gampang rusak:

1. **Batang soal satu komponen `Komponen/BatangSoal.vue`,** dipakai
   `TabelPaket.vue`, beranda guru, dan daftar Paket ujian. Warna lencana status
   lewat `lencanaPaket` di `resources/js/beranda.js`, dipakai ketiganya juga.
2. **Kartu paket lewat `PekerjaanGuru::paketSaya`,** prop `paket` berisi
   `daftar` paling banyak `KARTU_PAKET` dan `jumlah`. Paket `selesai` tidak ikut.
   Ulangan harian yang bukan draf menuju `/jadwal`, sama dengan daftar Paket
   ujian, karena isinya disegel.
3. **Esai menunggu dihitung `dikumpulkan × soal esai − jawaban esai berskor`**
   di `PekerjaanGuru::hasilUjian`, tanpa menulis baris. Baris esai yang
   dikosongkan siswa baru dibuat `esaiBelumDikoreksi` saat daftar Hasil dibuka,
   jadi menghitung baris tanpa skor dulu melewatkannya dan bisa menyebut nilai
   siap dirilis padahal Rilis masih ditolak. Ini bergantung pada esai yang
   selalu ikut semua siswa (`PengundiSoal`).
4. **Siap dirilis** hanya sesudah `KoreksiEsai::alasanBelumBisa` null, esai
   belum nol, dan masih ada peserta `dikumpulkan` yang `dirilis` false.
   Tombolnya ke `/guru/hasil`, karena konfirmasi Rilis ada di sana.
5. **Keterangan pekerjaan di beranda bukan `.meta`.** Tiap potongan
   `whitespace-nowrap` dengan titik menempel di ujung potongan sebelumnya lewat
   `&nbsp;·`, supaya titiknya tidak pindah ke awal baris di HP. Koreksi dan
   rilis tidak punya kunci `sisa_hari` sama sekali, jadi `sisa` memeriksa
   `typeof`, bukan `=== null`. Itu sempat tertulis "lewat NaN hari".
6. **`SaringKeadaan.vue` menerima `daftar` dan `label`.** Bawaannya tetap
   keadaan siswa pengawas. Daftar Paket ujian hanya mengirim status yang ada
   paketnya dan menyembunyikan tombolnya kalau hanya satu status. Saring dan
   cari lewat `saringDaftarPaket`, diuji `tests/js/beranda.test.js`. Daftar
   paket guru membawa `dikembalikan`, bukan `catatan_panitia`.
7. **Urutan lembar jawaban lewat `HasilController::urutanLembar`:** peserta yang
   bukan `belum_masuk`, urut `lower(nama)`, sama dengan tombol Lihat jawaban di
   rekap. Panah kiri dan kanan pindah siswa kecuali di isian atau selagi kartu
   `tanya` terbuka, dan skor esai yang diketik tapi belum disimpan ditanyakan
   dulu lewat `tanya`.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020 sebagai Budi:
beranda dengan kartu paket, koreksi, siap dirilis, dan setoran, daftar Paket
ujian dengan tombol status, dan lembar jawaban paket 21 dengan tombol, panah
kanan, dan kartu Buang. Tanpa geser ke samping di HP. Tesnya di `PekerjaanGuruTest`, `LembarJawabanTest`, `PaketBaruTest`, dan
`tests/js/beranda.test.js`.

## Perubahan 19 November 2026: layar tulis soal lebih modern

Pemilik produk minta layar tulis soal lebih modern dan lebih enak dipakai.
Dipilih dari pratinjau: tampilan **bulatan huruf** (Google Form dan pilihan
berkartu tidak dipilih), keempat fungsi yang ditawarkan, bilah Kirim
disembunyikan di HP selama mengetik, dan pratinjau HP siswa yang lengkap seperti
aslinya dengan huruf yang tidak terlihat diperbesar (bisa dicoba dan ringkas
tanpa bingkai tidak dipilih). PRD 7.2 sudah diperbarui. Server tidak berubah,
tidak ada migrasi.

Isinya di `Komponen/TulisSoal.vue`:

1. **Kotak soal satu bingkai** lewat `.bingkai-isian` di `app.css`: bilah alat
   Gambar dan Rumus (`.tombol-alat`), papan rumus, kotak tulis tanpa bingkai
   sendiri, lalu gambar soal dengan Buang gambar. Tombol gambar sudah tidak ada
   di baris bawah. Ikon `gambar` dan `rumus` di `Ikon.vue`.
2. **Bulatan huruf** menggantikan radio bawaan. Bulat untuk PG, persegi
   `rounded-md` untuk PG kompleks, sama dengan layar siswa. Terpilih berwarna
   `merek-700` dengan tulisan Kunci di ujung kanan kotak pilihannya.
3. **Kotak memanjang** lewat arahan `vTumbuh`.
4. **Enter di kotak pilihan** pindah ke pilihan berikutnya, di pilihan terakhir
   menyimpan. **Alt+A sampai Alt+E** menjadikan kunci, Alt+B dan Alt+S untuk PG
   kategori.
5. **Tempel soal beserta pilihannya** lewat `pecahSoal` di `soal/tempel.js`,
   diuji `tests/js/tempel.test.js`.

Hal yang gampang rusak:

1. **Tinggi kotak lewat `ResizeObserver`, bukan peristiwa resize jendela.**
   Isi halaman ikut menyempit pelan pelan selama bilah samping bergerak, dan
   kotak pilihan yang diukur di tengahnya pernah terbaca 1994 piksel di HP 360.
   Pengamatnya hanya mengukur ulang kalau lebarnya berubah, supaya tinggi yang
   baru disetel tidak memicunya lagi. `field-sizing: content` tidak dipakai
   karena Chrome lama belum mengenalnya.
2. **Kotak pilihan berupa `textarea rows="1"` yang ditulis lewat `:value` dan
   `ubahPilihan`, bukan `v-model`,** supaya baris baru yang ikut tertempel jadi
   spasi. Pilihan tetap satu baris di server dan di template Excel. Tiap kotak
   bertanda `data-pilihan`, dipakai Enter untuk mencari kotak berikutnya.
3. **`pecahSoal` hanya jalan di kotak soal, untuk PG dan PG kompleks, selama
   semua kotak pilihan kosong.** Penanda wajib berurutan mulai A dan paling
   sedikit sampai B, dan yang dipakai awal A yang terakhir, karena huruf A bisa
   muncul di kalimat soal. Kata "dan" di baris Kunci dibuang sebelum hurufnya
   dibaca, kalau tidak huruf a dan d di dalamnya ikut terbaca kunci. Teksnya
   dibaca dari `teksTempelan` lebih dulu, jadi rumus Word tetap diterjemahkan.
4. **Alt+huruf dibaca dari `event.code`,** karena Option di Mac mengganti
   hurufnya.
5. **Celah `kaki` di `Utama.vue` punya prop `kakiSaatMengetik`.** Hanya
   `Guru/PerakitanPaket.vue` yang mengirim false, jadi bilah Kirim hilang selama
   `papanKetikTerbuka`. Halaman lain tetap seperti dulu.

**Pratinjau HP siswa digambar ulang** di `Komponen/PratinjauSiswa.vue`. Layarnya
360 kali 640 piksel dengan kelas yang disalin dari `Siswa/Ujian.vue` (bilah
atas empat hal, soal `text-lg`, pilihan `min-h-14` berbulatan `h-8`, bilah bawah
dua baris), lalu dikecilkan utuh lewat `zoom: 0.72`. Dulu bingkainya 256 piksel
dengan huruf 16 piksel, dan pemilik produk menilainya seperti layar yang di-zoom.
Hal yang gampang rusak:

1. **`zoom`, bukan `transform: scale`,** karena `transform` tidak mengecilkan
   ruang yang dipakai dan kartunya berongga.
2. **Kalau `Siswa/Ujian.vue` berubah, kelas di tiruan ini ikut disesuaikan.**
3. **Bukan `inert`,** supaya soal yang panjang tetap bisa digulir di dalam
   layarnya. Tombol tiruannya `span`, jadi Tab tidak masuk, dan bilahnya
   `aria-hidden`.
4. Sisa waktu dari prop `durasi` (`paket.durasi_menit`) lewat `bentukWaktu` di
   `ujian/pesan.js`, `--:--` kalau belum ada.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 sebagai Budi di paket
20: tempel soal berpilihan dengan baris Kunci, Alt+D, Enter ke pilihan B, kotak
pilihan panjang sesudah layar dikecilkan, ubah soal nomor 1 lalu Batal, PG
kompleks berhuruf persegi, dan pratinjau HP di kedua lebar. Tanpa geser ke
samping di HP. Tidak ada soal yang tersimpan selama pemeriksaan. Tempel dari Word
sungguhan dan papan ketik HP sungguhan belum dicoba, hanya peristiwa buatan.

## Perubahan 19 November 2026: seret, salin, urungkan, pilihan kembar, gambar pilihan

Pemilik produk bertanya fitur apa lagi yang dibutuhkan guru saat menulis soal,
lalu memilih lima dari sepuluh yang ditawarkan. Yang tidak dipilih: tempel
naskah utuh, coba kerjakan paket, dan gembok otomatis. PRD 7.2 dan bagian 15
sudah diperbarui. Migrasinya `2026_11_19_000100_tambah_gambar_ke_pilihan_soal`.

**Seret untuk mengurutkan** di `Komponen/DaftarSoal.vue`, lewat pegangan ikon
`geser`. Pointer Events dengan `setPointerCapture` dan `touch-action: none`,
bukan drag and drop HTML5 yang tidak jalan di layar sentuh Chrome lama. Hal
yang gampang rusak:

1. **Aturan blok sama dengan tombol naik turun,** lewat `pindahBlok` dan
   `pindahDalamBlok` di `soal/urutan.js`, diuji `tests/js/urutan.test.js`.
   Soal lepas dan cerita pindah sebagai blok, anggota hanya di dalam
   ceritanya. Dilepas berarti satu `emit('ubah')`, jadi penyimpanannya tetap
   `PUT /susun`.
2. **Tujuan dicari lewat `data-blok`, `data-urut`, dan `data-cerita`,** dan
   pencarinya dibatasi `#isi-daftar-soal`. `[data-urut]` tanpa batas itu ikut
   menemukan butir menu `Utama.vue`.
3. **Tombol naik dan turun tetap ada** untuk papan ketik dan pembaca layar.
   Di HP pegangannya di balik Atur urutan.

**Salin soal** lewat ikon `salin` di baris soal,
`POST /guru/paket/{paket}/soal/{soal}/salin` (`salinSoal`, isinya
`SoalDalamPaket::gandakan`). Salinan tetap di cerita yang sama, duduk tepat di
bawah aslinya lewat `UrutanSoal::taruh`, tidak membawa tanda tidak diacak, dan
langsung terbuka di formulir. Gambar dipakai bersama.

**Urungkan sesudah Keluarkan.** Pertanyaan "Keluarkan soal ini?" tetap ada,
pilihan pemilik produk. Hal yang gampang rusak:

1. **`hapusSoal` hanya melepas kaitan** dan mencatat soal, paket, nomor,
   bobot, dan tanda tetapnya di sesi kunci `soal_dikeluarkan`. Soal yang
   dicatat sebelumnya baru dihapus `SoalYatim` saat itu. Yang ditinggal guru
   disapu `ujian:bersihkan-gambar` hari Minggu.
2. **`kembalikanSoal` membaca sesi, bukan kiriman layar,** dan hanya
   memasang soal milik sekolah itu yang tidak terpasang di paket manapun.
3. **Tombolnya di dalam kabar hijau, berwarna putih,** karena tindakan tidak
   pernah hijau. Flash `urungkan` dibagikan `HandleInertiaRequests`, dan kabar
   bertombol tinggal 8 detik.

**Pilihan kembar** "Pilihan B dan D sama" menahan simpan, tanpa peduli huruf
besar dan spasi. Kembar di `pilihanKembar` di `soal/lembar.js` dan
`SoalDalamPaket::pilihanKembar`, yang dipakai juga `ValidasiSoalImpor` dan
layar periksa impor. Pilihan tanpa tulisan tidak dibandingkan.

**Gambar di pilihan jawaban,** kolom `pilihan_soal.gambar`, paling banyak satu
per pilihan, boleh tanpa tulisan. Hal yang gampang rusak:

1. **Pilihan terisi kalau bertulisan atau bergambar,** di semua tempat yang
   menghitung pilihan: `pilihanTerisi` di `lembar.js`,
   `SoalDalamPaket::periksaPilihan`, `PenulisSoal::tulisPilihan`,
   `BacaTemplateSoal::susunPilihanGanda`, `ValidasiSoalImpor`, dan layar
   periksa impor. Kunci ke pilihan yang kosong keduanya tetap ditolak.
2. **Baris pilihan ditulis ulang tiap disimpan,** jadi gambar lama dikirim
   balik lewat `gambar_pilihan_lama.N`, dan `SoalDalamPaket::gambarPilihan`
   hanya menerima nama yang sudah dipakai pilihan soal itu. Berkas baru lewat
   `gambar_pilihan_baru.N`.
3. **Kiriman layar wajib bernomor,** lewat `transform` di `TulisSoal.vue`.
   FormData Inertia mengirim larik sebagai `key[]` tanpa nomor, dan campuran
   berkas dengan isian kosong membuat PHP menomori berkasnya terpisah, jadi
   gambar jatuh ke pilihan yang salah.
4. **`hapusPilihan` ikut menggeser kedua larik gambar,** seperti kunci dan
   gembok. Draf perangkat menyimpan gambar pilihan sebagai data URL dan
   membuangnya bersama gambar soal kalau penyimpanan penuh.
5. **Ke HP siswa kuncinya `['id', 'teks', 'gambar']`,** dijaga
   `MulaiUjianTest`. Di `Siswa/Ujian.vue` gambarnya di dalam tombol pilihan,
   dan tombol perbesar terpisah di pojoknya supaya memperbesar tidak memilih.
6. **`BersihkanGambarSoal` dan `PemakaianSekolah::besarGambar` ikut membaca
   `pilihan_soal.gambar`.** Tanpa yang pertama semua gambar pilihan terhapus
   Minggu pertama. Tabel baru yang menyimpan nama gambar wajib ikut keduanya.
7. **Excel:** gambar di baris A sampai E (menurun) atau kolom PILIHAN A sampai
   E (mendatar lama) jadi gambar pilihan itu di `BacaTemplateSoal::tempelan`,
   bukan gambar soal. Dua gambar di satu pilihan dan gambar pilihan di
   template esai atau kategori jadi `pesan_berkas`. `TemplateSoal::tulisBlok`
   menempel gambar pilihan di barisnya, jadi Unduh Excel tetap pulang pergi.
8. **Gambar mini di formulir tulis soal di baris sendiri di bawah barisnya,**
   menjorok `pl-13`, bukan di dalam kolom kotak pilihan, karena di HP 360
   dengan Atur pilihan terbuka kolom itu tinggal 86 piksel.
   Bentuknya ubin tetap 128×96 piksel berisi gambar `object-contain`, jadi
   foto tegak dan lebar sama tinggi, permintaan pemilik produk di hari yang
   sama. Mengetuk ubin mengganti gambar, bulatan × di pojok kanan atas
   membuang, dengan area sentuh 44 piksel. **Sore harinya ubin pindah ke
   dalam kotak pilihannya,** pilihan pemilik produk: kotak pilihan jadi satu
   `.bingkai-isian` berisi textarea tanpa bingkai lalu ubin gambar, dan tanda
   kunci `border-merek-700 bg-merek-50` milik bingkai. Bulatan × di dalam ubin
   karena bingkainya `overflow-hidden`. Di HP ketiga tombol baris (gambar,
   gembok, hapus) turun ke bawah kotak lewat `flex-wrap` dan `basis-full`,
   karena di samping kotak mereka menjepitnya jadi 84 piksel.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 sebagai Budi di
paket 20: pilihan bergambar di formulir dan pratinjau HP siswa, simpan pilihan
B yang hanya bergambar sebagai kunci ("Kunci: B (gambar)"), dan buka lagi soal
itu untuk diubah dengan gambarnya utuh. Soal ujinya sudah dibuang lagi. Layar
ujian siswa sungguhan dengan gambar pilihan dan template bergambar pilihan
lewat Excel 2016 belum dilihat, hanya lewat tes. Tesnya di
`tests/Feature/Guru/SalinDanUrungkanTest.php`, `PaketUjianTest`,
`ImporSoalTest`, `EksporSoalTest`, `BersihkanGambarTest`, `MulaiUjianTest`,
`SoalYatimTest`, `IsolasiSekolahTest`, `tests/js/urutan.test.js`,
`lembar.test.js`, dan `draf.test.js`.

## Perubahan 19 November 2026: kartu Ada yang baru

Pemilik produk ingin guru dan operator tahu kalau aplikasi diperbarui, saat
masuk maupun selagi layarnya terbuka, tanpa memuat ulang sendiri. Dipilih:
otomatis lengkap dengan isinya (ditulis superadmin tidak dipilih), layar
yang terbuka memeriksa tiap 5 menit (tiap menit tidak dipilih), dan sekali
ditutup tidak muncul lagi di perangkat itu (dicatat server tidak dipilih).
PRD 11.5 sudah diperbarui. Tidak ada migrasi.

**Diubah di hari yang sama:** kartunya berkepala warna sekolah bermotif
`pita-bulatan` lewat `Komponen/KartuPembaruan.vue` (lembar dari bawah dan pita
di atas halaman tidak dipilih), pemeriksaan tiap **1 menit**, dan kartu dari
pemeriksaan **wajib**: tidak bisa ditutup lewat Esc maupun latar, satu satunya
tombol Muat ulang sekarang (boleh ditunda tidak dipilih). Jangan menambahkan
tombol Nanti tanpa bertanya.

**Sore harinya kartu muncul tiap versi baru, bukan tiap catatan baru,**
karena pemilik produk melihat kartunya tidak muncul lagi sesudah perubahan
yang tidak saya beri catatan. Versinya sidik `public/build/manifest.json`
(`PesanPembaruan::versi`, sama dengan versi aset Inertia), jadi setiap
`npm run build` dan setiap pemasangan dihitung. Kiriman berbentuk
`{versi, catatan}`. Perangkat menyimpan versi yang ditutup dan `id` catatan
yang sudah dibaca, dan catatan yang sudah dibaca diganti `KALIMAT_UMUM`
"Ada perbaikan kecil supaya aplikasi lebih lancar dan rapi." dengan judul
Aplikasi sudah diperbarui. Akibatnya perubahan yang hanya di server tanpa
mengubah tampilan tidak dikabarkan. `id` catatan boleh berakhiran `-2` untuk
pembaruan kedua di hari yang sama. Catatan tetap wajib ditulis supaya isinya
terbaca, tetapi kartunya tidak lagi bergantung padanya.

**Setiap perubahan yang terlihat di layar guru atau operator wajib menambah
satu butir di paling atas `config/pembaruan.php`,** ditulis bersama fiturnya:
`id` tanggal pemasangan, `versi`, lalu daftar halaman di `guru` dan `operator`. Tanpa
itu kartunya tidak muncul. Peran yang daftarnya kosong tidak dikabari.

**Malam harinya kartu dibaca per halaman,** meniru gambar contoh pemilik
produk, dengan ilustrasi ikon besar (tiruan layar SVG dan tangkapan layar asli
tidak dipilih). Tiap halaman satu hal baru berbentuk
`['ikon' => 'gambar', 'judul' => '...', 'isi' => '...']`: panel `merek-50` berisi
ubin ikon, baris kecil "Baru di versi 19 November 2026 · 1 dari 2", judul
tebal, satu atau dua kalimat, titik halaman, lalu Lewati dan Berikutnya.
Kepala `pita-bulatan` sudah dibuang. Kartu wajib tetap tanpa X, Lewati
melompat ke halaman terakhir, dan tombol halaman terakhirnya Muat ulang
sekarang. Ikon wajib nama yang ada di `Komponen/Ikon.vue`, bawaannya lonceng.
Halaman tanpa judul dibuang `PesanPembaruan`. Fokus awal di tombol
Berikutnya lewat `autofocus`, karena tombol X yang terfokus tergambar
bercincin. `Utama.vue` memberi kartunya `:key` dari versi, supaya kartu wajib
yang datang menggantikan kartu lain mulai dari halaman pertama.

**Sejak 20 November 2026 tiap catatan bernomor versi dan isinya berupa poin,**
atas permintaan pemilik produk supaya ringkas dan profesional. Versinya nomor
urut `versi` di tiap butir (1.0, 1.1, 1.2), naik angka belakang tiap butir
baru, dan angka depan hanya naik untuk perubahan besar atas keputusan pemilik
produk. Versi dari tanggal otomatis ditawarkan dan tidak dipilih. Kartu
menulis "Versi 1.3 · 20 November 2026", dan "1 dari 2" duduk di samping titik
halaman. `isi` tiap halaman berupa larik 1 sampai 3 poin, tiap poin frasa
pendek tanpa titik di akhir. `PesanPembaruanTest` menjaga versi yang naik,
judul paling banyak 40 huruf, dan poin paling banyak 60 huruf. Kartu kalimat
umum memakai versi catatan terbaru dan tanggal `dipasang`, yaitu tanggal
hasil bangun dari `filemtime` manifest, supaya baris versi dan tanggal
selalu ada.

Hal yang gampang rusak:

1. **Satu pintu `App\Support\PesanPembaruan::untuk`,** dipakai prop bersama
   `pembaruan` dan `GET /pembaruan`. Hanya guru dan operator. Butir yang
   lebih tua dari 30 hari diabaikan.
2. **Pemeriksaan berkala lewat `fetch` ke `GET /pembaruan`, bukan
   `router.reload`.** Kunjungan Inertia sesudah versi baru terpasang melihat
   versi aset berbeda dan memuat ulang halaman sendiri, padahal guru bisa
   sedang mengetik. Jeda dan tab tersembunyi lewat `segarBerkala` dari
   `segar.js`, 60 detik (`JEDA_PERIKSA_DETIK` di `resources/js/pembaruan.js`).
3. **Dua bentuk kartu di `Utama.vue`.** Dari prop saat masuk atau pindah
   halaman, tombolnya Mengerti. Dari pemeriksaan, kalau `id`-nya lain dari
   prop halaman, kartu wajib menyuruh memuat ulang dengan satu tombol Muat
   ulang sekarang. `KartuPembaruan` mengabaikan `tutup` dari `KartuPopup`
   selama `wajib`, pola yang sama dengan `AlarmWajib.vue`. Keduanya mencatat
   `id` di `localStorage` kunci `pembaruan-ditutup`.
4. **Alamatnya di luar `langganan` dan `perawatan`,** dengan
   `throttle:10,1,pembaruan`. Middleware `peran` mengalihkan peran lain
   ke berandanya sendiri, bukan 403.
5. **Di folder `config`,** jadi ikut tersimpan `php artisan optimize` saat
   dipasang. Di laptop config tidak disimpan, jadi perubahannya langsung
   terbaca.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020 sebagai Budi:
kartu muncul sesudah masuk, tidak muncul lagi sesudah ditutup dan dimuat
ulang, dan butir baru yang ditambah ke config selagi halaman Paket ujian
terbuka memunculkan kartu Muat ulang tanpa halaman berganti (jeda diperpendek
sementara untuk uji). Sebagai operator belum dilihat lewat browser. Tesnya di
`tests/Feature/PesanPembaruanTest.php` dan `tests/js/pembaruan.test.js`.

## Perubahan 19 November 2026: soal kembar tidak tersimpan dua kali

Pemilik produk melihat soal guru yang terduplikasi di server. Database laptop
dan beta bersih, jadi penyebabnya ditelusuri dari kode. Yang paling mungkin:
balasan simpan hilang di jaringan lemah, `onNetworkError` di `TulisSoal.vue`
menulis belum terkirim, dan guru menekan lagi padahal soal pertama sudah
tersimpan. Juga draf perangkat yang kembali sesudah halaman tertutup selagi
menyimpan, dan berkas Excel atau Ambil dari bank yang diulang. Pemilik produk
memilih soal kembar **dilewati otomatis** (ditanya dulu tidak dipilih) dan soal
kembar lama **dihapus lewat perintah server** (tanda di daftar soal tidak
dipilih). PRD 7.2 sudah diperbarui. Tidak ada migrasi.

Satu pintunya `App\Support\SoalKembar`. Hal yang gampang rusak:

1. **Kembar berarti satu paket dengan jenis, teks, gambar, cerita (teks dan
   gambar), serta pilihan urut huruf beserta kuncinya sama.** Teks
   dibandingkan sesudah spasinya dirapatkan, bukan lewat `SidikTeks`, karena
   `SidikTeks` membuang tanda baca sehingga `7+8` dan `7-8` terbaca sama.
   `sidik_teks` hanya penyaring calon. Gembok pilihan dan tanda tidak diacak
   tidak dibandingkan.
2. **`SoalDalamPaket::tulis(..., lewatiKembar: true)` menulis barisnya dulu
   lalu membuangnya kalau kembar,** supaya yang dibandingkan soal yang sudah
   dirapikan `PenulisSoal` (pilihan kosong dibuang). Yang kembali soal lamanya,
   dan pemanggil membedakannya lewat `wasRecentlyCreated`. Dipakai tulis soal
   ("Soal ini sudah tersimpan di nomor 5.", hijau supaya formulir tetap
   kosong), impor Excel, dan Ambil dari bank. **Tombol Salin
   (`gandakan`), Salin ke jenjang lain, dan simulasi sengaja tidak.**
3. **Cerita lewat `SoalDalamPaket::ceritaDi`,** yang memakai ulang cerita
   paket bertulisan dan bergambar sama. Dipakai impor dan salinan bank. Tanpa
   itu soal kembar yang dilewati meninggalkan cerita kosong, dan unggah ulang
   berkas membuat dua blok cerita bertulisan sama.
4. **Kabar impor dan bank menyebut yang dilewati,** misalnya "1 soal sudah
   masuk paket. 3 soal dilewati karena sudah ada."

**Perintah `php artisan ujian:hapus-soal-kembar`,** dengan `--lihat-saja`,
dijalankan sekali di server sesudah dipasang. Langkahnya di PANDUAN.md. Hal
yang gampang rusak:

1. **Hanya paket draf dan diajukan tanpa peserta.** Paket terkunci hanya
   disebut di keluaran.
2. **Yang disimpan soal bertanda tidak diacak kalau ada,** karena tempatnya
   dipilih guru, selain itu nomor paling kecil. Sisanya dilepas, dihapus
   `SoalYatim::bersihkan`, nomor dirapikan, dan cerita yang jadi kosong
   dihapus.
3. **Paket diajukan yang soalnya jadi kurang dikembalikan ke draf,** atas
   permintaan pemilik produk di malam yang sama, karena guru tidak bisa
   menambah soal di paket yang sudah disetor. Syaratnya
   `TerapkanKetentuan::alasanKembali` (kurang dari target atau ditolak
   `KunciPaket::alasanIsi`), kolomnya sama dengan tombol Kembalikan, dan
   catatannya "Ada 2 soal kembar yang dihapus. Tulis 30 soal dulu, baru 28.".
   `--lihat-saja` menjalankan penghapusan yang sama di dalam transaksi lalu
   membatalkannya, supaya paket yang akan dikembalikan sudah tersebut.
4. **Jangan memakai `except` untuk membuang urutan di koleksi Eloquent.**
   `Eloquent\Collection::except` membuang lewat id model, bukan urutan, dan
   versi pertama perintah ini menghapus semua soal karenanya. Ketahuan dari tes.

Dijalankan `--lihat-saja` di database laptop dan beta, keduanya bersih. Belum
dijalankan di server. Tesnya di `tests/Feature/Guru/SoalKembarTest.php`.

## Perubahan 20 November 2026: rancang ulang papan pantau

Pemilik produk menilai papan pantau di HP kurang rapi: judul bilah atas
terpotong tepat di nama ruangnya ("Ujian Tengah Semester · Ru..."), kartu
hitungan mengulang angka di tombol Buka sesi, dan kartu siswa setinggi 60
piksel sehingga satu layar hanya muat 10 siswa. Dipilih dari lima
rekomendasi dan dari pratinjau Design artifact, untuk seluruh papan pantau,
sebelum dan sesudah sesi dibuka. PRD 11.4 sudah diperbarui. Tidak ada
migrasi, alamat API tetap tujuh.

1. **Judul bilah atas hanya `sesi.ruangan`.** Ujian, mapel, ruang, dan jam
   pindah ke **kartu sesi** di paling atas. Ujiannya nama lengkap dari prop
   `sesi.ujian` (`TampilanSekolah::namaLengkap`, jenis dari paket peserta
   pertama di `Pengawas\SesiController::lihat`), mapelnya `namaMapel` dari
   kelompok daftar hadir. Prop `sesi.jam_mulai` sudah dibuang.
2. **Token dan Perbesar di dalam kartu sesi,** menggantikan bagian Token. Ruang
   yang ditutup menulis Sesi sudah ditutup beserta Buka lagi di tempat yang
   sama, menggantikan `Kosong`.
3. **Tiga langkah di kartu sesi:** Daftar hadir, Ujian berjalan, Tutup sesi,
   lewat `LANGKAH` dan `langkahKe`. Yang lewat bercentang hijau, yang sedang
   dikerjakan `merek-700`. Ruang ditutup berarti ketiganya selesai.
4. **Daftar hadir punya kotak cari nama dan dua tombol Semua dan Belum
   dicentang,** lewat `kelompokTampil`. Bukan `SaringKeadaan.vue`, karena
   tombol Semua di sana menjumlahkan tombol lain. Centang semua, seisi ruang
   maupun per mapel, disembunyikan selama mencari supaya tidak ikut
   mencentang siswa yang tidak terlihat.
5. **Kartu siswa daftar hadir `min-h-12`, bernomor, tanpa username.** Kelas
   tetap hanya di ruang gabungan (`sebutKelas`).
6. **Hitungan hadir, batang, dan Buka sesi di celah `kaki`,** dengan
   `kakiSaatMengetik` false supaya bilahnya tidak menutupi kotak cari saat
   papan ketik HP terbuka. Tulisan tombolnya cukup Buka sesi.
7. **Sesudah dibuka, kotak cari nama atau username** di bawah judul Daftar
   siswa, dipakai bersama saringan keadaan di `tampil`.
8. **Nomor urut satu sumber `nomorUrut` di `resources/js/hadir.js`,** dari
   urutan `kelompokkanHadir` yang diratakan (mapel, kelas, nama), bukan urutan
   tampil, karena server menaikkan siswa yang terputus ke atas. Sejak 30
   November 2026 nomornya baris buku absen dari server, sama dengan lembar
   cetak, lihat bagian nomor daftar hadir ikut buku absen di akhir berkas.
   Dulu ruang gabungan bernomor terus, lalu sejak 22 November mulai dari 1
   lagi di tiap mapel.
   Cari lewat `cocokCari` di berkas yang sama. Tesnya di `tests/js/hadir.test.js`.
9. **`BarisPeserta.vue` menerima prop `nomor`** dan kartunya dirapatkan
   (`py-2.5`, `gap-y-2`). Hanya papan pantau satu ruang yang mengirim nomor,
   jadi Cari peserta dan Semua siswa hari ini cukup ikut lebih rapat.
   Username tetap tampil di sana, karena siswa yang lupa username bertanya ke
   pengawas.

Tesnya `test_papan_pantau_hanya_terbuka_untuk_pengawasnya` di `BukaSesiTest`
dan `tests/js/hadir.test.js`.

## Perubahan 20 November 2026: pemeriksaan kedua sisi siswa

Pemilik produk minta potensi bug siswa saat ujian dicari lagi. Kunci jawaban
tetap aman. Empat temuan dibetulkan, dua yang pertama dimulai dari tes yang
merah di kode lama. Tidak ada migrasi dan alamat API tetap tujuh.

1. **Balasan sinkron membawa `terkunci`, dan HP menyusul.** Muat ulang lewat
   browser terhitung keluar halaman: kabar `keepalive` pasti sampai dan server
   mengunci, tetapi `perbaruiSesi({ terkunci: true })` bisa hilang selagi
   halamannya dibongkar. Dulu HP yang dimuat ulang lanjut mengerjakan padahal
   papan pantau menulis Terkunci, lalu Izinkan lanjut membuatnya meminta token.
   `terapkanBalasan` di `mesin.js` mengunci HP kalau server menulis true, tanpa
   menaikkan hitungan keluar. **Server yang menulis false tidak pernah membuka
   kunci HP,** karena kabar keluarnya bisa belum sampai. **Hanya di balasan
   sinkron, bukan `keadaan()`,** karena `MulaiUjianTest` menolak kata kunci di
   balasan mulai, dan siswa yang baru masuk selalu terbuka.
2. **Gambar soal diambil sejak layar soal siap** lewat `simpanGambarSoal` di
   `ujian/penyimpanan.js`, sesuai PRD 9.1. Dulu gambar baru tersimpan saat
   soalnya tampil. Satu per satu dan galatnya ditelan. Permintaannya dari
   halaman `/siswa/ujian`, jadi `dariLayarUjian` di service worker menyimpannya.
3. **Halaman ujian dilayani dari simpanan sesudah 5 detik** (`SABAR_HALAMAN_MS`
   di `pekerja-ujian.js`) kalau jaringan belum menjawab dan salinannya ada.
   Jaringannya tetap ditunggu lewat `waitUntil` supaya simpanannya diperbarui.
   Dulu wifi yang tersendat membuat layar putih sampai browser menyerah.
4. **`catatKeluar` di `Ujian.vue` menutup papan nomor, gambar diperbesar, dan
   kartu Kumpulkan** kecuali sedang mengirim, supaya lapisan itu tidak masih
   menunggu begitu pengawas mengizinkan lanjut.

Dicatat dan belum diubah, perlu dicoba di HP sungguhan dulu: esai menulis
IndexedDB dan menggambar ulang halaman di tiap ketukan huruf, dan
`performance.now()` di Chrome Android mungkin tidak berjalan selama HP tidur,
jadi hitung mundur di HP yang jaringannya mati bisa lebih longgar dari server.

Belum dilihat lewat browser maupun HP sungguhan. Tesnya di `KunciKeluarTest`,
`tests/js/mesin.test.js`, dan `tests/js/gambarSoal.test.js`.

## Perubahan 20 November 2026: tombol Kirim paket guru

Ada guru yang menekan Kirim tetapi paketnya tidak sampai ke operator. Dua
penyebab ditemukan dari kode dan dibetulkan. Server tidak berubah, tidak ada
migrasi.

1. **Aturan tombol Kirim di `resources/js/soal/kirimPaket.js`, kembar dengan
   `BobotOtomatis::periksa`.** Dulu layar tidak meniru dua aturan server: soal
   kurang dari dikerjakan siswa, dan esai, soal cerita, serta soal yang tidak
   diacak (`PengundiSoal::selaluIkut`) lebih banyak dari dikerjakan siswa.
   Tombolnya hidup lalu ditolak dengan kartu kuning yang tidak menyebut apa
   yang harus dilakukan. Yang paling mungkin kena guru yang menahan semua soal
   lewat Pilih soal yang tidak diacak supaya urutannya tetap, atau ujian yang
   hampir semua soalnya soal cerita. Siang harinya pemilik produk mengirim foto
   kejadian pertama: 30 soal (PG, PG kompleks, PG kategori) semuanya ditahan,
   siswa mengerjakan 25. Kalimatnya menyebut penyebab dan jumlah yang harus
   dikurangi lewat `hitungSelaluIkut`, misalnya "30 soal tidak diacak, siswa
   hanya mengerjakan 25. Kosongkan nomor 5 soal di Pilih soal yang tidak
   diacak", karena guru tidak bisa mengubah jumlah dikerjakan. Kalau aturan di
   salah satu tempat diubah, ubah yang lain. Diuji `tests/js/kirimPaket.test.js`
   dan `test_soal_tidak_diacak_melebihi_yang_dikerjakan_tidak_bisa_diajukan`.
   **Kartu `AturTidakDiacak.vue` mematikan Simpan** selama soal tidak diacak
   membuat jumlah yang selalu dikerjakan melebihi dikerjakan siswa, dengan
   tulisan "Paling banyak 25 soal tidak diacak. Kosongkan 5 lagi." Hanya untuk
   paket berpengacak, dan hanya sebanyak soal tidak diacak yang ada, jadi
   kartu tidak terkunci kalau penyebabnya soal cerita saja.
2. **Kirim yang putus di jalan memberi kabar** "Belum terkirim, jaringan
   terputus. Tekan Kirim lagi." lewat `onNetworkError` di `kirim` pada
   `Guru/PerakitanPaket.vue`, pola `TulisSoal.vue`. Dulu Inertia diam saja
   dan guru mengira paketnya sudah sampai. Tombolnya mati selama mengirim.

Paket yang sudah terkirim juga bisa kembali ke draf sendiri lewat Terapkan
ketentuan atau `ujian:hapus-soal-kembar`. Itu disengaja dan sudah bertanda
pita merah beserta catatannya.

Belum dilihat lewat browser maupun HP sungguhan.

## Perubahan 20 November 2026: kirim sesudah tenggat bertanda Terlambat

Pemilik produk bertanya apakah guru masih bisa mengirim paket sesudah tenggat
setoran lewat. Ternyata sudah bisa sejak awal: `ajukan` dan `kirimPaket.js`
tidak membaca tenggat. Yang ditambah atas pilihannya hanya tanda **Terlambat**.
PRD 7.9 sudah diperbarui. Migrasinya
`2026_11_20_000100_tambah_diajukan_pada_ke_paket_ujian`.

Hal yang gampang rusak:

1. **`paket_ujian.diajukan_pada` hanya diisi kiriman pertama** lewat
   `$paket->diajukan_pada ?? now()` di `Guru\PaketUjianController::ajukan`.
   Paket yang dikirim tepat waktu lalu dikembalikan operator, Terapkan
   ketentuan, atau `ujian:hapus-soal-kembar` tidak jadi terlambat saat dikirim
   ulang. Jangan dikosongkan saat paket kembali ke draf.
2. **Satu pintu `SetoranSoal::tenggat` dan `SetoranSoal::terlambat`,** dipakai
   `SetoranSoal::tagihan`, `BerandaOperator::paket`,
   `Operator\PaketUjianController::ringkas` (daftar dan Periksa paket), dan
   daftar paket guru. Kuncinya `terlambat`. Jangan menghitung ulang di layar.
3. **Hari tenggat sendiri masih tepat waktu,** dibandingkan lewat
   `toDateString`, sama dengan `sisaHari < 0` di `BerandaOperator`. Ulangan
   harian dan paket lama tanpa `diajukan_pada` tidak pernah terlambat.
4. **Lencana merah Terlambat duduk di bawah lencana status,** di
   `TabelPaket.vue`, `Operator/PapanSetoran.vue`, dan di samping Dikembalikan
   di `Guru/PaketUjian.vue`. Tidak ada yang ditolak karenanya.

Tesnya di `tests/Feature/Guru/KirimTerlambatTest.php`.

## Perubahan 20 November 2026: QR di kartu ujian

Atas permintaan pemilik produk, tiap kartu ujian memuat QR yang membuka layar
masuk sekolah. Dipilih dari pertanyaan: QR hanya berisi alamat masuk, sama
untuk semua kartu (username terisi sendiri tidak dipilih), dan QR di kanan
tabel data siswa supaya tetap delapan kartu per lembar (di kaki dan enam kartu
per lembar tidak dipilih). Kata sandi tidak pernah ikut di QR. PRD 7.1 sudah
diperbarui. Tidak ada migrasi.

Hal yang gampang rusak:

1. **Alamatnya `TampilanSekolah::alamatMasuk`,** dikirim `KartuController::tampilkan`
   sebagai `data-alamat-masuk` di `<body>`. Kartu simulasi ikut membuka
   `/latihan-{id}`. `url()` mengikuti alamat yang dibuka operator, jadi kartu
   yang dicetak lewat localhost berisi QR yang tidak bisa dibuka HP siswa.
   Bilah atas yang tidak tercetak menulis alamatnya dan memperingatkan lewat
   `alamatLokal`.
2. **QR digambar di browser lewat `resources/js/kartu.js`** dengan
   `qrcode-generator`, sama dengan QR kode dari HP superadmin, karena Composer
   tidak ada di laptop. Satu QR dibuat sekali lalu ditempel ke semua `.qr`.
   Berkasnya masuk `input` di `vite.config.js` dan dimuat `@vite` di
   `kartu.blade.php`, tanpa CSS aplikasi.
3. **QR di kiri bawah sejajar tanda tangan, dan pesan sekolah dibuang dari
   kartu, sejak 21 November 2026.** Hari itu susunannya sempat dua kolom (QR
   di atas tanda tangan, lalu QR berjarak dari kop dan ruang tanda tangan
   dilebarkan), sampai pemilik produk minta QR pindah ke bagian pesan. QR di
   samping pesan membuat pesan terlipat tujuh baris dan nama panjang tumpah
   ke lembar ketiga, lalu pemilik produk memilih **pesan dihapus**. Sekarang
   `.badan` flex kolom: tabel data selebar kartu di atas, lalu `.bawah`
   (`margin-top: auto`) berisi QR di kiri dan `.ttd` selebar isinya
   (paling lebar 55 mm) yang menempel ke kanan lewat `margin-left: auto`,
   atas permintaan pemilik produk. Tanggal muat sebaris. **QR setinggi blok
   tanda tangan,** dari baris tanggal sampai baris terakhir, atas permintaan
   pemilik produk di hari yang sama: `9mm + --baris-ttd × 11.4px`, dengan
   `--baris-ttd` di `.lembar` bernilai 4 kalau ada NIP dan 3 kalau tidak,
   jadi 21 atau 18 mm. Isi blok itu sama di semua kartu satu sekolah.
   `aspect-ratio` dengan `align-items: stretch` sudah dicoba dan gagal:
   Chrome menghitung tinggi baris dari lebar QR dan kartunya jadi 128 mm.
   Kalau baris tanda tangan atau ukuran hurufnya diubah, ubah juga rumus
   itu. **QR tidak boleh lebih tinggi dari blok tanda tangan,** karena QR
   yang lebih tinggi langsung menambah tinggi kartu. Huruf data 14
   piksel, nama 14,5, username dan kata sandi 15, lebar label mengikuti
   tulisannya. Ruang tanda tangan 9 mm sejak permintaan pemilik produk di
   hari yang sama, gambar tanda tangan digital `max-height` 10,2 mm (ruang
   ditambah 1,2 mm). Dua milimeter tambahannya diambil dari celah di atas
   `.bawah`, yang sekarang nol, karena ruang 8,5 mm sudah menumpahkan kartu
   terberat. Ditakar: kartu terberat dengan nama siswa 60 huruf 70,3 dari
   71,1 mm. `SiswaKartuTest` menolak kata
   Ruang dan Sesi di seluruh halaman, termasuk komentar CSS.
   **Isian Di kartu ujian di Pengaturan ikut dibuang,** beserta kunci
   `catatan_kartu` di `TampilanSekolah::BAWAAN` dan aturannya di
   `TampilanController`, supaya operator tidak mengisi pesan yang tidak
   pernah tercetak. Pesan yang terlanjur tersimpan di `sekolah.tampilan`
   tidak dibaca lagi dan hilang sendiri begitu tampilan disimpan ulang.
4. **Kartu sedikit lebih besar dan tanpa garis putus putus** di hari yang
   sama, atas permintaan pemilik produk. Dipilih tetap delapan per lembar
   dengan huruf tetap (enam per lembar berhuruf besar tidak dipilih). Garis
   putus di atas `.kaki` dibuang, `@page` 6 jadi 4 mm, jarak kartu cetak 2
   jadi 1,5 mm, dan `.kartu` cetak `min-height: 70mm` supaya kartu berdata
   pendek ikut memenuhi barisnya. Ruang per baris 71,1 mm. Ditakar: 16 kartu
   tetap dua halaman sampai `min-height` 71 mm, dan 70 dipilih sebagai
   cadangan pembulatan printer.
5. **Kombinasi terberat muat:** nama siswa dan nama sekolah terlipat, nama
   kepala sekolah bergelar, NISN, dua logo, dan tanda tangan. Dua halaman
   untuk 16 kartu, dengan nama pendek maupun 60 huruf, dan kartu tanpa NISN
   dan logo.
6. **Tepi 4 mm mendekati batas cetak sebagian printer** (3 sampai 5 mm).
   Kalau bingkai luar terpotong di printer sekolah, naikkan ke 5 mm lalu
   takar ulang.

Belum dipindai dengan kamera HP sungguhan. Tesnya di `SiswaKartuTest` dan
`SimulasiTest`.

## Perubahan 21 November 2026: pemeriksaan sisi pengawas

Pemilik produk minta potensi bug di sisi pengawas dicari. Yang dibaca seluruh
controller, wewenang, dan layar pengawas beserta link per ruang, link bersama,
dan notifikasi. Kunci jawaban dan wewenang antarsekolah tetap aman. Tiap
perbaikan dimulai dari tes yang merah di kode lama. Pemilik produk memutuskan
dua hal: kotak alarm wajib hanya untuk pengawas ruang (operator juga tidak
dipilih), dan siswa yang datang sesudah jam ruang selesai tetap ikut jadwal
susulan (tetap mengerjakan dengan tanda Terlambat tidak dipilih). PRD 3, 7.4,
dan 11.4 sudah diperbarui. Tidak ada migrasi dan alamat API tetap tujuh.

Satu dugaan dibuang sesudah dibaca dari `node_modules`: `router.post` di
`@inertiajs/core` yang terpasang memakai `preserveState: true` kalau tidak
disebut, jadi papan pantau tidak dipasang ulang sesudah Buka sesi.

Hal yang gampang rusak:

1. **Lembar jaga memasukkan lagi HP yang dikenali kukinya** di
   `JagaController::buka`, sama dengan `LinkController::buka`. Sesi masuk
   habis sesudah 120 menit, jadi pengawas yang memilih ruang siang sejak pagi
   dulu diantar Buka ruang ini ke layar masuk tanpa kata sandi.
   `akunPerangkat` membaca akun utuh lewat `Pengguna::find`, bukan
   `pengawas:id,nama` milik daftar ruang, karena akun itu dipakai untuk masuk.
2. **Tanya papan pantau dibatasi 15 detik** (`BATAS_TANYA_MS`) lewat
   `ambil(alamat, { batasMs })` di `ujian/kirim.js`. `segarBerkala` baru
   menjadwalkan putaran berikutnya sesudah yang sebelumnya selesai, jadi satu
   tanya yang menggantung dulu menghentikan papan dan sirene tanpa kabar.
3. **Pengawas dari link yang ditolak papan pantau diantar ke halaman
   linknya,** lewat prop `alamatLink` dari `Pengawas\SesiController::alamatLink`
   yang juga dipakai `tutup`. Berlaku untuk 401, 403, dan 419. Halaman link
   yang menulis sebabnya, Sesi ini sudah selesai atau Link ini sudah tidak
   berlaku. Dulu tiap akhir jam tugas papan menulis link tidak berlaku. Guru
   dan operator tetap di papan dengan kalimat dari `pesanGagal`.
4. **Pesan tombol pertolongan lewat `pesanGagal` di `resources/js/pertolongan.js`.**
   Hanya 422 yang memakai kalimat server, karena hanya itu milik aplikasi.
   Dulu 404 menulis "No query results for model [App\Models\PesertaUjian] 42".
   403 dan 404 ikut menyegarkan daftar lewat `berubah`.
5. **Siswa dari rumah yang terkunci hanya dibuka operator, juga lewat Buka
   kembali.** `WewenangPengawas::pengawasBolehBukaKembali` menolaknya, dan
   `hanyaOperator` di `BarisPeserta.vue` menyembunyikan Izinkan masuk ulang
   untuk bukan operator. Dulu HP yang diam dua menit membuka jalan itu.
6. **Buka sesi mengirim `hadir`, yaitu yang dicentang.**
   `BukaRuang::buka($sesi, ?array $hadir)`: null berarti semua hadir, untuk
   operator yang membuka dari beranda. Siswa yang ditambah operator sesudah
   penyegaran terakhir atau selagi kotak tanya terbuka jadi tidak hadir.
   `tidak_hadir` tetap diterima `Pengawas\SesiController::buka` untuk papan
   lama yang masih terbuka selama pemasangan, dan diubah jadi daftar hadir.
   Tes lama memakai `tidak_hadir`, jadi jangan dibuang tanpa memeriksanya.
7. **Urutan nama tanpa membedakan huruf besar** di `daftarHadir`
   (`SORT_NATURAL | SORT_FLAG_CASE`) dan `KeadaanPeserta::daftar`
   (`strnatcasecmp`), kembar dengan `localeCompare` di `resources/js/hadir.js`.
   Dulu ANDI SAPUTRA mendahului Ahmad Fauzi di kertas, dan nomornya tidak sama
   dengan papan.
8. **Beranda pengawas dari link tidak menampilkan ruang yang jam tugasnya
   lewat,** sama dengan `belumLewat` di lembar jaga. Dulu tertulis bisa dibuka
   mulai jam yang sudah lewat.
9. **Buka kembali membaca ulang siswa dengan `lockForUpdate`** di dalam
   transaksi, lalu `bolehBukaKembali` dan `menitBukaKembali` diperiksa lagi di
   sana. Pemeriksaan wewenang pertama tetap sebelum isian supaya
   `IsolasiSekolahTest` tetap 403. Tombolnya mati selama mengirim lewat
   `sedangMembuka`. Tes berurutan tidak bisa membuktikan balapan.
10. **Siswa yang belum mulai ditahan jam ruang, satu aturan
    `PesertaUjianAktif::masihBisaMulai`,** dipakai `periksaKeadaan`, kunci
    `masih_bisa_mulai` di `KeadaanPeserta::daftar`, dan `sesudahJamRuang` di
    `Api\PengawasController` yang membalas 422 untuk Tandai hadir dan Izinkan
    dari rumah. Pita tidak hadir di beranda Pengawasan dan `perluKeputusan` di
    `HariIni.vue` hanya menghitung yang masih bisa mulai. Namanya sengaja
    bukan `bisa_mulai`, karena kunci itu sudah dipakai beranda siswa dengan
    arti ruang sedang dibuka.
11. **Operator tanpa kotak alarm dan tanpa notifikasi.** `lihat` mengirim
    `kunciNotifikasi` null untuk operator, dan `NotifikasiPengawas::kirimKeluar`
    melewati langganan operator yang terlanjur tersimpan. Sirene di layar
    papan pantau operator tetap jalan.

Dicatat dan tidak diubah:

1. Siswa yang terkunci di ruang yang sudah ditutup (catatan 17 November butir
   1). Perlu keputusan bentuk, karena masuk lagi butuh ruang berjalan.
2. Token baru sesudah Buka kembali di Semua siswa hari ini hilang kalau
   barisnya tersaring keluar, misalnya penyaring Selesai. Tokennya tetap
   tertulis di kartu ruang beranda Pengawasan.
3. ~~Pilihan ruang di Semua siswa hari ini tidak ikut disegarkan.~~ Ikut
   sejak 2 Desember 2026, lihat bagian layar pengawasan operator tiap 5 detik
   di akhir berkas.
4. Beranda Pengawasan dan Semua siswa hari ini menyegar lewat `router.reload`
   tanpa batas waktu. Tanpa sirene, jadi dibiarkan.
5. HP tanpa layanan Google bisa mengizinkan notifikasi tetapi langganannya
   gagal diam diam. Sirene di layar tetap jalan.

Diperiksa lewat browse di 360 piksel di porta 8020 dengan dua ruang uji
sementara di sekolah 3, yang sudah dihapus lagi beserta akun pengawasnya.
Sesudah baris sesi masuknya dihapus dari tabel `sessions`, `/pengawas` jatuh
ke `/masuk`, lalu link bersama memasukkan lagi HP yang sama dan Buka ruang ini
membuka papan pantau. Link ruang yang diganti dan jam tugas yang habis selagi
papan terbuka mengantar papan ke Link ini sudah tidak berlaku dan Sesi ini
sudah selesai dalam sekitar 9 detik. Siswa yang ditambah selagi kotak tanya
Buka sesi terbuka tercatat tidak hadir. Tandai hadir untuk siswa yang sudah
dihapus menghilangkan barisnya tanpa pesan berbahasa Inggris. Server ujinya
dinyalakan dengan kunci notifikasi kosong supaya kotak alarm tidak menutupi
papan, jadi kotak alarm operator hanya diuji lewat tes. Tombol yang hilang
sesudah jam ruang selesai dan untuk siswa dari rumah yang terkunci juga belum
dilihat lewat browser.

Tesnya di `JagaTest`, `LinkPengawasTest`, `KunciKeluarTest`, `BukaSesiTest`,
`DaftarHadirTest`, `SiswaTerlambatTest`, `DariRumahTest`,
`NotifikasiKeluarTest`, `tests/js/kirim.test.js`,
`tests/js/pertolongan.test.js`, dan `tests/js/hadir.test.js`.

## Perubahan 21 November 2026: Buka sesi paling cepat 10 menit sebelum mulai

Pemilik produk bertanya apakah Buka sesi bisa ditekan 5 menit sebelum mulai,
lalu memutuskan **Buka sesi baru bisa ditekan 10 menit sebelum jam mulai.**
Dulu pengawas dari link bisa menerbitkan token 30 menit lebih awal, dan
operator serta guru ulangan harian kapan saja. Berlaku untuk semua peran,
termasuk Buka sesi langsung dari beranda Pengawasan. PRD 7.4 sudah
diperbarui. Tidak ada migrasi.

Hal yang gampang rusak:

1. **Satu aturan di `BukaRuang`:** `MENIT_SEBELUM_MULAI`, `bisaDibukaMulai`,
   dan `belumWaktunya`. Hanya ruang `terjadwal`, jadi Buka lagi dan Buka
   kembali yang terjadi sesudah jam mulai tidak kena.
2. **Penjaga server di `Pengawas\SesiController::buka`,** dibalas `pesan`
   "Sesi baru bisa dibuka mulai pukul 07:20." tanpa token. Halaman yang lama
   terbuka bisa basi.
3. **Jam tugas pengawas dari link tetap 30 menit sebelumnya**
   (`JEDA_SEBELUM_MULAI_MENIT`), supaya daftar hadir bisa dicentang lebih
   awal. Jangan menyatukan kedua angka itu.
4. **Papan pantau menghitung jam lewat prop `bukaMulai`,** jam HP dikoreksi
   `waktu_server` dari tanya lengkap dan diperbarui tiap 15 detik. Beranda
   memakai `belum_bisa_dibuka` dari server, karena sudah menyegar tiap 30
   detik.
5. **Siswa tetap baru bisa mulai tepat di jam mulai** lewat `di_luar_jadwal`.

Diperiksa lewat browse di 360 piksel di porta 8020 dengan ruang uji sementara
yang sudah dihapus lagi: 12 menit sebelum mulai Buka sesi di papan pengawas
dari link mati dengan "Bisa dibuka mulai 08:05", lalu sesudah jam mulainya
digeser jadi 5 menit lagi tombolnya hidup dan token terbit. Tombol di beranda
Pengawasan operator baru lewat tes. Tesnya di `BukaSesiTest`.

## Perubahan 21 November 2026: paket terbaru dibuat paling atas

Atas permintaan pemilik produk, Setoran soal, Paket ujian operator, dan tabel
Semua paket di beranda operator urut dari paket yang paling baru dibuat.
Menambah soal tidak menaikkan paket ke atas, pilihan pemilik produk (terakhir
ada kegiatan tidak dipilih). Paket ujian guru tidak disentuh. Tidak ada
migrasi.

Hal yang gampang rusak:

1. **Waktu dibuat dibaca dari `id`,** lewat `orderByDesc('id')` di query
   `SetoranSoal::tagihan`, `BerandaOperator::paket`, dan
   `Operator\PaketUjianController::index`, yang sudah begitu sejak dulu. Tidak
   ada pengurutan lagi sesudah query. Urutan status lama di `SetoranSoal` dan
   urutan kegentingan `golongan` di `BerandaOperator` sudah dibuang.
2. **`kolom` di `Operator/PapanSetoran.vue` mulai `null`,** artinya urutan
   server apa adanya. Judul kolom yang ditekan tetap mengurutkan lewat
   `urutkan` di `setoran.js`. Di HP tidak ada judul kolom, jadi urutan
   bawaan inilah yang terlihat.
3. **Paket kurang soal yang lewat tenggat tidak lagi naik di Semua paket,**
   karena sudah tertangkap di Perlu tindakan.

Tesnya `test_paket_terbaru_dibuat_paling_atas_apapun_statusnya` di
`PapanSetoranTest`, `test_semua_paket_terbaru_dibuat_paling_atas` di
`BerandaOperatorTest`, dan `test_daftar_paket_terbaru_dibuat_paling_atas` di
`PersetujuanPaketTest`.

## Perubahan 21 November 2026: mapel paket draf bisa diubah

Pemilik produk bertanya bagaimana guru membetulkan paket yang mapelnya salah
dipilih. Dulu tidak bisa, jalannya Unduh Excel, buat paket baru, Unggah Excel,
lalu hapus paket lama, dan gembok pilihan serta soal yang tidak diacak hilang.
Pemilik produk memilih **mapel ikut diubah di kartu Ubah yang sama**, selama
paket draf. Ini membatalkan sebagian butir 6 bagian 13 November. Jenis ujian
tetap tidak bisa diubah. PRD 7.3 sudah diperbarui. Tidak ada migrasi.

Kartunya `Komponen/UbahKelasTujuan.vue` berjudul Ubah mapel dan kelas, isinya
lewat `Guru\PaketUjianController::ubah`. Hal yang gampang rusak:

1. **Soal paket ikut pindah mapel** lewat `Soal::whereIn(...)->update` di
   transaksi yang sama, karena `soal.mapel_id` RESTRICT menahan operator
   menghapus mapel yang salah dipilih. Bank soal, Setoran soal, dan
   KemajuanRapor membaca `paket_ujian.mapel_id`, jadi ikut sendiri.
2. **`mapel_id` memakai `sometimes`,** supaya halaman paket yang masih terbuka
   dari sebelum pemasangan tetap bisa menyimpan kelasnya dengan mapel lama.
3. **Kelas diperiksa terhadap mapel baru** lewat `periksaKelas` yang sama
   dengan Paket baru, jadi mapel agama dengan kelas tanpa siswa agama itu
   ditolak.
4. **Soal yang dipakai paket lain menolak ganti mapel** lewat
   `SoalDalamPaket::adaYangDipakaiPaketLain`, karena satu baris soal tidak bisa
   bermapel dua. Hanya ada di data dari sebelum 29 September 2026.
5. **Paket draf tidak pernah punya peserta,** karena operator hanya
   mengembalikan paket tanpa peserta dan ulangan harian hanya kembali draf
   tanpa peserta. Karena itu nilai, buku nilai, dan rapor tidak diperiksa di
   sini. Kalau kelak ada jalan lain paket berpeserta kembali draf, `ubah` wajib
   menolak ganti mapel untuk paket itu.
6. **Kotak mapel satu komponen `Komponen/PilihMapel.vue`,** dipakai Paket baru
   dan kartu Ubah. Daftarnya dari `daftarMapel` di controller, lewat prop
   `pilihanMapel` yang `Inertia::optional` dan dimuat bersama `pilihanKelas`
   saat Ubah diketuk.
7. **Nama buatan sistem ikut berganti mapel dan jenjang** lewat `usulan`,
   dibandingkan dengan usulan mapel dan jenjang saat kartu dibuka. `untuk.mapel`
   sekarang membawa `id` dan `nama` selain jurusan dan agama.
8. Kartu Untuk siapa di halaman paket menulis "Matematika · 64 siswa", supaya
   guru tahu mapel juga diubah lewat tombol Ubah.

Tesnya di `tests/Feature/Guru/PaketBaruTest.php`.

## Perubahan 21 November 2026: ruang per kelas di Jadwalkan ujian

Pemilik produk bertanya arti "Kapan dan di ruang mana", karena paket UAS
untuk tujuh kelas XI tercentang semua ke satu isian Ruangan, jadi 200 lebih
siswa terbaca satu ruang dengan satu token. Dulu tujuh ruang berarti tujuh
kali Jadwalkan sambil melepas centang kelas lain, dan tiap kali jamnya harus
diketik ulang karena formulir menawarkan mapel berikutnya di ruang yang sama.
Pemilik produk menjawab siswa **kebanyakan ujian di kelasnya sendiri, kadang
dua kelas kecil digabung**, dan memilih **ruang per kelas dalam satu
formulir**. Tetap satu ruang sekali tetapi formulir kembali ke paket yang sama
tidak dipilih. PRD 7.4 sudah diperbarui. Tidak ada migrasi, alamat API tetap
tujuh.

**Ruang berisi kelas, bukan isian teks.** Versi pertama di hari yang sama
memberi tiap kelas isian teks ruang yang terisi nama kelasnya, dan pemilik
produk bingung harus menulis apa. Ia meminta dropdown berisi centang, memilih
bentuk ruang berisi kelas (dropdown biasa per kelas tidak dipilih), dan
menjawab ruang kadang bukan ruang kelas, misalnya Lab Komputer.

**Sore hari yang sama bentuk ini dibatalkan pemilik produk:** ruang dipilih
lewat dropdown di baris tiap kelas pada tabel Pembagian kelas, lihat bagian
rancang ulang Jadwalkan ujian di bawah. Kotak ruang berisi centang kelas
beserta butir 7 di bawah sudah tidak ada. Butir lainnya tetap berlaku.

Langkah 2 dulu berisi jam, Tambah sesi, lalu **Ruang ujian · 7 ruang**: satu
kotak per ruang dengan dropdown `<details>` berisi centang kelas. Hal yang
gampang rusak:

1. **Kiriman `simpanJadwal` berupa daftar `sesi`, tiap butir satu ruang pada
   satu jam** (`ruangan`, `jadwal_mulai`, `siswa_id`). `ruangan` di akar
   kiriman sudah tidak dibaca. Butirnya disusun `susunJadwal` di
   `resources/js/jadwal.js`, diuji `tests/js/jadwal.test.js`, yang
   menggabung kelas beruang dan bersesi sama dan merapikan spasi nama ruang.
2. **Server ikut menggabung butir beruang dan berjam sama** sebelum
   memeriksa apapun, karena indeks unik `(tahun_ajaran_id, ruangan,
   jadwal_mulai)` di `sesi_ujian` menolak baris kedua di dalam transaksi.
3. **Jam bertumpuk hanya dibandingkan di dalam ruang yang sama,** lewat
   `groupBy('ruangan')` lalu urut jam mulai. Dulu dibandingkan lintas semua
   butir, yang akan menolak dua ruang berbeda di jam yang sama.
4. **Semua galat ruang dan jam berkunci `sesi`** dan menyebut nama ruangnya,
   termasuk ruang yang sudah dibuka dan ruang ulangan harian. Layar
   menampilkan semua kunci berawalan `sesi` di bawah daftar ruang lewat
   computed `galat`.
5. **Batas kiriman `JADWAL_PALING_BANYAK` 60** (ruang dikali sesi). Batas
   empat sesi hanya di tombol Tambah sesi.
6. **Ruang dikenali lewat kelas pemiliknya, bukan namanya.** Peta `rumah`
   (kelas ke kelas pemilik ruang) dan `namaRuang` (nama yang diganti) di
   `JadwalkanUjian.vue`, disusun jadi daftar ruang oleh `susunRuang` di
   `jadwal.js`. Nama kosong kembali ke nama bawaan, jadi tidak ada ruang
   tanpa nama. Sejak 27 November 2026 nama bawaan ruang berisi lebih dari
   satu kelas adalah gabungan, lihat bagian daftar hadir lebih rapi di akhir
   berkas. Ruang tetap ada walaupun kelas pemiliknya sendiri
   dipindah keluar, karena ruang kelas itu tetap tempat duduk tamunya.
   Sejak 27 November 2026 kunci ketiganya bagian kelas, bukan nomor kelas,
   lihat bagian satu kelas dibagi dua ruang di akhir berkas.
7. ~~Pemilik ruang tidak bisa dilepas dari ruangnya sendiri.~~ Tidak berlaku
   sejak dropdown per kelas, karena tiap kelas selalu bisa memilih ruangnya
   sendiri lagi.
8. **Susunan ruang diingat `diingat` di memori komponen** dan dipakai lagi
   di `pilihPaket` untuk mapel berikutnya. Kelas yang pemilik ruangnya tidak
   ikut paket berikutnya kembali ke ruangnya sendiri, sampai 27 November 2026:
   sekarang ia tetap bersama teman seruangnya lewat `pakaiSusunanLama`, lihat
   bagian satu kelas dibagi dua ruang di akhir berkas. **Sejak 28 November
   2026 `diingat` dan `pakaiSusunanLama` sudah dibuang:** susunannya diambil
   dari jadwal terakhir tiap kelas di server lewat `susunanTerakhir`, jadi
   tetap teringat sesudah dimuat ulang. Lihat bagian ruang diambil dari
   jadwal terakhir di akhir berkas.
9. **Siswa yang sudah dijadwalkan tetap tidak ikut tercentang,** jadi kelas
   yang dibagi dua ruang dengan melepas sebagian siswanya masih bisa
   dijadwalkan dua kali.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020 dengan paket 20
database dev yang dikunci sementara: dua ruang bawaan, XII DKV 2 dicentang di
ruang XII DKV 1, ganti nama jadi Lab Komputer, Jadwalkan, lalu susunannya
teringat untuk mapel berikutnya. Data ujinya sudah dihapus dan paket 20
kembali draf. Tesnya di `SesiUjianTest`, `UlanganHarianOperatorTest`, dan
`tests/js/jadwal.test.js`.

## Perubahan 21 November 2026: rancang ulang Jadwalkan ujian

Sore hari yang sama pemilik produk minta halaman Jadwalkan ujian mengikuti
gambar contoh `Rekomendasi 2 Lapang Berudara@2x.png` (sejak 25 November 2026 di
`05 - Kerja GIM\20_Rancangan_Exam_App`, di luar repo), boleh disesuaikan asal
lebih rapi dan tidak menyulitkan. Ditanya dua hal dan memilih: **ruang dipilih
lewat dropdown di baris tiap kelas** pada tabel Pembagian kelas (membatalkan
kotak ruang berisi centang pagi itu), dan **tombol Jadwalkan di kartu Ringkasan
kolom kanan mulai 1280 piksel**, di bilah bawah di bawahnya. Menu daftar ruang
di Pengaturan seperti di gambar ditawarkan sebagai fitur baru dan tidak
dipilih. PRD 7.4 sudah diperbarui. Server, kiriman, dan fungsi di
`resources/js/jadwal.js` tidak berubah, tidak ada migrasi.

Isinya di `Pages/Operator/JadwalkanUjian.vue`, tiga kartu bernomor yang
bulatannya jadi centang `merek-700` begitu langkahnya lengkap (bukan hijau):

1. **Ujian.** Tombol jenjang lalu satu baris per paket sejak 27 November
   2026, lihat bagian satu jenjang sekali tampil di akhir berkas. Sesudah
   memilih daftarnya dilipat jadi satu baris, dan tombol Ganti membukanya lagi.
2. **Waktu dan ruang.** Kartu sesi berjajar dengan garis atas warna sesi,
   Tambah sesi, lalu tabel Pembagian kelas (Kelas, Ruang, Siswa, Sesi) dan
   tombol Ganti nama ruang yang membuka `KartuPopup` berisi satu isian per
   ruang yang dipakai. **Sejak 28 November 2026 tabel dan kartu Ganti nama
   ruang diganti papan seret,** lihat bagian papan Pembagian ruang di akhir
   berkas, jadi butir tentang `kolomBaris` dan dropdown Ruang di bawah sudah
   tidak berlaku.
3. **Peserta.** Kotak cari nama, Centang semua, Kosongkan, lalu daftar
   dilipat per kelas dengan kotak centang kelas di kepalanya.

Deretan pil langkah dan breadcrumb di gambar tidak dibuat, karena bulatan
nomor sudah menyampaikan hal yang sama dan judul tetap di bilah atas.

Hal yang gampang rusak:

1. **Hanya satu dari celah `samping` dan `kaki` yang digambar,** lewat
   `layarXl` di `resources/js/layar.js` (1280 piksel, sama dengan `xl:`).
   Kalau keduanya ada, tombol Jadwalkan muncul dua kali. Kolom kanan ikut
   turun saat digulir lewat prop `sampingMenempel` di `Utama.vue`
   (`xl:sticky xl:top-24`), yang hanya dipakai halaman ini.
2. **Pilihan dropdown Ruang adalah ruang milik tiap kelas paket** (`pilihanRuang`),
   termasuk kelas yang siswanya dilepas, dan nilainya `rumah[kelas.id]`.
   Model `rumah` dan `namaRuang` sama dengan pagi itu, jadi butir 6 dan 8
   bagian ruang per kelas tetap berlaku. Sejak 27 November 2026 satu baris
   satu bagian, jadi kelas yang dibagi dua ruang punya dua baris dan dua
   pilihan ruang.
3. **Kelas grid tabel ditulis utuh di `kolomBaris`,** dengan dan tanpa kolom
   Sesi, supaya Tailwind menemukannya. Di bawah 768 piksel nama dan jumlah
   siswa di baris pertama, lalu Ruang dan Sesi masing masing selebar baris
   dengan label di kiri. Berdampingan, keduanya terlalu sempit di HP 360 dan
   tulisannya terlipat. Kolom laptop `12rem_3rem_12rem` ditakar supaya
   "Lab Komputer" dan "Sesi 2 · 09:30" muat sebaris di 1366 dengan bilah
   samping terbuka.
4. **Kotak centang kelas tidak di dalam `<summary>`,** karena mengetuknya ikut
   membuka dan menutup daftar. Pembukanya tombol `aria-expanded` di sisa
   baris. Centangnya penuh kalau semua siswa yang bisa dipilih tercentang,
   setengah (`indeterminate`) kalau sebagian, dan `centangKelas` menulis ulang
   keadaannya sesudah diubah, karena kelas yang semua siswanya sudah
   dijadwalkan tidak berubah apa apa saat dicentang.
5. **Selama mencari siswa, Centang semua dan Kosongkan disembunyikan,** sama
   dengan papan pantau dan bank soal, dan kelas yang ada siswanya cocok
   terbuka semua. Cari lewat `cocokCari` dari `resources/js/hadir.js`.
6. **Baris data di bawah judul kartu terlipat per potongan** lewat
   `flex flex-wrap`. Dengan span `whitespace-nowrap` yang spasinya di dalam
   span, halaman HP sempat bisa digeser 46 piksel ke samping.
7. Warna sesi tetap, bukan warna sekolah, karena kelima palet sekolah biru dan
   ungu: `merek-700`, `orange-500`, `cyan-600`, `slate-500`, selalu bersama
   tulisan Sesi N.

Diperiksa lewat browse di 360, 1366, dan 1920 piksel di porta 8020 sebagai
operator SMK Contoh, dengan paket 20 yang dikunci sementara dan dua kelas
tujuan tambahan: daftar paket dilipat, dua sesi, XII DKV 2 pindah ke ruang
XII DKV 1 yang diganti namanya jadi Lab Komputer, centang setengah, Ringkasan
ikut turun saat digulir, lalu Jadwalkan menyimpan empat jadwal yang benar dan
formulir kembali dengan jam 11.30. Data ujinya sudah dihapus dan paket 20
kembali draf. Tesnya tetap `SesiUjianTest` dan `tests/js/jadwal.test.js`.

## Perubahan 21 November 2026: pemeriksaan penjadwalan ruang

Pemilik produk minta potensi bug dan celah keamanan dicari di hubungan
pengawas dan siswa serta penjadwalan ruang oleh operator. Sisi pengawas dan
siswa tidak punya celah baru sesudah audit 17 sampai 21 November. Masalahnya di
penjadwalan: server menerima siswa dan ruang apa saja yang dikirim layar. Tiap
perbaikan dimulai dari tes yang merah di kode lama. PRD 7.4 sudah diperbarui.
Tidak ada migrasi.

Perumpamaan yang dipakai: daftar nama di pintu ruang ujian. Server menempel
nama siapa saja yang dikirim operator tanpa melihat pintu ruang lain.

1. **Siswa bisa mengerjakan ulang ujian yang sudah dikumpulkan.** Centang
   semua di Jadwalkan ujian ikut mencentang siswa berlencana Sudah
   dijadwalkan, dan Pilih semua di rinci jadwal tidak tahu ruang lain.
   Kepesertaan kedua untuk paket yang sama berarti siswanya bisa mengerjakan
   lagi, dan `NilaiRapor::nilaiUjian` memakai pengumpulan terakhir.
2. **Jam bertumpuk hanya diperiksa di dalam satu kiriman.** Satu ruang bisa
   punya dua jadwal bertumpuk dengan dua token, siswa bisa dijadwalkan dua
   mapel di jam bertumpuk, dan mapel kedua untuk kelas yang sama di ruang dan
   jam yang sama menumpang jadwal pertama lalu siswanya dilewati diam diam
   dengan tulisan "0 siswa sudah dijadwalkan".
3. **Tombol operator membaca lalu menulis tanpa kunci baris.** Hapus jadwal,
   ubah jadwal, dan keluarkan peserta bisa bertabrakan dengan siswa yang
   menekan Mulai atau pengawas yang menekan Buka sesi.

Satu pintunya `App\Support\JadwalSiswa`. Hal yang gampang rusak:

1. **`sudahIkut` dipindah utuh dari `JadwalUlanganController::sudah`** dan
   dipakai jadwal ulangan harian, `simpanJadwal`, dan `tambahPeserta`. Siswa
   yang sudah mulai atau mengumpulkan, atau masih punya ruang berjalan atau
   terjadwal yang belum lewat, dilewati dengan `pesan` kuning yang menyebut
   jumlahnya. Siswa yang tidak datang di ruang yang sudah ditutup tetap bisa
   ikut susulan. Kalau semuanya dilewati, `simpanJadwal` menolak di `sesi`
   tanpa membuat jadwal kosong. Akibatnya Jadwalkan yang dikirim dua kali
   karena balasannya hilang sekarang ditolak "sudah dijadwalkan semua", bukan
   diam diam menulis 0 siswa.
2. **`ruangTerpakai` tidak menghitung jam mulai yang persis sama,** karena di
   Jadwalkan ujian itu berarti menumpang satu token. `periksa` (Jadwal
   susulan dan rinci jadwal) tetap menolak jam mulai yang sama lebih dulu
   dengan kalimat lamanya, lalu memanggil `ruangTerpakai` untuk yang
   bertumpuk.
3. **`sibuk` tidak menghitung siswa `belum_masuk` di ruang yang sudah
   ditutup,** karena kursinya memang kosong. Ruang tempat siswa itu sudah
   duduk dikecualikan lewat `kecualiSesi` di `tambahPeserta` dan `update`,
   tetapi tidak di `simpanJadwal`, supaya mapel kedua di ruang dan jam yang
   sama tertolak. Kalimatnya menyebut satu nama urut abjad lalu "dan 29 siswa
   lain".
4. **Ubah jadwal dan hapus jadwal membaca ulang baris sesi dengan
   `lockForUpdate`** di dalam transaksi lalu memeriksa alasannya lagi.
   `BukaRuang::buka` mengunci baris yang sama, dan siswa baru bisa mulai
   sesudah ruangnya dibuka, jadi keduanya antre. Keluarkan peserta memakai
   hapus bersyarat `status = belum_masuk`. Tes berurutan tidak bisa
   membuktikan balapannya.
5. **Centang semua di `JadwalkanUjian.vue` melewati `sudah`,** sama dengan
   centang kelas. Kotak siswa berlencana Sudah dijadwalkan tetap bisa
   dicentang sendiri untuk susulan, servernya yang menjaga. Rinci jadwal tidak
   diubah.

Dicatat dan tidak diubah:

1. ~~Aturannya per paket, jadi nilai paket UTS Matematika B menimpa A di
   rapor.~~ Dikerjakan 25 November 2026, `sudahIkut` sekarang per mapel dan
   jenis ujian, lihat bagian empat bug lama di akhir berkas.
2. ~~Ulangan harian guru hanya menolak jam mulai yang persis sama dan tidak
   memeriksa siswa yang jamnya bertumpuk.~~ Dikerjakan 25 November 2026.
3. Kuki perangkat pengawas tetap ada sesudah Keluar, jadi perangkat yang
   pernah dipakai pengawas masuk lagi sendiri kalau linknya dibuka lagi. Hanya
   berbahaya kalau pengawas memakai PC lab bersama dan linknya bocor.
4. Nama ruang beda huruf besar terbaca dua ruang.

Tesnya di `tests/Feature/Operator/SesiUjianTest.php`.

## Perubahan 21 November 2026: soal berhenti di target

Pemilik produk mengirim tangkapan papan nomor "30 dari 30" dengan kotak 31
sedang ditulis, dan minta guru tidak bisa menambah soal lagi begitu target
operator tercapai. Dulu papan sengaja memanjang satu kotak sesudah target dan
tidak ada jalur server yang membaca target saat menambah soal. Dipilih dari
pertanyaan: formulir diganti **kartu Target tercapai** (formulir tetap dengan
tombol mati tidak dipilih), bank dan Excel yang melebihi sisa **ditolak utuh
sampai muat** (diambil sebanyak sisa tidak dipilih), dan paket yang sudah lebih
karena targetnya diturunkan **tetap boleh dikirim**, hanya tidak bisa bertambah
(wajib dikurangi dulu tidak dipilih). PRD 7.2 sudah diperbarui. Tidak ada
migrasi.

Aturannya satu: ditolak kalau paket bertarget, soalnya bertambah, dan jumlah
sesudahnya melebihi target. Kalimatnya kembar di `SoalDalamPaket::pesanTarget`
(bertitik, untuk kartu `pesan` dan galat isian) dan `pesanTarget` di
`resources/js/soal/nomor.js` (tanpa titik): "Target 30 soal sudah tercapai" atau
"Paket tinggal 3 soal lagi, kurangi 2". Kalau satu diubah, ubah yang lain. Hal
yang gampang rusak:

1. **Tulis soal, bank, dan impor menghitung sesudah menulis, di dalam
   transaksinya.** Soal kembar dilewati di ketiga jalur itu, jadi kiriman ulang
   soal ke-30 sesudah balasannya hilang di jaringan lemah harus tetap dibalas
   "Soal ini sudah tersimpan di nomor 30", bukan pesan target. Pengecualian
   dilempar di dalam transaksi supaya baris soal dan cerita ikut batal. Gambar
   yang sempat disimpan tertinggal dan disapu `ujian:bersihkan-gambar`.
2. **Cara menolaknya beda menurut layarnya.** Tulis soal `ValidationException`
   kunci `teks`, supaya formulir tidak dikosongkan `onSuccess` dan pesannya
   tampil di bawah kotak soal. Bank kunci `soal`, yang sudah ditampilkan
   `AmbilDariBank.vue` dan pilihannya tetap. Impor `HttpResponseException` ke
   halaman paket dengan `pesan`, karena halaman periksa lahir dari kiriman berkas
   dan tidak bisa dibuka lagi. Salin soal dan Urungkan memeriksa sebelum
   menulis, karena tidak ada kembar di sana.
3. **Salin ke jenjang lain (`SoalDalamPaket::salinPaket`) sengaja tidak
   dibatasi,** karena paket asalnya bisa terkunci dan tidak bisa dikurangi.
   Paling buruk hasilnya paket yang sudah lebih, yang memang boleh dikirim.
4. **`daftarNomor` tanpa kotak `sedang` begitu penuh,** dan paket 40 dari 30
   menampilkan 40 nomor yang semuanya bisa diketuk. Target 0 berarti tanpa
   target.
5. **Kartu di `TulisSoal.vue` lewat prop `penuh` dan computed
   `tanpaFormulir`,** yang juga menyembunyikan pratinjau HP siswa. Isian dan
   draf soal baru tidak disentuh, jadi draf yang sempat diketik kembali utuh
   begitu satu soal dikeluarkan.
6. **Draf itu tidak boleh menahan Kirim selama penuh.** Aturannya di
   `belumDisimpan` milik `TulisSoal.vue`, lihat bagian berikutnya. Tanpa itu
   Kirim mati dengan "Simpan dulu soal yang sedang ditulis" padahal
   formulirnya tidak terlihat.
7. **Selama penuh, Ambil dari bank, Unggah Excel, dan ikon Salin hilang**
   (`bisaSalin` di `DaftarSoal.vue`). Unduh Excel dan Salin ke jenjang lain
   tetap.
8. **Layar periksa impor menghitung sebelum kembar dilewati,** lewat
   `jumlah_soal` dan `target` yang ditambahkan ke
   `ImporSoalController::keterangan`. Untuk berkas yang diunggah ulang
   hitungannya lebih ketat dari server, dan itu diterima karena tiap soal punya
   tombol Buang.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 sebagai Budi di
paket 10 dengan target disetel sementara 2 lalu dikembalikan ke 4: papan
berhenti di 2, kartu Target tercapai, Ubah soal 1 lalu Batal kembali ke kartu,
dan target 3 memunculkan lagi formulir Soal nomor 3. Bank Budi di sekolah 1
kosong, jadi Ambil yang mati hanya lewat tes. Tesnya di
`tests/Feature/Guru/BatasTargetTest.php` dan `tests/js/nomor.test.js`.

## Perubahan 21 November 2026: mengetuk nomor bukan berarti mengubah

Pemilik produk: guru yang mengetuk nomor soal tersimpan belum tentu ingin
mengubahnya. Simpan perubahan baru hidup kalau ada yang diubah, dan perubahan
yang belum disimpan diingatkan saat guru mengetuk nomor lain. Dipilih dari
pertanyaan: kartu **bisa langsung simpan** "Perubahan soal 2 belum disimpan."
bertombol Kembali dan Simpan (pengingat bertombol Mengerti saja tidak dipilih),
dan judul **Soal nomor 2** tanpa kata Ubah (tetap Ubah soal nomor 2 tidak
dipilih). PRD 7.2 sudah diperbarui. Server tidak berubah.

Semuanya di `Komponen/TulisSoal.vue`. Hal yang gampang rusak:

1. **`berubah` membandingkan `JSON.stringify(isian.data())` dengan
   `awalSunting`, yang sekarang `ref`.** Dulu variabel biasa, jadi tidak bisa
   dipakai tombol. File gambar terbaca `{}`, jadi gambar baru dan Buang gambar
   tetap terhitung berubah.
2. **Satu computed `alasanMati`** untuk tombol mati dan tulisannya: "Belum ada
   yang diubah" selama soal lama tidak berubah, selain itu `kurang`.
   `simpan()` juga berhenti karenanya, jadi Ctrl+Enter tidak mengirim soal
   yang tidak berubah.
3. **`simpan()` mengembalikan janji,** true hanya dari `onSuccess`. `onFinish`
   menjawab false, dan Inertia memanggilnya sesudah `onSuccess` selesai
   ditunggu, juga untuk kiriman yang ditolak, putus, atau dibatalkan. Tanpa
   `onFinish` janji untuk galat 500 menggantung.
4. **Pindah dan Batal dipisah.** `bolehPindah` (ketuk nomor, baris daftar soal,
   nomor yang sedang ditulis, Salin soal) menawarkan Simpan lalu pindah hanya
   kalau tersimpan. `batal` di tombol Batal tetap menanyakan "Buang perubahan
   soal 2?", karena Batal memang berarti membuang. `PerakitanPaket.vue`
   menerima `@batal` langsung sebagai `disunting = null`.
5. **`belumDisimpan` menggantikan `adaIsian` untuk Kirim.** Saat soal lama
   terbuka: `berubah` atau soal baru yang disisihkan berisi (`sisihanBerisi`,
   dicatat saat disisihkan) selama belum penuh. Saat soal baru: `adaIsian`
   selama belum penuh. Dulu soal lama yang hanya dibuka menahan Kirim.
6. Label pembaca layar dan judul tombol baris ikut jadi "Buka soal 2" di
   `NomorSoal.vue` dan "Buka soal ini" di `DaftarSoal.vue`.

Diperiksa lewat browse di 1366 piksel di porta 8020 sebagai Budi di paket 10:
buka soal 1 dengan tombol mati, ubah teks, ketuk nomor 2 lalu Kembali tetap di
soal 1, ketuk lagi lalu Simpan tersimpan di database dan soal 2 terbuka, ubah
soal 2 lalu Batal memunculkan kartu Buang, tanpa galat konsol. Teks soalnya
sudah dikembalikan. Layar HP belum dilihat untuk bagian ini, karena tulisan
di samping tombol memakai tempat yang sama dengan `kurang`.

## Perubahan 21 November 2026: perkiraan kertas lebih akurat

Pemilik produk mengirim tangkapan kartu "16.784 lembar kertas tidak perlu
dicetak" di Ringkasan beranda operator dan minta perkiraannya lebih akurat,
dengan rincian lembar soal, lembar jawaban, persen penghematan, dan info lain.
Dipilih dari pertanyaan: lembar soal dari **soal yang dikerjakan siswa** (soal
terkumpul seperti dulu tidak dipilih), persen berarti **yang sudah benar
terhemat** (rupiah tidak dipilih), dan info tambahan **rim, per jenis ujian,
lembar jawaban esai, dan jumlah siswa**. Tidak ada migrasi.

Satu rumus `hitungKertas` di `resources/js/setoran.js`, diuji
`tests/js/setoran.test.js`. Per paket bertarget, tiap siswa sasaran mendapat
`ceil(min(dikerjakan ?? target, target) / 10)` lembar soal dan
`1 + ceil(esai / 5)` lembar jawaban. Terhemat memakai hitungan yang sama
dikali siswa yang sudah mengumpulkan. Hal yang gampang rusak:

1. **Dasarnya target, bukan setoran.** Soal pengacak tidak dicetak, jadi yang
   dihitung soal dikerjakan. Paket yang belum disetor sudah ikut terhitung.
   Hanya bagian esai yang naik seiring guru menyetor, karena `esai` dibaca dari
   soal yang sudah ada.
2. **Terhemat dibatasi siswa sasaran per paket,** supaya peserta dari kelas lain
   yang ditempatkan operator tidak membuat persennya lewat 100. Persennya lewat
   `persenBulat` di `beranda.js`, dibulatkan ke bawah.
3. **Data per paket dari server:** `dikerjakan`, `esai` (`withCount` soal
   esai), dan `selesai` (`withCount` peserta `dikumpulkan`) di
   `BerandaOperator::paket`. `SetoranSoal::tagihan` hanya membawa `dikerjakan`
   dan `esai`, karena Setoran soal cukup menulis totalnya.
4. **`ringkasan.siswa` adalah siswa berbeda** di kelas tujuan paket bertarget,
   satu query `count(distinct)` di `BerandaOperator::siswaBertarget`. Kelas yang
   hanya dituju paket agama atau jurusan terhitung seluruh anggotanya, jadi
   angkanya bisa sedikit lebih besar. Diterima.
5. **Kartu kertas `RingkasanBeranda.vue`** dari atas: total, dua kotak Lembar
   soal dan Lembar jawaban, "Setara 33,6 rim · 312 siswa", per jenis ujian kalau
   lebih dari satu, batang persen terhemat, lalu satu baris dasar hitungan.
   Kolomnya di layar 1280 ke atas selebar kolom batang (`1fr`), dulu `0.75fr`.

## Perubahan 21 November 2026: dibuka lagi sesudah Chrome ditutup paksa

Pemilik produk bertanya apa yang terjadi kalau siswa menutup paksa Chrome di
tengah ujian lalu membuka link ujiannya lagi. Kabar keluarnya sampai lewat
`keepalive` dan server mengunci, tetapi Chrome Android membekukan halaman
begitu siswa pindah aplikasi, jadi tulisan `terkunci` ke IndexedDB bisa ikut
hilang saat Chrome digeser sampai tertutup. Dulu halaman yang dibuka lagi baru
berkabar 10 detik kemudian, dan selama itu soal tampil dan bisa dijawab. PRD
9.5 sudah diperbarui. Server tidak berubah, tidak ada migrasi.

Hal yang gampang rusak:

1. **`muatDariPerangkat` menyetel `kontakTerakhir` ke `null`,** jadi
   `perluKabar()` benar dan `sinkron()` pertama di `nyalakan()` langsung
   berangkat. Balasannya membawa `terkunci` yang sudah ada sejak 20 November
   2026. Jangan dikembalikan ke `jamMonoton()`.
2. **Kirimannya tidak ditunggu,** jadi halaman tetap terbuka saat jaringan
   mati. Bebannya satu kiriman tambahan tiap halaman ujian dibuka.
3. Sisa celahnya selama satu balasan, kurang dari satu detik kalau jaringan
   menyala, dan di kartu layar penuh soalnya belum tampil.

Tesnya `dibuka lagi sesudah ditutup paksa langsung menyusul kunci dari server`
di `tests/js/mesin.test.js`, sudah dibuktikan merah di kode lama. Empat tes jeda
lama sekarang menghitung kiriman mulai sesudah kabar pertama. Belum dicoba di
HP Android sungguhan.

## Perubahan 21 November 2026: huruf di HP siswa pada lembar jawaban

Pemilik produk bertanya bagaimana guru melihat kunci terhadap jawaban siswa
kalau pilihan diacak. Jawaban disimpan sebagai nomor baris pilihan, jadi
penilaian tidak pernah salah, dan lembar jawaban guru menampilkan pilihan
menurut urutan tulisan guru dengan lencana Jawaban siswa dan Kunci. Yang
kurang hanya saat sengketa: Siti bilang "saya pilih C" padahal di lembar guru
pilihannya tertulis B. Pemilik produk memilih menambah huruf yang dilihat
siswa. Tidak ada migrasi.

Lencana biru di `Guru/LembarJawaban.vue` jadi "Jawaban siswa · C di HP",
dari kunci `huruf_siswa` tiap pilihan di `HasilController::lembar`. Hal yang
gampang rusak:

1. **Hurufnya disusun ulang lewat `PaketSoalUntukPerangkat::susun`,** pintu
   yang sama dengan perangkat, dari `peserta_ujian.seed_acak`. Jangan menyalin
   logika acak ke controller.
2. **Huruf ujian lama hanya benar selama urutan pemakaian angka acak di
   `susun` tidak berubah,** yaitu pilihan per soal menurut `pivot_urutan` lalu
   kelompok soal. Itu aturan yang sudah ada, dan mengubahnya menggeser huruf
   di lembar ini untuk semua ujian lama.
3. **Seed kosong dan PG kategori bernilai null,** karena siswa yang belum
   mulai tidak punya urutan dan Benar Salah tidak pernah diacak.
4. Nomor soal di HP siswa juga berbeda kalau `acak_soal` menyala, dan belum
   ditampilkan. Bisa ditambah dengan cara yang sama kalau diminta.

Belum dilihat lewat browser. Tesnya di `LembarJawabanTest`.

## Perubahan 21 November 2026: laporan server ke Telegram

Pemilik produk ingin memasang Hermes Agent dan 9router di VPS ujian untuk
memantau server, membantu ngoding, dan menjawab guru. Ditolak sesudah
dijelaskan risikonya: agen dengan akses shell membaca soal tersegel, kunci,
nilai, dan `.env`, lalu mengirimnya ke penyedia model di luar negeri, dan
berebut RAM dengan siswa. VPS terpisah ditolak karena biaya. Yang dipilih:
laporan server ke Telegram (WhatsApp ditunda), daftar perintah tetap, dan
laporan saat masalah, saat pulih, serta ringkasan pagi. PRD 5.5 sudah
ditambah. Tidak ada migrasi. Perumpamaan yang berhasil: satpam di pos luar
gerbang yang menerima telepon dari dalam, bukan orang yang tinggal di ruang
brankas.

Isinya `App\Support\KeadaanServer` (angka dan aturan masalah),
`App\Support\Telegram` (satu-satunya yang mengenal Telegram),
`TelegramController` di `POST /telegram/kabar`, dan perintah
`ujian:pantau-server`, `ujian:ringkasan-server`, `ujian:pasang-telegram`.
Langkah menyalakannya di PANDUAN.md bagian Laporan server ke Telegram. Hal yang
gampang rusak:

1. **Catatan pemantau di berkas, bukan cache,** yaitu
   `storage/app/pantau-server.json`, `penjadwal-terakhir`, dan
   `cadangan-terakhir`. Cache aplikasi ini memakai database, dan pemantau
   paling dibutuhkan saat database mati. Berkas catatan ditulis lewat
   `KeadaanServer::ubahCatatan` yang mengunci berkasnya, karena alamat
   Telegram dan pemantau sama sama menulisnya.
2. **`/telegram/kabar` tanpa kelompok web dan tanpa pembatas laju,** karena
   sesi dan pembatas memakai database, dan `status` wajib terjawab saat
   database mati. Pengamannya rahasia tajuk `X-Telegram-Bot-Api-Secret-Token`
   lalu nomor chat. Yang gagal dibalas 200 kosong tanpa pesan.
3. **`ujian:pantau-server` baris cron sendiri tiap 5 menit,** bukan lewat
   `schedule:run`, supaya penjadwal yang macet tetap ketahuan. Penjadwal hanya
   menyentuh `penjadwal-terakhir` tiap menit. Server yang dipasang sebelum hari
   ini perlu menambah baris cron itu sendiri.
4. **Muat ulang PHP dijalankan pemantau di CLI, bukan alamat Telegram,**
   karena alamat itu sendiri berjalan di PHP-FPM. Ruang berjalan diperiksa
   dua kali, saat YA dan saat pemantau menjalankannya, dan database yang tidak
   terbaca dianggap ada ujian. Perintahnya `sudo -n /usr/bin/systemctl reload
   php8.4-fpm`, yang sudah diizinkan di `siapkan-server.sh`.
5. **Daftar perintah tetap,** dicocokkan persis. Jangan menambah perintah yang
   menerima isian bebas, migrasi, hapus data, atau pasang ulang.
6. **Galat dihitung dari stempel waktu di ekor log** (1 MB terakhir), jadi
   tidak menyimpan letak terakhir. Log produksi harian, `laravel-TANGGAL.log`.
7. **RAM dan CPU hanya terbaca di Linux.** Di laptop nilainya null dan tidak
   pernah dianggap masalah.
8. **`cadangan.sh` menulis `cadangan-terakhir` di baris akhir,** yang hanya
   tercapai kalau semua langkah berhasil karena `set -e`.
9. **`PANTAU_CADANGAN=false` mematikan cek cadangan** untuk server tanpa
   rclone, yaitu Domainesia sebulan yang memakai snapshot penyedia (lihat
   `deploy/PANDUAN-VPS.txt` langkah 9). Dipasang di server itu 21 November
   2026, sesudah pemantau langsung melapor cadangan tidak pernah jalan.
10. **Mengubah `.env` di server wajib diikuti `config:cache` lalu
    `sudo /usr/bin/systemctl reload php8.4-fpm`,** karena
    `opcache.validate_timestamps = 0` membuat PHP-FPM tetap memakai
    `bootstrap/cache/config.php` lama. Perintah artisan di CLI membaca yang
    baru, jadi keduanya berbeda pendapat diam diam. Ketahuan di hari yang sama:
    sesudah `TELEGRAM_RAHASIA` diganti, `ujian:pasang-telegram` mendaftarkan
    rahasia baru sedangkan alamat bot masih membandingkan dengan yang lama.
11. Tes memalsukan `mesin` dan `galat` lewat `partialMock`, dan menyentuh
   berkas penjadwal dengan `now()->timestamp`, karena `touch()` tanpa waktu
   memakai jam komputer, bukan jam yang dimajukan `travel`.

Belum dicoba dengan bot Telegram sungguhan maupun di server. Tesnya di
`tests/Feature/PemantauServerTest.php`.

**Cadangan malam ke Telegram** sejak hari yang sama, karena paket VPS
Domainesia ternyata tidak punya snapshot. Google Drive lewat rclone dan unduh
manual ditawarkan dan tidak dipilih. Perintahnya `ujian:cadangan-telegram`,
pukul 01.15 lewat penjadwal hanya kalau `CADANGAN_SANDI` terisi. Cara
menyalakan dan membukanya di PANDUAN.md bagian Cadangan ke Telegram. Hal yang
gampang rusak:

1. **Semua dikunci `openssl enc -aes-256-cbc -pbkdf2 -iter 200000`** sebelum
   dikirim. Membukanya memakai angka yang sama, jadi kalau satu diubah,
   panduan membuka di PANDUAN.md ikut diubah. Sudah dicoba pulang pergi
   dengan openssl 3.5 termasuk dipotong lalu disambung `cat`.
2. **Gambar hanya yang baru** sejak `gambar_sampai` di
   `storage/app/cadangan-telegram.json`, dicatat dari jam mulai kiriman yang
   berhasil. Ini bergantung pada nama gambar yang berupa sidik isi, jadi
   berkas lama tidak pernah berubah. Memulihkan berarti membuka semua kiriman
   gambar dari yang pertama, jadi chat bot tidak boleh dihapus.
3. **Dipotong 45 MB** (`cadangan_bagian_byte`), karena bot hanya boleh
   mengirim berkas sampai 50 MB. Dipotong lewat `stream_copy_to_stream`,
   bukan dibaca utuh ke memori.
4. **Penanda `cadangan-terakhir` dan `gambar_sampai` hanya ditulis kalau semua
   bagian terkirim,** jadi malam yang gagal dikabari pemantau dan gambarnya
   dikirim lagi besok.
5. `Telegram::kirimBerkas` tidak menelan kegagalan seperti `kirim`, karena
   hasilnya menentukan berhasil tidaknya cadangan.

Tesnya di `tests/Feature/CadanganTelegramTest.php`. Belum dicoba di server
dengan pg_dump dan Telegram sungguhan.

**Kabar server mati total lewat Healthchecks.io** sejak hari yang sama, karena
kabar Telegram di UptimeRobot berbayar. Baris cron `ujian:pantau-server` di
server ditambahi `&& curl ... https://hc-ping.com/...`, dan alamat pingnya
hanya ada di cron server, tidak di repo. Langkahnya di PANDUAN.md. Server yang
dipasang ulang lewat `siapkan-server.sh` wajib menambahkannya lagi dengan
tangan. UptimeRobot ke `/up` tetap lewat surel atau aplikasinya.

## Perubahan 22 November 2026: daftar hadir dicetak operator sebelum ujian

Pemilik produk menilai pengawas kerja dua kali: mencentang nama di HP, lalu
lembar daftar hadir yang dicetak sesudahnya masih harus diedarkan supaya siswa
tanda tangan. Keputusannya, **operator mencetak daftar hadir sebelum ujian**,
jadi kertasnya sudah beredar di ruang untuk ditandatangani selagi pengawas
mencentang. PRD 7.4 dan 11.4 sudah diperbarui. Tidak ada migrasi, alamat API
tetap tujuh, dan papan pantau serta Buka sesi tidak berubah.

Yang ditawarkan dan tidak dipilih:

1. **Menghapus centang pengawas.** Pemilik produk sempat memintanya, lalu
   membatalkannya sesudah ditunjukkan bahwa teman di rumah yang menerima foto
   token bisa ikut masuk. Centang tetap jadi penjaga, jadi siswa terlambat
   tetap lewat Tandai hadir dengan pilihan menit.
2. **Daftar di HP yang sudah tercentang semua,** pengawas tinggal melepas
   nomor yang kotak tanda tangannya kosong. Daftar tetap mulai kosong seperti
   keputusan 16 November 2026.
3. **Tanda tangan digores di HP siswa** sesudah mengetik token.

Isinya:

1. **Cetak semua ruang satu hari** lewat tombol Cetak daftar hadir di judul
   tiap hari pada `Operator/SesiUjian.vue`, alamatnya
   `GET /pengawas/daftar-hadir/{tanggal}` (`Pengawas\SesiController::daftarHadirHari`).
2. **Cetak satu ruang untuk setiap hari ujiannya** lewat tombol Semua hari di
   ruang ini di `Operator/SesiRinci.vue`, alamatnya
   `GET /pengawas/sesi/{sesi}/daftar-hadir/semua-hari` (`daftarHadirRuang`).
3. **Nomor di HP pengawas sama dengan nomor di kertas,** lewat `nomorUrut` di
   `resources/js/hadir.js`. Sejak 30 November 2026 nomornya baris buku absen,
   bukan mulai dari 1 di tiap mapel, lihat akhir berkas.
4. **Pita kuning siswa tidak hadir baru menghitung 15 menit sesudah jam
   mulai,** supaya siswa yang hanya terlambat sebentar tidak ikut tersebut.

Hal yang gampang rusak:

1. **Ketiga cara cetak lewat satu `cetakDaftarHadir`,** yang membaca peserta
   semua ruang dalam satu query lalu memanggil `lembarRuang` per ruang dan
   `NomorSesi::untuk` sekali. Jangan memanggil query peserta per ruang, nanti
   cetak 20 ruang sehari jadi puluhan query. Kelas siswa disaring lewat
   `tahun_ajaran_id` sesinya di `lembarRuang`, bukan `first()`, karena satu
   cetak bisa berisi sesi dari dua tahun ajaran. Ruang tanpa siswa dilewati.
2. **Cetak sekaligus hanya untuk operator.** Pengawas dari link cukup ruangnya
   sendiri lewat cetak per ruang yang wewenangnya tetap `bolehMemantau`.
   Alamatnya di kelompok `/pengawas`, bukan `/operator`, supaya tetap bisa
   dicetak saat langganan habis.
3. **Cetak per ruang mulai dari tanggal jadwal yang dibuka ke depan,** bukan
   semua jadwal ruang itu, supaya lembar UTS bulan lalu di ruang yang sama
   tidak ikut tercetak saat mencetak UAS. Ruangnya dicocokkan lewat nama yang
   sama persis, jadi nama yang beda huruf besar terbaca dua ruang.
4. **Ruang ulangan harian tidak ikut cetak sekaligus,** lewat `bukanUlangan`.
5. **Semua `.lembar` wajib bersaudara langsung di `body`** di
   `daftar-hadir.blade.php`, walaupun dicetak dalam dua lingkar (ruang lalu
   mapel). Tanpa itu `.lembar + .lembar` tidak mengganti halaman dan skrip
   `zoom` di HP tidak menemukannya.
6. **Aturan pita satu tempat, kunci `perlu_keputusan` di `KeadaanPeserta`,**
   yaitu tidak hadir, ruang belum ditutup, `masih_bisa_mulai`, dan sudah lewat
   `jadwal_mulai` ditambah `JEDA_LAPOR_TIDAK_HADIR_MENIT`. Dibaca pita beranda
   Pengawasan dan `perluKeputusan` di `HariIni.vue`. Lencana Tidak hadir dan
   tombol Izinkan dari rumah sengaja tidak menunggu 15 menit, supaya orang tua
   yang mengabari lebih awal tetap bisa dilayani.
7. **Kalau isi kelas berubah sesudah dicetak, nomornya bergeser** dan
   operator mencetak ulang. Tidak ada penanda di kertas maupun di layar. Sejak
   30 November 2026 menambah atau mengurangi siswa ruang saja tidak lagi
   menggeser nomor, karena nomornya baris buku absen.
8. **Di ruang gabungan dua kelas nomor 3 muncul dua kali,** satu per kelas,
   sejak nomornya baris buku absen. Diterima, kartunya sudah menyebut kelas.

Tesnya di `tests/Feature/Pengawas/DaftarHadirTest.php`,
`tests/Feature/Api/DariRumahTest.php`, `IsolasiSekolahTest`, dan
`tests/js/hadir.test.js`.

## Perubahan 22 November 2026: simulasi seperti hari ujian

Pemilik produk minta Simulasi lebih mirip hari ujian sungguhan. Dipilih dari
pertanyaan: operator ikut berlatih lewat akun operator latihan, beberapa ruang
dan sesi, Sesi 2 sudah terjadwal, soal tetap sembilan soal pendek tetapi
Pengetahuan Umum, bukan Matematika, dan durasi dipilih operator dengan bawaan
15 menit. Jumlah ruang berupa sakelar Dua ruang, bukan pilihan 1 sampai 4.
Siswa bayangan yang bergerak sendiri, lembar tugas latihan, soal ikut
ketentuan sekolah asli, dan operator latihan yang menjadwalkan Sesi 2 sendiri
ditawarkan dan tidak dipilih. PRD 7.13 sudah diperbarui. Tidak ada migrasi.

Isinya di `SimulasiSekolah`: kelas X Latihan, atau X Latihan 1 dan 2 kalau dua
ruang dengan sisa pembagian di kelas pertama, satu ruang per kelas bernama
kelasnya, dua paket UTS Pengetahuan Umum (`SOAL_SESI_1` dan `SOAL_SESI_2`),
dan dua jam per ruang. **Sejak 30 November 2026 satu jam saja dan satu set
soal,** `JEDA_SESI_MENIT` sudah dibuang, lihat bagian simulasi satu jam di
akhir berkas. Jam ruang sama persis dengan durasi. Sampai 29 November 2026 ruang ditambah 15 menit
untuk siswa terlambat, dan pemilik produk membaca durasi 75 menit dengan jam
14.45 - 16.15 sebagai salah. Jangan menambah kelonggaran lagi: siswa yang
mulai terlambat tetap mendapat waktu penuh, sama dengan hari ujian sungguhan.
Sejak 30 November 2026 operator memilih jam selesai sendiri di formulir, dan
itu bukan kelonggaran diam diam, lihat bagian simulasi satu jam di akhir berkas.

**Simulasi menu sendiri di Data induk, sebelum Pengaturan,** permintaan
pemilik produk di hari yang sama, karena kartunya di tengah Pengaturan
panjang dan sulit dicari. Kelompok Ujian ditawarkan dan tidak dipilih.
Alamatnya `GET /operator/simulasi` (`SimulasiController::index`), halamannya
`Pages/Operator/Simulasi.vue`, dan `Komponen/AturSimulasi.vue` sudah dihapus.
Ikonnya `simulasi` di `Ikon.vue`. Satu halaman empat bagian bergulir, pilihan
pemilik produk (dua kolom di laptop tidak dipilih): **Ringkasan** empat kotak
Siswa, Ruang, Durasi, dan tanggal dengan nama hari sebagai labelnya; **Akun
latihan** berisi alamat masuk, operator, guru, dan Cetak kartu per kelas
lewat `?kelas=`; **Link pengawas** berisi link bersama lalu satu link per
ruang per sesi dengan `Lencana` keadaan berwarna sama dengan beranda
Pengawasan; **Atur ulang** berisi Ulangi, lalu Hapus simulasi di bawah
kartunya. Judul halaman membawa pil keadaan. Sebelum dibuat, halaman hanya
berisi kartu Buat simulasi.

Kotak Ringkasan memakai `p-4` dan kotak tanggal selebar dua kolom
(`sm:grid-cols-[1fr_1fr_1fr_2fr]`). Tanpa itu "15 menit" dan tanggalnya
terlipat di 1366 dan keempat kotak tidak sama tinggi. Di HP dua kali dua
dengan tanggal `text-base`, sejak bagian halaman Simulasi lebih lega di akhir
berkas.
Butir menu Simulasi dibuang di `HandleInertiaRequests::menu` untuk operator
latihan, karena alamatnya 404 untuknya. Hal yang gampang rusak:

1. **Operator latihan ditolak 404 di semua alamat Simulasi dan di
   `operator/langganan/bayar`,** lewat `SimulasiController::induk` dan
   `abort_if` di `LanggananController::bayar`. Tanpa itu ia membuat latihan di
   dalam latihan, atau tagihan Tripay untuk sekolah tiruan. Halaman Pengaturan
   menyembunyikan kedua bagian itu lewat prop `adalahLatihan`. Alamat operator
   baru yang menyentuh uang atau sekolah lain wajib ikut menolak sekolah
   latihan.
2. **Kata sandi operator latihan disimpan di `kata_sandi_kartu`,** satu
   satunya akun operator yang begitu, supaya tampil di Pengaturan operator
   sekolah asli. `Operator\AkunController::kataSandi` mengosongkannya, jadi
   begitu diganti kartu menulis sudah diganti sendiri. Akunnya hanya bisa
   membuka sekolah latihan.
3. **`ulangi` membaca ruang dari kelas tahun ajaran aktif yang punya siswa,**
   urut nama, jadi siswa yang dipindah operator latihan ikut ke ruangnya.
   Tanpa kelas bersiswa ia menolak di `jadwal_mulai` dengan kalimat yang
   menyuruh hapus lalu buat lagi. Sakelar Dua ruang hanya di formulir Buat.
4. **`ulangi` juga melengkapi simulasi lama:** mapel PU lewat `firstOrCreate`,
   operator latihan, dan `sekolah.kunci_pengawas` untuk link bersama kalau
   belum ada. Mapel Matematika simulasi lama dibiarkan tanpa paket. Ketentuan
   `periode_setoran` latihan ikut durasinya lewat `updateOrCreate`.
5. **Paket UAS kosong dibuat sebelum kedua paket UTS,** karena judul kartu
   ujian membaca jenis paket terbaru untuk kelas itu.
6. **Durasi 5 sampai 120 menit** lewat `DURASI_PALING_SEDIKIT` dan
   `DURASI_PALING_LAMA`, di Buat dan Ulangi. Isian Durasi Ulangi diisi dari
   `ringkasan.durasi`, yaitu paket terkunci pertama.

Tesnya di `tests/Feature/Operator/SimulasiTest.php`.

## Perubahan 22 November 2026: sisa akun yang terhapus tidak mengusir akun berikutnya

Pemilik produk mencoba simulasi di HP yang dulu dipakai simulasi lama.
Simulasinya dihapus lalu dibuat lagi untuk mencoba Dua ruang. Sesudah menekan
Masuk sebagai pengawas di link baru, HP itu langsung jatuh ke layar masuk, dan
baru berhasil sesudah link dibuka lagi. Siswa latihan yang masuk lewat
`/latihan-3` di HP bekas simulasi lama kena hal yang sama. Keduanya sudah
ditiru lewat browse sebelum diperbaiki. Tidak ada migrasi.

Perumpamaan yang dipakai: kartu nama pemilik lama masih terselip di dompet.
Penjaga pintu membacanya, mengira orang baru ini mengganti kata sandi, lalu
mengusirnya.

Penyebabnya dari kode Laravel sendiri:

1. Hapus simulasi menghapus semua akun latihan. HP yang sedang memegang salah
   satunya tetap menyimpan sesinya: nomor akun yang sudah tidak ada, ditambah
   sidik kata sandinya (`password_hash_web`). HP itu jadi tamu.
2. `Auth::login` hanya mengganti nomor akun (`SessionGuard::updateSession`),
   data sesi lain ikut terbawa. `AuthenticateSession` bawaan langsung lewat
   untuk permintaan tamu, jadi sidik lama tidak diganti.
3. Permintaan berikutnya membandingkan kata sandi akun baru dengan sidik lama,
   tidak cocok, lalu mengosongkan sesi dan mengalihkan ke `/masuk`.

Berlaku juga di sekolah sungguhan sesudah siswa atau guru yang sedang masuk
dihapus, misalnya Hapus siswa atau Hapus semua di impor.

Hal yang gampang rusak:

1. **`App\Http\Middleware\AuthenticateSession` wajib menggantikan bawaan
   Laravel di `bootstrap/app.php`.** Turunan itu membuang
   `password_hash_web` dari sesi tamu sebelum memanggil induknya. Sesi tamu
   tidak punya akun, jadi sidik apa pun di sana pasti sisa akun lama. Sidik
   akun baru disimpan induknya di permintaan berikutnya. Satu tempat ini
   menutup semua pintu masuk: link per ruang, link bersama termasuk masuk lagi
   lewat kuki, layar masuk, dan kode dari HP superadmin. Ingat saya tidak
   tersentuh, karena akunnya terbaca lewat cookie jadi bukan tamu. Karena
   turunan, kontrak `AuthenticatesSessions` dan urutan prioritas middleware
   tetap sama.
2. **`be` di `tests/TestCase.php` tetap perlu.** `actingAs` dua akun dalam
   satu tes berganti akun tanpa lewat tamu, jadi turunan ini tidak
   menolongnya.
3. **Sesi tamu bersidik lama ditiru di tes lewat**
   `withSession([Auth::guard()->getName() => 999999, 'password_hash_web' => Hash::make(...)])`.
   Nomor sesi di tes berganti tiap permintaan, jadi jangan menguji lewat
   `session()->getId()`.
4. **`LinkController::masukkan` tidak memasukkan ulang pengawas yang sudah
   masuk,** sama dengan `JagaController::buka`. Dulu membuka link lagi selalu
   mengganti nomor sesi, dan papan pantau di tab lain yang sedang bertanya bisa
   ikut terputus. Tesnya memastikan peristiwa `Login` tidak terjadi.

Ditemukan saat menelusuri dan tidak dikerjakan, bukan penyebab laporan ini:
link pengawas yang dibuka di browser yang sedang masuk akun lain (misalnya
operator sekolah asli membuka link simulasi) diam-diam mengganti akun itu,
lalu kedua tab saling rebut akun lewat masuk lagi otomatis. Halaman link
simulasi yang dibuka tanpa akun juga berlogo sekolah asli.

Tesnya di `LinkPengawasTest`, `JagaTest`, dan `MasukTest`.

## Perubahan 22 November 2026: kartu Mulai mengerjakan di semua HP dan keluar akun

Dua permintaan pemilik produk. Siti masuk memakai kartu Budi, mengetik token,
lalu tidak bisa ganti akun karena layar Mulai mengerjakan tanpa tombol Keluar.
Dan layar penuh harus berlaku sama di Android dan iPhone tanpa membuat siswa
repot. PRD 11.2 sudah diperbarui. Server tidak berubah, tidak ada migrasi.

Safari iPhone tidak punya layar penuh untuk halaman web sampai iOS 26 (WebKit
bug 206854 masih terbuka), jadi dipaksa tidak mungkin. Ikon di layar utama dan
Safe Exam Browser ditawarkan dan tidak dipilih karena menambah langkah siswa.
Yang dipilih layar penuh semu.

Isinya di `Pages/Siswa/Ujian.vue`:

1. **Kartu Mulai mengerjakan tampil di semua HP** sampai tombolnya ditekan,
   lewat `dimulai` dan `tampilKartuMulai`. Dulu hanya kalau layar penuh
   didukung, jadi iPhone langsung ke soal. Di Android tombolnya tetap meminta
   layar penuh. Kartu menyebut nama dan kelas akun.
2. ~~Layar penuh semu di HP tanpa layar penuh.~~ Dibuang 2 Desember 2026,
   lihat bagian iPhone tanpa layar penuh di akhir berkas. Kelas `layar-semu`
   sudah dihapus dari `app.css`.
3. **Tombol Bukan akun saya, keluar** selama belum ada satu pun jawaban
   (`bolehKeluarAkun`), di semua HP. Memanggil `mesin.matikan()` lalu
   `router.post('/keluar')`. Waktu akun itu tetap berjalan sejak token, dan
   pemiliknya masuk lewat Izinkan masuk ulang. Mengulang dengan waktu penuh
   ditolak karena soal sudah terunduh ke HP yang mengetik token.

Hal yang gampang rusak:

1. (Dihapus 2 Desember 2026 bersama `layar-semu`.)
2. **`catatKeluar` berhenti selama `keluarAkun`,** sama dengan `perluMasuk`.
   Tanpa itu keluar akun yang berubah jadi muat penuh, misalnya versi aset
   berganti, mengunci ujian akun itu dan membunyikan alarm pengawas.
3. **Patokan tombol keluar adalah jawaban, bukan `pernahPenuh`,** karena
   `pernahPenuh` kosong lagi saat halaman dimuat ulang dan iPhone tidak
   pernah penuh. Sejak 30 November 2026 juga jumlah keluar halaman yang masih
   nol, lihat bagian pemeriksaan kecurangan siswa di akhir berkas.
4. **Soal wajib digulir halaman, bukan kotak di dalamnya,** supaya menggulir
   soal ikut menjaga bilah alamat terlipat.
5. **Isi perangkat tidak dibuang saat keluar akun.** Siswa berikutnya yang
   masuk membuat beranda membuangnya, dan pemilik yang salah tekan cukup
   Lanjutkan ujian di HP yang sama.
6. `minimal-ui` di meta viewport sengaja tidak dipakai. Apple membuangnya
   sejak iOS 8, dan Chrome menulis peringatan di konsol tiap halaman.

Diperiksa lewat browse di 360 piksel: Android (keluar akun, ujian tetap
`mengerjakan` tanpa terkunci, Lanjutkan ujian, siswa berikutnya bersih) dan
iPhone tiruan dengan `requestFullscreen` dibuang lalu halaman ujian dibuka
lewat kunjungan Inertia (kartu muncul, halaman tergulir satu piksel, tombol
keluar hilang sesudah menjawab, pindah tab mengunci). **Belum dicoba di iPhone
sungguhan:** terlipatnya bilah alamat dan pindah tab yang mengunci wajib
dicoba sebelum ujian. Tesnya
`test_keluar_akun_sesudah_token_tidak_mengunci_dan_waktu_tetap_berjalan` di
`KunciKeluarTest`.

## Perubahan 22 November 2026: pop up paket dikembalikan dan tipe soal dari operator

Dua permintaan pemilik produk untuk sisi guru. PRD 7.3, 7.9, dan 11.5 sudah
diperbarui. Migrasinya `2026_11_22_000100_tambah_tipe_soal_dan_dikembalikan_pada`.

**Pop up paket dikembalikan**, sekali di halaman mana saja, pilihan pemilik
produk (tiap membuka paket itu tidak dipilih). Kartunya di rantai kartu
`Utama.vue` sesudah `KartuPembaruan`, berisi nama paket, catatan kalau ada,
lalu Nanti dan Perbaiki paket. Hal yang gampang rusak:

1. **Tanda dikembalikan adalah `paket_ujian.dikembalikan_pada`, lewat
   `PaketUjian::dikembalikan()`,** bukan `catatan_panitia` yang terisi. Dulu
   paket yang dikembalikan tanpa catatan tidak bertanda sama sekali. Diisi
   tiga jalan kembali ke draf: `Operator\PaketUjianController::kembalikan`,
   `TerapkanKetentuan::terapkan`, dan `ujian:hapus-soal-kembar`. Jalan baru
   yang mengembalikan paket ke guru wajib ikut mengisinya. Dikosongkan
   `ajukan` bersama catatannya.
2. **Prop bersama `paketDikembalikan` hanya untuk guru,** dibungkus `fn () =>`
   di `HandleInertiaRequests`. Kuncinya nomor paket ditambah stempel
   `dikembalikan_pada`, jadi pengembalian kedua memunculkan kartunya lagi.
3. **Ingatan sudah dilihat per perangkat** di `resources/js/dikembalikan.js`,
   kunci `paket-dikembalikan-dilihat`, dibungkus `try`. Kunci paket yang
   sudah tidak dikembalikan dibuang tiap menandai. Diuji
   `tests/js/dikembalikan.test.js`.

**Tipe soal dari operator**, pilihan pemilik produk: centang tipe yang boleh,
bukan jumlah per tipe; tipe terlarang tidak bisa dipilih sama sekali; tiap
tipe yang dicentang wajib ada satu soal; hanya paket baru. Hal yang gampang
rusak:

1. **Satu pintu `App\Support\TipeSoal`,** kembarannya `resources/js/soal/tipe.js`
   dengan kalimat yang sama tanpa titik. `jenis_soal_boleh` kosong berarti
   semua boleh dan tidak ada yang wajib, untuk paket lama dan ulangan harian.
   Keempat tipe dicentang disimpan kosong lewat `TipeSoal::rapikan`.
2. **Disalin ke `paket_ujian.jenis_soal_boleh` di `buatPaket`,** dan
   `TerapkanKetentuan` sengaja tidak menyentuhnya. Karena itu `berubah` di
   `PapanSetoran.vue` tidak membandingkan tipe. Kiriman Setoran soal tanpa
   kunci `jenis_soal_boleh` (halaman lama) membiarkan tipe tersimpan.
3. **Operator tidak boleh mencentang lebih banyak tipe dari target soal,**
   karena tiap tipe wajib satu soal.
4. **Penjaga server:** `tulisSoal`, `ubahSoal` (hanya kalau tipenya diganti,
   supaya soal hasil salin bisa dibuka), `SoalDalamPaket::salin` untuk bank,
   `ImporSoalController::baca` per berkas dan `simpan`, lalu `ajukan` yang
   menolak tipe terlarang dulu baru tipe yang kurang. Urutan itu kembar dengan
   `alasanBelumKirim` di `soal/kirimPaket.js`, yang menerima sebutan ujian dari
   pemanggil karena `sebutan.js` membaca props halaman.
5. **Salin ke jenjang lain sengaja tidak ditolak,** sama dengan pengecualian
   target. Soal tipe terlarangnya ikut tersalin dan menahan Kirim dengan
   "Ketentuan UAS tanpa PG kompleks, buang 2 soal".
6. **Layar:** `TulisSoal.vue` menerima `jenisBoleh` dan menyembunyikan deret
   jenis kalau hanya satu tipe, `jenisAwal` menjatuhkan draf dan lembar baru
   bertipe terlarang ke tipe boleh pertama, dan soal lama tetap menampilkan
   tombol tipenya sendiri. `AmbilDariBank.vue` membuang soal tipe terlarang
   sesudah nomornya dihitung, jadi nomornya tetap nomor di paket asal.
   `UnggahTemplate.vue` hanya menawarkan template tipe yang boleh.

Tesnya di `tests/Feature/Guru/PaketDikembalikanTest.php`,
`tests/Feature/Guru/TipeSoalTest.php`, `ImporSoalTest`, `PapanSetoranTest`,
`SoalKembarTest`, `tests/js/tipe.test.js`, dan `tests/js/kirimPaket.test.js`.

## Perubahan 22 November 2026: simulasi dari siswa asli dan kartu bertanda SIMULASI

Pemilik produk minta kartu simulasi berisi data siswa asli sekolahnya, dengan
judul yang menyebut simulasi dan tanda air SIMULASI. Dipilih dari pertanyaan:
**operator mencentang kelas asli** (semua siswa sekolah sekaligus tidak
dipilih), dan **username serta kata sandi khusus latihan** supaya kartu asli
tetap rahasia sampai hari ujian (sama dengan kartu asli tidak dipilih). Isian
Jumlah siswa dan sakelar Dua ruang dibuang, karena satu kelas yang dicentang
jadi satu ruang. PRD 7.13 sudah diperbarui. Tidak ada migrasi.

Hal yang gampang rusak:

1. **Akun asli tidak pernah disalin kata sandinya maupun username-nya.**
   `SimulasiSekolah::siapkan` hanya menyalin `nama`, `nomor_induk`, `jurusan`,
   `agama`, dan `nomor_absen`, lalu membuat username lewat
   `KataSandiKartu::usernameBaru` dan kata sandi lewat `KataSandiKartu::buat`.
   Kelas latihan bernama, berjenjang, dan berjurusan sama dengan kelas asli.
2. **Kelas hanya dari sekolah operator sendiri di tahun ajaran aktif,** lewat
   `SimulasiController::kelasAsli`. Nomor kiriman yang tidak terbaca ditolak
   di `kelas_ids.N`. Paling banyak `SimulasiSekolah::SISWA_PALING_BANYAK`, 500
   siswa, ditolak di `kelas_ids`. Sempat 200 lalu dinaikkan pemilik produk di
   hari yang sama sesudah dijelaskan waktunya: tiap akun sekitar 0,06 detik
   lewat bcrypt, jadi 500 siswa sekitar 30 detik, dan nginx memutus permintaan
   sesudah 60 detik (`fastcgi_read_timeout` bawaan). Jangan dinaikkan lagi
   tanpa memindahkan pembuatannya ke belakang layar. `store` memanggil
   `set_time_limit(0)` supaya PHP sendiri tidak berhenti lebih dulu.
3. **Paket bertingkat hanya kalau semua kelas satu jenjang,** dan namanya
   tanpa bagian kelas kalau campur jenjang. Dibaca di `ulangi` dari kelas
   latihan, jadi simulasi lama bersiswa karangan tetap bisa diulang.
4. **Kartu sekolah latihan lewat `simulasi` di `KartuController::tampilkan`,**
   dari `latihan_untuk_id`, jadi kartu yang dicetak Operator Latihan dari
   halaman Siswa ikut bertanda. Judulnya "Kartu peserta simulasi", dan **kopnya
   nama serta dua logo sekolah asli,** karena sekolah latihan sengaja tanpa
   logo. Tanda tangan digital tetap tidak ikut, karena alamatnya membaca
   sekolah akun yang membuka.
5. **Tanda air `.tanda-air` absolute di tiap `.kartu`,** yang sekarang
   `position: relative` dan `overflow: hidden`, supaya tinggi kartu tidak
   berubah dan delapan kartu per lembar tetap muat. 10 mm, miring -25 derajat,
   kepekatan 0,09, di atas tulisan supaya tidak bisa ditutupi. Pada 15 mm
   huruf S terpotong di tepi kartu, ketahuan lewat browse. Kartu sekolah
   sungguhan tanpa tanda air, dijaga tes.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 sebagai operator
SMK Contoh: formulir centang kelas, simulasi XII DKV 1 dan 2 berisi 12 siswa
asli di dua ruang, kartu XII DKV 1 berkop SMK Contoh dengan tanda air utuh,
PDF 10 kartu dua halaman, dan Adi Nugroho masuk lewat `/latihan-3` dengan akun
dari kartunya. Data ujinya sudah dihapus. Tesnya di
`tests/Feature/Operator/SimulasiTest.php`.

## Perubahan 22 November 2026: halaman Simulasi lebih lega dan Cetak semua kartu

Pemilik produk membuat simulasi 19 kelas (331 siswa) di server dan mengirim
tangkapan halaman Simulasi yang ramai: 19 tombol Cetak kartu berderet dan 38
baris link pengawas beralamat lengkap. Dipilih dari pratinjau: **satu baris per
ruang** dengan satu tombol Salin per sesi tanpa alamat tertulis, ditambah
**Salin semua link** untuk grup WA pengawas (dilipat di balik tombol tidak
dipilih), dan **satu kotak pilihan kelas dengan Cetak, ditambah Cetak semua
kartu**, yang pemilik produk minta juga ada di halaman Siswa sekolah asli.
Tidak ada migrasi.

Hal yang gampang rusak:

1. **`KartuController::tampilkan` menerima kumpulan kelas,** dan `kartu.blade.php`
   menggambar satu `.lembar` per kelas dengan `.lembar + .lembar` yang
   `break-before: page`. Semua `.lembar` wajib bersaudara langsung di `body`,
   sama dengan daftar hadir. Kolom Kelas di kartu dari kelasnya sendiri.
   Ditakar lewat PDF: 4 kelas berisi 2, 2, 10, dan 2 siswa jadi lima halaman.
2. **`GET /operator/kartu/semua` wajib di atas `kartu/{kelas}`.** Kelasnya dari
   `KartuController::kelasBersiswa`, yaitu kelas tahun ajaran aktif sekolah itu
   yang punya siswa, 404 kalau kosong. Simulasi memakai yang sama lewat
   `?kelas=semua`. Tanpa parameter model, jadi tidak ada di `IsolasiSekolahTest`.
3. **Tombol UTS dan UAS di halaman kartu memakai `fullUrlWithQuery`,** supaya
   `?kelas=` tidak hilang. Dulu kartu simulasi XII DKV 2 yang diganti ke UAS
   kembali ke kelas pertama.
4. **Baris link disusun di layar dari `latihan.sesi`,** digabung lewat nama
   ruang (`barisRuang` di `Operator/Simulasi.vue`), dan teks WA dari
   `semuaLink`. Server tidak berubah. Lencana keadaan hanya untuk ruang yang
   berjalan atau ditutup, karena pil di judul sudah merangkum Belum dibuka.
   Lebar kolom lewat variabel `--kolom` sebanyak sesinya.
5. **`salin` punya cadangan `textarea` dan `execCommand('copy')`** untuk alamat
   http, karena alamat per ruang tidak tertulis lagi di layar. Diuji lewat
   browse dengan `navigator.clipboard.writeText` yang ditiru.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 sebagai operator
SMK Contoh dengan simulasi empat kelas: halaman tanpa geser ke samping, teks
Salin semua link, Cetak semua kartu simulasi, dan tombol Cetak semua kartu di
halaman Siswa. Kartu semua kelas sekolah asli baru lewat tes. Tesnya di
`SiswaKartuTest` dan `SimulasiTest`.

## Perubahan 23 November 2026: tanda Disetujui

Pemilik produk minta paket yang sudah disetujui operator diberi tanda. Dulu
tertulis Terkunci, lencana biru, dan di daftar Paket ujian guru hanya titik di
jalur status. Dipilih dari pertanyaan: tanda di layar guru **dan** operator,
bentuknya **lencana hijau bercentang Disetujui**, dan kata Terkunci di jalur
status ikut jadi Disetujui (lencana tanpa mengganti kata Terkunci tidak
dipilih). Kolom `status` tetap `terkunci`, tidak ada migrasi.

Tempatnya: lencana status `TabelPaket.vue` (Paket ujian operator dan Semua
paket beranda operator), kartu paket beranda guru, samping nama paket di
daftar Paket ujian guru, tampilan baca saja paket guru ("Disetujui sejak ..."),
baris ringkasan Periksa paket operator, dan Setoran soal di samping
Terlambat lewat kunci `disetujui` dari `SetoranSoal::tagihan`. Legenda donat
dan tombol saring status ikut bertulisan Disetujui karena membaca `STATUS`.

Hal yang gampang rusak:

1. **Centang lewat prop `centang` di `Komponen/Lencana.vue`,** yang
   menyembunyikan titik `::before` lewat `.lencana-centang` di `app.css`.
   Jangan menulis ikon centang sendiri di dalam lencana.
2. **Ulangan harian tidak pernah Disetujui,** karena tidak lewat operator.
   `lencanaPaket` di `beranda.js` menulisnya Dijadwalkan biru lewat
   `jenis_ujian`, jadi pemanggilnya wajib mengirim kunci itu.
   `PekerjaanGuru::paketSaya` mengirimnya sejak hari ini.
3. **`disetujui` di `beranda.js` untuk tanda terpisah dari lencana status,**
   berlaku untuk terkunci dan selesai, karena paket selesai memang sudah
   disetujui. Tempat yang hanya punya satu lencana status tetap menulis
   Selesai untuk paket selesai.
4. **Warna donat terkunci tetap biru,** supaya donat tidak punya dua hijau.
   Lencananya saja yang hijau.

Tesnya di `tests/js/beranda.test.js`, `PapanSetoranTest`, dan
`PekerjaanGuruTest`.

## Perubahan 23 November 2026: poin per tipe soal dan undian per tipe

Pemilik produk bingung melihat "30 soal · bobot 120" di Periksa paket. Angka
itu jumlah bobot semua soal (30 × 4), padahal tiap siswa hanya menerima 25 soal
dan nilainya maksimal 100. Penelusurannya menemukan dua kelemahan, dan pemilik
produk memutuskan: nilai maksimal tetap 100, poin tiap tipe disesuaikan
otomatis tanpa isian baru, dinamis terhadap angka operator kemudian hari,
undian per tipe, dan rinciannya terbuka di layar guru dan operator. Ini
membatalkan kalimat PRD 7.7 bahwa PG kategori bernilai sama dengan soal pilihan
lain. PRD 7.3 dan 7.7 sudah diperbarui. Migrasinya
`2026_11_23_000100_poin_per_tipe_soal`, hanya menghitung ulang data.

Perumpamaan yang berhasil: guru menyiapkan 30 lembar soal di meja, tiap siswa
mengambil 25. Poin semua lembar di meja 120, tetapi tidak ada siswa yang
membawa pulang lebih dari 100.

**Perbandingan poin PG kategori 1, PG 2, PG kompleks 3,** di
`BobotOtomatis::BANDING`. Esai tetap 10 per soal. Sisa dari 100 dibagi menurut
perbandingan itu ke soal pilihan yang dikerjakan satu siswa: 9 PG, 8 PG
kompleks, 8 PG kategori jadi 50 bagian, PG 4, PG kompleks 6, PG kategori 2.

**Undian per tipe di `PengundiSoal::tetapkan`.** Jatah undian dibagi ke tiap
tipe sebanding soal lepasnya, jadi semua siswa satu paket mendapat campuran
tipe yang sama. Dulu satu tumpukan campur, dan tes lama memperlihatkan satu
siswa mendapat 9 PG, 6 PG kompleks, 10 PG kategori dari 10, 10, 10.

Hal yang gampang rusak:

1. **`PengundiSoal::komposisi` satu sumber jumlah soal tiap tipe per siswa,**
   dipakai undian dan `BobotOtomatis`. Kalau keduanya berbeda pendapat, total
   poin siswa tidak lagi 100. Pembulatan memakai sisa terbesar, dan seri
   jatuh ke urutan `PengundiSoal::JENIS`.
2. **Urutan `PengundiSoal::JENIS` jangan diubah,** karena tiap tipe diacak
   bergantian dengan satu `Randomizer` dari `seed_acak`. Paket yang soal
   lepasnya satu tipe tetap satu `shuffleArray`, jadi undiannya sama persis
   dengan sebelum perubahan ini.
3. **`BobotOtomatis::terapkan` tidak menulis ulang bobot esai,** karena esai
   paket lama boleh bernilai lain.
4. **Dinamis lewat tiga jalan yang sudah ada:** rincian paket draf dan diajukan
   dihitung tiap halaman dibuka, `KunciPaket` menerapkan saat disetujui, dan
   `TerapkanKetentuan` menerapkan ulang paket terkunci tanpa peserta. Paket
   yang sudah punya peserta tidak pernah berubah poinnya.
5. **`BobotOtomatis::rincian` dikirim sebagai prop `penilaian`** di
   `Operator\PaketUjianController::lihat` dan `Guru\PaketUjianController::lihat`.
   Paket draf dan diajukan bertanda `perkiraan` dan memakai rumus saat ini.
   Paket terkunci dan selesai membaca bobot tersimpan, jadi paket lama tetap
   tertulis sama rata sesuai nilai yang sungguh dipakai. Null selama
   `periksa` belum lolos. Hanya angka, jadi tetap dikirim selama disegel.
6. **Satu komponen `Komponen/RincianNilai.vue`** untuk kedua layar: poin tiap
   tipe, "9 dari 10 soal", lalu "Nilai maksimal 100 · tiap siswa 25 soal".
   Di Periksa paket ia menggantikan kotak komposisi selama `penilaian` ada,
   dan lencana per soal menulis "4 poin" dari `penilaian`, bukan bobot
   tersimpan yang selama draf masih angka sementara 1. Di halaman paket guru
   kartu Penilaian duduk di bawah kartu Untuk siapa, dan selama soal belum
   cukup menulis "Poin tiap soal muncul setelah soalnya mencapai 25."
7. **Migrasi menghitung ulang paket terkunci yang belum ada siswanya mulai**
   (semua peserta `belum_masuk`). Jalankan di luar jam ujian. Di database
   laptop paket 19 dan 21 sudah dikerjakan, jadi tetap sama rata.

Diperiksa lewat browse di 1366 piksel sebagai operator SMK Contoh (paket 20
dengan satu soal dijadikan PG kategori sementara: PG 66,67 dan PG kategori
33,33, lalu paket 21 terkunci 4,74 dan esai 10) dan 360 piksel sebagai Budi,
tanpa geser ke samping. Data ujinya sudah dikembalikan. Tesnya di
`tests/Feature/PoinPerTipeTest.php`.

## Perubahan 25 November 2026: audit kelima dan pembersihan

Pemilik produk minta potensi bug dicari dan kode yang bisa dikurangi dibuang
tanpa menimbulkan masalah baru. Yang dibaca seluruh perubahan sesudah audit 21
November (81 berkas, 22 dan 23 November). Undian dan poin per tipe, tipe soal
di empat pintu masuk soal, salinan siswa asli ke sekolah latihan, cetak daftar
hadir sekaligus, `AuthenticateSession` turunan, alamat Telegram, dan cadangan
Telegram ternyata benar. Tidak ada migrasi.

**1. Keluar akun yang gagal tidak lagi mematikan kunci keluar halaman.** Dulu
`keluarDariAkun` di `Siswa/Ujian.vue` menyetel `keluarAkun` dan mematikan mesin
tanpa pernah mengembalikannya. Kalau `/keluar` gagal, misalnya mode pesawat,
pindah aplikasi tidak lagi mengunci, denyut mati, dan Mulai mengerjakan tetap
bisa ditekan. Hal yang gampang rusak:

1. **`onFinish` mengembalikan keduanya kalau `usePage().component` masih
   `Siswa/Ujian`,** bersama `onNetworkError` dan `onHttpException` yang
   mengembalikan false. Bukan `onSuccess`, karena 419 dialihkan
   `bootstrap/app.php` kembali ke halaman ini sebagai kunjungan berhasil.
2. **Tombol Mulai mengerjakan mati selama `keluarAkun`,** supaya soal tidak
   bisa dibuka selama kunci keluar halaman berhenti.

Diperiksa lewat browse di 360 piksel dengan ruang uji sementara yang sudah
dihapus: `XMLHttpRequest.send` untuk `/keluar` ditimpa jadi `onerror`, kedua
tombol mati lalu hidup lagi, pindah aplikasi yang ditiru mengunci di server,
dan kabar berkala tetap sampai. Keluar yang berhasil tetap tidak menghitung
keluar halaman.

**2. Perbaiki paket di pop up paket dikembalikan** membandingkan alamat persis
lewat `split('?')[0]`. Dulu `startsWith` menganggap `/guru/paket/12` sudah di
paket 1.

**3. Kode yang dibuang:** sembilan relasi Eloquent yang tidak dipanggil di mana
pun (`Kelas::bukuNilai`, `PaketUjian::penyetuju`, `Pengguna::kelasWali`,
`soalDibuat`, `sesiDiawasi`, `Sekolah::logAudit`, `Soal::turunan`,
`TahunAjaran::periodeSetoran`, `LogAudit::aktor`), perintah bawaan `inspire`,
dan dua komentar yang masih menyebut pemeriksaan Ada yang baru tiap lima menit.
Dua gambar rancangan dari akar repo pindah ke `05 - Kerja GIM\20_Rancangan_Exam_App`.

**4. `JagaTest` dan `SimulasiTest` memakai jam tetap 09.00** lewat `travelTo`
di `setUp`. Dua tes lembar jaga yang membuat ruang siang tiga jam lagi gagal
kalau dijalankan sesudah pukul 21.00, dan dua tes simulasi yang Sesi 2-nya
mulai 45 menit sesudah sejam lagi gagal sesudah sekitar pukul 22.15, karena
ruangnya jatuh ke hari berikutnya. Itu tes yang rapuh, bukan bug: lembar jaga
dan nomor sesi memang per hari. Tes baru yang memakai `now()` ditambah jam
wajib ikut menambatkan jamnya.

**Pembatas laju kiriman jawaban sengaja tidak diubah.** Diubah 27 November 2026
atas keputusan pemilik produk dengan cara ketiga yang belum terpikir di sini,
lihat bagian audit keenam di akhir berkas. `throttle:20,1,sinkron`
memakai cache database dan makan sekitar 7 dari 15 perjalanan ke database tiap
kiriman siswa, dihitung dari `RateLimiter` dan `DatabaseStore` di vendor.
Memindahkannya ke cache berkas lewat `cache.limiter` membuka celah, karena
`FileStore::increment` tidak atomik, jadi serbuan paralel ke `mulai` dan masuk
per IP lolos berulang. Membuangnya dari `sinkron` menghapus satu satunya rem
kalau denyut HP suatu hari berulang tanpa henti. Putuskan sesudah uji beban
`tests/beban`. Kolom yatim `mapel.tingkat` dari commit yang di-revert 22
November juga sudah dicek: tidak ada di database dev, beta, maupun tes.

## Perubahan 25 November 2026: empat bug lama dibereskan

Atas permintaan pemilik produk sesudah audit kelima di hari yang sama, empat bug
yang tercatat ditunda dikerjakan tanpa query per baris. PRD 7.4, 7.7, 7.11, dan
7.12 sudah diperbarui. Tidak ada migrasi. Buku nilai yang dilepas operator dan
tetap mencetak nilai beku pemegang lama masih ditunda.

**1. Satu siswa satu ujian per mapel dan jenis ujian.** `JadwalSiswa::sudahIkut`
untuk UTS dan UAS membaca semua paket bermapel dan berjenis ujian sama di tahun
ajaran itu lewat subquery, tetap satu query. Ulangan harian tetap per paket.
Hal yang gampang rusak:

1. **Layar Jadwalkan ujian membaca `sudah_dijadwalkan` dari satu query** yang
   dikelompokkan `mapel_id|jenis_ujian`. Dulu satu query per paket. Isinya
   tetap semua kepesertaan, termasuk siswa yang tidak datang.
2. **Pesannya menyebut ujiannya,** "1 siswa dilewati karena sudah dijadwalkan
   untuk UAS Matematika.", lewat `$namaUjian` di `simpanJadwal` yang baru
   dibaca kalau ada yang dilewati.
3. **Tes yang butuh dua mapel wajib memakai `mapelLain()`.** `paketTerkunci`
   di `SesiUjianTest` selalu bermapel sama, dan dua tes jam bertumpuk dulu
   menamai paketnya UAS Bahasa padahal mapelnya Matematika.
4. Data lama yang terlanjur ganda tetap dibaca `NilaiRapor::nilaiUjian` dengan
   pengumpulan terakhir menang.

**2. Rilis nilai menunggu ujiannya selesai,** lewat `KoreksiEsai::alasanBelumBisa`
di `HasilController::rilis`, sama dengan cetak daftar nilai. Hal yang gampang
rusak:

1. **`dirilis` di daftar Hasil berarti semua yang mengumpulkan sudah
   dirilis.** Dulu cukup satu, jadi tombol Rilis hilang dan siswa susulan yang
   mengumpulkan sesudah rilis pertama tidak pernah bisa dirilis, padahal
   beranda guru menyuruh merilisnya. Hitungannya dari `withCount` yang sudah
   ada.
2. **Rilis hanya memperbarui yang `dirilis` false,** jadi kalimatnya menyebut
   siswa yang baru dirilis.
3. Daftar Hasil sengaja tidak menghitung alasan per paket untuk tombol ini.
   Yang menekan terlalu cepat dibalas `pesan`, sama dengan esai yang belum
   dikoreksi.

**3. Buku nilai hanya memuat ulangan buatan pemegang buku,** lewat
`p.dibuat_oleh` di kueri `NilaiRapor::siapkanKolomUlangan`, yang berhenti tanpa
query untuk buku tanpa pemegang. Hal yang gampang rusak:

1. **Aturannya hanya saat kolom dibuat.** Kolom yang sudah ada tetap,
   termasuk kolom ulangan pemegang sebelumnya kalau bukunya pernah berpindah
   tangan.
2. **Kolom ulangan guru lain yang terlanjur masuk boleh dihapus,** karena
   tidak dibuat lagi. `hapusKolom` dan tanda `bisa_dihapus` di `lihat` membaca
   pembuat paketnya, satu query dan hanya kalau ada kolom ulangan. Kolom
   ulangan milik pemegang buku tetap tidak bisa dihapus.
3. **`alasanBelumKirim` menyebut jalan keluarnya** untuk kolom seperti itu,
   "Esai UH 14 Okt milik guru lain belum dikoreksi. Hapus kolomnya lewat tombol
   Ubah nama.", lewat join ke paket di query yang sama.

**4. Jadwal ulangan harian menolak bentrok.** Ruang kelas yang jamnya bertumpuk
ditolak di query yang dulu hanya mencocokkan jam mulai, dan siswa yang sudah
punya ujian lain di jam itu ditolak lewat `JadwalSiswa::sibuk` di `siswa_id`.
Keduanya sebelum paketnya dikunci. Dua ulangan agama di kelas campuran pada jam
bertumpuk tetap ditolak, sama dengan catatan 13 November.

Tesnya di `tests/Feature/Guru/RilisNilaiTest.php`, `BukuNilaiTest`,
`UlanganHarianTest`, dan `SesiUjianTest`. Kedelapan tes baru sudah dibuktikan
merah di kode lama.

## Perubahan 26 November 2026: pilih jenjang dulu di link pengawas bersama

Atas permintaan pemilik produk supaya pengawas tidak salah memilih ruang. Di
link bersama (`/j/...`, `Pages/Pengawas/Jaga.vue`) sekolah 19 kelas dengan dua
sesi berarti 38 kartu ruang berderet. Sekarang pengawas memilih jenjang dulu
lewat dropdown Jenjang yang Anda awasi, baru muncul ruang yang berisi siswa
jenjang itu. Pemilik produk semula menulis "dropdown kelas" lalu membetulkannya
jadi jenjang. Link per ruang tidak berubah. PRD bagian 3 sudah diperbarui.
Tidak ada migrasi.

Hal yang gampang rusak:

1. **Jenjang dibaca dari kelas siswa di tahun ajaran ruang itu,** satu query
   join `anggota_kelas` dan `kelas` di `JagaController::buka`, sama dengan
   `KeadaanPeserta::daftar`. Bukan `paket_ujian.tingkat`, yang kosong untuk
   paket lama dan paket simulasi campur jenjang. Tiap ruang membawa kunci
   `tingkat` berupa larik, dan prop `jenjang` berisi pilihan urut tingkat.
2. **Ruang yang sudah dipegang (`milik_saya`) selalu tampil di bagian Ruang
   Anda,** di luar saringan jenjang. Pilihan jenjang hanya dari ruang lain,
   jadi jenjang yang ruangnya sudah dipegang semua tidak muncul. Sejak 2
   Desember 2026 lewat prop `milik`, tetap satu kartu per jam, lihat bagian
   satu ruang sekali di akhir berkas.
3. **Ruang tanpa siswa berkelas** (jadwal susulan yang belum diisi) hanya
   muncul lewat pilihan Ruang lain, bernilai `RUANG_LAIN` nol. Tanpa pilihan
   itu ruangnya tidak bisa diambil sama sekali.
4. **`sesi_id` dikosongkan lewat `watch` begitu ruangnya tidak tampil atau
   bukan kosong lagi,** supaya ruang jenjang lain tidak ikut terkirim tanpa
   terlihat. Penyaringan hanya di layar, `pilih` di server tetap menjaga
   ruang yang boleh diambil.
5. Pilihan jenjang yang hanya satu langsung terpilih. Ruang tidak pernah
   terpilih sendiri.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020 dengan empat ruang
uji sementara di SMK Contoh (X, XII, gabungan XI dan XII, dan ruang kosong)
yang sudah dihapus lagi beserta akun pengawasnya. Tesnya
`test_tiap_ruang_menyebut_jenjang_siswanya` di `JagaTest`.

## Perubahan 27 November 2026: daftar hadir lebih rapi

Pemilik produk mengirim tiga tangkapan kertas daftar hadir: kelas "X FARMASI
A" terlipat dua baris, ruang gabungan tercetak "Ruang : X FARMASI A", dan jam
"10:15 sampai 11:00". Dipilih dari pertanyaan: nama gabungan dipakai **di semua
tempat** (hanya di kertas tidak dipilih), bentuknya **X FARMASI A + X FARMASI
B** (X FARMASI A + B dan kata dan tidak dipilih), dan jam bergaris **di semua
layar jam ujian** (hanya kertas tidak dipilih). PRD 7.4 sudah diperbarui. Tidak
ada migrasi dan server tidak berubah kecuali tulisan jam.

**Kolom tanda tangan tidak pernah memakai lebarnya.** Tabel berlebar tetap
membaca lebar kolom dari baris pertama, dan judul Tanda tangan menggabung dua
kolom, jadi `width: 24mm` di `.ttd` tidak pernah berlaku. Nama dan dua kotak
tanda tangan berbagi rata sekitar 35 mm, nama sering terlipat, dan dengan kelas
XII FARMASI A yang ikut terlipat ruang 30 siswa sudah tumpah ke lembar kedua.
Hal yang gampang rusak di `daftar-hadir.blade.php`:

1. **Lebar kolom lewat `<colgroup>`.** Nomor 14, NISN 22, Kelas 28,
   tanda tangan 24 per kotak, Keterangan 22, Nama sisanya sekitar 56 mm.
   Jangan memasang lebar di `td` saja, karena tidak dibaca.
2. **Kelas sengaja tanpa `nowrap`.** Nama kelas yang lebih panjang dari
   XII FARMASI A terlipat di selnya sendiri, bukan menimpa kolom tanda tangan.
3. **Ruang di baris sendiri selebar lembar,** di bawah Hari, tanggal. Sesi di
   kanan Mata pelajaran, Pukul di kanan Hari, tanggal. Kolom kanan hanya 36 mm,
   dan nama gabungan terlipat di sana.
4. **Ditakar ulang lewat PDF Chrome tanpa layar** dengan Blade yang dirender
   langsung: 40 siswa bernama wajar (sebagian dua sampai empat kata panjang)
   selembar beserta tanda tangan pengawas, 41 siswa dua lembar. Dulu 30 siswa
   dengan kelas XII FARMASI A sudah dua lembar. Nama yang hampir semuanya lebih
   dari 35 huruf tetap dua lembar.
5. **Baris Kelas di bawah Ruang** sejak 28 November 2026, permintaan pemilik
   produk, karena nama ruang bisa Lab 1 atau ruang campur jenjang dan tidak
   lagi menunjukkan kelasnya. Isinya kunci `kelas` tiap lembar dari
   `SesiController::lembarRuang`, nama kelas peserta lembar itu yang berbeda,
   urut seperti tabel, digabung koma, tanpa query baru. Per lembar, jadi ruang
   gabungan dua mapel menulis kelas mapel lembar itu. Selebar lembar seperti
   Ruang supaya daftar panjang terlipat di tempatnya. Ditakar ulang: 40 siswa
   dua kelas tetap selembar, 41 dua lembar, jadi `RUANG_BARIS_MM` tidak
   berubah. Tesnya di `test_dua_kelas_satu_mapel_tetap_selembar`. Isinya
   tebal seperti Ruang sejak 1 Desember 2026, permintaan pemilik produk
   supaya pasangan ruang dan kelas terbaca sekilas. Labelnya tetap biasa.

**Kolom Username diganti NISN** di hari yang sama atas permintaan pemilik
produk, membatalkan pilihannya 30 September 2026. Username separuh kunci masuk
siswa, sedangkan kertas ini beredar di ruang untuk ditandatangani. Dibaca dari
`nomor_induk` lewat kunci `nisn` di `SesiController::lembarRuang`. Siswa tanpa
NISN selnya kosong. Papan pantau tetap tidak mengirim NISN, aturan audit 9
Oktober 2026, jadi pengawas mencocokkan kertas dan HP lewat nomor urut, bukan
NISN. Pengawas dari link tetap bisa mencetak ruangnya sendiri, jadi NISN siswa
ruang itu sampai ke HP-nya lewat kertas ini, dan itu diterima dengan sadar.

**Nama ruang gabungan disusun `susunRuang` di `resources/js/jadwal.js`.** Ruang
satu kelas bernama kelas pemiliknya seperti dulu. Ruang berisi lebih dari satu
kelas bernama gabungan dengan kelas pemilik ruang di depan, karena itu ruang
tempat duduknya. Lebih dari 50 huruf (batas `sesi_ujian.ruangan`) jadi
"XII FARMASI A + 3 kelas lain". Nama yang diganti operator tetap menang. Hal
yang gampang rusak:

1. **Objek ruang membawa `bawaan`,** dipakai placeholder kartu Nama ruang,
   supaya operator tahu nama apa yang dipakai kalau isiannya dikosongkan.
2. **Pilihan dropdown Ruang menulis nama ruang yang terisi,** jadi baris
   XII DKV 1 dan XII DKV 2 sama sama "XII DKV 1 + XII DKV 2", dan pilihan
   XII DKV 2 tetap ada untuk memisahkannya lagi.
3. **Kolom Ruang jadwal satu sesi 18rem,** supaya XII FARMASI A + XII FARMASI B
   sebaris di 1366. Jadwal bersesi tetap 12rem dan namanya terlipat di kotak
   pilihan, sama dengan di HP.
4. **Diterima dengan sadar:** paket berikutnya di jam yang sama yang hanya
   berisi siswa satu kelas, misalnya Agama Kristen yang siswanya hanya di
   XII FARMASI A, mendapat ruang "XII FARMASI A", bukan menumpang
   "XII FARMASI A + XII FARMASI B". Satu ruang fisik jadi punya dua token.
   Operator memilih nama gabungan dari daftar usulan di Ganti nama ruang.
5. Jadwal yang sudah tersimpan tidak diganti namanya.

**Jam bergaris di semua layar jam ujian:** kertas daftar hadir, daftar Jadwal
ujian, Jadwalkan ujian, jadwal ulangan harian, beranda Pengawasan, lembar jaga,
halaman link pengawas, papan pantau, halaman Simulasi (tetap bertitik,
08.00 - 09.00), dan pesan ruang yang jamnya bertumpuk di `JadwalSiswa`. Yang
bukan rentang tetap "sampai", misalnya "Waktu sampai 09:00" di
`BarisPeserta.vue`.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan paket 21
SMK Contoh tanpa menyimpan jadwal: XII DKV 2 dipindah ke ruang XII DKV 1, kedua
baris menulis nama gabungan, dan placeholder Nama ruang ikut. Tesnya di
`tests/js/jadwal.test.js`, `DaftarHadirTest`, dan `SesiUjianTest`.

## Perubahan 27 November 2026: Jadwal ujian per sesi

Pemilik produk mengirim tangkapan daftar Jadwal ujian dan bertanya cara
merapikannya, karena tiap hari ujian nanti berisi puluhan ruang. Dulu tiap
baris mengulang "Sesi 1 · 10:15 - 11:00", mapel, dan tombol Buka. Dipilih dari
pratinjau: **semua hari tetap berderet dan bisa dilipat** (satu hari lewat
tombol hari tidak dipilih), **ruang dikelompokkan per sesi jadi baris ringkas**
(ubin kecil tidak dipilih), dan tiga alat bantu yaitu kotak cari, penyaring
Belum ada pengawas, dan lipat sesi. PRD 7.4 sudah diperbarui. Tidak ada
migrasi.

Logikanya `susunJadwalHari` dan `jumlahTanpaPengawas` di
`resources/js/jadwal.js`, diuji `tests/js/jadwal.test.js`. Server hanya
menambah prop `hariIni`. Hal yang gampang rusak:

1. **Satu kelompok satu jam mulai sejak 29 November 2026,** lihat bagian
   Jadwal ujian memenuhi layar lebar di akhir berkas. Dulu satu jam dan satu
   susunan mapel, dan pemilik produk mengira jadwalnya ganda.
2. **Sejak 29 November 2026 satu kartu per hari dan semuanya mulai terlipat,**
   lihat bagian Jadwal ujian memenuhi layar lebar di akhir berkas. Sesi tidak
   dilipat sendiri lagi. Pilihan operator disimpan di `lipat` dan **dikosongkan setiap kotak
   cari atau penyaring berubah,** lalu selama menyaring semuanya terbuka, supaya
   ruang yang cocok tidak tersembunyi di hari yang pernah dilipat. Tidak diingat
   antarhalaman.
3. **Penyaring Belum ada pengawas tidak menghitung ruang yang sudah ditutup.**
   Angkanya dihitung dari seluruh daftar, bukan hasil cari.
4. **Seluruh baris ruang satu `<Link>`,** pola `Guru/Nilai.vue`, tanpa tombol
   Buka. Mulai `md` berkolom ruang, siswa, pengawas, keadaan lewat dua
   pembungkus `md:contents` dengan letak kolom tertulis, karena di HP dua baris:
   ruang dan keadaan, lalu siswa dan pengawas.
5. **Tombol Cetak di HP hanya ikon** dengan `aria-label` dan `title`, karena
   panah lipat membuat judul hari terlipat dua baris di 360 piksel. "Hari ini"
   duduk di baris jumlah ruang, bukan di samping judul, karena alasan yang sama.
6. **Kartu Link pengawas bersama di paling atas, selalu tampil,** di hari yang
   sama atas pertanyaan pemilik produk yang tidak menemukannya. Dulu hanya di
   Papan pantau ruang dan hanya pada hari yang ada ujiannya. Satu komponen
   `Komponen/LinkBersama.vue` untuk kedua halaman, prop halaman `linkBersama`
   dari `sekolah.kunci_pengawas`. Papan pantau ruang tetap hanya pada hari
   ujian. Buat dan Ganti link tetap lewat `POST /pengawas/link-bersama` di
   kelompok `/pengawas`, jadi tetap jalan walaupun langganan habis.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan lima ruang
uji sementara di SMK Contoh (kemarin satu ruang ditutup, hari ini dua sesi)
yang sudah dihapus lagi: hari lewat terlipat, sesi selesai terlipat, lipat dan
buka, cari ruang dan mapel, penyaring, baris membuka rincian ruang, dan tanpa
geser ke samping di HP.

## Perubahan 27 November 2026: satu kelas dibagi dua ruang

Tabel ujian sekolah pemilik produk memecah kelas besar ke dua ruang dengan dua
pengawas: Lay. Kes. A (1) di ruang X Lay. Kes A dan Lay. Kes. A (2) di ruang
X Lay. Kes B. Pengawas memang sudah per ruang, jadi yang kurang hanya layar
Jadwalkan ujian yang selalu menaruh satu kelas utuh di satu ruang. Pemilik
produk memilih tiga hal dari pertanyaan berbentuk kejadian: **absen 1 sampai
separuh di ruang pertama** dengan batas yang bisa diubah (dicentang satu per
satu tidak dipilih), **susunan ruang tetap hanya teringat selama halaman
terbuka** (teringat di laptop itu tidak dipilih), dan **satu tombol Bagi
kelas** di samping Ganti nama ruang (tombol di tiap baris tidak dipilih). Ini
mengubah keputusan kelas utuh 16 dan 21 November 2026 untuk kelas yang sengaja
dibagi operator. PRD 7.4 sudah diperbarui. Tidak ada migrasi.

**Server tidak berubah kecuali urutan absen.** `simpanJadwal` sejak awal
menerima daftar ruang berisi siswa tanpa peduli kelas, jadi siswa satu kelas
di dua ruang cukup dua butir. `jadwalkan` sekarang mengirim `jumlah` seisi
kelas dan `urut` tiap siswa.

Cara operator menyalin tabel sekolah: Bagi kelas lalu nyalakan X LAYKES A dan
X LAYKES B, baris X SPA memilih ruang X DKV, lalu Ganti nama ruang mengetik
nama ruang fisiknya. Besok langkah itu diulang, dan nama ruang kemarin muncul
sebagai usulan di isian nama.

Hal yang gampang rusak:

1. **`urut` dihitung sebelum disaring `SasaranMapel::berlaku`,** dari urutan
   `nomor_absen nulls last` lalu `nama`, sama dengan menu Siswa. Kalau
   dihitung sesudah disaring, siswa Kristen absen 25 di paket Agama Kristen
   jatuh ke ruang pertama, padahal teman sekelasnya yang ujian Agama Islam di
   jam yang sama duduk di ruang kedua. `nomor_absen` sudah tidak dikirim ke
   layar ini.
2. **Satu pintu `bagianKelas` dan `batasBagian` di `resources/js/jadwal.js`.**
   Bagian pertama berkunci nomor kelasnya dalam bentuk teks, `'12'`, jadi
   kelas yang tidak dibagi tetap seperti dulu, dan bagian kedua `'12:2'`.
   `rumah`, `namaRuang`, dan `sesiKelas` berkunci bagian, sedangkan centang di
   langkah Peserta tetap per kelas. `susunRuang`, `susunJadwal`, dan
   `bagiKelas` tidak diubah.
3. **Batas adalah absen terakhir di ruang pertama,** disimpan di `batas` per
   kelas. Isian kosong berarti separuh, yang di luar 1 sampai jumlah kelas
   dikurangi satu dirapikan saat isiannya ditinggalkan, dan kelas yang kurang
   dari dua siswa tidak bisa dibagi.
4. **Bagian kedua mulai di ruang baru bernama X LAYKES A (2)** dengan sesi
   bagian pertama. Mematikan sakelar mengembalikan bagian lain yang menumpang
   ruang itu ke ruangnya sendiri, lalu membuang kunci `'12:2'`.
5. **`pakaiSusunanLama` menggantikan isi `pilihPaket`.** Bagian yang dulu
   menumpang ruang bagian yang tidak ikut paket berikutnya tetap bersama
   teman seruangnya, dan nama ruangnya ikut. Dulu ia kembali ke ruangnya
   sendiri, jadi X SPA yang menumpang X DKV terpisah ke ruang X SPA dengan
   token dan pengawas sendiri di jam Agama Kristen atau DPK SPA yang tidak
   berisi siswa X DKV. `diingat` sekarang juga mengingat `batas`. Sejak 28
   November 2026 digantikan `susunanTerakhir`, dengan aturan teman seruang
   yang sama.
6. **Langkah Peserta menulis judul per bagian,** "Absen 1-6 · Lab 1", dan
   `urut` di depan nama, hanya untuk kelas yang dibagi. Titik sesinya pindah
   ke judul bagian.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan paket 20
SMK Contoh yang dikunci sementara: XII DKV 1 dibagi di absen 6, kedua ruangnya
dinamai Lab Uji 1 dan Lab Uji 2, Jadwalkan membuat tiga jadwal dengan siswa
yang benar, paket yang sama dipilih lagi masih terbagi dengan nama ruangnya,
isian batas membuang huruf dan merapikan 99 jadi 9, dan mematikan sakelar
mengembalikan kelasnya utuh. Jadwal ujinya sudah dihapus dan paket 20 kembali
draf. Pengganti pemilik ruang di butir 5 baru lewat tes. Tesnya di
`tests/js/jadwal.test.js` dan `SesiUjianTest`.

## Perubahan 27 November 2026: tampilan staf menu putih

Pemilik produk minta layar operator dan guru lebih rapi dan modern, lalu
memilih Pilihan 1 menu putih dari dua pratinjau yang ditempel ke halaman
sungguhan. Gambarnya di `05 - Kerja GIM\20_Rancangan_Exam_App\Pratinjau
tampilan 27 Nov`. Pilihan 2, judul putih di pita warna sekolah bermotif
bulatan, tidak dipilih. Superadmin ikut karena bilah sampingnya satu, dan guru
di HP ikut. Pustaka komponen baru (Reka UI, shadcn-vue) ditawarkan dan tidak
dipilih. DESIGN.md bagian 2 sudah diselaraskan. Tidak ada migrasi.

Membatalkan untuk layar staf: bilah merek-800 (30 September), judul rata kanan
(1 Oktober), kartu tanpa bayangan (3 Oktober), bingkai kartu 2 piksel (5
Oktober), tombol 8 piksel (9 Oktober), garis pemisah di butir menu, dan lencana 6
piksel. Isi halaman tetap di tengah. Layar siswa, pengawas dari link, layar
masuk, dan halaman cetak tidak berubah.

Isinya:

1. Bilah samping putih bergaris kanan `slate-200`. Butir aktif bertulisan dan
   berikon `merek-700` di atas pil `merek-50` yang tetap meluncur, butir lain
   `slate-700`, judul kelompok `slate-500`. Keluar putih bertulisan `red-700`.
2. Bilah atas staf tembus pandang tanpa garis lewat `kepala-staf`, judul
   `text-2xl` rata kiri sejajar dengan isi. Tetap menempel dan tetap 80
   piksel. Guru di HP tetap bergaris warna sekolah dengan bulatan huruf awal.
3. Isi halaman dan isi celah `kaki` tetap di tengah (`mx-auto`), dan baris
   judul staf ikut selebar `lebarIsi()` lalu di tengah, supaya judul segaris
   dengan tepi kiri isi. Sempat rata kiri mengikuti pratinjau, lalu
   dikembalikan di hari yang sama atas permintaan pemilik produk karena layar
   1920 menyisakan separuh kanan kosong. Jangan kembali rata kiri.
4. Kartu, daftar, dan tabel bergaris 1 piksel `slate-200`, bersudut 16
   piksel, dan berbayangan halus. Tombol dan kotak isian 10 piksel, dialog 16.
   Lencana bulat penuh. Latar halaman `#f6f7fb`.

Hal yang gampang rusak:

1. **Semua lewat kelas `staf`** di akar `Utama.vue` selama `adaMenu`. Aturan
   di `app.css` ditulis `.staf ...`, dan token `--radius-tombol`,
   `--radius-xl`, `--radius-2xl` ditimpa di dalamnya, jadi kelas rounded di
   halaman staf ikut tanpa disentuh. Jangan menulis tampilan staf ke token di
   `@theme`, nanti layar soal siswa ikut. Sejak 28 November 2026 kartu dan
   token pindah ke kelas `rapi`, lihat bagian layar siswa di luar soal di
   akhir berkas.
2. **`.tenang` mengembalikan token lama** di layar HP `PratinjauSiswa.vue`
   sejak 28 November 2026, dulu `.tiruan`. Tiruan layar masuk ikut gaya baru
   karena `Masuk.vue` juga.
3. **Warna bilah atas staf ditulis tetap** `rgb(246 247 251 / 0.9)` dengan
   `backdrop-filter` di `.kepala-staf`, bukan `bg-latar/90`, karena kelas
   tembus Tailwind memakai `color-mix` yang belum dikenal Chrome lama.
4. **Kelas bilah atas di `Utama.vue` bercabang `adaMenu`**, bukan ditimpa dari
   `app.css`, karena kelas utilitas `bg-white` dan `border-b` menang atas
   aturan komponen apapun.
5. **`WarnaSekolahTest` menjaga `merek-700` di atas `merek-50`,** tulisan
   butir aktif bilah putih, untuk kelima palet. Pemeriksaan putih tembus di
   atas merek-800 sudah dibuang bersama `.bilah-warna`.
6. Kartu yang ditulis langsung dengan `rounded-2xl border-2`, misalnya kartu
   siswa papan pantau, ikut bersudut 16 piksel tetapi tetap bergaris 2 piksel
   tanpa bayangan.

Diperiksa lewat browse di porta 8020: operator SMK Contoh di 1366 (Paket
ujian, Beranda, Siswa) sama dengan pratinjau 1b, 2b, 3b, operator di 360
dengan laci menu terbuka tanpa geser ke samping, guru di HP sama dengan
pratinjau HP, pratinjau HP siswa di tulis soal tetap bersudut 8 piksel, dan
beranda siswa tanpa kelas `staf` dengan kartu tetap 8 piksel.

## Perubahan 27 November 2026: Form Request dan atribut model

Pemilik produk minta seluruh kode mengikuti aturan Laravel terbaru. Laravel
naik ke 13.44 dan pustaka lain ke versi terakhir dalam batas `composer.json`
dan `package.json`, gaya kode dirapikan Pint preset bawaan, 22 model memakai
atribut Laravel 13, dan **semua pemeriksaan isian controller pindah ke Form
Request**. Pemilik produk sudah diberi tahu bahwa Form Request menambah banyak
berkas dan bertentangan dengan aturan gaya "hindari lapisan tanpa masalah
nyata", dan tetap memilihnya. Pustaka komponen tampilan baru tidak dipilih.
Perilaku aplikasi tidak berubah. Tidak ada migrasi.

**Atribut model.** `#[Table('nama')]`, `#[Fillable([...])]`, dan
`#[Hidden([...])]`, dengan `timestamps: false` di `#[Table]` untuk
`PilihanSoal`. Konstanta `CREATED_AT` dan `UPDATED_AT`, `BukuNilai::$attributes`,
dan method `casts()` tetap, karena Laravel tidak punya atributnya. Model baru
ikut gaya ini.

**Scope lokal dan perintah artisan ikut di hari yang sama,** sesudah pemilik
produk bertanya apakah sisi siswa sudah ikut. Tiga scope (`bukanUlangan` di
`PaketUjian` dan `SesiUjian`, `sungguhan` di `Sekolah`) memakai `#[Scope]`, dan
dua belas perintah `ujian:*` memakai `#[Signature]` dan `#[Description]` dengan
teks yang sama persis. Yang baru ikut gaya ini. **Method `#[Scope]` wajib
`protected`.** `Sekolah::sungguhan()` dan `SesiUjian::bukanUlangan()` dipanggil
statis, dan pemanggilan itu hanya sampai ke `Model::__callStatic` kalau
methodnya tidak terjangkau dari luar. Kalau `public`, PHP 8 melempar galat
pemanggilan statis.

**Form Request** di `app/Http/Requests`, induknya `App\Http\Requests\Isian`.
Hal yang gampang rusak:

1. **Urutan penjaga wajib sama dengan dulu.** Laravel menjalankan
   `authorize()` sebelum `rules()`, jadi penjaga sekolah dan wewenang yang dulu
   di baris pertama controller pindah ke `authorize()` dalam urutan yang sama.
   Orang dari sekolah lain tetap ditolak 403 atau 404 sebelum isiannya dibaca,
   dan `IsolasiSekolahTest` menjaganya. Penjaga yang `abort(404)` dipanggil apa
   adanya, jangan diganti `return false` yang jadi 403.
2. **Penjaga yang membalas pesan kuning dilempar lewat `$this->hentikan()`,**
   yang membungkus `HttpResponseException`. Misalnya paket yang sudah dikunci
   atau tahun ajaran yang belum ada.
3. **Penjaga dipakai bersama, tidak disalin.** `Controller::pastikanMilikSekolah`
   dan penjaga privat controller yang dibutuhkan Form Request jadi
   `public static`, misalnya `SesiUjianController::pastikanBoleh`,
   `BukuNilaiController::pastikanPemegang`, `HasilController::tolakKalauTersegel`,
   `RaporController::pastikanWali`, dan `JagaController::akunPerangkat`. Trait
   `Guru\MemilikiPaket` dipasang langsung di Form Request guru, karena `Isian`
   punya `pastikanMilikSekolah` sendiri.
4. **Data yang dibaca penjaga disimpan di properti Form Request,** misalnya
   `$request->tahun`, `$request->latihan`, atau `$request->bobot`, supaya
   controller tidak membaca ulang.
5. **Pemeriksaan yang butuh isian yang sudah lolos tetap di controller,**
   misalnya ruang bentrok di `SesiUjianController::periksaRuang`, jumlah bobot
   100 buku nilai, dan kelas satu jenjang `periksaKelas`. Penjaga balapan yang
   dibaca ulang di dalam transaksi, misalnya `bukaKembali`, juga tetap.
6. **Satu Form Request bisa dipakai dua alamat,** misalnya `KelasRequest` untuk
   tambah dan ubah. Model pengecualian unik dibaca lewat `$this->route(...)`,
   dan penjaga milik sekolah hanya jalan kalau modelnya ada.
7. **`SoalDalamPaket::periksa`, `ValidasiSoalImpor`, dan mesin ujian siswa tidak
   ikut pindah.** Yang pertama dua dipanggil dari dalam alur simpan soal, dan
   alamat ujian siswa tetap satu middleware `peserta` sesuai aturan 3. Form
   Request yang menolak membalas 422 berisi `errors` tanpa `kode`, dan
   `ujian/kirim.js` membacanya sebagai jaringan putus, jadi HP mengirim ulang
   selamanya dan jawabannya tertahan di Sedang dikirim. Isian mesin ujian
   dibersihkan `PenerimaJawaban` dengan cara dipotong, bukan ditolak. Jangan
   menambahkan Form Request ke `Api\UjianController`. Halaman siswa lainnya
   hanya GET tanpa isian.
8. Controller baru tidak memanggil `$request->validate()` lagi. Tulis Form
   Request turunan `Isian`.

Tesnya tetap tes fitur yang sudah ada, ditambah `IsolasiSekolahTest` dan
`PesanSalahTest` yang dijalankan tiap kelompok dipindah.

## Perubahan 27 November 2026: mode gelap staf

Pemilik produk minta mode gelap yang tidak terlalu gelap. Dipilih dari
pertanyaan: **staf saja** (operator, guru, superadmin), **tombol dengan bawaan
terang**, dan **abu netral** (latar `#232427`, kartu `#2E2F33`, tulisan
`#E6E6E8`). Mengikuti setelan HP dan warna abu kebiruan ditawarkan dan tidak
dipilih. Layar siswa, pengawas dari link, layar masuk, dan halaman cetak
tetap terang. Tidak ada migrasi.

Tombolnya ikon bulan atau matahari di ujung kanan bilah atas staf
(`Utama.vue`), bukan di bilah samping, karena menu operator sudah pas di
tinggi 720 dan guru di HP tidak punya bilah samping.

Hal yang gampang rusak:

1. **Halaman tidak memakai `dark:`.** Blok `[data-tema='gelap']` di `app.css`
   menimpa variabel warna Tailwind: white jadi warna kartu, slate dibalik ke
   abu netral, tingkat 50 sampai 200 tiap keluarga jadi latar tipis gelap, dan
   600 sampai 900 jadi terang karena hampir selalu dipakai sebagai tulisan.
   Tingkat 300 sampai 500 dan merek 600 serta 700 tetap.
2. **Satu variabel dipakai dua tugas, jadi ada daftar pengecualian** sesudah
   blok palet: tulisan putih (`text-white`, `tombol-utama`), tulisan merek
   600 dan 700 yang jadi `--merek-terang`, dan latar padat yang kembali ke
   warna aslinya (`bg-emerald-600`, `bg-emerald-800`, `bg-red-700`). Kelas
   latar padat baru dari tingkat 600 ke atas wajib ditambahkan ke sana.
3. **Lapisan gelap di belakang popup dan laci memakai `bg-black`,** bukan
   `bg-slate-900` yang di tema gelap jadi terang.
4. **Pilihannya di kuki `tema`, bukan localStorage,** supaya `app.blade.php`
   menulis `data-tema` di halaman pertama tanpa kedip putih. Kukinya
   dikecualikan dari enkripsi di `bootstrap/app.php` karena ditulis
   `resources/js/tema.js`. `ikutiTema` di `app.js` membuangnya begitu peran
   bukan staf, jadi keluar akun kembali terang.
5. **`.tiruan` mengembalikan warna terang** untuk pratinjau HP siswa dan layar
   masuk, karena keduanya meniru layar yang tetap terang. Palet sekolahnya
   lewat `data-warna` di elemen tiruan itu sendiri. Warna keluarga baru yang
   dipakai di dalam tiruan wajib ikut direset.
6. **Palet sekolah gelap ditulis hex per warna,** bukan `color-mix`, karena
   Chrome lama di HP guru. `WarnaSekolahTest` menjaga kontras kelima palet di
   tema gelap.
7. **Warna di `app.css` wajib lewat variabel, bukan ditulis langsung.** Isi
   dropdown sempat tetap putih karena `::picker(select)` berlatar `#fff`,
   dilaporkan pemilik produk di hari yang sama. Penyisiran berikutnya
   menemukan tiga lagi:
   - `hover:bg-merek-800` tombol utama, sekarang `merek-600` di tema gelap
   - panah dropdown `--panah-pilihan`, ditulis ulang lebih terang
   - lapisan Mohon tunggu, sekarang `bg-black/15`

   Pratinjau tanda tangan kepala sekolah dan ubin logo memakai `.tiruan`,
   karena meniru kertas cetak yang selalu putih. Yang sengaja tetap `#fff`
   hanya bulatan sakelar.

Diperiksa lewat browse di porta 8020: operator di 1366 (Beranda, Paket ujian,
formulir kelas), guru di 1366 dengan pratinjau HP siswa yang tetap terang, dan
guru di HP 360 tanpa geser ke samping. Layar masuk dan beranda siswa tetap
terang walau kuki gelap masih ada. Tesnya di `tests/js/tema.test.js`,
`TemaGelapTest`, dan `WarnaSekolahTest`.

## Perubahan 27 November 2026: batalkan satu ujian sekaligus

Pemilik produk minta operator tetap bisa membatalkan ujian yang terlanjur
dijadwalkan. Dulu hanya Hapus jadwal per ruang di rinci jadwal, jadi ujian di
19 ruang dihapus 19 kali, dan ruang yang juga berisi mapel lain ikut kehilangan
siswanya. Dipilih: **satu tombol per mapel pada satu jam** (per sesi apapun
mapelnya dan cukup yang sudah ada tidak dipilih). PRD 7.4 sudah diperbarui.
Tidak ada migrasi.

Tombol Batalkan di judul tiap kelompok sesi `Operator/SesiUjian.vue`, alamatnya
`POST /operator/sesi/batalkan` (`SesiUjianController::batalkan`,
`BatalkanUjianRequest`) dengan `paket_id` dan `jadwal_mulai`. Hal yang gampang
rusak:

1. **Satuannya paket pada satu jam mulai,** di semua ruang tahun ajaran aktif
   yang berisi siswa paket itu. Paket yang dibagi ke beberapa sesi dibatalkan
   per jam. Yang dihapus hanya baris peserta paket itu, ruang yang jadi kosong
   dihapus, dan ruang lain ditulis ulang namanya lewat `namaSesi`.
2. **Semua atau tidak sama sekali.** Ruang dikunci `lockForUpdate`, lalu ruang
   `berjalan` atau siswa paket itu yang bukan `belum_masuk` menolak seluruhnya
   dengan `pesan` yang menyebut ruangnya. Aturannya sama dengan
   `alasanTidakBisaDihapus`.
3. **Jumlah di kartu tanya dari seluruh daftar,** lewat `ujianDiSesi` di
   `resources/js/jadwal.js`, bukan hanya ruang yang lolos kotak cari, karena
   server membatalkan semua ruangnya. Kelompok berisi lebih dari satu paket
   membuka kartu pilihan paket dulu. Tiap baris `index` sekarang membawa
   `mulai` dan `paket` (id, nama, jumlah siswa), satu query `groupBy`.
4. **Sesi yang semua ruangnya ditutup tidak ditawari tombol.** Hapus jadwal per
   ruang di rinci jadwal tetap ada.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan dua ruang uji
paket 21 SMK Contoh yang sudah dihapus lagi: kartu tanya menyebut 4 siswa dari
2 ruang, lalu kedua ruang hilang. Kartu pilihan paket dan penolakan baru lewat
tes. Tesnya di `SesiUjianTest` dan `tests/js/jadwal.test.js`.

## Perubahan 27 November 2026: audit keenam

Pemilik produk minta bug, keamanan, keandalan, dan kecepatan query diperiksa
lagi. Yang dibaca seluruh perubahan sesudah audit 25 November, 20 commit di 26
dan 27 November. Urutan penjaga di semua Form Request sama dengan kode lama,
`#[Hidden]` di `Pengguna` terbaca saat berjalan (dicoba lewat php CLI), kuki
`tema` hanya menerima `gelap`, dan batalkan ujian terkunci serta terbatas
sekolah. `npm audit` dan `composer audit --locked` bersih. Tiap perbaikan
dimulai dari tes yang merah di kode lama. Tidak ada migrasi.

**1. Pengawas satu sekolah berbagi 10 kiriman semenit.** Kirim nama di link
ruang, pilih ruang, dan lepas ruang di link bersama memakai `throttle:10,1`
tanpa awalan, yaitu satu hitungan per IP untuk tamu. Saat briefing pagi di
wifi sekolah, pengawas ke 11 dalam semenit mendapat Terlalu sering. Sekarang
kiriman `throttle:60,1,isi-link-pengawas` dan membuka
`throttle:120,1,link-pengawas`. Menebak 887 juta kunci tetap mustahil.

**2. Kiriman jawaban siswa lebih ringan,** keputusan pemilik produk yang
membatalkan penundaan 25 November. Hal yang gampang rusak:

1. **`mulai` dan `sinkron` memakai `App\Http\Middleware\BatasKiriman`**, alias
   `batas`. Satu pernyataan `insert ... on conflict do update ... returning`
   ke tabel cache dengan kunci `laju:{nama}:{akun}` dan jendela 60 detik,
   menggantikan throttle bawaan yang di cache database memakai enam query.
   Lewat batas dilempar `ThrottleRequestsException`, jadi tetap 429 dan HP
   tetap membacanya `terlalu_sering`. Jangan kembali ke throttle bawaan di dua
   alamat ini, dan jangan pindah ke cache berkas.
2. **`batas` wajib di depan `peserta`** di kedua alamat. Pengukuran
   menunjukkan throttle bawaan selama ini berjalan di luar transaksi peserta
   karena daftar prioritas middleware Laravel, jadi kiriman yang ditolak
   middleware peserta, misalnya tebakan token, ikut terhitung. `batas` tidak
   ada di daftar itu, jadi urutan yang ditulis yang berlaku.
3. **`PesertaUjian::idSoalDikerjakan()`** membaca `soal_terpilih` tanpa query,
   karena undian selalu ditulis saat mulai dari soal paket yang sesudahnya
   tidak bisa diubah. Dipakai `PenerimaJawaban`. Jalan ke soal milik siswa
   tetap lewat model.
4. Diukur di tes, yang memakai sesi array dan `actingAs`, jadi di server
   ditambah empat query sesi, akun, dan sekolah: kabar diam 9 jadi 4 query,
   kiriman tiga jawaban 13 jadi 6. Dijaga
   `test_kiriman_dari_hp_memakai_sedikit_query`.

**3. PhpSpreadsheet 5.12 menggambar WMF dan EMF.** Pembaruan pustaka pagi itu
membawa `phpoffice/wmf` 0.2.1, dan `Drawing::setSizesAndType` menggambar tiap
gambar WMF atau EMF lewat GD saat template soal dibuka, sebelum
`GambarSoal::simpanIsi` memeriksa sisinya, padahal gambar itu tetap ditolak
sebagai tidak terbaca. Hal yang gampang rusak:

1. **`BacaTemplateSoal::adaGambarMetafile` jalan sebelum berkasnya dibuka,**
   membaca 88 byte awal tiap isi zip lewat `Metafile::detect`, pemeriksaan
   kepala milik pustaka itu sendiri. Hasilnya kunci `metafile`, yang ditulis
   `ImporSoalController::baca` sebagai "Berkas X berisi gambar yang tidak bisa
   dibaca. Simpan gambarnya sebagai JPG atau PNG, tempel lagi, lalu unggah."
2. **Folder `docProps` dilewati,** karena gambar pratinjau Excel di sana tidak
   pernah dibaca.
3. Guru tidak bisa membuang satu soal bergambar EMF lalu menyimpan sisanya.
   Diterima, karena gambar yang diam diam hilang lebih buruk.
4. Impor siswa, guru, dan mapel tidak ikut karena `setReadDataOnly(true)` tidak
   membaca gambar. Kalau PhpSpreadsheet diperbarui lagi, periksa apakah ada
   format gambar lain yang digambar saat dibuka.

**4. Menu dan pengumuman tidak dihitung untuk balasan JSON.** `tautan` dan
`pengumuman` di `HandleInertiaRequests::share` dibungkus `fn () =>`, karena
tanya papan pantau guru tiap 5 detik dan cek pembaruan tiap menit dulu ikut
mencari tugas mengawas dan membaca pengaturan. `mengawasHariIni` memakai
`whereBetween`, bukan `whereDate`, supaya indeks `jadwal_mulai` terpakai.

**5. PANDUAN dan uji beban.** PANDUAN dulu menyarankan `SESSION_DRIVER` dan
`CACHE_STORE` jadi `file` kalau database jadi leher botol, padahal sesi berkas
membuat menyalakan kode dari HP superadmin tidak lagi mengeluarkan perangkat
lain, dan cache berkas tidak atomik. Sarannya diganti larangan, dan
`deploy/pasang.sh` menolak memasang dengan setelan itu. `tests/beban/ujian.js`
dulu mengirim tiap 20 detik, irama HP sebelum 18 November, jadi bebannya 2
sampai 4 kali terlalu ringan. Sekarang `JEDA` bawaan 5 detik, dan `JEDA=10`
meniru ujian biasa. Uji beban dengan irama baru belum dijalankan.

Dicatat dan tidak diubah: `Rule::exists` per siswa di Jadwalkan ujian, Tambah
peserta, dan Pindah kelas menjalankan satu query per siswa, sekitar 200 untuk
satu jenjang, kira kira 50 sampai 100 ms di layar operator.

Belum dilihat lewat browser, karena tidak ada yang berubah di layar selain
kalimat penolakan unggah. Tesnya di `SinkronUjianTest`, `PengawasTest`,
`JagaTest`, `LinkPengawasTest`, dan `ImporSoalTest`.

## Perubahan 27 November 2026: mode pengawas dari operator

Pemilik produk minta mode pengawas bisa dimatikan operator. Dipilih dari dua
putaran pertanyaan berbentuk kejadian: tanpa pengawas tetapi tetap token
(tanpa token sama sekali, dan pengawas tetap dengan kunci mati, tidak
dipilih), satu sakelar untuk seluruh sekolah (per jadwal tidak dipilih), siswa
yang keluar halaman tetap terkunci lalu dibuka operator (hanya tercatat tidak
dipilih), siswa yang mulai telat tetap waktu penuh (ikut jam ruang tidak
dipilih), Semua siswa hari ini tetap tanpa bunyi (berbunyi tidak dipilih), dan
tombol Salin semua token untuk grup WA guru (dibacakan sendiri dan guru
melihat token di aplikasi tidak dipilih). PRD 3, 7.1, 7.4, 11.2, 11.4, dan 12
sudah diperbarui dan ada bagian baru 7.14. Migrasinya
`2026_11_27_000100_tambah_pakai_pengawas_ke_sekolah`.

Sakelarnya Ujian dijaga pengawas di Pengaturan (`Komponen/AturPengawas.vue`),
disimpan lewat `PUT /pengawas/mode` (`Pengawas\ModeController`,
`ModePengawasRequest`). Ulangan harian tidak ikut, karena dijaga gurunya
sendiri. Hal yang gampang rusak:

1. **Kolom `sekolah.pakai_pengawas`, dibaca lewat `Sekolah::pakaiPengawas()`**
   yang membandingkan `!== false`. `Sekolah::$attributes` wajib membawa
   bawaan true, pelajaran `BukuNilai::$attributes`, kalau tidak sekolah yang
   baru dibuat terbaca tanpa pengawas. Jangan membaca kolomnya langsung.
2. **Alamat sakelar di kelompok `/pengawas`, bukan `/operator`,** supaya tetap
   bisa diganti di pagi ujian saat langganan habis, sama dengan Buat link.
   Sekolahnya dari akun operator, tidak pernah dari kiriman.
3. **Satu penjaga `WewenangPengawas::bolehMemantau`:** sesudah operator,
   sekolah tanpa pengawas menolak semua orang lain kecuali di ruang ulangan
   (`adalahUlangan`, satu query yang hanya jalan saat mode mati). Papan
   pantau, ketujuh alamat API pengawas, cetak daftar hadir, dan
   `NotifikasiPengawas::kirimKeluar` lewat sana. Sekolahnya dibaca dari
   `$orang->sekolah` yang sudah dimuat `AkunMasihAktif`, jadi papan pantau
   sekolah yang memakai pengawas tidak bertambah query. Sudah dibuktikan merah
   dengan mematikan penjaganya sebentar: empat tes, termasuk notifikasi yang
   tetap terkirim.
4. **Satu pintu ruang terbuka sendiri, `BukaRuang::bukaSendiri`:** terjadwal
   tanpa token, `jadwal_mulai` paling lambat `MENIT_SEBELUM_MULAI` menit lagi,
   `jadwal_selesai` belum lewat, sekolahnya aktif dan tanpa pengawas, punya
   peserta, dan `bukanUlangan()`. Tiap ruang lewat `BukaRuang::buka` tanpa
   daftar hadir, yang mengunci barisnya, jadi pemanggil yang bersamaan tidak
   menerbitkan dua token. Langganan habis sengaja tidak menahan.
5. **Dipanggil empat tempat:** perintah `ujian:buka-ruang-sendiri` tiap menit,
   beranda Pengawasan operator sebelum daftarnya dibaca, papan pantau
   operator, dan tanya `pantau`. Tiga yang terakhir jaring kalau penjadwal
   mati. GET yang membuka ruang itu disengaja, karena yang dibuka hanya ruang
   sekolah operator itu yang waktunya sudah tiba, dan membukanya dua kali
   tidak mengubah apa pun.
6. **`pantau` memeriksa `status` dan `pakaiPengawas()` lebih dulu,** supaya
   papan pengawas yang menyegar tiap 5 detik tidak bertambah query.
7. **Link per ruang dan link bersama menulis keadaan `tanpa_pengawas`** di
   `LinkController::halangan` dan `JagaController::buka`. Klaim dan pilih
   ruang tidak membuat akun, `PilihRuangRequest` mengalihkan ke halaman link
   itu, dan Buat link serta link bersama membalas `pesan` tanpa membuat kunci.
   Data link dan `pengawas_id` tidak dihapus, jadi menyalakan lagi
   mengembalikan semuanya.
8. **Beranda Pengawasan selain operator saat mode mati hanya ruang ulangan,**
   dan `HandleInertiaRequests::mengawasHariIni` ikut, supaya butir Pengawasan
   guru tidak menuju papan pantau yang menolak.
9. **Kunci `terbuka_sendiri` di beranda Pengawasan dihitung server** sesudah
   `bukaSendiri` dipanggil: masih terjadwal, bernomor sesi (bukan ulangan),
   punya peserta, dan jam selesainya belum lewat. Hanya itu yang menulis
   "Terbuka sendiri pukul 07:20". Ruang lain tetap punya Buka sesi.
10. **Papan pantau: `perluDaftarHadir` ikut `pakaiPengawas`,** dan `langkahKe`
    membaca `status === 'terjadwal'`, bukan `perluDaftarHadir`, kalau tidak
    ruang tanpa pengawas yang belum dibuka terbaca semua langkahnya selesai.
    Token muncul sendiri lewat penanda, yang sudah membawa status dan token.
11. **Salin semua token lewat `teksToken` di `resources/js/token.js`**, hanya
    ruang berjalan yang belum waktu habis dan bernomor sesi, per sesi lalu
    urut nama ruang dengan angka dibaca sebagai angka. Cara menyalin beserta
    cadangan textarea untuk http pindah dari `Operator/Simulasi.vue` ke
    `resources/js/salin.js`. Tombolnya baru muncul begitu ada token.
12. **Daftar hadir kertas: `lembarRuang` menerima `$tanpaPengawas`,** jadi
    `$dibuka` false dan kolom kehadirannya kosong. Cetak satu ruang ikut
    memeriksa `adalahUlangan`, cetak per hari dan per ruang sudah
    `bukanUlangan()`.
13. **Kalimat layar siswa tanpa pengawas di `resources/js/ujian/pesan.js`:**
    `PESAN_KODE_TANPA_PENGAWAS`, `terjemahkan(kode, pakaiPengawas)`,
    `langkahTerkunci`, `pesanPerluToken`, `pesanSandiBerubah`,
    `pesanTertinggal`, `pesanTertinggalDiBeranda`, dan `mintaTolong`. Bawaan
    semuanya kalimat lama, jadi sekolah yang memakai pengawas tidak berubah
    satu huruf. `pesan.test.js` menjaga versi tanpa pengawas tidak pernah
    menyebut pengawas. Kalimat siswa baru yang menyebut pengawas wajib punya
    versi tanpa pengawas.
14. **Penanda siswa dari server:** tiap ujian di beranda membawa
    `pakai_pengawas` (ulangan harian selalu true) dan `buka_pada`, dan halaman
    ujian membaca kepesertaan yang paling akhir dimulai, satu query yang hanya
    jalan saat mode mati.
15. **Simulasi menyalin mode sekolah asli** di `SimulasiSekolah::ulangi`, yang
    juga dipanggil saat dibuat, dan bagian Link pengawas di
    `Operator/Simulasi.vue` diganti satu baris.
16. **Alur kerja beranda operator** langkah Hari ujian menulis "Bagikan token
    dan pantau siswa." lewat parameter kedua `BerandaOperator::untuk`.
17. **Tes yang mengganti mode wajib membuang relasi `sekolah` akun tes,** lewat
    `matikan()` di `TanpaPengawasTest`, karena akun tes dipakai ulang
    antarpermintaan bersama relasi yang sudah termuat. Di server tiap
    permintaan membaca ulang.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan dua ruang
uji sementara di SMK Contoh yang sudah dihapus lagi beserta siswanya: sakelar
dimatikan dan dinyalakan lewat kartu tanya, beranda menulis Terbuka sendiri
tanpa Buka sesi, perintah penjadwal tidak membuka 11 menit sebelum mulai lalu
membuka 9 menit sebelumnya tanpa mengganti token, Salin semua token di 360
piksel (clipboard ditiru), siswa masuk dengan token tanpa dicentang, pindah
aplikasi mengunci dengan kalimat guru dan operator, Izinkan lanjut dari Semua
siswa hari ini membuka kuncinya di server, papan pantau menulis langkah
Terbuka sendiri, dan kedua link menulis tanpa pengawas. Menyala lagi
mengembalikan link bersama, Buka sesi, dan Daftar hadir. Soal muncul lagi
sendiri di HP siswa sesudah dibuka operator tidak dilihat bersamaan, karena
browse hanya satu sesi. Belum dicoba di HP sungguhan.

Tesnya di `tests/Feature/Pengawas/TanpaPengawasTest.php`, `SimulasiTest`,
`tests/js/pesan.test.js`, dan `tests/js/token.test.js`.

## Perubahan 27 November 2026: Jadwalkan ujian satu jenjang sekali tampil

Pemilik produk mengirim tangkapan langkah 1 Ujian di Jadwalkan ujian yang
berderet panjang ke bawah: belasan mapel kali tiga jenjang, tiap kartu tiga
baris yang menulis hal sama dua kali ("Ujian Akhir Semester - Bahasa Indonesia -
Kelas X" lalu "Bahasa Indonesia · Ujian Akhir Semester · Kelas X"). Dipilih dari
pratinjau: **satu jenjang sekali tampil** lewat tombol X, XI, XII (ubin per
jenjang dan tabel mapel kali jenjang tidak dipilih), dan **paket yang siswanya
sudah dijadwalkan semua bertanda Terjadwal lalu turun ke bawah** (tanda saja dan
tanpa tanda tidak dipilih). Tidak ada migrasi.

Logikanya `kelompokPaket` di `resources/js/jadwal.js`, diuji
`tests/js/jadwal.test.js`. Server hanya menambah `tingkat_angka` di tiap paket
`jadwalkan`. Hal yang gampang rusak:

1. **Jenjang diurutkan lewat `tingkat_angka`,** bukan tulisan romawi. Paket
   tanpa jenjang (paket lama, simulasi campur jenjang) di tombol Lainnya paling
   akhir, supaya tetap bisa dipilih.
2. **Terjadwal dihitung dari `sudah_dijadwalkan` yang sudah ada,** yaitu siswa
   paket itu yang sudah punya kepesertaan untuk mapel dan jenis ujian sama.
   Penuh berarti semua siswanya. Sebagian tertulis "72 dari 144 terjadwal" dan
   tetap di atas. Paket terjadwal tetap bisa dipilih untuk susulan.
3. **Judul baris nama mapel, atau nama paket kalau mapel itu ada dua di
   jenjangnya,** misalnya UTS dan UAS Matematika yang sama sama terkunci.
   Sesudah memilih, baris yang terlipat selalu nama paket lengkap, karena tombol
   jenjangnya ikut tersembunyi.
4. **Tombol jenjang mulanya jenjang pertama yang masih punya paket belum
   terjadwal,** lalu tetap di jenjang yang sama sesudah Jadwalkan karena
   komponennya tidak dipasang ulang. `pilihPaket` memindah tab ke jenjang paket
   terpilih, jadi Ganti membuka tab yang benar.
5. **Kotak cari menyaring di dalam jenjang aktif saja,** dan duduk di baris
   sendiri di bawah tombol. Sebaris di laptop membuat empat tombol terlipat dua
   baris.
6. **Tombol jenjang flex `grow basis-0`, bukan grid sama lebar,** karena
   Lainnya tidak muat seperempat baris di 320 piksel. Di HP keterangan baris
   selalu di bawah judul (`basis-full sm:basis-auto`) supaya semua baris
   seragam.

Diperiksa lewat browse di 320, 360, dan 1366 piksel di porta 8020 sebagai
operator SMK Contoh dengan lima salinan paket 21 di kelas X, XI, dan tanpa
jenjang: tab berganti, cari di dalam tab, memilih lalu Ganti membuka tab
jenjangnya, dan sesudah Jadwalkan Matematika X turun bertanda Terjadwal di tab
yang sama. Tanpa geser ke samping di HP. Data ujinya sudah dihapus. Tesnya di
`tests/js/jadwal.test.js`.

**Sehari kemudian tiap jenjang dipilah lagi jadi Umum, Jurusan, Agama,**
karena satu jenjang SMK masih sekitar 17 baris dan halaman tetap memanjang.
Pemilik produk memilih baris tombol kedua ini. Ubin berjajar, DPK satu ubin
bertombol jurusan, kotak pilihan, kotak bergulir sendiri, dan tabel rapat
ditawarkan dan tidak dipilih. Hal yang gampang rusak:

1. **Kategori dari mapel paket:** `agama` terisi berarti Agama, `jurusan`
   terisi berarti Jurusan, selain itu Umum, lewat `kategoriPaket` di
   `jadwal.js`. `jadwalkan` mengirim `jurusan` dan `agama` dari mapel yang
   sudah dimuat. Tiap jenjang membawa `kategori` yang hanya berisi kategori
   tidak kosong, dan `paket` rata tetap ada.
2. **Judul mapel kembar jadi `mapel · jurusan`** (Dasar Program Keahlian ·
   DKV), dan baru jatuh ke nama paket kalau gabungan itu pun kembar, misalnya
   UTS dan UAS yang sama sama terkunci.
3. **Selama kotak cari terisi, tombol kategori hilang dan hasilnya dari
   seluruh jenjang,** supaya mapel yang dicari tidak tersembunyi di kategori
   lain. Cari membaca nama paket dan judul.
4. **Ganti jenjang kembali ke kategori pertama yang masih punya paket belum
   terjadwal** (`pilihJenjang`), dan `pilihPaket` menyetel kategori paket
   terpilih, jadi Ganti dan sesudah Jadwalkan tetap di tab yang sama.
5. Tombol kategori hanya tampil kalau kategorinya lebih dari satu, jadi sekolah
   tanpa mapel jurusan dan agama tidak berubah.

## Perubahan 28 November 2026: simulasi lebih lengkap

Pemilik produk minta Simulasi disesuaikan dengan keadaan sekarang dan menunya
lebih lengkap. Dipilih dari pertanyaan: **ikut fitur terbaru saja** (ikut
jadwal ujian asli dan ikut ketentuan soal tidak dipilih), siswa tetap
mengerjakan **sembilan soal pendek**, tiga menu baru **Pantau gladi, Laporan
gladi, Akun latihan tiap guru** (panduan per peran tidak dipilih), **lembar
jawaban dibagi per wali kelas**, **empat tab** (membatalkan satu halaman
bergulir 22 November), dan **hitungan terputus** sebagai kolom baru. PRD 7.13
dan 8 sudah diperbarui. Migrasinya
`2026_11_28_000100_tambah_jumlah_terputus_ke_peserta_ujian`.

Pertanyaan pemegang paket pertama kali tidak dipahami ("maksudnya gimana
nih?"). Yang berhasil: tumpukan lembar jawaban gladi yang hanya boleh dikoreksi
pemiliknya, dan Bu Rina yang masuk dengan akunnya sendiri lalu menu Hasil-nya
kosong.

**Soal contoh** di `SimulasiSekolah::SOAL`, satu set sejak 30 November 2026: sembilan soal lama
(satu PG diganti pangkat `2^(3)`) ditambah dua soal satu cerita bergambar,
jadi guru menulis 11 dan siswa mengerjakan 9 (`SOAL_DIKERJAKAN`). Hal yang
gampang rusak:

1. **Cerita selalu ikut** (`PengundiSoal::selaluIkut`), jadi pecahan
   `[[3/4]]`, gambar cerita, dan pilihan bergambar pasti terlihat semua siswa
   walaupun dua soal lepas diundi keluar.
2. **Gambar digambar GD di `gambarKue`** (lingkaran empat potong), lewat
   `GambarSoal::simpanIsi`. Nama berkasnya sidik isi, jadi semua paket dan
   simulasi memakai empat berkas yang sama. Tidak ada berkas gambar di repo.
   `gambar_kue` dan `diwarnai` di `SOAL` adalah jumlah potong berwarna.

**Akun tiap guru dan paket per kelas.** Hal yang gampang rusak:

1. **Satu pintu `lengkapiGuru`, dipanggil `ulangi`,** jadi simulasi baru dan
   simulasi lama di server sama sama lengkap lewat Ulangi tanpa kartu siswa
   baru. Guru aktif sekolah asli dicocokkan lewat nama yang dirapikan huruf
   kecil. Wali kelas latihan diambil dari kelas asli bernama sama **hanya
   kalau walinya masih Guru Latihan atau kosong**, supaya wali yang diganti
   operator latihan tidak ditimpa.
2. **Guru Latihan selalu guru pertama** (`orderBy('id')`), karena dibuat
   `siapkan` sebelum siswa dan salinan guru. Ia pemegang kelas tanpa wali dan
   paket UAS kosong.
3. **Satu paket UTS per kelas** (dulu per kelas per sesi), `dibuat_oleh` wali aktif kelas itu,
   `paket_kelas` kelas itu saja. Koreksi esai dan rilis lewat
   `Guru\MemilikiPaket` yang tidak diubah. Paket UAS kosong tetap dibuat
   paling dulu supaya judul kartu tetap UTS.
4. **Tabel akun guru satu pintu `StafController::tampilkanAkun`,** dipakai
   `GET /operator/simulasi/akun-guru`. Untuk sekolah latihan kopnya sekolah
   asli, judulnya DAFTAR AKUN GURU SIMULASI, dan ada kolom Kelas dari
   `wali_kelas_id`. Tabel sungguhan tidak boleh memuat tulisan SIMULASI,
   termasuk di komentar CSS, karena tesnya memeriksa itu.

**Hitungan terputus.** `KeadaanPeserta::sempatTerputus` (kabar terakhir lebih
lama dari batas Terputus papan pantau) dibaca sebelum `terakhir_sinkron`
diperbarui. `Api\UjianController::sinkron` menambahnya di `forceFill` yang
sama, `kumpulkan` di model sebelum `KumpulkanPeserta::tutup`, jadi
`test_kiriman_dari_hp_memakai_sedikit_query` tetap sama. Berlaku semua ujian,
tetapi baru dibaca Laporan gladi.

**Halaman empat tab** di `Operator/Simulasi.vue`: Gladi, Laporan, Akun dan
link, Atur ulang. Hal yang gampang rusak:

1. **Tab Gladi menyegar `latihan` saja tiap 30 detik** lewat `segarBerkala`,
   hanya selama tabnya terbuka dan masih ada ruang yang belum ditutup. Karena
   itu `latihan` dan `pilihanKelas` di `SimulasiController::index` dibungkus
   fungsi.
2. **Angka tiap ruang dari `KeadaanPeserta::daftar`**, hanya ruang yang sudah
   dibuka, sebagai kunci `angka` di `SimulasiSekolah::ringkasan`. Di layar
   berupa lencana yang hanya menulis angka tidak nol, terputus dan terkunci
   paling depan dan merah. Kotak lima angka sempat dibuat dan terpotong di 320
   piksel. Siswa terkunci ikut dihitung di mengerjakan atau terputus juga.
3. **Laporan adalah `Inertia::optional`**, dimuat ulang tiap tab Laporan
   dibuka. Satu fungsi `SimulasiSekolah::laporan` dipakai tab dan halaman
   cetak `laporan-simulasi.blade.php` (kop kembar `laporan-nilai`).
4. **Laporan hanya ruang yang sudah terjadi**, dibuka atau jamnya lewat.
   Ringkasannya menghitung siswa berbeda, karena satu siswa ada di dua sesi.
   Tidak masuk berarti belum masuk di ruang yang ditutup atau jamnya lewat.
   Masuk terlambat lebih dari `TERLAMBAT_MENIT` (5) sesudah jam mulai ruang.
   Dikumpulkan otomatis berarti pengumpul kosong dan jam kumpul lewat
   `waktu_selesai` ditambah `KELONGGARAN_DETIK`. Pindah HP dibaca dari
   `log_audit` aksi `perangkat_baru`, satu query terkelompok, tidak dicatat
   lagi. Urutan catatan tetap, tesnya membandingkan larik utuh.

**`SoalDalamPaket::tulis` tidak membuat savepoint kalau sudah di dalam
transaksi.** Ditemukan saat mengukur: simulasi 19 kelas 500 siswa, Ulangi 15,6
detik, satu sisipan pilihan 3,7 ms padahal 0,5 ms di simulasi dua kelas. Tiap
savepoint yang menulis jadi subtransaksi, dan sesudah 64 subtransaksi
PostgreSQL membaca `pg_subtrans` di tiap pemeriksaan kunci asing. Sesudahnya
4,3 detik. Impor Excel 300 soal, salinan bank, dan Salin ke jenjang lain ikut
lebih cepat. Aman karena tidak ada pemanggil yang menangkap galatnya lalu
lanjut. **Jangan menambah `DB::transaction` di dalam loop penulis banyak
baris**, dan jangan menangkap galat `tulis` di dalam transaksi luar lalu
melanjutkan.

**Lama Buat simulasi** diukur di laptop dengan transaksi yang dibatalkan: 500
siswa, 19 kelas, 40 guru. Tanpa bcrypt 5,2 detik. Akun dihitung bcrypt sekitar
0,055 detik per akun di biaya 10 (server), jadi sekitar 35 detik di server,
masih di bawah batas nginx 60 detik. Laptop memakai `BCRYPT_ROUNDS=12` dan
butuh sekitar 130 detik, jadi `php artisan serve` laptop memotongnya lebih
dulu. Menambah batas siswa atau guru wajib diukur ulang.

Diperiksa lewat browse di 320, 360, dan 1366 piksel di porta 8020 sebagai
operator SMK Contoh dengan Budi sebagai wali XII DKV 1 sementara: buat
simulasi dua kelas lewat layar, siswa latihan masuk dengan token dan melihat
cerita bergambar, pecahan bertumpuk, dan pilihan bergambar ("Soal 2 dari 9"),
lencana pantau di tab Gladi, tab Akun dan link, Laporan sesudah Sesi 1
ditutup, kedua halaman cetak, dan akun latihan Budi yang hanya melihat paket
XII DKV 1 di Hasil. Data uji dan wali sementaranya sudah dihapus. Koreksi esai
lewat akun wali dan PDF cetak belum dicoba lewat browser. Tesnya di
`SimulasiTest` dan `SinkronUjianTest`.

## Perubahan 28 November 2026: nama paket menyebut tujuan kelasnya

Pemilik produk minta nama paket mapel jurusan seperti Dasar Program Keahlian
menyebut ke kelas mana tujuannya, karena paket DPK tiap jurusan sama sama
tertulis "UAS - Dasar Program Keahlian - Kelas X" di Setoran soal, Paket ujian,
dan Jadwalkan ujian, yang memakai nama paket sebagai judul kalau mapelnya
kembar. Dipilih dari pertanyaan: mapel jurusan menulis **jenjang dan jurusan**
(nama kelas tidak dipilih), paket mapel umum untuk **sebagian kelas menulis nama
kelasnya** (hanya mapel jurusan tidak dipilih), dan **paket lama ikut diganti**
(hanya paket baru tidak dipilih). PRD 7.3 sudah diperbarui. Migrasinya
`2026_11_28_000200_tujuan_kelas_di_nama_paket`, hanya mengganti nama.

Satu aturan, kembar di `namaPaket` di `resources/js/mapel.js` (Paket baru dan
kartu Ubah) dan `PaketUjian::namaUsulan` (Salin ke jenjang lain dan migrasinya).
Contoh tesnya sama di `tests/js/mapel.test.js` dan `NamaPaketTest`. Kalau satu
diubah, ubah yang lain. Hal yang gampang rusak:

1. **Kelas yang bisa dituju dibaca lewat `kelasCocok`,** yang dipindah dari
   `PilihSasaran.vue` ke `mapel.js` dan dipakai keduanya, jadi sama persis
   dengan kelas yang ditawarkan. Mapel umum berarti semua kelas jenjang itu.
2. **Semua kelas yang bisa dituju tercentang, atau belum ada yang dicentang,
   berarti `Kelas X`** ditambah jurusan atau agama mapelnya, kecuali sudah
   tertulis di nama mapel tanpa peduli huruf besar: `Kelas X FARMASI`, tetapi
   `UAS - Agama Kristen - Kelas X`. Jurusan ditulis persis seperti di menu Mata
   pelajaran, karena DKV dan TLM rusak kalau dijadikan huruf judul.
3. **Sebagian kelas berarti nama kelasnya urut nama, digabung ` + `,** dan
   lebih dari tiga kelas ditulis dua nama lalu `+ 2 kelas lain`, sama dengan
   pratinjau yang dipilih. Urutan nama dari `orderBy('nama')` di database,
   sama dengan `pilihanJenjang` yang dibaca layar.
4. **Kelas yang dicentang tetapi tidak cocok dengan mapelnya diabaikan.**
5. **Nama ikut berganti selama guru belum mengetik namanya sendiri,** lewat dua
   `watch` lama di `Guru/PaketBaru.vue`. Kartu Ubah hanya mengikuti kalau nama
   paket saat kartu dibuka sama dengan usulan untuk mapel, jenjang, dan kelasnya.
6. **Migrasi hanya mengganti nama yang sama persis dengan bentuk lama,**
   `sebutan - mapel - Kelas X` dengan sebutan sekolah paket itu sekarang, untuk
   semua status termasuk terkunci dan ulangan harian. Paket tanpa jenjang atau
   tanpa kelas tujuan dibiarkan. Sekolah yang mengganti sebutan UTS sesudah
   paketnya dibuat tidak ikut terganti, dan itu diterima.
7. `SimulasiSekolah` tidak diubah, karena paket UTS latihannya sudah menyebut
   kelas dan sesinya sendiri.

Diperiksa lewat browse di 360 piksel di porta 8020 sebagai Budi SMK Contoh
dengan mapel DPK jurusan DKV sementara yang sudah dihapus lagi: Paket baru
menulis `Kelas XII DKV` lalu `XII DKV 2` begitu XII DKV 1 dilepas, nama yang
diketik sendiri tetap, dan kartu Ubah paket 20 berganti `XII DKV 1`. Migrasinya
sudah dijalankan di database laptop dan mengganti paket 19 saja. Database beta
belum.

Tesnya di `tests/js/mapel.test.js`, `tests/Feature/NamaPaketTest.php`, dan
`SalinPaketTest`.

## Perubahan 28 November 2026: satu ruang berisi dua jenjang

Pemilik produk minta pembagian ruang di Jadwalkan ujian bisa antar jenjang, dan
memastikannya lewat contoh papan pengumuman ruang: Senin 07.30, Ruang X DKV
berisi X DKV absen 1-15 (Matematika) dan XI DKV absen 1-15 (Bahasa Indonesia)
duduk berselang, satu pengawas dan satu token. Jam selesai ruang campuran
**ikut ujian paling lama**, pilihan pemilik produk. Membatalkan catatan "yang
belum dikerjakan" di bagian durasi per jenjang 17 November 2026. PRD 7.4 sudah
diperbarui. Tidak ada migrasi.

Pertanyaan "satu ujian sekali atau dua ujian dalam satu formulir" tidak
dipahami pemilik produk ("masih belum paham saya gimana pembagiannya"). Yang
berhasil: pratinjau papan pengumuman ruang di atas dengan pertanyaan ya atau
tidak. Cara menyusunnya, satu ujian sekali, saya pilih sendiri karena server
sudah menumpang jadwal yang nama ruang dan jam mulainya sama sejak 21 November.

Alurnya: jadwalkan ujian jenjang pertama seperti biasa, tekan **Jam yang sama**
di pita atas, pilih ujian jenjang kedua, lalu di kotak Ruang tiap baris pilih
ruang dari kelompok **Sudah dijadwalkan pukul 07:30** atau **Ruang kelas
lain**. Sore hari yang sama kotak Ruang tiap baris diganti papan seret, lihat
bagian papan Pembagian ruang di bawah. Butir 1, 2, 5, dan 6 tetap berlaku,
butir 3 dan 4 pindah ke `papanSesi`. Hal yang gampang rusak:

1. **Ruang di luar paket disimpan di `rumah` sebagai `ruang:<nama>`**
   (`RUANG_LUAR` di `resources/js/jadwal.js`). `susunRuang` menamainya persis
   nama itu, menandainya `luar`, menaruhnya paling akhir, dan tidak memakai
   nama ganti, karena nama itulah yang menyambungkannya ke jadwal yang ada di
   server. Karena itu ruang luar tidak muncul di kartu Ganti nama ruang
   (`ruangBisaDiganti`). `susunJadwal` tidak berubah.
2. ~~Pilihan ruang luar tidak diingat untuk paket berikutnya.~~ Sejak susunan
   diambil dari jadwal terakhir (28 November 2026), ruang campur jenjang ikut
   teringat, karena dari server tidak bisa dibedakan dari ruang biasa.
3. **Kelompok pilihan disusun `ruangLuar`** dari prop `jadwalAda` (jadwal
   `terjadwal`, bukan ulangan, mulai hari ini, berisi ruangan, mulai, siswa,
   mapel) dan `kelasLain` (semua kelas tahun aktif, layar membuang kelas paket
   ini), menurut jam sesi baris itu (`jamBagian`). `mulai` wajib berbentuk
   `Y-m-d\TH:i` supaya sama dengan isian `datetime-local`. Nama yang sudah ada
   di kelompok sebelumnya tidak diulang. Pilihan yang sedang terpilih tetap
   ditambahkan walaupun sesinya diganti ke jam lain, supaya kotaknya tidak
   kosong.
4. **Isi ruang ditulis di bawah baris, bukan di pilihannya,** lewat
   `gabungDengan`: "Bergabung dengan 15 siswa Matematika". Ini juga muncul
   kalau nama ruang sendiri kebetulan sama dengan jadwal yang ada, karena
   server memang menumpangnya. Isi di pilihannya sudah dicoba dan membuat
   kotak di HP 360 terlipat tiga baris.
5. **`simpanJadwal` memundurkan `jadwal_selesai` jadwal yang ditumpangi** kalau
   jam selesai paket ini lebih akhir, di dalam transaksi yang sudah ada, dan
   tidak pernah memajukannya. Bentrok dengan jadwal berikutnya di ruang itu
   sudah ditolak `ruangTerpakai`, yang dipanggil dengan jam selesai paket ini.
   Akibat yang diterima: siswa jenjang yang ujiannya lebih pendek terbaca
   menempati ruang sampai jam selesai ruang, jadi `JadwalSiswa::sibuk`
   menolak ujian lain mereka yang mulai sebelum jam itu.
6. **Pengalihan sesudah Jadwalkan membawa `sebelumnya`,** jam mulai paling awal
   kiriman tadi, untuk tombol Jam yang sama. Diperiksa bentuknya sama dengan
   `mulai`.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020 sebagai operator
SMK Contoh: Bahasa Indonesia XII (paket 20 yang dikunci sementara) dijadwalkan
di XII DKV 1 dan XII DKV 2 pukul 07.30, lalu Jam yang sama, paket uji kelas X
TKJ 1 memilih XII DKV 2 dari kelompok Sudah dijadwalkan, dan hasilnya satu
jadwal XII DKV 2 berisi dua paket sampai 09.00. Data ujinya sudah dihapus dan
paket 20 kembali draf. Tesnya di `SesiUjianTest` dan `tests/js/jadwal.test.js`.

## Perubahan 28 November 2026: papan Pembagian ruang

**Diganti di hari yang sama oleh daftar ruang dengan Tambah kelas,** lihat
bagian berikutnya. Papan seret dan `PapanRuang.vue` sudah dibuang. Butir 1
(`papanSesi`, nama ruang per sesi), 2, 7, dan 8 tetap berlaku untuk
`DaftarRuang.vue`.

Pemilik produk minta pembagian kelas ke ruang di Jadwalkan ujian cukup diseret,
dengan tampilan modern dan ramah pengguna. Dipilih dari dua pratinjau: **kotak
per ruang** berisi kartu kelas yang diseret antar kotak. Dua kolom kelas dan
ruang tidak dipilih. Menggantikan tabel Pembagian kelas berkotak pilihan Ruang
dan Sesi, beserta kartu Ganti nama ruang. PRD 7.4 sudah diperbarui. Server dan
kiriman `simpanJadwal` tidak berubah, tidak ada migrasi.

Isinya `Komponen/PapanRuang.vue`: kotak ruang terisi (nama, pensil ganti nama di
tempat, jumlah siswa, tulisan Bergabung dengan, lalu kartu kelas), tujuan kosong
bergaris putus (Ruang kosong, lalu Sudah dijadwalkan pukul 07:30), tombol
+ Ruang lain (ruang kelas lain atau nama yang diketik, misalnya Aula), dan
tombol sesi kalau lebih dari satu sesi. Kartu bisa diseret, atau diketuk untuk
membuka lembar Pindahkan. Hal yang gampang rusak:

1. **Isi papan satu pintu `papanSesi` di `resources/js/jadwal.js`,** satu kali
   per sesi, diuji `tests/js/jadwal.test.js`. Nama ruang dihitung per sesi:
   `susunRuang` menerima semua bagian, dan bagian di sesi lain berjumlah 0,
   supaya nama pemilik tetap terbaca tetapi gabungannya hanya kelas di jadwal
   itu. `ruangBagian` yang dibaca `susunJadwal` disusun dari papan per sesi.
   Dulu satu hitungan untuk semua sesi.
2. **Papan hanya menampilkan.** Halaman menulis `rumah`, `sesiKelas`, dan
   `namaRuang` lewat emit `pindah`, `ganti-nama`, dan `tambah-ruang`, jadi
   `pakaiSusunanLama`, ingatan untuk mapel berikutnya, dan Jadwalkan tidak
   berubah. `pindah` dengan ruang null berarti hanya sesinya yang pindah.
3. **Seret lewat Pointer Events, pola `Komponen/DaftarSoal.vue`.** Tetikus
   menyeret dari mana saja di kartu sesudah bergeser 5 piksel. Jari hanya dari
   pegangan `data-pegangan` yang `touch-none`, supaya menggulir halaman tetap
   jalan. Pendengar gerak dan lepas dipasang di `window` selama menyeret, dan
   klik yang menyusul lepas diabaikan lewat `baruDiseret`.
4. **Tujuan dibaca `elementFromPoint` lalu `closest('[data-ruang]')` atau
   `[data-sesi]`,** dibatasi isi papan. Bayangan kartu `pointer-events-none`,
   jadi yang terbaca kotak di belakangnya. Bayangan itu berbayangan karena
   melayang di atas halaman, sama dengan lima benda di aturan bayangan.
5. **Melepas kartu di tombol sesi lain memindahkan kelas itu ke jam tersebut**
   dengan ruang yang sama, lalu papan ikut pindah ke sesi itu. Kotak pilihan
   Sesi per baris sudah dibuang. Di HP tombol sesi dua sebaris.
6. **Lembar Pindahkan wajib ada,** karena itu jalan bagi papan ketik, pembaca
   layar, dan HP yang menyeretnya meleset. Kartu adalah `<button>` dengan
   `aria-label` "Pindahkan X DKV (2), sekarang di XII DKV 1".
7. **Tidak ada `<form>` di dalam papan,** karena papan duduk di dalam formulir
   jadwal dan formulir bersarang membuat Enter mengirim jadwalnya. Isian nama
   memakai `@keydown.enter.prevent`.
8. **Ruang tambahan (`ruangTambahan`, per sesi) hilang** saat paket atau jumlah
   sesi berganti dan sesudah Jadwalkan. Ruang di luar paket tetap tanpa pensil,
   aturan bagian ruang campur jenjang.
9. Kartu berpindah lewat `TransitionGroup` 200 ms, mati dengan `motion-reduce`.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020 sebagai operator
SMK Contoh, dengan penunjuk sentuh tiruan pada pegangan: seret ke ruang lain,
lembar Pindahkan, ganti nama lewat pensil (halaman tidak terkirim), dua sesi
dengan melepas kartu di tombol Sesi 2, dan paket kelas X yang diseret ke ruang
XII DKV 2 yang sudah dijadwalkan pukul 07.30, lalu Jadwalkan menghasilkan satu
jadwal berisi dua paket. Data ujinya sudah dihapus dan paket 20 kembali draf.
**Belum dicoba menyeret dengan jari sungguhan di HP Android.**

## Perubahan 28 November 2026: daftar ruang dengan Tambah kelas, Urungkan, dan Ulangi

**Diganti 29 November 2026 oleh ketuk kelas lalu pindahkan,** lihat bagian
pembagian ruang ketuk lalu pindahkan di akhir berkas. Tombol Tambah kelas,
Ruang baru, x di pil, seret jari dan pegangan (butir 9), dan `ruangTambahan`
sudah dibuang. Seret kembali hanya untuk tetikus. Butir 1, 5 sampai 8, dan 10
tetap berlaku.

Papan seret pagi itu masih membingungkan operator. Pemilik produk minta tombol
Urungkan dan Ulangi, lalu memilih dari tiga pratinjau **daftar ruang dengan
tombol Tambah kelas**, seperti menulis papan pengumuman ruang. Kembali ke tabel
lama dan tetap papan seret tidak dipilih. Seretnya sempat ikut dibuang, lalu
dikembalikan ke dalam daftar ini atas permintaan pemilik produk, lihat butir 9.
PRD 7.4 sudah diperbarui. Server dan kiriman `simpanJadwal` tidak berubah, tidak
ada migrasi.

Isinya `Komponen/DaftarRuang.vue`: Belum dapat ruang (kuning) di paling atas,
lalu satu baris per ruang berisi nama (pensil ganti nama), jumlah siswa,
"Bergabung dengan ..." atau "Sudah ada ...", pil kelas bertombol x, dan tombol
+ Tambah kelas. Di bawahnya + Ruang baru. Hal yang gampang rusak:

1. **`rumah[id] === null` berarti belum dapat ruang.** x di pil menulis null.
   `susunRuang` melewatinya, `pakaiSusunanLama` mengembalikannya ke ruang
   sendiri, dan `papanSesi` mengumpulkannya di `belum`. Selama ada, Jadwalkan
   mati dengan alasan "X TLM belum dapat ruang" (`belumDapatRuang`), dan
   `banyakRuang` tidak menghitung ruang tanpa nama.
2. **Tambah kelas memindahkan ke ruang itu dan ke sesi yang sedang dibuka.**
   Itu satu satunya jalan pindah sesi sekarang. Lembarnya menyebut tempat tiap
   kelas (`bagianDaftar`, "Sesi 2 · di X TLM" atau "belum dapat ruang").
3. **Jadwal ujian lain di jam itu tampil sebagai baris ruang** bergaris putus
   dengan + Tambah kelas, karena itu jalan ruang campur jenjang. Ruang kelas
   paket ini yang kosong tidak tampil sebagai baris, hanya di lembar Ruang baru.
4. **`ruangTambahan` sekarang berisi id ruang,** id bagian untuk ruang kelas
   paket ini atau `ruang:<nama>`, bukan nama. `papanSesi` memindahkan ruang
   kosong yang dipilih dari `kosong` ke `tambahan`.
5. **Riwayat lewat `riwayatBaru` di `resources/js/jadwal.js`,** paling banyak
   50 langkah, diuji `tests/js/jadwal.test.js`. Yang disimpan `rumah`,
   `sesiKelas`, `namaRuang`, `batas`, dan `ruangTambahan`, lewat `catat()`
   sebelum Tambah kelas, keluarkan, ganti nama, Ruang baru, dan sakelar Bagi
   kelas (`ubahBagi`). Isian absen Bagi kelas, jam, dan centang siswa tidak
   ikut. **Keadaan disalin lewat JSON di `keadaanRuang`,** karena
   `structuredClone` menolak objek reaktif Vue. Ini sempat membuat semua tombol
   diam saja tanpa pesan di browser, padahal tes JS lulus.
6. **Status tombol lewat ref `bisa`** yang diperbarui `perbaruiRiwayat`, karena
   larik di dalam riwayat tidak reaktif. Riwayat dikosongkan `mulaiBaru` saat
   paket berganti, jumlah sesi berganti, dan sesudah Jadwalkan.
7. **Ctrl+Z, Ctrl+Y, dan Ctrl+Shift+Z** lewat pendengar `keydown` di `window`,
   kecuali selagi fokus di isian, supaya urungkan bawaan isian tetap jalan.
8. Ikon Urungkan `ulang`, Ulangi ikon yang sama dibalik `-scale-x-100`.
9. **Seret tetap ada,** permintaan pemilik produk di hari yang sama sesudah
   seretnya sempat ikut terbuang: "saya mau tetap pakai drag n drop, tapi yang
   jelas dan rapi". Logikanya dari `PapanRuang.vue` versi commit `8ca8b09`
   (`tekan`, `gerak`, `cariTujuan`, `gulirSendiri`, `lepas`). Tujuannya baris
   ruang (`data-ruang`), pita Belum dapat ruang (`data-ruang="belum"`, sama
   dengan x), dan tombol sesi (`data-sesi`, emit `pindah-sesi`). Selama
   menyeret semua tujuan kecuali asalnya bergaris putus dan bertanda "Lepas di
   sini", dan pita Belum dapat ruang muncul walaupun kosong. Jari hanya dari
   pegangan `touch-none`, pointerdown di tombol x (`data-keluarkan`) diabaikan.
   Tiap seretan lewat `masukkan`, `keluarkan`, atau `pindahSesi` di halaman,
   jadi tercatat di Urungkan. Variabel penekanan bernama `tekanan`, karena
   `calon` sudah dipakai daftar lembar Tambah kelas.
10. **Ruang kelas lain di lembar Ruang baru dipilah per jenjang** lewat tombol
    X, XI, XII berangka, atas permintaan pemilik produk di hari yang sama.
    Pengelompoknya `ruangPerJenjang` di `jadwal.js`, dari kunci `tingkat` yang
    dibawa `ruangLuar` dari prop `kelasLain`. Kelas tanpa jenjang jatuh ke
    Lainnya paling akhir. Tombolnya hanya tampil kalau jenjangnya lebih dari
    satu. Pilihan jenjang tetap selama halaman terbuka, mulanya jenjang
    pertama. Ruang kelas ujian ini dan isian nama tidak dipilah.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020 sebagai operator
SMK Contoh: keluarkan kelas (pita kuning dan Jadwalkan mati), Tambah kelas,
Ctrl+Z, Urungkan, Ulangi dua kali, Ruang baru Aula, lalu paket uji kelas X
ditambahkan ke ruang XII DKV 2 yang sudah dijadwalkan dan Jadwalkan
menghasilkan satu jadwal berisi dua paket. Data ujinya sudah dihapus dan paket
20 kembali draf.

## Perubahan 28 November 2026: layar siswa di luar soal ikut gaya staf

Pemilik produk bertanya bagian layar siswa mana yang bisa ikut gaya menu putih
staf tanpa memberatkan HP, lalu memilih **di luar soal**. Tanpa layar ujian dan
semua termasuk soal tidak dipilih. Hanya CSS, tanpa JS, server, atau migrasi.

Yang ikut: kartu bergaris 1 piksel berbayangan halus, kartu 16 piksel, tombol
dan isian 10 piksel, lencana bulat. Tempatnya daftar ujian, layar selesai,
layar masuk beserta halaman lain yang memakai `Tamu.vue`, halaman pengawas dari
link, dan kartu keadaan `Siswa/Ujian.vue` (belum ada ujian, berhenti, masuk
lagi, waktu habis, terkunci dan ketik token, Mulai mengerjakan, memuat, dan
kotak Kumpulkan sekarang). Bilah atas siswa tetap putih padat tanpa
`backdrop-filter`, karena buram di bilah yang menempel digambar ulang tiap
menggulir di HP 2 GB. Latar siswa tetap `latar` dan tanpa mode gelap.

Hal yang gampang rusak:

1. **Bentuknya kelas `rapi`, bukan `staf`.** `rapi` di `app.css` berisi token
   sudut, kartu, dan lencana. `staf` tinggal latar #f6f7fb dan mode gelap.
   `Utama.vue` memasang `rapi` untuk semua peran, `Tamu.vue` juga.
2. **Di `Siswa/Ujian.vue` kelas `rapi` hanya di pembungkus tiap kartu keadaan
   dan kotak Kumpulkan, bukan di akar.** Layar soal (bilah atas, pilihan,
   papan nomor, bilah bawah) tetap token `@theme`: pilihan 6 piksel, tombol 8.
   Keadaan baru di layar itu wajib ikut memasang `rapi`.
3. **`.rapi .tenang` mengembalikan token `@theme`,** dipakai
   `PratinjauSiswa.vue` yang meniru layar soal. Dulu lewat `.staf .tiruan`.
   `.tiruan` sekarang hanya mengembalikan warna terang di mode gelap.
4. **Tiruan layar masuk di `AturTampilanSekolah.vue` memakai `kartu`,** jadi
   ikut sama dengan `Masuk.vue`.

Diperiksa lewat browse di 360 piksel di porta 8020 dengan ruang uji sementara
SMK Contoh yang sudah dihapus: layar masuk, daftar ujian dengan token terbuka,
kartu Mulai mengerjakan, lalu soal PG yang tetap 6 piksel. Tiruan layar masuk
di Pengaturan operator dilihat di 1366. Layar terkunci dan kotak Kumpulkan
hanya lewat kelasnya.

## Perubahan 28 November 2026: mapel agama yang tidak menyaring siswa

Pemilik produk bertanya kenapa mapel agama tidak langsung hanya berisi siswa
beragama itu, padahal sudah direncanakan 13 November. Penyaringnya benar di
kode (`SasaranMapel`). Yang belum mendukung datanya, dibaca dari database
beta: mapel agamanya cuma satu, Pendidikan Agama dan Budi Pekerti, dengan
kategori Umum, dan agama 401 siswa kosong semua. Template impor mapel juga
tidak punya kolom AGAMA, jadi mapel agama lewat Excel selalu jadi Umum.

Pemilik produk memilih **satu mapel per agama**, sesuai rencana 13 November.
Satu mapel untuk semua agama dengan agama dipilih guru di paket ditawarkan dan
tidak dipilih, karena buku nilai satu per mapel per kelas dan guru Islam serta
guru Kristen di kelas yang sama akan berebut satu buku. PRD 7.1 dan lampiran
template mapel sudah diperbarui. Tidak ada migrasi.

**Data yang sudah ada dibetulkan operator, tanpa kode.** Siswa dulu: unggah
lagi Excel siswa dengan kolom AGAMA terisi, dan siswa yang NISN-nya sudah
terdaftar hanya dilengkapi agamanya (`lengkapi` di `ImporSiswa::periksa`).
Lalu mapel: Ubah Pendidikan Agama dan Budi Pekerti jadi Pendidikan Agama Islam
dan Budi Pekerti berkategori Islam, dan tambah satu mapel per agama lain. Di
beta mapel itu belum punya paket, soal, maupun buku nilai. Sejak 29 November
2026 siswa beragama lain yang sudah dijadwalkan di paket itu ikut pindah
begitu kategorinya diganti, lihat bagian jadwal ikut agama siswa di akhir
berkas.

Tiga alat bantu yang dipilih pemilik produk. Hal yang gampang rusak:

1. **Template mapel `NAMA | KODE | JURUSAN | AGAMA`**, lembar tersembunyi
   `Daftar agama` di kolom D. `ImporMapel::periksa` merapikan lewat
   `SasaranMapel::agama`, menolak tulisan lain lewat `SasaranMapel::pesanAgama`
   (dipakai juga impor siswa, kalimatnya sama persis), dan menolak JURUSAN dan
   AGAMA yang terisi keduanya, sama dengan `prohibits:jurusan` di
   `MapelRequest`. Mapel dengan KODE terdaftar tetap dilewati, tidak
   dilengkapi agamanya, karena mapel lama cukup diubah lewat formulir.
2. **Langkah Data induk menyebut "401 siswa belum diisi agamanya."** lewat
   `BerandaOperator::siswaTanpaAgama`, hanya kalau sekolah punya mapel
   ber-`agama`, dan hanya siswa di kelas tahun ajaran aktif. Kalimatnya
   disambung sesudah kekurangan lain, dan tombolnya ke `/operator/siswa/impor`
   kalau tidak ada kekurangan lain yang lebih dulu.
3. **Lencana kuning Belum dipilih agamanya** di `Operator/Mapel.vue` untuk
   mapel tanpa jurusan dan agama yang namanya memuat kata agama, lewat
   `belumBeragama`. Hanya di layar.

Diperiksa lewat browse di porta 8020 sebagai operator SMK Contoh dengan mapel
uji yang sudah dihapus lagi: lencana di Mata pelajaran 360 piksel, unggah Excel
mapel berkolom AGAMA di 1366 (Kategori Agama Kristen, Kepercayaan ditolak di
barisnya), lalu kalimat dan tombol langkah Data induk di beranda 360 piksel.
Agama satu siswa sempat dikosongkan untuk uji itu dan sudah dikembalikan.
Tesnya di `ImporMapelTest` dan `BerandaOperatorTest`.

## Perubahan 28 November 2026: kop daftar hadir lebih padat dan alamat dari operator

Pemilik produk minta kop daftar hadir lebih ramai dan padat, dan baris Ruang
ditebalkan supaya mudah dibaca. Dari dua pratinjau ia memilih kop yang memuat
logo kedua, nama ujian, tahun pelajaran, dan alamat sekolah, dengan catatan
**alamat diisi operator**. Kop yang hanya berisi ujian dan tahun pelajaran tidak
dipilih. Tidak ada migrasi.

Isi kop dari atas: nama sekolah, DAFTAR HADIR PESERTA UJIAN, lalu nama ujian
kapital beserta tahun pelajaran ("UJIAN AKHIR SEMESTER · TAHUN PELAJARAN
2026/2027", ULANGAN HARIAN untuk ruang ulangan), dan alamat sekolah kalau
terisi. Logo kedua di kiri dan logo sekolah di kanan, sama dengan kartu ujian
(ditukar di hari yang sama atas permintaan pemilik produk). Garis bawahnya
ganda.
Baris lama "Ujian Akhir Semester · X FARMASI B · 10:15" dari `sesi_ujian.nama`
sudah tidak tercetak, karena isinya mengulang kotak keterangan. Hal yang
gampang rusak:

1. **Alamat ditulis ke kolom `sekolah.alamat`, bukan jsonb `tampilan`,** lewat
   `TampilanController::update` yang mengeluarkannya dari isian tampilan.
   Kolom itu sama dengan yang diisi superadmin, jadi tidak ada dua sumber.
   Isiannya Alamat sekolah di kartu Identitas sekolah Pengaturan, prop
   `alamatSekolah`. Sejak 29 November 2026 kotak tiga baris paling banyak 255
   huruf, batasnya sama dengan kotak dua baris superadmin, lihat bagian audit
   ketujuh di akhir berkas. Dulu isian satu baris 100 huruf.
2. **Alamat dikunci satu baris** lewat `nowrap` dan `ellipsis` di `.kop
   .alamat`, beserta `min-width: 0` di `.kop .teks`. Ini menjaga alamat
   panjang yang diisi superadmin tidak melempar tanda tangan pengawas ke
   lembar kedua. Ganti baris di alamat dua baris ikut jadi spasi.
3. **Ditakar lewat PDF Chrome tanpa layar:** 40 siswa dengan dua logo dan
   alamat masih selembar, dan 41 siswa jadi dua lembar. Itu sama dengan
   sebelum kop diubah, jadi `RUANG_BARIS_MM` tetap 200. Alamat dua baris
   sempat dicoba dan menumpahkan 40 siswa ke lembar kedua. Baris tabel sudah
   di batas bawah 5 mm, jadi kalau kop ditambah lagi, sesuatu yang lain wajib
   dirapatkan, lalu takar ulang.
4. **Nama ujian per lembar,** kunci `jenis` dari paket di `lembarRuang` yang
   ditulis jadi `ujian` di `cetakDaftarHadir` lewat
   `TampilanSekolah::namaLengkap`. Ruang gabungan bisa berisi UTS dan
   ulangan. Tahun pelajaran dari relasi `tahunAjaran` sesi yang ikut dimuat.
5. **Kop tidak lagi kembar dengan `laporan-nilai.blade.php` dan `rapor`.**
   Kotak keterangan tetap kembar dengan laporan nilai.

Tesnya di `DaftarHadirTest` dan `TampilanTest`.

## Perubahan 28 November 2026: kolom Kelas, Ruang, Siswa di daftar Jadwal ujian

Pemilik produk menilai daftar Jadwal ujian rancu, karena tiap baris hanya
menulis nama ruang, dan nama ruang sering sama dengan nama kelas padahal kelas
yang duduk di sana bisa lain. Ia minta kolom pertama Kelas, kedua Ruangan,
ketiga Jumlah siswa, sisanya diatur supaya lebih jelas. Tiap baris tetap satu
ruang dan satu tautan ke rinciannya. Tidak ada migrasi.

Mulai 768 piksel tiap daftar sesi punya kepala kolom Kelas, Ruang, Siswa,
Pengawas (hanya kalau mode pengawas menyala), dan Keadaan. Di HP tanpa kepala
kolom: kelas tebal dan lencana, lalu "Ruang X FARMASI A · 17 siswa · pengawas".
Hal yang gampang rusak:

1. **Kelas tiap ruang dari satu query** di `SesiUjianController::index`,
   `peserta_ujian` join `anggota_kelas` join `kelas` tahun ajaran aktif,
   dikelompokkan per sesi dan nama kelas, sebagai kunci `kelas: [{ nama,
   siswa }]`. Polanya sama dengan query paket untuk tombol Batalkan.
2. **Urutan diatur layar, bukan server,** di `susunJadwalHari`: kelas dalam
   tiap ruang urut nama, lalu ruang di satu sesi urut kelas pertamanya, dengan
   `localeCompare` numerik. Ruang tanpa siswa paling akhir dan menulis Belum
   ada siswa. Urutan alami PHP mengabaikan spasi dan menaruh XII DKV 1 sebelum
   X TKJ 1, jadi jangan diurutkan di server.
3. **Ruang berisi lebih dari satu kelas menulis tiap kelas di baris sendiri
   beserta jumlahnya,** misalnya "X DKV · 15" dan "XI DKV · 15". Kolom Siswa
   tetap total ruang.
4. **Templat kolom satu computed `kolomBaris`,** dipakai kepala kolom dan tiap
   baris. Dua bentuk ditulis utuh supaya Tailwind menemukannya, dengan dan
   tanpa kolom Pengawas. Letak lencana mengikuti: kolom 5 atau 4.
5. **Kotak cari ikut mencocokkan nama kelas,** labelnya "Cari kelas, ruang,
   atau mapel".

Tesnya di `SesiUjianTest` dan `tests/js/jadwal.test.js`.

## Perubahan 28 November 2026: ruang kelas diambil dari jadwal terakhir

Pemilik produk minta kelas yang sudah diatur ruangnya tidak perlu diatur lagi
tiap menjadwalkan mapel lain, supaya operator tidak capek. Dulu susunan ruang
hanya teringat selama halaman Jadwalkan ujian terbuka, jadi muat ulang, hari
berikutnya, atau laptop lain mulai dari satu ruang per kelas lagi. Pemilik
produk memilih susunannya **diambil dari jadwal terakhir tiap kelas di
server**. Disimpan di browser tidak dipilih. Ini membatalkan keputusan 27
November 2026 bahwa susunan hanya teringat selama halaman terbuka. Tidak ada
migrasi.

Di hari yang sama logo kop daftar hadir ditukar: logo kedua di kiri, logo
sekolah di kanan.

Hal yang gampang rusak:

1. **Prop `ruangTerakhir` dari `SesiUjianController::ruangTerakhir`,** peta
   `siswa_id → ruangan` berisi ruang terakhir tiap siswa di UTS atau UAS
   tahun ajaran aktif. Satu query `DISTINCT ON (siswa_id)` urut `jadwal_mulai`
   lalu id sesi turun, jadi paling banyak satu baris per siswa. Ulangan harian
   tidak ikut, karena ruangnya ruang kelas guru. Sejak 29 November 2026 hanya
   mapel umum dan hanya jam yang diikuti paling sedikit seperempat kelas,
   lihat bagian audit ketujuh di akhir berkas.
2. **`susunanTerakhir` di `resources/js/jadwal.js`** menggantikan
   `pakaiSusunanLama` dan `diingat`, dan menghasilkan `rumah`, `nama`, dan
   `batas` untuk `pilihPaket`. Siswa satu kelas di satu ruang berarti kelas
   utuh. Di dua ruang berarti dibagi, dengan batas urut terbesar di ruang
   berisi urut terkecil, tetapi hanya kalau absen tiap ruangnya berurutan
   sejak 29 November 2026. Yang tercecer utuh di ruang yang paling banyak
   siswanya. Urutnya dari daftar kelas paket, yang dihitung sebelum disaring
   sasaran mapel.
3. **Bagian yang ruangnya bernama sama digabung jadi satu ruang.** Pemiliknya
   bagian yang namanya sama dengan nama ruang, kalau ada, selain itu bagian
   pertama. Nama ruang dicatat sebagai nama yang diganti hanya kalau bukan
   nama kelas pemiliknya dan tidak diawali nama itu ditambah " + ", supaya
   ruang gabungan tetap bernama gabungan sesuai kelas yang ikut.
4. **Teman seruang tetap bersama** walaupun pemilik ruangnya tidak ikut paket
   berikutnya, aturan 27 November 2026, karena nama ruangnya ikut teringat.
5. **Ruang campur jenjang ikut teringat.** Dari server ruang pilihan Jam yang
   sama tidak bisa dibedakan dari ruang biasa. Operator tetap bisa
   memindahkannya.
6. **Kelas tanpa siswa yang pernah dijadwalkan memakai ruangnya sendiri.**
   Sesi tiap kelas tidak teringat dan tetap dibagi ulang `bagiKelas`.

Tesnya di `SesiUjianTest` dan `tests/js/jadwal.test.js`.
## Perubahan 28 November 2026: kelas simulasi per jenjang

Kartu Buat simulasi dulu menderetkan kelas urut abjad, jadi X, XI, dan XII
bercampur. Atas permintaan pemilik produk kelasnya dikelompokkan per jenjang:
judul "Kelas X · 7 kelas · 162 siswa" dengan tombol Centang Kelas X atau Hapus
centang untuk jenjang itu, lalu grid kelasnya. Centang semua seisi sekolah
tetap ada. Tidak ada migrasi. Hal yang gampang rusak:

1. **`pilihanKelas` urut `tingkat` lalu `nama`** di `SimulasiController::index`
   dan membawa `tingkat` dan `jenjang` (`PaketUjian::namaTingkat`).
2. **`kelompokKelas` di `Operator/Simulasi.vue`** mengurutkan kelas di tiap
   jenjang dengan `localeCompare` numerik, jadi X TLM 9 sebelum X TLM 10.
   Kelas tanpa jenjang di Lainnya paling akhir.
3. **Judul jenjang hanya tampil kalau jenjangnya lebih dari satu.**

Tesnya `test_pilihan_kelas_urut_jenjang_dan_membawa_jenjangnya` di `SimulasiTest`.

## Perubahan 28 November 2026: pemeriksaan ukuran layar semua peran

Pemilik produk minta tiap layar tiap peran diperiksa supaya tidak ada yang
kekecilan, kebesaran, atau tidak optimal, dan memilih semua temuan langsung
dibetulkan termasuk yang soal selera. Diperiksa lewat browse di 320, 360, 412,
768, 1024, 1366, dan 1920 piksel dengan skrip ukur sekali pakai di
`.gstack/ukur-layar.js` (tidak ikut git): halaman yang bisa digeser, kotak yang
meluap, huruf di bawah 16 piksel di layar siswa dan 14 di layar staf, yang bisa
diketuk kurang dari 44 piksel di HP, tulisan terpotong, dan bilah menempel.
Datanya simulasi dua kelas, siswa bernama 60 huruf, dan nama sekolah serta
mapel yang panjang, semuanya sudah dihapus lagi. Tidak ada migrasi.

Yang dibetulkan:

1. **Tabel memilih kartu atau tabel menurut lebar wadahnya, bukan layar.** Di
   1024 dengan bilah samping terbuka isinya hanya 688 piksel, dan daftar paket
   meluap 204 piksel, tabel Guru 298, Setoran soal 13, Rekap nilai 2.
   `TabelPaket.vue` lewat `@container` dan `@4xl` (896), Setoran soal dan Rekap
   nilai `@3xl` (768). Tabel Guru lewat kelas baru `tabel-hp-lebar` di `app.css`
   yang menumpuk di bawah wadah 62rem, dan wadahnya wajib `@container`. Kelas
   `tabel-hp` tetap ikut dipasang untuk Chrome lama tanpa container query.
   Penyaring Guru terlipat di bawah 1280 piksel, dulu kotak cari tinggal 70.
2. **Titik `.meta` di ujung potongan, bukan di awal potongan berikutnya,**
   lewat `.meta > *:not(:last-child)::after`. Dulu titiknya pindah ke awal baris
   begitu terlipat di HP, di enam layar sekaligus. Larangan lama memakai `.meta`
   di baris siswa tidak perlu lagi.
3. **Judul staf `line-clamp-2` dan `text-xl` di HP,** `text-2xl` mulai `sm`,
   bukan `truncate`. Nama paket panjang dulu terpotong di 360. Layar siswa tetap
   `truncate`.
4. **Layar siswa 16 piksel:** Tersimpan di bilah atas soal (`leading-tight`,
   boleh dua baris di 320), angka langkah layar terkunci, dan nama siswa serta
   keterangan di bilah atas siswa dan pengawas dari 640 piksel.
5. **Gambar soal dan cerita siswa seukuran aslinya,** paling tinggi `60vh`,
   bukan `w-full`. Dulu gambar 320 piksel dibesarkan jadi 640 di laptop dan
   lebih tinggi dari layar. `PratinjauSiswa.vue` meniru dengan `max-h-96`.
6. **Sentuh 44 piksel di HP:** papan nomor soal siswa lima kolom di bawah 360
   piksel, tombol keluarkan kelas di `DaftarRuang.vue`, legenda donat beranda
   operator, tombol Cetak di bilah atas keenam halaman cetak (`line-height`
   20px), dan pil tenggat beranda operator. **Pil tautan memakai `::after` yang
   menjulur 10 piksel ke atas dan bawah,** jadi tulisannya dipotong lewat span
   `truncate` di dalamnya, karena `overflow: hidden` di pil ikut memotong area
   sentuhnya.
7. **Nama terlipat, bukan terpotong:** daftar hadir dan kartu siswa papan pantau,
   daftar Siswa operator, kelas tujuan paket guru, dan Langganan superadmin.
   Di 320 lencana keadaan `BarisPeserta.vue` turun ke bawah nama lewat
   `@max-[20rem]`, karena kolom namanya tinggal 85 piksel. Kartu paket beranda
   guru `line-clamp-3`. Lencana Rapor operator turun ke bawah keterangannya.
8. **Bilah bawah Buka sesi satu baris di semua lebar,** dulu 129 piksel di HP.
9. **Blok nama sekolah di bilah atas siswa dan pengawas** melebar sampai
   `max-w-md` dan `max-w-xl` di layar besar, dulu dipatok 208 piksel walaupun
   di 1920.
10. Pemilih kelas Siswa `sm:max-w-md`, kartu halaman galat selebar layar HP,
    dan jam mulai serta selesai di kartu sesi papan pantau tidak terpisah.

Dicatat dan sengaja tidak diubah: bilah bawah soal siswa dua baris (137 piksel)
yang di 320x568 bersama bilah atas memakan 36 persen layar, kotak Keadaan siswa
papan pantau yang terlipat "Belum masuk" di 360, nama sekolah yang terpotong di
bilah atas guru HP, dan huruf kecil di halaman cetak karena ukurannya untuk
kertas. Belum dilihat di HP sungguhan.

## Perubahan 29 November 2026: Jadwal ujian memenuhi layar lebar

Pemilik produk bertanya kenapa layar besar banyak yang kosong. Penyebabnya
prop `lebar` di `Utama.vue` (bawaan `max-w-3xl`), dan Jadwal ujian memakai
`max-w-4xl`, jadi di monitor 1920 isinya berhenti di sekitar 816 piksel.
Pemilik produk memilih **Jadwal ujian dulu sebagai contoh**, halaman lain
menyusul satu per satu kalau hasilnya disukai (semua halaman daftar sekaligus
dan semua halaman staf tidak dipilih), dan **daftar di kiri dengan kolom kanan
yang ikut turun saat digulir** (sesi berdampingan dan lebar penuh saja tidak
dipilih). Server tidak berubah, tidak ada migrasi.

Isinya di `Pages/Operator/SesiUjian.vue`: `lebar="max-w-none"`, kolom kanan
berisi Link pengawas bersama atau kotak mode pengawas mati, lalu yang menempel
yaitu Ringkasan (Hari, Ruang, Siswa dari hasil yang sedang tampil), cari, dan
Belum ada pengawas. Tiap hari satu kartu, lihat butir 10. Pengawas kosong
ditulis amber. Jadwal susulan pindah ke celah `aksi`, bertulisan
Susulan di HP supaya sebaris dengan Jadwalkan ujian. Hal yang gampang rusak:

1. **Dua kolom diukur dari lebar wadah, bukan layar,** lewat `@container`
   dan `@6xl` (1152 piksel), supaya bilah samping ikut dihitung. 1366 bilah
   tertutup dan 1536 ke atas bilah terbuka mendapat dua kolom, 1366 bilah
   terbuka dan 1024 satu kolom. Di mode dua kolom daftarnya selalu minimal
   sekitar 816 piksel.
2. **Tidak memakai celah `samping` milik `Utama.vue`,** karena di bawah 1280
   celah itu turun ke bawah isi, padahal cari harus di atas daftar. Kolom
   kanan ditulis sebelum daftar di DOM lalu dipindah lewat
   `@6xl:col-start-2 @6xl:row-start-1`.
3. **Grid tanpa `items-start`,** supaya kolom kanan setinggi daftar dan blok
   yang menempel ikut turun sampai bawah. Link pengawas di atasnya sengaja
   tidak menempel, karena isi yang lewat di bawah benda menempel terlihat aneh.
4. **Baris ruang memilih tabel atau kartu dari lebar kartu sesinya** lewat
   `@3xl`, aturan 28 November 2026. Di 1024 bilah terbuka barisnya kartu dua
   baris. `kolomBaris` ditulis utuh dengan awalan `@3xl:`.
5. **Isi kartu sesi `v-if`, bukan `v-show`,** karena `.daftar` memasang garis
   `divide-y` ke anak langsungnya dan kartu yang terlipat dapat garis dobel di
   dasarnya.
6. **Hitungan tanpa pengawas per sesi dari `susunJadwalHari`** (kunci
   `tanpaPengawas`), aturan yang sama dengan `jumlahTanpaPengawas`.
7. **Lompat ke hari sudah dibuang** di hari yang sama, karena daftar hari yang
   terlipat semua sudah menjadi daftar harinya sendiri (butir 10).
8. **Satu kotak satu jam mulai,** kunci kelompok `jadwal.mulai`, sama dengan
   nomor Sesi. Sore hari yang sama pemilik produk melihat dua kotak Sesi 1
   07:45, satu untuk ruang campur Agama Islam dan Kristen dan satu untuk ruang
   Islam saja, lalu mengira Agama Islam terjadwal dua kali. Mapel kotak
   gabungan semua ruangnya urut abjad, dan jamnya jam mulai sampai jam selesai
   paling akhir di antara ruangnya.
9. **Penanda tiap agama di baris ruang,** permintaan pemilik produk yang sama:
   kalau kotaknya bermapel lebih dari satu, judulnya menulis tiap mapel bertitik
   warna dan tiap ruang menulis "● Islam 17 ● Kristen 3" dari kunci `isi`
   (`SesiUjianController::index`, satu butir per mapel, `label` nama agama
   untuk mapel agama). Warna titik dari urutan mapel di kotak itu (`TITIK`,
   sama dengan warna sesi Jadwalkan ujian). Kotak satu mapel tanpa penanda.
   Tulisan "Hanya Agama Islam" untuk ruang yang tidak lengkap ditawarkan dan
   tidak dipilih. **Sore harinya isi hari dipilah per mapel,** jadi penanda di
   baris ruang diganti tulisan Bersama, lihat bagian isi hari per mapel di
   akhir berkas.
10. **Satu kartu per hari, semuanya mulai terlipat termasuk hari ini,**
    permintaan pemilik produk malam hari yang sama, karena judul hari, baris
    jumlah, tombol Cetak, dan kartu sesi dulu bertumpuk tiga tingkat. Kepala
    kartu satu `<button aria-expanded>` berisi kalender kecil (`ubin` dari
    `susunJadwalHari`, dipotong dari tulisan hari server `'l, j F Y'`), judul
    hari, lencana Hari ini, Sedang berjalan, atau Selesai, lalu jam dan mapel
    (satu jam) atau "2 sesi · 07:30 dan 10:15", lalu jumlah dan ruang tanpa
    pengawas. Jadi hari bisa dinilai tanpa dibuka. Hal yang gampang rusak:
    - **"Sesi N" hanya kalau hari itu punya lebih dari satu jam mulai.** Hari
      satu jam langsung berisi daftar ruang, dan Batalkan ujian pindah ke baris
      alat di samping Cetak daftar hadir.
    - **Cetak daftar hadir ada di dalam kartu yang dibuka,** bukan di kepala,
      supaya seluruh kepala bisa jadi satu tombol.
    - **Isi kartu `v-if`,** sama alasannya dengan butir 5.
    - Di kartu sempit HP judul hari `text-base` dan jarak dirapatkan lewat
      `@md`. Hari berbulan panjang seperti November tetap terlipat dua baris di
      360, dan itu diterima.

Diperiksa lewat browse di porta 8020 sebagai operator SMK Contoh dengan ruang
uji sementara di lima hari yang sudah dihapus lagi: 1920, 1366 bilah terbuka
dan tertutup, 1024, 360, dan 320 tanpa geser ke samping, mode gelap, mode
pengawas mati, dan kartu Batalkan. Kotak gabungan dan penanda agama dilihat di
1920 dan 360 dengan mapel Agama Islam dan Agama Kristen sementara, dan
Batalkan di kotak itu membuka pilihan paket. Kartu per hari dilihat di 1920,
360, dan 320: semua terlipat, hari satu jam tanpa Sesi 1, hari dua jam dengan
Sesi 1 dan Sesi 2, dan cari Kristen membuka hanya hari yang cocok. Tesnya di
`tests/js/jadwal.test.js` dan `SesiUjianTest`.

## Perubahan 29 November 2026: jadwal ikut agama dan jurusan siswa

Pemilik produk melaporkan siswa yang agamanya sudah diubah tetap di daftar
hadir lama. Penyebabnya: daftar hadir (kertas, papan pantau, daftar Jadwal
ujian) membaca mapel dari `peserta_ujian.paket_id`, yang dibuat sekali saat
Jadwalkan ujian lalu tidak pernah disentuh lagi. Siswa yang diubah dari Islam
ke Kristen tetap tercetak di lembar Agama Islam dan akan mengerjakan soalnya.
Database laptop dan beta belum punya mapel agama, jadi kejadiannya di server.
Pemilik produk memilih tiga hal: siswa **ikut teman sekelasnya** yang seagama
(dikeluarkan saja tidak dipilih), **tidak ada pengecualian** seperti siswa
Katolik yang sengaja ikut Agama Kristen, dan data lama **dibetulkan otomatis**.
Pita kuning bertombol Sesuaikan di Jadwal ujian dan simpan ulang siswa satu per
satu ditawarkan dan tidak dipilih. PRD 7.1 dan 7.4 sudah diperbarui. Migrasi
datanya `2026_11_29_000100_jadwal_ikut_agama_siswa`.

Satu pintunya `JadwalSiswa::ikutiSasaran`, dengan `kabar` untuk kalimat
sesudah menyimpan. Dipanggil empat tempat: `SiswaController::update` di tiap
simpan, `ImporSiswa::simpan` untuk siswa yang dilengkapi,
`MapelController::update` kalau kategori berubah, dan migrasinya lewat
`ikutiSasaranSemua`. Hal yang gampang rusak:

1. **Pintu baru yang mengubah agama atau jurusan siswa wajib memanggil
   `ikutiSasaran`.** Tanpa itu daftar hadirnya tertinggal lagi.
2. **Agama atau jurusan yang kosong tidak dianggap berbeda,** lewat `berbeda`.
   Sekolah yang mengganti mapel jadi Islam sebelum mengisi agama siswanya
   tidak kehilangan jadwal ratusan siswa. Akibatnya siswa yang agamanya
   dikosongkan tetap di ujian lamanya.
3. **Hanya baris `belum_masuk` di ruang `terjadwal` yang diubah,** sama
   dengan bagian Peserta di rinci jadwal. Ruang yang sudah dibuka masuk
   `tertahan` dan disebut di kartu kuning. Ruangnya dikunci `lockForUpdate`
   urut id seperti Hapus jadwal, dan barisnya dihapus bersyarat.
4. **Ikut teman sekelas lebih dulu:** tiap paket terkunci bermapel agama atau
   jurusan yang cocok, yang punya ruang `terjadwal` berisi teman sekelasnya
   (`anggota_kelas` tahun aktif), dengan teman terbanyak. Ini juga menangani
   jurusan yang punya dua mapel (DPK TLM dan KK TLM) dan siswa yang agamanya
   baru diisi dari kosong. Dilewati kalau `sudahIkut` sudah memuatnya atau
   `sibuk` menolak jamnya. `sibuk` itulah yang menjaga siswa yang sudah
   mengerjakan Agama Islam di jam yang sama tidak ikut Agama Kristen juga.
5. **Cadangan tanpa teman sekelas di `tetapDiRuangnya`:** paket sejenis
   (agama ke agama, jurusan ke jurusan, jenis ujian sama) yang dijadwalkan di
   jam mulai yang persis sama, lalu siswanya tetap di ruang lamanya. Lebih dari
   satu paket berarti jenjang yang sama, dan kalau tetap ganda tidak menebak.
   Jam selesai ruang mundur seperti `simpanJadwal`. Ulangan harian tidak ikut
   cadangan ini karena ruangnya milik guru.
6. **Tiap paket yang baru dimasuki menggantikan satu baris lama yang sejenis.**
   Sisanya masuk `keluar` dan jadi kartu kuning. Ruang yang jadi kosong
   dihapus, sama dengan Batalkan.
7. **Ganti kategori mapel ditanyakan dulu** di `Operator/Mapel.vue`, dari
   `jumlah_terjadwal` per mapel yang dihitung satu query di
   `MapelController::index`, karena satu salah pilih bisa mengeluarkan seluruh
   siswa mapel itu dari jadwal dan tidak kembali sendiri. Ganti ke Umum tidak
   ditanyakan karena tidak memindah siapa pun.
8. **Rinci jadwal tetap boleh menempatkan siswa yang tidak cocok,** tetapi
   karena tidak ada pengecualian, siswa itu ikut dipindah begitu agamanya,
   jurusannya, atau kategori mapelnya diubah.
9. `kabar` mengembalikan larik untuk `back()->with(...)`, tanpa kunci `pesan`
   kalau tidak ada yang perlu ditindaklanjuti. Tes memakai
   `assertSessionMissing('pesan')`, karena `assertSessionHas('pesan', null)`
   gagal untuk kunci yang tidak ada.

Siswa yang dulu agamanya kosong lalu diisi tanpa ikut ujian agamanya tidak
terdeteksi migrasi, karena tidak ada baris yang salah. Karena itu Ubah siswa
merapikan jadwal di tiap simpan, bukan hanya kalau agamanya berubah: siswa itu
cukup dibuka lalu disimpan sekali lagi.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan mapel dan
paket agama sementara di SMK Contoh yang sudah dihapus lagi: Citra diubah ke
Kristen lalu tertulis masuk daftar hadir Agama Kristen di ruang Joko, cetak
daftar hadir ruang itu memuat keduanya di lembar Agama Kristen, Siti diubah ke
Katolik tanpa jadwal pengganti memunculkan kartu kuning, dan ganti kategori
mapel memunculkan kartu tanya yang Batal-nya tidak mengubah apa pun. Migrasinya
sudah jalan di database laptop. Beta menjalankannya sendiri lewat `beta.bat`.

Tesnya di `tests/Feature/Operator/JadwalIkutSasaranTest.php`, sudah dibuktikan
merah di kode lama.

## Perubahan 29 November 2026: isi hari Jadwal ujian per mapel

**Malam harinya diganti tabel sesi per jenjang,** lihat bagian berikutnya.
Butir 1 dan 6 di bawah sudah tidak berlaku, sisanya tetap.

Pemilik produk minta isi kartu hari di Jadwal ujian dibuat per mapel supaya
ringkas, karena hari dengan 19 kelas dan beberapa mapel di jam yang sama
berisi puluhan baris ruang campur mapel. Dipilih dari dua pratinjau: **satu
baris per mapel yang diketuk untuk melihat ruangnya**. Ruang di bawah judul
mapel yang selalu terbuka tidak dipilih. PRD 7.4 sudah diperbarui. Tidak ada
migrasi.

Kartu hari yang dibuka sekarang: baris alat, kepala Sesi kalau jamnya lebih dari
satu (berisi hitungan "2 mapel · 3 ruang · 14 siswa", bukan nama mapel lagi),
lalu satu baris per mapel berisi titik warna, nama mapel, lencana keadaan, dan
"Kelas XI, XII · 3 ruang · 13 siswa · 2 belum ada pengawas". Dibuka, ruangnya
tampil dengan kolom yang sama seperti dulu, menjorok di bawah mapelnya. Hal
yang gampang rusak:

1. **Pengelompokannya di `susunJadwalHari`,** kunci `ujian` di tiap sesi,
   diuji `tests/js/jadwal.test.js`. `sesi.ruang`, angka hari, Ringkasan, dan
   `ujianDiSesi` tetap per ruang. Ruang tanpa siswa di butir mapel `null`
   paling akhir.
2. **Kelas dan siswa ruang di bawah satu mapel hanya milik mapel itu.**
   Datanya dari `isi[].kelas` dan `isi[].tingkat` di `SesiUjianController::index`,
   yang query kelasnya sekarang dikelompokkan per sesi, mapel, dan kelas. Kunci
   `kelas` ruang dijumlah dari situ. Masih dua query untuk semua jadwal.
3. **Ruang campur muncul di tiap mapelnya** dengan tulisan "Bersama ● Islam 9"
   dari `bersama`, karena token dan pengawasnya satu. Penanda "● Islam 17 ●
   Kristen 3" di baris ruang sudah diganti tulisan ini.
4. **Cari dicocokkan per pasangan ruang dan mapel** lewat `pasangan`, jadi cari
   Kristen tidak menampilkan ruang campur di bawah Agama Islam. Penyaring Belum
   ada pengawas tetap per ruang.
5. **Lipat baris mapel `lipatMapel`,** berkunci jam mulai dan mapel, mulai
   terlipat, dikosongkan bersama `lipat` begitu cari atau penyaring berubah,
   dan selama menyaring semuanya terbuka.
6. Batalkan tetap di kepala Sesi atau baris alat hari satu jam, dan tetap
   menanyakan paket mana kalau sesinya berisi lebih dari satu.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan dua sesi
uji sementara di SMK Contoh yang sudah dihapus lagi: baris mapel, ruang campur
Islam dan Kristen dengan tulisan Bersama, cari Kristen, mode gelap, dan tanpa
geser ke samping di HP. Tesnya di `tests/js/jadwal.test.js` dan
`SesiUjianTest`.

## Perubahan 29 November 2026: tabel sesi per jenjang di Jadwal ujian

Pemilik produk mengirim contoh desain "Jadwal Sesi · Kelas X · 4 sesi · 07:45 -
11:00 · 8 ruang" dan minta isi kartu hari mengikutinya. Ditanya satu hal dan
memilih **satu tabel per jenjang** di dalam kartu hari, seperti jadwal UAS yang
diumumkan sekolah per jenjang. Satu tabel per hari untuk semua jenjang tidak
dipilih. PRD 7.4 sudah diperbarui. Tidak ada migrasi. Kepala kartu hari yang
terlipat tidak berubah.

Isi kartu yang dibuka: baris alat berisi Cetak daftar hadir saja, lalu satu
tabel per jenjang berkepala "Kelas X" dengan "4 sesi · 07:45 - 11:00 · 4 ruang
· 8 siswa" dan keterangan warna mapel paralel, baris judul kolom Sesi dan waktu,
Mata pelajaran, Ruang, Siswa, lalu satu baris per sesi. Sel sesi berisi pil
Sesi N, jam, dan "45 menit · 2 mapel paralel". Tiap mapel satu baris yang
dibuka untuk melihat ruangnya. Baris "Jeda 15 menit · 10:00 - 10:15" di antara
sesi yang berjarak. Hal yang gampang rusak:

1. **Jenjangnya jenjang kelas siswa, bukan jenjang paket,** karena jenjang
   paket bisa kosong. `isi` tiap ruang satu butir per mapel per jenjang dari
   query kelas di `SesiUjianController::index`, yang memakai `leftJoinSub`
   kelas tahun aktif supaya siswa tanpa kelas tetap terhitung dengan jenjang
   kosong. Mereka dan ruang tanpa siswa masuk tabel Lainnya paling akhir.
2. **Pengelompokannya di `susunJadwalHari`, kunci `jenjang`,** diuji
   `tests/js/jadwal.test.js`. `sesi` per hari tetap untuk kepala kartu yang
   terlipat. Jam, lama, dan jeda tiap baris sesi dihitung dari ruang jenjang
   itu saja, jadi nomor sesi di tabel Kelas XII bisa mulai dari Sesi 4. Nomor
   sesinya tetap nomor sehari, `NomorSesi`.
3. **Warna titik satu peta per hari, `warna`,** dari mapel yang paralel di
   tabel manapun. Mapel yang tidak paralel tanpa titik dan diberi pengganjal
   `invisible` supaya namanya tetap segaris. `TITIK` enam warna tanpa hijau
   dan merah.
4. **Sel sesi dan Batalkan merentang semua baris lewat `rentangSesi`,**
   `grid-row-end: span N` dengan N jumlah mapel ditambah daftar ruang yang
   terbuka. Tanpa itu daftar ruang yang terbuka tidak duduk di bawah mapelnya.
   Di HP pembungkusnya `@3xl:contents`.
5. **Tombol mapel wajib `@3xl:w-auto`,** karena `w-full` menahan margin
   negatif `-mx-2` dan angka Ruang dan Siswa bergeser 16 piksel dari judul
   kolomnya. Diukur lewat browse sesudah dibetulkan: tepi kanan keduanya sama.
6. **Daftar ruang yang terbuka `@container` sendiri,** jadi kolom ruangnya
   mengikuti lebar kotaknya. Di 1366 kotaknya sekitar 620 piksel dan memakai
   susunan dua baris.
7. **Batalkan per jenjang:** `ujianDiSesi(daftar, sesi, tingkat)` hanya
   menawarkan paket jenjang itu atau paket tanpa jenjang, dari `tingkat` yang
   ditambahkan ke `paket` di server. Tombolnya sekunder seperti contoh, karena
   kartu tanyanya sudah merah.
8. **Bersama dari jenjang lain menyebut jenjangnya,** misalnya "Matematika XII
   2", karena ruang campur dua jenjang muncul di kedua tabel.
9. Judul kolom huruf biasa, bukan kapital seperti di contoh, sesuai Gaya
   Berwarna.
10. **Ruang dihitung lewat namanya dan siswa lewat nomornya,** di kepala
    tabel jenjang, kepala kartu hari, dan Ringkasan. Pemilik produk melihat
    "Kelas X · 5 sesi · 40 ruang · 719 siswa" padahal hanya 8 ruang dan
    sekitar 144 siswa, karena tiap ruang di tiap sesi adalah jadwal sendiri
    dan dulu dijumlah. Nomor siswanya `isi[].siswa_id` dari `json_agg` di query
    kelas yang sama, dan hari membawa `namaRuang` serta `idSiswa` untuk
    Ringkasan. Angka per sesi dan per mapel tetap jumlah biasa, dan "belum ada
    pengawas" tetap per ruang per sesi, karena tiap sesi butuh pengawasnya.

Diperiksa lewat browse di 1366 dan 360 piksel dan mode gelap di porta 8020
dengan data uji sementara di SMK Contoh yang sudah dihapus lagi: Kelas X empat
sesi dengan agama paralel dan jeda, Kelas XII dua sesi, ruang campur Matematika
X dan XII, mapel yang dibuka di tengah sesi, dan Batalkan di tabel Kelas X yang
hanya menawarkan Matematika Kelas X (kartu tanyanya ditutup lewat Kembali).
Tesnya di `tests/js/jadwal.test.js` dan `SesiUjianTest`.

## Perubahan 29 November 2026: pembagian ruang ketuk lalu pindahkan

Pemilik produk menilai Pembagian ruang di Jadwalkan ujian masih ribet: seret
dengan jari sulit, tiap ruang kartu tinggi bertombol Tambah kelas sehingga
halaman panjang, dan pindah ke ruang jenjang lain butuh empat langkah (Ruang
baru, jenjang, ruang, Tambah kelas). Dipilih dari dua pratinjau: **ketuk kelas
lalu pindahkan**, tetap dikelompokkan per ruang. Tabel satu baris per kelas
tidak dipilih. Menggantikan seret dan Tambah kelas 28 November 2026. PRD 7.4
sudah diperbarui. Server dan kiriman `simpanJadwal` tidak berubah, tidak ada
migrasi.

Isinya `Komponen/DaftarRuang.vue`: tombol sesi, satu tempat petunjuk yang
berganti jadi bilah pilihan, pita Belum dapat ruang, lalu `.daftar` satu baris
rapat per ruang (nama, jumlah, pensil, pil kelas). Pil adalah
`<button aria-pressed>`. Bilah berisi x, "2 kelas dipilih", Keluarkan, dan
Pindahkan. Pindahkan membuka lembar berisi sesi tujuan, tombol kelompok Ujian
ini, Sudah dijadwalkan, Kelas X, XI, XII, Lainnya, grid ruang, dan isian nama
ruang. Hal yang gampang rusak:

1. **Petunjuk dan bilah berbagi satu kotak `min-h-14`,** supaya pil yang
   diketuk tidak bergeser. Kotaknya baru `sticky top-20` selama ada yang
   dipilih. Menempel di atas, bukan di bawah, karena celah `kaki` di bawah
   1280 piksel sudah berisi Jadwalkan.
2. **Pilihan lembar dari `tujuanPindah` di `resources/js/jadwal.js`,** dibaca
   dari `papan[sesiTujuan]`, bukan sesi yang sedang dibuka, karena jadwal lain
   dan ruang kosong berbeda tiap jam. Diuji `tests/js/jadwal.test.js`.
   Mengetuk ruang langsung `masukkan(ids, ruang, sesi)`, lalu daftar ikut ke
   sesi tujuan.
3. **Ruang kelas lain dan nama yang diketik masuk sebagai `ruang:<nama>`,**
   ruang kosong kelas ujian ini sebagai id bagiannya, keduanya langsung lewat
   `rumah`. Karena itu `ruangTambahan`, `tambahan` di `papanSesi`, Ruang baru,
   dan `pindahSesi` sudah dibuang. Pindah sesi saja berarti memilih sesi
   tujuan di lembar lalu ruang yang sama.
4. **Ruang yang berisi semua kelas terpilih di sesi itu tertulis Sekarang di
   sini dan mati,** lewat `kelas` di tiap pilihan.
5. **Pilihan yang sudah tidak tampil dibuang lewat `terpilih`,** misalnya
   siswanya dilepas, supaya tidak ikut terpindah tanpa terlihat. Berganti sesi
   dan Esc mengosongkan pilihan. Esc tidak berlaku selama lembar terbuka atau
   nama sedang diganti.
6. **`keluarkan` di halaman menerima larik** dan mencatat riwayat sekali,
   jadi satu Urungkan mengembalikan semua kelas yang dikeluarkan sekaligus.
7. **Judul ruang tidak ditulis "Ruang Ruang 2"** untuk nama yang sudah
   diawali Ruang.
8. **Seret hanya dengan tetikus,** lewat `pointerType === 'mouse'` di
   `tekan`, pilihan saya yang disetujui pemilik produk di hari yang sama.
   Seret jari sudah ditolak karena ribet, dan dropdown per kelas ditolak
   karena sama dengan lembar Pindahkan tetapi tanpa pilahan jenjang dan
   membuat baris tinggi. Pil terpilih membawa semua kelas terpilih. Tujuannya
   baris ruang di daftar (`data-ruang`) dan pita Belum dapat ruang kalau sudah
   ada isinya. Ruang yang tidak tampil di daftar tetap lewat lembar.
9. **Pita Belum dapat ruang tidak dimunculkan selama menyeret,** dan sorotan
   tujuan ada di dalam baris `.daftar`, karena apapun yang muncul atau
   bergeser saat seret dimulai memindahkan baris di bawah penunjuk.
10. **Klik yang menyusul seret diabaikan** lewat `baruDiseret`, yang dibuang
    `setTimeout` sesudahnya karena klik tidak menyusul kalau dilepas di luar
    pil asalnya.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 sebagai operator
SMK Contoh dengan paket 21 tanpa menyimpan: pilih dua kelas, pindah ke ruang
X TKJ 1 lewat tombol Kelas X, Keluarkan, Esc, dan Urungkan, tanpa geser ke
samping di HP. Seret dengan tetikus tiruan ke ruang lain, ke Belum dapat
ruang, dan dua kelas terpilih sekaligus, lalu sentuhan yang tidak menyeret.
Pindah ke Sudah dijadwalkan dan pilihan sesi tujuan baru lewat tes. Seret
dengan tetikus sungguhan belum dicoba. Tesnya di `tests/js/jadwal.test.js`.

## Perubahan 29 November 2026: tabel kelas kali jam dan kata Sesi diganti jam

Pemilik produk masih sulit membedakan jadwal antar kelas di daftar Jadwal
ujian. Ditanya bagian mana dan memilih tiga: tabel antar jenjang mirip, sesi
dan mapel bercampur, dan tidak terlihat kelas mana ujian apa. Dari tiga
pratinjau ia memilih **tabel kelas kali jam** (kartu per kelas dan tetap per
sesi tidak dipilih), dengan syarat **kata Sesi diganti jamnya saja, di semua
tempat**. Jam ke-1 dan Gelombang ditawarkan dan tidak dipilih. Ini membatalkan
keputusan 16 November 2026 bahwa sebutannya Sesi. PRD 7.4 sudah diperbarui.
Tidak ada migrasi.

**Tabel kelas kali jam** di kartu hari `Operator/SesiUjian.vue`, satu per
jenjang. Sejak 2 Desember 2026 kerangka tabelnya di `Komponen/TabelKelasJam.vue`
dan barisnya dari `App\Support\BarisJadwal`, dipakai juga beranda Pengawasan. Kepala jenjang pita `bg-merek-700` bertulisan putih. Kolom pertama
kelas beserta jumlah siswanya, lalu satu kolom per jam mulai berisi jam, lama,
jeda sebelumnya, dan Batalkan. Sel berisi `Komponen/SelJadwal.vue`: mapel
bertitik warna kalau paralel, ruang, Belum ada pengawas, dan lencana keadaan
kecuali Terjadwal, masing masing tautan ke rincian ruang. Di bawah 768 piksel
wadah tiap kelas satu kartu berisi jam yang ada ujiannya, dan Batalkan per jam
di bawah kartu. Baris mapel yang dibuka, `lipatMapel`, `rentangSesi`, dan
`kolomBaris` sudah dibuang. Hal yang gampang rusak:

1. **Datanya kunci `kelas` di tiap tabel jenjang `susunJadwalHari`,** satu
   baris per kelas urut nama, `sel` berkunci `jadwal.mulai` kolomnya. Kelas
   yang dibagi dua ruang atau satu kelas dua agama mendapat dua isi di satu
   sel. Ruang tanpa kelas masuk baris tanpa nama (Tanpa kelas). Diuji
   `tests/js/jadwal.test.js`. `sesi[].ujian` tetap dihasilkan untuk
   `ujianDiSesi` dan tesnya.
2. **Templat kolom lewat `kolomTabel`** sebagai style, karena jumlah kolomnya
   ikut jumlah jam. Baris memakai `display: contents` dengan `role`
   table, row, columnheader, rowheader, cell.
3. **`siswa` kelas adalah isi terbesar di satu jam,** bukan jumlah semua jam.
4. **Dibuat rapat di hari yang sama** atas permintaan pemilik produk. Pita
   jenjang satu baris, kepala kolom jam satu baris, kelas ditulis `XII DKV 1 · 5`.
   `SelJadwal` menerima `kelas` dan hanya menulis ruang kalau namanya bukan
   nama kelas itu ("di Lab 1"). Ruang tanpa pengawas titik `bg-amber-500`
   dengan `sr-only`, dan titik yang sama di depan hitungan di pita sebagai
   keterangannya. Tiap isi sel tetap `min-h-11`.
5. **Batalkan ujian satu tombol di pita jenjang,** bukan di tiap kolom jam.
   `mulaiBatal(tabel)` mengumpulkan `ujianDiSesi` per jam yang `bolehBatal`
   ke kartu `pilihBatal` berkelompok jam, dan langsung ke `tanya` kalau hanya
   satu ujian. Di kartu sempit angka pita turun ke baris kedua lewat
   `@max-3xl:order-last` supaya tombol sebaris dengan judul.
6. **Sel berisi lebih dari satu mulai tertutup,** permintaan pemilik produk
   di hari yang sama. `SelJadwal` menggambar satu tombol ringkas
   `aria-expanded`: mapel berbeda, "· 2 ruang" atau "· 2 bagian", titik
   kuning kalau salah satunya belum dijaga, dan lencana berjalan, waktu habis,
   atau ditutup kalau semuanya ditutup. Diketuk membuka tautan tiap bagian.
   Keadaannya `ref` lokal per sel, tidak diingat. Nama kelas dan jam di HP
   rata atas supaya sejajar dengan baris pertama sel yang dibuka.
7. **Malam hari yang sama pita biru jenjang diganti tab,** karena pemilik
   produk menilainya kuno dan memilih dari tiga pendekatan baru (lencana
   jenjang di kolom kiri dan kotak bergaris kiri warna tidak dipilih). Kartu
   hari yang dibuka berisi tombol X, XI, XII berangka siswa, meniru tombol
   jenjang Jadwalkan ujian, lalu satu baris ringkasan jenjang itu bersama
   Cetak daftar hadir dan Batalkan ujian, lalu satu tabel saja. Pilihannya
   `jenjangDipilih` berkunci tanggal, dikosongkan bersama `lipat` begitu cari
   atau penyaring berubah, dan `tabelTampil` jatuh ke jenjang pertama kalau
   jenjang pilihan tersaring keluar. Hari satu jenjang tanpa tombol, nama
   jenjangnya ditulis di depan ringkasan. Butir 5 tetap, hanya tombolnya
   pindah ke baris ringkasan.
8. **Sel tidak menulis nama ruang sama sekali,** permintaan pemilik produk
   yang sama. Prop `kelas` di `SelJadwal` sudah dibuang. Ruangnya terbaca di
   rincian jadwal lewat tautan sel.
9. **Kepala kolom jam dua baris:** rentang jam di atas, lalu lama ujian dalam
   menit saja (`text-sm`) di bawahnya, tanpa jeda. Sempat satu baris
   "07:30 - 09:00 · 90 menit", lalu di hari yang sama pemilik produk minta
   lama ujiannya turun karena di kolom sempit terpotong jadi "45 m...".
   Sejak 15 Desember 2026 kepalanya `slate-50` bertulisan abu seperti
   `.kepala-tabel`, membatalkan latar `merek-50` 29 November 2026.
10. **Jumlah siswa kelas kecil di bawah nama kelas,** "2 siswa", di tabel dan
    kartu HP, permintaan yang sama. Menggantikan "XII DKV 1 · 5" di butir 4.
    Kepala baris tetap `min-h-11`.

**Kata Sesi diganti jam** di Jadwalkan ujian (`labelJam`: Pukul 07:30, Tambah
jam, hitungan jam mulai), tombol jam di `DaftarRuang.vue`, beranda Pengawasan,
link bersama `Jaga.vue`, Salin semua token (`token.js`), halaman dan laporan
Simulasi (kunci `pukul` di `SimulasiSekolah::laporan`), dan kertas daftar
hadir (baris Sesi dibuang, Pukul naik ke samping Mata pelajaran). Yang
sengaja tetap:

1. **`NomorSesi` dan kunci `nomor_sesi` tetap,** untuk mengurutkan dan
   menyaring ruang ulangan harian. Di kode sebutannya tetap sesi.
2. **Buka sesi, Tutup sesi, dan Sesi dibuka tetap,** karena artinya membuka
   dan menutup satu ruang, bukan nomor jam.
3. ~~Nama paket simulasi tetap berakhiran `· Sesi 1` dan `· Sesi 2`.~~ Sejak
   30 November 2026 simulasi satu jam dan akhiran itu dibuang.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan empat ruang
uji sementara di SMK Contoh yang sudah dihapus lagi: tiga tabel jenjang
berpita, kelas X yang duduk di ruang XII, dua kolom jam di Kelas XII, kartu per
kelas di HP tanpa geser ke samping, kertas daftar hadir tanpa Sesi, dan
Jadwalkan ujian dengan dua jam. Versi rapat diperiksa lagi dengan ruang Lab 1
dan satu ruang berpengawas: tabel satu kelas di 1366 turun dari sekitar 290
jadi 147 piksel, dan kartu Batalkan ujian berkelompok jam ditutup lewat
Kembali tanpa membatalkan. Tesnya di `tests/js/jadwal.test.js`,
`token.test.js`, dan `DaftarHadirTest`.

## Perubahan 29 November 2026: nama berkas unduhan simulasi

Atas permintaan pemilik produk, berkas yang diunduh dari simulasi menyebut
simulasi di namanya, supaya kartu latihan tidak tertukar dengan kartu
sungguhan di folder Unduhan atau grup WA. Tidak ada migrasi.

| Unduhan | Nama di simulasi |
| --- | --- |
| Kartu ujian | Kartu simulasi UTS XII DKV 1 |
| Akun guru | Akun guru simulasi SMK Contoh |
| Daftar hadir | Daftar hadir simulasi X DKV |
| Daftar nilai guru | Daftar nilai simulasi ... |
| Rapor wali kelas | Rapor simulasi XII DKV 1 |
| Laporan gladi | Laporan simulasi SMK Contoh |
| Rekap nilai Excel | Rekap_Nilai_Simulasi_... |
| Unduh soal Excel | Soal_Pilihan_Ganda_Simulasi_... |
| Data sekolah | Data simulasi SMK Contoh.xlsx |

Hal yang gampang rusak:

1. **Nama PDF datang dari `<title>` halaman cetak,** karena Simpan sebagai PDF
   di browser memakainya. Yang diubah hanya `<title>`, bukan isi kertas.
2. **Satu penanda `Sekolah::adalahLatihan()`,** dipakai juga `KartuController`,
   `StafController::tampilkanAkun`, dan `PengaturanController`. Unduhan atau
   halaman cetak baru wajib ikut menyebut simulasi untuk sekolah latihan.
3. **Data sekolah memakai nama sekolah asli,** karena sekolah latihan bernama
   "Latihan · ...".
4. Template kosong siswa, guru, mapel, dan soal tidak berubah, karena isinya
   sama di mana pun. Berkas sekolah sungguhan tidak berubah satu huruf.

Tesnya `test_nama_berkas_unduhan_simulasi_menyebut_simulasi` di `SimulasiTest`.

## Perubahan 29 November 2026: audit ketujuh

Pemilik produk minta seluruh aplikasi diperiksa: bug, celah keamanan, query dan
kode yang boros, dan apa saja yang membuat lambat. Yang dibaca utuh seluruh
diff server sesudah audit keenam (commit `8d006dd`, 36 commit), ditambah
penyisiran seluruh aplikasi: SQL mentah, `v-html` dan `{!! !!}`, penyimpanan
massal dari kiriman utuh, jalur panas mesin ujian dan pengawas, indeks, dan
ukuran berkas build. **Tidak ada celah keamanan baru.** Tiap perbaikan dimulai
dari tes yang merah di kode lama. Tidak ada migrasi.

**1. Ruang terakhir tidak lagi terbaca dari jadwal susulan.** Dulu
`ruangTerakhir` mengambil ruang UTS atau UAS terakhir tiap siswa apa adanya.
Sesudah UTS, dua siswa X DKV absen 7 dan 22 ikut susulan di Ruang Susulan,
lalu saat UAS dijadwalkan kelasnya terbaca dibagi dua ruang dan siswa absen 30
ditaruh di Ruang Susulan. Siswa Kristen yang duduk di ruang lain untuk ujian
agama membuat hal yang sama. Hal yang gampang rusak:

1. **`ruangTerakhir` hanya membaca ujian mapel umum, dan hanya jam yang
   diikuti paling sedikit seperempat kelas siswa itu.** Jumlah anggota kelas
   tahun ajaran aktif lewat subquery `u`, jumlah sekelas di jam itu lewat
   `count(*) over (partition by ak.kelas_id, s.jadwal_mulai)`, lalu
   `distinct on (siswa_id)` di luar, tetap satu query. Seperempat, bukan
   separuh, supaya kelas yang dibagi dua ruang di jam berbeda tetap teringat.
   Kelas kecil dua siswa dengan satu siswa di ujian lain tetap terhitung,
   tesnya `test_layar_jadwalkan_membawa_ruang_terakhir_tiap_siswa`.
2. **`susunanTerakhir` hanya membagi kelas kalau absen tiap ruangnya
   berurutan,** yaitu absen terkecil tiap ruang lebih besar dari absen
   terbesar ruang sebelumnya. Yang tercecer, misalnya diatur sendiri di rincian
   jadwal, utuh di ruang yang paling banyak siswanya.
3. Akibat yang diterima: susunan ruang ujian agama atau jurusan tidak diingat
   untuk ujian agama atau jurusan berikutnya. Paketnya mulai dari ruang kelas
   seperti biasa.

**2. Kunci penjadwal lepas sesudah 10 menit.** `ujian:tutup-sesi-lewat` dan
`ujian:buka-ruang-sendiri` memakai `withoutOverlapping(10)`,
`ujian:cadangan-telegram` `withoutOverlapping(120)`. Bawaannya 1440 menit.
Laravel melepas kunci kalau prosesnya dihentikan baik baik (butuh pcntl),
tetapi tidak kalau mati paksa: listrik padam, kehabisan memori, atau jendela
penjadwal di laptop beta yang ditutup tepat saat perintah jalan, karena
Windows tanpa pcntl. Dulu sehari penuh ruang yang lewat tidak ditutup, koreksi
esai dan rilis nilai tertahan, dan ruang sekolah tanpa pengawas hanya terbuka
lewat layar Pengawasan operator. Pemantau server tidak melihatnya, karena tanda
penjadwal tetap disentuh. Perintah baru yang tiap menit memakai
`withoutOverlapping` wajib diberi angka juga.

**3. Alamat sekolah satu batas untuk operator dan superadmin.** Dulu superadmin
menulis alamat di kotak dua baris tanpa batas, sedangkan operator di isian satu
baris 100 huruf. Alamat panjang membuat Simpan tampilan ditolak walaupun yang
diganti hanya warna, dan alamat dua baris tampil menempel lalu tersimpan
menempel begitu disunting. Sekarang `max:255` di `TampilanRequest`,
`SekolahBaruRequest`, dan `UbahSekolahRequest`, dan keduanya `textarea`
`maxlength="255"`. Kop daftar hadir tetap satu baris.

**4. Jadwal ikut agama tidak memakai ruang yang jamnya sudah lewat.**
`JadwalSiswa::ikutiSasaran` dan `ikutiSasaranSemua` memeriksa
`jadwal_selesai > now()` di keempat pembacaan ruang, sama dengan `sudahIkut`.
Dulu ruang kemarin yang tidak pernah dibuka bisa dipilih sebagai ruang teman
sekelas, dengan kabar daftar hadir yang sudah tidak berguna.

Dicatat dan tidak diubah:

1. Beranda Pengawasan operator membaca daftar lengkap semua siswa hari itu
   hanya untuk angka per ruang, kira kira 0,15 detik tiap 30 detik. Sengaja
   satu pintu dengan papan pantau.
2. Aturan `exists` per siswa di Jadwalkan ujian, sekitar 200 query, di bawah
   0,1 detik.
3. Tiap kiriman jawaban menulis satu baris `sessions`, bawaan sesi Laravel.
4. Batas bawah browser nyata Chrome 99, karena CSS Tailwind 4 memakai
   `@layer`. `.at()` (Chrome 92) dan `structuredClone` (98) jadi tidak
   menurunkannya.
5. **Uji beban belum diulang sejak HP mengirim tiap 5 detik (18 November).**
   k6 belum terpasang di laptop, dan ujinya harus ke server tanpa data
   sungguhan. Pemilik produk yang memutuskan kapan.

Tesnya di `SesiUjianTest`, `tests/js/jadwal.test.js`, `TutupSesiLewatTest`,
`TanpaPengawasTest`, `CadanganTelegramTest`, `TampilanTest`,
`BanyakSekolahTest`, dan `JadwalIkutSasaranTest`.

## Perubahan 30 November 2026: simulasi satu jam

Pemilik produk minta simulasi tidak lagi dua jam per kelas, supaya pengawas
tidak bingung link mana yang dipakai dan kapan ganti. Dipilih **satu jam saja
tanpa pilihan**. Sakelar jam kedua yang mati sebagai bawaan ditawarkan dan
tidak dipilih. PRD 7.13 sudah diperbarui. Tidak ada migrasi.

Tiap kelas sekarang satu ruang di jam mulai yang diisi operator, satu paket UTS
bernama `UTS - Pengetahuan Umum - XII DKV 1` tanpa akhiran `· Sesi N`, dan satu
link pengawas. Hal yang gampang rusak:

1. **`SimulasiSekolah::SOAL` satu set,** berisi `soal` dan `cerita` langsung,
   bukan larik dua set. Set kedua (Sumpah Pemuda dan cerita pizza) dan
   `JEDA_SESI_MENIT` sudah dibuang.
2. **Simulasi yang sudah ada tetap dua jam sampai Ulangi ujian ditekan,**
   karena Ulangi membuang semua ruang lalu membuat ulang. Karena itu halaman
   Simulasi, laporan, dan hitungan siswa berbeda di `laporan` tetap generik
   terhadap jumlah jam. Jangan menyederhanakannya jadi satu jam.
3. **Tombol Salin link ruang di HP menulis Salin** kalau jamnya satu, dan
   jamnya kalau lebih dari satu.

**Jam selesai simulasi dipilih operator** di hari yang sama, misalnya 07.00
sampai 08.00 dengan durasi 30 menit. Pemilik produk memilih isian Jam selesai
di samping Jam mulai (isian lama simulasi dalam menit tidak dipilih), dan
siswa yang mulai terlambat **tetap mendapat durasi penuh**: Siti yang mulai
07.50 selesai 08.20, hanya tidak bisa mulai sesudah 08.00. Dipotong di 08.00
tidak dipilih. Aturan itu sudah jalan tanpa kode baru lewat
`PesertaUjianAktif::masihBisaMulai` dan `sampai_jam_sesi` yang false. Ini bukan
kelonggaran diam diam yang ditolak 29 November, karena jamnya terlihat dan
dipilih operator. Hal yang gampang rusak:

1. **`jam_selesai` nullable** di `UlangiSimulasiRequest::aturanUjian`, dan
   kosong berarti sama dengan durasi, supaya halaman lama yang masih terbuka
   dan tes lama tetap jalan.
2. **Paling cepatnya diperiksa `SimulasiController::jadwal`,** bukan Form
   Request, karena butuh jam mulai dan durasi yang sudah lolos. Jam selesai
   dipasang di tanggal jam mulai, jadi simulasi tidak bisa melewati tengah
   malam.
3. **Jam selesai terisi sendiri di layar** lewat `ikutiJamSelesai`. Sesudah
   operator mengubahnya, jaraknya dari jam mulai disimpan di `lamaBuat` atau
   `lamaUlang`, jadi menggeser jam mulai ikut menggeser jam selesai. Isian
   Ulangi mulai dari `latihan.lama` di `SimulasiSekolah::ringkasan`.
4. **Masuk terlambat di Laporan gladi tetap dihitung dari jam mulai ruang,**
   jadi simulasi sejam bisa menandai banyak siswa terlambat. Belum ditanyakan.

Tesnya di `SimulasiTest`.

## Perubahan 30 November 2026: kelas dan ruang urut dari jenjang terkecil

Pemilik produk mengirim tangkapan tab Gladi simulasi di server yang menaruh
XI LAYKES A sesudah XII TLM, dengan pesan "selalu biasakan diurut dari kelas
yang terkecil". Dipilih: dibetulkan di semua tempat, bukan simulasi saja. Lalu
"dan bisa di sort juga": operator bisa memilih urutan sendiri di tiga layar.
Tidak ada migrasi.

**Penyebabnya urutan database server.** PostgreSQL server mengurutkan nama
tanpa memedulikan spasi, jadi `orderBy('nama')` membaca "XI LAYKES A" sebagai
"XILAYKESA" dan menaruhnya sesudah "XIITLM". Database laptop memakai urutan C
(`datcollate = C`), jadi X, XI, XII kebetulan benar di laptop dan tes tidak
pernah menangkapnya. Hal yang gampang rusak:

1. **Daftar kelas wajib `orderBy('tingkat')->orderBy('nama')`.** Dibetulkan di
   `KartuController::kelasBersiswa` (Cetak semua kartu), kelas simulasi di
   `SimulasiController` dan `SimulasiSekolah`, kolom Wali kelas tabel Guru dan
   akun guru simulasi di `StafController`, kelas wali di menu Nilai guru, dan
   relasi `PaketUjian::kelas()`.
2. **Daftar ruang lewat `App\Support\UrutKelas::ruang`,** sesudah `get()`,
   karena nama ruang tidak punya kolom jenjang. Jenjangnya dibaca dari awal nama
   lewat `ImporSiswa::tingkatDariNama`, lalu nama dibandingkan natural, dan
   ruang tanpa jenjang seperti Lab 1 paling akhir (`UrutKelas::banding`).
   Dipakai ringkasan dan laporan simulasi, beranda Pengawasan, pil ruang Semua
   siswa hari ini, cetak daftar hadir sehari, link pengawas bersama, kelompok
   Sudah dijadwalkan dan usulan nama ruang di Jadwalkan ujian.
   `SesiUjianController::index` sengaja tidak ikut, karena layar Jadwal ujian
   mengurutkan sendiri per jenjang.
3. **Tes urutan memakai kelas "9 A" dan "10 A",** yang di urutan C pun salah
   ("10 A" lebih dulu) kalau hanya diurut nama. Tes yang memakai X, XI, XII
   lulus di laptop walaupun kodenya salah. Kelima tes baru sudah dibuktikan
   merah dengan membalik perbaikannya.
4. Layar Vue tidak perlu diubah: `localeCompare` tidak mengabaikan spasi.

**Kotak Urutkan** (`Komponen/PilihUrutan.vue`) di tab Gladi dan Laporan
simulasi dan beranda Pengawasan, hanya kalau ruangnya lebih dari satu.
**Beranda Pengawasan tidak lagi punya kotak ini sejak 2 Desember 2026,**
karena kartunya diganti tabel kelas kali jam, lihat bagian sisi pengawas
dirancang ulang di akhir berkas. Pilihan
pemilik produk: Kelas, Keadaan ruang, Perlu perhatian (jumlah siswa tidak
dipilih). Logikanya `resources/js/urutRuang.js`, diuji
`tests/js/urutRuang.test.js`. Hal yang gampang rusak:

1. **Kelas terkecil berarti urutan server apa adanya,** kelas terbesar membalik
   jenjang dengan nama tetap urut, dan ruang tanpa jenjang paling akhir di
   kedua arah. Keadaan: berjalan, waktu habis, belum dibuka, ditutup.
2. **Perlu perhatian berupa larik yang dibandingkan berurutan.** Gladi dan
   beranda Pengawasan: terputus ditambah terkunci, lalu ruang yang belum ada
   pengawas (hanya kalau mode pengawas menyala dan ruang belum ditutup).
   Laporan: jumlah siswa ruang itu di daftar perlu diperhatikan.
3. **Data tambahan dari server tanpa query baru:** `tingkat` tiap ruang,
   `keadaan` dan `perhatian` di ruang laporan (`keadaanRuang` dipakai Gladi dan
   Laporan), dan `terkunci` tiap ruang di beranda Pengawasan dari
   `KeadaanPeserta::daftar` yang sudah dibaca.
4. **Pengurutan stabil,** jadi yang setara tetap urut kelas terkecil. Di Gladi
   dan Laporan yang diurutkan isi tiap jam, satu pilihan untuk kedua tab.
   Pilihannya tidak diingat antarhalaman.
5. Di beranda Pengawasan kotaknya hanya untuk operator (`bisaCari`), karena
   guru dan pengawas tidak menerima angka ruangnya.

Tesnya di `tests/Unit/UrutKelasTest.php`, `SimulasiTest`, `SiswaKartuTest`,
`DaftarHadirTest`, `HariIniTest`, `JagaTest`, dan `tests/js/urutRuang.test.js`.

## Perubahan 30 November 2026: nomor daftar hadir ikut buku absen

Pemilik produk membagi satu kelas ke dua ruang di absen 15, lalu daftar hadir
ruang pertama hanya sampai 14. Ujiannya mapel agama atau jurusan. Hitungannya
ternyata benar: Bagi kelas menghitung baris buku absen seisi kelas (27
November 2026), dan satu siswa di baris itu ujian mapel lain di lembar
sendiri. Yang salah nomornya, karena tiap lembar bernomor ulang dari 1.
Pemilik produk memilih **hitungan tetap seisi kelas** (absen dihitung dari
siswa ujian itu saja tidak dipilih) dan **nomor di kertas dan HP pengawas ikut
baris buku absen**: Budi baris 7 yang Kristen tetap nomor 7 di lembar Agama
Kristen, lembar Agama Islam melompat dari 6 ke 8, dan ruang kedua mulai 16.
Tetap 1 sampai 14 dengan layar yang menyebut jumlah aslinya tidak dipilih.
PRD 7.4 dan 11.4 sudah diperbarui. Tidak ada migrasi.

Pertanyaan pertama tentang arti absen tidak dipahami ("Masih belum paham
saya"). Yang berhasil: buku absen X FARMASI A berisi 30 nama dengan Budi
Kristen di baris 7, lalu pratinjau daftar hadir kedua pilihan.

Penyebab kedua ikut ditutup. Absen di Jadwalkan ujian dan menu Siswa dulu
diurutkan database lewat `orderBy('nama')`, sedangkan daftar hadir memakai
`strnatcasecmp`. Database laptop dan beta berurutan C (ANDI sebelum Ahmad) dan
database server mengabaikan spasi, jadi baris yang diketik operator bisa lain
dari nomor di kertas walaupun jumlahnya benar.

Satu pintunya `App\Support\AbsenKelas`. Hal yang gampang rusak:

1. **Satu pembanding untuk empat tempat:** menu Siswa
   (`SiswaController::siswa`), absen di Bagi kelas (`urut` di
   `SesiUjianController::jadwalkan`), daftar hadir kertas
   (`SesiController::lembarRuang`), dan HP pengawas (`KeadaanPeserta::daftar`).
   `urutkan` untuk siswa satu kelas dari relasi `Kelas::siswa` beserta pivot,
   `nomor` untuk peta `[kelas_id => [siswa_id => baris]]`. Jangan mengurutkan
   anggota kelas lewat database lagi di tempat yang menyebut absen.
2. **Barisnya dari seisi kelas,** termasuk siswa yang ujiannya lain dan siswa
   yang tidak aktif, sama dengan `urut` di Jadwalkan ujian.
3. **Absen di HP hanya lewat `denganAbsen`** di `KeadaanPeserta::daftar`, yang
   hanya dinyalakan alamat `pantau`. Beranda Pengawasan, Semua siswa hari ini,
   Cari peserta, dan simulasi tidak bertambah query. Selama `denganAbsen`,
   siswa di keadaan yang sama urut kelas lalu absen.
4. **`nomorUrut` di `resources/js/hadir.js` membaca `absen` dari server,**
   tidak menghitung sendiri. Siswa tanpa kelas di tahun ajaran sesi tidak
   bernomor di HP maupun di kertas.
5. **Kertas menulis `absen` di kolom Nomor dan kotak tanda tangan.** Selang
   seling kiri kanan tetap dari `$loop->odd`, jadi nomor di kotak kiri tidak
   selalu ganjil. Takaran A4 tidak berubah.
6. Nomor absen kelas yang berlubang, misalnya 1, 2, 4, tetap dibaca sebagai
   baris ketiga, sama dengan kotak Bagi kelas. Menu Siswa masih menulis kolom
   nomor absen apa adanya atau strip.

Tesnya di `DaftarHadirTest`, `SesiUjianTest`, `SiswaKartuTest`, dan
`tests/js/hadir.test.js`. Kelima tes baru sudah dibuktikan merah di kode lama.

## Perubahan 30 November 2026: Pulihkan ruang

Pemilik produk melaporkan guru yang salah memilih ruang lewat link pengawas,
membuka sesinya, lalu menutupnya, sehingga guru yang seharusnya mengawasi
ruang itu tidak bisa masuk lagi. Buka lagi milik operator sudah ada sejak 9
Oktober, tetapi ruangnya tetap dipegang guru yang salah, ruang yang ditutup
hilang dari link bersama, dan daftar hadirnya tetap centang guru yang salah.
PRD 7.4 butir 3 sudah ditambah. Tidak ada migrasi.

Perumpamaan untuk pemilik produk: kunci ruang dipegang guru yang salah lalu
pintunya dikunci. Operator mengambil kuncinya, membuka pintunya, dan menaruh
kuncinya lagi di meja piket.

Satu pintunya `App\Support\PulihkanRuang`, alamatnya
`POST /pengawas/sesi/{sesi}/pulihkan` (`SesiController::pulihkan`,
`PulihkanRuangRequest`, operator saja lewat `bolehBukaLagi`), kartunya
`Komponen/PulihkanRuang.vue` di beranda Pengawasan dan papan pantau. Tiga
bentuk menurut `PulihkanRuang::mode`:

1. **ulang**, ruang ditutup tanpa siswa yang mulai: kembali `terjadwal`, token
   kosong, `hadir`, `sampai_jam_sesi`, dan `dari_rumah` semua peserta false.
   Pengawas yang benar mencentang daftar hadirnya sendiri lalu Buka sesi.
2. **buka_lagi**, ruang ditutup yang sudah dikerjakan: lewat `BukaRuang::buka`,
   daftar hadir lama, token baru, sama dengan Buka lagi.
3. **lepas**, ruang yang belum ditutup: hanya pengawasnya, token tetap.
   Tombolnya bertulisan Lepas pengawas.

Hal yang gampang rusak:

1. **Pengawas dilepas sebagai bawaan,** lewat sakelar di kartu
   (`kosongkan_pengawas`, bawaan true). Yang ditulis `pengawas_id` dan
   `perangkat_pengawas` null, sama dengan `JagaController::lepas`.
   `kunci_pengawas` tidak disentuh, jadi link per ruang yang sama bisa dipakai
   pengawas yang benar. Ruang ulangan harian tidak pernah dilepas.
2. **Ruang yang belum dikerjakan dan jam selesainya lewat tidak dipulihkan,**
   karena siswanya ditahan `PesertaUjianAktif::masihBisaMulai`. Pesannya
   `PulihkanRuang::PESAN_LEWAT`.
3. **`SesiUjian::sudahDikerjakan`** menggantikan method privat di
   `Operator\SesiUjianController`, dipakai juga ubah dan hapus jadwal.
4. **Beranda mengirim `ditutup_awal`, `sudah_mulai`, dan `pulihkan`** dari
   `KeadaanPeserta::daftar` yang sudah dibaca, tanpa query baru. Ruang
   ulangan dikenali lewat nomor sesinya yang kosong. Lencana kuning Ditutup
   lebih awal berarti ditutup sebelum `jadwal_selesai`.
5. **Papan pantau menghitung bentuknya sendiri** dari daftar siswa dan
   `sesi.selesai_pada`, karena status ruang di sana berganti tanpa memuat
   ulang. Aturannya kembar dengan `PulihkanRuang::mode`, server tetap yang
   memutuskan. Tombol Buka lagi di kartu Sesi sudah ditutup sudah diganti
   Pulihkan ruang. Alamat `buka` untuk ruang ditutup tetap diterima untuk papan
   lama yang masih terbuka.
6. **Tab Gladi simulasi lewat alamat sendiri,**
   `POST /operator/simulasi/ruang/{sesi}/pulihkan`
   (`SimulasiController::pulihkan`, `PulihkanRuangSimulasiRequest`), ditambah
   pemilik produk di hari yang sama karena menu Simulasi masih sama saja.
   Ruang latihan milik sekolah latihan, jadi `bolehBukaLagi` menolak operator
   asli. Penjaganya: ruangnya wajib milik sekolah latihan operator itu, selain
   itu 404, dan operator latihan 404 lewat `SimulasiController::latihan`.
   `SimulasiSekolah::ringkasan` mengirim `ditutup_awal`, `sudah_mulai`, dan
   `pulihkan` tiap ruang tanpa query baru. `keadaan` sengaja tidak diganti,
   karena teksnya dipakai urutan, Laporan, dan penyegaran tab Gladi.
   `PulihkanRuang.vue` menerima prop `alamat`. Akun Operator Latihan yang masuk
   lewat `/latihan-{id}` memakai beranda Pengawasan seperti sekolah biasa.

Diperiksa lewat browse di 360 piksel (beranda, bentuk ulang) dan 1366 piksel
(papan pantau, bentuk buka lagi) di porta 8020 dengan ruang uji SMK Contoh
yang sudah dihapus lagi. Bentuk lepas baru lewat tes. Tesnya di
`tests/Feature/Pengawas/PulihkanRuangTest.php` dan `IsolasiSekolahTest`,
sudah dibuktikan merah di kode lama.

## Perubahan 30 November 2026: jendela melayang dan salin teks

Pemilik produk menemukan siswa membuka Google di jendela kecil yang melayang di
atas soal, lalu menyalin teks soal dan Google langsung terbuka. Penyebabnya:
kunci keluar halaman hanya punya dua pemicu, halaman tersembunyi dan lepas
layar penuh, padahal jendela melayang membiarkan halaman ujian tetap terlihat
dan tetap layar penuh. Teks soal juga bisa dipilih, dan menekan lama teks di
Chrome Android langsung membuka panel pencarian Google (Touch to Search) di
dalam Chrome sendiri tanpa pindah aplikasi. PRD 9.3, 11.2, dan 12 sudah
diperbarui. Server tidak berubah, tidak ada migrasi, alamat API tetap tujuh.

Halaman web tidak bisa melarang HP membuka jendela melayang, hanya tahu. Begitu
tahu, soalnya hilang dan pengawas dikabari lewat `catatKeluar` yang sama.
Aplikasi pengunci layar khusus tetap tidak dibuat (PRD 13).

**Pencegahan di `Pages/Siswa/Ujian.vue`:** akar halaman `tanpa-salin
print:hidden` dan `translate="no"`, pendengar `tolakSalin` di `document` untuk
`copy`, `cut`, `contextmenu`, `dragstart`, kotak esai `@paste.prevent
@drop.prevent`, dan `<meta name="google" content="notranslate">` di
`app.blade.php`. Hal yang gampang rusak:

1. **`.tanpa-salin` wajib mengembalikan `input` dan `textarea` ke
   `user-select: text`,** kalau tidak iPhone menolak mengetik di sana.
2. **`tolakSalin` melewati `input`,** supaya kotak token di layar terkunci
   tetap bisa ditempel dan ditekan lama. Kotak esai tetap menolak tempel lewat
   `@paste.prevent`.
3. **`translate="no"` di akar `Ujian.vue`, bukan di `<html>`,** karena
   `TampilanTest` mencocokkan tag `<html>` utuh. Meta `notranslate` berlaku
   untuk semua halaman.
4. Tempel lewat papan klip Gboard tidak memicu `paste` dan tetap lolos.

**Penangkapan:** halaman ujian yang tidak lagi dipegang padahal masih terlihat
terhitung keluar halaman. Hal yang gampang rusak:

1. **Pemicu baru hanya selama `soalTampil`,** computed yang sama persis dengan
   cabang soal di template. Di kartu Mulai dan layar terkunci tidak ada soal,
   jadi tidak dihitung. Pemicu lama (`visibilitychange` dan lepas layar penuh)
   tidak diubah.
2. **`window` `blur` langsung memanggil `catatKeluar`.** Chrome Android lama
   hanya melepas halaman saat aplikasinya dijeda, misalnya recent apps dibuka,
   jadi jendela melayang dari bilah samping di sebagian HP tidak memberi
   peristiwa apa pun.
3. **`buatPenjaga` di `resources/js/ujian/fokus.js`** dipanggil `detik()` tiap
   detik dengan `soalTampil`, dan baru mengunci kalau dua detik berturut:
   halaman pernah dipegang (`document.hasFocus()`) lalu tidak lagi, atau luas
   jendela turun di bawah 80% dari luas terbesar sejak halaman dibuka tanpa
   kotak tulis yang dipegang. Yang pertama menangkap HP yang dibuka kuncinya
   oleh pengawas padahal jendela lainnya masih dipegang. Yang kedua menangkap
   layar dibelah dua dan Chrome yang dijadikan jendela kecil.
4. **Syarat pernah dipegang jangan dibuang,** supaya peramban yang tidak pernah
   melapor dipegang, misalnya WebView di aplikasi lain, tidak mengunci semua
   siswanya.
5. **Luas dalam titik layar (`innerWidth × innerHeight × devicePixelRatio²`),
   dibanding luas terbesar, bukan `screen.width`.** Ctrl+ di PC lab dan zoom
   halaman Chrome Android mengecilkan `innerWidth` tetapi tidak `screen.width`.
6. **Kotak tulis yang dipegang dikecualikan,** karena papan ketik HP lama
   mengecilkan jendela. Hitungan berturut dikosongkan selama soal tidak tampil,
   supaya peralihan dari kartu Kembali ke layar penuh tidak terbaca mengecil.
7. **Penjaga tiap detik hanya untuk HP yang bisa layar penuh,** lewat
   `buatPenjaga({ aktif: layarPenuhAda })`, sejak 2 Desember 2026. Pemilik
   produk melaporkan siswa iPhone Safari terkunci beberapa detik setelah soal
   muncul tanpa menyentuh apa pun: bilah alamat Safari di layar penuh semu
   mengubah tinggi jendela, dan pegangannya tidak bisa dipercaya. iPhone tidak
   punya jendela melayang maupun layar dibelah dua, jadi tidak ada yang hilang.
   Di hari yang sama `blur` ikut dimatikan di sana, lihat bagian iPhone tanpa
   layar penuh di akhir berkas. iPad tetap memakai penjaga karena mendukung
   layar penuh.

**Kalimat:** `PESAN_TERKUNCI` menyebut membuka aplikasi lain, kartu Mulai
mengerjakan memakai `PESAN_SEBELUM_MULAI` yang tidak menyebut pengawas, dan
pertanyaan Izinkan lanjut di `BarisPeserta.vue` meminta pengawas memeriksa
layar HP siswanya dulu.

Yang ikut mengunci dan diterima dengan sadar, tergantung merek HP: menarik
layar notifikasi, tombol Windows, Alt+Tab, dan kotak peringatan antivirus di
PC lab, papan ketik yang membuka kotak ketik suara sendiri, dan Galaxy Fold
yang dilipat. Yang tetap tidak tertangkap: HP kedua, notifikasi WA yang muncul
sekilas, berbagi layar yang dinyalakan sebelum ujian, aplikasi yang menumpang
tanpa merebut pegangan, dan peramban atau ekstensi yang memalsukan halaman
tetap aktif. Gemini dan Circle to Search sempat memotret satu soal sebelum
terkunci.

Diperiksa lewat browse di 360 piksel di porta 8020 dengan ruang uji SMK Contoh
yang sudah dihapus lagi: salin, tekan lama, seret, dan tempel esai ditolak,
`blur` mengunci dan server mencatat terkunci, HP yang dibuka kuncinya selagi
`hasFocus` palsu bernilai false terkunci lagi (hitungan jadi 2), memutar HP dan
papan ketik saat menulis esai tidak mengunci, jendela separuh tanpa kotak tulis
yang dipegang mengunci, dan tombol Muat ulang tidak mengunci. Browse headless
masuk layar penuh sungguhan, jadi ukuran jendelanya ditiru lewat
`innerWidth` dan `innerHeight`. **Belum dicoba di HP sungguhan:** jendela
melayang dari recent apps dan dari bilah samping, Gemini, Circle to Search, dan
layar notifikasi. Dicoba pemilik produk di HP Android 1 Desember 2026: layar
yang sudah dibelah dua sebelum masuk ujian tetap mengunci. Tesnya di
`tests/js/fokus.test.js` dan `tests/js/pesan.test.js`.

## Perubahan 30 November 2026: Simpan jadwal hanya kalau ada yang diubah

Pemilik produk mengira tombol Simpan jadwal di rinci jadwal adalah langkah
wajib sesudah Jadwalkan ujian, padahal jadwalnya sudah tersimpan dan kartu
Jadwal dan ruangan hanya untuk mengubah. Dipilih: tombol mati dengan tulisan
kecil "Belum ada yang diubah" sampai ruang atau jam diganti. Judul Ubah jadwal
saja dan dibiarkan tidak dipilih. Server tidak berubah, tidak ada migrasi.

Satu computed `bolehSimpan` di `Operator/SesiRinci.vue`, yang membandingkan
isian dengan `props.sesi`, bukan `isDirty`, supaya sesudah tersimpan ikut
nilai server yang baru. **Jadwal `ditutup` tetap boleh disimpan apa adanya,**
karena menyimpannya membuka lagi jadwal itu (keputusan 5 Oktober 2026).
`simpanJadwal` ikut berhenti selama tombol mati, jadi Enter di isian tidak
mengirim.

## Perubahan 30 November 2026: Terapkan ke paket yang sudah dijadwalkan

Pemilik produk mengganti durasi Kelas XII di ketentuan UAS, tetapi Jadwalkan
ujian tetap menulis 30 menit, lalu paketnya terlanjur dijadwalkan di 5 ruang.
Ada dua penyebab. Kartu Terapkan hanya muncul kalau ketentuannya berubah, jadi
operator yang dulu memilih Hanya paket baru tidak bisa menyusul. Dan paket yang
sudah punya satu siswa terjadwal selalu dilewati, sehingga satu-satunya jalan
adalah Batalkan, Terapkan, lalu jadwalkan ulang. Pemilik produk memilih paket
terjadwal ikut berubah. PRD 7.9 tidak menyebut aturan peserta, jadi tidak
diubah. Tidak ada migrasi.

Satu pintunya tetap `App\Support\TerapkanKetentuan`. Hal yang gampang rusak:

1. **Yang dilewati hanya paket yang ujiannya sudah berjalan,** lewat
   `sudahBerjalan`: siswa yang bukan `belum_masuk`, atau ruang yang bukan
   `terjadwal`. Dipakai `paketIkut` dan hitungan `dilewati`.
2. **Paket terjadwal yang soalnya jadi kurang tidak kembali ke draf,** karena
   paket berpeserta tidak boleh kembali ke guru. Paket itu dilewati utuh lewat
   `ditahan`, dan nama serta alasannya ditulis di kabar kuning.
3. **Jam selesai ruang dihitung ulang di `jamRuang`:** jam mulai ditambah
   durasi paling lama di ruang itu, sama dengan Jadwalkan ujian. Boleh maju
   dan mundur. Ruang yang jadi lebih lama diperiksa lewat
   `JadwalSiswa::ruangTerpakai` dan `sibuk` dengan `kecualiSesi`, dan yang
   bentrok membuat paketnya dilewati utuh. Ruangnya dikunci `lockForUpdate`
   lalu statusnya diperiksa lagi.
4. **Hanya kalau durasinya memang berubah** (`isDirty('durasi_menit')`).
   Target dan dikerjakan yang berubah cukup menghitung ulang bobot lewat
   `BobotOtomatis::terapkan`, aman karena belum ada siswa yang mulai.
5. **`paketLama[jenis].beda`** menghitung paket yang ikut tetapi angkanya
   berbeda dari ketentuan sekarang, lewat `berbeda`. Durasi ketentuan yang
   kosong tidak dihitung beda. Kartu Terapkan muncul kalau `beda` lebih dari
   nol walaupun ketentuannya tidak diubah.

Tesnya di `tests/Feature/Operator/PapanSetoranTest.php`, sudah dibuktikan
merah di kode lama. Belum dilihat lewat browser.

## Perubahan 30 November 2026: pemeriksaan kecurangan siswa

Pemilik produk minta potensi kecurangan siswa diperiksa. Kunci jawaban tetap
aman: kunci dan urutan guru tidak pernah dikirim, PG yang dikirim dengan
beberapa pilihan dinilai nol, pilihan milik soal lain dibuang, dan akun siswa
tidak bisa memanggil alamat pengawas. Yang ditemukan tiga celah di cara layar
ujian dan tombol pengawas bekerja sama, ketiganya tanpa alat pengembang.
Pemilik produk memilih membetulkan ketiganya dan membiarkan buka kunci
berkali kali sebagai keputusan pengawas (keluar ketiga hanya dibuka operator
ditawarkan dan tidak dipilih), lalu menambah permintaan layar HP siswa tetap
menyala. PRD 7.6, 9.5, 9.6, dan 11.2 sudah diperbarui. Tidak ada migrasi dan
alamat API tetap tujuh.

Pertanyaan yang berhasil: kejadian bernama dengan dua pilihan, yaitu Budi
yang menyalakan mode pesawat, Siti yang keluar membuka galeri, dan Rudi yang
memakai Circle to Search. "HP siswa selalu hidup" ditanyakan lagi lewat
kejadian Siti yang layarnya redup saat membaca soal cerita.

**1. Bukan akun saya hanya sebelum pernah keluar halaman.** `bolehKeluarAkun`
di `Siswa/Ujian.vue` juga mensyaratkan `isi.sesi.jumlah_keluar` nol. Dulu
siswa membaca semua soal tanpa menjawab, keluar layar penuh, minta dibuka
pengawas, lalu kartu Kembali ke layar penuh menampilkan tombol itu lagi, dan
keluar akun tidak terhitung keluar halaman. Setiap jalan dari soal kembali ke
kartu melewati keluar halaman yang terhitung, jadi tombolnya tinggal di kartu
pertama sebelum soal tampil.

**2. Keluar yang belum terlapor mengunci sesudah masuk lagi.** Membalik butir 3
pemeriksaan 17 November 2026. Hal yang gampang rusak:

1. **`Api\UjianController::mulai` tidak mencatat `keluar` sama sekali.** HP
   dengan skrip lama yang masih mengirimnya diabaikan, lalu melaporkannya di
   sinkron berikutnya dan ikut terkunci lewat `terkunci` di balasan sinkron.
2. **`mesin.mulai` tidak mengirim `keluar`,** dan menyimpan `terkunci` true
   kalau pesertanya sama dan hitungan di HP lebih besar dari `jumlah_keluar`
   balasan mulai. HP yang terkunci selalu mengirim, jadi server mengunci
   (`baruTerkunci`) dan notifikasi pengawas terkirim dalam beberapa detik.
   Izinkan lanjut sesudahnya lewat `bukaKunci` seperti biasa, karena
   hitungannya sudah sama.
3. Ini menutup dua jalan: keluar saat data mati lalu minta Izinkan masuk ulang
   karena tertulis Terputus, dan keluar di layar Ketik token ruang, yang dulu
   tidak pernah mengunci sama sekali.
4. Akibat yang diterima: siswa jujur yang layarnya mati sendiri saat sinyal
   putus lalu diizinkan masuk ulang perlu dibuka pengawas sekali lagi.
5. **Tes mesin yang membalas mulai wajib menyebut `jumlah_keluar`** kalau
   ceritanya kabar keluar sudah sampai, kalau tidak HP tetap terkunci.

**3. Buka kembali tidak mengembalikan waktu yang dipakai tanpa sinyal.**
Membatalkan akibat yang diterima sadar di PRD 9.6 (16 Oktober 2026). Budi
yang mematikan data di menit ke-10 lalu tetap mengerjakan sampai waktunya
habis dulu mendapat 80 menit lagi. Hal yang gampang rusak:

1. **`luring_detik` di catatan sesi IndexedDB:** detik halaman ujian berjalan
   dengan hitung mundur di atas nol sejak sinkron terakhir yang berhasil,
   dihitung `jamMonoton()` di `mesin.js` lewat `luringDetik`, `hitungLuring`,
   dan `bekukanLuring`. Disetel nol di `terapkanBalasan` bersama `selisih_jam`
   dan `kabar_server` (jam server dari balasan itu), dilanjutkan dari angka
   tersimpan di `muatDariPerangkat`, ditulis tiap sinkron atau kumpulkan yang
   gagal, dan dibekukan di `berhenti()` dan `mintaToken()` karena saat itu
   siswa tidak bisa mengerjakan. Waktu saat HP mati tidak terhitung karena
   halamannya tidak berjalan. Kabar keluar `keepalive` sengaja tidak
   menyetelnya ulang, karena rumusnya hanya memakai catatan HP sendiri.
2. **`mesin.mulai` mengirim `peserta_id`, `luring_detik`, `waktu_selesai`, dan
   `kabar_server` dari catatan sesi** kalau ada. Dalam halaman yang sama
   memakai angka di memori (`masihDiHalaman`).
3. **`UjianController::waktuSelesai`** hanya memotong kalau pesertanya sama
   dan `waktu_selesai` server lebih lambat dari yang diketahui HP, yaitu ada
   Buka kembali sejak kabar terakhir HP. Batasnya batas lama yang diketahui HP
   ditambah waktu HP tidak berjalan (sekarang dikurangi `kabar_server`
   dikurangi `luring_detik`), paling cepat semenit lagi, dan tidak pernah
   lebih lambat dari `waktu_selesai` server. Izinkan masuk ulang tidak
   mengubah `waktu_selesai`, jadi tidak pernah dipotong. Kiriman buatan hanya
   bisa memotong waktunya sendiri.
4. **Rumusnya tidak membaca jam tombol Buka kembali,** jadi Buka kembali dua
   kali, HP yang baru tahu sesudah tombol ditekan, dan HP yang mati sebagian
   waktu tetap benar. Waktu menunggu token ruang ikut dikembalikan.
5. `menit_buka_kembali` di papan pantau dan catatan buka kembali tetap menit
   dari kabar terakhir. Lembar Buka kembali di `BarisPeserta.vue` menulis satu
   kalimat bahwa waktu yang tetap dipakai tidak dikembalikan.
6. HP dengan skrip lama dan pindah HP tidak membawa catatan, jadi tetap
   mendapat waktu Buka kembali utuh.

**4. Layar HP tetap menyala.** Membuat layar mati tidak mengunci ditawarkan
dan tidak dipilih, karena HP tidak bisa membedakannya dari tombol daya lalu
membuka WA. Hal yang gampang rusak:

1. **Satu modul `resources/js/ujian/layarMenyala.js`** (`buatPenahanLayar`)
   untuk layar ujian dan papan pantau. `tahan()` dipanggil berulang: layar
   ujian tiap detik di `detik()`, saat terlihat lagi, dan saat Mulai
   mengerjakan diketuk, papan pantau tiap 15 detik dan saat terlihat lagi.
   Tidak meminta dua kali selama masih dipegang, meminta lagi sesudah
   peristiwa `release`, dan sesudah ditolak mencoba lagi tiap 10 detik.
2. **`bisaMenyala()` false kalau fiturnya tidak ada atau permintaan terakhir
   ditolak,** lalu kartu Mulai mengerjakan menulis `PESAN_LAYAR_BISA_MATI`
   berwarna kuning dari `ujian/pesan.js`.
3. ~~Video kecil tanpa suara sebagai cadangan (cara NoSleep) sengaja tidak
   dibuat.~~ Dibuat 2 Desember 2026 sesudah pemilik produk ditanya lagi
   soal layar mati, lihat bagian cadangan video di akhir berkas.
4. Belum dicoba di HP sungguhan: soal yang dibiarkan tanpa disentuh melewati
   waktu layar mati HP, dengan dan tanpa mode hemat baterai.

**5. HP yang menunggu token ruang tidak mengirim apa pun.** Ditemukan lewat
browse di hari yang sama, dan sudah ada sejak layar Ketik token ruang dibuat
17 November 2026. Denyut tetap mengirim dengan token lama selama layar itu,
dan kiriman yang masih di jalan saat siswa mengetik token dibalas `sesi_pindah`
begitu mulai berhasil, jadi ujiannya berhenti dengan kalimat terbuka di
perangkat lain dan siswa harus memanggil pengawas lagi. Hal yang gampang rusak:

1. **`sinkron()` dan `kirimKumpulan()` di `mesin.js` langsung kembali selama
   `keadaan.perluToken`.** Kumpulkan dibalas `token_salah` tanpa kiriman, dan
   denyut mengumpulkan lagi sesudah HP masuk dengan token baru.
2. **`bukaKunci` menjadwal ulang denyut sesudah berhasil,** supaya kabar pertama
   dengan token baru tidak menunggu sisa jeda yang memanjang selama jaringan
   mati.
3. **Tes jam palsu yang menunggu jeda coba ulang wajib memajukan waktunya
   bertahap** dengan `tuntaskan()` di antaranya, karena penyimpanan tiruan
   memakai detak sungguhan dan jeda berikutnya baru dijadwalkan sesudah
   tulisannya selesai. Dimajukan sekaligus, jedanya tidak pernah memanjang dan
   tesnya lulus kosong. Itu sempat terjadi.

Diperiksa lewat browse di 360 piksel di porta 8020 dengan siswa dan ruang uji
sementara di SMK Contoh yang sudah dihapus lagi. Jaringan mati ditiru dengan
menimpa `window.fetch` di halaman, dan tombol pengawas lewat skrip PHP yang
menulis kolom yang sama. Hasilnya: kartu pertama menawarkan Bukan akun saya,
dan sesudah keluar layar penuh lalu Izinkan lanjut kartu Kembali ke layar
penuh tidak lagi menawarkannya; keluar saat jaringan mati lalu Izinkan masuk
ulang membuat HP tetap terkunci dan server mencatat terkunci dengan jumlah
keluar 1, dan papan pantau operator menulis Terkunci beserta Keluar halaman 1
kali; Buka kembali sesudah 20 detik kerja tanpa sinyal memberi sampai 23:21:29
dari batas 23:21:02, lalu sesudah token diketik batasnya 23:21:05 dan soal
tampil lagi. Chromium tanpa layar menolak penahan layar, jadi kalimat layar
bisa mati juga terlihat di kartu pertama.

**Sisa risiko yang tidak bisa ditutup kode,** disampaikan ke pemilik produk
sebagai saran untuk pengawas dan operator: HP kedua, jam pintar, earphone,
telepon yang tersambung sejak awal, dan berbagi layar; jendela melayang yang
disiapkan sebelum halaman ujian dibuka lalu hanya dibaca (layar dibelah dua
yang disiapkan lebih dulu tetap mengunci, dicoba di HP 1 Desember 2026);
Circle to Search dan Gemini yang sempat memotret satu soal sebelum terkunci;
soal bocor antar jam atau ke susulan bila paketnya sama; joki dengan kartu
teman; token ke rumah lewat Centang semua, ruang dibuka operator, atau mode
tanpa pengawas; menunda mulai sambil menerima bocoran; alat pengembang dan
ekstensi di PC lab (matikan lewat kebijakan Chrome dan Edge
`DeveloperToolsAvailability` = 2 dan `ExtensionInstallBlocklist` = `*`);
Firefox Android dengan userscript dan peramban melayang berbasis WebView;
papan klip dan fitur AI papan ketik untuk esai; akun guru yang tertinggal di
PC lab, tabel akun guru, dan Excel soal di folder Unduhan; link pengawas yang
bocor; dan HP lama yang ditinggal saat pindah HP, karena keluarnya tidak
pernah terlapor.

Ide yang dicatat dan belum dikerjakan: peringatan di Jadwalkan ujian kalau
satu paket dipakai di dua jam atau susulan, tanda esai yang masuk sekaligus,
dan menolak WebView atau peramban berekstensi.

Tesnya di `tests/Feature/Api/WaktuLuringTest.php`, `KunciKeluarTest`,
`tests/js/mesin.test.js` bagian waktu tanpa sinyal dan token perangkat
dicabut, `tests/js/layarMenyala.test.js`, dan `tests/js/pesan.test.js`, sudah
dibuktikan merah di kode lama. Tiga tes mesin lama yang membalas mulai tanpa
`jumlah_keluar` disesuaikan, karena di ceritanya kabar keluar sudah sampai.

## Perubahan 1 Desember 2026: Tutup sesi menunggu siswa terakhir

Pemilik produk minta tombol Tutup sesi di layar pengawas baru bisa ditekan
sesudah jamnya lewat, supaya ruang tidak tertutup di tengah ujian. Dipilih dari
pertanyaan: **pengawas dan guru menunggu, operator tetap kapan saja** (semua
termasuk operator tidak dipilih), jamnya **siswa terakhir selesai**, yaitu
`WewenangPengawas::akhirTugas` (jam ruang saja tidak dipilih), dan **pengawas
dari link tetap memegang papan pantau sesudah jam itu sampai ruangnya tertutup
sendiri** (dibiarkan seperti dulu tidak dipilih). Tidak ada pengecualian untuk
ruang yang siswanya selesai lebih awal, karena siswa baru bisa mengumpulkan 10
menit sebelum waktunya habis. PRD 3, 7.6.1, dan 11.4 sudah diperbarui. Tidak ada
migrasi.

Hal yang gampang rusak:

1. **Satu aturan `TutupSesi::tutupMulai`,** `null` untuk operator, selain itu
   `akhirTugas($sesi, lengkap: true)`. Dipakai penjaga di
   `Pengawas\SesiController::tutup` (balasan `pesan` "Sesi baru bisa ditutup
   mulai pukul 09:20.") dan `sesi.tutup_mulai` di `lihat` dan tanya lengkap
   `pantau`, lewat `SesiController::jamTutup`. Ruang yang sudah ditutup tetap
   boleh ditutup ulang.
2. **`lengkap` membuat query siswa terakhir jalan walaupun jam ruang belum
   lewat,** supaya papan sudah menulis jam Siti yang terlambat sejak ia mulai.
   Tanpa `lengkap`, `akhirTugas` tetap hanya bertanya sesudah jam ruang, dan
   itu wajib, karena dipanggil tiap tanya papan pantau pengawas.
3. **Dua ujung jam tugas pengawas.** `akhirTugas` untuk mengambil link baru,
   kartu link yang belum dipegang, lembar jaga ruang lain, dan lencana Waktu
   habis. `akhirPegang` (`akhirTugas` ditambah `TutupSesi::JEDA_MENIT`, jam
   ruang tertutup sendiri) untuk pengawas yang sudah memegang ruangnya:
   `dalamJamTugas($sesi, pemegang: true)` di `bolehMemantau`, HP yang sama di
   `LinkController::halangan`, Ruang Anda di lembar jaga, beranda pengawas
   dari link, dan kartu link yang sudah dipegang. Tanpa `akhirPegang`
   pengawas dari link kehilangan papannya tepat di jam tombolnya baru hidup.
   Akibat yang diterima: pengawas dari link bisa Buka kembali selama jeda itu.
4. **`TutupSesi::sudahLewat` membaca `akhirPegang`,** jadi penutup otomatis dan
   ujung pegangan pengawas selalu sama.
5. **Papan pantau mematikan tombol lewat `belumBisaDitutup`,** jam HP dikoreksi
   `selisihJam` seperti Buka sesi, dan tulisan "Bisa ditutup mulai 09:20" di
   bawah baris Akhiri ujian. Servernya tetap penjaga terakhir.
6. **Tes yang menutup ruang di tengah jam memakai operator** atau `travelTo`
   jam selesai dulu, karena sesi `MembuatSesiUjian` berjalan sampai dua jam
   lagi. `PulihkanRuangTest` menutup lewat `TutupSesi::tutup` langsung.

Tesnya di `BukaSesiTest`, `LinkPengawasTest`, `JagaTest`, `DaftarHadirTest`,
`KumpulkanOlehPengawasTest`, dan `PulihkanRuangTest`.

## Perubahan 1 Desember 2026: tab jenjang dan hari di halaman cetak

Pemilik produk minta halaman cetak punya tab per jenjang supaya operator bisa
mencetak Kelas X dulu, lalu XI, lalu XII. Dari pertanyaan lanjutan dipilih juga
tombol Cetak daftar hadir di Jadwal ujian yang membuka jenjang yang sedang
dilihat, dan tab jenjang di Cetak semua kartu. Daftar ruang untuk lompat
ditawarkan dan tidak dipilih. Tidak ada migrasi.

Tab jam sempat dibuat di hari yang sama, lalu diganti tab Hari atas ralat
pemilik produk. Ditanya lewat kejadian Bu Ani yang mencetak Kelas X untuk
Senin sampai Jumat, pemilik produk memilih **cetak per hari**: halaman tetap
berisi satu hari, dan tab Hari hanya pindah ke hari ujian lain. Satu halaman
berisi semua hari tidak dipilih.

Tab berada di bilah atas yang tidak tercetak: Semua lalu satu tombol per
jenjang beserta jumlah lembarnya, lalu baris Hari. Hal yang gampang rusak:

1. **Tab jenjang berupa alamat (`?jenjang=10`, `?jenjang=lainnya`), bukan
   menyembunyikan lembar di layar.** Lembar yang tercetak memang hanya yang
   dikirim server, jadi Ctrl+P, memuat ulang, dan `.lembar + .lembar` tetap
   benar. Alamatnya lewat `fullUrlWithQuery` dan `fullUrlWithoutQuery`, jadi
   `?ujian=` kartu dan `?kelas=semua` simulasi tidak hilang.
2. **Lembar campur jenjang masuk tab jenjang terkecil pesertanya,** kunci
   `tingkat` tiap lembar di `SesiController::lembarRuang`. Itu hanya terjadi
   kalau mapelnya sama di satu ruang. Tiap lembar tepat satu tab, jadi mencetak
   X, XI, XII berurutan tidak menggandakan kertas.
3. **Jenjangnya jenjang kelas siswa,** sama dengan tab jenjang Jadwal ujian,
   bukan jenjang paket.
4. **Tab Hari hanya di cetak sehari** (`daftarHadirHari`), berupa tautan ke
   `/pengawas/daftar-hadir/{tanggal}` lain yang membawa `?jenjang=` apa adanya.
   Isinya hari ujian sekolah itu mulai hari ini yang berisi siswa, tanpa ruang
   ulangan harian, ditambah hari yang sedang dibuka kalau sudah lewat. Tanpa
   jumlah lembar, karena menghitungnya berarti membaca siswa semua hari. Cetak
   satu ruang untuk semua hari tidak mendapatnya.
5. **Nilai jenjang yang tidak ada di pilihan dianggap Semua,** dibandingkan
   lewat `containsStrict` supaya larik di alamat tidak membuat galat. Jadi
   jenjang yang tidak ujian di hari tujuan tab Hari jatuh ke Semua.
6. **Judul halaman ditambah "Kelas X"** kalau tersaring, karena judul jadi
   nama berkas PDF.
7. **Kartu:** `KartuController::tampilkan` hanya membuat tab kalau kelasnya
   lebih dari satu jenjang, jumlah kartunya dari `loadCount('siswa')`, dan
   kelasnya disaring sebelum tebakan judul ujian dibaca.
8. **Tombol Cetak daftar hadir di `Operator/SesiUjian.vue`** membawa
   `?jenjang=` dari `tabelTampil(satu)` kalau hari itu lebih dari satu
   jenjang.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan ruang uji
sementara SMK Contoh yang sudah dihapus lagi. Tesnya di `DaftarHadirTest`,
`SiswaKartuTest`, dan `SimulasiTest`.

Di hari yang sama `SesiUjianTest` mulai gagal karena tanggal jadwalnya ditulis
tetap 1 Desember 2026 pukul 07.30 dan jam itu sudah lewat. Jamnya sekarang
ditambatkan ke 25 November 2026 di `setUp`. Berkas tes lain yang menulis
tanggal Desember tetap bisa menyusul gagal sesudah tanggalnya lewat.

## Perubahan 1 Desember 2026: Kumpulkan sekarang dan jam di layar pengawas

Pemilik produk bertanya bagian mana di sisi guru yang bisa dibuat lebih mudah
dan lebih aman saat guru menjadi pengawas. Ada empat temuan, dijelaskan ulang
lewat contoh layar sebelum dan sesudah karena daftar pilihan pertama tidak
dipahami. Dua tidak dipilih:

1. Guru yang membuka link pengawas di Chrome yang sedang masuk akun guru tetap
   dibuatkan akun pengawas terpisah, dan akun gurunya keluar. Memakai akun guru
   langsung ditawarkan dan tidak dipilih. Jangan diubah tanpa bertanya.
2. Kartu ruang di link bersama tetap tanpa kelas dan jumlah siswa.

Yang dipilih dikerjakan. PRD tidak berubah, tidak ada migrasi, alamat API
tetap tujuh.

**Kumpulkan sekarang paling bawah di lembar Bantu** (`BarisPeserta.vue`),
sesudah Izinkan masuk ulang, Buka kembali, dan tautan Buka ruangan. Dulu di
tengah. Pertanyaannya untuk guru dan pengawas ditambah "Tidak bisa dibatalkan.
Hanya operator yang bisa membukanya lagi." Ikut dirapikan di lembar yang sama:
siswa terkunci tidak lagi punya Izinkan masuk ulang di lembar, siswa dari rumah
yang terkunci menulis "Hanya operator yang bisa membuka kuncinya" di kartunya
untuk bukan operator, dan alasan Salah tekan kumpulkan hanya ditawarkan ke
operator (`alasanTampil`). Hal yang gampang rusak:

1. **Kalimat tidak bisa dibatalkan hanya untuk bukan operator,** karena operator
   memang bisa Buka kembali siswa yang sudah dikumpulkan
   (`WewenangPengawas::bolehBukaKembali`).
2. **Izinkan masuk ulang di lembar disembunyikan untuk siswa terkunci,** karena
   alamatnya sama dengan Izinkan lanjut di kartu tetapi tanpa peringatan
   memeriksa layar HP. Syaratnya `bisaMasukUlang && ! terkunci`.

**Dua jam ditulis terpisah: "Daftar hadir mulai 07:00 · Token mulai 07:20".**
Dulu keduanya tertulis "Bisa dibuka mulai", dan pengawas yang datang di jam
pertama bingung kenapa Buka sesi masih mati. Tempatnya kartu Ruang Anda di link
bersama (`token_mulai` dari `JagaController::buka`), beranda pengawas dari link
sebelum jam tugas (`bisa_dibuka_pada` yang sudah ada), dan halaman link per
ruang yang dibuka terlalu awal (`token_mulai` dari `LinkController::halaman`).
Hal yang gampang rusak:

1. **Jam daftar hadir dari `JagaController::jamBuka`
   (`WewenangPengawas::JEDA_SEBELUM_MULAI_MENIT`), jam token dari
   `BukaRuang::bisaDibukaMulai`.** Jangan digabung.
2. **Dua potongannya `whitespace-nowrap` dan ditulis di satu baris template.**
   Vue membuang spasi di antara dua elemen yang ditulis di baris berbeda, dan
   tanpa spasi itu halaman di HP 320 piksel meluap 37 piksel. Ketahuan lewat
   browse.

**Nama tombol.** Tombol guru dan pengawas di beranda Pengawasan selalu
bertulisan Papan pantau, bukan Buka sesi, karena isinya hanya membuka papan.
Tombol Buka sesi milik operator tidak berubah. Di halaman Jadwal ulangan,
ulangan hari ini yang belum dibuka bertombol utama Buka token, dari kunci
`hari_ini` di `JadwalUlanganController`.

Diperiksa lewat browse di 320, 360, dan 1366 piksel di porta 8020 dengan ruang
uji SMK Contoh yang sudah dihapus lagi, sebagai Budi, operator, dan pengawas
dari link. Tombol Kumpulkan di kartu tanya tidak ditekan. Tesnya di `JagaTest`,
`LinkPengawasTest`, dan `UlanganHarianTest`.

## Perubahan 1 Desember 2026: cetak kartu siswa terpilih

Pemilik produk minta operator bisa memilih siswa yang dicetak kartunya,
misalnya kartu Siti yang hilang, tanpa mencetak satu kelas penuh. Dipilih
**per kelas**: centang di menu Siswa lalu Cetak kartu. Centang yang tetap ada
saat ganti kelas (lintas kelas) tidak dipilih, karena Pindah kelas bergantung
pada centang yang dikosongkan tiap ganti kelas. PRD 7.1 sudah diperbarui.
Tidak ada migrasi.

Tombol Cetak kartu di bilah bawah "3 siswa dipilih" `Operator/Siswa.vue`,
di antara Batal dan Pindahkan, membuka `/operator/kartu/{kelas}?siswa=12,15`.
Hal yang gampang rusak:

1. **Saringannya `whereIn` di dalam relasi `siswa` kelas itu,** lewat
   parameter `hanyaSiswa` di `KartuController::tampilkan`. Nomor siswa kelas
   lain atau sekolah lain tidak pernah tercetak, dan kelasnya tetap dijaga
   `pastikanMilikSekolah`.
2. **Saringan yang tidak menyisakan satu kartu pun dibalas 404,** termasuk
   `?siswa=abc`. `?siswa[]=` yang bukan teks diabaikan dan tetap mencetak
   seisi kelas.
3. **Hanya `cetak` yang membaca `?siswa=`.** Cetak semua kartu dan kartu
   simulasi tidak berubah.
4. Tombol UTS dan UAS di halaman cetak membawa `?siswa=` lewat
   `fullUrlWithQuery` yang sudah ada.
5. Saringan Jurusan dan Agama ditambah Pilih semua otomatis jadi cara
   mencetak kartu satu agama di satu kelas.

Tesnya `test_kartu_hanya_untuk_siswa_yang_dicentang` di `SiswaKartuTest`,
sudah dibuktikan merah di kode lama.

## Perubahan 1 Desember 2026: absen pengawas

Pemilik produk minta format absen untuk pengawas ujian dengan kolom Nomor,
Nama pengawas, Ruang, Mata Pelajaran, Kelas, dan Tanda tangan, beserta judul
dan hari di atas tabel. Dipilih dari pertanyaan: operator yang mencetak dengan
baris terisi dari jadwal (nama pengawas ikut terisi tidak dipilih, kertas
kosong tidak dipilih), satu lembar satu hari semua ruang (per jenjang dan per
jam tidak dipilih), kop berlogo dengan nama ujian dan tahun pelajaran, dan
judul DAFTAR HADIR PENGAWAS UJIAN. PRD 7.4 sudah diperbarui. Tidak ada
migrasi dan alamat API tetap tujuh.

Tombol Cetak absen pengawas di kartu hari `Operator/SesiUjian.vue`, di samping
Cetak daftar hadir, hanya kalau sekolah memakai pengawas. Alamatnya
`GET /pengawas/absen-pengawas/{tanggal}` (`SesiController::absenPengawasHari`),
halamannya `resources/views/absen-pengawas.blade.php`. Hal yang gampang rusak:

1. **Operator saja,** dan alamatnya di kelompok `/pengawas` supaya tetap bisa
   dicetak saat langganan habis, sama dengan daftar hadir siswa.
2. **Kolom NO, WAKTU, PENGAWAS, KELAS, RUANG, MATA PELAJARAN, TTD,** dari
   gambar contoh pemilik produk di malam yang sama, dengan judul RENTANG WAKTU,
   NAMA PENGAWAS, KELAS / ASAL, dan RUANG UJIAN di gambar dipendekkan atas
   permintaannya. Ditulis kapital persis seperti itu di HTML. **Satu ruang satu
   baris selama kelasnya sama,** dengan waktu dari jam mulai pertama sampai
   jam selesai terakhir (07:45 - 11:45), juga dari gambar itu. Jeda istirahat
   ikut masuk rentang. Ini membatalkan satu baris per ruang per jam yang
   dipilih beberapa jam sebelumnya, jadi pengawas yang berganti antar jam di
   ruang yang sama berbagi satu baris tanda tangan. Yang gampang rusak:
   - **Digabung di `reduce` sesudah urut nama ruang lalu jam:** sesi
     berurutan di ruang yang sama dengan larik `kelas` yang persis sama,
     termasuk nomor bagian, jadi satu baris. Ruang yang di jam berikutnya
     dipakai kelas lain, atau kelasnya hanya dibagi di salah satu jam, tetap
     jadi baris sendiri yang bersebelahan.
   - Sesudah digabung, baris dikelompokkan per jenjang terkecil kelasnya,
     sama dengan tab jenjang daftar hadir siswa, jadi ruang campur jenjang
     masuk jenjang terkecil. Di dalam jenjang urut nama ruang lalu jam. Ruang
     tanpa kelas di Lainnya paling akhir. Baris pemisah KELAS X hanya kalau
     harinya lebih dari satu jenjang. Nomornya berjalan terus sepanjang hari,
     dan tulisan di bilah atas menghitung baris, bukan ruang.
2a. **Kelas yang dipecah ke beberapa ruang ditulis tebal dengan nomor
   bagian,** `<strong>X FARMASI A (1)</strong>`, keputusan pemilik produk di
   hari yang sama sesudah dipastikan yang dimaksud satu kelas dipecah ke dua
   ruang, bukan satu ruang berisi dua kelas. Rentang absen, bagian 1, bintang,
   latar warna, tulisan kecil, dan menyebut ruang pasangannya ditawarkan dan
   tidak dipilih. Di gambar contoh semua kelas tebal, dan itu ditanyakan dan
   tidak dipilih: hanya kelas yang dibagi yang tebal. Yang gampang rusak:
   - **Dibagi berarti ujian yang sama di jam yang sama,** dari kelompok
     `kelas.id|jam|paket_id` di `$duduk` yang ruangnya lebih dari satu. Siswa
     yang pindah ruang karena mapel lain (agama, jurusan) tidak membuat
     kelasnya bertanda, dan kelas utuh yang pindah ruang di jam lain juga
     tidak. Versi pertama hanya membaca kelas dan jam, dan di hari yang sama
     pemilik produk bingung melihat XI LAYKES A (2) di ruang XI LAYKES A:
     siswa Kristen dengan absen kecil duduk di ruang lain untuk Agama Kristen,
     jadi ruang itu yang mendapat (1). Jangan membuang `paket` dari kuncinya.
   - **Ruang yang namanya sama dengan kelasnya selalu (1),** dibandingkan
     tanpa peduli huruf besar dan spasi tepi, pilihan pemilik produk sesudah
     kejadian itu. Ruang lain diurut menurut absen terkecil siswanya di ruang
     itu lewat `AbsenKelas::nomor`, yang hanya dibaca untuk kelas yang dibagi.
   - **Nomor bagian dihitung per jam,** peta `$bagian['kelas_id|jam'][ruang]`,
     dan tiap baris membaca jamnya sendiri. Kelas yang dibagi pukul 07:30
     tetapi utuh pukul 10:00 di ruang yang sama hanya bertanda di baris 07:30.
   - Kolom `kelas` tiap baris berupa larik `['nama', 'bagian']`, dan
     `tinggiBarisAbsen` menghitung panjang tulisannya termasuk " (1)". Tiap
     nama kelas dibungkus `.satu-kelas` (`inline-block`) supaya terlipat utuh,
     bukan di tengah nama.
2b. **Kolom Kelas hanya menulis kelas yang ditempatkan operator di ruang itu,**
   keputusan pemilik produk di malam yang sama sesudah melihat ruang XI
   FARMASI A tertulis "XI FARMASI A, XI LAYKES A". Ujian utama kelas di satu jam
   adalah paket yang dikerjakan paling sedikit seperempat siswa kelas itu di jam
   itu, peta `$utama[kelas_id|jam]` dari `$duduk`, tanpa query baru. Kelas hanya
   ditulis di ruang tempat siswanya mengerjakan paket itu, jadi satu siswa
   Kristen di ruang lain tidak membuat kelasnya tertulis di sana. **Cadangan:**
   ruang yang tidak berisi ujian utama kelas manapun, misalnya Lab 1 khusus
   agama lain, tetap menulis semua kelasnya. Bagi kelas tetap tertulis di kedua
   ruang karena paketnya sama. Siswa yang tercecer itu tetap tercatat di daftar
   hadir ruang tempat ia dijadwalkan, jadi jadwalnya yang dibetulkan operator.
3. **Pengawas, Mata pelajaran, dan TTD sengaja kosong,** diisi tangan. Waktu,
   Kelas, dan Ruang terisi dari jadwal. Jangan menulis `pengawas.nama` tanpa bertanya,
   karena pengawas dari link baru ada setelah ruangnya dibuka. Mapel
   dikosongkan di hari yang sama atas keputusan pemilik produk, karena nama
   mapel ruang campur agama terlalu panjang dan membuat lembar padat. Kolomnya
   tetap ada, lebarnya jangan terlalu sempit. Kunci `mapel` tidak dikirim ke view dan
   `paket.mapel` tidak dimuat. Menulis daftar singkatan mapel hari itu di atas
   tabel ditawarkan dan tidak dipilih.
4. **Ruang ulangan harian dan ruang tanpa siswa tidak ikut,** lewat
   `bukanUlangan()` dan penyaring peserta. Ulangan dijaga gurunya sendiri.
5. **Kop dan dasar CSS kembar dengan `daftar-hadir.blade.php`,** termasuk
   logo kedua di kiri dan logo sekolah di kanan. Kalau kop daftar hadir
   berubah, ubah juga di sini.
6. **Mendatar, ringkas tapi lega,** permintaan pemilik produk di hari yang
   sama sesudah versi tegak yang dirapatkan terasa padat (baris 6,5 mm dan
   teks sering terlipat). A4 mendatar, `.lembar` 277 mm, huruf 12 piksel,
   bingkai penuh tetap. Lebar kolom NO 14, WAKTU 36 (`nowrap`), PENGAWAS 72,
   KELAS 46, RUANG 38, MATA PELAJARAN 38, TTD 33 mm. **Gaya formal hitam
   dengan abu untuk bagian penting,** permintaan pemilik produk di malam yang
   sama: tulisan dan garis `#000`, judul kolom latar abu tua `#404040`
   bertulisan putih tebal kapital 11 piksel berjarak huruf, pemisah jenjang
   latar abu muda `#e7e7e7` bertulisan hitam tebal, garis luar tabel dan garis
   bawah kepala tabel 1,5 piksel, NO dan jam huruf Arial biasa dengan
   `tabular-nums`, Kelas dan Ruang rata tengah. Kelas yang dibagi tetap hitam
   tebal. `print-color-adjust: exact` di `th` dan `.pemisah` wajib, kalau tidak
   latar abunya tidak tercetak. Urutannya: gaya gambar contoh (latar biru muda,
   tulisan biru tua, jam huruf mesin ketik `Consolas`, garis abu `#94a3b8`),
   lalu hitam semua tanpa warna, lalu pemilik produk minta tetap ada warna
   formal untuk yang penting saja. Biru ditanyakan dan ditolak ("kenapa harus
   biru?"), begitu juga warna sekolah dan merah marun. Jangan mengganti
   warnanya tanpa bertanya. Mendatar membuat kolom Kelas
   jarang terlipat, jadi baris tidak perlu dirapatkan. Jumlah ruang per hari
   tentatif tergantung sekolah, jadi tinggi baris dihitung `tinggiBarisAbsen`:
   **satu lembar kalau barisnya masih paling pendek 7 mm, selain itu dua lembar
   dengan baris selega mungkin**, paling tinggi 9 mm dan paling pendek 6,5 mm.
   Baris yang kelasnya diperkirakan terlipat (`ABSEN_HURUF_KELAS` 24 huruf,
   diukur: "X FARMASI A, X FARMASI B" pas selebar kolom 46 mm) dihitung 9,5
   mm, jadi baris lain dirapatkan supaya jumlahnya tetap muat. Sisa tinggi
   `ABSEN_HALAMAN_PERTAMA_MM` 147 dan `ABSEN_HALAMAN_KEDUA_MM` 180 diukur
   lewat Chrome: kop sampai tabel 33 mm, kepala tabel 7 mm, dan judul kolom
   kapital tetap sebaris. Ditakar ulang lewat PDF Chrome tanpa layar dengan
   tiga pemisah jenjang: 15 baris satu lembar berbaris 8,4 mm, 18 baris dua
   lembar karena satu kelasnya ("XII LAYKES A, XII LAYKES B") terlipat, 21
   dan 30 baris dua lembar berbaris 9 mm, 45 baris dua lembar berbaris 6,5
   mm, 54 baris tiga lembar. Pindah otomatis ke tegak kalau
   ruangnya lebih dari itu ditawarkan dan belum dibuat. Kalau kop, huruf, atau
   lebar kolom diubah, ukur ulang dua konstanta tinggi itu. Belum dicoba dengan
   logo, data sungguhan, dan printer sekolah.

Tesnya di `tests/Feature/Pengawas/AbsenPengawasTest.php`, sudah dibuktikan
merah sebelum kodenya ada.

## Perubahan 1 Desember 2026: bagi kelas yang sudah dijadwalkan

Pemilik produk bertanya apakah operator bisa membagi satu kelas ke dua ruang
walaupun ujiannya sudah terlanjur dijadwalkan. Dulu jalannya memutar: Batalkan
lalu jadwalkan ulang tiap mapel tiap jam, atau Keluarkan satu per satu lalu
Jadwal susulan. Dipilih lewat contoh X FARMASI A 30 siswa yang ruangnya hanya
muat 15: **tombol Bagi kelas di rinci jadwal, diisi sekali, berlaku untuk
semua jadwal kelas itu di ruang itu yang belum dimulai.** Satu jadwal saja dan
tanpa fitur baru tidak dipilih. Pertanyaan pertama berisi pilihan bertingkat
dibalas "coba jelaskan dengan mudah". Yang berhasil: lembar daftar nama di
pintu ruang, satu lembar per jam. PRD 7.4 sudah diperbarui. Tidak ada migrasi.

Tombolnya `tombol-sekunder tombol-kecil` di samping Tambah peserta di
`Operator/SesiRinci.vue`, hanya selama `bisaDiubah` dan ruangnya berisi siswa.
Alamatnya `POST /operator/sesi/{sesi}/bagi` (`SesiUjianController::bagiKelas`,
`BagiKelasRequest`). Hal yang gampang rusak:

1. **Absen dari `AbsenKelas::nomor` seisi kelas,** sama dengan Bagi kelas di
   Jadwalkan ujian dan nomor daftar hadir. Absen sesudah batas yang pindah.
2. **Jadwal yang ikut:** tahun ajaran sesi ini, `ruangan` sama persis,
   `terjadwal`, `jadwal_selesai > now()`, `bukanUlangan()`, dan berisi siswa
   kelas itu sesudah batas yang `belum_masuk`. Kelas lain di ruang ini dan
   kelas yang sama di ruang lain tidak disentuh.
3. **Ruang tujuan per jadwal pada `jadwal_mulai` yang sama.** Yang sudah ada
   ditumpangi dan jam selesainya mundur ke jam selesai ruang asal, tidak
   pernah maju. Yang belum ada dibuat dengan jam salinan ruang asal, jadi dua
   ruang baru di hari berbeda tidak mungkin bertumpuk.
4. **Semua atau tidak sama sekali,** pola `batalkan`: semua pemeriksaan di
   dalam transaksi dulu, kalimatnya dikembalikan, baru menulis. Yang menolak:
   ruang tujuan sudah dibuka, dipakai ulangan harian, atau bertumpuk lewat
   `JadwalSiswa::ruangTerpakai`. Tujuan yang sama dengan ruang ini tanpa
   peduli huruf besar dan batas tanpa siswa sesudahnya ditolak di isian.
5. **Jadwal asal dan tujuan yang sudah ada dikunci bersama urut id** lewat
   `lockForUpdate`, pola `JadwalSiswa::ikutiSasaran`, lalu jadwal asal yang
   keburu dibuka dilewati.
6. **Siswa dipindah lewat `update` `sesi_id`,** bukan dihapus lalu dibuat,
   jadi paket, `sudahIkut`, dan `sibuk` tidak berubah karena jamnya sama.
7. **Nama ruang asal dan tujuan ditulis ulang lewat `namaSesi`,** ruang asal
   yang jadi kosong dihapus seperti Batalkan, dan kalau jadwal yang sedang
   dibuka ikut terhapus halaman kembali ke daftar Jadwal ujian.
8. **Kartu `KartuPopup` membaca prop `bagi`,** `Inertia::optional` dari
   `dataBagi`, dimuat `router.reload({ only: ['bagi'] })` saat tombol diketuk.
   Isinya kelas di ruang ini, jadwal ruang ini beserta absen dan mapel tiap
   siswa, `jadwalAda` untuk "bergabung dengan", dan nama ruang untuk
   `datalist`. Pratinjaunya `rencanaBagi` di `resources/js/jadwal.js`. Batas
   kosong berarti separuh lewat `batasBagian`, tujuan kosong berarti
   `X FARMASI A (2)`, sama dengan Jadwalkan ujian.
9. Ruang tujuan baru belum punya link per ruang, link pengawas bersama tetap
   berlaku. Daftar hadir yang terlanjur dicetak perlu dicetak ulang, nomornya
   tetap karena dari buku absen.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan dua jadwal
uji XII DKV 1 di SMK Contoh yang sudah dihapus lagi: kartu menyebut dua jadwal,
isian batas membuang huruf, batas 7 memindah absen 8 sampai 10 ke XII DKV 1 (2)
di kedua hari, lalu batas 4 menumpang ruang itu dengan tulisan bergabung, tanpa
geser ke samping di HP. Daftar hadir ruang baru bernomor 5 sampai 10. Tesnya di
`tests/Feature/Operator/BagiKelasTerjadwalTest.php`, `IsolasiSekolahTest`, dan
`tests/js/jadwal.test.js`, sudah dibuktikan merah sebelum kodenya ada.

## Perubahan 1 Desember 2026: siswa ujian lain ikut ruang kelasnya

Pemilik produk melihat ruang XI FARMASI A di absen pengawas tertulis "XI
FARMASI A, XI LAYKES A", padahal pembagian ruangnya menaruh XI LAYKES A di sana
dan XI FARMASI A di ruang lain. Dugaan penyebabnya siswa Kristen XI FARMASI A:
saat Agama Kristen dijadwalkan, mereka ditaruh di ruang yang namanya sama
dengan kelasnya. Data server belum dilihat. Pemilik produk memutuskan siswa yang
ujiannya lain mengikuti ruang tempat kelasnya ditempatkan operator, dan absen
hanya menulis kelas yang ditempatkan operator (butir 2b bagian absen pengawas).
PRD 7.4 sudah diperbarui. Tidak ada migrasi.

Perumpamaan yang berhasil sesudah penjelasan pertama tidak dipahami: lembar
absen menyalin daftar nama di pintu ruang, dan Rina dari XI FARMASI A yang ujian
Agama Kristen terdaftar di pintu ruang XI FARMASI A walaupun teman sekelasnya di
ruang lain.

Hal yang gampang rusak:

1. **`jadwalAda` membawa `kelas` tiap jadwal,** `{ id, siswa, dari, sampai }`,
   jumlah siswa kelas itu di ruang itu dan rentang absennya, dari satu query
   peserta join `anggota_kelas` tahun aktif lalu `AbsenKelas::nomor`. Absennya
   baris buku absen seisi kelas, sama dengan `urut` siswa paket.
2. **`susunanDiJam` di `resources/js/jadwal.js`:** ruang kelas di jam itu adalah
   jadwal berisi paling sedikit seperempat kelas (`siswa * 4 >= jumlah`), sama
   dengan `ruangTerakhir`, jadi siswa yang terlanjur tercecer tidak dihitung.
   Dua ruang berabsen berurutan berarti dibagi dengan batas absen terbesar ruang
   pertama, selain itu utuh di ruang terbanyak. Ruangnya `RUANG_LUAR`, jadi
   server menumpang jadwal itu (satu token, Bergabung dengan). Diuji
   `tests/js/jadwal.test.js`.
3. **`pakaiSusunanAwal` di `JadwalkanUjian.vue`** memakai `susunanTerakhir` lalu
   menimpa kelas yang ditemukan `susunanDiJam`, dengan ruang dan batas lamanya
   dibuang dulu. Nama ruang yang diganti tidak dibuang, supaya teman seruang
   yang menunjuk kelas itu tetap memakai nama ruangnya. Hanya kalau jamnya satu
   dan sudah terisi.
4. **Mengubah jam pertama, termasuk Jam yang sama, menghitung ulang susunan
   hanya selama Urungkan masih mati,** lewat `ubahJam`. Pindahan operator tidak
   pernah ditimpa.
5. **`papanSesi` tidak menawarkan ruang kosong yang namanya sama dengan ruang
   terisi,** karena ruang bernama kelas itu kini bisa dipakai kelas lain.

Yang diterima dengan sadar: jadwal yang sudah tersimpan tidak berubah sendiri,
jadi siswa yang terlanjur tercecer dibetulkan operator dengan Batalkan lalu
jadwalkan lagi. Kalau ujian agama dijadwalkan lebih dulu dari ujian kelasnya,
tidak ada ruang yang bisa diikuti. Bagian Bagi kelas yang isinya kurang dari
seperempat kelas tidak dihitung. Jadwalkan dengan lebih dari satu jam tidak
memakai aturan ini.

Diperiksa lewat browse di 1366 piksel di porta 8020 dengan jadwal uji Lab Uji
berisi XII DKV 1 untuk Matematika dan paket 20 yang dikunci sementara: XII DKV 1
langsung di Ruang Lab Uji dengan tulisan Bergabung dengan 10 siswa Matematika,
pindah jam ke 10:00 melepasnya, dan kembali ke 07:45 memasangnya lagi. Data
ujinya sudah dihapus dan paket 20 kembali draf. Tesnya di `SesiUjianTest`,
`AbsenPengawasTest`, dan `tests/js/jadwal.test.js`.

## Perubahan 2 Desember 2026: satu ruang sekali di link pengawas bersama

Di link pengawas bersama satu ruang dulu muncul berkali kali, satu kartu per
jam ujian beserta daftar mapelnya. Pemilik produk minta pilihan ruang jadi
dropdown yang tidak muncul per mata pelajaran. **Tiap ruang muncul sekali di
dropdown Ruang, lalu dropdown Jam berisi jam ujian ruang itu, satu jam sekali
pilih,** karena pengawas berganti tiap jam di ruang yang sama. Pengawas yang
menjaga dua jam memilih lagi untuk jam berikutnya. PRD bagian 3 sudah
diperbarui. Tidak ada migrasi.

Versi pertama di hari yang sama (commit `5dec713`) membuat satu pilihan ruang
mengambil semua jamnya, lalu diralat pemilik produk karena pengawas berganti
tiap jam. Jangan kembali ke bentuk itu tanpa bertanya. Centang beberapa jam
sekaligus ditawarkan dan tidak dipilih.

Hal yang gampang rusak di `JagaController::buka` dan `Pages/Pengawas/Jaga.vue`:

1. **Ruang dikenali lewat `ruangan` yang sama persis,** sama dengan cetak
   daftar hadir per ruang. Nama ruang berupa angka saja jadi kunci angka di
   `groupBy`, jadi ditulis ulang sebagai teks.
2. **Prop `ruang` satu per ruang berisi `jam`,** yaitu jam yang bukan milik HP
   ini dan belum lewat, masing masing `id`, `mulai`, `selesai`, `keadaan`, dan
   `pengawas`. Ruang yang semua jamnya diawasi orang lain jadi pilihan mati
   `XII DKV 2 · diawasi Pak Joko`, begitu juga jamnya. Urut
   `UrutKelas::banding` atas nama ruang. Query mapel dan `nomor_sesi` sudah
   dibuang.
3. **Prop `milik` satu kartu per jam,** urut jam lalu nama lewat
   `UrutKelas::ruang`, karena tiap jam dipegang terpisah.
4. **`pilih` dan `lepas` per jam** lewat `sesi_id`, sama dengan sebelum
   perubahan ini. Kalimat bentrok sekarang menyebut ruang dan jamnya, "Anda
   sudah memegang Lab 1 pukul 12:00.", dan pesan berhasil menyebut jamnya.
5. **Dropdown Ruang bernilai nama ruang (`ruangDipilih`), dropdown Jam bernilai
   `sesi_id`.** Sejak sore hari yang sama dropdown kedua bernama Mapel dan
   menulis mapelnya, lihat bagian berikutnya. Ruang yang jam kosongnya hanya satu langsung terpilih. Sesudah
   berhasil `sesi_id` dikosongkan, jadi jam lain di ruang yang sama tidak
   terpilih sendiri.
6. **Link per ruang (`LinkController`) tidak berubah.**

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020 dengan empat ruang
uji sementara di SMK Contoh yang sudah dihapus lagi beserta akun pengawasnya:
XII DKV 1 dua jam tampil sekali, memilih jam 11:00 hanya mengisi jam itu, HP
pengawas lain melihat jam 11:00 diawasi Bu Rina dan jam 09:00 langsung
terpilih. Tesnya di `JagaTest`, sudah dibuktikan merah di kode sebelumnya.

## Perubahan 2 Desember 2026: sisi pengawas dirancang ulang

Pemilik produk menilai sisi pengawas masih ribet: pergantian ruang dan mapel
membingungkan, papan pantau tidak memilah mapel, dan pantau operator kurang
rapi. Di sekolahnya **pengawas tidak terikat ruang**: Bu Rina menjaga X DKV
pukul 07.30 lalu Lab 1 pukul 10.00, dan **operator tidak mengatur ruang
pengawas**. Dipilih lewat cerita Bu Rina: sesudah Tutup sesi langsung tampil
ruang jam berikutnya (kembali ke layar awal tidak dipilih), urutan pilih tetap
jenjang, ruang, lalu mapel (jam dulu tidak dipilih), papan pantau hanya ujian
yang sedang dijaga (tab jam dan jadwal ruang tidak dipilih), ruang campur
dipilah per mapel, dan beranda operator jadi tabel kelas kali jam yang
menggantikan kartu (bisa dipilih Tabel atau Daftar tidak dipilih). Tombol
Lanjut di papan dan info "Berikutnya" selama ujian sempat ditawarkan lalu
gugur, karena aplikasi tidak tahu ke mana pengawas pergi. PRD 3 dan 11.4 sudah
diperbarui. Tidak ada migrasi, tidak ada alamat baru, alamat API tetap tujuh.

Pertanyaan yang berhasil: satu cerita yang sama untuk semua pertanyaan (Bu
Rina, Ruang X DKV, Matematika lalu Bahasa Indonesia) dengan pratinjau layar.
Pilihan "operator yang mengatur" langsung dibantah pemilik produk, jadi jangan
menawarkan jadwal pengawas buatan operator tanpa bertanya.

**Link bersama** (`JagaController`, `Pages/Pengawas/Jaga.vue`). Hal yang
gampang rusak:

1. **Jenjang, kelas, dan mapel tiap ruang satu query `isiRuang`,** leftJoin
   kelas di tahun ajaran sesi supaya ruang yang siswanya tanpa kelas tetap
   membawa mapel. Jenjang yang kosong dibuang lewat `filter`.
2. **Tiap butir `jam` dan kartu Ruang Anda membawa `mapel`.** Pilihan
   dropdown Mapel ditulis `labelJam`, dengan jam di belakang hanya kalau dua
   pilihan di ruang yang sama bermapel sama. Jam yang terpilih ditulis kecil
   di bawah dropdown.
3. **Kalimat bentrok, sudah diawasi, dan berhasil lewat `sebutRuang`,**
   misalnya "Anda memegang Lab 1 pukul 10:00, Bahasa Indonesia." Ruang tanpa
   siswa tetap tanpa mapel.
4. **`SesiController::tutup` mengantar pengawas ke link bersama
   `?selesai={id}`** kalau sekolah punya `kunci_pengawas`, juga untuk pengawas
   dari link per ruang. Tanpa link bersama tetap `alamatLink`. Pengalihan 401,
   403, dan 419 papan pantau tidak diubah.
5. **`sesudah()` hanya untuk sesi milik HP ini yang sudah `ditutup`.** Jam
   berikutnya adalah jam mulai paling awal di antara ruang yang belum lewat
   yang mulai sesudah jam mulai ruang tadi, jadi ruang di jam itu yang masih
   berjalan tanpa pengawas ikut tertawar. `berikutnya.milik` terisi kalau HP
   ini sudah memegang ruang di jam itu.
6. **Kartunya form sendiri (`lanjut`) yang mengirim ke `pilih` yang sama,**
   jadi kunci baris, bentrok, dan pembuatan akun tidak ditulis ulang. Sesudah
   berhasil alamatnya tanpa `selesai`, jadi kartunya hilang sendiri. Saya
   tidak jaga lagi hanya menyembunyikan kartu di layar.

**Papan pantau.** `pilahMapel` di `resources/js/hadir.js` memilah per mapel
dengan urutan server tetap di dalamnya, supaya terkunci dan terputus tetap di
atas. Berbeda dari `kelompokkanHadir` yang mengurutkan kelas dan absen.
`pilahTampil` di `PapanPantau.vue` hanya kalau mapelnya lebih dari satu, angka
tiap mapel dari seluruh siswa mapel itu, dan mapel yang kosong sesudah
disaring disembunyikan.

**Beranda Pengawasan operator.** Hal yang gampang rusak:

1. **Baris tabel dari `App\Support\BarisJadwal::untuk`,** pindahan dari
   `Operator\SesiUjianController::index`, dipakai keduanya. Kelasnya dijoin ke
   `sesi_ujian.tahun_ajaran_id`, bukan tahun aktif. Sesinya wajib memuat
   `pengawas:id,nama` dan `peserta_count`.
2. **Prop `jadwal` hanya untuk operator,** baris `BarisJadwal` ditambah
   `token`, `ringkasan`, dan `terkunci`. Rincian dan tombol lembar kecil
   dibaca dari prop `sesi` lewat id, jadi `teksToken` dan `PulihkanRuang`
   tidak berubah. Penyegaran 30 detik wajib memuat `jadwal` juga.
3. **`susunJadwalHari` meneruskan `pengawas`, `token`, `ringkasan`, dan
   `terkunci` ke tiap isi sel.** Jadwal ujian tidak mengirimnya, jadi
   nilainya kosong di sana.
4. **Kerangka tabel `Komponen/TabelKelasJam.vue`** dengan slot `sel` berisi
   `isi` dan `kelas`, dipakai Jadwal ujian (`SelJadwal`) dan beranda
   (`SelPantau`). `titikMapel` pindah ke `jadwal.js`. Kalau tabel Jadwal ujian
   diubah, beranda ikut.
5. **`SelPantau` tidak dilipat** dan menggabung isi berid sama jadi satu
   tombol, karena ruang campur satu token dan satu pengawas. Ruang ditulis
   hanya kalau bukan nama kelas barisnya. Belum masuk hanya ditulis untuk
   ruang berjalan.
6. **Tab jenjang awal jatuh ke jenjang yang perlu ditolong** (`perluTolong`,
   siswa terkunci atau terputus), dan tab itu bertitik merah. Pita "N ruang
   perlu ditolong" menyaring tabel lewat `hanyaTolong`, mati sendiri begitu
   jumlahnya nol.
7. **Guru dan pengawas tetap kartu lama** di halaman yang sama, tanpa kotak
   Urutkan. `PilihUrutan` dan `urutRuang.js` tetap dipakai Simulasi.

Diperiksa lewat browse di porta 8020 dengan ruang uji sementara di SMK Contoh
yang sudah dihapus lagi: pengawas di 360 piksel memilih Kelas XII, XII DKV 1,
lalu "Bahasa Indonesia, Matematika", papan ruang campur terpilah dua mapel,
Tutup sesi mengantar ke kartu jam berikutnya dengan ruang yang sudah diawasi
Budi tertulis mati, dan Jaga ruang ini memegang XII DKV 1 jam berikutnya.
Operator di 1366 dan 360 piksel: tab Kelas XII bertitik merah terbuka sendiri,
kotak berisi pengawas, token, dan angka, lembar kecil, tanpa geser ke samping
di HP. Tesnya di `JagaTest`, `tests/js/hadir.test.js`, dan
`tests/js/jadwal.test.js`.

## Perubahan 2 Desember 2026: cadangan video supaya layar siswa tidak mati

Pemilik produk minta layar mati tidak lagi mengunci soal siswa. Dijelaskan
bahwa HP tidak bisa membedakan layar mati dari pindah ke WA, karena keduanya
terbaca halaman tidak terlihat. Ditanya lewat cerita Siti yang membaca soal
cerita panjang: layar mati sendiri dan tombol daya sama seringnya, dan pemilik
produk memilih **aturan kunci tetap, layarnya dijaga supaya tidak mati
sendiri**. Dua pilihan lain tidak dipilih: kembali dalam 10 detik tidak
dikunci (siswa bisa mengintip Google sebentar), dan tidak pernah dikunci.
Menekan tombol daya tetap mengunci. Jangan membuat layar mati tidak mengunci
tanpa bertanya lagi. PRD 9.5 dan tabel risiko bagian 12 sudah diperbarui.
Tidak ada perubahan server.

**Sejak 4 Desember 2026 butir 2 sampai 4 di bawah sudah diganti klip NoSleep,**
lihat bagian berikutnya. Butir 1 dan 5 tetap berlaku.

Cadangannya di `resources/js/ujian/layarMenyala.js`, dipakai layar ujian dan
papan pantau pengawas. Hal yang gampang rusak:

1. **Wake Lock tetap yang pertama.** Video hanya diputar kalau
   `nav.wakeLock` tidak ada atau permintaannya ditolak, dan dibuang begitu
   Wake Lock berhasil.
2. **Videonya siaran `canvas.captureStream(1)` di `srcObject`, bukan
   berkas,** jadi tidak ada yang diunduh, tetap jalan saat jaringan mati, dan
   tidak perlu disimpan service worker. Kanvas 2x2 piksel digambar ulang tiap
   `tahan()` supaya siarannya tidak dianggap diam.
3. **Dipasang di halaman, bukan `display: none`,** 2x2 piksel di pojok kiri
   bawah, `opacity` 0,01, `pointer-events: none`, `aria-hidden`. Chrome
   menghentikan video yang tidak terlihat. `tahan()` memutar lagi video yang
   berhenti, misalnya sesudah halaman tersembunyi.
4. **`bisaMenyala()` benar kalau Wake Lock dipegang atau video diputar.**
   Bawaannya benar kalau salah satu fiturnya ada, jadi kalimat
   `PESAN_LAYAR_BISA_MATI` hanya tampil kalau keduanya gagal. Pemeriksaan
   `captureStream` dihitung sekali saat penahan dibuat.
5. `catatKeluar`, `visibilitychange`, dan `ujian/fokus.js` tidak diubah.

**Belum terbukti di HP sungguhan dan wajib dicoba sebelum ujian.** Chrome baru
mungkin hanya menahan layar untuk video yang cukup besar, jadi video 2 piksel
bisa tidak berpengaruh di sana. Di Chrome baru Wake Lock biasanya ada, jadi
yang paling ditolong Chrome lama dan alamat http. Coba di HP Android: lewat
alamat http laptop, lewat https dengan hemat baterai menyala, dan soal
didiamkan melewati waktu layar mati HP. Kalau 2 piksel tidak cukup, ukurannya
dinaikkan, dan itu ditanyakan dulu ke pemilik produk.

Diperiksa lewat browse di 360 piksel di porta 8020 dengan ruang uji sementara
di SMK Contoh yang sudah dihapus lagi: Chromium tanpa layar menolak Wake Lock,
video terpasang dan diputar, kartu Mulai mengerjakan tidak lagi menulis kalimat
layar bisa mati, dan halaman tidak bisa digeser ke samping. Tesnya di
`tests/js/layarMenyala.test.js`.

## Perubahan 4 Desember 2026: cadangan video memakai klip NoSleep

Layar HP siswa masih padam sendiri di tengah ujian walaupun server sudah versi
2 Desember, dan sebagian siswa juga menekan tombol daya sendiri. Keduanya
mengunci soal dan membunyikan alarm, lalu siswa yang sudah selesai minta
dikumpulkan pengawas supaya tidak terkunci lagi. Pemilik produk ingin layar
dipaksa tetap hidup. Sudah dijelaskan bahwa halaman web hanya bisa meminta,
tidak bisa memaksa, dan tombol daya tidak bisa dicegah. Dari tiga jalan yang
ditawarkan pemilik produk memilih **memperkuat cadangan video**. Menahan siswa
di kartu Mulai sampai HP-nya mau menahan layar, tanda Layar bisa mati di papan
pantau, dan aplikasi Android khusus tidak dipilih. Kumpulkan lebih awal dengan
layar tunggu sesudah kumpul sempat dirancang di hari yang sama dan ditunda.
Server tidak berubah, tidak ada migrasi.

Penjelasan yang berhasil: siswa menitip pesan ke satpam supaya lampu kelas
jangan dimatikan, tetapi saklarnya tetap di tangan satpam.

Cadangannya sekarang cara NoSleep.js 0.12.0 (MIT): klip webm dan mp4 sungguhan
di `resources/js/ujian/videoSenyap.js`, disalin dari `src/media.js` paket itu
tanpa menambah dependensi. Hal yang gampang rusak:

1. **Video tidak bisu dan tidak dipasang di halaman,** sama persis dengan
   NoSleep. Video bisu yang tidak terlihat dihentikan Chrome, video bersuara
   yang diputar sesudah ketukan tidak. Jangan menambahkan `muted` atau
   memasangnya di `body` lagi.
2. **Video bersuara baru boleh diputar sesudah halaman disentuh.** Yang pertama
   berhasil biasanya ketukan Mulai mengerjakan, yang memanggil `tahan()`.
   Penolakan `NotAllowedError` sebelum itu **tidak** membuat `bisaMenyala()`
   salah lewat `videoDitolak`, supaya kartu Mulai tidak menyebut layar bisa
   mati hanya karena belum diketuk. Galat lain, misalnya klip tidak bisa
   diputar, tetap membuatnya salah.
3. **Klip webm terbaca 1,048 detik di Chromium,** jadi yang berlaku jalur
   `timeupdate` yang melompat ke detik acak sebelum 0,5, bukan `loop`. Dicoba
   lewat browse: sesudah 5 detik video masih berputar dengan 19 lompatan.
   Kalau berhenti pun `tahan()` tiap detik memutarnya lagi.
4. **`adaVideo` dibaca dari `canPlayType` elemen video,** bukan
   `captureStream`. Video dibuang lewat `pause` dan dilepas referensinya, tanpa
   `remove`.
5. Klipnya ikut potongan `layarMenyala` hasil bangun, sekitar 13 KB, dipakai
   layar ujian dan papan pantau, jadi tetap jalan saat jaringan mati.

**Belum terbukti di HP sungguhan dan wajib dicoba pemilik produk:** buka ujian
lewat alamat http laptop di wifi yang sama (tanpa Wake Lock, jadi yang bekerja
murni video), setel waktu layar mati HP ke 15 detik, ketuk Mulai mengerjakan,
lalu diamkan dua menit. Ulangi dengan hemat baterai menyala dan di browser
bawaan HP murah. Perhatikan juga apakah muncul kontrol media di bilah
notifikasi Android, karena videonya tidak bisu.

Tesnya di `tests/js/layarMenyala.test.js`.

## Perubahan 2 Desember 2026: layar pengawasan operator tiap 5 detik

Pemilik produk minta papan pantau di sisi operator diperbarui realtime. Papan
pantau satu ruang sudah bertanya tiap 5 detik, tetapi beranda Pengawasan (tabel
kelas kali jam) dan Semua siswa hari ini masih menyegar penuh tiap 30 detik.
Dipilih: **keduanya ikut, tiap 5 detik tanpa program baru di server**.
Websocket ditawarkan lagi dan tidak dipilih, sama dengan keputusan 18 November.
Tidak ada migrasi, tidak ada alamat baru, alamat API tetap tujuh.

Polanya sama dengan papan pantau satu ruang: tiap 5 detik layar memuat ulang
prop `penanda` saja, dan daftar lengkap hanya dimuat kalau penandanya berubah,
gagal dibaca, atau tiap putaran keenam, karena keadaan terputus, waktu habis,
dan pita tidak hadir berubah oleh jam, bukan oleh data. Hal yang gampang rusak:

1. **Satu pintu di layar `segarDenganPenanda` di `resources/js/segar.js`,**
   memakai `perluSegarPenuh` dan `JEDA_PANTAU_DETIK` dari `keluarHalaman.js`.
   `muatUlang` sekarang mengembalikan props halaman yang baru, atau null kalau
   gagal. Diuji `tests/js/segar.test.js`.
2. **Penanda ikut halaman pertama sebagai `fn () =>`, bukan
   `Inertia::optional`,** supaya putaran pertama tidak perlu memuat lengkap
   lagi. Layar menerimanya lewat prop `penanda`.
3. **Prop berat wajib closure.** `SesiController::index` membaca semuanya lewat
   `bacaBeranda`, dipanggil sekali per permintaan lewat closure `$baca`, dan
   `sesi`, `jadwal`, serta `tidakHadir` memakai `fn () =>`. `hariIni` juga
   membungkus `sesi` dan `peserta`. Tanpa itu tanya penanda tiap 5 detik ikut
   membaca `KeadaanPeserta::daftar` untuk 500 siswa, karena Inertia hanya
   melewati closure yang tidak diminta. Prop baru yang berat di kedua halaman
   wajib ikut dibungkus. `BukaRuang::bukaSendiri` sengaja tetap di luar,
   karena itu jaring kalau penjadwal mati.
4. **`KeadaanPeserta::penandaHariIni(sekolah, denganJawaban)`:** sidik md5
   semua sesi sekolah itu hari ini (id, status, token, pengawas, ruang, jam)
   ditambah agregat peserta. Agregatnya satu helper `angkaPeserta`, dipakai
   juga penanda papan pantau satu ruang, dan sejak hari ini ikut menjumlah
   `jumlah_buka_kembali`. Kalau tabel atau baris siswa mulai menampilkan kolom
   peserta lain, tambahkan kolomnya ke helper itu.
5. **Beranda tanpa jumlah jawaban, Semua siswa hari ini dengan.** Tabel beranda
   tidak menulis terjawab, jadi tanpa itu berandanya tidak memuat ulang tiap
   ada jawaban masuk. Akibat yang diterima: selama ujian berjalan Semua siswa
   hari ini memuat ulang lengkap hampir tiap 5 detik, satu `KeadaanPeserta::daftar`
   untuk semua siswa hari itu per tab operator.
6. **Pilihan ruang Semua siswa hari ini sekarang ikut disegarkan,** karena
   `sesi` ikut dimuat bersama `peserta`.
7. Tombol di baris siswa Semua siswa hari ini langsung memuat `peserta` dan
   `penanda`, tanpa menunggu putaran.

Diperiksa lewat browse di 1366 piksel di porta 8020 dengan ruang uji sementara
XII DKV 1 di SMK Contoh yang sudah dihapus lagi: selama tidak ada perubahan
hanya `penanda` yang diminta tiap sekitar 5 detik, siswa yang dikunci lewat
skrip PHP muncul sebagai "1 terkunci" beserta pita perlu ditolong dalam satu
putaran, lembar ruang yang sedang terbuka tetap terbuka dan angkanya ikut
berganti, dan di Semua siswa hari ini kunci yang dibuka lewat skrip PHP hilang
dalam satu putaran. Tesnya di `HariIniTest` dan `tests/js/segar.test.js`.

## Perubahan 2 Desember 2026: iPhone tanpa layar penuh

Siswa iPhone Safari terkunci "Soal dikunci, Panggil pengawas" beberapa detik
sesudah soal muncul tanpa menyentuh apa pun. Pemilik produk minta khusus
iPhone **tidak perlu layar penuh sama sekali, tetapi soal tetap terkunci saat
pindah aplikasi atau pindah tab**. Ditanya soal layar notifikasi dan pusat
kontrol: dipilih **tidak mengunci** di iPhone (tetap mengunci seperti Android
tidak dipilih), supaya Safari yang salah melapor tidak mengunci siswa yang
hanya membaca. PRD 11.2 sudah diperbarui. Server tidak berubah, tidak ada
migrasi, alamat API tetap tujuh. Android, PC lab, dan iPad tidak berubah.

Hal yang gampang rusak:

1. **`layarPenuhAda` di `Siswa/Ujian.vue` adalah
   `! layarPenuh.diIphone() && layarPenuh.didukung()`.** `diIphone` membaca
   `iPhone` atau `iPod` di userAgent, sebagai jaring kalau suatu hari iOS
   memunculkan Fullscreen API di iPhone. iPad melapor sebagai Macintosh dan
   tetap memakai layar penuh.
2. **Di HP tanpa layar penuh yang mengunci hanya `visibilitychange`:** pindah
   aplikasi, pindah tab, dan kunci layar. Penjaga tiap detik
   (`buatPenjaga({ aktif: layarPenuhAda })`) dan `blur` tidak dipasang.
   Jangan memasang `blur` lagi untuk iPhone tanpa bertanya.
3. **Layar penuh semu dibuang:** kelas `layar-semu` dihapus dari `app.css`,
   halaman selalu `min-h-screen`, dan tidak ada lagi gulir satu piksel di
   `mulaiMengerjakan` maupun `keSoal`.
4. **Kartu Mulai mengerjakan tetap tampil di iPhone** (keputusan 22 November
   2026, berisi nama, kelas, dan Bukan akun saya), dengan judul Siap
   mengerjakan dan kalimat `PESAN_SEBELUM_MULAI_TANPA_LAYAR_PENUH` di
   `ujian/pesan.js`.

Belum dicoba di iPhone sungguhan maupun lewat browse. Yang wajib dicoba: diam
membaca soal semenit, menggulir, dan menarik pusat kontrol tidak mengunci,
lalu pindah aplikasi dan pindah tab Safari mengunci. Halaman ujian disimpan
service worker, jadi siswa yang sudah membuka ujian sebelum perbaikan dipasang
membuka ulang halamannya saat ada internet. Tesnya di
`tests/js/layarPenuh.test.js` dan `tests/js/fokus.test.js`.

## Perubahan 2 Desember 2026: rilis nilai lebih dekat dan kunci salah diingatkan

Pemilik produk bertanya alur guru sesudah ujian selesai sampai nilai keluar.
Alurnya sudah lengkap, tetapi peringatan "3 soal perlu Anda periksa sebelum
nilai dirilis" hanya ada di tab Analisis soal sedangkan tombol Rilis di layar
lain, guru bolak balik ke daftar Hasil hanya untuk merilis, paket tanpa esai
tidak pernah bertanda Ujian masih berlangsung sehingga Rilis tampil lalu
ditolak, dan pekerjaan beranda "siap dirilis" hanya membuka daftar. Pemilik
produk memilih keempat perbaikan. PRD tidak berubah aturannya, tidak ada
migrasi.

Tombol Rilis nilai sekarang di tiga tempat: daftar Hasil, kartu ringkasan
Rekap nilai, dan layar selesai Koreksi esai sesudah esai terakhir dinilai.
Semuanya ke `HasilController::rilis` yang sama. Daftar Hasil bertanda Siap
dirilis biru, dan "3 soal mungkin salah kunci" merah. Pekerjaan beranda rilis
menuju `/guru/hasil/{id}/rekap`. Hal yang gampang rusak:

1. **Satu sumber `HasilController::infoRilis`,** null kalau ujian belum selesai
   (`KoreksiEsai::alasanBelumBisa`), esai belum beres, atau semua yang
   mengumpulkan sudah dirilis. Isinya `siswa`, `tampilkan_nilai`, dan
   `perlu_diperiksa`. Segel diperiksa pemanggilnya. Daftar Hasil hanya
   memanggilnya untuk paket yang syarat murahnya sudah lolos, dan Koreksi esai
   hanya kalau `daftarEsai` sudah habis, karena `AnalisisButir::hitung` membaca
   semua jawaban mentah. Rekap memakai `$butir` yang sudah dihitungnya.
2. **`perlu_diperiksa` tidak menghitung esai,** karena esai tidak punya kunci.
   Sesudah jawaban mentah dibuang nilainya 0, karena analisis butir menganggap
   semua soal tidak pernah dijawab benar.
3. **Kunci `belum_bisa_koreksi` di daftar Hasil diganti `belum_selesai`** dan
   dihitung untuk semua paket. `tampilkan_nilai` pindah ke dalam `rilis`.
   Tombol Rilis di daftar hanya tampil kalau `rilis` terisi, jadi paket yang
   esainya belum beres tidak lagi memamerkan Rilis yang pasti ditolak.
4. **Kartu tanya satu pintu `tanyaRilis` di `resources/js/rilis.js`,** diuji
   `tests/js/rilis.test.js`. Kalau ada soal bermasalah, tombolnya Rilis saja
   dan Periksa soal, dan **menutup kartu berarti Periksa soal**, bukan merilis.
   Periksa soal membuka `/guru/hasil/{id}/rekap?tab=butir`, dan
   `RekapNilai.vue` membaca `tab=butir` dari alamat untuk tab awalnya.
5. Rilis dari layar Koreksi esai memakai `preserveState`, jadi layar selesainya
   tetap dan tombolnya hilang sendiri begitu `rilis` dari server jadi null.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020 sebagai Budi SMK
Contoh dengan paket 19 dan 21: daftar Hasil, Rilis di Rekap, layar selesai
Koreksi esai, dan kartu peringatan dengan skor satu soal paket 19 dinolkan
sementara lalu dikembalikan. Rilis tidak ditekan. Tesnya di `RilisNilaiTest`,
`KoreksiEsaiTest`, `PekerjaanGuruTest`, dan `tests/js/rilis.test.js`.

## Perubahan 3 Desember 2026: layar penuh dilonggarkan untuk semua perangkat

Pemilik produk minta layar penuh dilonggarkan untuk seluruh perangkat **untuk
sekarang**, dengan syarat celah keamanan lain tidak ikut dilonggarkan. Android,
PC lab, dan iPad sekarang sama dengan iPhone sejak 2 Desember: kartu Mulai
mengerjakan langsung membuka soal tanpa layar penuh, dan kartu Kembali ke layar
penuh tidak pernah muncul. PRD 11.2 dan tabel risiko bagian 12 sudah
diperbarui. Server tidak berubah, tidak ada migrasi, alamat API tetap tujuh.

Hal yang gampang rusak:

1. **Sakelarnya `DIPAKAI` di `resources/js/ujian/layarPenuh.js`,** bernilai
   false. Menyalakan lagi cukup mengubahnya ke true. Seluruh jalur layar penuh
   di `Siswa/Ujian.vue` (`mintaLayarPenuh`, `saatLayarPenuhBerubah`, kartu
   Kembali ke layar penuh) sengaja dibiarkan dan mati sendiri lewat
   `layarPenuhAda`.
2. **Pengaman lain tidak lagi membaca `layarPenuhAda`, tetapi `jagaJendela`**
   (`! layarPenuh.diIphone()`): penjaga tiap detik `buatPenjaga`, peristiwa
   `blur`, dan kalimat kartu Mulai (`PESAN_SEBELUM_MULAI` yang menyebut jendela
   melayang). Jangan menyatukannya lagi dengan layar penuh, nanti mematikan
   layar penuh ikut membuka jendela melayang.
3. **`buatPenjaga` mencatat ukuran terbesar per arah layar,** kunci `tegak` dan
   `datar` dari `win.screen.width > win.screen.height`. Tanpa layar penuh, bilah
   alamat dan bilah status memakan bagian besar tinggi layar mendatar, jadi HP
   360x780 yang hanya diputar bisa tinggal sekitar 77 sampai 80 persen luas
   tegak dan terkunci. Arahnya dari layar fisik, yang tidak berubah saat jendela
   dibelah atau dikecilkan, jadi keduanya tetap terbaca mengecil. Tes yang
   tidak memberi `screen` tetap satu kunci seperti dulu.
4. **Mengetuk bilah alamat Chrome mengunci,** juga kalau tidak sengaja, karena
   memicu `blur`. Diterima dengan sadar: dari bilah alamat siswa bisa mencari di
   Google tanpa meninggalkan halaman.
5. **iPhone tidak berubah: tanpa `blur` dan tanpa penjaga.** Ditanyakan lagi
   di hari yang sama dan pemilik produk tetap memilih begitu, karena iPhone
   biasa tidak punya jendela melayang maupun layar dibelah dua. Menyalakan
   pengaman di iPhone ditawarkan dan tidak dipilih. Kalau iPhone lipat yang
   bisa membelah layar (dikabarkan iOS 27) mulai dipakai siswa, periksa lagi
   di HP aslinya, karena Safari di sana tetap melapor sebagai iPhone.

Diperiksa lewat browse di 360 piksel di porta 8020 dengan siswa dan ruang uji
sementara XII DKV 1 di SMK Contoh yang sudah dihapus lagi: kartu Siap
mengerjakan dengan kalimat jendela melayang, Mulai mengerjakan membuka soal
tanpa layar penuh, lalu `blur` tiruan, jendela setinggi 370 piksel, dan
`visibilitychange` tiruan masing masing mengunci dengan hitungan keluar naik di
server. **Belum dicoba di HP sungguhan:** memutar HP Android ke mendatar dan
mengetuk bilah alamat. Tesnya di `tests/js/fokus.test.js`, tes rotasi sudah
dibuktikan merah di kode lama.

## Perubahan 3 Desember 2026: pesan operator ke pengawas

Pemilik produk minta operator bisa mengabari pengawas lewat aplikasi, misalnya
"jam ujian diundur 15 menit" atau "Budi pindah ke Lab 1". Dipilih dari
pertanyaan: **satu ruang atau semua ruang** (satu ruang saja dan semua saja
tidak dipilih), **satu arah dengan tanda dibaca** (dua arah dan tanpa tanda
dibaca tidak dipilih), **kartu wajib dan bunyi ditambah notifikasi HP** (pita
yang tidak menghalangi dan kartu tanpa bunyi tidak dipilih), dan **ketik bebas
ditambah pesan cepat**. PRD 11.4 sudah diperbarui. Migrasinya
`2026_12_03_000100_tambah_pesan_pengawas`, alasan tabelnya di
`skema_database.sql` bagian 13.

Alamatnya di kelompok `/pengawas`, di luar langganan dan perawatan:
`POST /pengawas/pesan` (semua), `POST /pengawas/sesi/{sesi}/pesan` (satu
ruang), dan `POST /pengawas/sesi/{sesi}/pesan/baca` (Mengerti), semuanya di
`Pengawas\PesanController`. Kartu operatornya `Komponen/KirimPesan.vue` di
`Pages/Pengawas/Beranda.vue`, kartu pengawasnya di `Pages/Pengawas/PapanPantau.vue`.
Hal yang gampang rusak:

1. **Semua ruang berarti `PesanController::ruangDijaga`:** hari ini, bukan
   ulangan harian, dan `berjalan` atau `terjadwal` yang mulai paling lambat
   `WewenangPengawas::JEDA_SEBELUM_MULAI_MENIT` lagi dan belum lewat jam
   selesainya. Keputusan saya yang disebut ke pemilik produk, karena pesan pagi
   sudah basi bagi pengawas jam berikutnya. Dipakai kiriman dan angka
   `ruangDijaga` di kartu.
2. **Pesan sampai lewat tanya papan pantau yang sudah ada,** kunci `pesan` di
   balasan ringkas dan lengkap `Api\PengawasController::pantau`, dari
   `PesanController::belumDibaca`. Alamat API tetap tujuh dan penanda ruang
   tidak diubah. Operator selalu `[]` tanpa query.
3. **Prop beranda bernama `pesanPengawas`, bukan `pesan`.** `pesan` adalah prop
   bersama untuk kartu kuning, dan versi pertama hari itu memunculkan riwayatnya
   sebagai kartu kuning berisi JSON. Ketahuan lewat browse, sama dengan
   pelajaran `pesanSelesai` 30 September 2026.
4. **Mengerti mengirim `sampai`,** id pesan terakhir di kartu, dan `baca` hanya
   menandai pesan ruang itu sampai id tersebut. Pesan yang tiba selagi kartunya
   terbuka tidak ikut terbaca. Layar menyembunyikan kartu sebelum server
   menjawab lewat `dibacaSampai`, dan mengembalikannya kalau gagal.
5. **Operator tidak menerima dan tidak menandai.** `BacaPesanRequest` membalas
   403 untuk operator, dan `NotifikasiPengawas::kirimPesan` melewati langganan
   operator, sama dengan kabar keluar halaman.
6. **Kartu pengawas tampil sesudah kotak AlarmWajib selesai,** lewat
   `pesan.length && ! perluAlarm`, dan tidak menangani `tutup`, jadi Esc dan
   latar tidak menutupnya. Bunyinya `bunyikan(3)` hanya untuk pesan yang baru
   pertama tampil, dan dilewati selama sirene keluar halaman masih ditandai
   supaya sirenenya tidak terpotong.
7. **`NotifikasiPengawas::kabariRuang`** sekarang dipakai kabar keluar halaman
   dan pesan, dengan kunci `jenis`. `pekerja-ujian.js` meneruskan `jenis` ke
   halaman yang terbuka, dan papan pantau bertanya ringkas untuk `pesan`.
8. **`KeadaanPeserta::penandaHariIni` ikut jumlah pesan dan yang dibaca,**
   supaya tanda dibaca di beranda berganti dalam satu putaran. Satu query
   tambahan tiap tanya beranda.
9. **Tidak masuk `log_audit`** (aturan 8). Barisnya ikut terhapus bersama
   ruangnya.
10. Di HP tombol Kirim pesan di celah `aksi` hanya ikon, supaya sebaris dengan
    Semua siswa hari ini. Selama mode pengawas mati tombolnya tidak ada dan
    kirimannya ditolak kuning.

Diperiksa lewat browse di porta 8020 dengan dua ruang uji di SMK Contoh yang
sudah dihapus lagi: operator di 1366 dan 360 piksel mengirim ke semua ruang dan
ke satu ruang, pengawas dari link di 360 piksel melihat kartu wajib, Esc tidak
menutupnya, Mengerti hanya menandai ruangnya, pesan yang dikirim selagi papan
terbuka muncul dalam satu putaran tanya, dan beranda operator menulis Dibaca
beserta nama dan jamnya. Tanpa geser ke samping di HP. **Notifikasi HP saat
pengawas membuka aplikasi lain belum dicoba di HP sungguhan,** hanya lewat tes.
Tesnya di `tests/Feature/Pengawas/PesanPengawasTest.php`, sudah dibuktikan
merah sebelum kodenya ada, `IsolasiSekolahTest`, dan `PengawasTest`.

## Perubahan 3 Desember 2026: Izinkan dari rumah untuk siswa yang tercentang

Siswa yang terlanjur tercatat hadir (kartu
kuning Belum masuk, bukan abu Tidak hadir), lalu ingin mengerjakan dari rumah.
Tombol Izinkan dari rumah dulu hanya untuk siswa Tidak hadir, dan centang tidak
bisa dihapus sesudah ruang dibuka, misalnya ruang yang dibuka operator langsung
dari beranda (semua dianggap hadir), Centang semua, atau mode tanpa pengawas.
Pemilik produk memilih tombolnya tetap ada lewat lembar Bantu. Cukup mengirim
token tanpa mengubah kode ditawarkan dan tidak dipilih, karena rekap tidak
menandainya Dari rumah dan kuncinya bisa dibuka pengawas ruang. PRD 7.4 dan
kolom `peserta_ujian.dari_rumah` sudah diperbarui. Tidak ada migrasi.

Hal yang gampang rusak:

1. **Syarat server di `Api\PengawasController::izinkanDariRumah` adalah ruang
   bukan `terjadwal` dan siswa `belum_masuk`,** bukan lagi
   `KeadaanPeserta::tidakHadir`. Penjaga ruang ditutup, `sesudahJamRuang`, dan
   operator saja (`bolehIzinkanDariRumah`) tetap.
2. **Siswa tidak hadir tetap tombol langsung di kartunya** lewat
   `bolehDariRumah`. Siswa tercentang lewat `dariRumahDiLembar` di
   `BarisPeserta.vue`, di lembar Bantu, supaya kartu siswa yang memang duduk
   di ruangan tidak bertombol. `adaLembar` ikut membacanya, jadi kartu siswa
   tercentang yang belum masuk jadi satu tombol Bantu untuk operator.

Belum dilihat lewat browser. Tesnya
`test_siswa_yang_dicentang_tapi_belum_masuk_tetap_bisa_dari_rumah` di
`DariRumahTest`, sudah dibuktikan merah di kode lama.

## Perubahan 3 Desember 2026: menu berkelompok dan alur operator lebih pendek

Pemilik produk minta alur operator yang bisa sedikit klik dipendekkan, dan
menu samping lebih ringkas dengan sub-menu. Dipilih dari pratinjau: **menu
urut kerja yang bisa dilipat** (kelompok lama Ujian dan Data induk yang bisa
dilipat tidak dipilih), Pengaturan tetap satu butir (sub-menu per bagian tidak
dipilih), dan lima alur di bawah. Untuk deret ikon pemilik produk menjawab
"langsung ke halamannya", lalu pertanyaan lanjutannya belum dipahami. Yang
dibuat: semua butir tampil sebagai ikon dan tiap ikon membuka halamannya
sendiri, sama dengan deret ikon sebelumnya. Kotak kecil di samping ikon tidak
dipilih. PRD 7.4 sudah diperbarui. Tidak ada migrasi.

**Menu operator (nama dan susunannya dibatalkan 6 Desember 2026, lihat bagian menu gaya aplikasi pemerintah di akhir berkas):** Beranda, Persiapan ujian (Setoran soal, Paket ujian, Jadwal
ujian), Hari ujian, Rapor, Data induk (Mata pelajaran, Guru, Siswa), Lainnya
(Simulasi, Pengaturan). Papan pantau ruang berganti nama jadi **Hari ujian**.
Hal yang gampang rusak:

1. **Bentuk prop `tautan` tidak berubah,** `[{judul, butir}]`, jadi nav bawah
   guru yang meratakan semua butir tidak tersentuh. Kelompok tanpa judul
   tampil seperti dulu. Kelompok berjudul selalu bisa dilipat, jadi menu
   superadmin ikut. Kelompok berjudul yang tinggal satu butir dibuang judulnya
   di `HandleInertiaRequests::menu`, misalnya Lainnya milik operator latihan.
2. **Keadaan lipat lewat `bacaKelompokBuka` dan `simpanKelompokBuka` di
   `resources/js/bilah.js`,** localStorage kunci `bilah-kelompok` berkunci
   judul kelompok. Yang belum pernah dipilih terbuka kalau berisi halaman yang
   sedang dibuka. Kelompok tersimpan terlipat yang berisi halaman yang sedang
   dibuka dibuka lagi di `setup`, supaya pilnya terlihat.
3. **Deret ikon (`deretIkon`, tertutup di layar lebar) membuka semua
   kelompok** dan mengganti judulnya dengan garis tipis. Diukur di 1366x720
   sesudah Hasil ujian ditambah: 12 ikon, butir terakhir berakhir di 635
   piksel dan tombol Keluar mulai di 664. Butir operator baru wajib diukur
   ulang dulu.
4. **Pil ditaruh ulang lewat `nextTick(taruhUlang)`** sesudah kelompok dibuka
   atau dilipat dan sesudah `bilahTertutup` berubah. `taruhPil` mengosongkan
   pil untuk butir yang `offsetParent`-nya null, yaitu butir di kelompok yang
   dilipat.
5. **Judul kelompok berupa `<button aria-expanded aria-controls>`** setinggi
   `h-8` dengan ikon `panah` yang berputar. Isinya `v-show`, jadi
   `butirAktif` tetap menemukan butirnya.

**Periksa paket beruntun.** Setujui dan Kembalikan pindah ke paket menunggu
berikutnya lewat `PaketUjianController::lanjut`, dan Periksa paket punya
tombol **Paket berikutnya (2)** dari prop `berikutnya`. Urutannya sama dengan
bagian Menunggu diperiksa, yaitu terbaru dibuat paling atas
(`PaketUjianController::berikutnya`). Paket terakhir tetap di halamannya.
Paket terkunci bertombol **Jadwalkan** ke `/operator/sesi/jadwalkan?paket=`,
dan `SesiUjianController::jadwalkan` mengirim `paketAwal` hanya kalau paket
itu ada di daftar formulir. `JadwalkanUjian.vue` memanggil `pilihPaket` di
akhir `setup`, sesudah semua fungsinya terdefinisi.

**Tombol beranda langsung ke tindakannya,** di `BerandaOperator::alur`:
Ketentuan soal ke `/operator/setoran?atur=UTS` untuk jenis ujian pertama yang
belum diatur, dan `PapanSetoran.vue` membuka formulir baris itu lalu
menggulir ke sana. Periksa paket ke paket menunggu pertama. Jadwal ujian ke
formulir Jadwalkan dengan paket terkunci pertama yang belum punya siswa.
**Perlu tindakan** ditambah baris Disetujui, belum dijadwalkan bertombol
Jadwalkan. Tiap baris Perlu tindakan membawa kunci `alamat`, dan
`Operator/Beranda.vue` memakainya.

**Cetak dari layar Hari ujian.** Beranda Pengawasan operator punya Cetak
daftar hadir (membawa `?jenjang=` dari tab jenjang yang sedang tampil) dan
Cetak absen pengawas (hanya kalau mode pengawas menyala), di samping baris
ringkasan jenjang, dari prop `tanggal`.

**Pindah ruang di papan pantau.** Operator mendapat prop `tetangga`
`{sebelum, sesudah}` dari `Pengawas\SesiController::tetangga`: ruang di hari
yang sama urut jam lalu nama lewat `UrutKelas::ruang`, tanpa ulangan harian.
Dua tombol panah ber-`aria-label` di samping Kembali. Guru dan pengawas dari
link mendapat null.

**Susulan sekali isi.** Halaman `Operator/JadwalSusulan.vue` di
`GET /operator/sesi/susulan` (`SesiUjianController::susulan`), di atas
`sesi/{sesi}`. Pilih ujian, siswa yang tidak datang sudah tercentang, tulis
ruang (bawaan Ruang Susulan) dan jam, lalu Jadwalkan susulan. Tombol Jadwal
susulan di Jadwal ujian menuju ke sini. Hal yang gampang rusak:

1. **Calonnya siswa sasaran paket yang belum ikut,** dengan aturan yang sama
   dengan `JadwalSiswa::sudahIkut`, dibaca satu query untuk semua paket per
   mapel dan jenis ujian. Yang punya kepesertaan berarti tidak datang dan
   tercentang. Sisanya di bawah Belum pernah dijadwalkan. Paket tanpa calon
   tidak ditawarkan.
2. **Dibatalkan 6 Desember 2026:** simpannya lewat `simpanSusulan` sendiri,
   lihat bagian susulan beberapa ujian di akhir berkas. Kunci `susulan` di
   `JadwalkanRequest` sudah dibuang.
3. **Ruang kosong tetap ada** sebagai bagian terlipat Ruang kosong saja di
   bawah halaman itu, lewat `POST /operator/sesi` yang lama.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 sebagai operator
SMK Contoh: menu ringkas dengan pil di Paket ujian, lipat dan buka kelompok,
deret ikon 11 ikon tanpa terpotong, laci HP, halaman susulan dengan dua siswa
XII DKV 1 yang tidak datang tercentang, dan tombol Jadwalkan paket 21 yang
memilih paketnya. Setujui beruntun, panah ruang, dan cetak dari Hari ujian
baru lewat tes, karena data dev tidak punya paket menunggu dan ruang hari
ini. Tesnya di `BerandaTest`, `SimulasiTest`, `PersetujuanPaketTest`,
`BerandaOperatorTest`, `SesiUjianTest`, `HariIniTest`, dan
`tests/js/bilah.test.js`.

## Perubahan 3 Desember 2026: pindah ruang siswa yang sedang mengerjakan

Fuad mengerjakan Konsentrasi Keahlian dengan soal yang benar di ruang "XII TLM
+ XII DKV", ruang yang memang dibuat untuk kedua kelas itu, tetapi tidak muncul
di papan pengawas ruang itu. Papan Fuad hanya berisi dia sendiri, jadi ia
tercatat di jadwal lain yang namanya terlihat sama. Nama ruang dicocokkan
persis, jadi "XII TLM + XII DKV" dan "XII DKV + XII TLM" (kelas pemilik ruang
ditulis paling depan di `susunRuang`) adalah dua jadwal dengan dua token.
Penyebab pastinya belum terlihat, karena datanya di server. Pemilik produk
memilih dibuatkan tombol pindah ruang, bukan sekadar membiarkannya. PRD 11.4
sudah diperbarui. Tidak ada migrasi.

Tombol **Pindah ruang** di lembar Bantu `Komponen/BarisPeserta.vue`, operator
saja, sebelum Kumpulkan sekarang. Alamatnya `GET` dan `POST
/pengawas/peserta/{peserta}/pindah` (`Pengawas\PindahRuangController`,
`PindahRuangRequest`), isinya satu pintu `App\Support\PindahRuang`. Hal yang
gampang rusak:

1. **Cukup mengganti `peserta_ujian.sesi_id`.** Sesudah mulai,
   `PesertaUjianAktif` hanya mencocokkan `token_sesi`, tidak pernah token
   ruang, jadi HP siswa tetap mengirim tanpa token baru. `token_sesi`,
   `waktu_selesai`, `hadir`, paket, dan jawaban tidak disentuh. Tidak masuk
   `log_audit` (aturan 8).
2. **Ruang tujuan wajib `berjalan` dan jam mulainya sudah lewat,** lewat
   `PindahRuang::calon`, karena `periksaKeadaan` menolak `di_luar_jadwal`
   untuk siswa yang sudah mulai sekalipun kalau `jadwal_mulai` ruangnya belum
   tiba. Tahun ajaran sama, bukan ruang asal, dan bukan ruang ulangan harian.
3. **Hanya siswa `mengerjakan`, bukan dari paket ulangan harian,** dan yang
   belum punya baris di ruang tujuan (indeks unik `sesi_id, siswa_id`), lalu
   `JadwalSiswa::sibuk` dengan `kecualiSesi` ruang asal.
4. **Kedua ruang dikunci lebih dulu urut id, baru baris siswanya,** urutan
   yang sama dengan `TutupSesi::tutup`, lalu `alasan` diperiksa lagi di
   dalam transaksi.
5. **Wewenang lewat `WewenangPengawas::bolehBukaLagi`** atas ruang asal di
   `authorize()` (403 sebelum isian, dijaga `IsolasiSekolahTest`) dan atas
   ruang tujuan di controller (404).
6. **Pilihan ruang diambil saat Pindah ruang diketuk,** urut ruang berisi
   teman sekelasnya (`kelas_sama`), lalu ruang berujian sama, lalu
   `UrutKelas::ruang`. Token ikut supaya operator bisa mencocokkannya dengan
   papan pengawas.
7. **Akibat yang diterima:** HP siswa masih menyimpan token ruang lama. Kalau
   sesudah pindah ia terkunci lalu diizinkan lanjut, HP meminta token ruang
   baru lewat layar Ketik token ruang. Ruang asal yang jadi kosong dibiarkan
   dan ditutup penutup otomatis, dan ruang tujuan menunggu siswa itu lewat
   `akhirTugas`.

Ide yang dicatat dan belum dikerjakan: nama ruang gabungan yang tidak
bergantung pada urutan kelas, supaya dua ujian di ruang yang sama tidak jadi
dua jadwal. Dirancang sesudah penyebabnya terlihat di data server.

Diperiksa lewat browse di 360 dan 1366 piksel di porta 8020 dengan dua ruang
uji sementara di SMK Contoh yang sudah dihapus lagi. Database dev ikut
menjalankan migrasi `2026_12_03_000200_tambah_dari_rumah_ke_sesi_ujian` yang
tertinggal. Tesnya di `tests/Feature/Pengawas/PindahRuangTest.php` dan
`IsolasiSekolahTest`.

## Perubahan 3 Desember 2026: menu Hasil ujian untuk operator

Pemilik produk minta operator bisa mengumpulkan seluruh hasil ujian siswa
dengan terorganisir dan gampang. Dulu nilai hanya bisa diunduh guru, satu paket
satu berkas, dan operator hanya punya lembar Nilai di Unduh data sekolah yang
campur semua paket tanpa kelas. Dipilih: **menu baru Hasil ujian** di antara
Hari ujian dan Rapor (di halaman Rapor tidak dipilih), dan **tetap bisa
diunduh walau belum lengkap** (tunggu semua lengkap tidak dipilih).

Pagi itu berkasnya satu lembar per paket. Sore harinya pemilik produk minta
**per jenjang** dengan tampilan yang sangat ramah, rapi, dan profesional di
aplikasi maupun Excel, lalu memilih dari pratinjau **tabel per kelas seperti
buku leger** di dalam lembar jenjang (satu tabel besar sejenjang dan mapel
ditumpuk tidak dipilih). PRD 7.8 dan 11.6 sudah diperbarui. Tidak ada migrasi.

Alamatnya `GET /operator/hasil` dan `GET /operator/hasil/unduh?jenis=&jenjang=`
(`Operator\HasilUjianController`), halamannya `Pages/Operator/HasilUjian.vue`.
Datanya satu pintu `App\Support\HasilUjian::untuk`, dipakai layar dan berkas,
yang mengembalikan `paket`, `jenjang`, dan `kelas` (blok leger, hanya kalau
`denganLeger`). Berkasnya `App\Support\HasilUjianExcel`.

**Berkasnya:** lembar Ringkasan (per jenjang satu pita bertautan Buka hasil ujian,
tabel mapel dengan keadaan berwarna, yang belum lengkap di atas, lalu arti
tiap tulisan sel), lalu lembar Kelas X, Kelas XI, Kelas XII, dan Lainnya kalau
ada. Tiap kelas satu tabel: pita nama kelas dan wali kelas, kolom NO, NISN,
NAMA SISWA, satu kolom per mapel, CATATAN, lalu Rata-rata kelas.

**Layarnya:** tombol UTS dan UAS, tombol jenjang meniru Jadwal ujian dengan
"12/15" dan titik kuning, kartu jenjang dengan Unduh Kelas X dan batang mapel
lengkap, lalu dua kelompok Perlu diselesaikan dan Lengkap. Jenjang awal adalah
jenjang pertama yang masih punya paket belum lengkap.

Hal yang gampang rusak:

1. **Hanya UTS dan UAS yang `terkunci` atau `selesai` di tahun ajaran aktif.**
   Ulangan harian tidak ikut, PRD 7.12. `?jenis=` dan `?jenjang=` dibaca
   dengan nilai bawaan, bukan validasi: jenis yang tidak ada jatuh ke jenis
   paket terbaru, jenjang yang tidak ada jatuh ke semua jenjang. Ringkasan
   disaring lewat jenjang paket, leger lewat jenjang kelas.
2. **Keadaan tiap paket urut yang pertama cocok:** Belum ujian
   (`SegelPaket::tersegelBanyak`), Ujian belum selesai
   (`KoreksiEsai::alasanBelumBisa`), sekian esai belum dikoreksi, lalu
   Lengkap. Esai dihitung dikumpulkan kali soal esai dikurangi esai berskor,
   rumus `PekerjaanGuru::hasilUjian`, tanpa menulis baris esai kosong seperti
   `HasilController::esaiBelumDikoreksi`. Paket yang jawabannya sudah dibuang
   dianggap tanpa esai tertunda.
3. **Satu sel dari kepesertaan terbaik siswa di mapel itu,** di paket mana pun
   bermapel sama, lewat `lebihJauh`: dikumpulkan terakhir, lalu mengerjakan,
   lalu belum masuk terakhir. Jadi susulan dan paket sebagian kelas tetap satu
   sel, sama dengan `NilaiRapor::nilaiUjian`.
4. **Isi sel tanpa angka menyebut sebabnya:** Menunggu, Mengerjakan, Tidak
   ikut, Belum ujian, Belum jadwal (siswa sasaran tanpa kepesertaan, dari
   `paket_kelas` dan `SasaranMapel::berlaku`), atau strip. Warna dan artinya
   satu sumber `HasilUjianExcel::SEL`, dipakai sel dan keterangan Ringkasan.
5. **Semua mapel agama jadi satu kolom Pendidikan Agama** lewat kunci
   `HasilUjian::AGAMA`. Kunci mapel lain `m` ditambah nomornya, supaya larik
   tetap berkunci teks. Urutan kolom: Pendidikan Agama, mapel umum urut nama,
   lalu mapel jurusan urut nama, sama dengan menu Mata pelajaran.
6. **Kolom satu kelas hanya mapel yang diikuti atau ditagihkan ke paling
   sedikit satu siswanya,** dan seluruh anggota kelas ditulis urut absen
   (`AbsenKelas::urutkan`). Siswa peserta tanpa kelas di tahun itu masuk blok
   Tanpa kelas di jenjang paketnya.
7. **Kolom CATATAN selalu paling kanan.** Kelas yang mapelnya lebih sedikit
   menggabung catatannya ke kolom mapel yang tidak terpakai, jadi tidak ada
   kolom kosong di tengah tabel. Menggabung satu sel ditolak PhpSpreadsheet,
   jadi lewat `gabung`. Excel tidak menyesuaikan tinggi baris sel gabungan,
   jadi tinggi baris catatan panjang ditaksir dari jumlah hurufnya.
8. **Rata-rata kelas berupa rumus `=IFERROR(AVERAGE(...),"")`,** yang melewati
   sel bertulisan dan ikut berubah kalau nilai diganti di Excel. Nilai dan
   rata ratanya format `0.00` supaya bentuknya seragam.
9. **Kop lembar tidak digabung selnya,** supaya tulisan panjangnya meluber ke
   sel kosong, bukan terpotong di kelas yang kolomnya sedikit.
10. **NISN teks dengan tanda `setNumberStoredAsText`,** kalau tidak Excel
    menaruh segitiga hijau di tiap baris. Nama, nama paket, dan nama guru
    `TYPE_STRING`.
11. **Siap cetak:** A4 (Ringkasan tegak, leger mendatar), muat selebar
    kertas, kaki halaman bernomor, dan satu kelas satu halaman lewat
    `setBreak`. Diperiksa lewat PDF dari Excel 2016: sembilan kelas jadi
    sembilan halaman ditambah satu halaman Ringkasan.
12. Seluruh sekolah dibaca dalam sekitar 13 query, diukur di SMK Contoh.

**Layar ditata ulang 8 Desember 2026 mengikuti gambar contoh "Rekap
Kelengkapan Nilai" pemilik produk.** Dari atas: tombol UTS dan UAS, kartu
jenjang berjajar (lencana Lengkap atau "3 belum", "19 / 19 mapel", batang),
kartu ringkasan jenjang (Cetak, Unduh rekap, empat kotak Rombel, Siswa, Mata
pelajaran, Kelengkapan, lalu "Siap dicetak" atau "Belum lengkap"), lalu kartu
Daftar mata pelajaran berisi cari mapel atau guru, tombol Semua, Umum, tiap
jurusan, Agama (urutan langkah Mapel untuk di Paket baru), kotak bersambung
status Semua, Belum lengkap, Lengkap, dan satu tabel. Bagian Perlu
diselesaikan dan Lengkap yang terpisah sudah dibuang. Yang sengaja tidak
diikuti dari gambar: kalimat penjelasan di bawah judul, judul kolom kapital,
dan judul halaman selain Hasil ujian. Hal yang gampang rusak:

1. **Keadaan `belum_semua`,** keputusan pemilik produk: esai beres tetapi
   masih ada siswa sasaran yang belum mengumpulkan, ditulis "3 belum ujian".
   Dihitung belum lengkap, tetapi Cetak dan Unduh paket itu tetap bisa, karena
   yang ditolak hanya `belum_ujian` (paket tersegel). `HasilUjianExcel::KEADAAN`
   memakai warna kuning yang sama dengan `esai`.
2. **`belum_ikut` dan `dikumpulkan` dari kepesertaan terbaik siswa di mapel
   itu** (`$ikutMapel`), ditambah `belum_dijadwalkan`, jadi siswa yang tidak
   datang lalu sudah mengerjakan susulan tidak terhitung belum ujian.
   `dirilis` tetap membaca hitungan `dikumpulkan` milik paket itu sendiri.
3. **`rombel` dari relasi `kelas` yang dimuat `kelas.id,kelas.nama`,** ditulis
   dua nama lalu "+ 5 kelas" kalau lebih dari tiga.
4. **Tabelnya `tabel-hp-sedang`,** kembaran `tabel-hp-lebar` di `app.css`
   yang menumpuk di bawah wadah 48rem, karena enam kolom ini muat sekitar 760
   piksel. Diukur tanpa luap di 1024 (jadi kartu, bilah terbuka), 1366, dan
   1920.
5. Saringan jurusan, status, dan cari hanya di layar dan kembali kosong begitu
   jenjang berganti. Angka tombol status dihitung sesudah saringan jurusan dan
   cari. Unduhan dan cetak per jenjang tetap seluruh mapel.

Tesnya `test_paket_yang_siswanya_belum_ujian_semua_belum_lengkap`.

**Laporan resmi berkop untuk PDF** di hari yang sama, atas permintaan pemilik
produk. Alamatnya `GET /operator/hasil/cetak?jenis=&jenjang=`
(`HasilUjianController::cetak`), halamannya `resources/views/hasil-ujian.blade.php`,
dibuka di tab baru lewat Cetak PDF dan Cetak Kelas X di layar Hasil ujian lalu
disimpan lewat jendela cetak browser. Tidak ada pustaka PDF di server. Isinya
nilai yang sama dengan Excel tanpa kolom catatan, satu kelas satu lembar A4
mendatar berjudul HASIL UJIAN. Atas permintaan pemilik produk sore hari yang
sama, kolom Keterangan dibuang dari PDF dan kata leger diganti hasil ujian di
PDF maupun Excel. Excel tetap punya kolom CATATAN. Tanda tangannya hanya wali
kelas di kanan beserta kota dan tanggal cetak. Kepala sekolah sempat ikut di
kiri meniru rapor, lalu dibuang atas permintaan pemilik produk di hari yang
sama. Jangan mengembalikannya tanpa bertanya.

**Cetak dan Unduh di baris tiap mapel sama persis dengan milik guru** sejak 7
Desember 2026, keputusan pemilik produk. Ini menggantikan unduh dan cetak per
mapel lewat `?mapel=` di hari yang sama, yang sudah dibuang beserta parameter
`mapel:` di `HasilUjian::untuk`. Cetak PDF, Unduh semua jenjang, dan tombol per
jenjang tetap tabel hasil ujian per kelas. Pilihan pemilik produk: hanya tombol
per baris (semua tombol tidak dipilih), operator boleh mencetak sebelum lengkap
(ditahan seperti guru tidak dipilih), dan Unduh ikut disamakan. Alamatnya
`GET /operator/hasil/{paket}/cetak` dan `/unduh` (`HasilUjianController::cetakPaket`
dan `unduhPaket`). Hal yang gampang rusak:

1. **Satu pembangun data `App\Support\LaporanNilai::data`,** dipakai cetak guru
   dan operator, jadi lembarnya tidak bisa berbeda pendapat. Nama guru dari
   `paket.pembuat`, yang untuk guru sama dengan akun yang mencetak. Unduh
   memakai `RekapNilaiExcel` yang sama dengan guru.
2. **Paket draf, diajukan, atau tersegel dibalas `pesan` "Paket ini belum
   diujikan."** tanpa catatan audit, karena yang dibaca hanya nilai. Ulangan
   harian 404 lewat `PaketUjianController::pastikanBoleh`. Layar tidak
   menggambar tombolnya untuk baris Belum ujian.
3. **`catatan` di bilah atas yang tidak tercetak** menyebut kenapa nilainya
   belum lengkap, hanya untuk operator. Dihitung tanpa menulis apa pun, jadi
   operator tidak memanggil `esaiBelumDikoreksi`.
4. **Kotak keterangan `laporan-nilai.blade.php` menghitung Mengikuti ujian dari
   status `dikumpulkan`,** rata rata dari nilai yang sudah ada. Untuk guru
   hasilnya sama, karena guru hanya bisa mencetak sesudah semua nilai terisi.

Hal yang gampang rusak di laporan cetak:

1. **Satu penyaring jenjang `leger()`** untuk unduh dan cetak, yang juga
   mengembalikan semua jenjang untuk tab halaman cetak. Jangan memanggil
   `HasilUjian::untuk` dua kali.
2. **Kop kembar dengan `absen-pengawas.blade.php`:** logo kedua kiri, logo
   sekolah kanan, pengimbang kalau hanya satu, garis bawah ganda. Sekolah
   latihan memakai nama, alamat, dan dua logo sekolah asli, sama dengan kartu
   ujian simulasi, dan judulnya menyebut simulasi.
3. **Semua `.lembar` bersaudara langsung di `body`,** karena
   `.lembar + .lembar` yang mengganti halaman.
4. **Rata-rata kelas dihitung `rata()` dari sel bernilai angka saja,** sama
   dengan AVERAGE di Excel yang melewati sel bertulisan.
5. **Kelas dengan lebih dari 6 mapel menulis judul mapel tegak,** supaya 15
   mapel muat di kertas mendatar. Sel nilai berbantalan 0,4 mm dan tulisan
   sel 7,5 piksel, kalau tidak Menunggu meluap dari kolom selebar 11 mm.
6. **Ditakar lewat PDF Chrome tanpa layar** dengan Blade dirender langsung:
   kelas 36 siswa, 15 mapel, dan nama 33 huruf jadi
   dua halaman beserta tanda tangan, kepala tabel terulang di halaman kedua.
   Dengan baris 5,5 mm dan ruang tanda tangan 16 mm, tanda tangannya terlempar
   sendirian ke halaman ketiga. Kalau kop, baris, atau tanda tangan diubah,
   takar ulang.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 sebagai operator
SMK Contoh dengan tiga paket sementara yang sudah dihapus lagi, supaya tombol
jenjang muncul. Berkasnya dibuka di Excel 2016 laptop ini lewat PowerShell COM
tanpa pesan perbaikan, dengan data SMK Contoh dan data contoh tiga jenjang
sembilan kelas, dan rentangnya diambil gambarnya lewat `CopyPicture` untuk
dilihat. WPS Office dan Excel di HP belum dicoba. Tesnya di
`tests/Feature/Operator/HasilUjianTest.php`, dan tiga tesnya sudah dibuktikan
merah dengan merusak kolom agama dan pilihan kepesertaan sebentar.

## Perubahan 4 Desember 2026: kelas di dalam ruang di link pengawas

X LAYKES A dibagi dua ruang, dan bagian keduanya duduk di ruang bernama
X LAYKES B. Di link pengawas bersama dropdown ruang hanya menulis nama ruang,
jadi pengawas bagian kedua tidak tahu kelas mana yang ada di dalamnya dan bisa
salah masuk. Pemilik produk memilih: **ruang tetap dipilih dulu dengan nama
ruang biasa, lalu satu dropdown lagi berisi kelas di dalamnya, cukup bernomor
(1) atau (2) tanpa absen.** Versi pertama di hari yang sama menulis kelas di
tiap pilihan ruang beserta rentang absen, lalu pilih kelas dulu sempat
ditawarkan, dan keduanya tidak dipilih. Tidak ada migrasi.

Urutan di `Pages/Pengawas/Jaga.vue`: Jenjang, Ruang, **Kelas di ruang ini**
(`X LAYKES A (2), X LAYKES B`), Mapel. Kartu Ruang Anda dan kartu sesudah Tutup
sesi ikut menyebut kelas bernomor. Hal yang gampang rusak:

1. **Satu pintu `App\Support\KelasRuang::untuk`,** pindahan blok bagian dan
   ujian utama dari `SesiController::absenPengawasHari`, dipakai absen
   pengawas dan `JagaController`. Hasilnya `[sesi_id => [nama, bagian,
   tingkat]]`, dengan aturan yang sama persis dengan bagian absen pengawas 1
   Desember 2026, jadi nomor di HP sama dengan di kertas.
2. **Dropdown Kelas berisi satu pilihan per susunan kelas** di jam jam ruang
   itu (`pilihanKelas`, dari `jam[].kelas`), hampir selalu satu dan langsung
   terpilih. Mapel hanya jam yang susunannya sama. Susunan yang semua jamnya
   diawasi orang lain jadi pilihan mati.
3. Kiriman tetap `sesi_id`, jadi `pilih` dan penjaganya tidak berubah. Link
   per ruang, papan pantau, dan sel tabel operator tidak diubah.

Diperiksa lewat browse di 360 dan 320 piksel di porta 8020 dengan dua kelas uji
UJI LAYKES A dan B di SMK Contoh yang sudah dihapus lagi. Tesnya
`test_pilihan_ruang_menyebut_kelas_dan_bagiannya` di `JagaTest` dan
`AbsenPengawasTest`.

## Perubahan 4 Desember 2026: rekap nilai guru per kelas

Halaman Rekap nilai guru dulu satu daftar panjang berisi semua siswa paket urut
nama, jadi paket UAS satu jenjang memanjang sampai belasan layar dan guru tidak
tahu siswa mana di kelas mana. Pemilik produk minta tabel yang rapi, dipisah
per kelas dan jenjang, dengan Sebelumnya dan Berikutnya antar kelas. Dipilih:
**satu kelas sekali tampil** (semua kelas berurutan tidak dipilih), **urut
nomor absen** (abjad nama tidak dipilih), dan **tombol jenjang hanya kalau
paketnya lebih dari satu jenjang**. Tidak ada migrasi dan alamat baru.

Dari atas tab Rekap nilai: kartu ringkasan seluruh paket (tetap), kotak cari,
tombol jenjang, bilah kelas (ikon Sebelumnya, deret tab nama kelas, ikon
Berikutnya), baris "X LAYKES A · 33 siswa · 33 sudah dinilai · Rata rata kelas
70.78", tabel kelas berkolom No absen, lalu tombol bernama kelas sebelum dan
sesudahnya di bawah tabel. Bentuk tabel dan tab kelas dari sore hari yang sama,
lihat bagian berikutnya. Hal yang gampang rusak:

1. **`AnalisisButir::rekap` membawa `kelas_id`, `tingkat`, `jenjang`, dan
   `absen`.** Absen dari `AbsenKelas::nomor` seisi kelas, satu panggilan untuk
   semua kelas paket, sama dengan nomor daftar hadir. Siswa tanpa kelas di
   tahun ajaran paket bernilai null semua. Excel dan cetak tidak membacanya.
2. **Pengelompokan di `resources/js/rekap.js`** (`kelompokRekap`, `rataRata`),
   diuji `tests/js/rekap.test.js`: jenjang urut tingkat dengan Lainnya paling
   akhir, kelas urut nama dengan angka dibaca angka dan Tanpa kelas paling
   akhir, siswa urut absen lalu nama. Tidak pernah urut nilai, karena DESIGN.md
   melarang peringkat.
3. **Pilihan jenjang dan kelas lewat `useRemember`** berkunci
   `rekap-kelas-{paket}`, supaya kembali dari Lihat jawaban membuka kelas yang
   sama. Kelas awal kelas pertama jenjang pertama.
4. **Selama mencari, tombol jenjang dan bilah kelas hilang** dan hasilnya dari
   seluruh paket dengan kolom Kelas, supaya siswa yang dicari tidak tersembunyi
   di kelas lain.
5. **Panah kiri dan kanan di papan ketik pindah kelas,** pola `LembarJawaban`,
   kecuali di tab Analisis soal, selagi mencari, selagi fokus di isian, atau
   kartu tanya terbuka.
6. Urutan Sebelumnya dan Berikutnya di Lembar jawaban tetap abjad nama seluruh
   paket (`HasilController::urutanLembar`). Bisa disamakan dengan kelas lalu
   absen kalau diminta.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 sebagai Budi SMK
Contoh dengan paket 21 (XII DKV 1 dan XII DKV 2): tombol, kotak pilihan, panah
papan ketik, kembali dari Lihat jawaban tetap di XII DKV 2, cari nama dari kelas
lain, tanpa geser ke samping di HP. Tombol jenjang belum dilihat lewat browser,
karena data dev tidak punya paket dua jenjang. Tesnya di `AnalisisButirTest`
dan `tests/js/rekap.test.js`.

## Perubahan 4 Desember 2026 sore: tabel rekap rapat seperti buku nilai

Sesudah terpasang di server pemilik produk belum menyukai tabelnya: tiap baris
setinggi 80 piksel karena hampir semua siswa membawa lencana "Dikumpulkan oleh
Dinda Octavira", tombol Lihat jawaban besar di tiap baris, kolom renggang di
layar 1920, dan Sebelumnya serta Berikutnya terlempar jauh ke tepi. Satu layar
hanya muat 5 siswa. Dipilih: **tabel rapat seperti buku nilai** (dirapikan
saja tidak dipilih), **Dikumpulkan oleh dibuang dari tabel** (ditulis kecil
tidak dipilih), dan **deret tab nama kelas** (kotak pilihan tidak dipilih).
Tidak ada migrasi.

Hal yang gampang rusak di `Guru/RekapNilai.vue`:

1. **Lebar halaman `max-w-5xl`,** pengecualian dari aturan halaman bertabel
   `max-w-none` 17 November 2026, karena tabel ini hanya enam kolom sempit dan
   selebar 1632 piksel NISN terpisah jauh dari nama. Tab Analisis soal ikut.
2. **Baris tabel 45 piksel,** sel `py-2` dan ikon panah `size-7`. Dengan
   `size-9` barisnya 53. Selang seling `even:bg-slate-50`.
3. **Seluruh baris bisa diketuk** lewat `@click` dan `router.visit`, dan sel
   terakhir `Link` berikon panah ber-`aria-label` untuk papan ketik dan
   pembaca layar, dengan `@click.stop` supaya tidak berkunjung dua kali.
   Di HP seluruh kartu satu `Link` lewat `component :is`. Siswa yang belum
   masuk atau jawabannya sudah dibuang tidak bisa diketuk.
4. **Penanda sebaris dengan nama dan pendek:** Belum mengumpulkan, Dari rumah,
   Keluar 2 kali, Dibuka kembali. `dikumpulkan_oleh` tidak ditulis di tabel,
   dan pindah ke satu baris kecil di atas soal `Guru/LembarJawaban.vue` lewat
   `peserta.dikumpulkan_oleh` di `HasilController::lembar`. Excel tetap
   menulisnya di kolom catatan.
5. **Nilai tanpa warna,** karena paket tidak punya batas nilai minimal dan
   warna mudah terbaca sebagai lulus atau gagal. Kosong ditulis strip abu.
6. **Tab kelas `role="tablist"` yang bisa digeser ke samping.** Tab aktif
   digeser masuk pandangan lewat `geserTab`, yang hanya mengubah `scrollLeft`.
   `scrollIntoView` tidak dipakai karena ikut menggulir halaman kalau deretnya
   di bawah layar. Dipanggil saat halaman dibuka, pindah kelas, dan pindah
   jenjang.
7. **Kartu HP hanya NISN dan jumlah benar,** tanpa lama mengerjakan, karena
   tiga potongan terlipat dua baris di 360 piksel. Kartu tanpa penanda 71
   piksel.

Diperiksa lewat browse di porta 8020 sebagai Budi SMK Contoh paket 21 di 1920
dan 360 piksel: 10 siswa muat satu layar 1920, ketuk baris membuka Lihat
jawaban lalu kembali ke tab XII DKV 2, tanpa geser ke samping di HP. Deret tab
yang lebih lebar dari HP belum dilihat, karena paket dev hanya dua kelas.
Tesnya `test_lembar_menyebut_siapa_yang_mengumpulkan` di `LembarJawabanTest`.

**Kolom Salah di cetak daftar nilai** sejak malam hari yang sama, permintaan
pemilik produk, di `laporan-nilai.blade.php` sesudah Benar. Isinya
`$jumlahSoal` dikurangi `jumlah_benar`, jadi soal yang dikosongkan ikut salah
dan esai yang skornya tidak penuh juga terhitung salah, sama dengan aturan
Benar yang hanya menghitung skor penuh. Ikut hilang bersama Benar sesudah
jawaban dibuang. Layar Rekap nilai dan Excel belum punya kolom Salah. Tesnya
`test_kolom_salah_adalah_soal_dikurangi_yang_benar` di `LaporanNilaiTest`.

**Kolom Keterangan di kertas diganti Waktu** di malam yang sama, pilihan
pemilik produk (dihilangkan dan kolom paraf kosong tidak dipilih). Isinya
`lama_menit` dari `AnalisisButir::rekap`, strip untuk yang tidak ikut, lebar
20 mm sehingga kolom Nama melebar. "Tidak ikut ujian", "Dari rumah", dan
"Keluar halaman" tidak lagi tercetak, tetap ada di kolom catatan Excel
(`RekapNilaiExcel::catatan`) dan lencana layar Rekap nilai. Kotak keterangan
di bawah tabel tetap menghitung yang tidak mengikuti ujian. Takaran selembar
40 siswa belum diulang, tetapi kolom Nama lebih lebar dari sebelumnya. Tesnya
`test_kolom_waktu_menulis_lama_mengerjakan`.


## Perubahan 4 Desember 2026: beranda guru mengikuti gambar contoh, bilah staf biru tua

Pemilik produk mengirim gambar contoh beranda guru dan minta dibuat seperti
itu. Ini menggantikan versi pagi hari yang sama (angka kecil, Hasil ujian
terakhir, Ujian terdekat). Dipilih:

- **bilah menu biru tua untuk semua staf** dengan biru tua tetap untuk semua
  sekolah (ikut palet sekolah tidak dipilih), membatalkan bilah putih 27
  November 2026
- **ubin singkatan sekolah menggantikan tombol tiga garis** 3 Oktober 2026
- **kartu besar berisi paket yang perlu dikerjakan,** bisa diganti lewat
  tombol nama singkat (satu kartu per paket dan paket terbaru saja tidak
  dipilih)
- **bagian lain diringkas,** jadi Paket saya, Hasil ujian terakhir, dan Ujian
  terdekat dibuang
- **nama sekolah dan hari di atas "Halo, nama depan"** dan kotak nama "Guru
  MTK" di kanan atas

Huruf tetap Inter, bukan huruf gambar. Label kapital "UJIAN AKHIR SEMESTER"
dan "LANGKAH BERIKUTNYA" diikuti sebagai pengecualian aturan label huruf
biasa, khusus beranda guru. Tidak ada migrasi.

**Bilah biru tua, dibatalkan 6 Desember 2026** (sekarang biru muda pucat, lihat akhir berkas). Token `--color-tinta` di `@theme`, bukan token merek.
Butir `text-white/70`, butir aktif putih di pil `bg-merek-700`, judul
kelompok `text-white/50`, Keluar `text-red-300`. Hal yang gampang rusak:

1. **Aside wajib kelas `bilah-tinta`.** Di tema gelap `--color-white` jadi
   warna kartu, jadi `white/70` hilang di atas biru tua. `.bilah-tinta`
   mengembalikannya ke putih. Kartu Langkah berikutnya memakainya juga.
2. **Dibatalkan 6 Desember 2026, kembali tombol tiga garis.** `singkatan`
   sudah dihapus dari `merek.js`. Kalimat berikut sejarahnya.
   **Ubin dari `singkatan` di `resources/js/merek.js`,** huruf pertama sampai
   tiga kata sesudah kata jenjang (SMKS Galang Insan Mandiri jadi GIM). Pola
   `JENJANG` sekarang ikut melewati SMKS. Ubin itu tombol buka tutup yang
   sama (`aria-controls`, `aria-expanded`), `size-12` di `fixed top-4
   left-2`, dan pengganjalnya `h-12 w-12`. `IkonMenu.vue` sudah dihapus.
3. Butir 1 sampai 5 hal yang gampang rusak bilah samping di awal berkas tetap
   berlaku.

**Bagian atas.** `Utama.vue` mendapat prop `atasJudul` (tulisan kecil di atas
judul, judulnya jadi `sm:text-3xl`, dan di HP guru menggantikan nama sekolah)
dan celah `profil` (kanan atas, mulai `lg`). Tombol mode gelap staf jadi ubin
putih bergaris. Beranda guru menerima `hariIni` dari server, dan kode mapel
untuk "Guru MTK" dari `angka.mapel`, yaitu mapel paket guru itu karena
aplikasi tidak mencatat mapel yang diajar.

**Isi beranda** (`Pages/Guru/Beranda.vue`) satu grid sendiri tanpa celah
`samping`, karena empat kartu angka selebar dua kolom. Urutan DOM sama
dengan HP: Langkah berikutnya, kartu paket, empat angka, kalender. Mulai 1280
piksel letaknya ditulis tegas. Hal yang gampang rusak:

1. **Grid wajib `grid-cols-1`.** Tanpa itu kolom HP ikut melebar mengikuti
   deretan tombol paket yang tidak terlipat, dan halaman meluap 590 piksel.
2. **Kartu paket dari `PekerjaanGuru::paketSaya($guru, $jadwal, $dulu)`,**
   `$dulu` adalah `paket_id` pekerjaan paling atas, jadi kartu dan Langkah
   berikutnya membicarakan paket yang sama. Semua jenis pekerjaan sekarang
   membawa `paket_id`. Tiap paket membawa `label`, `judul`, `singkat`,
   `meta`, `langkah`, `angka`, dan `alamat`.
3. **`judulMapel` dan `namaSingkat` di `PaketUjian`** memotong nama usulan
   "UAS - Matematika - Kelas X". Nama yang diketik sendiri dipakai utuh.
   Mapel wajib sudah dimuat.
4. **Lima langkah dari `PekerjaanGuru::langkah`:** soal disusun (bukan
   draf), disetujui atau dijadwalkan untuk ulangan harian, diujikan (ada yang
   mengumpulkan dan `KoreksiEsai::alasanBelumBisa` null), esai dikoreksi, dan
   nilai dirilis. Yang sekarang adalah langkah pertama yang belum selesai.
5. **Satu rumus esai belum, `PekerjaanGuru::esaiBelum`,** dipakai pekerjaan
   koreksi dan kartu paket. Paketnya wajib membawa hitungan `dikumpulkan` dan
   `jumlah_esai`.
6. **Kalender satu baris per ujian dari `JadwalGuru::untuk`,** satu query per
   paket per jam mulai, dipakai juga `meta` kartu. Butir ujian membawa `jam`,
   `teks` nama singkat, dan `keterangan` jumlah kelas.
7. **Kartu tanpa tautan ke paket terkunci yang masih disegel.** `alamat`
   menuju rekap hanya kalau sudah ada yang mengumpulkan dan segelnya terbuka.
8. **Ubin ungu dan oranye empat kartu angka** punya pengecualian tema gelap
   sendiri di `app.css`.

Diperiksa lewat browse di 360, 1366, dan 1920 piksel di porta 8020 sebagai
Budi SMK Contoh dengan dua ruang sementara paket 21 besok yang sudah dihapus
lagi, juga mode gelap, operator di 1366x720 dengan bilah terbuka dan deret
ikon (butir terakhir 591, Keluar 664), dan laci menu operator di 360. Tesnya di
`tests/Feature/Guru/BerandaGuruTest.php`, `BerandaTest`, `PekerjaanGuruTest`,
dan `tests/js/merek.test.js`.

## Perubahan 4 Desember 2026 malam: Rekap nilai lebih modern

Pemilik produk minta Rekap nilai guru dibuat lebih modern. Dipilih dari
pratinjau:

- **kartu ringkasan seperti beranda**, berisi kotak angka berikon dan tombol
  Rilis, Cetak, serta Excel di kanan atas
- **kotak bersambung untuk pilihan kelas**, sehingga panah di sampingnya
  dibuang (kartu kelas di kolom kiri dan kotak pilihan tidak dipilih)
- **kepala tabel biru tua ditambah kolom Salah** (daftar gaya aplikasi dan
  batang benar salah tidak dipilih)

Tidak ada migrasi. Tab Analisis soal tidak berubah.

Hal yang gampang rusak:

1. **Judul bilah atas `paket.judul` dari `PaketUjian::judulMapel`, dan
   `atasJudul` berisi `paket.label`.** Keduanya dikirim
   `HasilController::rekap`, polanya sama dengan kartu paket beranda guru.
   Dulu judulnya nama paket utuh yang terlipat dua baris.
2. **Salah sama dengan cetak daftar nilai:** `paket.jumlah_soal`
   (`jumlah_soal_dikerjakan ?? soal()->count()`) dikurangi `jumlah_benar`,
   paling kecil 0, strip untuk yang tidak ikut. Ikut hilang bersama Benar
   sesudah jawaban dibuang.
3. **Dibatalkan 15 Desember 2026, kepala tabelnya `.kepala-tabel` biasa.**
   **Kepala tabel `bg-tinta` wajib kelas `bilah-tinta`,** supaya tulisannya
   tetap putih di tema gelap. Kelas utilitas itu menimpa latar
   `.kepala-tabel` karena lapisan utilitas menang atas lapisan komponen.
4. **Kotak bersambung lewat `.segmen`, `.segmen-butir`, dan `.segmen-pilih`
   di `app.css`.** Warna `.segmen-pilih` di tema gelap punya pengecualian
   sendiri, karena tulisan dari `@apply` tidak ikut pengecualian
   `.text-merek-700`. Tombol jenjang memakai bentuk yang sama.
5. **Panah di samping tab dibuang, tetapi tombol bernama kelas di bawah tabel
   dan panah papan ketik tetap.** `geserTab` tetap menggeser tab terpilih
   masuk pandangan.
6. **Nilai tebal `text-merek-700` tanpa warna kategori,** karena paket tidak
   punya KKM. Angka desimal ditulis dengan koma lewat `desimal`.
7. **Kotak angka menurun** (ikon, label, angka), karena halaman `max-w-5xl`
   terlalu sempit untuk lima kotak mendatar dan labelnya terlipat.

Diperiksa lewat browse di 1920, 1366, dan 360 piksel di porta 8020 sebagai
Budi SMK Contoh paket 19 dan 21, termasuk mode gelap. Tesnya
`test_rekap_membawa_label_judul_dan_jumlah_soal` di `AnalisisButirTest`.

## Perubahan 5 Desember 2026: langkah Mapel untuk di Paket baru

Pemilik produk minta guru tidak gampang salah memilih mapel saat membuat
paket, karena kotak Mata pelajaran berisi semua mapel sekolah dalam satu
daftar berpilah, dan Dasar Program Keahlian yang ada di tiap jurusan mudah
salah ambil grup. Atas sarannya ada satu langkah pilih jurusan dulu. Dipilih:
**satu baris tombol Umum, tiap jurusan, Agama** (dua tingkat Umum, Jurusan,
Agama lalu jurusan tidak dipilih), dan jurusan tanpa siswa di jenjang
terpilih **tetap tampil tetapi memudar** (disembunyikan tidak dipilih). PRD
7.3 sudah diperbarui. Server tidak berubah, tidak ada migrasi.

Semuanya di `Komponen/PilihMapel.vue`, jadi Paket baru dan kartu Ubah mapel
dan kelas ikut. Urutannya Jenjang, Mapel untuk, Mata pelajaran, Kelas. Hal yang
gampang rusak:

1. **Sekolah tanpa mapel jurusan dan agama tetap kotak polos,** dari
   `kelompokkanMapel` yang bernilai null. Menu Nilai guru tetap memakai kotak
   berpilah lama.
2. **Kelompok awal dari mapel yang sedang terpilih** lewat `kelompokMapel` di
   `resources/js/mapel.js`, kembar dengan judul di `kelompokkanMapel`. Itu yang
   membuat kartu Ubah terbuka di kelompok mapel paketnya. Selama kelompok
   belum dipilih, kotak mapel mati bertulisan "Pilih Umum, jurusan, atau Agama
   dulu".
3. **Memudar lewat `kelasCocok(jenjang, { jurusan })` yang kosong,** dari prop
   `jenjang` yang dikirim pemanggil (`jenjangTerpilih`). Umum dan Agama tidak
   pernah memudar, jadi mapel agama tanpa siswa agama itu tetap tertulis
   "Belum ada siswa Kristen di Kelas X" di bagian Kelas seperti dulu.
4. **Ganti kelompok mengosongkan mapel yang bukan anggotanya,** dan kelompok
   berisi satu mapel langsung terpilih.
5. **Ganti jenjang sampai jurusan terpilih memudar mengosongkan kelompok dan
   mapel** lewat `watch` pada `jenjang`, supaya tidak tersisa mapel jurusan
   tanpa siswa.
6. Di HP tombolnya tiga sebaris sama lebar seperti tombol Jenjang.

Diperiksa lewat browse di 320, 360, dan 1366 piksel di porta 8020 sebagai Budi
SMK Contoh dengan mapel DPK DKV, DPK TKJ, KK TKJ, dan Agama Kristen sementara
yang sudah dihapus lagi, juga mode gelap dan kartu Ubah paket 20. Tesnya di
`tests/js/mapel.test.js`.

## Perubahan 6 Desember 2026: bilah biru muda dan menu gaya aplikasi pemerintah

Pemilik produk minta bilah samping biru muda, dan sub-menu yang mirip aplikasi
TKA tetapi lebih modern, karena judul kelompok kecil 3 Desember bukan yang
dimaksud. Lalu minta nama menu yang umum dan jelas. Dipilih dari pratinjau:
**biru muda pucat** (biru muda cerah dan gradasi tidak dipilih), **butir induk
berikon dengan anak menjorok** (anak di kotak dan panel melayang di samping
tidak dipilih), **nama gaya aplikasi pemerintah** seperti Dapodik dan TKA (per
tahap ujian dan nama lama dirapikan tidak dipilih), dan **judul halaman ikut
berganti**. Ini membatalkan bilah biru tua 4 Desember dan susunan menu operator
3 Desember. Tidak ada migrasi.

**Menu operator:**

| Kelompok | Butir |
| --- | --- |
| (tanpa induk) | Beranda |
| Data master | Mata pelajaran, Guru, Siswa |
| Manajemen ujian | Pengumpulan soal, Paket soal, Jadwal ujian |
| (tanpa induk) | Pemantauan ujian |
| Laporan | Hasil ujian, Rapor |
| Pengaturan | Pengaturan sekolah, Simulasi |

Ditulis huruf biasa, bukan huruf kapital tiap kata seperti di pratinjau,
mengikuti aturan label. Judul halaman yang ikut: Pengumpulan soal
(`PapanSetoran.vue`), Paket soal (`Operator/PaketUjian.vue`), Pengaturan
sekolah (`Operator/Pengaturan.vue`), dan Pemantauan ujian di beranda
Pengawasan untuk operator saja (`bisaCari`). Guru dan pengawas tetap
Pengawasan. Langkah alur kerja beranda Data induk jadi Data master, Hari ujian
tetap karena itu nama tahap. Menu guru dan superadmin tidak berubah namanya.
Alamat tidak berubah.

Hal yang gampang rusak:

1. **Kelompok menu membawa ikon di elemen ketiga** konstanta `MENU_*` di
   `HandleInertiaRequests`, dikirim sebagai `tautan.N.ikon`. Kelompok yang
   tinggal satu butir dibuang judul dan ikonnya, misalnya Pengaturan milik
   operator latihan, jadi saringan operator latihan wajib meneruskan elemen
   ketiga.
2. **Warna lewat token `--color-langit`** (`#eaf2fd`, gelap `#232a36`), tetap
   untuk semua sekolah. Tulisan memakai slate biasa yang terbalik sendiri di
   mode gelap, jadi aside tidak lagi memakai `bilah-tinta`. Token `tinta` tetap
   untuk kartu Langkah berikutnya dan kepala tabel Rekap nilai.
3. **Butir induk `<button aria-expanded>` setinggi butir biasa** di
   `Utama.vue`, dengan ikon kelompok dan panah yang berputar lewat properti
   `rotate`. Induk yang berisi halaman yang dipilih bertulisan tebal dan
   ikonnya `merek-700`. Anak di `<ul>` `ml-6 border-l pl-2` dengan titik, tanpa
   ikon. **Garis tuntun wajib border, bukan elemen absolute,** supaya
   `offsetParent` butir tetap `daftarMenu`.
4. **Pil ikut menjorok:** `taruhPil` menyimpan `kiri` (`offsetLeft`), lalu pil
   memakai `translate(kiri, atas)` dan lebar `calc(100% - kiri)`, jadi tepi
   kanannya selalu tepi daftar walaupun bilah sedang melebar.
5. **`butirAktif` jatuh ke induk bertanda `data-induk-aktif`** kalau butir
   yang dibuka tersembunyi, yaitu kelompoknya dilipat atau bilahnya deret
   ikon. Induknya bertulisan putih lewat `indukDiPil`.
6. **Deret ikon hanya butir biasa dan induk,** jadi menu operator tinggal 6
   ikon. `terbuka` bernilai false untuk kelompok berjudul selama `deretIkon`.
   Mengetuk induk di sana membuka bilah sekaligus kelompoknya lewat
   `alihKelompok`.
7. Keadaan lipat tetap `bilah-kelompok` berkunci judul, jadi judul lama yang
   tersimpan di perangkat cukup diabaikan.

Diperiksa lewat browse di porta 8020 sebagai operator SMK Contoh: 1366 dengan
Paket soal menjorok, induk yang dilipat menampung pil, deret ikon 6 ikon dan
mengetuk Laporan membuka bilah beserta isinya, mode gelap, dan HP 360 dengan
butir 44 piksel tanpa geser ke samping. Guru dan superadmin belum dilihat
lewat browser. Tesnya di `BerandaTest` dan `SimulasiTest`.

**Tombol buka tutup kembali ikon tiga garis** di hari yang sama, permintaan
pemilik produk dengan tangkapan ubin GIM. `Ikon nama="menu"` `h-6 w-6`
bertulisan `slate-700` tanpa latar, sentuh berlatar putih, tetap `size-12` di
`fixed top-4 left-2` supaya pengganjal `h-12 w-12` di kepala bilah dan bilah
atas tidak berubah. `singkatan` beserta tesnya dihapus dari `merek.js`, karena
tidak ada lagi yang memakainya. `JENJANG` tetap untuk huruf ikon tab.

## Perubahan 6 Desember 2026: Rekap nilai bisa diurutkan dan analisis soal berpapan nomor

Tiga permintaan pemilik produk untuk `Guru/RekapNilai.vue`. Tidak ada migrasi.

**Judul tanpa koma.** Judul besar cukup nama mapel, dan tujuannya pindah ke
tulisan kecil di atasnya: "Ujian Akhir Semester · Kelas X" lalu "Koding dan
Kecerdasan Artifisial". Pilihan pemilik produk, titik tengah sebaris dan nama
paket utuh tidak dipilih. `PaketUjian::judulMapel` mengembalikan nama mapel
saja, dan `labelJudul($ujian)` menambahkan tujuan ke label. Dipakai
`HasilController::rekap` dan kartu paket beranda guru (`PekerjaanGuru::paketSaya`).

**Urut Nama, Waktu, dan Nilai,** keputusan pemilik produk yang sengaja
melonggarkan larangan peringkat. Sudah ditanyakan dan tetap dipilih. PRD 7.7
dan DESIGN.md sudah diperbarui. Hal yang gampang rusak:

1. **Bawaannya tetap nomor absen,** dan nomor di depan tiap baris selalu nomor
   absen, bukan nomor urut. Jangan menulis nomor peringkat.
2. **Satu pintu `urutkanSiswa` di `resources/js/rekap.js`,** diuji
   `tests/js/rekap.test.js`. Yang kosong (belum mengumpulkan) selalu paling
   akhir di kedua arah, dan pengurutannya stabil jadi yang sama tetap urut
   absen.
3. **Judul kolom pola Setoran soal** dengan `aria-sort`. Nama mulai naik,
   Waktu dan Nilai mulai turun, tekan kedua membalik, tekan ketiga kembali ke
   absen. Di HP lewat kotak pilihan Urutkan, karena kartu HP tanpa judul kolom.
4. **Pilihan urut lewat `useRemember` kunci `rekap-urut-{paket}`,** jadi tetap
   sesudah kembali dari Lihat jawaban, tetapi kembali ke absen begitu tab
   kelas atau jenjang berganti (`pilihKelas`, `pilihJenjang`), permintaan
   pemilik produk di hari yang sama. Excel, cetak daftar nilai, dan urutan
   Lihat jawaban tidak berubah.

**Analisis soal berupa papan nomor dan rincian satu soal,** pilihan pemilik
produk dari pratinjau, menggantikan satu kartu besar per soal. Dari atas:
kartu ringkasan tiga angka (Perlu diperiksa, Perlu diperbaiki, Baik), lalu
papan nomor di kiri mulai 1024 piksel dan rincian di kanan. Hal yang gampang
rusak:

1. **Warna ubin dari `keadaanButir` di `rekap.js`:** periksa kalau
   `perlu_diperiksa`, revisi kalau daya beda di bawah 0,30 atau kesukaran di
   atas 0,90, ambang yang sama dengan saran di `AnalisisButir`. Ubin yang baik
   putih, bukan hijau.
2. **Papan diurut nomor di layar,** sedangkan server tetap mengurut menurut
   masalahnya, jadi soal yang terbuka pertama kali (`butir[0]`) adalah yang
   paling bermasalah. `?tab=butir` dan tombol Periksa soal kartu Rilis selalu
   membuka soal itu.
3. **Soal terpilih lewat `useRemember` berisi objek `{ id }`, bukan angka.**
   `useRemember` Inertia membaca `data.__remember`, jadi null langsung galat.
4. **`AnalisisButir::satuButir` membawa `jumlah_peserta`** untuk "Benar 8 dari
   10 siswa".
5. **Kotak daya beda tidak digambar kalau peserta kurang dari 30,** dan kotak
   kesukaran jadi selebar kartu. Angka analisis dua desimal lewat `duaAngka`.
6. **Panah kiri dan kanan di tab analisis pindah soal** lewat `tanganiTombol`
   yang sama dengan tab nilai. Di HP mengetuk ubin menggulir rincian masuk
   pandangan lewat `layarLg`.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 sebagai Budi SMK
Contoh paket 19 dan 21: urut nilai di tabel dan kotak Urutkan HP, papan nomor
dengan 8 soal bermasalah di paket 21, soal pilihan ganda dengan sebaran, tanpa
geser ke samping di HP, lalu mode gelap dengan Perbaiki kunci terbuka (tidak
disimpan). Tesnya di `tests/js/rekap.test.js`, `AnalisisButirTest`, dan
`BerandaGuruTest`.

## Perubahan 6 Desember 2026: susulan beberapa ujian dalam satu ruang

Langkah Ujian di Jadwal susulan dulu satu kotak pilihan panjang berisi semua
paket semua jenjang, dan satu formulir hanya satu paket. Pemilik produk minta
pilihannya tertata, dan menjawab bahwa **satu ruang susulan kadang berisi
beberapa ujian lintas jenjang dan lintas mapel**. Paket yang hanya berisi siswa
belum pernah dijadwalkan dipilih **dipisah di bawah** (disembunyikan dan
dibiarkan tercampur tidak dipilih). PRD 7.4 sudah diperbarui. Tidak ada
migrasi.

**Layar dan bentuk kiriman di bagian ini sudah diganti 7 Desember 2026,**
lihat bagian susulan per jenjang, serentak, dan langsung lanjut di akhir
berkas. Butir 1 tetap berlaku kecuali jam selesai yang kini diisi operator,
butir 2 sampai 5 sejarah.

Layarnya `Operator/JadwalSusulan.vue`: langkah Ujian berupa centang dengan
tombol Semua, X, XI, XII berangka tidak datang dan bertitik kalau ada yang
dicentang, pil ujian terpilih bertombol x, lalu satu baris per paket. Langkah
Siswa satu kelompok per ujian dengan Centang semua dan Kosongkan sendiri.
Langkah Ruang dan jam tetap satu ruang dan satu mulai. Alamatnya
`POST /operator/sesi/susulan` (`SesiUjianController::simpanSusulan`,
`SusulanRequest`) dengan `ruangan`, `jadwal_mulai`, dan `ujian` berisi
`{ paket_id, siswa_id }`. Hal yang gampang rusak:

1. **Urutan pemeriksaan `simpanSusulan` sama dengan `simpanJadwal`:** siswa
   ganda, `JadwalSiswa::sudahIkut` per paket, jadwal yang ditumpangi (sudah
   dibuka atau ulangan harian ditolak), `ruangTerpakai`, `sibuk`, lalu satu
   transaksi. Semua galat berkunci `ujian`. Jam selesai dari durasi terlama dan
   jadwal yang ditumpangi hanya dimundurkan, sama dengan ruang dua jenjang.
2. **Dibatalkan 7 Desember 2026:** siswa di beberapa ujian kini mengerjakannya
   satu per satu di jadwal yang sama, lihat bagian di akhir berkas.
3. **Pengelompokan lewat `susunSusulan`,** judul lewat `judulPaket` yang
   sekarang dipakai juga `kelompokPaket`, jadi judul baris Jadwalkan ujian dan
   susulan selalu sama. Server mengirim `mapel`, `jurusan`, `agama`, dan
   `jenis_ujian` di tiap paket untuk itu.
4. **Batas 20 ujian kembar** di `SesiUjianController::SUSULAN_PALING_BANYAK`
   dan `UJIAN_PALING_BANYAK` di layar.
5. **Urutan isian `ujian` adalah urutan dicentang,** dan langkah Siswa ikut
   urutan itu. Jangan menyimpannya sebagai objek berkunci nomor paket, karena
   kunci angka di JavaScript selalu terurut naik.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 sebagai operator
SMK Contoh dengan paket uji Kelas X sementara yang sudah dihapus lagi: tombol
Semua, centang Bahasa Indonesia X dan Matematika XII, lalu Jadwalkan membuat
satu jadwal Ruang Susulan berisi dua paket sampai 09.00, bagian Belum pernah
dijadwalkan terlipat, dan mode gelap. Siswa ganda baru lewat tes, karena data
dev tidak punya siswa yang tidak datang di dua ujian. Tesnya di
`SesiUjianTest` dan `tests/js/jadwal.test.js`.

## Perubahan 7 Desember 2026: susulan per jenjang, serentak, dan langsung lanjut

Siswa yang bolong dua mapel dulu harus dijadwalkan lewat dua formulir susulan,
karena satu siswa hanya boleh di satu ujian per jam. Di hari yang sama ada dua
versi yang ditolak pemilik produk: centang ujian satu per satu dengan daftar
siswa berulang per mapel (ribet), lalu giliran berjeda 5 menit yang tiap
gilirannya jadwal dan token sendiri (tidak dipahami, dan siswa harus menunggu).
Pertanyaan yang berhasil: Siti bolong Matematika dan Bahasa Inggris, Budi
bolong Bahasa Indonesia, lalu apa yang terjadi sesudah Siti selesai
Matematika. Keputusannya:

1. **Pilih jenjang saja.** Ketuk Kelas X, maka semua siswa Kelas X yang tidak
   datang beserta semua ujiannya terpilih, satu baris per siswa dengan pil
   ujian bernomor urut. Siswa atau ujian tertentu bisa dilepas, dan beberapa
   jenjang boleh dipilih sekaligus di satu ruang.
2. **Serentak dan langsung lanjut.** Satu jadwal, satu token, semua mulai
   bersama. Begitu Siti mengumpulkan Matematika, ia langsung mulai Bahasa
   Inggris tanpa menunggu siapa pun dan tanpa token baru. Tunggu jam kedua dan
   satu ujian per hari tidak dipilih.
3. **Jam selesai diisi operator**, terisi sendiri dari siswa yang paling lama.
   Siswa boleh memulai ujian berikutnya sampai jam itu dan tetap mendapat waktu
   penuh, sama dengan Simulasi.

PRD 7.4 sudah diperbarui. Migrasinya
`2026_12_07_000100_peserta_beruntun_satu_sesi`: `UNIQUE (sesi_id, siswa_id)`
di `peserta_ujian` diganti `UNIQUE (sesi_id, siswa_id, paket_id)`, jadi satu
siswa boleh beberapa baris di satu jadwal, satu per paket.

**Satu pintu `App\Support\UjianBeruntun`.** Baris seorang siswa di satu jadwal
dikerjakan menurut urutan id. **Antre** berarti masih ada baris sebelumnya yang
belum dikumpulkan. **Lanjutan** berarti semua baris sebelumnya sudah
dikumpulkan, dan boleh dimulai tanpa token karena siswa sudah terbukti di
ruangan saat memulai ujian pertamanya. `baca` dari daftar yang sudah dimuat,
`untuk` dengan satu query. Hal yang gampang rusak:

1. **`PesertaUjianAktif::lewatTokenRuangan`** memeriksa antre lebih dulu (kode
   `ujian_sebelumnya`, kalimatnya di `ujian/pesan.js` tanpa menyebut pengawas),
   baru token kosong yang hanya sah untuk `dari_rumah` atau lanjutan, lalu
   `belum_hadir` yang dilewati baris lanjutan. Tanpa `tujuan` urutannya belum
   dikumpulkan dulu lalu id, supaya HP lama tidak mengambil baris acak.
2. **`KumpulkanPeserta::tutup`** memberi `hadir` true dan `dari_rumah` ke baris
   berikutnya yang `belum_masuk` di transaksi yang sama, supaya papan pantau
   tidak menyebutnya Tidak hadir.
3. **`KeadaanPeserta::daftar` membuang baris antre** dan memberi kunci
   `urutan` (semua ujian siswa itu di jadwal yang sama urut id, tiap butir
   `mapel`, `selesai`, `ini`, null untuk siswa satu ujian), ditulis "Ujian 2
   dari 3: Matematika ✓, **Bahasa Indonesia**, Bahasa Jerman" di
   `BarisPeserta.vue` sejak 8 Desember 2026, permintaan pemilik produk supaya
   pengawas tahu urutannya. Dulu kunci `berikutnya` yang hanya menulis "Lalu
   Bahasa Indonesia". Rinci jadwal operator menulis "Ujian ke-2 dari 3" di
   bawah nama lewat `ke` dan `dari` di `kelompokPeserta`. Jadi papan pantau, daftar hadir sebelum dibuka, Semua siswa
   hari ini, Cari peserta, pita tidak hadir, dan angka ringkasan melihat siswa
   itu sekali. Saudaranya dicari dari daftar yang dimuat, jadi query pemanggil
   wajib memuat semua baris siswa itu di jadwal yang sama. `menit_buka_kembali`
   null selagi saudaranya `mengerjakan`, dan
   `Api\PengawasController::bukaKembali` menolak 422 lewat
   `UjianBeruntun::adaYangDikerjakan`, karena HP hanya memegang satu ujian dan
   mesin ujian membuang isi perangkat milik peserta lain.
4. **Beranda siswa:** tiap kartu membawa `antre` (mapel sebelumnya) dan
   `lanjutan`. Baris antre ada di Berikutnya bertulisan "Sesudah Matematika",
   baris lanjutan tanpa kotak token seperti `dari_rumah`. Halaman selesai
   membawa `berikutnya` untuk tombol "Lanjut ke Bahasa Inggris" ke `/siswa`,
   dan selama itu pesan selesai sekolah (biasanya menyuruh meninggalkan
   ruangan) diganti "Masih ada Bahasa Inggris. Tetap di ruangan".
5. **`PindahRuang` dan `bagiKelas` membawa semua baris siswa itu.** `bagiKelas`
   dulu `pluck('id', 'siswa_id')`, yang hanya menyisakan satu baris per siswa.
6. **Tempat yang sengaja dibiarkan:** `simpanJadwal` dan `tambahPeserta` tetap
   melewati siswa yang sudah ada di jadwal itu, jadi baris beruntun hanya lahir
   dari Jadwal susulan. Daftar hadir cetak per mapel menulis siswa itu di tiap
   lembar mapelnya. `JadwalSiswa::sibuk` tanpa `kecualiSesi` menolak menumpang
   jadwal susulan yang sudah berisi siswa yang sama.

**Jadwal susulan** (`Operator/JadwalSusulan.vue`, `simpanSusulan`,
`SusulanRequest`). Kiriman `{ jadwal_mulai, jadwal_selesai, ruang }`, tiap
butir `ruang` berisi `ruangan` dan `ujian`, lihat butir 6.
Hal yang gampang rusak:

1. **Baris siswa dari `siswaSusulan` di `resources/js/jadwal.js`.** Urutan
   ujian tiap siswa adalah urutan paket dari server (paling banyak tidak datang
   dulu), dan server membuat baris per ujian lalu per siswa menurut urutan
   kiriman, jadi id tiap siswa urut sesuai nomor pilnya. Paket tanpa siswa
   tidak datang tidak ditawarkan. Siswa yang semua ujiannya belum pernah
   dijadwalkan ada di bagian terlipat dan mulai tidak tercentang.
2. **Pilihan operator di peta `pilihan` berkunci `siswa|paket`,** hanya yang
   diubah, bawaannya `tidak_datang`. Pil ujian berupa tombol di luar `<label>`
   `Centang`, dan barisnya `grid` supaya kotak `Centang` tidak menyempit.
   **Belum pernah dijadwalkan dikelompokkan per kelas** sejak 8 Desember 2026,
   permintaan pemilik produk karena 97 siswa memanjang belasan layar: satu
   baris per kelas berisi kotak centang kelas (penuh atau setengah, di luar
   tombol buka tutup, pola langkah Peserta Jadwalkan ujian) dan "3/21", mulai
   tertutup, terbuka semua selama mencari. Kelompoknya `kelasBelumPernah`,
   dipotong berurutan karena `siswaSusulan` sudah urut kelas. Siswa yang tidak
   datang tetap daftar biasa.
3. **Jam selesai kembar di `lamaSusulan` dan `simpanSusulan`:** ujian terakhir
   tiap siswa wajib bisa dimulai sebelum jam selesai kalau ujian sebelumnya
   dikerjakan penuh. Jam selesai terisi sendiri dari `lamaSusulan(...).terlama`
   dan ikut bergeser saat Mulai diubah, lalu jaraknya dipertahankan sesudah
   operator mengubahnya (`jarak`). `tambahMenit` disusun dari angka, bukan UTC.
4. Batas ujian per kiriman `JADWAL_PALING_BANYAK` (60), karena memilih X, XI,
   dan XII sekaligus bisa lebih dari 20. `SUSULAN_PALING_BANYAK` sudah dibuang.
5. **Salin rekap untuk WhatsApp per jenjang** di kartu Jenjang, permintaan
   pemilik produk di malam yang sama. Ditanya isinya, ia memilih rekap siswa
   yang belum ujian, bukan pengumuman jadwal dengan jam dan ruang. Bentuknya
   satu nomor per siswa (`1. *Nama* - Kelas`, urut kelas lalu nama) dengan
   mapelnya menjorok di bawah (`     • Mapel`, lima spasi lalu titik bulat),
   lalu jumlah di akhir. Belum dicoba ditempel di WhatsApp sungguhan. Versi pertama
   dikelompokkan per mapel, dan pemilik produk memintanya per siswa. Teksnya dari `rekapSusulan` di
   `resources/js/jadwal.js`, judul mapel lewat `judulPaket` yang sama dengan
   halaman, dan sebutan ujian dari `sebutUjian` yang dikirim halaman, hanya
   kalau semua paket jenjang itu satu jenis. Tombolnya untuk tiap jenjang yang
   punya siswa tidak datang, tidak bergantung pada jenjang yang dipilih, dan
   menyalin lewat `salinTeks` yang punya cadangan untuk alamat http. Bentuknya
   tulisan "Salin rekap untuk WhatsApp" di atas, lalu tombol sama lebar dalam
   grid (tiga sebaris, empat jadi dua kali dua di HP), bertulisan X, XI, XII
   di HP dan Kelas X di laptop. Versi pertama menaruh tulisan dan tombol di
   satu baris `flex-wrap`, dan pemilik produk menilai lipatannya berantakan.
6. **Satu ruang atau Per jenjang,** keputusan pemilik produk di malam yang
   sama, ditanya lewat contoh layar. Tombolnya hanya muncul kalau siswa yang
   dicentang dari lebih dari satu jenjang (`jenjangTerisi`), bawaannya Satu
   ruang. Per jenjang membuat satu jadwal per jenjang di jam yang sama, dengan
   token, pengawas, dan daftar hadir sendiri. Nama tiap ruang dari peta
   `namaRuang` berkunci jenjang, yang belum diubah mengikuti nama ruang umum
   ditambah jenjangnya (Ruang Susulan X). Kirimannya disusun `ruangKirim`.
   Satu pengawas memegang dua ruang terpisah tidak dipilih.
7. **`simpanSusulan` memeriksa semua ruang dulu, baru satu transaksi.** Nama
   ruang kembar tanpa peduli huruf besar dan siswa di dua ruang ditolak,
   `sudahIkut` sekali per paket untuk semua ruang, dan ruang yang semua
   siswanya sudah ikut dilewati. Paling banyak `SusulanRequest::RUANG_PALING_BANYAK`
   (10) ruang. Galat tetap berkunci `ujian`, dan layar ikut membaca kunci
   berawalan `ruang`. Tes susulan di `SesiUjianTest` mengirim lewat helper
   `satuRuang`.
8. **Ujian utama `KelasRuang` dihitung per siswa, bukan per baris,**
   laporan pemilik produk di malam yang sama: link pengawas bersama Ruang
   Susulan hanya menulis X DKV dan X SPA. Siswa yang bolong lima ujian punya
   lima baris, jadi tiap paketnya hanya 1 dari 5 baris, di bawah seperempat,
   dan kelasnya dibuang. Absen pengawas ikut benar karena satu pintu. Tesnya
   `test_kelas_siswa_dengan_banyak_ujian_tetap_tertulis_di_ruangnya`.
9. **Siswa susulan ditulis sekali di rekap nilai guru,** laporan pemilik
   produk 8 Desember 2026: namanya muncul dua kali di cetak daftar nilai, satu
   bertanda strip dari ruang pertama yang tidak ia datangi. `AnalisisButir::rekap`
   sekarang memilih satu kepesertaan per siswa lewat `HasilUjian::lebihJauh`
   (sekarang public), jadi layar Rekap nilai, Excel, dan cetak guru maupun
   operator ikut. Hitungan siswa di daftar Hasil memakai
   `count(distinct siswa_id)`. Tesnya
   `test_siswa_susulan_ditulis_sekali_dengan_nilai_susulannya`.

Per jenjang diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan
paket 20 yang dikunci sementara untuk Kelas X: dua jadwal Ruang Susulan X dan
Ruang Susulan XII di jam yang sama, dan `KelasRuang` menulis kelas masing
masing. Data ujinya sudah dihapus dan paket 20 kembali draf. Link pengawas
bersama untuk siswa dengan banyak ujian hanya lewat tes.

Tesnya di `tests/Feature/Api/UjianBeruntunTest.php`, `SesiUjianTest`,
`tests/js/jadwal.test.js`, dan `tests/js/pesan.test.js`.

## Perubahan 8 Desember 2026: unduh data siswa berslicer

Pemilik produk minta semua data siswa bisa diunduh dari menu Siswa dalam satu
Excel yang bisa disaring dan diurutkan per jenjang, jurusan, dan kelas. Dipilih:
**slicer asli ditambah tabel berfilter** (tabel berfilter saja tidak dipilih),
**kolom lengkap dengan username dan kata sandi** (tanpa kata sandi dan data
induk saja tidak dipilih), dan **tombol di menu Siswa di samping Cetak semua
kartu** (ikut di halaman cetak kartu tidak dipilih). PRD 7.1 sudah diperbarui.
Tidak ada migrasi.

Tombol Unduh data siswa di `Operator/Siswa.vue`, alamatnya
`GET /operator/siswa/unduh` (`SiswaController::unduh`), isinya satu pintu
`App\Support\DataSiswaExcel`. Satu lembar, tabel Excel A1 berkolom Jenjang,
Kelas, No absen, NISN, Nama, Jurusan, Agama, Username, Kata sandi, lalu tiga
slicer Jenjang, Jurusan, Kelas bertumpuk di kolom K sampai M. Hal yang gampang
rusak:

1. **PhpSpreadsheet tidak mengenal slicer.** Berkasnya disimpan dulu sebagai
   tabel biasa ke berkas sementara, lalu `pasangSlicer` menulis bagian slicer
   langsung ke zip-nya: `xl/slicerCaches/slicerCacheN.xml`
   (`x15:tableSlicerCache` dengan nomor kolom tabel mulai 1),
   `xl/slicers/slicer1.xml`, `xl/drawings/drawing1.xml`, nama `Slicer_*` di
   `definedNames`, ext `x15:slicerCaches` di `workbook.xml`, `<drawing>` sebelum
   `tableParts` dan ext `x14:slicerList` di `sheet1.xml`, relationship, dan
   content type. Bentuknya disalin dari berkas buatan Excel 2016 lewat COM
   (`SlicerCaches.Add2` lalu `Slicers.Add`). Kalau PhpSpreadsheet diperbarui,
   periksa apakah ia mulai menulis `extLst` atau `drawing` sendiri di lembar
   atau buku kerja, karena penyisipannya lewat `str_replace`.
2. **Slicer `editAs="absolute"`,** supaya tidak mengecil atau bergeser saat
   baris disembunyikan saringan. Kelas lebih dari enam ditata dua kolom
   (`columnCount`), dan tinggi tiap slicer ditakar dari jumlah pilihannya.
3. **Isinya sama dengan Cetak semua kartu:** kelas dari
   `KartuController::kelasBersiswa` (404 kalau tidak ada siswa), urut lewat
   `AbsenKelas::urutkan`, jurusan siswa jatuh ke jurusan kelas, kata sandi
   kosong ditulis Tidak tersimpan. Semua teks `TYPE_STRING`.
4. **Kata sandi ikut, keputusan sadar pemilik produk,** sama dengan tabel akun
   guru. Berkas ini setara setumpuk kartu ujian.
5. Slicer hanya tampil di Excel 2013 ke atas di laptop. WPS, Google Sheets, dan
   Excel HP mendapat tabel dengan panah saring dan urut, dan kotak slicernya
   diganti tulisan yang menyuruh memakai panah itu. Item slicer diurutkan Excel
   sebagai teks, jadi XII DKV 10 sebelum XII DKV 2.
6. Sekolah latihan bernama `Data siswa simulasi ...`.

Diperiksa lewat Excel 2016 laptop dengan data SMK Contoh: dibuka tanpa
perbaikan, tiga slicer cache, dan memilih satu kelas di slicer menyisakan baris
kelas itu saja. WPS dan Excel HP belum dicoba. Tesnya di
`tests/Feature/Operator/UnduhDataSiswaTest.php`.

## Perubahan 8 Desember 2026: halaman Siswa mengikuti gambar contoh

Pemilik produk mengirim gambar contoh halaman Data Siswa. Dipilih: **isi
halaman Siswa saja** (menu samping ikut tidak dipilih), **titik tiga di tiap
baris berisi Cetak kartu, Buat kata sandi baru, dan Hapus siswa**, **Cetak
kartu kelas ini dan Cetak semua kartu tetap dua tombol**, dan **tulisan jumlah
tanpa tombol halaman**. Ini membatalkan keputusan 3 Oktober 2026 yang menaruh
Hapus dan Kata sandi baru di dalam formulir Ubah. Server tidak berubah, tidak
ada migrasi.

Dari atas `Operator/Siswa.vue`: judul Data siswa dengan `atasJudul` Data master
(pengganti breadcrumb gambar), Impor dari Excel dan Tambah siswa di celah
`aksi`, kotak **Filter siswa**, formulir kelas atau siswa kalau terbuka, lalu
kotak tabel kelas berisi cari, Cetak kartu, Cetak semua kartu, Unduh data,
tabel, dan "Menampilkan 3 dari 10 siswa". Yang sengaja tidak diikuti dari
gambar: kalimat di bawah judul, judul kolom kapital, dan Ubah kelas serta
Tambah kelas bergaya tautan biru, sesuai aturan 5 Oktober. Hal yang gampang
rusak:

1. **Saringan satu nilai per jenis,** `saring = { jenjang, jurusan, agama }`
   dengan null berarti semua, menggantikan centang 13 November. Artinya tetap:
   jenjang dan jurusan memendekkan pilihan kelas, jurusan dan agama menyaring
   siswa kelas yang dibuka. Atur ulang hanya tampil selama ada saringan. Cari
   (`cari`) hanya di layar, mencocokkan nama, username, dan NISN, dan ikut
   membatasi Pilih semua.
2. **Kotak Filter `@container`:** empat kolom mulai `@5xl`, dua kolom mulai
   `@xl`, dan semua baris label `min-h-11` supaya kotak isian sejajar walaupun
   kolom Kelas berisi tombol Ubah kelas dan Tambah kelas. Di 1366 dengan bilah
   terbuka dua kolom, dengan bilah tertutup empat kolom. Dulu satu grid empat
   kolom `lg:` membuat "Semua jurusan" terlipat dua baris.
3. **Dua tampilan siswa di kotak tabel `@container`:** daftar kartu tiga baris
   di bawah `@4xl` (Pilih semua, kotak centang, bulatan huruf, nama, "No 1 ·
   username · NISN", lalu jurusan, agama, ikon Ubah, dan titik tiga), dan tabel
   `hidden @4xl:table`. Chrome lama tanpa container query selalu mendapat
   daftar kartu. `tabel-hp-lebar` sengaja tidak dipakai, karena tiap kolom jadi
   satu baris berlabel dan satu siswa setinggi 140 piksel di HP.
4. **Bulatan huruf awal** dari kata pertama dan terakhir nama, warnanya dari
   jumlah kode huruf nama (`warnaHuruf`), jadi siswa yang sama selalu sama.
   Empat pasangan tingkat 50 dan 700 yang sudah dibalik palet gelap.
5. **Lembar titik tiga `KartuPopup lembar`,** ditutup dulu lewat `dariLembar`
   sebelum `tanya`, supaya tidak ada dua kartu bertumpuk. Cetak kartu satu
   siswa lewat `?siswa=` yang sudah ada sejak 1 Desember.
6. Bilah `kaki` untuk siswa yang dicentang tidak berubah.

Diperiksa lewat browse di porta 8020 sebagai operator SMK Contoh di 1920,
1366 (bilah terbuka dan tertutup, mode gelap), 360, dan 320: tanpa geser ke
samping, `.wadah-tabel` tanpa luap, cari Joko menyisakan 1 dari 10, jenjang X
memindah ke X TKJ 1, Atur ulang, lembar titik tiga, dan dua siswa dicentang
memunculkan bilah bawah. Hapus dan Buat kata sandi baru tidak ditekan.

**Halaman Guru dibuat sama di hari yang sama,** permintaan pemilik produk.
`Operator/Staf.vue` sekarang berjudul Data guru dengan `atasJudul` Data master,
Impor dari Excel dan Tambah guru di celah `aksi`, kotak **Filter guru** (Wali
kelas, Mata pelajaran, Status, Atur ulang), lalu kotak tabel berisi cari, Atur
wali kelas, Tabel akun guru, tabel, dan "Menampilkan 1 dari 1 guru". Penyaring
tetap `saring` di `resources/js/guru.js`. Hal yang gampang rusak:

1. **Bulatan huruf awal satu komponen `Komponen/BulatanNama.vue`,** dipakai
   halaman Siswa dan Guru. Jangan menulis lagi hurufnya di halaman.
2. **Tabel guru baru tampil mulai wadah 62rem** (`@min-[62rem]:table`), sama
   dengan batas `tabel-hp-lebar` yang dulu. Diukur: wadah 996 piksel (1366
   dengan bilah terbuka) tanpa luap, wadah 910 piksel (1280) meluap 62 piksel
   kalau tabel, jadi di sana dan di bawahnya kartu.
3. **Guru tanpa kotak centang dan titik tiga,** karena guru tidak punya
   tindakan banyak sekaligus dan sisanya ada di halaman rincian lewat Buka.
   Kartu HP tanpa kata sandi, yang tetap lewat ikon mata di tabel atau Tabel
   akun guru.

Diperiksa lewat browse di 1920, 1366, 1280, 1024, dan 360 tanpa luap dan tanpa
geser ke samping.

**Halaman Mata pelajaran ikut di hari yang sama,** permintaan pemilik produk.
`Operator/Mapel.vue` berjudul Data mata pelajaran dengan pola yang sama dengan
Guru: kotak **Filter mata pelajaran** (Kategori Semua, Umum, Jurusan, Agama,
lalu Jurusan kalau lebih dari satu, digabung "dan"), kotak tabel dengan cari
nama atau kode, tabel No, Mata pelajaran, Kode, Kategori, Soal, Paket tahun
ini, Ubah, dan daftar kartu di bawah wadah 48rem. Hapus tetap di dalam
formulir Ubah, begitu juga kartu tanya ganti kategori. Hal yang gampang rusak:

1. **Tabel mulai `@min-[48rem]`.** Diukur: wadah 686 piksel (1024 dengan bilah
   terbuka) meluap 46 piksel kalau tabel, wadah 996 piksel tanpa luap.
2. **Tombol Kategori di HP menyusut** (`min-w-0 shrink grow basis-0 px-2`,
   `.segmen` dijadikan `flex w-full`), karena empat tombol `.segmen-butir`
   yang `shrink-0` meluap di 360 piksel dan Agama terpotong. Mulai `@xl`
   kembali `inline-flex` biasa.
3. **Lencana jumlah di kepala kotak tabel `shrink-0 whitespace-nowrap`** di
   Siswa, Guru, dan Mata pelajaran, karena di 320 piksel "2 mapel" terlipat dua
   baris.

Diperiksa lewat browse di 1366, 1024, 360, dan 320: saringan Jurusan tanpa mapel
jurusan menulis tidak ada yang cocok, cari "mtk" menyisakan 1 dari 2, dan Ubah
membuka formulir.

**Semua halaman operator dan guru disamakan di hari yang sama,** permintaan
pemilik produk. Dipilih: **operator dan guru** (superadmin tidak), dan **kepala
semua halaman, kotak Filter dan kotak daftar hanya di halaman daftar**.
Halaman yang tampilannya sudah dipilih khusus (Beranda operator dan guru,
Jadwal ujian, Jadwalkan ujian, Jadwal susulan, Hasil ujian operator,
Pemantauan, Rekap nilai, Buku nilai, tulis soal) hanya kepalanya. Hal yang
gampang rusak:

**Kotak Filter terpisah dan `atas-judul` dibatalkan 15 Desember 2026,** lihat
bagian gaya Paket soal di semua halaman di akhir berkas.

1. **Dua komponen bersama:** `Komponen/KotakFilter.vue` (kartu `@container`,
   judul, Atur ulang lewat prop `aktif` dan emit `atur-ulang`) dan
   `Komponen/KotakDaftar.vue` (`wadah-tabel @container`, judul, lencana
   jumlah, slot `alat` untuk cari dan tombol, kaki "Menampilkan x dari y"
   kalau prop `tampil` diisi). Halaman daftar baru wajib memakainya, jangan
   menulis ulang kepala dan kaki kotaknya. Siswa, Guru, dan Mata pelajaran
   sudah dipindah ke sana.
2. **`atas-judul` berisi kelompok menu,** dan untuk halaman turunan ditambah
   induknya dengan titik tengah, misalnya "Manajemen ujian · Paket soal" atau
   "Data master · Guru". Halaman puncak guru (Paket ujian, Hasil, Nilai),
   Beranda, Pemantauan, Rekap nilai, dan Akun saya tanpa `atas-judul`, karena
   menu guru tanpa kelompok dan di HP guru `atasJudul` menggantikan nama
   sekolah. Tombol Kembali di celah `aksi` berikon `kembali`.
3. **`TabelPaket.vue` punya prop `polos`** yang membuang bingkai `daftar` dan
   `wadah-tabel` miliknya di dalam KotakDaftar. Beranda operator tetap tanpa
   `polos`.
4. **Paket soal operator:** satu KotakFilter (cari, Status berangka, Jenis
   ujian, Jenjang) untuk dua KotakDaftar Menunggu diperiksa dan Paket lainnya,
   jadi cari duduk di kotak Filter, bukan di kepala daftar.
5. **Pengumpulan soal:** hanya bagian Pengumpulan. Jenis ujian jadi `.segmen`,
   kartu kemajuan tetap di antara filter dan daftar, aturan saring dan urut
   tetap `resources/js/setoran.js`. Bagian Ketentuan tidak berubah.
6. **Wali kelas:** saringan Belum ada wali membaca wali yang **tersimpan**
   (`wali_kelas_id` dari props), bukan isian, supaya baris tidak hilang begitu
   gurunya dipilih. Kelas yang tersaring tetap ikut terkirim karena
   formulirnya satu.
7. **Rapor:** Semester dan Jenjang ikut mengubah batang kemajuan, Status dan
   cari hanya daftar. Akordeon kelas jadi baris di dalam KotakDaftar, isinya
   berlatar `slate-50`.
8. **Guru Paket ujian:** status jadi pilihan berangka, menggantikan
   `SaringKeadaan` 19 November 2026, dan kotak cari selalu ada. Tabel mulai
   wadah 62rem, kartu di bawahnya. **Guru Hasil** dan **Nilai** satu daftar
   baris di dalam KotakDaftar, keadaan Hasil lewat `keadaan()` di halamannya.
9. Tiga saringan tersusun tiga kolom mulai `@3xl`, supaya tidak 2 lalu 1
   dengan ruang kosong di 1366 dengan bilah terbuka.

Diperiksa lewat browse sebagai operator SMK Contoh dan Budi di 1366 dan 360:
semua halaman daftar tanpa luap dan tanpa geser ke samping. Daftar buku nilai
guru baru lewat build, karena data dev tidak punya buku nilai Budi.

## Perubahan 8 Desember 2026: beranda guru dan kartu rilis

Pemilik produk mengirim dua gambar contoh: beranda guru baru dan kartu "Rilis
nilai ke siswa?". Dipilih: **KKM per paket diisi guru**, **Pintasan cepat dan
Aktivitas terbaru keduanya dibuat**, **kartu rilis dipakai semua tombol Rilis
nilai** (Beranda, Hasil, Rekap nilai, layar selesai Koreksi esai), dan **tugas
lain jadi baris kecil di bawah kartu Perlu dikerjakan**. Kotak profil kanan
atas dari 4 Desember 2026 dibuang, sesuai gambar. PRD 7.3 dan 11.5 sudah
diperbarui. Migrasinya `2026_12_08_000100_tambah_kkm_ke_paket_ujian`.

**KKM.** Kolom `paket_ujian.kkm smallint` boleh kosong, CHECK 0 sampai 100.
Diisi di Paket baru dan kartu Ubah mapel dan kelas lewat `aturanKelas` di
`PaketBaruRequest` (dipakai `UbahPaketRequest` juga), dan di kartu ringkasan
Rekap nilai lewat `PUT /guru/paket/{paket}/kkm` (`PaketUjianController::kkm`,
`KkmRequest`) kapan saja, karena KKM tidak mengubah nilai. Salin ke jenjang
lain membawanya. Kosong berarti tanpa KKM, dan kotak serta kolom KKM di
beranda tidak tampil. Hal yang gampang rusak:

1. **Penjaga `KkmRequest` lewat `pastikanBolehAtasPaket`,** jadi guru lain
   dibalas 404, bukan 403. Alamatnya sudah di `IsolasiSekolahTest`.
2. **KKM hanya dipakai menghitung di bawah KKM di beranda.** Nilai di rekap,
   cetak, dan Excel tetap tanpa warna lulus atau tidak lulus.

**Kartu rilis `Komponen/KartuRilis.vue`,** isinya dari `App\Support\InfoRilis::isi`
(siswa yang menerima, jumlah kelas, rata-rata, `tampilkan_nilai`,
`perlu_diperiksa`). `HasilController::infoRilis` tetap penjaga syaratnya
(ujian selesai, esai beres) lalu memanggil `InfoRilis`. `resources/js/rilis.js`
dan tesnya sudah dihapus. Hal yang gampang rusak:

1. **Aturan 2 Desember tetap:** kalau ada soal yang mungkin salah kunci,
   tombol keduanya Periksa soal dan menutup kartu berarti periksa, bukan
   merilis.
2. **Kartu hanya mengabarkan lewat emit,** jadi tiap halaman tetap mengirim
   rilisnya sendiri. Rekap nilai membuka tab Analisis soal di tempat, halaman
   lain berkunjung ke `rekap?tab=butir`. Panah papan ketik Rekap nilai mati
   selama kartunya terbuka.
3. Di beranda kartu dibuka dari Perlu dikerjakan kalau pekerjaan paling atas
   jenisnya rilis. `DashboardController::guru` menambah `info` ke pekerjaan
   itu saja, karena `InfoRilis` membaca analisis butir.

**Beranda** (`Pages/Guru/Beranda.vue`, `lebar="max-w-7xl"`). Judul "Halo,
nama lengkap", keterangan hari dan jumlah tugas. Kolom kanan 22rem mulai 1280
piksel, di bawahnya turun ke bawah. Hal yang gampang rusak:

1. **Enam langkah di `PekerjaanGuru::langkah`:** Draf, Disetujui (Dijadwalkan
   untuk ulangan harian), Diujikan, Dikoreksi, Siap dirilis, Dirilis. Siap
   dirilis bertulisan Menunggu Anda selagi sekarang.
2. **Di bawah KKM satu `withCount` bersyarat** di `paketSaya`, siswa
   dikumpulkan dengan `nilai < kkm` lewat `whereColumn`.
3. **Rekap per kelas satu query untuk semua paket tampil,** `rekapKelas`,
   peserta join `anggota_kelas` di tahun ajaran paket, urut rata-rata terendah
   dan yang belum bernilai paling akhir. Kartu menampilkan lima kelas.
4. **Aktivitas terbaru disusun `PekerjaanGuru::aktivitas` dari data yang
   ada,** tanpa tabel catatan: dikirim (`diajukan_pada`), dikembalikan,
   disetujui (`dikunci_pada`), ujian dilaksanakan (jadwal `JadwalGuru` yang
   sudah lewat), dan semua esai selesai dikoreksi (jam jawaban esai terakhir,
   kolom `jawaban.diperbarui_pada`, bukan `updated_at`). Paling banyak lima.
5. **Ujian berikutnya dari `PekerjaanGuru::berikutnya`,** tiga jadwal yang
   belum mulai, duduk di slot baru `Kalender.vue` di bawah kalendernya.
6. Label kapital Perlu dikerjakan dan Ujian berikutnya tetap pengecualian
   beranda guru.

Diperiksa lewat browse sebagai Budi SMK Contoh di 1366, 1920, dan 360 piksel
tanpa geser ke samping, dengan KKM 75 sementara di paket 21 yang sudah
dikosongkan lagi, dan kartu rilis dibuka dari Hasil lalu ditutup tanpa merilis.
Tesnya di `BerandaGuruTest`, `PaketBaruTest`, `RilisNilaiTest`,
`KoreksiEsaiTest`, dan `IsolasiSekolahTest`.

## Perubahan 8 Desember 2026: tombol kembali tidak memindah soal

Siswa susulan Carrisa A Qila (peserta 14284, 7 Desember) terjebak di soal 1
selama 14 menit: soal 1 dijawab ulang 39 kali (`versi_lokal` 39), soal 3 sampai
25 tidak tersentuh, nilainya 4,5. Data dibaca lewat SSH ke server. Dugaan
terkuat: di HP Android menggeser dari tepi layar sama dengan tombol kembali, dan
tombol kembali dulu memundurkan satu soal, jadi siswa yang menggeser untuk ke
soal berikutnya justru mundur sampai soal 1. Belum dipastikan ke siswanya.
Pemilik produk memilih **tombol kembali tidak memindah soal**, membatalkan PRD
11.3 butir 4 yang sudah diperbarui. Tidak ada migrasi, server tidak berubah.

Hal yang gampang rusak:

1. **`tanganiKembali` di `Siswa/Ujian.vue` hanya menambah entri riwayat lagi
   dan menutup lapisan** (papan nomor, gambar diperbesar, kartu Kumpulkan yang
   tidak sedang mengirim). Tidak membaca `state.nomor`. Yang menahan siswa di
   halaman adalah entri dari ketukan, yaitu `keSoal` dan Mulai mengerjakan,
   karena entri dari `popstate` bisa dilompati Chrome. Kalau habis, siswa
   keluar halaman dan beranda mengembalikannya ke layar terkunci.
2. **Inertia tidak boleh membaca `popstate` selama layar ujian terbuka,** lewat
   `resources/js/ujian/kembali.js`. Dulu tiap tombol kembali membuat Inertia
   meminta `/siswa/ujian` ke server, dan kalau balasannya berbeda dari halaman
   yang terbuka, kembali ke riwayat itu memasang ulang layar ujian dari kartu
   Mulai mengerjakan dan soal 1. Di laptop balasannya sama, jadi itu tidak
   terjadi saat dicoba, tetapi permintaannya terbukti ada.
   **`dengarkanKembali()` wajib dipanggil `app.js` sebelum `createInertiaApp`,**
   supaya terdaftar lebih dulu dari pendengar Inertia dan
   `stopImmediatePropagation` menahannya. Layar ujian memasang penangannya
   lewat `pasangPenanganKembali`, bukan `window.addEventListener('popstate')`.
3. `history.replaceState({ nomor: 0 })` saat layar ujian dibuka sudah dibuang.

Diperiksa lewat browse di 360 piksel di porta 8020 dengan siswa dan ruang uji
sementara di SMK Contoh yang sudah dihapus lagi: tombol kembali tiga kali tetap
di soal 5 tanpa permintaan ke `/siswa/ujian`, papan nomor tertutup oleh tombol
kembali, Sebelumnya tetap jalan, dan keluar halaman tidak bertambah. Belum
dicoba menggeser tepi layar di HP Android sungguhan. Tesnya
`tests/js/kembali.test.js`.

## Perubahan 8 Desember 2026: papan pantau mengikuti contoh desain

Pemilik produk bertanya bagaimana pengawas tahu urutan ujian siswa susulan,
lalu mengirim empat contoh HTML (reguler dan susulan, laptop dan HP) dan minta
papan pantau mengikutinya. Ditanyakan tiga hal yang berbeda dari contoh, dan
pemilik produk memilih: **warna kartu tetap mengikuti keadaannya**
(`WARNA_KARTU`, keputusan 9 Oktober 2026, contohnya putih), **kartu sesi
berisi token dan tiga langkah tetap seperti sekarang** (contohnya tanpa
token), dan **Semua siswa hari ini serta Cari peserta ikut berubah**. Tidak
ada migrasi, alamat API tetap tujuh, dan tombol pertolongan tidak berubah.

Isinya:

1. **Pil penyaring berangka** `Komponen/SaringKeadaan.vue`: titik sewarna
   lencana keadaan, terpilih biru tua `tinta`, satu baris yang bisa digeser ke
   samping di HP. Di papan pantau sebaris dengan kotak cari mulai `lg`, dan
   menggantikan kotak Keadaan siswa di kolom kiri.
2. **Kisi kartu siswa** lewat kelas `.kisi-siswa` di `app.css`
   (`minmax(min(15rem,100%),1fr)`), per mapel seperti sebelumnya. Kartu di
   `BarisPeserta.vue` selalu bersusun: nama dan username, lencana, "Jawaban
   18/25" dengan batang sewarna lencana (`BATANG`), catatan, lalu tombol di
   dasar kartu. Tabel berkolom mulai 832 piksel dan `KepalaDaftarPeserta.vue`
   sudah dihapus.
3. **Siswa susulan selebar kisi** (`col-span-full`) di bagian Ujian berurutan,
   dengan "Ujian 2 dari 3" dan `Komponen/UrutanUjian.vue`: langkah mendatar
   mulai wadah 40rem, menurun di bawahnya, tiap langkah "Selesai · 25/25",
   "Dikerjakan · 12/25" dengan batang, atau "Belum dimulai", lalu satu catatan
   kuning per ujian yang ada keluar halamannya. Mula mula hari itu cukup satu
   baris "Ujian 2 dari 3: Matematika ✓, Bahasa Indonesia" yang dipilih pemilik
   produk sebagai bentuk simpel, lalu diganti mengikuti contoh.

Hal yang gampang rusak:

1. **Butir `urutan` dari `KeadaanPeserta::daftar` membawa `mapel`, `selesai`,
   `ini`, `terjawab`, `jumlah_soal`, dan `keluar`,** dari baris saudara yang
   sudah dimuat, tanpa query baru. Jumlah soal satu closure `$jumlahSoal`,
   dipakai baris dan butir urutan.
2. **`satuPerSiswa` di `resources/js/hadir.js`** menyisakan satu kartu per
   siswa susulan per jadwal, yaitu baris yang gilirannya paling akhir. Tanpa
   itu siswa yang ujian pertamanya sudah dikumpulkan tampil dua kali. Dipakai
   papan pantau, Semua siswa hari ini, dan Cari peserta.
3. **Angka pil papan pantau dihitung di layar dari daftar sesudah
   `satuPerSiswa`,** bukan dari `ringkasan` server, supaya angkanya sama dengan
   kartu yang terlihat. `ringkasan` tetap dikirim alamat `pantau`, tetapi papan
   tidak membacanya lagi.
4. **Kepala kartu `flex-wrap` dan nama paling sedikit `min-w-36`,** jadi
   lencana turun ke bawah nama di kartu sempit. Tanpa itu nama terpotong per
   huruf di kartu 15rem. Ketahuan lewat browse.
5. Catatan Keluar halaman umum tidak ditulis di kartu susulan, karena sudah
   ditulis per ujian di urutannya.
6. **Urutan ujian mulai terlipat di semua ukuran layar,** permintaan pemilik
   produk di hari yang sama (HP dulu, lalu PC dan laptop juga): tombol
   "Urutan ujian · 2 dari 5" ber-`aria-expanded` lalu hanya langkah giliran
   sekarang dalam bentuk menurun. Diketuk, HP menampilkan semua langkah
   menurun dan layar lebar menampilkan langkah mendatar (`v-if="terbuka"`).
   Catatan kuning keluar halaman tetap di luar lipatan. Tidak diingat, kartu
   yang dipasang ulang terlipat lagi.
7. **Kartu siswa susulan tidak pernah satu tombol besar** (`seluruhnyaTombol`
   bernilai false kalau ada `urutan`), karena tombol pelipat tidak boleh di
   dalam tombol. Kakinya menggambar tombol Bantu sungguhan lewat
   `tindakanLangsung || (orang.urutan && adaLembar)`.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan ruang uji
sementara SMK Contoh (dua mapel, satu siswa susulan tiga ujian) yang sudah
dihapus lagi: kisi tiga sampai empat kolom di laptop, satu kolom di HP tanpa
geser ke samping, pil tergeser di HP, urutan mendatar dan menurun, dan Semua
siswa hari ini. Mode gelap dan tablet 768 belum dilihat. Tesnya di
`UjianBeruntunTest` dan `tests/js/hadir.test.js`.

## Perubahan 9 Desember 2026: judul kop di atas dan kolom Nilai Bulat

**Kop semua lembar cetak: judul lembar di baris paling atas, nama sekolah di
baris kedua,** permintaan pemilik produk. Berlaku di daftar hadir, absen
pengawas, hasil ujian, daftar nilai, akun guru, laporan gladi, dan rapor.
Kartu ujian sudah begitu sejak awal. Hanya dua baris `<p class="judul">` dan
`<p class="sekolah">` yang ditukar, ukuran hurufnya tidak, jadi tinggi kop dan
takaran A4 tidak berubah. Lembar cetak baru ikut urutan ini.

**Daftar nilai (`laporan-nilai.blade.php`) punya kolom Nilai Bulat** sesudah
Nilai, permintaan pemilik produk. Isinya `(int) round((float) nilai)`, jadi
setengah dibulatkan ke atas (76,5 jadi 77), strip untuk yang belum bernilai.
Kolom Nilai berdesimal tetap ada. Berlaku untuk cetak guru dan operator karena
satu view. Excel rekap, layar Rekap nilai, dan rata rata kelas tidak berubah.

Tesnya `test_kop_berjudul_di_atas_dan_nilai_dibulatkan` di `LaporanNilaiTest`.

**Kedua logo di semua lembar cetak dan Excel unduhan,** permintaan pemilik
produk di hari yang sama: logo kedua di kiri, logo sekolah di kanan, sama
dengan daftar hadir. Hal yang gampang rusak:

1. **Satu pembaca `TampilanSekolah::logoKop`,** alamat untuk lembar cetak dan
   jalur untuk Excel. Sekolah latihan memakai logo sekolah asli, jadi daftar
   nilai dan rapor simulasi sekarang ikut berlogo. Daftar nilai, rapor, akun
   guru, dan laporan gladi memakai pola kop `daftar-hadir.blade.php`.
   **Jangan menulis `@endif@endif` menempel,** Blade tidak membaca yang kedua.
2. **Kop Excel satu pintu `App\Support\KopExcel::pasang`:** baris digabung
   sampai kolom terakhir dan rata tengah, logo ditempel sebagai PNG karena
   Excel 2016 tidak mengenal WebP. Dipakai rekap nilai (kepala tabel di baris 10, lihat di bawah),
   hasil ujian (baris 1 sampai 3 tetap, keterangan leger sengaja tidak
   digabung), dan data siswa (tabel pindah ke `A5`). Template impor, Unduh Excel
   soal, dan Unduh data sekolah sengaja tanpa kop.
3. **Slicer data siswa menumpang `drawing1.xml` milik logo** di
   `DataSiswaExcel::pasangSlicer`, karena satu lembar hanya boleh punya satu
   drawing, dan nomor `cNvPr` slicer mulai 101 supaya tidak bertabrakan.
4. Rekap nilai Excel sekarang muat selebar kertas saat dicetak.

Diperiksa lewat Excel 2016 laptop: ketiga berkas terbuka tanpa perbaikan, data
siswa berisi dua logo dan tiga slicer, dan PDF-nya rapi. Daftar nilai 40 siswa
dengan dua logo tetap selembar. Tesnya di `KopExcelTest`, `LaporanNilaiTest`,
`RaporTest`, `StafTest`, `SimulasiTest`, dan `UnduhDataSiswaTest`.

**Kolom rekap nilai Excel mengikuti daftar nilai cetak, lebih lengkap,**
permintaan pemilik produk di hari yang sama. `RekapNilaiExcel` sekarang: kop
`DAFTAR NILAI PESERTA UJIAN` sama dengan cetak, keterangan Mata pelajaran, Kelas,
Guru, Jumlah soal di baris 5 sampai 8, lalu tabel berkepala di baris 10:
NO, NISN, NAMA, KELAS, NO ABSEN, BENAR, SALAH, NILAI, NILAI BULAT, WAKTU
(MENIT), STATUS, KETERANGAN, lalu Ringkasan per kelas. Hal yang gampang rusak:

1. **Urut kelas lalu nama dan NO mulai dari 1 lagi di tiap kelas,** sama dengan
   cetak. Dulu urut nilai tertinggi, yang terbaca seperti peringkat.
2. **Jumlah soal, Benar, Salah, dan Nilai Bulat dihitung sama dengan
   `LaporanNilai::data` dan `laporan-nilai.blade.php`.** Kalau satu diubah,
   ubah yang lain. Benar dan Salah hilang sesudah jawaban dibuang, jadi letak
   kolom sesudahnya bergeser. Kolom dicari lewat judul (`nomorKolom`).
3. **Siswa tanpa nilai bersel kosong, bukan strip,** supaya rumus rata-rata
   ringkasan (`AVERAGEIF` ke kolom NILAI) tetap benar.
4. KETERANGAN berisi `catatan()` ditambah "Dikumpulkan oleh ...". `catatan()`
   tetap dipakai `HasilUjian`, isinya tidak berubah.
5. Muat selebar kertas mendatar dan kepala tabel berulang tiap halaman.

Diperiksa lewat Excel 2016 laptop dengan paket 21 SMK Contoh dan nilai contoh:
selembar, nilai 72,50 jadi 73. Tesnya
`test_excel_mengikuti_kolom_cetak_dan_lebih_lengkap` di `LaporanNilaiTest`.

## Perubahan 9 Desember 2026: pergeseran tata letak di layar operator

Pemilik produk minta layar operator diperiksa supaya tidak ada isi yang
melompat sendiri. Diukur dengan skrip Playwright dari skill fix-layout-shift
di scratchpad, bukan /browse, atas izin pemilik produk karena /browse tidak
bisa memperlambat jaringan: 19 halaman operator di Slow 4G tanpa cache, lebar
390 dan 1440. **Saat memuat semuanya 0 pergeseran,** karena aplikasi
digambar sekaligus di browser sesudah JavaScript dan datanya tiba, dan huruf
Inter selesai diunduh sebelum halaman pertama tergambar. Huruf cadangan
berukuran sama sengaja belum dibuat karena tidak terukur ada pergeseran.
Tidak ada migrasi.

Yang dibetulkan:

1. **Tulisan tombol yang berganti lewat `Komponen/TulisanTetap.vue`.** Semua
   tulisan ditumpuk di satu sel dan yang lain `invisible`, jadi tombol selalu
   selebar tulisan terpanjang. Dulu Salin link jadi Tersalin menggeser tombol
   merah Ganti link 8 piksel tepat sesudah diketuk. Dipakai Salin dan
   Tersalin di Link pengawas bersama, rinci jadwal, Simulasi, Pemantauan
   ujian, dan kode cadangan superadmin, serta Simpan dan Menyimpan di impor
   guru dan mapel. Tombol baru yang tulisannya berganti wajib memakainya.
2. **Kartu Link pengawas bersama sama bentuknya sebelum dan sesudah link
   dibuat:** isian baca saja bertulisan samar Belum ada link dan tombol Buat
   link di baris tombol. Dulu kartunya tumbuh 62 piksel begitu link tiba dari
   server dan seluruh daftar Jadwal ujian di bawahnya turun.

Diputuskan dibiarkan: pesan merah di bawah isian yang mendorong tombol Simpan
turun sesudah kiriman ditolak. Menyisakan satu baris kosong di tiap isian
ditawarkan dan tidak dipilih, supaya formulir tetap rapat. Membuka formulir
dan kelompok menu juga menggeser isi, dan itu memang diminta operator.

## Perubahan 9 Desember 2026: gerak kecil di layar operator

Hasil skill find-animation-opportunities, ketiganya dikerjakan atas permintaan
pemilik produk. Lima tempat yang semula saya tolak ikut dikerjakan di hari yang
sama atas permintaan pemilik produk dengan syarat tetap ringan, lihat butir 4
sampai 8. Tidak ada perubahan server.

1. **Kartu popup dan lembar muncul bergerak,** kelas `popup` dan
   `popup-lembar` di `KartuPopup.vue` dengan aturan `dialog.popup[open]` dan
   `@starting-style` di `app.css`. Kartu tengah dari `opacity 0` dan `scale
   0.96`, 200 ms `ease-muncul`. Lembar di bawah 640 piksel naik dari
   `translate: 0 100%`, 300 ms `ease-laci`. Hanya saat terbuka: menutup
   tetap seketika karena komponennya dilepas `v-if`. Chrome lama tanpa
   `@starting-style` tampil tanpa gerak. Kalau aturannya diubah, cari
   `starting-style` di CSS hasil bangun, karena Lightning CSS pernah
   membuang aturan seperti ini diam diam.
2. **`.pilihan-tindakan` turun satu piksel saat ditekan,** sama dengan
   `.tombol`, karena di layar sentuh ubin itu dulu tanpa tanda apa pun.
3. **Pil kelas dan ruang yang baru terisi di Pembagian ruang muncul pelan,**
   lewat `TransitionGroup` di `DaftarRuang.vue`, 200 ms `ease-muncul`, hanya
   masuk. Daftarnya ber-`key` jam yang aktif, jadi membuka halaman atau ganti
   tab jam tidak menganimasikan semua pil. Tanpa animasi keluar supaya ruang
   lama langsung rapat.

Token baru `--ease-muncul: cubic-bezier(0.23, 1, 0.32, 1)` di `@theme`.
Diperiksa lewat Chrome di 390 dan 1366 piksel: lembar 40 ms sesudah dibuka
masih di tengah jalan, kartu tengah 40 ms sesudah dibuka masih `opacity`
0,75, ubin bergeser 1 piksel saat ditekan, dan ruang yang baru terisi memakai
kelas gerak masuk.

Lima tambahan yang ringan. Tidak ada yang menggerakkan tinggi atau tata letak,
semuanya `opacity`, `outline`, atau `clip-path`:

4. **Kelompok menu bilah samping memudar masuk** 150 ms `ease-muncul` lewat
   `<Transition>` di `Utama.vue`, hanya saat dibuka. Tanpa `appear`, jadi tiap
   pindah halaman yang memasang ulang `Utama.vue` tidak ikut memudar.
5. **Isi kartu hari Jadwal ujian dan sel tabel yang berisi lebih dari satu
   (`SelJadwal.vue`) memudar masuk** dengan cara yang sama. Tingginya tetap
   langsung, karena menggerakkan tinggi tabel besar tersendat di HP 2 GB.
6. **Kartu siswa yang baru terkunci berkedip dua kali** lewat kelas
   `kedip-kunci` (garis luar merah yang meregang dan pudar, 700 ms). Dipasang
   `BarisPeserta.vue` lewat `watch` hanya saat `terkunci` berubah dari false ke
   true, lalu dilepas sesudah 1,4 detik, karena kartu yang dipindah urutannya
   oleh Vue memulai ulang animasi CSS. Belum dilihat dengan ujian sungguhan.
7. **Salin dan Tersalin di `TulisanTetap.vue` memudar silang** 150 ms. Tetap
   `invisible`, bukan hanya `opacity`, supaya pembaca layar tidak membaca
   keduanya.
8. **Tekan tahan 1,5 detik untuk Batalkan ujian dan Hapus semua impor,** lewat
   `tanya(..., { tahan: true })` dan `Komponen/TombolTahan.vue`. Isi merah
   muda mengisi dari kiri lewat `clip-path`, kembali 200 ms kalau dilepas.
   Jawabannya dari `setTimeout`, bukan `transitionend`, supaya tetap jalan di
   browser yang tidak menggerakkannya. Bisa lewat mouse, jari, Spasi, dan
   Enter, dan kartunya menulis "Tekan dan tahan tombol ... sampai penuh."
   Tindakan berat lain tetap ketuk biasa. Tambahkan `tahan: true` hanya kalau
   akibatnya sebesar dua ini.

Diperiksa lewat Chrome di 390 dan 1366 piksel: kelompok menu dan kartu hari
40 ms sesudah dibuka masih `opacity` 0,8 dan 0,63, Salin 50 ms sesudah ditekan
0,4 lawan 0,6 dengan lebar tombol tetap, tombol tahan setengah terisi di 700
ms dan kosong lagi sesudah dilepas tanpa mengirim apa pun, lalu mengirim
sesudah ditahan penuh lewat mouse maupun Spasi (kirimannya dicegat, dan kedua
mapel SMK Contoh dipakai paket sehingga tidak ada yang terhapus).

## Perubahan 9 Desember 2026: gerak kecil di layar guru

Hasil find-animation-opportunities untuk layar guru, ketiganya dikerjakan atas
permintaan pemilik produk. Yang sengaja tidak digerakkan: pindah jawaban di
Koreksi esai (tombol angka, ratusan kali), nav bawah guru, tab kelas dan papan
Analisis soal di Rekap nilai, soal baru yang masuk daftar, dan ganti paket di
kartu beranda. Tidak ada perubahan server.

1. **Baris daftar soal meluncur ke tempat barunya** sesudah naik, turun,
   seret, dan Keluarkan, 200 ms `ease-muncul`, lewat `<TransitionGroup
   tag="ol" move-class>` di `DaftarSoal.vue`, tanpa gerak masuk dan keluar.
   Hal yang gampang rusak:
   - **`cariTujuan` membaca letak lewat `offsetTop`, bukan
     `getBoundingClientRect`,** dan `ol`-nya `relative` supaya `offsetParent`
     tepat. Letak yang terbaca di tengah luncuran membuat baris bertukar bolak
     balik selama diseret. Diukur: seretan satu baris hanya satu pergantian.
   - `isiDaftar` sekarang instans komponen, jadi elemennya lewat `.$el`.
   - Luncurannya mulus karena `ubahSusunan` di `PerakitanPaket.vue` mengganti
     `susunan` saat itu juga. Kalau kelak menunggu server, baris akan
     melompat balik lalu meluncur lagi.
2. **Layar Semua jawaban sudah dinilai di Koreksi esai,** bulatan centang
   membesar dari 0,8 dan memudar masuk 300 ms, ikonnya menyusul 100 ms
   kemudian. Lewat prop `rayakan` di `Kosong.vue` (`<Transition appear
   :css="rayakan">`), hanya dari layar itu. Keadaan kosong lain tetap diam.
   Reduced motion: opacity saja.
3. **Isi kartu paket asal di Ambil dari bank memudar masuk** 150 ms, opacity
   saja, lewat `pudarkan` di peristiwa `toggle` dan `element.animate`.
   **Bukan animasi CSS:** Chrome tidak menghitung ulang gaya isi `<details>`
   yang tertutup, jadi `details[open] > ...` hanya bergerak saat dibuka
   pertama kali. Itu sudah dicoba dan gagal di hari yang sama. Kartu pertama
   ikut memudar sekali saat halaman dibuka.

Diperiksa lewat Chrome di porta 8020 sebagai Budi: paket 20 di 1366 (50 ms
sesudah Turunkan, baris masih bergeser 8,6 piksel), layar selesai paket 21 di
390 (60 ms sesudah muncul bulatan 0,73 dan ikon masih 0, 300 ms selesai),
dan `<details>` buatan dengan penangan yang sama (0,36 di 40 ms, juga saat
dibuka ulang), karena bank Budi kosong. Skor 0 ke sepuluh esai paket 21 dan
urutan soal paket 20 sudah dikembalikan seperti semula.

## Perubahan 9 Desember 2026: daftar nilai semua mapel per jenjang

Pemilik produk minta daftar nilai semua mapel satu jenjang di Hasil ujian
operator bisa dicetak dan diunduh sekaligus, dan tombol untuk wali kelas
dibedakan dari tombol per mapel. Dipilih: **Cetak semua mapel jadi satu PDF**
lewat jendela cetak browser, **Unduh zip berisi satu PDF per mapel** dibuat
server (Excel per mapel ditawarkan dan tidak dipilih, dengan sadar bahwa
server butuh pustaka PDF baru), **mapel yang belum lengkap ikut**, dan **dua
kelompok tombol berjudul**. Tidak ada migrasi.

Kartu jenjang sekarang berisi dua kotak: **Untuk wali kelas** (Cetak hasil per
kelas, dulu Cetak, dan Unduh rekap) dan **Per mata pelajaran** (Cetak semua
mapel ke `GET /operator/hasil/cetak-mapel`, Unduh zip ke
`GET /operator/hasil/unduh-mapel`, keduanya `?jenis=&jenjang=`). Hal yang
gampang rusak:

1. **`laporan-nilai.blade.php` menerima `judul`, `ringkas`, dan `laporan`,**
   larik isi `LaporanNilai::data`, lewat satu pintu `LaporanNilai::halaman`.
   Cetak guru dan Cetak per baris mapel operator memanggilnya dengan satu
   paket. Tiap putaran membuka isinya lewat `extract`, jadi lembarnya tidak
   berubah. Semua `.lembar` tetap bersaudara langsung di `body`.
2. **Halaman itu juga dibuat PDF oleh dompdf** (`dompdf/dompdf` 3.1, PHP
   murni, tanpa proses tambahan) lewat `LaporanNilai::pdf`. Karena itu **kop
   dan blok keterangan berupa tabel, bukan flex,** yang tidak dikenal dompdf,
   dan pindah halaman ditulis juga sebagai `page-break-before`. Pemilih CSS
   pakai kelas, bukan `> tbody >`. Kalau halaman itu diubah, lihat PDF dompdf
   juga, bukan hanya cetak browser.
3. **dompdf hanya boleh memuat data URI** (`allowedProtocols` `data://`,
   `isRemoteEnabled` false). Logo dikirim `logoPdf` sebagai PNG persegi yang
   dibaca GD dari cakram public, karena dompdf tidak mengenal `object-fit` dan
   alamat `/storage`. Huruf `helvetica`, pengganti Arial. Tembolok huruf di
   `storage/app/dompdf`.
4. **Pemilihan paket satu pintu `paketJenjang`,** dipakai kedua alamat: syarat
   dan urutannya sama dengan `HasilUjian::untuk` (terkunci atau selesai, jenis,
   `tingkat`), yang tersegel dibuang lewat `SegelPaket::tersegelBanyak`, urut
   nama mapel. Jenjang di luar 7 sampai 13 dianggap tidak ada, dan jenjang
   tanpa mapel yang sudah diujikan dialihkan dengan `pesan`.
5. **Catatan belum lengkap per mapel** dari `HasilUjianController::laporan`,
   juga dipakai `cetakPaket`, hanya di bilah atas cetak browser. PDF dompdf
   memakai media print, jadi bilah itu tidak ikut.
6. **Nama berkas di zip** `Daftar nilai {nama paket}.pdf`, tanda yang ditolak
   Windows dibuang dan nama kembar diberi nomor per jalur lengkap. Zipnya dari
   berkas sementara dengan `deleteFileAfterSend`. **Berkas dipilah ke folder
   Umum, tiap jurusan, dan Agama** menurut mapelnya, permintaan pemilik produk
   di sore yang sama (folder menurut jurusan kelas, Matematika dipecah per
   jurusan, ditawarkan dan tidak dipilih). Aturannya sama dengan tombol
   kategori di Daftar mata pelajaran: `agama` terisi berarti Agama, `jurusan`
   terisi berarti nama jurusannya, selain itu Umum. Folder hanya dipakai kalau
   kategorinya lebih dari satu, jadi sekolah tanpa jurusan dan agama tetap
   mendapat zip rata. Tesnya `test_unduh_zip_dipilah_ke_folder_kategori_mapel`.
7. **Lamanya diukur:** sekitar 0,19 detik per lembar kelas di laptop, jadi satu
   jenjang 19 mapel × 7 rombel sekitar 25 detik ditambah membaca nilai, memori
   puncak 72 MB. **`fastcgi_read_timeout 180s` di `deploy/nginx.conf`**,
   keputusan pemilik produk, karena bawaan nginx memutus di 60 detik. Server
   lama disetel sekali lewat PANDUAN.md. Mapel atau rombel yang jauh lebih
   banyak wajib diukur ulang.
8. **Unduh zip lewat `fetch` di `HasilUjian.vue`,** supaya tombolnya menulis
   Menyiapkan zip dan tidak bisa ditekan dua kali. Balasan yang bukan zip
   (jenjang tanpa ujian, sesi habis) membuka alamatnya biasa supaya pesan atau
   layar masuk tampil.
9. Tab Lainnya tidak punya kedua kelompok tombol. Di HP tombol tiap kelompok
   selebar kotaknya (`grid`), di laptop berjajar.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 sebagai operator
SMK Contoh, dan PDF dompdf dilihat gambarnya: kop dengan dua logo, 40 siswa
selembar bersama tanda tangan, satu kelas satu halaman. Data dev hanya satu
mapel UAS, jadi urutan banyak mapel dijaga tes. Tesnya
`test_cetak_semua_mapel_satu_jenjang`, `test_unduh_zip_satu_pdf_per_mapel`, dan
`test_cetak_semua_mapel_jenjang_tanpa_ujian_dialihkan` di `HasilUjianTest`.

## Perubahan 9 Desember 2026: alamat masuk wajib saat menambah sekolah

Sekolah klien pertama dibuat tanpa kode alamat masuk, karena formulir Tambah
sekolah superadmin tidak menanyakannya. Isiannya hanya ada di tab Keterangan
sesudah sekolah dibuat. Akibatnya alamatnya jatuh ke `/masuk`, yang begitu
sekolah aktif lebih dari satu menampilkan pilihan sekolah dengan sekolah
pertama menurut abjad terpilih otomatis, jadi siswa sekolah lain ditolak
"Username atau kata sandi belum cocok" kalau tidak memperhatikannya. Pemilik
produk memilih **Alamat masuk wajib di formulir Tambah sekolah**
(`Superadmin/Sekolah.vue`, di bawah Nama sekolah). Sekolah yang sudah ada diisi
lewat tab Keterangan. PRD bagian 3 sudah diperbarui. Tidak ada migrasi.

Hal yang gampang rusak:

1. **Aturan kode satu sumber `UbahSekolahRequest::aturanKode` dan
   `pesanKode`,** dipakai juga `SekolahBaruRequest`. Keduanya mengubah kode ke
   huruf kecil di `prepareForValidation`.
2. **Formulir Keterangan tetap boleh kosong,** supaya sekolah lama tanpa kode
   tetap bisa disimpan. Jangan diwajibkan tanpa bertanya.
3. Mengganti kode sesudah kartu ujian dicetak membuat alamat dan QR lama 404.
   `/masuk` tetap berlaku untuk semua sekolah.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020 dengan
`SUPERADMIN_DUA_LANGKAH=false` hanya untuk proses server itu. Tesnya
`test_sekolah_baru_wajib_diberi_alamat_masuk_sendiri` di `BanyakSekolahTest`.

## Perubahan 10 Desember 2026: menu Cadangan data

VPS Domainesia berakhir bulan ini, dan menyelamatkan data sehari sebelumnya
butuh SSH dan kata sandi server (salinan itu ada di
`Documents\Cadangan Ujian 2026-12-10` laptop pemilik produk). Pemilik produk
minta satu menu untuk mencadangkan dan memulihkan. Dipilih: Pulihkan boleh
menimpa sekolah yang sudah berisi (hanya sekolah kosong tidak dipilih), dan
berkas dikunci kata sandi yang diketik operator (kunci server yang butuh
menyalin `.env` tidak dipilih). PRD bagian 7.15. Tidak ada migrasi.

Menu **Cadangan data** di kelompok Pengaturan (`Pages/Operator/Cadangan.vue`,
`Operator\CadanganController`, isinya satu pintu `App\Support\CadanganSekolah`).
Satu zip AES-256 lewat `ZipArchive::EM_AES_256`, bisa juga dibuka 7-Zip:
`manifest.json`, `tanda-tangan.txt` (HMAC `APP_KEY` atas manifest mentah),
`data/<tabel>.ndjson`, dan `berkas/public|private/...`. Hal yang gampang rusak:

1. **Daftar tabel satu konstanta `CadanganSekolah::TABEL`, urut kunci asing.**
   Tiap tabel disaring lewat `sekolah_id` atau kolom yang menunjuk tabel di
   atasnya. **Tabel baru milik sekolah wajib ditambahkan di sana**, kalau tidak
   isinya tidak ikut tercadang. Kunci asingnya dibaca dari `pg_constraint` saat
   memulihkan, jadi kolom berkunci asing baru ikut dipetakan sendiri.
2. **Memulihkan memberi nomor baru ke semua baris** lewat `nextval` per 1000
   baris, lalu memetakan kunci asing. Kolom bernomor di dalam isian dipetakan
   di `rapikan`: `soal_terpilih`, `jawaban.pilihan_ids`, `jawaban_beku`,
   `log_audit.obyek_id`. Kolom isian baru yang menyimpan nomor baris wajib
   ditambahkan di sana. Kolom wajib yang rujukannya tidak terpetakan membuat
   barisnya dilewati.
3. **Menimpa sekolah berisi hanya dengan berkas yang tanda tangannya cocok dan
   `sekolah_id`-nya sama** (`sah` di `ringkasan.json`). Itu yang menahan nilai
   yang diedit di dalam berkas dipulihkan tanpa jejak audit, karena siapa pun
   yang tahu kata sandi bisa mengubah isinya. Berkas lain hanya ke sekolah
   kosong (`kosong`: tanpa tahun ajaran, mapel, dan akun selain operator).
4. **Saat menimpa:** ditolak selama ada ruang `berjalan`, keadaan sekarang
   dicadangkan dulu ke `cadangan/sebelum-pulih-{id}.zip` di cakram `local`
   dengan kata sandi yang sama, lalu satu transaksi: `kosongkan` (urutan
   `HapusSekolah`, tanpa baris sekolah, akun operator yang memulihkan,
   `log_audit`, dan langganan) dan `sisipkan`. `log_audit` berkas hanya dipakai
   kalau sekolah tujuan kosong.
5. **Akun operator berkas yang username-nya sama dengan yang memulihkan
   dipetakan ke dirinya** dan kata sandinya tidak ditimpa, supaya tidak
   terlempar keluar. Superadmin di berkas dibuang. `remember_token` dan kolom
   dua langkah tidak dipulihkan. `kata_sandi_kartu` dibuka saat dicadangkan
   dan dikunci ulang dengan `APP_KEY` server tujuan.
6. **Ruang berjalan di berkas jadi `ditutup`,** dan `kunci_pengawas` serta
   `perangkat_pengawas` dikosongkan, karena kunci link unik antarruang dan
   link dibuat ulang.
7. **Berkas gambar hanya ditulis kalau cocok `CadanganSekolah::POLA`,** tidak
   pernah jalur sembarang dari zip. Logo, logo kedua, dan tanda tangan di
   `tampilan` yang tidak cocok dibuang, supaya `/tanda-tangan-kepala` tidak
   bisa diarahkan ke berkas privat lain.
8. **Semua jalur lewat `Storage::disk('local')->path()`, bukan `storage_path()`.**
   Versi pertama memakai `storage_path` dan tesnya menulis ke penyimpanan
   sungguhan walaupun `Storage::fake`.
9. **Langkah periksa menyimpan zip apa adanya, masih terkunci,** di
   `cadangan/periksa-{id}/`, dan kata sandinya di sesi lewat
   `Crypt::encryptString` sampai Pulihkan atau Batal. Isinya tidak pernah
   diurai tanpa kunci di disk.
10. **Unduh di luar middleware `langganan`** seperti membayar, karena sekolah
    yang masanya habis paling butuh datanya. Periksa dan Pulihkan di dalamnya.
    Operator latihan 404 lewat `SimulasiController::induk`, dan butir menunya
    dibuang.
11. **Unduh lewat `fetch`** dengan `tokenCsrf` yang sekarang diekspor
    `ujian/kirim.js`, pola Unduh zip di Hasil ujian.
12. Diukur dengan data laptop SMK Contoh: cadangan 19 KB dalam 0,3 detik, dan
    pulang pergi ke sekolah uji kosong sama persis jumlah barisnya tanpa
    jawaban yang menunjuk pilihan soal lain. Batas satu kiriman 20 MB
    (`ponytail:` di kelas itu).

Belum dicoba: membuka berkasnya dengan 7-Zip (tidak terpasang di laptop),
dan memulihkan di server sungguhan. Tesnya di
`tests/Feature/Operator/CadanganTest.php`.

## Perubahan 13 Desember 2026: layar masuk baru

Pemilik produk mengirim gambar contoh layar masuk (laptop, HP, tablet) beserta
berkas Blade, dan minta seluruh tampilan masuk dibuat seperti itu. Dipilih dari
pertanyaan: **huruf tetap Inter** (Plus Jakarta Sans dari Google Fonts tidak
dipilih), **Ingat saya, Lupa kata sandi, dan Hubungi admin dibuang**, **warna,
logo, dan nama ikut tiap sekolah**, dan **semua layar ber-`Tamu.vue` ikut**:
masuk, kode dari HP superadmin, link pengawas per ruang, link pengawas bersama,
dan halaman perawatan. Server tidak berubah, tidak ada migrasi.

Bentuknya di `Layouts/Tamu.vue`. Di HP dan tablet pita `merek-900` bersudut
bawah dengan logo, nama sekolah, dan nama aplikasi rata kiri, lalu panel putih
yang menumpang pita, lalu hak cipta di dasar layar. Mulai 1024 piksel dua kolom:
panel `merek-900` di kiri berisi identitas, chip Portal Ujian Online, judul
besar Sistem Ujian Berbasis Komputer, dan hak cipta, lalu isi di kanan tanpa
kartu. Slot `judul` sekarang di dalam panel, ditulis dengan kelas `judul-tamu`
dan keterangan `text-slate-500`. Tombol Masuk tetap rata tanpa bayangan, dan
placeholder "Masukkan username" dan "Masukkan kata sandi", tanpa contoh.

Hal yang gampang rusak:

1. **Warna tembus ditulis tetap di `app.css`** (`.tamu-lingkaran`, `.tamu-ubin`,
   `.tamu-chip`), bukan kelas seperti `bg-white/10`.
2. **`.tamu-halaman` memasang `100dvh` lewat `@supports`.** Kalau `100vh` dan
   `100dvh` ditulis berurutan, Lightning CSS membuang yang pertama dan browser
   lama kehilangan tinggi penuh. Ketahuan dari CSS hasil bangun.
3. **`.rapi .panel-tamu .kartu` meratakan kartu di dalam panel,** jadi halaman
   ber-`Tamu` tetap boleh memakai `.kartu` tanpa jadi kartu di dalam kartu.
4. **Isi kanan laptop dipusatkan lewat `lg:my-auto`, bukan `justify-center`,**
   supaya lembar jaga pengawas yang lebih tinggi dari layar tidak terpotong di
   atas dan tetap bisa digulir.
5. **Pembungkus lingkaran hiasan wajib `absolute inset-0`.** Tanpa itu ia ikut
   dihitung anak flex panel kiri dan identitas sekolah jatuh ke tengah.
6. Tiruan di `AturTampilanSekolah.vue` ikut bentuk HP yang baru.
7. `pita-bulatan` tetap dipakai pita siswa di `Utama.vue`.
8. **Latar kanan laptop berhias** sejak 14 Desember 2026, karena pemilik
   produk menilainya terlalu sepi: bulatan `merek-50`, cincin `merek-100`,
   dan dua petak titik (`.tamu-bulat`, `.tamu-cincin`, `.tamu-titik`) di
   pojok kanan atas, kanan bawah, dan kiri bawah. Pembungkusnya
   `overflow-hidden` sendiri dan panel isinya `relative`, supaya hiasan
   tidak membuat isi bisa digulir dan tidak menutupi formulir. Hanya mulai
   1024 piksel.

Diperiksa lewat browse di 320, 390, 834, 1366, dan 1440 piksel di porta 8020:
`/contoh`, `/masuk` dengan pilihan sekolah, salah ketik, link pengawas per
ruang, dan tiruan di Pengaturan, tanpa geser ke samping. Halaman perawatan,
kode dari HP, dan lembar jaga hanya lewat kelas yang sama.

## Perubahan 13 Desember 2026: Benar dan Salah per tipe soal

Pemilik produk minta kolom Benar dan Salah untuk tiap tipe soal yang aktif,
supaya lebih jelas dan transparan. Dipilih: **layar Rekap nilai guru, cetak
daftar nilai, dan Excel rekap nilai**, **kolom total tetap ada**, **esai ditulis
jumlah skornya** (benar kalau skor penuh tidak dipilih), dan **cetak tetap A4
tegak dengan kolom dirapatkan** (mendatar tidak dipilih). PRD 7.8 sudah
diperbarui. Tidak ada migrasi.

Hal yang gampang rusak:

1. **Kolom per tipe hanya kalau paket lebih dari satu tipe,** keputusan saya
   yang disebut ke pemilik produk, karena paket satu tipe akan menulis angka
   yang sama dua kali. Satu pintu `AnalisisButir::kolomJenis`, dari
   `PengundiSoal::komposisi` (sumber yang sama dengan undian dan poin). Tiap
   butir `jenis`, `nama` pendek, lalu `soal` (soal tipe itu yang diterima tiap
   siswa) atau untuk esai `maks` (jumlah bobot esai). Dipakai
   `HasilController::rekap` (prop `kolomJenis`), `LaporanNilai::data`, dan
   `RekapNilaiExcel::buat`, jadi cetak operator dan PDF zip ikut.
2. **Angka tiap siswa kunci `per_jenis` di `AnalisisButir::rekap`,** dihitung
   di loop jawaban yang sama dengan `jumlah_benar`, tanpa query baru selain
   soal paket yang kini membawa `jenis`. Benar berarti skor penuh, esai jumlah
   skornya. Excel membacanya dengan `?? 0`, karena `UnduhDataTest` menulis
   baris rekap buatan tangan.
3. **Salah per tipe = `soal` dikurangi benar,** paling kecil 0, strip kalau
   nilainya belum ada, sama dengan Salah total. Peserta lama tanpa
   `soal_terpilih` di paket berpengacak bisa terhitung kurang, sama dengan
   kolom total.
4. **Layar: batas tabel lawan kartu menurut jumlah tipe** lewat `BATAS_TABEL`
   di `Guru/RekapNilai.vue`, diukur hari itu: tanpa kolom per tipe 697 piksel,
   tiap tipe Benar dan Salah 126, esai 80. Dua tipe mulai wadah 60rem (laptop
   1366 dengan bilah terbuka berwadah 998, jadi tetap tabel), tiga 68rem,
   empat 74rem. Kelasnya ditulis utuh supaya Tailwind menemukannya. Halaman
   melebar ke `max-w-7xl` selama ada kolom per tipe. Kartu HP mendapat satu
   baris "PG 5 benar 14 salah · Esai 0/10".
5. **Cetak lewat kelas `per-tipe` di `laporan-nilai.blade.php`:** judul dua
   baris dengan `rowspan` dan `colspan` (tabel, aman untuk dompdf), kolom angka
   9 mm, judul kolom 10 piksel, isi tetap 12 piksel. Paket satu tipe tidak
   berubah satu huruf, jadi tes lama tetap. **Ditakar lewat PDF Chrome tanpa
   layar** dengan Blade dirender langsung: dua tipe 40 siswa selembar. Empat
   tipe Nama tinggal 37 mm, dan dengan 40 persen nama lebih dari 25 huruf yang
   terlipat, 32 siswa selembar dan 36 tumpah ke lembar kedua. Diterima, karena
   paket empat tipe jarang. Mengecilkan isi tabel atau mendatar perlu ditanya.
6. Excel menambah `PG BENAR`, `PG SALAH`, ..., `ESAI (SKOR DARI 30)`.
   `nomorKolom` mencari lewat judul, jadi NILAI dan ringkasan tidak bergeser.
7. **Semua soal paling kanan sebelum Nilai dan lebih tebal,** permintaan
   pemilik produk di hari yang sama, di cetak (kelas `total`, judul 800 dan
   isi 700), layar (sesudah kolom per tipe, sebelum Waktu, `font-bold`), dan
   Excel (`SEMUA SOAL BENAR` dan `SEMUA SOAL SALAH` bercetak tebal). Hanya
   selama ada kolom per tipe. Paket satu tipe tetap Benar dan Salah biasa di
   tempat lamanya.

Diperiksa lewat browse di porta 8020 sebagai Budi SMK Contoh paket 21 (19 PG dan
1 esai): tabel di 1366 dengan bilah terbuka dan 1920 tanpa luap, kartu di 360
tanpa geser ke samping, dengan nilai yang diisi sementara lalu dikosongkan
lagi. Excel paket itu dibuka di Excel 2016 lewat COM tanpa pesan perbaikan.
Tesnya di `AnalisisButirTest` dan `LaporanNilaiTest`.

## Perubahan 13 Desember 2026: penilaian PG kompleks terbaca guru

Pemilik produk minta guru tahu mekanisme penilaian PG kompleks dengan jelas
tetapi tidak ribet, saat menulis soal dan saat melihat hasil. Rumusnya tidak
berubah (`PenilaiOtomatis::skorProporsional`). Dipilih: **tombol kecil Cara
menilai** (contoh yang selalu tampil tidak dipilih), dan **kolom Benar,
Sebagian, Salah** untuk PG kompleks di rekap (jumlah poin dan dibiarkan tidak
dipilih). PRD 7.7 sudah diperbarui. Tidak ada migrasi.

Hal yang gampang rusak:

1. **Contoh Cara menilai dari `contohPgk` di `resources/js/soal/pgk.js`,**
   rumusnya kembar dengan `skorProporsional`, diuji `tests/js/pgk.test.js`
   dengan contoh buah merah. Kalau satu diubah, ubah yang lain. Paling banyak
   empat baris (semua kunci, satu kunci, semua kunci ditambah satu salah,
   semua pilihan), hanya yang masuk akal, ditulis pecahan sederhana.
2. **Di `TulisSoal.vue` lewat `<details>` `v-if="ganda"`** di bawah judul
   Ketuk huruf, mulai tertutup tiap halaman dibuka. Hurufnya dihitung dari
   pilihan yang terisi saja lewat `contohNilai`, karena pilihan kosong dibuang
   saat disimpan.
3. **Lembar jawaban `rincianPgk`** dihitung di layar dari `pilihan[].benar`,
   `dipilih`, `skor`, dan `bobot` yang sudah dikirim, tanpa perubahan server.
4. **`AnalisisButir::rekap` membawa `sebagian`** (PG kompleks berskor di atas
   0 dan di bawah bobot) dan `kolomJenis` untuk `pgk` membawa `sebagian: true`.
   Salah PG kompleks = soal − benar − sebagian. Selama ada kolom PG kompleks,
   Semua soal juga Benar, Sebagian, Salah, supaya angkanya bisa dijumlah. Paket
   yang hanya PG kompleks tidak punya kolom per tipe, jadi Salah totalnya
   tetap menghitung yang sebagian, sama dengan sebelumnya.
5. **`satuButir` membawa `jumlah_sebagian`** untuk PG kompleks, dan analisis
   soal menulis "Benar penuh 8 dari 10 siswa · sebagian 5". Kesukaran dan
   daya beda tetap dari skor penuh.
6. **`BATAS_TABEL` di `RekapNilai.vue` sekarang daftar batas piksel,** dipilih
   dari taksiran lebar tabel (697 ditambah 126 per tipe, 80 esai, sekitar 70
   per kolom Sebagian). Angka 70 ditaksir, belum diukur di browse, karena data
   dev belum punya paket PG kompleks yang sudah diujikan.
7. Cetak: kolom Sebagian 11 mm (`.per-tipe .sebagian`). Takaran 40 siswa
   dengan PG kompleks belum diulang.

Diperiksa lewat browse di porta 8020 sebagai Budi paket 20: Cara menilai dengan
kunci A, C, E di 1366 dan 360 tanpa menyimpan soal. Lembar jawaban dan rekap
berkolom Sebagian hanya lewat tes `AnalisisButirTest` dan `LaporanNilaiTest`.

## Perubahan 14 Desember 2026: tampilan operator mengikuti rancangan Opsi A

Pemilik produk mengirim `Redesign Beranda Operator.html` beserta gambar Opsi A
(Dasbor ringkas) dan minta tampilan operator dibuat mirip. Dipilih dari
pertanyaan: **bilah menu ikut gambar untuk semua staf** (putih tanpa lipatan,
hanya beranda, dan bilah tetap biru muda tidak dipilih), **judul kelompok menu
dan judul kolom tabel beranda kapital** (huruf biasa tidak dipilih), dan
**empat kartu angka yang masing masing bisa diketuk** (hanya dibaca dan tidak
usah tidak dipilih). Ini membatalkan bilah biru muda dan butir induk yang bisa
dilipat 6 Desember, donat status 19 November, dan susunan beranda 19 November.
Huruf tetap Inter. Tidak ada migrasi.

**Bilah menu** (`Layouts/Utama.vue`), untuk operator, guru di laptop, dan
superadmin. Hal yang gampang rusak:

1. **Kepala:** pengganjal tombol tiga garis, ubin 38 piksel berisi logo atau
   `singkatan` sekolah (dikembalikan ke `resources/js/merek.js`), nama sekolah,
   dan `Panel {peran}`. Semuanya `teks-bilah`.
2. **Kelompok selalu terbuka.** Judulnya 11 piksel kapital setinggi `h-7`,
   dan di deret ikon diganti garis tipis setinggi yang sama, supaya butir tidak
   bergerak naik turun. `bacaKelompokBuka`, `alihKelompok`, `data-induk-aktif`,
   dan tombol induk sudah dibuang. Ikon kelompok di prop `tautan` tidak dipakai
   layar lagi.
3. **Pil `bg-merek-50` selebar daftar, butir aktif `text-merek-700` tebal.**
   Pil tidak lagi menjorok, jadi `taruhPil` hanya menyimpan atas dan tinggi.
4. **Menu operator lebih tinggi dari 720 piksel dan boleh digulir,** keputusan
   pemilik produk. Saat dipasang, butir aktif yang di bawah digeser masuk
   pandangan lewat `scrollTop` nav (`tampakkan`), bukan `scrollIntoView`.
5. **Kaki:** `BulatanNama`, nama, sebutan, dan tombol ikon keluar merah. Untuk
   guru kartunya tautan ke `/guru/akun`, pengganti butir Akun saya. Di deret
   ikon hanya tombol keluar.
6. **Pemantauan ujian di kelompok Manajemen ujian** di `HandleInertiaRequests`,
   jadi indeks kelompok operator bergeser satu (`BerandaTest`, `SimulasiTest`).
7. **Slot baru `atas` di bilah atas** untuk chip di atas judul, menggantikan
   `atasJudul` selama ada isinya.

**Beranda operator** (`Pages/Operator/Beranda.vue`, `max-w-7xl`). Dari atas:
chip ujian dan tenggat di slot `atas`, pita langganan, kartu Alur kerja ujian,
Perlu tindakan (hanya kalau ada isinya), empat kartu angka, kartu Kemajuan soal
dan Penghematan kertas (`Komponen/RingkasanBeranda.vue`), lalu tabel Paket soal.
Hal yang gampang rusak:

1. **Alur kerja mendatar mulai wadah `@3xl`,** menurun di bawahnya, dan tiap
   langkah satu tautan ke `alamat`-nya. Kalimat langkah di
   `BerandaOperator::alur` dipendekkan seperti gambar.
2. **Kartu angka dihitung di layar dari prop yang ada,** tanpa query baru:
   Soal terkumpul ke Pengumpulan soal, Paket disetujui ke Paket soal, Peserta
   ujian ke Jadwal ujian, Kertas ke Pengumpulan soal.
3. **Batang bertumpuk status menggantikan donat.** Potongan, legenda, dan
   batang jenjang tetap menyaring tabel tanpa menggulir, dan baris pilihan
   beserta Lihat dan Lepas tetap. Keterangan melayang dan `potonganDonat`,
   `busur` sudah dibuang. Potongan cukup `title` dan `aria-label`.
4. **Tabel Paket soal ditulis di halaman ini,** bukan `TabelPaket.vue` yang
   dipakai Paket soal. Saringan grafik dulu (`saringPaket`), lalu pil Semua,
   Terlambat, dan jenjang beserta cari mapel atau guru (`saringTabelBeranda`),
   lalu 10 per halaman (`nomorHalaman`), keduanya di `beranda.js` dan diuji
   `tests/js/beranda.test.js`. Halaman kembali ke 1 tiap saringan berubah.
5. **Baris tabel menulis jenis ujian** kalau paketnya campur UTS dan UAS, kalau
   tidak dua baris Matematika Kelas XII tidak terbedakan. Paket membawa
   `jurusan` (jurusan atau agama mapel) dari `BerandaOperator::paket`.
6. **Chip ujian dari prop `namaUjian`** (`TampilanSekolah::namaLengkap` di
   `DashboardController::operator`), dan tenggat `j M Y`.

Diperiksa lewat browse di porta 8020 sebagai operator SMK Contoh di 1366
(bilah terbuka, deret ikon, mode gelap) dan 360, tanpa geser ke samping dan
`.wadah-tabel` tanpa luap, klik potongan Disetujui menyaring tabel jadi dua
paket, dan bilah guru di 1366. Superadmin belum dilihat lewat browser. Tesnya di
`BerandaTest`, `SimulasiTest`, `TanpaPengawasTest`, `BerandaOperatorTest`,
`tests/js/beranda.test.js`, `bilah.test.js`, dan `merek.test.js`.

## Perubahan 15 Desember 2026: Paket soal mengikuti gambar dan gerak di seluruh aplikasi

Pemilik produk mengirim gambar halaman Paket soal operator dan minta dibuat
mirip, ditambah gerak interaksi yang halus, memuaskan, dan ringan di seluruh
aplikasi. Dipilih dari pertanyaan: gerak **pindah halaman halus**, **tekan
terasa**, dan **daftar bergerak saat disaring** (penanda meluncur di tombol
bersambung tidak dipilih), urutan bawaan **Perlu perhatian dulu** (membatalkan
terbaru dibuat dulu 21 November untuk halaman ini, terbaru tetap ada di
Urutkan), dan **kalimat penjelasan di kartu atas dibuang** dengan **Terlambat
kuning di semua layar**. Tidak ada migrasi dan alamat API tetap tujuh.

**Halaman Paket soal** (`Operator/PaketUjian.vue`) dari atas: jejak "Manajemen
ujian › Paket soal" lewat slot `atas`, chip tahun pelajaran lewat slot baru
`bawah` di `Utama.vue`, kartu status (centang hijau atau "3 paket menunggu
diperiksa" bertombol Periksa sekarang, lalu chip Disetujui, Diajukan,
Dikembalikan, Draf berangka yang memasang saringan Status), lalu satu
`KotakDaftar` Daftar paket berisi Urutkan, saringan Cari, Status, Jenis ujian,
Jenjang, saring cepat, tabel atau kartu, dan kaki berhalaman. Hal yang gampang
rusak:

1. **Server tetap mengirim `menunggu` dan `lainnya`,** halaman yang
   menggabungkannya. `ringkas` di `Operator\PaketUjianController` menambah
   `tingkat_angka` dan `jurusan` (jurusan atau agama mapel), jadi mapelnya
   wajib dimuat `mapel:id,nama,jurusan,agama`.
2. **Urutan dan saringan di `resources/js/beranda.js`:** `melebihiKuota`,
   `urutkanPaket` (perhatian: diajukan, melebihi kuota, terlambat, sisanya,
   seri selalu id turun), dan `saringPaketOperator`. Diuji
   `tests/js/beranda.test.js`.
3. **Saring cepat satu aktif sekaligus,** angkanya dihitung sesudah saringan
   lain, dan chip yang nol tidak ditulis.
4. **Tabel mulai kotak `@4xl`,** judul kolom kapital seperti beranda. Jenis
   ujian lewat `.chip-jenis` tanpa titik supaya tidak terbaca status. Soal
   melebihi kuota berupa pil kuning berikon peringatan.
5. **`Komponen/TabelPaket.vue` dihapus.** Nomor halaman satu komponen
   `Komponen/NomorHalaman.vue`, dipakai juga beranda operator.

**Pindah halaman halus** lewat View Transitions: `defaults.visitOptions` di
`app.js` memasang `viewTransition` hanya untuk kunjungan GET penuh, yaitu bukan
`preserveState`, tanpa `only`, dan bukan alamat `/siswa/ujian`. Simpan formulir,
muat ulang sebagian (papan pantau, beranda Pengawasan), dan layar soal siswa
tidak ikut.
CSS-nya di akhir `app.css`: root memudar 180 ms dan yang baru naik 4 piksel.
`#bilah-samping` dan `#nav-bawah` diberi `view-transition-name` supaya diam.
**Jangan menamai benda lain,** karena tiap nama menambah satu potret dan bisa
seluas seluruh isi halaman di HP 2 GB. Browser tanpa `startViewTransition`
berganti langsung.

**Tekan terasa:** di dalam `.rapi`, `.tombol`, `.pilihan-tindakan`,
`.segmen-butir`, `.tombol-halaman`, dan kelas baru `.tekan` mengecil ke
`scale: 0.97` saat ditekan, menggantikan turun satu piksel. Layar soal siswa di
luar `.rapi`, jadi tetap turun satu piksel. **`.tekan` adalah satu satunya
transisi elemennya,** jangan dipasang bersama `transition-colors` yang membuang
`scale`. Dipasang di kartu tautan Paket soal dan beranda operator.

**Daftar bergerak saat disaring** lewat `Komponen/DaftarGerak.vue`
(`TransitionGroup`, kelas `gerak-pindah` dan `gerak-masuk` di `app.css`),
menggantikan `<tbody>` dan `<ul>` daftar kartu di Paket soal, beranda operator,
Siswa, Guru, Mata pelajaran, Pengumpulan soal, Wali kelas, Hasil ujian
operator, Paket ujian guru, Hasil, Nilai, dan Rekap nilai. Hal yang gampang
rusak:

1. **Anak langsungnya wajib berkunci,** termasuk baris statis seperti Pilih
   semua di daftar Siswa (`key="pilih-semua"`).
2. **Baris di dalamnya tidak boleh `transition-colors`,** karena kelas
   utilitas itu menimpa transisi `transform` milik `gerak-pindah` dan barisnya
   melompat. Sudah dibuang dari baris Pengumpulan soal dan Rekap nilai.
3. Tanpa gerak keluar dan tanpa gerak saat halaman dibuka. Daftar ratusan siswa
   di Jadwalkan ujian sengaja tidak ikut.

**Terlambat kuning** di Paket soal, beranda operator, Pengumpulan soal, dan
Paket ujian guru, supaya merah hanya untuk Dikembalikan.

## Perubahan 15 Desember 2026 sore: gaya Paket soal di semua halaman

Pemilik produk minta gaya dan gerak halaman Paket soal diterapkan di seluruh
aplikasi. Dipilih: operator, guru, superadmin, pengawas, dan beranda siswa
ikut, dengan tiga unsur yaitu **jejak dan chip di kepala**, **saringan di dalam
kotak daftar**, dan **nomor halaman**. Kartu ringkasan status tidak dipilih.
Halaman khusus ikut ditata ulang, dan itu membatalkan kotak Filter terpisah
serta `atas-judul` 8 Desember, kepala tabel biru tua Rekap nilai 4 Desember,
kepala `merek-50` tabel kelas kali jam 29 November, dan kotak cari di kolom
kanan Jadwal ujian 29 November. `Siswa/Ujian.vue` tidak disentuh. Server tidak
berubah, tidak ada migrasi.

Hal yang gampang rusak:

1. **Jejak dihitung `Utama.vue`** dari butir menu yang `sedang` dan
   `halaman.url`: judul kelompok, nama butir kalau halamannya turunan, lalu
   judul. Halaman tidak menulisnya sendiri. Urutan yang menang: slot `atas`,
   prop `atasJudul` (tinggal Rekap nilai), jejak, nama sekolah untuk guru di
   HP. Tanpa tautan, karena tautan wajib berbentuk tombol. Di bawah 640 piksel
   hanya induk langsungnya yang ditulis.
2. **`keterangan` staf jadi chip yang juga tampil di HP,** jadi isinya wajib
   pendek dan tidak mengulang isi halaman. Papan pantau satu ruang sengaja
   tanpa keterangan, karena kartu sesinya sudah menulis jam dan ruang.
3. **`KotakDaftar` bercelah `alat`, `saringan`, dan `cepat`.** `alat` untuk
   tindakan dan Urutkan, `saringan` untuk `IsianCari` dan kotak pilihan,
   `cepat` untuk `ChipSaring`. Atur ulang digambar kotaknya lewat prop `aktif`,
   dan `adaSaringan` serta `aturUlang` di halaman wajib ikut kotak cari.
   `KotakFilter.vue` sudah dihapus. Chip berangka nol tidak digambar.
4. **Kotak pilihan di saringan paling sempit 12rem** kalau sebaris dengan
   `.segmen`, kalau tidak Semua jenjang terlipat dua baris di 1366.
5. **Nomor halaman lewat `pakaiHalaman(sumber, per)` di `resources/js/halaman.js`
   dan `Komponen/KakiHalaman.vue`.** Bawaan 20, beranda operator 10. `sumber`
   daftar yang sudah disaring dan diurutkan, dan `tampil` isi halaman itu, jadi
   nomor baris `awal + urut + 1`. Siswa, Wali kelas, dan Rapor tidak
   berhalaman: satu kelas, satu formulir yang dikirim utuh, dan akordeon. Jejak
   superadmin berhalaman dari server.
6. **`.kepala-tabel` kapital untuk semua tabel,** berjarak huruf `.04em`. Di
   `.06em` tabel Guru meluap 5 piksel di 1366. Judul kolom yang bisa ditekan
   berupa `<button>`, dan `.kepala-tabel button` mengembalikan kapitalnya,
   karena browser mengatur ulang huruf button.
7. **Baris yang hilang dilepas lewat `.gerak-keluar { display: none }`** di
   `DaftarGerak.vue`. Vue menahan baris yang hilang dua bingkai, dan selama itu
   baris di bawahnya terbaca belum pindah lalu melompat. Sebelum ini daftar
   hanya meluncur waktu saringan dilepas, tidak waktu menyaring.
8. **Kisi kartu siswa** di papan pantau, Semua siswa hari ini, dan Cari peserta
   sekarang memakai `DaftarGerak`, jadi kartu yang terkunci meluncur ke atas.
   Ini membatalkan butir 3 bagian sebelumnya. Daftar siswa Jadwalkan ujian
   tetap tidak ikut.
9. **Pindah halaman halus berlaku juga di layar siswa** kecuali alamat
   berawalan `/siswa/ujian`.
10. **Cari peserta di Pemantauan ada di kotak Ruang hari ini,** dan digambar
    sendiri kalau hari itu tidak ada ujian, karena itu satu satunya pintu
    mencari siswa ujian kemarin.
11. **Putaran pop up Mohon tunggu hanya berjalan selama tampil,** lewat
    `[data-memuat] .putaran-memuat`. Dulu berputar terus di balik layar.

Diperiksa lewat browse di 1366 dan 360 piksel di porta 8020: operator 18
halaman, guru 8, superadmin 6 (porta 8021 tanpa kode dari HP), pengawasan dengan
dua ruang uji, dan beranda siswa. Tanpa geser ke samping, `.wadah-tabel` tanpa
luap, saringan dan Atur ulang di sembilan halaman, nomor halaman dengan 25 mapel
uji, dan mode gelap. Data ujinya sudah dihapus. Buku nilai guru, pengawas dari
link, dan HP sungguhan belum dilihat. Tesnya `tests/js/halaman.test.js`.

## Perubahan 15 Desember 2026 malam: Paket baru mengikuti gambar

Pemilik produk mengirim `Paket-Baru-Guru.dc.html` beserta gambarnya. Halaman
Paket baru guru sekarang tiga kartu bernomor, yaitu Untuk siapa, Ujian, dan
Identitas paket, lalu kartu Ringkasan paket di kolom kanan. Aturan jenjang,
mapel, kelas, dan nama paket tidak berubah. Server tidak berubah, tidak ada
migrasi.

Yang sengaja tidak diikuti dari gambar, sama dengan keputusan sebelumnya:
huruf tetap Inter, warna ikut palet sekolah, dan kalimat penjelasan dibuang
(subjudul halaman, pita biru "Mapel umum diikuti semua kelas X", "Hanya mapel
umum yang ditampilkan", "Terisi otomatis", "Kosongkan bila tidak memakai KKM").
Artinya sudah terbaca dari kartu yang terpilih dan lencana Hanya siswa LAYKES.

Hal yang gampang rusak:

1. **Mapel untuk berupa kartu berangka** di `Komponen/PilihMapel.vue`, Semua
   jurusan di atas dan Khusus jurusan di bawah. Angkanya `ringkasKelompok` di
   `resources/js/mapel.js`, yang memakai `kelasCocok`, jadi sama dengan kelas
   yang ditawarkan. Sebelum jenjang dipilih kartu menulis jumlah mapel, supaya
   tingginya tidak berubah. Jurusan tanpa siswa memudar bertulisan Tidak ada
   siswa. Ini mengganti deret tombol 5 Desember 2026.
2. **Pilihan yang terpilih bertint lewat `.pilihan-nyala`,** bukan
   `tombol-utama`, supaya tombol biru penuh di halaman itu hanya Buat paket.
   Dipakai jenjang, Mapel untuk, dan jenis ujian. Layar lain belum ikut.
3. **Buat paket hanya digambar di satu tempat:** kartu Ringkasan mulai 1280
   piksel (`layarXl`) dan celah `kaki` di bawahnya, pola Jadwalkan ujian.
   Tombolnya di luar formulir dan memakai atribut `form`. Di jendela 1366 kali
   650 tombolnya berakhir di 559 piksel dan Batal di 636, jadi menambah baris
   di Ringkasan wajib diukur ulang.
4. **Baris alasan tombol mati selalu ada tulisannya,** Isian sudah lengkap
   kalau siap, supaya tombolnya tidak bergeser.
5. **`PilihSasaran.vue` menulis "2 dari 2 dipilih · 5 siswa" di samping judul
   Kelas,** jadi prop `ringkasan` sudah dibuang. Kartu Ubah mapel dan kelas
   ikut karena komponennya sama.
6. **`.centang` bertransisi warna sendiri,** jadi di dalam `DaftarGerak` wajib
   dibungkus satu `div` berkunci. Tanpa itu kelasnya melompat, bukan meluncur.
   Garisnya sekarang 1 piksel di semua layar yang memakainya.

Diperiksa lewat browse sebagai Budi SMK Contoh di 1920, 1440, 1366 kali 650,
1024, 360, dan 320 dengan tujuh kelas dan sepuluh mapel sementara yang sudah
dihapus lagi, juga mode gelap, kartu Ubah, dan Salin ke jenjang lain. Tombol
Buat paket dibuktikan mengirim formulirnya, tetapi paketnya tidak sungguh
dibuat. Tesnya di `tests/js/mapel.test.js`.

## Perubahan 15 Desember 2026 malam: mapel punya jenjang

Pemilik produk minta mapel bisa disebut hanya untuk jenjang tertentu, misalnya
Sejarah hanya di Kelas X. Dipilih dari pertanyaan berbentuk kejadian: guru yang
memilih Kelas XI **tidak melihat Sejarah sama sekali** (memudar tidak dipilih),
dan mapel lama dibetulkan lewat **tombol X, XI, XII yang langsung tersimpan di
daftar Mata pelajaran** (halaman Atur jenjang sendiri dan unggah ulang Excel
tidak dipilih). PRD 7.1, 7.3, 7.11, dan lampiran template mapel sudah
diperbarui. Migrasinya `2026_12_15_000100_tambah_tingkat_ke_mapel`.

Kolom yang sama pernah dibuat lalu dibatalkan 22 November 2026 (commit
`6c21a0e`), waktu itu untuk menurunkan persen Setoran soal lewat baris Belum
ada paket. **Bagian itu tidak dikembalikan.** Jangan dipakai menghitung setoran
tanpa bertanya.

Hal yang gampang rusak:

1. **`mapel.tingkat` jsonb, kosong berarti semua jenjang.** Dirapikan satu
   tempat di `Mapel::tingkat()` (angka, urut, tanpa kembar). Larik tanpa isi
   ditolak lewat `JenjangMapelRequest::aturan`, karena akan terbaca semua
   jenjang. Layar mengirim null kalau semuanya menyala, supaya mapelnya ikut
   jenjang yang baru dibuka tahun depan.
2. **Aturannya `Mapel::diJenjang`, kembar dengan `diJenjang` di
   `resources/js/mapel.js`.** `kelasCocok` membacanya, jadi PilihSasaran,
   SalinKeJenjang, dan nama paket ikut sendiri. Model Mapel yang dimuat tanpa
   kolom `tingkat` terbaca semua jenjang.
3. **Penjaga server hanya `periksaKelas` (Buat, Ubah, Salin paket) dan
   `BukuNilaiController::ambil`.** Paket dan buku yang sudah ada tidak
   disentuh, termasuk penjadwalan dan impor soalnya. Paket draf yang jenjangnya
   sudah di luar mapelnya tetap bisa diisi dan dikirim, tetapi kartu Ubah
   menolak disimpan sampai mapel atau kelasnya dibetulkan.
4. **Tombol di daftar lewat `PUT /operator/mapel/{mapel}/jenjang`,** bukan
   `update`, karena `update` memeriksa jurusannya masih ada di data siswa.
   Selama menyimpan barisnya memakai salinan `menyimpan`, dan ketukan lain
   diabaikan karena kunjungan Inertia kedua membatalkan yang pertama. Jenjang
   terakhir yang menyala tidak bisa dimatikan.
5. **Daftar mapel urut nama lalu id,** karena PostgreSQL menukar baris bernama
   sama (Dasar Program Keahlian tiap jurusan) sesudah salah satunya disimpan.
6. **Pilihan jenjang dari kelas tahun aktif ditambah yang tertulis di mapel,**
   dan X, XI, XII kalau belum ada kelas, karena sekolah baru mengisi mapel
   sebelum siswa.
7. **Tabel mapel mulai wadah 62rem** (dulu 48rem), karena paling sempitnya
   sekarang 935 piksel.
8. **Kartu yang isinya `Inertia::optional` wajib menyalin isinya ke ref.**
   Kiriman yang ditolak memuat ulang halaman tanpa prop itu, dan kartu Ubah
   serta Salin ke jenjang lain dulu hilang tanpa pesan, sehingga guru mengira
   sudah tersimpan. Dibetulkan di `PerakitanPaket.vue` lewat `ubahUntuk` dan
   `salinJenjang`. Kartu Bagi kelas di `SesiRinci.vue` masih berpola lama,
   tetapi penolakannya datang sebagai `pesan`.

9. **Kelas tersaring sejak jurusannya diketuk,** permintaan pemilik produk di
   hari yang sama. Dulu Paket baru menampilkan semua kelas sampai mapelnya
   dipilih. Selama mapelnya belum ada, Paket baru dan kartu Ubah memakai
   `sasaranKelompok` di `mapel.js` sebagai penggantinya, dari `kelompok` yang
   diekspos `PilihMapel`. Umum dan Agama tetap menampilkan semua kelas.
   PilihSasaran mengawasi daftar kelasnya, bukan mapelnya, jadi kelas yang
   sudah dilepas guru tidak tercentang lagi begitu mapelnya dipilih.

Diperiksa lewat browse sebagai operator dan Budi SMK Contoh di 1920, 1366, 1280,
1024, 360, dan 320 dengan kelas dan mapel sementara yang sudah dihapus lagi:
tombol di daftar, formulir, saringan Jenjang, impor Excel, Paket baru, kartu
Ubah dan Salin, Ambil buku nilai, dan mode gelap. Tesnya di `MapelKelasTest`,
`ImporMapelTest`, `PaketBaruTest`, `SalinPaketTest`, `BukuNilaiTest`,
`IsolasiSekolahTest`, dan `tests/js/mapel.test.js`.
