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

Menu staf berupa bilah samping. Isinya datang dari satu tempat saja yaitu
`HandleInertiaRequests`, dalam bentuk kelompok berjudul. Siswa tidak punya
menu, jadi halamannya tetap satu kolom tanpa bilah.

Tombol buka tutupnya memakai ikon tiga garis dari `Komponen/IkonMenu.vue`,
SVG yang digambar langsung tanpa pustaka ikon. Satu ikon tidak sebanding
dengan berkas tambahan yang harus diunduh di jaringan sekolah yang lemah.
Tombol yang hanya berisi ikon wajib punya `aria-label`.

**Bilah samping punya dua bentuk di layar lebar.** Lebar 256 piksel dengan
tulisan, dan ringkas 64 piksel berisi ikon saja. Tombol tiga garis paling
kiri di kepalanya yang berpindah antara keduanya.

Keduanya bertinta gelap `tinta` dengan warna yang sama persis. Jangan
membuat salah satunya terang, karena berpindah bentuk lalu warnanya ikut
berubah terasa seperti berpindah aplikasi.

**Keadaan sembunyi wajib dibaca di `setup`, bukan di `onMounted`.** Ini
pernah salah. Dibaca sesudah halaman tergambar membuat bilah lebarnya
sempat muncul lalu menutup sendiri, jadi tiap pindah halaman orang
melihat animasi menutup yang tidak dia minta.

**Bilahnya satu benda, bukan dua yang saling menimpa.** Yang berubah cuma
lebarnya, dari 288 jadi 64 piksel, dan isinya terpotong sendiri lewat
`overflow-hidden`. Ikon tetap diam di kolomnya dan tulisan tersingkap
seperti tirai.

Tidak ada satupun yang boleh bergerak tegak waktu lebarnya berubah. Tiga
hal yang menjaganya, dan ketiganya gampang terhapus tanpa sengaja:

1. Blok nama di kepala bilah lebarnya dipatok `w-52`, kalau tidak
   tulisannya menyusun ulang dan tingginya berubah.
2. Judul kelompok tetap memakan tinggi meski disembunyikan lewat opacity.
   Tempatnya diisi garis pendek supaya tidak terlihat seperti lubang.
3. Butir menu dan tombol keluar ikut menyusut lebarnya, kalau tidak latar
   hijaunya terlihat terpotong di tepi kanan bilah yang sudah ringkas.

**Batang gulir disembunyikan di seluruh aplikasi** atas keputusan pemilik
produk 21 September 2026. Menggulir tetap jalan lewat roda tetikus,
sentuhan, dan papan ketik.

Yang hilang adalah petunjuk bahwa masih ada isi di bawah. Kalau nanti ada
daftar panjang yang orang bisa lewatkan tanpa sadar, beri penanda lain
seperti jumlah baris atau tombol berikutnya, jangan mengembalikan batang
gulirnya sendirian tanpa bertanya.

**Tiap butir menu selalu berisi ikon,** baik bilahnya lebar maupun
ringkas. Waktu diringkas hanya tulisannya yang hilang, ikonnya tetap di
kolom yang sama. Jangan membuat bentuk lebar tanpa ikon, karena orang
jadi disodori ikon asing tepat pada saat dia meringkas bilahnya.

**Tiap ikon di rel wajib punya `title` dan `aria-label` berisi nama
menunya, dan bilahnya harus selalu bisa dilebarkan lagi.** Operator
membuka aplikasi ini tiga sampai empat kali setahun. Ikon tanpa tulisan
akan ditebak ulang tiap kali, dan tebakannya sering salah.

Nama ikon tiap butir menu disusun server bersama menunya di
`HandleInertiaRequests`, bukan dipetakan lagi di layar. Gambarnya ada di
`Komponen/Ikon.vue`, SVG yang digambar langsung tanpa pustaka ikon.

Ada dua keadaan yang sengaja tidak digabung di `Utama.vue`. Di layar
sempit bilahnya laci yang menutupi halaman, selalu mulai tertutup, dan
menutup sendiri begitu orang berpindah. Di layar lebar bilahnya menetap
dan bisa disembunyikan lewat tombol di kepala bilah, lalu dibuka lagi
lewat tombol Menu yang menempel di tepi kiri layar.

Keadaan sembunyi itu diingat per perangkat lewat `resources/js/bilah.js`.
Tanpa ingatan itu bilahnya terbuka lagi setiap pindah halaman, karena
tiap halaman Inertia memasang ulang tata letaknya. Pembacaan penyimpanan
dibungkus `try` karena bisa ditolak di jendela penyamaran, dan gagal
mengingat tidak boleh membuat halaman berhenti. Ada tesnya di
`tests/js/bilah.test.js`.

**Warna utama hijau tua `merek-700`,** ditulis sebagai token di
`resources/css/app.css` supaya sekolah lain bisa menggantinya di satu
tempat. Sengaja jauh lebih gelap daripada `emerald-600` yang berarti
tersimpan, karena keduanya muncul berdampingan di layar siswa.

**Layar siswa memakai biru**, lewat kelas `tombol-siswa`, bukan hijau
merek. Ini keputusan pemilik produk tanggal 21 September 2026 dan ada
alasannya. Di layar siswa hijau sudah berarti tersimpan dan terisi, dan
tombol Kumpulkan yang hijau gampang terbaca sebagai aman padahal tidak
bisa dibatalkan.

Jadi ada dua warna tindakan dan batasnya jelas. Hijau merek untuk staf,
biru untuk siswa. Layar masuk memakai hijau merek karena itu pintu depan
aplikasi, bukan bagian dari pengerjaan ujian. Jangan memakai
`tombol-utama` di halaman mana pun di bawah `Pages/Siswa`.

**Beranda staf punya kolom kanan** lewat celah `samping` di `Utama.vue`,
berisi pintasan dan satu kotak penjelasan singkat. Judul halaman boleh
punya satu pil keadaan lewat celah `status`, misalnya Tahap 2 dari 4.

**Patokan layar staf adalah laptop 1366 kali 768.** Kolom kanan baru
muncul di 1280 piksel ke atas, di bawah itu ia turun ke bawah isi utama.
Butir menu 40 piksel di layar lebar supaya seluruh menu muat di tinggi
720 piksel tanpa terpotong, sedangkan laci di layar sempit tetap 44
piksel karena dipakai dengan jari.

Menu operator dipilah dua kelompok saja yaitu Ujian dan Data induk. Guru
dan siswa ikut Data induk. Kelompok ketiga membuat menunya melebihi
tinggi layar laptop dan butir terakhir tertutup blok akun di bawah.

**Beranda operator berbentuk tahapan berurutan**, dihitung
`App\Support\TahapOperator`. Hanya satu tahap yang berjalan pada satu
waktu, yaitu tahap pertama yang belum selesai. Bentuk ini dipilih karena
pekerjaan operator memang berurutan dan aplikasi ini cuma dibuka tiga
sampai empat kali setahun.

Guru dan superadmin sengaja tidak memakai tahapan. Guru mengampu beberapa
mata pelajaran yang keadaannya berbeda beda, dan pekerjaan superadmin
berulang tiap bulan. Keduanya memakai daftar pekerjaan dengan gaya kartu
yang sama.

**Lambang sekolah dan penanda akun dibuat dari huruf awal namanya** lewat
`App\Support\Inisial`. Tidak ada berkas gambar yang perlu diunggah
siapapun, dan tidak ada permintaan jaringan tambahan.

Nama di kepala bilah samping datang dari satu prop `merek`, dan servernya
yang memilih antara nama sekolah dan nama aplikasi. Jangan mengembalikan
pemilihan itu ke layar lewat rantai `??`, karena prop kosong tidak selalu
sampai ke Vue sebagai `null` dan superadmin kebagian kotak kosong.

## Keadaan sekarang

**Tahap nol selesai** kecuali satu hal. Migrasi tujuh belas tabel, model
beserta relasinya, autentikasi empat peran, dan layar operator untuk tahun ajaran,
mata pelajaran, kelas, akun guru, pengampu, data siswa, serta cetak
kartu ujian sudah jalan dan ada tesnya.

Impor siswa dari Excel ditunda atas keputusan pemilik produk. Operator memasukkan
siswa satu per satu lewat layar siswa. Ini berbeda dengan PRD bagian 7.1 dan
kriteria selesai tahap nol, jadi jangan dianggap kelalaian.

**Tahap satu selesai.** Bank soal guru jalan lewat dua jalur. Mengetik di
aplikasi adalah jalur utama, dan mengunggah template Excel dengan pratinjau
tiga langkah jadi jalur kedua untuk guru yang menyiapkan soal di rumah
tanpa internet.

Layar menulis soal dibuat seperti mengisi formulir daring atas permintaan
pemilik produk 21 September 2026. Jenis soal dipilih dari satu daftar dan
bagian jawaban berganti mengikutinya. Pilihan ganda dan pilihan ganda
kompleks memakai baris pilihan yang bisa ditambah dan dihapus, dua sampai
lima mengikuti template Excel. Esai tidak punya kolom jawaban sama sekali.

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

1. Skor maksimal esai tetap di dalam kotak jawaban, bukan di bilah atas.
   Ia satu satunya angka yang benar benar berbeda tiap soal esai.
2. Bab memakai `datalist` berisi bab yang sudah pernah dipakai di mapel
   itu. Tanpa itu guru menulis Aljabar, aljabar, dan Bab Aljabar sebagai
   tiga bab berbeda, dan perakitan paket otomatis jadi kacau.

Menghapus satu baris pilihan menggeser nomor pilihan di bawahnya, jadi kunci
jawaban ikut digeser di `hapusPilihan`. Tanpa itu kunci diam diam menunjuk
pilihan lain dan guru tidak akan pernah sadar sampai nilai keluar salah. Yang sudah ada: penyaring bab, jenis, level, dan pencarian;
unggah gambar yang dikecilkan ke lebar 800 piksel dan diubah ke WebP;
penomoran versi soal yang sudah pernah diujikan; serta peringatan soal kembar
lewat `sidik_teks`.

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
pada service worker dan tidak tercakup tes di atas.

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

Dua hal yang perlu keputusan pemilik produk:

1. **Rumus pilihan ganda kompleks.** PRD hanya menyebut proporsional. Yang
   dipakai sekarang mengikuti pola AKM, yaitu bobot dikali
   `(benar dipilih dikurangi salah dipilih) dibagi jumlah kunci`, tidak pernah
   minus. Ada di `app/Support/PenilaiOtomatis.php`.
2. **Berkas ekspor e-Rapor.** Belum dibuat. PRD bagian 7.8 menyebut bentuknya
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

**Peran sekarang ada empat:** superadmin, operator, guru, siswa.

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
permintaan dan tidak boleh menghitung ulang riwayat tiap kali.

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

**Berhenti berlangganan: unduh dulu, baru arsipkan.** Mengarsipkan tidak
menghapus apapun dan bisa dibatalkan. `App\Support\EksporSekolah` membuat
satu berkas Excel berisi siswa, guru, bank soal, paket ujian, dan nilai.
Kata sandi tidak pernah ikut, termasuk kata sandi kartu siswa, karena
berkas itu berpindah lewat surel dan akan tersebar selamanya.

**Pembayarannya sendiri masih di luar aplikasi.** Yang dicatat baru tanggal,
harga, cara bayar, dan catatan bebas. Belum ada sambungan ke penyedia
pembayaran maupun tagihan otomatis, dan itu keputusan sadar.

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

1. Konfirmasi rumus pilihan ganda kompleks di `app/Support/PenilaiOtomatis.php`.
2. Template impor e-Rapor dari bagian kurikulum, sebelum ekspornya bisa dibuat.
3. Mencoba memuat ulang halaman ujian di HP sungguhan saat jaringan mati.
4. Impor siswa dari Excel, kalau pemilik produk berubah pikiran.

## Perubahan besar 21 September 2026: bank soal dihapus

Pemilik produk memutuskan konsep bank soal yang dipakai ulang tidak jadi
dipakai, karena membingungkan guru. Soal sekarang ditulis langsung di dalam
satu paket ujian dan hidup di situ saja. PRD bagian 7.2 dan 7.3 sudah
diperbarui.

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
aslinya dan ada tesnya.

**Yang belum dikerjakan dan perlu keputusan:**

1. **Bobot otomatis.** Pemilik produk ingin bobot dihitung sendiri dari jumlah
   soal yang dikerjakan, termasuk kalau ada pengacakan soal, dan akan
   menjelaskan sendiri aturannya. Jangan menyentuh penilaian sebelum itu.
   Sekarang bobot pilihan ganda tetap satu dan esai memakai skor tertinggi
   yang diketik guru.
2. **Bab, level kognitif, dan tingkat.** Sudah tidak ditanyakan lagi di layar
   manapun, tetapi kolomnya masih ada di tabel `soal` dan masih ikut terbaca
   dari template Excel. Pembersihan kolom dan template belum dikerjakan.
   `AnalisisButir::perBab` sudah dihapus 11 Oktober 2026.
3. **Menyunting soal yang sudah ditulis.** Belum ada. Guru hanya bisa
   mengeluarkan soal dari paket lalu menulisnya ulang. Ini akibat langsung
   hilangnya layar sunting bank soal dan perlu diputuskan apakah dibuatkan.