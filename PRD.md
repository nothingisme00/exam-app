# PRD Aplikasi Ujian Sekolah

Versi 1.0 · 19 September 2026
Pemilik produk: Alfattah Atalarais, SMK Swasta Galang Insan Mandiri
Target pemakaian pertama: UAS ganjil Desember 2026

---

## 1. Ringkasan

Aplikasi ujian berbasis web untuk sekolah menengah, dipakai untuk UTS dan UAS. Siswa mengerjakan ujian lewat HP pribadi atau PC lab. Guru menulis soal langsung di dalam paket ujiannya, lewat aplikasi atau template Excel yang diisi offline. Panitia merakit jadwal dan merilis nilai.

Masalah utama yang harus diselesaikan bukan fitur, melainkan keandalan. Lebih dari 500 siswa mengerjakan serentak di jaringan sekolah yang sering terputus. Seluruh rancangan di bawah tunduk pada kenyataan itu.

---

## 2. Konteks dan batasan

| Hal | Nilai |
| --- | --- |
| Siswa serentak saat puncak | Lebih dari 500 |
| Perangkat siswa | HP pribadi Android kelas bawah dan PC lab |
| Kondisi jaringan | Internet sekolah sering terputus |
| Jenis ujian | UTS dan UAS, ditambah ulangan harian yang dipegang guru sendiri sejak 30 Oktober 2026 (bagian 7.12). Bukan TKA |
| Frekuensi pemakaian | UTS dan UAS tiga sampai empat kali setahun. Ulangan harian sekitar sebulan sekali per mapel, satu kelas sekali jalan |
| Cakupan awal | Satu sekolah, skema siap berkembang ke banyak sekolah |
| Perawatan | Satu orang, sambil mengajar |

Konsekuensi penting dari frekuensi pemakaian: guru pasti lupa caranya setiap kali. Aplikasi harus bisa dipakai orang yang terakhir menyentuhnya enam bulan lalu tanpa membaca panduan.

---

## 3. Peran pengguna

Empat jenis akun. Susunan ini diubah pemilik produk pada 20 September 2026,
ketika aplikasi ini diputuskan melayani lebih dari satu sekolah dalam satu
pemasangan. Peran admin sekolah dan panitia dilebur menjadi operator, dan
superadmin ditambah di atas keduanya.

| Peran | Wewenang |
| --- | --- |
| Superadmin | Daftar sekolah, akun operator tiap sekolah, alamat masuk tiap sekolah, dan masa berlangganan. Tidak punya satupun jalan menuju soal, jawaban, atau nilai, termasuk lewat unduhan data sekolah |
| Operator | Seluruh pekerjaan satu sekolah. Tahun ajaran, kelas beserta wali kelasnya, daftar mapel, akun guru, data siswa, mengatur aturan paket lalu mengunci, menjadwalkan sesi, menempatkan peserta, merilis nilai, memantau pengumpulan soal dan kemajuan rapor, membuka ujian yang sudah dikumpulkan, mengatur tampilan sekolah, mengunduh seluruh data sekolahnya |
| Guru | Membuat paket sendiri dengan memilih mapel dan kelas tujuan, menulis soalnya, mengoreksi esai, melihat hasil paketnya, mengisi buku nilai mapel yang dia ajar. Guru yang menjadi wali kelas juga menyusun dan mencetak rapor kelasnya (bagian 7.11). Ulangan harian dijadwalkan dan dijaga gurunya sendiri (bagian 7.12) |
| Siswa | Mengerjakan ujian, melihat nilai setelah dirilis |
| Pengawas | Memegang papan pantau satu ruang selama jam tugasnya. Akunnya dibuat sendiri lewat link dari operator |

Superadmin adalah pemilik sistem, bukan warga sekolah manapun, jadi
`pengguna.sekolah_id` miliknya kosong. Dia sengaja tidak diberi jalan ke
soal, jawaban, maupun nilai, karena pemilik aplikasi tidak boleh punya
kemampuan mengubah nilai sekolah yang membayarnya.

**Langganan dibayar sekolah sendiri lewat payment gateway,** keputusan pemilik produk 13 Oktober 2026, menggantikan keputusan awal bahwa pembayaran di luar aplikasi. Sekolah membayar per semester. Operator membuka bagian Langganan di menu Pengaturan, memilih cara bayar (VA atau QRIS), lalu membayar di halaman bayar milik gateway. Begitu lunas, langganannya bertambah satu semester tanpa dicatat tangan, menyambung dari akhir masa yang masih berjalan. Biaya admin gateway dibayar sekolah. Uangnya masuk ke saldo gateway atas nama pemilik produk sebagai perorangan, lalu ditarik ke rekening pribadinya. Gatewaynya Tripay. Superadmin tetap bisa mencatat pembayaran tangan untuk sekolah yang transfer biasa. Sebulan sebelum habis, beranda operator menampilkan pengingat. Masa yang habis tetap hanya membuat layar operator dan guru hanya baca, dan tombol Bayar justru tetap bisa ditekan.

**Tanggal berlaku hanya berubah lewat riwayat langganan** (13 Oktober 2026). Sekolah baru wajib diberi tanggal berakhir saat didaftarkan, dicatat sebagai masa awal gratis, karena sekolah tanpa tanggal dulu berlaku tanpa batas dan tidak pernah perlu membayar. Superadmin memilih paket tiap sekolah tanpa mencatat pembayaran. Pembatalan hanya untuk periode terakhir yang dicatat tangan, dan pembayaran lewat Tripay tidak bisa dibatalkan. Paket yang berhenti ditawarkan tetap bisa dibayar sekolah yang sudah memakainya.

Peleburan admin dan panitia menghilangkan satu hal dari bagian 7.6, yaitu
tingkat wewenang paling atas untuk sesi yang sudah ditutup resmi. Sekarang
tinggal dua tingkat, yaitu pengawas dan operator.

Pengawas adalah penugasan pada satu sesi ujian, dan pengawasnya bisa guru sekolah itu maupun orang luar seperti staf TU atau pengawas silang dari sekolah lain. Keputusan pemilik produk 29 September 2026: operator membuat satu link per ruang lalu mengirimnya sendiri, misalnya lewat WhatsApp. Pengawas membuka link itu dan mengetik namanya, lalu dibuatkan akun peran pengawas yang hanya memegang ruang itu. Nama itu yang tercatat di setiap tindakannya. Akun ini tidak punya kata sandi yang bisa diketik, jadi hanya bisa masuk lewat link.

Sejak 18 November 2026 linknya pendek seperti bit.ly, keputusan pemilik produk: `namadomain/p/k7m2pq` untuk satu ruang dan `namadomain/j/h4tw8r` untuk link bersama, enam huruf dan angka. Supaya enam huruf tidak bisa ditebak, membuka link dibatasi 60 kali semenit per jaringan, selain hanya berlaku di jam tugas dan terkunci di HP pertama. Link panjang yang sudah terkirim sebelumnya tetap jalan.

Di link bersama pengawas memilih jenjang dulu lewat dropdown, misalnya Kelas XII, baru muncul ruang yang berisi siswa jenjang itu, supaya tidak salah ketuk ruang jenjang lain (keputusan pemilik produk 26 November 2026). Sejak 2 Desember 2026 ruangnya juga dipilih lewat dropdown, tiap ruang muncul sekali tanpa nama mata pelajaran, lalu pengawas memilih jamnya dari dropdown kedua, satu jam sekali, karena pengawas berganti tiap jam di ruang yang sama. Sejak sore hari yang sama dropdown kedua bernama Mapel dan menulis mata pelajaran ujian di jam itu, bukan jamnya, karena pengawas mengingat mapelnya (keputusan pemilik produk). Jamnya ditulis kecil di bawah dropdown. Jam yang sudah diawasi orang lain tetap terlihat tetapi tidak bisa dipilih.

Di sekolah pemilik produk pengawas tidak terikat ruang dan memilih sendiri, misalnya Bu Rina menjaga X DKV pukul 07.30 lalu Lab 1 pukul 10.00. Operator tidak mengatur ruang pengawas. Karena itu sejak 2 Desember 2026 pengawas yang menekan Tutup sesi langsung diantar ke link bersama dengan kartu ruang ruang di jam mulai berikutnya, masing masing dengan kelas dan mapelnya, dan cukup mengetuk satu ruang lalu Jaga ruang ini. Ruang yang sudah diawasi orang lain tertulis nama pengawasnya. Kalau HP itu sudah memegang ruang di jam berikutnya, kartunya menawarkan Buka ruang ini. Tombol Saya tidak jaga lagi menutup kartunya. Ini berlaku juga untuk pengawas yang datang lewat link per ruang, asalkan sekolahnya punya link bersama. Papan pantau sendiri hanya berisi ujian yang sedang dijaga, tanpa jadwal jam lain. Ruang gabungan dua jenjang muncul di keduanya, dan ruang yang sudah dipegang pengawas itu selalu tampil di atas tanpa memilih jenjang. Operator menyalin link bersama dari atas halaman Jadwal ujian kapan saja, supaya bisa dikirim ke grup WA pengawas sebelum minggu ujian, dan dari Papan pantau ruang pada hari ujian (keputusan pemilik produk 27 November 2026). Linknya sama untuk semua hari dan hanya menampilkan ruang hari itu.

Sejak 27 November 2026 operator bisa mematikan mode pengawas untuk seluruh sekolah, dan selama itu link pengawas maupun akun pengawas tidak berlaku (bagian 7.14).

Link berfungsi seperti kunci, karena pemegangnya bisa melihat token dan menandai hadir. Karena itu link hanya berlaku mulai 30 menit sebelum sesi sampai sesi selesai, atau sampai siswa terakhir di ruang itu selesai kalau ada yang waktunya melewati jam sesi, terkunci di HP pertama yang membukanya, dan langsung mati begitu operator menggantinya. Operator yang membuka link sendiri tidak ikut mengunci link itu. Begitu jam tugasnya habis, ruangnya ditutup, atau linknya diganti, papan pantau mengantar pengawas ke halaman linknya yang menulis sebabnya, dan HP yang sama yang membuka lagi link bersama sesudah sesi masuknya habis dimasukkan lagi (audit 21 November 2026). Sejak 1 Desember 2026 HP yang sudah memegang ruang tetap memegang papan pantaunya sesudah jam itu sampai ruangnya tertutup sendiri sejam kemudian, supaya sempat menekan Tutup sesi yang baru bisa ditekan sesudah siswa terakhir selesai (bagian 7.6.1). Link yang belum dibuka siapa pun dan HP lain tetap berhenti di jam selesai.

---

## 4. Alur utama

```
Persiapan (operator)
  → Menyusun soal (guru)
    → Merakit paket (guru)
      → Persetujuan dan penguncian (operator)
        → Penjadwalan sesi dan penempatan peserta (operator)
          → Hari ujian (pengawas dan siswa)
            → Koreksi dan rilis nilai (guru dan operator)
```

Ulangan harian memakai jalur pendek tanpa operator, bagian 7.12:

```
Menulis soal (guru)
  → Menjadwalkan untuk satu kelas, paket terkunci (guru)
    → Menjaga kelas dan membuka token (guru)
      → Koreksi, rilis, dan nilai masuk buku nilai (guru)
```

---

## 5. Keputusan arsitektur

### 5.1 Offline first

Ujian berjalan sepenuhnya di perangkat siswa. Server hanya disentuh di tiga titik yaitu saat mulai, saat sinkronisasi berkala, dan saat mengumpulkan. Di antara ketiganya jaringan boleh mati selama apapun tanpa mengganggu pengerjaan.

Alasannya: aplikasi yang meminta data ke server setiap kali siswa pindah soal menghasilkan 50 sampai 100 permintaan per siswa, dan setiap kedipan jaringan membuat layar seseorang nyangkut. Itu penyebab utama aplikasi ujian sekolah gagal di hari H.

### 5.2 Penempatan

Aplikasi ditaruh di VPS dengan lokasi Indonesia. Server lokal di sekolah ditolak karena membutuhkan 8 sampai 12 access point untuk 500 HP, membuat guru tidak bisa menyusun soal dari rumah, dan tidak bisa ditolong dari jauh kalau rusak di pagi hari ujian. Mode hybrid ditolak karena berarti membangun dua sistem lalu menyinkronkan keduanya dua arah.

Keputusan pemilik produk 30 September 2026, setelah aplikasi melayani banyak sekolah: VPS cloud milik penyedia lokal dengan pusat data di Jakarta, bertagihan per jam, dan bisa diperbesar serta diperkecil sendiri. Contohnya IDCloudHost atau Biznet Gio. Anggarannya di bawah Rp300 ribu per bulan, dan server diurus sendiri lewat skrip di folder `deploy/` tanpa panel berbayar.

Pengecualian 16 November 2026, keputusan pemilik produk: untuk pemakaian pertama selama sebulan dengan satu sekolah di bawah 500 siswa dan data siswa sungguhan, dipakai **Domainesia Cloud VPS Lite 4GB di Jakarta** (3 core, 4 GB, 60 GB NVMe, sekitar Rp269.700 untuk bulan pertama dengan promo dan PPN (Rp299.700 tanpa promo), domain dibeli terpisah). Domainesia tidak bertagihan per jam dan tidak bisa diperkecil sesudah diperbesar, jadi dua syarat di atas tidak terpenuhi. Hostinger KVM 2 sempat dipilih (2 vCPU, 8 GB, Rp280.719) lalu diganti pemilik produk ke Domainesia di hari yang sama. Langkahnya di PANDUAN.md bagian Menyewa VPS Domainesia.

Hosting bersama bercPanel ditolak karena jumlah proses PHP dibatasi, PostgreSQL jarang tersedia, dan tetangga server ikut berebut CPU pada pagi hari ujian. Cloud besar seperti AWS atau GCP ditolak karena tagihannya dalam dolar dan jauh di atas anggaran. Data siswa di bawah umur tetap di dalam negeri, sejalan dengan UU PDP.

### 5.3 Beban yang diperhitungkan

Lima ratus siswa, ujian 90 menit, sinkronisasi tiap 20 detik menghasilkan sekitar 25 permintaan per detik dengan ukuran beberapa ratus byte. Unduhan paket soal di awal totalnya di bawah 50 MB untuk 500 siswa. VPS 2 vCPU dan 4 GB RAM cukup.

Sejak banyak sekolah, hitungan itu dikalikan jumlah sekolah yang ujian di jam yang sama, karena UTS dan UAS hampir selalu jatuh di minggu dan jam yang sama. Target tahun pertama 2 sampai 5 sekolah, jadi puncaknya sekitar 2.500 siswa dan 125 kiriman per detik. Ada dua lonjakan lain yang lebih berat dari kiriman biasa: 2.500 siswa masuk dalam beberapa menit dengan bcrypt di setiap masuk, dan 2.500 pengumpulan dalam satu menit saat waktu habis. Keputusan pemilik produk 4 Oktober 2026: biaya bcrypt 10, bukan 12, sekitar 56 ms CPU per masuk dibanding 220 ms. Kata sandi siswa dan guru toh tersimpan terenkripsi untuk dicetak di kartu, jadi tambahan perlindungan dari biaya 12 kecil.

Kalau tidak ada jawaban yang berubah, HP tetap mengabari server tiap 10 detik. Sejak 18 November 2026, atas permintaan pemilik produk supaya siswa dan pengawas lebih cepat sinkron, HP memeriksa tiap 5 detik dan mengirim kalau ada jawaban baru, jadi plafonnya untuk 500 siswa sekitar 50 kiriman ringan per detik, kira kira dua kali angka di atas saat semua siswa diam. Uji beban wajib diulang sebelum lima sekolah memakai server yang sama.

Tahun pertama kemungkinan hanya di bawah 500 siswa serentak, jadi VPS 2 vCPU 4 GB dipakai sepanjang tahun termasuk pekan ujian. Begitu sekolahnya bertambah, VPS 2 vCPU 4 GB tetap dipakai di bulan biasa, lalu diperbesar ke 8 vCPU 16 GB dua hari sebelum pekan ujian dan diperkecil lagi sesudahnya. Angka ini diukur lewat uji beban di PANDUAN.md bagian Uji beban sebelum sekolah pertama masuk, bukan ditebak. Kalau uji beban menunjukkan database yang jadi leher botol, sesi dan cache dipindah ke berkas lewat setelan, masih tanpa Redis.

### 5.4 Umur data

Keputusan pemilik produk 4 Oktober 2026, karena aplikasi melayani banyak sekolah sedangkan disk VPS 40 GB dan tidak ada satupun data yang pernah dibuang. Dari lima sekolah, yang tumbuh paling cepat adalah tabel `jawaban`, sekitar 1,3 GB setahun, sedangkan gambar soal hanya sekitar 0,3 GB setahun.

**Jawaban mentah siswa dibuang sebulan sesudah ujian terakhir satu paket selesai.** Operator boleh menekannya lebih awal dari halaman periksa paket, dan perintah terjadwal menjadi jaringnya supaya paket yang terlupakan tidak menumpuk. Satu pintunya `App\Support\BuangJawabanLama`.

Jawaban mentah hanya dibaca empat hal, dan keempatnya terjadi di tahun yang sama: koreksi esai, sengketa nilai, memperbaiki kunci yang salah, dan analisis butir soal. Nilai dan skor tersimpan di `peserta_ujian`, bukan di `jawaban`, jadi rapor, rekap, dan ekspor tetap utuh.

Dua penjaga yang tidak boleh dilepas. Pertama, jawaban tidak pernah dibuang selama masih ada esai yang belum dikoreksi guru, karena kehilangan jawaban siswa di tengah penilaian tidak bisa dibatalkan. Kedua, `peserta_ujian.soal_terpilih` tidak ikut dibuang, karena pengundi soal menolak mengundi ulang dan mengosongkannya membuat ujian yang dibuka kembali menyajikan soal yang berbeda.

**Angka analisis butir soal sengaja tidak diselamatkan.** Pemilik produk ditawari menyimpan ringkasannya seharga sekitar 200 byte per soal dan memilih tidak. Akibat yang diterima sadar: analisis butir soal jadi jendela sebulan, dan kolom jumlah benar di rekap nilai tidak tersedia untuk ujian yang sudah lewat. Layar rekap mengatakannya dengan satu baris, bukan menampilkan tabel kosong.

**Gambar soal dinamai dari sidik isinya,** bukan nama acak, jadi gambar yang isinya sama persis otomatis jadi satu berkas. Guru matematika menempel gambar rumus yang sama di banyak paket, dan nama acak membuat tiap unggahan jadi berkas baru yang ikut dicadangkan tiap malam. Penyimpanan objek terpisah ditolak karena ada tagihan per GB dan gambar soal bisa jadi kotak kosong di tengah ujian kalau layanannya terganggu.

**Soal yang dikeluarkan dari paket benar benar dihapus,** lewat `App\Support\SoalYatim`. Sejak 19 November 2026 penghapusannya menunggu soal berikutnya dikeluarkan atau penyapu mingguan, supaya tombol Urungkan bisa memasangnya lagi. Dulu hanya kaitannya ke paket yang dilepas, dan baris soalnya tinggal selamanya tanpa terlihat layar manapun sekaligus menahan gambarnya supaya tidak pernah terbuang. Penyapu mingguan menyapu baris soal yatim lebih dulu, baru gambar, dan urutan itu wajib.

**Sekolah yang berhenti berlangganan dihapus manual oleh superadmin,** tanpa tenggang otomatis. Mengarsipkan tetap tidak menghapus apapun dan tetap bisa dibatalkan. Operator sekolah itu sudah bisa mengunduh seluruh datanya sendiri lewat `/operator/unduh-data` sebelum itu, tetapi berkas Excel itu tidak memuat isi `jawaban`, jadi bukan pengganti data yang terhapus.

### 5.5 Pemantau server

Keputusan pemilik produk 21 November 2026. Server ujian mengabari Telegram pemilik aplikasi kalau disk atau RAM hampir habis, CPU sangat sibuk, database mati, penjadwal berhenti, cadangan malam gagal, atau galat aplikasi menumpuk, lalu mengabari lagi saat pulih. Tiap pukul 06.00 ada ringkasan pagi berisi angka yang sama dan jumlah ruang ujian hari itu per sekolah. Isinya hanya angka, tidak pernah nama siswa, soal, atau nilai.

Dari Telegram pemilik aplikasi bisa mengirim empat perintah tetap: status, bersihkan cache, sapu gambar, dan muat ulang PHP. Yang dua terakhir minta balasan YA, dan muat ulang PHP ditolak selama ada ruang ujian berjalan. Tidak ada perintah bebas.

Agen AI di server (Hermes Agent dan 9router) ditanyakan dan ditolak, karena agen dengan akses perintah server bisa membaca soal yang disegel, kunci jawaban, dan nilai, mengirimnya ke penyedia model di luar negeri, dan berebut tenaga dengan siswa di pagi hari ujian. WhatsApp ditunda, Telegram dipakai lebih dulu karena gratis dan bot resminya mudah. Tidak ada proses yang menyala terus: pemeriksaan lewat cron, perintah masuk lewat satu alamat PHP. Pemantau dari luar ke `/up` tetap wajib, karena server yang mati total tidak bisa mengabari dirinya sendiri.

Paket VPS Domainesia ternyata tidak punya snapshot, jadi cadangan rclone ke penyedia lain diganti **cadangan malam ke chat Telegram yang sama**, pilihan pemilik produk karena paling mudah (Google Drive lewat rclone dan unduh manual tidak dipilih). Database utuh tiap malam, gambar hanya yang baru, semuanya dikunci kata sandi sebelum keluar server dan dipotong di bawah batas 50 MB Telegram. Data yang terkunci itu tersimpan di server Telegram di luar negeri, dan itu diterima sadar karena tanpa kata sandinya isinya tidak terbaca.

---

## 6. Teknologi

| Bagian | Pilihan |
| --- | --- |
| Backend | Laravel 13 |
| Tampilan | Inertia dan Vue 3 dalam satu kode program |
| Halaman ujian | Komponen Vue dengan IndexedDB dan service worker |
| Database | PostgreSQL |
| Web server | Nginx dengan PHP-FPM, HTTPS lewat Let's Encrypt |

Halaman guru, operator, dan superadmin memakai Inertia sehingga datanya dikirim bersama halaman. Tidak ada API untuk halaman itu. API hanya untuk mesin ujian dan pengawas.

Sengaja tidak dipakai: Redis, Laravel Octane, arsitektur microservice, antrian pesan, kontainer bertingkat. Antrian dan cache memakai driver database. Kalau pengukuran nanti menunjukkan perlu Redis, menambahkannya hanya soal mengubah satu pengaturan.

---

## 7. Spesifikasi fitur

### 7.1 Akun dan cara masuk

**Siswa** masuk memakai kartu ujian tercetak berisi username dan kata sandi unik hasil acak sistem. Token ruangan tidak dicetak di kartu. Token dipegang pengawas dan ditulis di papan tulis saat sesi dimulai. Sejak 20 November 2026 kartu juga memuat QR yang membuka layar masuk sekolah. QR-nya sama untuk semua kartu dan tidak berisi username maupun kata sandi. Sejak 21 November 2026 kartu tidak lagi memuat pesan sekolah, supaya QR mendapat tempat di samping tanda tangan kepala sekolah.

Pemisahan ini disengaja. Kalau token ikut tercetak, siswa bisa memotret kartunya dan mengirim ke orang lain untuk dikerjakan dari rumah.

Token saja bukan bukti hadir, karena siapapun di ruangan bisa memotret papan tulis dan mengirim tokennya ke teman yang tidak datang. Yang membuktikan kehadiran adalah daftar hadir dari pengawas yang melihat siswanya langsung, keputusan pemilik produk 29 September 2026. Siswa yang belum ditandai hadir ditolak walaupun tokennya benar, dan tidak pernah melihat satu soal pun. Sekolah yang mematikan mode pengawas melepas bukti hadir ini dengan sadar, karena ruangnya terbuka sendiri dengan semua siswa dianggap hadir (bagian 7.14).

**Pengecualian: mengerjakan dari rumah** (keputusan pemilik produk 5 Oktober 2026). Siswa yang sakit atau berhalangan boleh mengerjakan dari rumah, tanpa token dan tanpa pengawas. Pengawas yang pertama tahu kursinya kosong dan melapor lewat daftar hadir, lalu operator yang mengizinkan. Aturan bukti hadir di atas sengaja dilonggarkan untuk siswa itu saja. Guru yang mengawasi lewat video call dan susulan di sekolah saja sudah ditawarkan dan tidak dipilih. Rinciannya di bagian 7.4.

Karena kata sandi dicetak dan dibagikan, sistem tidak punya fitur lupa kata sandi, ganti kata sandi, maupun reset akun siswa. Kartu hilang berarti pengawas mencetak ulang.

**Staf** (operator, guru) masuk memakai identitas dan kata sandi biasa, dengan pembatasan laju berupa jeda yang makin panjang.

**Batas panjang** (keputusan pemilik produk 12 Oktober 2026): username 4 sampai 12 huruf dan kata sandi 8 sampai 20 huruf, satu aturan untuk semua akun termasuk superadmin, di layar masuk dan di semua formulir yang membuat atau mengganti akun. Ketikan berhenti sendiri di batas atas, dan yang terlalu pendek ditolak dengan pesan. Username dan kata sandi buatan sistem sudah masuk batas ini. Akun lama yang username atau kata sandinya di luar batas tidak bisa masuk sampai kata sandinya diganti operator atau superadmin, atau usernamenya diubah operator. Jangan membekukan akun setelah beberapa kali salah, karena itu bisa dipakai menyabotase akun orang lain di pagi hari ujian.

**Alamat masuk tiap sekolah** (keputusan pemilik produk 30 September 2026). Superadmin bisa memberi tiap sekolah alamat sendiri, misalnya namadomain.id/gim. Layar masuk dari alamat itu langsung memakai logo, warna, dan pesan sekolah tersebut, dan pilihan sekolah tidak muncul. Alamatnya ikut tercetak di kartu ujian. Sesudah keluar, orang kembali ke alamat sekolahnya sendiri, karena PC lab dipakai bergantian oleh siswa sekolah yang sama. Pemasangan bersekolah tunggal tidak butuh alamat ini, layar masuk biasa sudah memakai merek sekolahnya. Sejak 9 Desember 2026 alamat ini wajib diisi saat superadmin menambah sekolah, karena begitu sekolahnya lebih dari satu layar masuk biasa menampilkan pilihan sekolah yang terpilih otomatis ke sekolah pertama menurut abjad.

**Username dibuat sistem** (keputusan pemilik produk 3 Oktober 2026). Empat huruf lalu lima angka, misalnya hkrt48217, tanpa simbol dan tanpa huruf yang mirip angka (i, l, o, s, z, b) maupun angka 0 dan 1. NISN siswa tetap disimpan sebagai data, bukan nama masuk. Guru tidak punya nomor induk sejak kolom NIP dibuang di hari yang sama. Tidak ada akun yang masuk dengan NISN. Siswa dan guru yang dibuat sebelum tanggal itu dibuatkan username baru di hari yang sama dengan kata sandi tetap, jadi kartu siswa lama wajib dicetak ulang. Yang mengetik angka saja di layar masuk diberi petunjuk memakai username.

**Impor siswa** lewat satu template Excel berisi NISN, nama, kelas, jurusan, dan agama. Operator boleh mengunggah sampai tiga berkas sekaligus, misalnya satu per jenjang. Sistem membuat akun otomatis beserta username dan kata sandi acak, lalu menyediakan cetak kartu ujian per kelas. Sejak 1 Desember 2026 operator juga bisa mencetak kartu siswa yang dicentang saja di satu kelas, misalnya kartu yang hilang. Sejak 8 Desember 2026 operator juga bisa mengunduh semua siswa tahun ajaran aktif dalam satu berkas Excel berisi jenjang, kelas, nomor absen, NISN, nama, jurusan, agama, username, dan kata sandi, dengan slicer Jenjang, Jurusan, dan Kelas yang tampil di Excel 2013 ke atas. Pekerjaan operator sengaja hanya ini, mapel, dan akun guru.

**Akun guru** (keputusan pemilik produk 3 Oktober 2026) lewat satu berkas Excel berisi nama guru saja, biasanya diisi TU atau operator Dapodik, atau satu per satu dari formulir. Username dan kata sandi dibuat sistem. Operator bisa membuka **tabel akun guru** kapan saja lalu menyimpannya sebagai PDF untuk dibagikan. Ini berarti kata sandi guru disimpan terkunci seperti kata sandi kartu siswa. Pemilik produk memilihnya dengan sadar walaupun siapapun yang memegang tabel itu bisa masuk sebagai guru dan membaca soalnya, jadi tabel itu diperlakukan sebagai dokumen rahasia.

**Kata sandi guru mudah diingat** (keputusan pemilik produk 13 Oktober 2026). Kata sandi guru buatan sistem berupa dua kata sehari hari lalu dua angka, misalnya manggamerah47, baik saat akun dibuat lewat formulir, impor Excel, maupun saat operator menekan Buat kata sandi baru. Kata sandi siswa tetap delapan huruf acak seperti k7m2pq9x, karena dibaca dari kartu. Sesudah operator menekan Buat kata sandi baru, kata sandinya langsung muncul di layar supaya bisa disampaikan ke gurunya, dan tetap tercatat di tabel akun guru.

Guru boleh mengganti kata sandinya sendiri dari halaman Akun saya, tidak wajib. Begitu diganti, kata sandinya tidak lagi terbaca di tabel. HP guru diingat sesudah masuk pertama, jadi kata sandi hanya diketik lagi saat ganti perangkat. Siswa tidak diingat, karena PC lab dipakai bergantian.

Masuk tanpa akun, misalnya hanya mengetik nama atau nama dan kelas, ditolak karena keduanya bukan rahasia dan siswa bisa membuka soal guru lewat situ.

**Siapa mengajar apa dihapus** pada 3 Oktober 2026. Operator tidak lagi memasangkan guru, mapel, dan kelas. Guru memilih mapel dan kelas tujuan sendiri saat membuat paket, lihat bagian 7.3.

**Mapel umum dan mapel jurusan** (keputusan pemilik produk 13 Oktober 2026). Operator menandai tiap mapel sebagai Umum atau Jurusan. Mapel jurusan menyebut satu jurusan yang dipilih dari jurusan di data kelas hasil impor siswa, bukan diketik, supaya mapel DKV pasti cocok dengan kelas X DKV 1. Satu mapel satu jurusan, jadi PKK untuk DKV dan PKK untuk TKJ dibuat dua mapel karena isinya berbeda. Mapel yang tidak ditandai adalah mapel umum.

**Jurusan dan agama menempel di siswa, dan ada mapel agama** (keputusan pemilik produk 13 November 2026). Satu kelas boleh berisi beberapa jurusan, misalnya X TLM/DKV/SPA, jadi jurusan dicatat di tiap siswa, bukan di kelas. Agama juga dicatat di tiap siswa, salah satu dari Islam, Kristen, Katolik, Hindu, Buddha, Khonghucu, lewat kolom AGAMA di template siswa atau formulir Ubah siswa. Operator menandai mapel sebagai Umum, satu Jurusan, atau satu Agama. Mapel umum untuk seluruh kelas. Mapel jurusan dan mapel agama hanya untuk siswa yang jurusan atau agamanya sama persis, dan mereka tetap mengerjakannya di ruang dan jam yang sama dengan teman sekelasnya, hanya soalnya berbeda. Jurusan kelas tetap ada sebagai isi awal jurusan siswa baru di kelas itu.

**Mapel punya jenjang** (keputusan pemilik produk 15 Desember 2026). Operator menandai jenjang tempat mapel itu diajarkan, misalnya Sejarah hanya di Kelas X, lewat centang di formulir mapel, tombol X, XI, XII yang langsung tersimpan di daftar Mata pelajaran, atau kolom JENJANG di template. Semua jenjang adalah bawaannya, jadi mapel yang sudah ada tidak berubah, dan satu mapel paling sedikit satu jenjang. Guru yang memilih Kelas XI tidak melihat mapel Kelas X sama sekali. Paket dan buku nilai yang sudah terlanjur dibuat tetap dipakai walaupun jenjang mapelnya dipersempit sesudahnya.

Satu mapel agama berarti satu agama, jadi sekolah yang memakai satu mapel Pendidikan Agama dan Budi Pekerti untuk semua siswa memecahnya per agama, misalnya Pendidikan Agama Islam dan Budi Pekerti dan Pendidikan Agama Kristen dan Budi Pekerti (keputusan pemilik produk 28 November 2026). Satu mapel untuk semua agama dengan agama dipilih guru saat membuat paket ditawarkan dan tidak dipilih, karena buku nilai satu per mapel per kelas. Mapel bernama agama yang masih Umum bertanda kuning di halaman Mata pelajaran, dan langkah Data induk di beranda operator menyebut siswa yang agamanya masih kosong selama sekolah punya mapel agama, karena siswa itu tidak ikut ujian agama manapun.

Jadwal ujian yang sudah tersusun ikut berubah begitu agama atau jurusan siswa diubah, lihat bagian 7.4 (keputusan pemilik produk 29 November 2026).

### 7.2 Menulis soal

**Soal ditulis langsung di dalam paket ujian.** Bank soal yang harus diisi lebih dulu baru dirakit jadi paket dihapus pada 21 September 2026 karena membingungkan guru.

**Keputusan pemilik produk 29 September 2026: bank soal otomatis.** Satu guru biasanya mengajar mapel yang sama di beberapa jenjang, dan soal UAS kelas X tahun lalu tidak boleh harus diketik ulang. Guru tetap menulis di dalam paket. Dari paket yang masih draf, guru bisa menekan Ambil dari bank lalu memilih soalnya sendiri di paket lain bermapel sama, dipilah per jenjang. Guru tidak pernah wajib mengisi bank lebih dulu.

Tiga aturan bank soal:

1. **Soal disalin, bukan dipakai bersama.** Memperbaiki kunci yang salah mengubah baris soalnya langsung. Kalau satu baris dipakai dua paket, perbaikan di satu paket ikut mengubah kunci paket lain yang nilainya mungkin sudah dirilis.
2. **Hanya soal sendiri.** Guru tidak melihat soal guru lain walaupun mapelnya sama.
3. **Paket tersegel tidak pernah jadi sumber.** Isinya tidak boleh dibaca siapapun sampai ujiannya mulai, termasuk lewat bank.

Soal tetap milik sekolah dan mapel, bukan milik pribadi guru, dengan catatan siapa pembuatnya. Sejak 3 Oktober 2026 guru hanya bisa menyentuh paket yang dia buat sendiri, lewat `paket_ujian.dibuat_oleh`. Guru lain yang mapelnya sama tidak bisa membuka maupun menyunting paket itu. Mata pelajaran soal ikut paketnya, jadi tidak ditanyakan lagi tiap butir.

**Dua jalur input yang setara,** keduanya bermuara ke paket yang sama. Mengetik langsung di halaman paket, atau mengunduh template Excel, mengisinya di rumah tanpa internet, lalu mengunggahnya dari halaman paket itu juga. Jangan sembunyikan unggah template di dalam menu, karena justru itu jalur yang paling banyak dipakai.

**Soal yang sedang diketik tersimpan di perangkat guru** (keputusan pemilik produk 16 Oktober 2026). Soal masuk server saat guru menekan Soal selanjutnya. Sebelum itu, soal yang sedang diketik beserta gambarnya ikut tersimpan di HP atau laptop guru, jadi kembali lagi kalau halamannya tertutup atau HP mati. Menekan Soal selanjutnya saat jaringan mati menulis bahwa soalnya belum terkirim tetapi aman di perangkat, dan guru menekan lagi saat jaringan kembali. Yang disimpan hanya satu soal itu. Menulis beberapa soal saat jaringan mati lalu mengirimnya sendiri ditawarkan dan tidak dipilih. Keluar membuang simpanan itu, supaya soal setengah jadi tidak tertinggal di PC lab yang dipakai bergantian.

**Mengetik soal bentuknya seperti mengisi formulir.** Guru memilih jenis soalnya, dan kolom jawaban muncul menyesuaikan jenis itu. Sesudah satu soal disimpan, lembar berikutnya langsung kosong dan kursor kembali ke kotak pertanyaan, karena guru menulis puluhan soal berturut turut.

**Soal yang sudah disimpan bisa diubah lagi** (keputusan pemilik produk 16 Oktober 2026), selama paketnya masih draf. Guru mengetuk nomornya di papan nomor atau barisnya di daftar soal, lalu formulir berisi soal itu dan tombolnya jadi Simpan perubahan dan Batal. Soal baru yang sedang diketik disisihkan dulu dan kembali utuh sesudahnya. Perubahan yang belum disimpan ditanyakan dulu sebelum dibuang. Soal cerita tetap di ceritanya, karena cerita diatur dari daftar soal (bagian 7.3).

Sejak 21 November 2026 (keputusan pemilik produk) mengetuk nomor soal belum tentu berarti ingin mengubahnya. Judulnya Soal nomor 2, bukan Ubah soal nomor 2, dan tombol Simpan perubahan baru hidup kalau ada yang diubah, dengan tulisan Belum ada yang diubah di sampingnya. Soal yang hanya dibuka tidak menahan Kirim. Kalau ada perubahan lalu guru mengetuk nomor lain, muncul kartu "Perubahan soal 2 belum disimpan." bertombol Kembali dan Simpan. Simpan menyimpan soal 2 lalu membuka nomor yang diketuk, Kembali tetap di soal 2. Tombol Batal tetap menanyakan apakah perubahannya dibuang.

**Soal berhenti di target operator** (keputusan pemilik produk 21 November 2026). Begitu jumlah soal sama dengan target, papan nomor berhenti di nomor terakhir dan formulir soal baru diganti kartu Target tercapai. Soal yang ada tetap bisa diubah lewat papan nomor dan daftar soal, dan formulirnya kembali begitu satu soal dikeluarkan. Salin soal, Ambil dari bank, dan Unggah Excel ikut berhenti. Ambil dari bank dan impor Excel yang melebihi sisa ditolak utuh sampai guru sendiri mengurangi pilihannya, bukan dipotong otomatis. Paket yang sudah lebih karena targetnya diturunkan operator tetap boleh dikirim, hanya tidak bisa bertambah. Paket tanpa target, termasuk ulangan harian, tidak dibatasi. Salin ke jenjang lain juga tidak dibatasi, karena paket asalnya bisa sudah terkunci dan tidak bisa dikurangi.

**Empat template terpisah** yaitu pilihan ganda, pilihan ganda kompleks, PG kategori (sejak 16 November 2026), dan esai. Bukan beberapa sheet dalam satu berkas, karena tab di bawah layar Excel adalah hal yang paling sering tidak disadari guru. Bentuk kolomnya ada di lampiran.

**Impor selalu tiga langkah.** Guru mengunggah sampai tiga berkas sekaligus, misalnya template PG dan esai, sistem menampilkan hasil bacaannya sebagai soal yang sudah jadi, guru memeriksa dan memperbaiki, baru menekan simpan. Impor yang langsung tersimpan diam diam adalah sumber bencana karena kesalahan baru ketahuan saat siswa sudah mengerjakan.

**Pesan kesalahan menunjuk baris.** Bukan "berkas tidak valid" melainkan "baris 14 kunci jawabannya E tapi pilihan E kosong". Semua kesalahan ditampilkan sekaligus, bukan satu per satu.

**Gambar.** Sejak 12 Oktober 2026 (keputusan pemilik produk) guru cukup menempel gambar langsung di template Excel, di baris GAMBAR soalnya, dan sistem mengambilnya sendiri. Gambar yang ditempel di baris CERITA jadi gambar cerita dan tampil di semua soal cerita itu. Karena itu batas berkas template naik dari 2 MB ke 10 MB. Cara lama, menulis nama berkas gambar di GAMBAR lalu mengunggah kumpulan gambarnya terpisah, dihapus di hari yang sama karena dua cara memasukkan gambar membingungkan guru. Nama yang tertulis di GAMBAR tanpa gambar tertempel ditandai di layar periksa dengan perintah menempel gambarnya. Setiap gambar, dari jalur mana pun, dikecilkan otomatis dengan lebar maksimal 800 piksel dan diubah ke format modern. Gambar besar menggemukkan paket soal yang diunduh siswa dan langsung menabrak masalah internet lemot.

**Rumus** (keputusan pemilik produk 5 Oktober 2026, menggantikan aturan bahwa semua rumus ditempel sebagai gambar). Guru cukup menyalin dari Word lalu menempel. Rumus Insert Equation, pangkat, dan indeks diterjemahkan otomatis jadi teks yang terbaca di HP siswa: x², H₂O, √(x+1), ∫₀². Sel Excel yang diformat pangkat atau indeks di template juga terbaca begitu. Guru yang tidak memakai Word menulis rumus lewat tombol Rumus di atas kotak soal, berisi pangkat, indeks, dan simbol yang sering dipakai, dengan cara kerja seperti tombol x² di Word. **Pecahan tampil bertumpuk** (keputusan pemilik produk 19 November 2026, menggantikan pecahan sebaris): di teks soal ditandai `[[atas/bawah]]`, disisipkan lewat tombol Pecahan yang berisi isian Atas dan Bawah, dan tampil bertumpuk di pratinjau, layar siswa, dan layar guru. Pecahan dari rumus Word yang ditempel ikut jadi bertumpuk, kecuali yang di Word memang sebaris atau miring. Di template Excel guru mengetik tanda yang sama. **Rumus lebih lengkap** (keputusan pemilik produk 19 November 2026): pangkat dan indeks apa saja lewat tombol x² dan x₂ yang tetap bekerja seperti di Word, yaitu menyala lalu semua ketikan masuk pangkat sampai ditekan lagi; logaritma ²log 8 dengan basis di kiri atas; integral dan sigma dengan batas bertumpuk; limit dengan x→0 di bawah lim; dan akar bergaris atas. Logaritma, integral, sigma, limit, dan akar punya tombol yang membuka isian seperti Pecahan. Matriks dan rumus bersusun lain tetap lewat gambar, dan gambar bisa langsung ditempel dengan Ctrl+V. Rumus atau gambar yang tidak bisa ikut tertempel, misalnya dari MathType, ditandai di layar supaya kalimat soal tidak bolong tanpa disadari. Soal tetap disimpan sebagai teks biasa, jadi HP siswa tidak mengunduh pustaka rumus apapun. Menuntut guru menulis LaTeX tidak akan berhasil.

**Tempel soal beserta pilihannya** (keputusan pemilik produk 19 November 2026). Guru menyalin satu nomor dari naskah Word, misalnya "1. Hasil 12 × 5 adalah ... A. 50 B. 60 C. 70 Kunci: B", lalu menempelnya di kotak soal. Kalimat soal, tiap pilihan, dan kuncinya terisi sendiri ke kotak masing masing. Ini hanya untuk PG dan PG kompleks, hanya selama kotak pilihan masih kosong, dan penanda pilihan harus berurutan mulai A supaya kalimat biasa tidak ikut terpecah. Di layar yang sama kunci dipilih dengan mengetuk bulatan huruf, kotak soal dan pilihan memanjang mengikuti tulisan, gambar tampil di bawah kalimat soal seperti di HP siswa, dan di laptop Enter pindah ke pilihan berikutnya serta Alt+huruf menjadikan pilihan itu kunci.

**Mengurutkan, menyalin, dan mengurungkan** (keputusan pemilik produk 19 November 2026). Di daftar soal guru menyeret soal atau cerita lewat pegangannya untuk mengubah urutan, dengan aturan yang sama dengan tombol naik dan turun. Tombol Salin membuat salinan soal tepat di bawah aslinya, di cerita yang sama, lalu langsung membukanya di formulir untuk diubah. Mengeluarkan soal tetap ditanyakan dulu, lalu kabar "Soal 5 dikeluarkan" punya tombol Urungkan selama beberapa detik yang memasang soal itu lagi di nomor asalnya. Pilihan yang isinya sama, tanpa peduli huruf besar dan spasi, ditandai dan menahan simpan, di layar maupun lewat Excel.

**Gambar di pilihan jawaban** (keputusan pemilik produk 19 November 2026). Tiap pilihan PG dan PG kompleks boleh punya satu gambar, dengan atau tanpa tulisan, misalnya soal "Bangun mana yang segitiga?" dengan empat gambar bangun. Gambar dipilih lewat ikon gambar di baris pilihan atau ditempel dengan Ctrl+V di kotak pilihannya, dan di template Excel ditempel di baris A sampai E. Di HP siswa gambarnya tampil di dalam tombol pilihan, dan ikon kecil di pojoknya memperbesar gambar tanpa memilih jawaban.

**Versi soal.** Soal yang sudah pernah diujikan tidak boleh ditimpa saat diedit. Sistem membuat baris soal baru yang menunjuk ke soal asalnya lewat `induk_id` dengan `versi` naik satu. Paket ujian lama tetap menunjuk ke baris versi lama. Karena soal dari bank selalu disalin, satu baris soal hanya hidup di satu paket. Satu satunya jalan soal berubah adalah lewat paket yang masih draf, dan paket draf belum pernah diujikan.

Tanpa aturan ini, nilai ujian tahun lalu berubah artinya dan tidak bisa lagi dijelaskan.

**Deteksi duplikat** sederhana berdasarkan hash teks ternormalisasi, disimpan di kolom `sidik_teks`. Saat guru menyimpan soal yang mirip dengan yang sudah ada, tampilkan peringatan tanpa memblokir.

**Soal kembar tidak tersimpan dua kali** (keputusan pemilik produk 19 November 2026). Soal yang isinya sama persis dengan soal di paket yang sama, yaitu teks, gambar, cerita, pilihan, dan kuncinya, tidak disimpan lagi, baik lewat mengetik, impor Excel, maupun Ambil dari bank. Guru mendapat kabar soal itu sudah tersimpan di nomor berapa. Ini menjaga jaringan sekolah yang lemah: balasan simpan yang hilang membuat guru menekan lagi padahal soalnya sudah sampai. Tombol Salin tetap membuat salinan karena memang disengaja.

### 7.3 Paket ujian

Paket adalah tempat soal ditulis. Bank soal hanya jalan pintas untuk menyalin soal lama ke dalamnya, bukan gudang yang harus diisi lebih dulu. Perakitan otomatis dengan aturan bab dan level tetap tidak ada.

**Guru yang membuat paket** (keputusan pemilik produk 3 Oktober 2026, menggantikan keputusan 27 September bahwa operator yang membuat). Guru memilih mapel dari daftar operator, jenis ujian, dan kelas tujuan, lalu menulis soal dan mengajukan. Durasi dan jumlah soal datang dari ketentuan jenis ujian yang ditetapkan operator di awal tahun, dengan durasi menurut jenjang paketnya sejak 17 November 2026 (bagian 7.9), jadi paket baru lahir sudah bertarget dan guru langsung tahu berapa soal yang ditulis, berapa yang dikerjakan siswa, dan berapa yang jadi pengacak. Sejak 22 November 2026 paket baru juga membawa tipe soal yang boleh dipakai (bagian 7.9). Sejak 10 Oktober 2026 paket belum bisa dibuat selama operator belum menetapkan target soal jenis ujian itu (keputusan pemilik produk). Soal dikerjakan siswa yang kosong berarti semua soal, dan durasi boleh menyusul. Operator masih bisa mengubahnya per paket saat memeriksa, kapan saja selama paket belum dikunci, lalu mengunci. Paket tanpa durasi tidak bisa dikunci. Target soal yang dikosongkan operator di paket itu artinya guru menulis sebanyak yang dia mau.

Paket ulangan harian tidak memakai ketentuan operator dan tidak diajukan ke operator, karena gurunya sendiri yang mengunci saat menjadwalkan, lihat bagian 7.12.

**Kelas tujuan dan jenjang paket.** Satu paket boleh untuk beberapa kelas, asal satu jenjang, disimpan di tabel `paket_kelas`. Jenjang paket diisi dari kelas itu. Jenjang tampil di semua daftar paket supaya dua paket satu mapel tidak tertukar, dan bank soal memilah soal lama lewat jenjang paket asalnya.

**Salin ke jenjang lain** (keputusan pemilik produk 17 November 2026). Guru yang mengajar mapel yang sama di beberapa jenjang menulis soal sekali, lalu menekan Salin ke jenjang lain di halaman paketnya. Kartunya menampilkan semua kelas tahun ajaran aktif di jenjang selain jenjang paket itu, dan guru mencentang sendiri kelas yang dia ajar, karena aplikasi tidak mencatat guru mengajar di kelas mana. Tiap jenjang yang dicentang jadi satu paket draf baru dengan mapel dan jenis ujian yang sama, nama terisi sendiri, ketentuan jenis ujian tahun ini, dan salinan semua soal beserta cerita, gambar, urutan, dan soal yang tidak diacak. Soalnya baris baru seperti salinan bank soal, jadi mengubah satu paket tidak mengubah yang lain. Paket draf, diajukan, dan yang ujiannya sudah mulai boleh disalin. Paket yang masih disegel tidak, dan percobaannya tercatat seperti membuka paket terkunci.

**Mapel jurusan hanya untuk kelas jurusannya** (keputusan pemilik produk 13 Oktober 2026). Kalau operator sudah mengisi mapel jurusan, kotak mapel di layar Paket baru dipilah dengan judul Umum lalu satu judul per jurusan. Kalau belum, kotaknya polos seperti biasa. Sejak 5 Desember 2026 (keputusan pemilik produk) guru memilih kelompoknya dulu lewat kartu Mapel untuk berisi Umum, tiap jurusan, dan Agama beserta jumlah kelas dan siswanya, lalu kotak mapel hanya berisi mapel kelompok itu, supaya mapel bernama sama di beberapa jurusan seperti Dasar Program Keahlian tidak salah ambil. Jurusan yang tidak punya siswa atau mapel di jenjang terpilih tetap tampil tetapi memudar dan tidak bisa dipilih. Sejak 15 Desember 2026 kotak mapelnya hanya berisi mapel yang diajarkan di jenjang terpilih, dan Salin ke jenjang lain hanya menawarkan jenjang mapel itu. Begitu jurusannya dipilih, daftar kelas langsung hanya berisi kelas jurusan itu walaupun mapelnya belum dipilih. Memilih mapel jurusan hanya menampilkan kelas jurusan itu sebagai kelas tujuan, dan kelas jurusan lain ditolak walaupun dikirim langsung. Mapel umum tetap untuk semua kelas.

**Kelas tujuan dipilih lewat centang** (keputusan pemilik produk 13 November 2026). Urutannya Jenjang, Mata pelajaran, lalu Kelas. Guru memilih satu jenjang lewat tombol seperti Jenis ujian, lalu semua kelasnya ikut tercentang dan boleh dilepas satu per satu atau dicentang ulang lewat Centang semua. Untuk mapel jurusan dan mapel agama tertulis Hanya siswa DKV atau Hanya siswa Kristen di samping judul Kelas, terisi sendiri dari mapelnya dan tidak bisa diubah guru. Sore hari yang sama jenjang yang semula kotak centang diganti tombol pilih satu, karena kotak centang yang diam diam melepas jenjang lain terbaca seperti boleh lebih dari satu. Kelas tujuan tampil di halaman paket beserta jumlah siswa yang ikut, dan bisa diubah guru bersama nama paketnya selama paket masih draf. Sejak 21 November 2026 (keputusan pemilik produk) mapelnya juga bisa diubah di kartu yang sama selama paket masih draf, dan soal di dalamnya ikut pindah mapel. Jenis ujian tetap tidak bisa diubah sesudah paket dibuat, karena target soal dan durasinya diwarisi dari ketentuan jenis ujian. Sejak hari itu yang ditawarkan adalah kelas yang punya siswa jurusan atau agama itu, dan tiap kelas menyebut jumlahnya, misalnya X TLM/DKV/SPA · 12 siswa DKV. Kelas tanpa siswa yang cocok ditolak walaupun dikirim langsung.

**Nama paket menyebut tujuan kelasnya** (keputusan pemilik produk 28 November 2026). Nama yang terisi sendiri untuk semua kelas yang bisa dituju mapel itu tetap menyebut jenjangnya, ditambah jurusan atau agama mapelnya kalau belum tertulis di nama mapel, misalnya UAS - Dasar Program Keahlian - Kelas X FARMASI. Paket untuk sebagian kelas menyebut nama kelasnya, misalnya UAS - Matematika - X DKV + X SPA, dan lebih dari tiga kelas ditulis dua nama lalu jumlah sisanya. Dulu paket DPK tiap jurusan sama sama tertulis UAS - Dasar Program Keahlian - Kelas X. Paket lama yang namanya masih buatan aplikasi ikut diganti, nama yang diketik guru sendiri dibiarkan.

**Soal pengacak.** Operator menentukan dua angka: berapa soal ditulis guru dan berapa soal dikerjakan siswa, keduanya menghitung semua jenis soal. Kedua angka itu boleh ditetapkan sekali per jenis ujian lewat ketentuan di tabel `periode_setoran` lalu diwarisi tiap paket baru, atau ditulis operator per paket. Kelebihannya jadi pengacak. Tiap siswa mendapat jumlah soal yang sama tetapi kumpulannya diundi sekali saat dia mulai, lalu disimpan di `peserta_ujian.soal_terpilih`. Esai tidak diundi, semua siswa mendapat semua esai. Sejak 23 November 2026 undiannya per tipe soal (keputusan pemilik produk): jatah undian dibagi ke PG, PG kompleks, dan PG kategori sebanding jumlah soal lepas tiap tipe, jadi semua siswa satu paket mendapat campuran tipe yang sama, misalnya 9 PG, 8 PG kompleks, 8 PG kategori dari 10, 10, 10. Dulu satu tumpukan campur, dan satu siswa bisa kebagian soal Benar Salah yang mudah ditebak jauh lebih banyak dari temannya.

**Soal cerita berkelompok.** Guru menulis satu teks induk (bacaan, tabel, atau kasus) lalu menulis beberapa soal yang memakainya. Soal cerita selalu dikerjakan semua siswa seperti esai, tidak diundi, dan selalu tampil berurutan walaupun acak soal menyala. Bacaannya tampil di atas tiap soal kelompoknya.

Sejak 16 Oktober 2026 (keputusan pemilik produk, membatalkan keputusan 3 Oktober yang menulis cerita di formulir tulis soal) soal dihubungkan ke cerita sesudah ditulis. Formulir tulis soal hanya menulis soal lepas. Di daftar soal, guru menekan Buat soal cerita, menulis ceritanya beserta gambar kalau ada, lalu mencentang soal yang memakainya. Tombol Ubah di judul cerita membuka kartu yang sama untuk mengubah teks dan gambarnya, menambah soal yang baru ditulis, atau melepas soal jadi soal lepas lagi. Hanya soal lepas dan anggota cerita itu yang bisa dicentang. Di template Excel ada kolom CERITA, dan baris yang ceritanya sama persis jadi satu kelompok.

Di daftar soal guru, soal satu cerita tampil sebagai satu blok di bawah judul ceritanya dan digeser utuh. Soal yang dimasukkan ke cerita pindah ke blok ceritanya, di tempat anggota pertamanya. Dengan begitu nomor yang dilihat guru selalu sama dengan nomor yang dilihat siswa.

**Soal yang ditahan** (keputusan pemilik produk 30 September 2026, tampilannya diganti 3 Oktober 2026). Guru menekan Pilih soal yang tidak diacak di atas daftar soal. Sebuah kartu terbuka berisi tabel semua soal: kiri nomor urut sekarang dan teks soalnya, kanan kolom Tampil di nomor. Guru mengisi nomor tampil untuk soal yang tidak diacak dan membiarkan kosong soal yang boleh diacak, lalu menekan Simpan. Batal membuang semua perubahan. Satu cerita dicentang dan dipindah sebagai satu kesatuan. Kalau nomor yang diminta tidak bisa dipakai, misalnya dua soal minta nomor yang sama atau nomor itu terpotong cerita, kartu menuliskan nomor jadinya sebelum disimpan. Di daftar soal, soal yang tidak diacak bernomor kuning. Saat acak soal menyala, soal yang ditahan menjadi pembatas: soal lain hanya diacak di antara dua soal yang ditahan. Contoh soal nomor 1 dan 21 ditahan, maka nomor 2 sampai 20 diacak di antara mereka sendiri. Soal yang ditahan selalu dikerjakan semua siswa dan tidak ikut diundi. Kalau ada soal pengacak, soal yang ditahan di tengah bisa maju beberapa nomor sebanyak soal pengacak di atasnya yang tidak diterima siswa itu. Yang ditahan di paling atas dan paling bawah tetap persis.

**Bobot dihitung otomatis** saat operator mengunci paket. Tiap esai bernilai 10, dan guru tidak menulis skor tertinggi saat membuat soal karena skor esai siswa diisi guru sesudah ujian dikumpulkan, nol sampai sepuluh (keputusan pemilik produk 12 Oktober 2026, menggantikan skor tertinggi yang ditulis guru per soal esai). Sisa dari 100 dibagi ke soal pilihan yang dikerjakan satu siswa menurut tipenya, dengan perbandingan PG kategori 1, PG 2, PG kompleks 3 (keputusan pemilik produk 23 November 2026, menggantikan bagi rata). Contoh: tanpa esai, tiap siswa mendapat 9 PG, 8 PG kompleks, 8 PG kategori, jadi 9×2 + 8×3 + 8×1 = 50 bagian dan satu bagian 2 poin: PG 4, PG kompleks 6, PG kategori 2, total 100. Angkanya selalu dihitung ulang dari jumlah soal tiap tipe dan jumlah dikerjakan saat itu, jadi ikut berubah kalau operator mengubah ketentuan kemudian hari, kecuali untuk paket yang sudah punya peserta. Halaman paket guru dan Periksa paket operator menampilkan poin tiap tipe beserta nilai maksimal 100. Esai di paket lama yang sudah bernilai lain tidak diubah. Paket tidak bisa dikunci kalau soalnya kurang dari yang dikerjakan siswa, atau esainya sudah bernilai 100 atau lebih, yaitu sepuluh esai atau lebih padahal masih ada soal lain.

Bobot disimpan di `paket_soal` dan tidak dibaca ulang dari baris soalnya. Mengubah bobot setelahnya tidak boleh mengubah nilai ujian yang sudah berjalan.

**Menghapus paket.** Guru boleh menghapus paket draf miliknya yang belum dipakai siswa. Operator boleh menghapus paket apapun, termasuk yang sudah dikunci dan sudah diujikan (keputusan pemilik produk 5 Oktober 2026, menggantikan keputusan 27 September bahwa paket seperti itu tidak bisa dihapus siapapun). Peserta beserta jawaban, nilai, dan rekapnya ikut terhapus dan tidak bisa dibatalkan, jadi layar menyebut jumlah soal dan pesertanya sebelum operator menekan Hapus. Satu satunya yang menahan adalah masih ada siswa yang sedang mengerjakan paket itu. Sesi ujiannya tidak ikut terhapus, karena satu ruang boleh berisi siswa dari beberapa paket. Soal di dalamnya ikut terhapus, kecuali yang masih dipakai paket lain.

**KKM per paket diisi guru** (keputusan pemilik produk 8 Desember 2026). Isiannya di Paket baru, kartu Ubah mapel dan kelas, dan kartu ringkasan Rekap nilai, boleh dikosongkan, dan tetap bisa diubah sesudah paket dikirim karena KKM tidak mengubah nilai. Gunanya hanya menghitung siswa di bawah KKM di beranda guru. Nilai di rekap, cetak, dan Excel tidak diberi warna lulus atau tidak lulus.

**Status paket** yaitu draf, diajukan, terkunci, selesai. Guru membuat, mengisi, dan mengajukan, operator mengatur, memeriksa, lalu mengunci. Paket yang sudah dikunci dan sudah dipakai satu siswa tidak bisa diubah isinya sama sekali.

Kalau guru boleh mengedit soal di tengah ujian, nilai siswa nomor satu dan siswa nomor tiga puluh tidak lagi sebanding dan seluruh hasil ujian kehilangan arti.

**Aturan paket** diatur operator, yaitu durasi menit, soal ditulis guru, soal dikerjakan siswa, acak soal, dan apakah siswa boleh melihat nilai setelah dirilis. Urutan pilihan jawaban selalu diacak dan tidak bisa dimatikan, sesuai bagian 16. Guru bisa menahan pilihan tertentu di posisinya lewat tanda gembok, misalnya "Semua jawaban benar" tetap di E, dan pilihan lain tetap diacak di antara tempat yang tersisa.

### 7.4 Sesi dan penempatan peserta

Bagian ini tentang UTS dan UAS. Ulangan harian dijadwalkan gurunya sendiri, satu kelas satu ruang, lihat bagian 7.12.

Sesi ujian berarti **satu ruang pada satu waktu**, bukan satu kelas. Siswa kebanyakan ujian di kelasnya sendiri, tetapi kadang dua kelas kecil digabung satu ruang, dan mapel jurusan atau agama bisa mempertemukan beberapa paket di ruang yang sama (keputusan pemilik produk 21 November 2026).

**Nomor sesi** adalah urutan jam mulai di hari yang sama (keputusan pemilik produk 16 November 2026): semua ruang yang mulai 07.30 Sesi 1, yang mulai 10.00 Sesi 2. Ruang ulangan harian tidak dihitung dan tidak bernomor. **Sejak 29 November 2026 nomor sesi tidak ditulis di layar maupun kertas, jamnya saja** (keputusan pemilik produk), misalnya Pukul 07:30, di daftar Jadwal ujian, Jadwalkan ujian, beranda Pengawasan, link pengawas, daftar hadir, Salin semua token, dan Simulasi. Nomornya tetap dihitung untuk mengurutkan. Tombol Buka sesi dan Tutup sesi tetap, karena artinya membuka dan menutup satu ruang. Daftar Jadwal ujian disusun per hari lalu per sesi (keputusan pemilik produk 27 November 2026): sesi, jam, dan mapel ditulis sekali di judul kelompok, tiap ruang satu baris ringkas yang bisa diketuk, hari yang sudah lewat dan sesi yang semua ruangnya ditutup mulai terlipat, ditambah kotak cari ruang atau mapel dan penyaring ruang yang belum ada pengawasnya. Sejak 29 November 2026 tiap hari satu kartu yang mulai terlipat, dan isinya satu tabel sesi per jenjang mengikuti contoh desain pemilik produk, seperti jadwal UAS yang diumumkan sekolah per jenjang. Tiap sesi satu baris berisi nomor sesi, jam, dan lamanya, lalu satu baris per mapel dengan jumlah ruang dan siswa, mapel yang diujikan bersamaan bertitik warna, jeda di antara sesi ikut tertulis, dan Batalkan ada di tiap baris sesi. Sejak sore 29 November 2026 isi tabel tiap jenjang diganti **tabel kelas kali jam** (keputusan pemilik produk, karena jadwal antar kelas sulit dibedakan): tiap kelas satu baris, tiap jam mulai satu kolom, dan selnya berisi mapel dan ruang yang diketuk untuk membuka rincian ruang, seperti jadwal ujian yang ditempel di papan sekolah. Kepala tiap jenjang berpita warna sekolah supaya tabel X, XI, dan XII langsung beda. Di HP tiap kelas satu kartu berisi jam yang ada ujiannya. Tabelnya dibuat rapat di hari yang sama atas permintaan pemilik produk: ruang hanya ditulis kalau namanya bukan nama kelas itu, ruang tanpa pengawas cukup titik kuning, kelas yang dibagi ke dua ruang atau dua agama tampil satu baris ringkas yang diketuk untuk melihat bagiannya, dan Batalkan ujian satu tombol di pita tiap jenjang yang menanyakan jam dan ujiannya.

**Siswa satu paket boleh dibagi ke beberapa sesi di ruang yang sama** (keputusan pemilik produk 16 November 2026), misalnya karena perangkat di ruang tidak cukup. Di layar Jadwalkan ujian operator menekan Tambah jam (dulu Tambah sesi), paling banyak empat. Jam sesi berikutnya terisi sendiri dari jam selesai sesi sebelumnya ditambah jeda 30 menit, dan bisa diubah. Siswa dibagi **per kelas utuh**, atau per bagian kalau kelasnya dibagi dua ruang lewat Bagi kelas, dan satu kelas atau satu bagian tidak pernah terpotong di antara dua sesi. Operator bisa memindah kelas atau bagian ke sesi lain. Tiap sesi di tiap ruang jadi jadwal sendiri dengan token dan daftar hadir sendiri. Sesi yang jamnya bertumpuk di ruang yang sama ditolak, juga terhadap jadwal yang sudah tersimpan, ruang lain di jam yang sama boleh, dan semua jadwal tersimpan sekaligus atau tidak satu pun. Siswa yang sudah punya ujian lain di jam yang bertumpuk juga ditolak, kecuali kursinya di ruang yang sudah ditutup memang kosong. **Beberapa mapel dalam sehari tanpa formulir baru** (keputusan pemilik produk 16 November 2026, yang minta tidak menambah kerjaan operator). Sesudah Jadwalkan, formulir yang sama terbuka lagi dengan jam mulai sesudah mapel tadi selesai ditambah 30 menit, dan susunan ruang, kelas yang dibagi dua ruang, serta nama ruang yang diganti operator diambil dari jadwal terakhir tiap kelas, jadi tetap teringat sesudah halaman dimuat ulang dan di perangkat lain (keputusan pemilik produk 28 November 2026). Yang dibaca hanya ujian mapel umum pada jam yang diikuti paling sedikit seperempat kelas, supaya jadwal susulan dan ruang ujian agama atau jurusan tidak dikira susunan ruang kelas itu, dan kelas hanya dibagi dua ruang kalau absen di tiap ruangnya berurutan. Kelas yang menumpang ruang kelas lain tetap di ruang itu walaupun kelas pemilik ruangnya tidak ikut mapel berikutnya, misalnya X SPA di ruang X DKV saat ujian Agama Kristen yang tidak berisi siswa X DKV, supaya siswanya tidak jatuh ke ruang terpisah dengan token sendiri. Siswa yang ujiannya lain di jam yang sama ikut ruang tempat kelasnya sudah ditempatkan operator di jam itu (keputusan pemilik produk 1 Desember 2026): kalau Agama Islam XI sudah dijadwalkan pukul 07:45 dengan XI FARMASI A di ruang X TLM, siswa Kristen XI FARMASI A langsung ditaruh di ruang X TLM saat Agama Kristen dijadwalkan pukul 07:45, dan ikut terbagi dengan batas absen yang sama kalau kelasnya dibagi dua ruang. Ruang kelas di jam itu adalah jadwal yang berisi paling sedikit seperempat kelasnya. Aturan ini hanya untuk jadwal satu jam, dan tidak menimpa pindahan yang sudah dibuat operator. Operator tinggal memilih paket berikutnya, atau kembali ke jadwal kalau sudah selesai.

Karena itu paket ujian menempel di baris peserta, bukan di baris sesi. Siswa DKV dan TKJ bisa duduk di ruang yang sama mengerjakan paket jurusan masing masing, dengan satu token untuk seluruh ruang. Begitu juga siswa Islam dan Kristen di jam ujian agama.

Paket mapel jurusan dan mapel agama hanya menawarkan siswa yang cocok di layar Jadwalkan ujian, dan langkah Peserta dilipat per kelas dengan kotak centang di kepala tiap kelas untuk melepas atau mencentang satu kelas sekaligus. Di rinci jadwal, Pilih semua dan Ambil rentang melewati siswa yang tidak cocok, tetapi siswa itu tetap bisa dicentang sendiri karena ujian susulan itu sah.

**Jadwal ikut agama dan jurusan siswa** (keputusan pemilik produk 29 November 2026). Siswa yang agama atau jurusannya diubah, lewat Ubah siswa, impor yang melengkapi, atau kategori mapel yang diganti, keluar dari daftar hadir ujian agama atau jurusan lamanya dan masuk ujian yang baru di ruang tempat teman sekelasnya duduk. Kalau di kelasnya hanya dia yang seagama, ia tetap di ruangnya dengan soal yang baru, asal ujian itu dijadwalkan di jam yang sama. Kalau tidak ada, ia dikeluarkan dan operator diberi tahu untuk menjadwalkannya. Ruang yang jadi kosong ikut terhapus. Yang diubah hanya siswa yang belum masuk di ruang yang belum dibuka, dan agama atau jurusan yang dikosongkan tidak memindah siapa pun. Tidak ada pengecualian, karena ujian agama siswa selalu sama dengan agamanya. Siswa yang terlanjur diubah sebelum tanggal itu dibetulkan sekali saat pembaruannya dipasang. Ganti kategori mapel yang sudah dijadwalkan ditanyakan dulu, karena bisa memindah ratusan siswa.

Panitia menempatkan peserta secara massal, misalnya ambil 20 siswa pertama kelas XII DKV 1 lalu 15 siswa kelas XII TKJ, dan memilih paket untuk masing masing kelompok. Paket yang kelas tujuannya cocok naik ke atas. Paket untuk kelas lain hanya diperingatkan, bukan dilarang, karena ujian susulan dan kelas gabungan itu sah.

**Jalur utamanya Jadwalkan ujian,** keputusan pemilik produk 4 Oktober 2026. Sekolah berpikir per ujian, bukan per sesi, jadi operator memilih satu paket yang sudah dikunci dan menulis tanggal serta jamnya, lalu siswa kelas tujuan paket itu sudah tercentang semuanya tinggal dikurangi. **Ruang ujian berisi kelas** (keputusan pemilik produk 21 November 2026). Mulanya satu ruang per kelas bernama kelasnya, jadi paket untuk tujuh kelas sekali Jadwalkan menjadi tujuh ruang tanpa mengetik apapun. Tiap kelas punya dropdown ruang di tabel Pembagian kelas (sejak sore 21 November 2026, menggantikan dropdown centang kelas di tiap ruang): memilih ruang XI DKV di baris XI SPA memindahkan XI SPA ke sana, dan memilih ruang XI SPA lagi mengembalikannya. Satu ruang berarti satu token. Ruang yang berisi lebih dari satu kelas bawaannya bernama gabungan dengan kelas pemilik ruang di depan, misalnya X FARMASI A + X FARMASI B, dan kalau lebih dari 50 huruf X FARMASI A + 3 kelas lain (keputusan pemilik produk 27 November 2026). Nama ruang bisa diganti lewat tombol Ganti nama ruang, misalnya Lab Komputer, dan nama itu yang dipakai. **Satu kelas boleh dibagi ke dua ruang** (keputusan pemilik produk 27 November 2026), misalnya X LAYKES A yang terlalu besar untuk satu ruang. Tombol Bagi kelas di samping Ganti nama ruang membuka kartu berisi sakelar Dua ruang per kelas. Absen 1 sampai separuh duduk di ruang pertama dan sisanya di ruang kedua, dan batasnya bisa diubah. Absen adalah urutan daftar kelas di menu Siswa, yaitu nomor absen lalu abjad nama tanpa membedakan huruf besar kalau nomor absennya kosong, dihitung dari seisi kelas, jadi siswa paket agama tetap duduk di ruang teman sekelasnya. Nomor di daftar hadir sama dengan absen ini sejak 30 November 2026, jadi ruang pertama yang dibagi di absen 15 tertulis sampai 15 walaupun satu siswa di baris itu ujian agama lain. Di tabel kedua bagiannya tertulis X LAYKES A (1) dan X LAYKES A (2) dengan dropdown ruangnya masing masing, dan bagian kedua mulanya di ruang baru bernama X LAYKES A (2). Tiap ruang tetap satu jadwal dengan token, daftar hadir, dan pengawasnya sendiri. Aplikasi membuat semua sesinya sekaligus pesertanya. Jam selesai dihitung dari durasi paket, jadi tidak ditanyakan. Kalau ruang dan jamnya sudah dipakai sesi lain, pesertanya menumpang sesi itu, karena satu ruang hanya punya satu token. Siswa yang sudah dijadwalkan untuk paket yang sama ditandai dan tidak ikut tercentang, termasuk lewat Centang semua, supaya kelas yang dibagi dua ruang tidak tergandakan. Server ikut menjaganya sejak 21 November 2026: siswa yang sudah mengerjakan atau masih punya jadwal untuk paket itu dilewati, di Jadwalkan ujian maupun jadwal susulan, supaya tidak ada yang mengerjakan ujian yang sama dua kali. **Sejak 25 November 2026 aturannya per mapel dan jenis ujian, bukan per paket:** siswa yang sudah mengerjakan atau masih punya jadwal UTS Matematika lewat paket A juga dilewati dan ditandai saat dijadwalkan paket UTS Matematika B, karena dulu nilai B menimpa A di rapor. UAS mapel yang sama tetap ujian lain. Siswa yang tidak datang di ruang yang sudah ditutup tetap bisa ikut susulan. **Jadwal susulan satu formulir** (keputusan pemilik produk 3 Desember 2026): operator memilih ujian, siswa yang tidak datang sudah tercentang, menulis ruang dan jam, lalu menyimpan. Siswa yang belum pernah dijadwalkan ikut ditawarkan tanpa tercentang. **Satu ruang susulan boleh berisi beberapa ujian lintas jenjang dan mapel** (keputusan pemilik produk 6 Desember 2026): ujian dicentang lewat tombol jenjang, siswa tiap ujian tampil per kelompok, lalu semuanya tersimpan sekaligus di satu jadwal dengan satu token. Jam selesai ruang ikut ujian terlama. **Sejak 7 Desember 2026 susulan dipilih per jenjang**: operator mengetuk Kelas X, lalu semua siswa Kelas X yang tidak datang beserta semua ujiannya langsung terpilih, satu baris per siswa dengan urutan ujiannya. Siswa atau ujian tertentu bisa dilepas, dan beberapa jenjang boleh dipilih sekaligus. Ujian yang belum punya siswa tidak datang tidak ditawarkan. **Susulan serentak dan langsung lanjut** (keputusan pemilik produk 7 Desember 2026): semua siswa susulan di satu ruang memakai satu jadwal dengan satu token dan mulai bersama. Siswa yang bolong beberapa ujian mengerjakannya satu per satu menurut nomor di barisnya, dan begitu ujian pertamanya dikumpulkan ia langsung mulai ujian berikutnya tanpa menunggu siapa pun dan tanpa mengetik token lagi, lewat tombol Lanjut di layar selesai. Ujian berikutnya tidak bisa dimulai sebelum ujian sebelumnya dikumpulkan, dan tercatat hadir sendiri begitu ujian sebelumnya dikumpulkan. Operator mengisi **jam selesai**, terisi sendiri dari siswa yang paling lama. Siswa boleh memulai ujian berikutnya sampai jam itu dan tetap mendapat waktu penuh, dan jam selesai yang membuat ujian terakhir seorang siswa baru bisa dimulai sesudahnya ditolak. Di papan pantau siswa itu tampil sekali dengan tulisan ujian sesudahnya, dan Buka kembali ditolak selagi ujian lainnya sedang dikerjakan. Ujian yang hanya berisi siswa belum pernah dijadwalkan, biasanya ujian yang belum digelar, tidak ditawarkan. **Rekap siswa yang belum ujian bisa disalin untuk WhatsApp** lewat tombol Salin per jenjang di halaman itu (keputusan pemilik produk 7 Desember 2026): satu nomor per siswa dengan kelasnya, mapel yang belum dikerjakannya menjorok di bawahnya, lalu jumlah siswa dan ujian, untuk dikirim ke guru atau wali kelas sebelum jadwalnya dibuat. **Siswa susulan dari beberapa jenjang boleh satu ruang atau satu ruang per jenjang** (keputusan pemilik produk 7 Desember 2026). Operator memilih Satu ruang (satu token dan satu pengawas untuk semua) atau Per jenjang, yang membuat Ruang Susulan X, Ruang Susulan XI, dan seterusnya di jam yang sama, masing masing dengan token, pengawas, dan daftar hadir sendiri. Nama tiap ruang bisa diganti, jam mulai dan jam selesainya sama untuk semua ruang. Satu pengawas yang memegang dua ruang terpisah tidak dipilih. Membuat ruang kosong lalu memilih pesertanya sendiri tetap ada di bawah halaman itu untuk ruang campuran.

**Satu ruang boleh berisi dua jenjang yang duduk berselang** (keputusan pemilik produk 28 November 2026), misalnya Ruang X DKV berisi X DKV absen 1-15 yang ujian Matematika dan XI DKV absen 1-15 yang ujian Bahasa Indonesia, dengan satu pengawas dan satu token. Operator tetap menjadwalkan satu ujian sekali. Kotak Ruang di tiap baris Pembagian kelas juga menawarkan ruang yang sudah dijadwalkan ujian lain pada jam yang sama dan ruang kelas jenjang lain, dan baris yang ruangnya sudah terjadwal menulis isinya, misalnya Bergabung dengan 15 siswa Matematika. Sesudah Jadwalkan, tombol Jam yang sama mengembalikan jamnya untuk jenjang berikutnya. Ruang yang berisi ujian dengan lama berbeda selesai mengikuti ujian yang paling lama, apapun urutan menjadwalkannya.

**Pembagian ruang seperti papan pengumuman ruang** (keputusan pemilik produk 28 November 2026, cara memindahkan diganti 29 November 2026). Tiap ruang satu baris rapat berisi kelas yang duduk di sana. Operator mengetuk satu atau beberapa kelas, lalu bilah di atas daftar menawarkan Pindahkan atau Keluarkan. Pindahkan membuka satu lembar pilihan ruang yang dipilah Ujian ini (ruang yang dipakai dan ruang kelas ujian ini yang kosong), Sudah dijadwalkan (ruang yang sudah berisi ujian lain pada jam itu, untuk ruang campur jenjang), lalu ruang kelas lain per jenjang, ditambah isian nama ruang seperti Aula. Jadi memindah kelas ke ruang jenjang lain cukup dua ketukan. Keluarkan memindahkan kelas ke Belum dapat ruang, dan selama masih ada kelas di sana Jadwalkan belum bisa ditekan. Nama ruang diganti langsung di barisnya. Tombol Urungkan dan Ulangi (juga Ctrl+Z dan Ctrl+Y) membatalkan atau mengulang perubahan susunan ruang. Kalau ujiannya dibagi beberapa sesi, daftar menampilkan satu sesi sekali, dan lembar Pindahkan punya pilihan sesi tujuan. Di laptop kelas juga bisa diseret dengan tetikus ke ruang lain atau ke Belum dapat ruang, dan kelas yang terpilih ikut terseret semua. Di HP cukup ketuk, karena menyeret dengan jari dinilai ribet. Tombol Tambah kelas di tiap ruang sudah dibuang karena membuat halaman panjang.

**Jadwal yang tertinggal bisa diubah operator** (keputusan pemilik produk 5 Oktober 2026). Paket yang dihapus meninggalkan jadwalnya, karena satu ruang boleh berisi siswa dari beberapa paket. Jadwal yang sudah ditutup tanpa pernah dikerjakan siswa boleh diubah nama, ruang, tanggal, dan jamnya, dan menyimpannya membukanya lagi sebagai jadwal baru yang belum dibuka, sehingga pesertanya bisa diisi lagi dan pengawas membukanya seperti biasa. Jadwal yang sudah pernah dikerjakan siswa dan jadwal yang sedang berjalan tetap tidak bisa diubah. Jadwal tidak ikut terhapus bersama paketnya.

**Jadwal bisa dihapus operator** (keputusan pemilik produk 5 Oktober 2026, beberapa jam sesudah memilih jadwal hanya bisa diubah). Tombolnya di paling bawah halaman rinci jadwal dan selalu lewat pertanyaan yang menyebut nama jadwal dan jumlah siswanya. Siswa yang belum masuk ikut dikeluarkan dari jadwal, akunnya tetap ada. Jadwal yang sudah dikerjakan siswa tidak bisa dihapus karena nilainya ikut hilang. Yang ingin membuangnya menghapus paketnya dulu, lalu jadwal yang jadi kosong itu bisa dihapus. Jadwal yang sedang berjalan juga tidak bisa dihapus, karena tokennya sudah di papan tulis. Tombolnya tetap tampil walaupun tidak bisa dipakai, dengan kalimat alasannya.

**Satu ujian yang terlanjur dijadwalkan bisa dibatalkan sekaligus** (keputusan pemilik produk 27 November 2026). Tombol Batalkan ada di judul tiap sesi pada daftar Jadwal ujian. Yang dibatalkan satu paket pada satu jam di semua ruangnya: siswa paket itu keluar dari jadwal, ruang yang jadi kosong ikut terhapus, dan ruang yang masih berisi siswa mapel lain tetap ada. Sesi yang berisi lebih dari satu paket menanyakan paket mana dulu. Aturan tolaknya sama dengan menghapus satu jadwal, dan berlaku untuk semua ruangnya: kalau satu ruang sudah dikerjakan atau sedang berjalan, tidak ada yang dibatalkan.

**Kelas yang terlanjur dijadwalkan bisa dibagi ke ruang lain sekaligus untuk semua hari** (keputusan pemilik produk 1 Desember 2026). Contohnya X FARMASI A berisi 30 siswa sudah dijadwalkan Senin sampai Jumat di ruangnya sendiri, lalu ternyata ruangnya hanya muat 15. Di halaman rinci jadwal ruang itu operator menekan Bagi kelas, menulis absen terakhir yang tetap di ruang itu dan nama ruang tujuan, misalnya Lab 1, lalu semua jadwal X FARMASI A di ruang itu yang belum dimulai ikut terbagi: absen 16 sampai 30 pindah ke Lab 1 pada jam yang sama. Absennya baris buku absen seisi kelas, sama dengan Bagi kelas di Jadwalkan ujian. Sebelum menyimpan, kartu Bagi kelas menyebut tiap jadwal yang ikut dibagi beserta jumlah siswa yang pindah. Jadwal yang sudah dibuka atau jamnya lewat tidak disentuh. Kalau Lab 1 sudah dijadwalkan di jam itu, siswanya bergabung ke sana dengan satu token. Kalau Lab 1 di salah satu jam sudah dibuka, dipakai ulangan harian, atau jamnya bertumpuk dengan jadwal lain, tidak ada yang dipindah. Ruang yang jadi kosong ikut terhapus. Daftar hadir yang terlanjur dicetak perlu dicetak ulang, nomornya tetap karena dari buku absen.

Sekolah yang mematikan mode pengawas tidak memakai daftar hadir di HP: ruangnya terbuka sendiri 10 menit sebelum mulai, bagian 7.14. Pengawas membuka sesi lewat daftar hadir. Daftarnya mulai kosong dan pengawas mencentang satu per satu siswa yang ada di ruangan, atau lewat Centang semua, keputusan pemilik produk 16 November 2026 yang membalik daftar tercentang semua. Kalau masih ada yang belum dicentang, Buka sesi menanyakan dulu jumlahnya, karena yang belum dicentang tidak bisa masuk. Yang dikirim adalah yang dicentang, jadi siswa yang ditambah operator sesudah daftar di HP pengawas terakhir disegarkan ikut tidak hadir karena belum pernah dilihat pengawas (audit 21 November 2026). Sesudah itu sistem menerbitkan token enam digit. Buka sesi paling cepat 10 menit sebelum jam mulai, untuk pengawas maupun operator, keputusan pemilik produk 21 November 2026. Daftar hadirnya tetap bisa dicentang lebih awal, dan siswa tetap baru bisa mulai tepat di jam mulai. Daftar itu diisi sekali bersama terbitnya token. Siswa yang terlambat, atau yang ditambahkan operator sesudah sesi dibuka, ditandai hadir satu per satu dari papan pantau. Di ruang gabungan daftarnya dipisah per mapel yang diujikan, masing masing dengan hitungan dan Centang semua sendiri, dan tiap siswa menyebut kelasnya (keputusan pemilik produk 18 November 2026). Ruang satu mapel tetap satu daftar walaupun kelasnya lebih dari satu. Lembar kertasnya dicetak operator sebelum ujian dan beredar di ruang selagi pengawas mencentang, lihat bagian 11.4 (keputusan pemilik produk 22 November 2026).

**Hak operator membuka dan menutup ruang** (keputusan pemilik produk 9 Oktober 2026). Pengawas tetap bisa membuka dan menutup ruangnya seperti biasa. Operator mendapat tiga hak tambahan:

1. **Membuka langsung tanpa daftar hadir**, dari beranda Pengawasan, misalnya pengawas Ruang 3 belum datang pukul 07.30. Semua siswanya dianggap hadir. Yang diterima dengan sadar: ruang itu kehilangan bukti hadir, jadi teman di rumah yang menerima foto token bisa ikut masuk. Pengawas yang masih mencentang saat operator membuka diberi tahu centangnya tidak dipakai.
2. **Membuka lagi ruang yang sudah ditutup**, dari papan pantau ruang itu. Contohnya Ruang 3 ditutup pukul 09.30, HP Budi mati dan dia baru datang ke meja operator pukul 09.45. Operator menekan Buka lagi, token baru terbit, Budi dibuka kembali lalu lanjut. Daftar hadir yang lama tetap dipakai, jadi siswa yang tidak dicentang tetap tidak bisa masuk. Kalau jam ruangnya sudah selesai, link pengawas ruang itu berlaku lagi sejam sejak dibuka lagi, lebih lama kalau ada siswa yang waktunya masih berjalan. Pengawas tidak punya tombol ini, sama dengan buka kembali sesudah ruang ditutup di bagian 7.6. Menekan Buka kembali untuk siswa di ruang yang sudah ditutup juga membuka lagi ruangnya. Sesudah jam selesai ruang, yang tertolong hanya siswa yang sudah pernah mulai, karena jam ruang tetap menahan siswa yang belum mulai. Untuk mereka tetap jadwal susulan.
3. **Memulihkan ruang yang salah dipegang atau tidak sengaja ditutup pengawas** (keputusan pemilik produk 30 November 2026). Contohnya Bu Rina salah memilih X FARMASI A lewat link bersama, membuka sesinya, lalu menutupnya, dan Pak Budi yang seharusnya mengawasi ruang itu tidak bisa masuk. Di beranda Pengawasan ruang yang ditutup sebelum jam selesainya berlencana kuning Ditutup lebih awal, dengan tombol Pulihkan ruang yang juga ada di papan pantau. Kalau belum ada siswa yang mulai, ruangnya kembali ke Belum dibuka dan daftar hadirnya kosong lagi, jadi Pak Budi mencentang sendiri lalu Buka sesi. Kalau sudah ada yang mulai, ruangnya dibuka lagi dengan token baru seperti butir 2. Keduanya melepas pengawas lama, kecuali operator mematikan sakelarnya, supaya pengawas yang benar bisa memilih ruang itu lewat link. Ruang yang belum ditutup cukup dilepas pengawasnya lewat tombol Lepas pengawas, tokennya tetap. Ruang ulangan harian tidak dilepas pengawasnya, karena dijaga gurunya sendiri. Ruang yang belum dikerjakan dan jamnya sudah selesai tidak bisa dipulihkan, karena siswanya sudah tidak bisa mulai, jadi tetap jadwal susulan.

**Waktu siswa terlambat**, keputusan pemilik produk 4 Oktober 2026. Siswa yang hadir sejak sesi dibuka selalu mendapat durasi penuh, walaupun mulainya terlambat karena HP bermasalah. Siswa yang datang terlambat dipilihkan pengawas saat ditandai hadir, lewat dua tombol menit misalnya 60 menit sampai jam selesai sesi atau 90 menit penuh. Dua tombol itu hanya muncul kalau durasi penuhnya memang melewati jam sesi. Jam selesai sesi hanya menahan siswa yang belum mulai. Siswa yang sudah mulai tetap bisa mengirim jawaban dan mengumpulkan sampai waktunya sendiri habis, walaupun jam sesi sudah lewat. Siswa yang baru datang sesudah jam selesai ruang ikut jadwal susulan, jadi sesudah jam itu tombol Tandai hadir dan Izinkan dari rumah tidak muncul lagi, supaya daftar hadir tidak menulis Hadir untuk siswa yang tidak mengerjakan. Membiarkannya tetap mengerjakan dengan tanda Terlambat sudah ditawarkan dan tidak dipilih (keputusan pemilik produk 21 November 2026).

**Mengerjakan dari rumah** (keputusan pemilik produk 5 Oktober 2026, alurnya direvisi sore hari yang sama). Yang pertama tahu kursi seorang siswa kosong adalah pengawas ruangnya, bukan operator. Laporannya cukup centang yang dihapus di daftar hadir, tanpa tombol tambahan. Di layar Pengawasan operator lalu muncul pita kuning satu baris, misalnya "1 siswa tidak hadir di ruangnya hari ini", dengan tombol Lihat yang membuka Semua siswa hari ini tersaring ke siswa tidak hadir. Operator memastikan siswa itu memang sakit, lalu menekan Izinkan dari rumah di barisnya. Pengawas yang menekan tombol itu sendiri sudah ditawarkan dan tidak dipilih, karena pengawas tidak tahu siswa itu sakit atau membolos. Pita kuning baru menghitung siswa itu 15 menit sesudah jam mulai, supaya siswa yang hanya terlambat sebentar tidak ikut tersebut (keputusan pemilik produk 22 November 2026). Lencana Tidak hadir dan tombol Izinkan dari rumah sudah ada sejak ruangnya dibuka.

Tombolnya ada untuk siswa yang belum masuk di ruang yang sudah dibuka dan belum ditutup. Untuk siswa yang tidak dicentang ia langsung di kartunya. Untuk siswa yang terlanjur dicentang hadir, misalnya ruangnya dibuka operator langsung dari beranda, ia ada di lembar Bantu, karena centang tidak bisa dihapus sesudah ruang dibuka (keputusan pemilik produk 3 Desember 2026). Sebelum ruang dibuka tidak ada yang bisa diizinkan, karena belum ada yang tahu siapa yang tidak datang. Siswanya tetap tercatat di ruang semula dengan paket yang sama, dan masuk tanpa token.

**Waktunya selalu penuh** sejak ia mulai, walaupun izinnya datang di tengah ujian dan ruangnya selesai lebih dulu. Pilihan menit seperti siswa terlambat dan waktu sampai ruang selesai sudah ditawarkan dan tidak dipilih. Akibatnya teman yang sudah keluar ruangan bisa mengirim jawaban lewat WA, dan itu diterima dengan sadar.

Jadwal yang ditutup lalu dibuka lagi untuk tanggal baru ikut membuang izin dari rumah, karena izinnya diberikan untuk tanggal yang lama.

Nilainya dihitung dan dirilis sama seperti temannya, hanya diberi tanda Dari rumah beserta jumlah keluar halaman di rekap nilai guru dan berkas Excel-nya. Pilihan nilai ditahan sampai guru setuju sudah ditawarkan dan tidak dipilih. Yang diterima dengan sadar: siswa bisa dibantu orang lain, membuka buku, atau memakai HP kedua.

Kalau siswa itu ingin mengerjakan di hari lain, operator membuat jadwal susulan seperti biasa lalu memberi izin yang sama. Sebaiknya dengan paket lain, karena teman yang sudah ujian bisa menceritakan soalnya.

Siswa dicari lewat kepesertaannya, bukan lewat token. Token hanya enam angka acak, dan dua ruang yang berjalan bersamaan di sekolah manapun bisa saja mendapat token yang sama.

**Absen pengawas** dicetak operator dari daftar Jadwal ujian, satu lembar untuk satu hari semua ruang (keputusan pemilik produk 1 Desember 2026). Kop berlogo, judul DAFTAR HADIR PENGAWAS UJIAN, nama ujian beserta tahun pelajaran, lalu hari dan tanggal. Kolomnya NO, WAKTU, PENGAWAS, KELAS, RUANG, MATA PELAJARAN, dan TTD. Satu ruang satu baris selama kelasnya sama, dengan waktu dari jam mulai pertama sampai jam selesai terakhir di ruang itu, misalnya 07:45 - 11:45. Kalau ruang itu dipakai kelas lain di jam berikutnya, kelas itu jadi baris sendiri. Kolom Kelas hanya menulis kelas yang ditempatkan operator di ruang itu, yaitu kelas yang siswanya mengerjakan ujian utama kelasnya di sana (paket yang dikerjakan paling sedikit seperempat siswa kelas itu di jam itu). Siswa yang ujian lain di ruang itu, misalnya satu siswa Kristen, tidak membuat kelasnya ikut tertulis, kecuali ruangnya hanya berisi siswa seperti itu. Baris dikelompokkan per jenjang dengan baris pemisah seperti KELAS X. Kelas yang dibagi lewat Bagi kelas, yaitu siswanya mengerjakan ujian yang sama di lebih dari satu ruang pada jam yang sama, ditulis tebal beserta nomor bagiannya, X FARMASI A (1) dan X FARMASI A (2). Bagian di ruang yang namanya sama dengan kelasnya selalu (1), sisanya menurut nomor absen terkecil. Siswa yang pindah ruang karena mapel lain, misalnya agama, tidak membuat kelasnya bertanda. Waktu, kelas, dan ruang terisi dari jadwal, sedangkan pengawas, mata pelajaran, dan tanda tangan dikosongkan untuk diisi tangan. Ruang ulangan harian tidak ikut. Dicetak di kertas A4 mendatar, satu lembar kalau barisnya masih lega dan paling banyak dua lembar untuk sekitar 45 baris.

### 7.5 Mesin ujian

Bagian tersulit dan paling menentukan. Rinciannya ada di bagian 9.

### 7.6 Tombol buka kembali ujian

Wajib ada, karena tanpanya satu perangkat rusak berarti satu siswa kehilangan ujiannya. Juga satu satunya fitur yang paling mungkin disalahgunakan, karena lewat sini nilai bisa diperbaiki diam diam.

| Keadaan | Siapa yang berwenang |
| --- | --- |
| Belum mengumpulkan, waktu habis karena perangkat mati | Pengawas, selama sesi di ruangannya masih berjalan |
| Sudah menekan kumpulkan | Operator, bukan pengawas |
| Sesi ujian sudah ditutup resmi | Operator saja, dan muncul di laporan akhir |

Pengawas tidak boleh membuka ujian yang sudah dikumpulkan. Pemisahan ini murah dibuat tetapi menutup celah terbesarnya, karena pengawas adalah orang yang paling dekat dengan siswa dan paling mudah ditekan untuk berbaik hati.

**Wajib diisi sebelum tombol jalan:** alasan dipilih dari daftar tetap (perangkat rusak, listrik padam, jaringan bermasalah, salah tekan kumpulkan, lainnya dengan catatan wajib).

**Waktu yang diberikan** (keputusan pemilik produk 9 Oktober 2026, menggantikan pilihan tambahan menit oleh pengawas). Siswa mendapat lagi sisa waktunya saat HP-nya terakhir mengirim jawaban, dihitung dari jam tombol ditekan. HP Budi mati pukul 08.50, waktunya habis 09.00, pengawas membuka pukul 09.05, jadi Budi lanjut sampai 09.15. Siswa yang salah tekan kumpulkan dengan sisa 20 menit mendapat 20 menit lagi. Paling sedikit satu menit. Dulu menit pilihan pengawas ditambahkan ke jam habis yang lama, jadi siswa yang dibuka lima menit sesudah waktunya habis kehilangan lima menit itu.

**Waktu yang tetap dipakai tanpa sinyal tidak dikembalikan** (keputusan pemilik produk 30 November 2026). Budi menyalakan mode pesawat di menit ke-10, tetap mengerjakan sampai waktunya habis, lalu memanggil pengawas. Dulu Buka kembali memberinya 80 menit lagi, jadi hampir dua kali durasi ujian. Sekarang HP mencatat berapa lama halaman ujian tetap berjalan tanpa sinyal, dan saat Budi masuk lagi server hanya mengembalikan waktu ketika halaman ujian tidak berjalan, misalnya HP mati. Budi cukup mendapat satu menit untuk mengirim jawabannya. Menit di tombol dan di catatan tetap menit dari kabar terakhir, karena potongannya baru diketahui saat siswa masuk lagi. Izinkan masuk ulang tidak mengubah waktu, jadi tidak pernah dipotong.

**Hanya untuk siswa yang selesai atau terputus.** Siswa yang HP-nya masih mengirim cukup memakai izinkan masuk ulang. Dulu tombol ini dipakai untuk menambah waktu siswa yang masih mengerjakan, dan HP-nya terputus diam diam tanpa jamnya ikut bertambah.

**Yang dicatat sistem:** siapa yang menekan, kapan persisnya, alasan, menit yang diberikan, dan salinan beku seluruh jawaban siswa pada detik sebelum dibuka. Salinan beku itu yang membuat sengketa bisa diselesaikan.

**Di sisi teknis:** status kembali ke `mengerjakan`, `waktu_selesai` jadi jam sekarang ditambah sisa waktu tadi, dan `token_sesi` baru diterbitkan. Saat siswa masuk lagi dari HP yang sama, `waktu_selesai` dipotong waktu yang tetap dipakai tanpa sinyal, tidak pernah lebih lambat dari waktu tadi dan paling cepat semenit lagi. Token baru wajib supaya perangkat lama yang mungkin masih terbuka di tempat lain tidak ikut hidup kembali.

**Skor esai dikosongkan** (keputusan pemilik produk 11 Oktober 2026). Jawaban esainya bisa berubah sesudah dibuka kembali, jadi guru menilainya ulang sesudah ruangnya ditutup lagi, lihat bagian 7.7. Skor lamanya ikut tersimpan di salinan beku.

**Ruang yang sudah ditutup ikut dibuka lagi** (keputusan pemilik produk 9 Oktober 2026). Ruang 3 ditutup pukul 09.30, Budi datang ke meja operator karena HP-nya mati, operator mencarinya lalu menekan Buka kembali. Ruang 3 langsung dibuka lagi dengan daftar hadir yang lama, dan token barunya tertulis di baris Budi supaya operator bisa menyebutkannya, termasuk dari halaman cari peserta yang tidak menampilkan token. Dulu Budi tidak bisa masuk karena ruangnya tertutup, dan tertahan tanpa nilai kalau operator lupa menekan Buka lagi.

**Batas.** Lebih dari dua kali dalam satu ujian, sistem menolak dan meminta persetujuan operator. Siswa yang ujiannya pernah dibuka kembali diberi penanda kecil di rekap nilai. Kalau nilai sudah dirilis lalu ujian dibuka kembali, nilai lama tidak ditimpa melainkan disimpan, dan nilai baru tercatat sebagai revisi dengan tanggalnya.

**Tidak ada ulang dari nol.** Keputusan pemilik produk 29 September 2026. Menghapus jawaban lalu memulai lagi memberi siswa kesempatan kedua atas soal yang sudah dia lihat, menjadi jalan memperbaiki nilai diam diam, dan menghapus bukti kalau terjadi sengketa. Kebutuhan siswa yang harus bisa lanjut sudah dijawab buka kembali.

### 7.6.1 Kumpulkan atas nama siswa

Keputusan pemilik produk 29 September 2026. Siswa yang sudah selesai menjawab tetapi terlempar dari halaman ujian sebelum menekan kumpulkan cukup bilang ke pengawas atau operator. Dia tidak perlu masuk lagi hanya untuk menekan satu tombol.

| Keadaan | Siapa yang berwenang |
| --- | --- |
| Sesi masih berjalan | Pengawas ruang itu atau operator |
| Sesi sudah ditutup | Operator saja |

Yang dinilai hanya jawaban yang sudah sampai di server. Perangkat mengirim paling cepat tiap 5 detik, jadi sebelum tombol ditekan layar menyebut berapa jawaban yang sudah tersimpan dibanding jumlah soal milik siswa itu, supaya pengawas bisa mencocokkannya dengan siswanya dulu.

Berbeda dengan buka kembali, tombol ini tidak pernah menguntungkan siswa, dan salah tekan bisa dibatalkan operator lewat buka kembali. Karena itu pengawas boleh memakainya. Siapa yang menekan dicatat di baris peserta dan tampil sebagai penanda di papan pantau dan rekap nilai. Sengaja tidak masuk jejak audit, karena jejak audit dikunci pada empat kejadian di bagian 12.

**Tutup sesi mengumpulkan yang tertahan.** Siswa yang perangkatnya mati saat waktunya habis tidak bisa mengumpulkan sendiri lagi, dan tanpa aturan ini dia tertahan tanpa nilai selamanya. Saat sesi ditutup, setiap siswa yang masih mengerjakan dan waktunya sudah lewat lebih dari satu menit ikut dikumpulkan dan dinilai. Satu menit itu kelonggaran yang sama dengan bagian 9.2, supaya kiriman terakhir yang masih di jalan tidak didahului. Siswa yang masih punya sisa waktu, misalnya karena dibuka kembali, dibiarkan lanjut. Kalau ia tidak pernah kembali, penutup otomatis mengumpulkan dan menilainya begitu waktunya lewat, walaupun ruangnya sudah ditutup.

**Tutup sesi menunggu siswa terakhir** (keputusan pemilik produk 1 Desember 2026). Pengawas dan guru baru bisa menekan Tutup sesi sesudah akhir tugas ruang itu, yaitu jam selesai sesi atau waktu siswa terakhirnya kalau ada yang melewati jam sesi, misalnya siswa terlambat yang diberi waktu penuh. Sebelum itu tombolnya mati dengan tulisan Bisa ditutup mulai 09:20. Dulu tombol itu bisa ditekan kapan saja, dan ruang yang tertutup di tengah ujian membuat siswanya tidak bisa masuk lagi. Operator tetap bisa menutup kapan saja. Tidak ada pengecualian untuk ruang yang siswanya selesai lebih awal, karena siswa baru bisa mengumpulkan sepuluh menit sebelum waktunya habis.

**Sesi yang lupa ditutup ditutup sendiri** (keputusan pemilik produk 5 Oktober 2026). Sejam sesudah akhir tugas ruang itu lewat, yaitu jam selesai sesi atau waktu siswa terakhirnya kalau ada yang melewati jam sesi, sesi yang masih berjalan ditutup dengan aturan yang sama persis dengan tombol Tutup sesi. Jeda sejam memberi pengawas kesempatan menekan buka kembali, karena sesudah sesi ditutup wewenang itu tinggal milik operator. Sesi yang tidak pernah dibuka tidak disentuh. Tanpa ini siswa yang perangkatnya mati tertahan tanpa nilai selamanya kalau pengawas lupa, dan sesinya tidak terlihat lagi di beranda papan pantau begitu harinya lewat. Operator tetap bisa membuka papan pantau sesi manapun dari halaman rinci sesi. Ruang yang dibuka lagi operator sesudah jam sesi dipegang pengawasnya sejam sejak dibuka lagi, lalu mendapat jeda sejam yang sama sebelum ditutup sendiri. Sejak 13 November 2026 penutupnya diperiksa tiap menit, bukan tiap jam, dan selama jeda sejam itu daftar jadwal dan beranda Pengawasan menulis **Waktu habis**, bukan Sedang berjalan (keputusan pemilik produk sesudah ruang yang selesai 15.15 masih tertulis berjalan pukul 22.12).

### 7.7 Jenis soal dan penilaian

| Jenis | Tahap | Cara menilai |
| --- | --- | --- |
| Pilihan ganda | 1 | Otomatis. Benar dapat bobot penuh, salah dan kosong dapat nol |
| Esai | 1 | Guru pembuat soal memberi skor nol sampai sepuluh sesudah ujian dikumpulkan |
| Pilihan ganda kompleks | 2 | Proporsional. Bobot dikali benar dipilih, dibagi jumlah kunci ditambah salah dipilih. Centang salah memperkecil poin tetapi tidak menghapus centang benar, dan asal centang semua tidak pernah dapat penuh (keputusan pemilik produk 16 November 2026) |
| PG kategori | 16 November 2026 | Otomatis, sama dengan pilihan ganda. Satu soal satu pernyataan, dijawab Benar atau Salah |
| Menjodohkan | Ditunda | Antarmuka geser di layar HP menyiksa |
| Isian singkat | Ditunda | Pencocokan teks rawan sengketa |

**Penilaian PG kompleks terbaca guru** (keputusan pemilik produk 13 Desember 2026). Saat menulis soal ada tombol kecil Cara menilai yang membuka contoh dari kunci soal itu sendiri, misalnya kunci A, C, E: memilih A saja dapat 1/3, ditambah satu pilihan salah dapat 3/4. Lembar jawaban menulis asal skornya ("Memilih 2 dari 3 kunci · 1 pilihan salah · Skor 3 dari 6"), rekap nilai, daftar nilai cetak, dan Excel memisah PG kompleks jadi Benar, Sebagian, dan Salah, dan analisis soal menulis jumlah yang benar penuh dan yang sebagian.

**PG kategori** (keputusan pemilik produk 16 November 2026). Satu soal berisi satu pernyataan, dan pilihannya selalu Benar lalu Salah. Guru tidak bisa mengganti tulisannya, dan urutannya tidak diacak supaya siswa tidak salah tekan. Urutan soalnya tetap diacak seperti biasa. Di HP siswa bentuknya sama dengan pilihan ganda, A Benar dan B Salah bertumpuk. Bobotnya separuh soal PG dan sepertiga PG kompleks, karena peluang menebaknya separuh (keputusan pemilik produk 23 November 2026, membatalkan bobot yang sama dengan soal pilihan lain). Beberapa pernyataan dari satu bacaan dikelompokkan lewat soal cerita (bagian 7.3). Satu soal berisi beberapa pernyataan seperti AKM ditawarkan dan tidak dipilih.

Tidak ada sistem nilai minus. Penalti untuk jawaban salah membingungkan siswa dan orang tua, dan manfaatnya tidak sepadan.

**Nilai akhir** = (total skor diperoleh / total bobot maksimal) × 100. Satu rumus untuk semua ujian. Guru tidak diberi pengaturan untuk mengubahnya. Yang dihitung hanya soal yang benar benar diterima siswa itu, bukan seluruh soal paket termasuk pengacak.

**Koreksi esai per soal, bukan per siswa.** Guru membuka soal nomor lima lalu melihat 200 jawaban berturut turut. Lebih cepat dan hasilnya lebih konsisten karena standar penilaian tidak bergeser di tengah jalan. Nama siswa disembunyikan saat koreksi untuk mengurangi bias.

Karena yang mengoreksi adalah guru pembuat soalnya sendiri, tidak perlu kolom panduan jawaban di template maupun di aplikasi.

**Esai dinilai sesudah ujian selesai** (keputusan pemilik produk 11 Oktober 2026). Selesai berarti semua ruang yang memakai paket itu sudah ditutup, termasuk ruang susulan, dan tidak ada lagi siswa yang mengerjakan. Selama ujian berjalan siswa masih bisa mengubah jawabannya, dan skor yang diberi lebih awal tetap menempel di jawaban yang sudah berubah. Ruang yang jamnya sudah lewat tanpa pernah dibuka tidak ditunggu, karena siswa di sana sudah tidak bisa masuk. Daftar Hasil menyebut ruang mana yang belum ditutup.

**Lembar jawaban per siswa untuk sengketa nilai** (keputusan pemilik produk 11 Oktober 2026). Budi protes nilainya 60, guru membuka rekap nilai lalu menekan Lihat jawaban di baris Budi. Satu halaman berisi semua soal yang diterima Budi dengan pilihan yang dia pilih, kuncinya, dan benar salahnya, lalu jawaban esainya. Skor esai bisa diganti di halaman itu, dengan aturan yang sama dengan layar koreksi esai, termasuk catatan permanen kalau nilainya sudah dirilis. Nama siswa tampil di sini karena guru sedang menjawab protes siswa itu sendiri. Koreksi rutin tetap per soal dengan nama tersembunyi. Lembar ini ikut disegel sampai ujian mulai, dan tidak bisa dibuka lagi sesudah jawaban mentahnya dibuang sebulan sesudah ujian (bagian 5.4).

**Rilis nilai.** Nilai tidak muncul otomatis ke siswa. Sebelum dirilis, siswa hanya melihat keterangan bahwa jawaban sudah tersimpan. Tombol rilis dipegang guru atau operator. **Rilis menunggu ujiannya selesai, termasuk ruang susulan** (25 November 2026), sama dengan daftar nilai cetak, karena dulu paket tanpa esai bisa dirilis selagi ruang susulan belum mulai. Siswa susulan atau siswa yang dibuka kembali, yang mengumpulkan sesudah rilis pertama, dirilis lewat tombol Rilis yang sama, karena tombolnya tetap ada selama masih ada siswa yang belum dirilis. Sesudah dirilis pun siswa hanya melihat nilainya kalau operator mengizinkan lewat aturan paket di bagian 7.3, dan angkanya tidak dikirim ke perangkat siswa kalau tidak diizinkan. Nilai dari ujian sebelumnya di tahun ajaran aktif tampil di beranda siswa di bawah ujian hari ini, terbaru di atas, berupa nilainya saja tanpa jumlah benar, karena jawaban mentahnya dibuang sebulan sesudah ujian.

### 7.8 Laporan

**Siswa** hanya melihat nilainya sendiri beserta jumlah benar dari total. Peringkat kelas tidak ditampilkan.

**Rekap nilai untuk guru** berupa tabel nama siswa, nilai akhir, jumlah benar, lama pengerjaan, dan penanda kalau ujiannya pernah dibuka kembali, ditambah tombol ekspor.

**Daftar nilai cetak** (keputusan pemilik produk 16 Oktober 2026). Dari rekap nilai guru bisa mencetak daftar nilai untuk wali kelas, bentuknya seperti daftar hadir: kop sekolah, satu kelas satu lembar, kolom Nomor, NISN, Nama, Benar, Nilai, dan Keterangan, lalu jumlah siswa, yang mengikuti ujian, yang tidak, rata rata nilai kelas, dan tanda tangan guru mata pelajaran. Urut nama, tanpa nilai tertinggi atau terendah. Tombolnya mati sampai ujiannya selesai, termasuk ruang susulan, dan semua esai sudah diberi skor, supaya lembar yang beredar tidak pernah berisi nilai yang masih bisa berubah.

**Benar dan Salah per tipe soal** (keputusan pemilik produk 13 Desember 2026). Kalau paket berisi lebih dari satu tipe soal, rekap nilai guru, daftar nilai cetak, dan Excel rekap nilai menulis Benar dan Salah untuk tiap tipe yang ada (PG, PG kompleks, PG kategori), di samping Benar dan Salah semua soal yang tetap ada. Esai ditulis jumlah skornya dari skor tertingginya, misalnya 24 dari 30. Benar berarti skor penuh, dan Salah adalah soal tipe itu yang diterima siswa dikurangi yang benar, jadi soal yang dikosongkan ikut salah. Lembar cetak tetap A4 tegak dengan judul kolom dua baris.

**Hasil ujian untuk operator** (keputusan pemilik produk 3 Desember 2026). Operator mengumpulkan nilai seluruh sekolah tanpa meminta guru satu per satu, lewat menu Hasil ujian. Halamannya per jenjang lewat tombol X, XI, XII, berisi paket UTS atau UAS yang sudah disetujui di tahun ajaran aktif, dipilah Perlu diselesaikan dan Lengkap, dengan guru, jumlah siswa yang mengumpulkan, dan keadaannya: Belum ujian, Ujian belum selesai, sekian esai belum dikoreksi, atau Lengkap. Berkas Excel-nya berupa leger, diunduh untuk semua jenjang atau satu jenjang: lembar Ringkasan berisi keadaan tiap mapel per jenjang, lalu satu lembar per jenjang berisi satu tabel per kelas seperti buku leger, dengan kolom Nomor, NISN, Nama, satu kolom per mapel kelas itu, dan Catatan, lalu rata rata kelas (keputusan pemilik produk 3 Desember 2026, menggantikan satu lembar per paket di pagi yang sama). Semua mapel agama jadi satu kolom Pendidikan Agama. Berkasnya boleh diunduh sebelum semua nilai lengkap, dan sel tanpa angka menyebut sebabnya: Menunggu (esai belum dikoreksi), Tidak ikut, Belum ujian, Belum jadwal, atau strip untuk mapel yang bukan milik siswa itu. Siswa yang ikut susulan punya satu sel dengan nilai susulannya. Leger yang sama juga tersedia sebagai laporan resmi untuk dicetak atau disimpan sebagai PDF: satu kelas satu lembar A4 mendatar, tiap lembar berkop surat dengan nama sekolah, dua logo, nama ujian, tahun pelajaran, dan alamat, lalu tanda tangan wali kelas (keputusan pemilik produk 3 Desember 2026). Excel dan laporan cetak bisa diambil untuk satu jenjang. Tombol Cetak dan Unduh di baris tiap mapel memberi daftar nilai dan Excel rekap nilai yang sama persis dengan yang dicetak dan diunduh guru untuk paket itu (keputusan pemilik produk 7 Desember 2026). Operator boleh mengambilnya kapan saja sesudah paket diujikan, walau ujiannya belum selesai atau esainya belum dikoreksi, sedangkan guru tetap menunggu sampai lengkap. Ulangan harian tidak ikut, sesuai bagian 7.12.

Rapor wali kelas yang memakai nilai ini ada di bagian 7.11.

Bentuk berkas ekspor harus persis mengikuti format impor e-Rapor Kemendikdasmen yang dipakai sekolah. Berkas templatenya belum tersedia dan harus diminta ke sekolah sebelum modul ini dikerjakan.

**Analisis butir soal.**

| Ukuran | Rumus | Tafsiran |
| --- | --- | --- |
| Tingkat kesukaran | Jumlah benar dibagi jumlah peserta | >0,70 mudah · 0,30–0,70 sedang · <0,30 sukar |
| Daya beda | Proporsi benar 27% kelompok atas dikurangi proporsi benar 27% kelompok bawah | ≥0,40 sangat baik · 0,30–0,39 baik · 0,20–0,29 revisi · <0,20 buang |
| Efektivitas pengecoh | Persentase pemilih tiap opsi | Pengecoh yang dipilih <5% peserta tidak berfungsi |

Daya beda negatif adalah lampu merah. Artinya siswa yang menguasai materi justru lebih banyak salah, dan penyebabnya hampir selalu kunci jawaban salah atau soal ambigu.

**Penyajian.** Jangan tampilkan angka mentah saja, karena guru bukan ahli statistik. Setiap baris soal menampilkan angkanya, labelnya, dan saran tindakannya berdampingan. Urutkan halaman dari soal yang paling bermasalah, bukan dari nomor satu.

**Peringatan kunci salah otomatis.** Segera setelah ujian selesai dan sebelum nilai dirilis, sistem menandai soal yang daya bedanya negatif atau tingkat kesukarannya di bawah 0,15. Guru memeriksa apakah kuncinya salah ketik. Kalau memang salah, kunci diperbaiki lalu nilai dihitung ulang untuk semua siswa sekaligus dengan pencatatan di jejak audit. Pilihan ganda biasa tetap satu kunci saat diperbaiki, sama dengan saat menulis soal (keputusan pemilik produk 12 Oktober 2026). Kunci tidak bisa diperbaiki lagi sesudah jawaban mentahnya dibuang, karena hitung ulangnya akan membaca jawaban kosong.

**Batas kepercayaan.** Daya beda butuh minimal sekitar 30 peserta. Di bawah itu sembunyikan daya beda dengan keterangan bahwa peserta belum cukup.

**Rekap per bab dihapus** (keputusan pemilik produk 11 Oktober 2026). Guru tidak perlu melihatnya, dan bab sudah tidak ditanyakan di layar menulis soal sejak 21 September 2026.

**Nomor soal.** Setiap kartu analisis menyebut nomor soal sungguhan, sama dengan nomor di lembar jawaban siswa, walaupun kartunya diurutkan menurut masalahnya.

**Rekap nilai mulai urut nomor absen per kelas,** bukan nilai, karena urutan nilai terbaca seperti peringkat. Guru boleh mengurutkan sendiri menurut nama, waktu, atau nilai lewat judul kolom (keputusan pemilik produk 6 Desember 2026), dan nomor di depan tetap nomor absen. Berkas Excel dan cetak daftar nilai tidak berubah.

**Untuk esai** cukup rata rata skor dan sebarannya per soal.

Reliabilitas KR-20 dan Cronbach alpha tidak dibangun.

### 7.9 Papan pantau pengumpulan soal

Kebutuhan operator yang menggantikan tagihan lewat WhatsApp. Tabel guru dikali mapel dengan status sudah atau belum setor beserta tenggatnya.

Satu baris per paket. Targetnya adalah jumlah soal ditulis guru, diwarisi dari ketentuan jenis ujian atau ditulis operator per paket (sejak 27 September 2026, menggantikan satu angka minimal untuk semua guru). Ketentuan itu ditulis operator di halaman ini, satu baris per jenis ujian di tabel `periode_setoran`, berisi tenggat, target soal ditulis, soal dikerjakan siswa, dan durasi. Semuanya berlaku untuk seluruh guru, dan semua tenggat yang terisi tampil, bukan yang pertama saja. Operator boleh mengubah atau menghapus ketentuan satu jenis ujian kapan saja. Menghapus tidak mengubah paket yang sudah ada.

**Tenggat tidak menutup Kirim** (keputusan pemilik produk 20 November 2026). Guru tetap bisa mengirim paket sesudah tenggat lewat, dan paket itu bertanda Terlambat di layar Setoran soal, Paket ujian, dan beranda operator, juga di daftar paket guru. Yang dihitung kiriman pertama, jadi paket yang dikirim tepat waktu lalu dikembalikan operator tidak jadi terlambat saat dikirim ulang. Hari tenggat sendiri masih tepat waktu.

**Durasi boleh berbeda per jenjang** (keputusan pemilik produk 17 November 2026), misalnya UAS Kelas X 45 menit dan Kelas XI 30 menit. Durasi tetap satu isian, dan tombol Beda per jenjang membuka satu isian per jenjang yang punya kelas di tahun ajaran aktif. Jenjang yang dikosongkan ikut durasi umum, begitu juga paket lama yang tidak punya jenjang. Paket baru lahir dengan durasi jenjangnya. Target soal dan soal dikerjakan siswa tetap satu angka untuk semua jenjang. Paket yang sudah ada tidak berubah sampai operator memilih Terapkan, dan Terapkan memberi tiap paket durasi jenjangnya sendiri.

**Ketentuan bisa diterapkan ke paket yang sudah ada** (keputusan pemilik produk 17 November 2026, membatalkan sebagian keputusan 5 Oktober bahwa paket yang sudah mewarisi angkanya tidak ikut berubah). Kalau target soal, soal dikerjakan siswa, atau durasi berubah dan sudah ada paket jenis ujian itu, operator ditanya "Terapkan juga ke 12 paket UAS yang sudah ada?" dengan pilihan Terapkan atau Hanya paket baru. Yang ikut adalah paket draf, diajukan, dan terkunci di tahun ajaran aktif yang belum punya peserta. Paket yang sudah dijadwalkan atau diujikan tidak pernah berubah. Paket yang pernah diatur sendiri lewat Ubah aturan ikut ditimpa. Durasi yang dikosongkan tidak menghapus durasi paket. Paket diajukan atau terkunci yang soalnya jadi kurang dari target baru, atau tidak lagi lolos pemeriksaan kunci, dikembalikan ke guru dengan catatan alasannya. Paket terkunci yang soalnya masih cukup tetap terkunci dan bobotnya dihitung ulang.

**Tipe soal ditentukan operator** (keputusan pemilik produk 22 November 2026). Di formulir ketentuan yang sama operator mencentang tipe soal yang boleh dipakai: Pilihan ganda, PG kompleks, PG kategori, Esai. Bawaannya keempatnya, artinya semua boleh. Tipe yang tidak dicentang tidak bisa dipilih sama sekali: tombolnya tidak ada di layar tulis soal, templatenya tidak ditawarkan di Unggah Excel, berkasnya ditolak, dan soalnya tidak muncul di Ambil dari bank. Tiap tipe yang dicentang wajib ada paling sedikit satu soal sebelum paket bisa dikirim, jadi tipe yang dicentang tidak boleh lebih banyak dari target soal. Jumlah soal tetap satu angka target. Tipe soal hanya berlaku untuk paket yang dibuat sesudahnya dan tidak ikut Terapkan ke paket lama. Paket hasil Salin ke jenjang lain mewarisi tipe jenjang tujuannya, dan soal tipe terlarang yang ikut tersalin menahan Kirim sampai dibuang. Ulangan harian boleh semua tipe.

**Bentuknya papan analitik,** keputusan pemilik produk 4 Oktober 2026. Sejak 5 Oktober 2026 paling atas daftar ketentuan, satu baris per jenis ujian berisi tenggat dan ketiga angkanya, terpisah dari angka pemantauan. Di bawahnya tiga angka yaitu berapa guru yang belum selesai, soal terkumpul dibanding target, dan paket lengkap per jenis ujian, yang hanya tampil kalau sudah ada paket bertarget. Tiap angka ikut menyaring tabel di bawahnya saat diklik, jadi tidak ada angka yang berhenti jadi hiasan. Di bawahnya tabel berkolom guru, mapel, paket, jenis, jenjang, soal, target, kurang, dan keadaan, yang bisa diurutkan lewat judul kolom dan disaring lewat pil keadaan, pil jenis ujian, dan kotak cari. Di HP tabelnya menumpuk jadi kartu per baris.

### 7.10 Tampilan sekolah

Keputusan pemilik produk 30 September 2026. Aplikasi dijual ke sekolah lain, dan tiap sekolah ingin melihat jati dirinya sendiri. Operator mengaturnya lewat menu Tampilan sekolah, dan pengaturannya hanya berlaku untuk sekolahnya sendiri.

| Yang diatur | Tampil di |
| --- | --- |
| Logo | Bilah samping staf, layar masuk, beranda siswa, kartu ujian, daftar hadir |
| Warna | Semua layar, termasuk layar pengerjaan |
| Nama aplikasi | Judul layar masuk dan tab browser. Kosong berarti nama aplikasi dari Pengaturan superadmin, sejak 29 Oktober 2026. Nama sekolah tetap tampil di bawah judul |
| Sebutan UTS dan UAS | Semua tempat yang menampilkan jenis ujian, misalnya PTS dan PAS |
| Petunjuk layar masuk | Di bawah kotak isian layar masuk |
| Tata tertib | Kotak token di beranda siswa, tepat sebelum mulai |
| Pesan sesudah mengumpulkan | Layar selesai |
| Pesan untuk guru | Beranda guru |

Yang sengaja tidak bisa diatur:

- **Isi layar pengerjaan soal.** Layar itu hanya ikut warnanya. Bagian atasnya tetap empat hal sesuai bagian 11.2, dan tidak ada pesan operator yang sampai ke sana.
- **Warna bebas.** Operator memilih dari lima warna yaitu biru, biru tua, nila, ungu, dan plum, yang tulisannya sudah diperiksa terbaca. Hijau, merah, kuning, jingga, dan toska tidak ada karena artinya sudah dipakai: hijau tersimpan, merah bahaya dan terlambat, kuning ragu.
- **Semua tulisan.** Hanya tempat pesan di atas. Mengganti tiap label berarti membongkar puluhan layar, dan membuka jalan merusak kalimat penenang di layar ujian.
- **Jenis huruf, gambar latar, dan ikon tab.** Huruf harus ikut tersimpan di HP untuk layar ujian, dan gambar latar menambah unduhan ratusan siswa di pagi hari ujian.

Empat pesan yang dibaca siswa menolak kata gagal dan error, sesuai bagian 9.7. Pesan untuk guru tidak.

Logo diperkecil sampai sisi terpanjangnya 256 piksel dan disimpan sebagai WebP, dengan latar transparan tetap transparan. SVG tidak diterima karena bisa berisi kode.

Isian yang dikosongkan kembali ke kalimat bawaan. Sebutan ujian hanya mengganti tulisan. Yang tersimpan tetap UTS dan UAS, dan nama paket yang sudah dibuat tidak ikut berubah.

### 7.11 Buku nilai dan rapor

Keputusan pemilik produk 28 Oktober 2026. Wali kelas mencetak rapor siswanya dari aplikasi ini, dan nilai UTS serta UAS masuk ke rapor dengan sendirinya.

Sejak 13 November 2026 buku nilai mapel jurusan dan mapel agama hanya berisi siswa yang cocok, dan rapor tiap siswa hanya memuat mapel yang berlaku untuknya. Rapor siswa Kristen memuat Agama Kristen, bukan Agama Islam dengan nilai kosong. Mapel agama tetap di kelompok Umum. Nilainya juga akan dipindah ke e-Rapor Kemendikdasmen lewat berkas ekspor di bagian 7.8, yang tetap menunggu templatenya.

**Buku nilai.** Satu buku untuk satu mapel di satu kelas pada satu semester, misalnya Matematika XII DKV 1. Guru mengambil sendiri buku nilai mapel yang dia ajar lewat menu Nilai. Satu buku hanya dipegang satu guru. Guru lain yang mencoba mengambil buku yang sama mendapat tulisan siapa pemegangnya. Operator hanya turun tangan kalau ada yang salah ambil, dengan melepaskan buku itu supaya bisa diambil guru yang benar. Nilai di dalamnya tidak hilang. Mapel jurusan hanya untuk kelas jurusan itu dan mapel berjenjang hanya untuk kelas jenjangnya, sama dengan aturan paket ujian.

Isinya:

1. **Nilai harian** dalam beberapa kolom yang dinamai guru, misalnya Harian 1 atau Tugas 1. Nilai harian siswa adalah rata rata semua kolom, dan **kolom yang kosong dihitung nol**.
2. **UTS dan UAS** yang terisi sendiri dari ujian di aplikasi ini, dari paket bermapel sama di tahun ajaran yang sama, siapapun pembuat paketnya. Siswa yang ikut susulan memakai nilai pengumpulan terakhirnya. Nilai yang masih ditahan karena esai belum dikoreksi dianggap kosong. Guru boleh mengetik angka pengganti, misalnya hasil remedial atau susulan di luar aplikasi, dan angka dari aplikasi tetap tercatat dan tampil di sampingnya.
3. **Bobot** harian, UTS, dan UAS ditetapkan guru di tiap buku, jumlahnya 100, bawaannya 40, 30, dan 30. Nilai akhir adalah rata rata berbobot dari bagian yang terisi, dibulatkan. Bagian yang kosong tidak ikut dihitung, jadi buku yang UAS-nya masih kosong tetap bisa dikirim.
4. **Kalimat capaian** yang terisi otomatis. Guru menulis tiga kalimat sekali per buku, untuk nilai di atas batas atas, di antara batas, dan di bawah batas bawah. Batasnya bawaan 85 dan 70 dan boleh diubah guru. Kalimat satu siswa boleh diganti.

**Kirim.** Guru menekan Kirim tengah semester sesudah UTS dan Kirim akhir semester sesudah UAS. Saat dikirim nilai akhir dan kalimat tiap siswa dibekukan, dan rapor hanya membaca salinan beku itu. Sesudah Kirim tengah semester buku tetap bisa diisi karena nilai harian berjalan terus. Sesudah Kirim akhir semester buku terkunci. Wali kelas bisa mengembalikan buku yang sudah dikirim supaya guru memperbaikinya.

**Rapor.** Wali kelas dipilih operator di tiap kelas, di formulir kelas pada layar Siswa. Sejak 16 November 2026, atas keputusan pemilik produk, ada dua jalan lain yang lebih cepat: tabel Atur wali kelas yang memuat semua kelas sekaligus (dari halaman Guru dan papan Rapor), dan kolom WALI KELAS di template guru. Wali kelas melihat semua mapel kelasnya beserta keadaannya, termasuk mapel yang punya paket ujian untuk kelas itu tetapi bukunya belum diambil guru siapapun. Untuk tiap siswa wali kelas mengisi ketidakhadiran (sakit, izin, tanpa keterangan), catatan wali kelas, ekstrakurikuler dengan predikat Sangat baik, Baik, atau Cukup, dan di akhir semester genap keputusan Naik atau Tidak naik, atau Lulus atau Tidak lulus untuk kelas terakhir. Rapor tengah semester dan akhir semester sama bentuk dan alurnya, dan rapor tengah semester memakai nilai harian dan UTS saja.

Rapor baru bisa dicetak kalau semua buku kelas itu sudah dikirim untuk jenis rapornya dan tidak ada mapel yang belum dipegang. Bentuknya format umum Kurikulum Merdeka: identitas siswa beserta fase, tabel mapel umum lalu kejuruan dengan nilai akhir dan capaian kompetensi, ekstrakurikuler, ketidakhadiran, catatan wali kelas, kenaikan kelas kalau ada, lalu tanda tangan orang tua, wali kelas, dan kepala sekolah. Nama dan NIP kepala sekolah serta kota diisi operator di Pengaturan, dan tanggal rapor tengah dan akhir semester diisi operator di tahun ajaran.

Operator memantau kemajuan rapor semua kelas di satu papan, seperti papan setoran soal.

Yang sengaja tidak dibuat: siswa dan orang tua tidak melihat rapor di aplikasi, rapor hanya dicetak. Nilai harian tidak bisa diunggah dari Excel. Peringkat kelas tidak ada di rapor.

**Kolom ulangan harian** (30 Oktober 2026). Nilai ulangan harian bagian 7.12 masuk buku nilai sendiri sebagai kolom harian, satu kolom per ulangan, dinamai dari tanggalnya misalnya UH 14 Okt. Kolomnya muncul begitu ada siswa kelas itu yang mengumpulkan. Polanya sama dengan UTS: angka dari ulangan tampil, dan guru boleh mengetik angka pengganti untuk remedial. Siswa yang tidak ikut dihitung nol seperti kolom harian lain. Nama kolomnya boleh diganti, tetapi kolomnya tidak bisa dihapus. **Hanya ulangan buatan pemegang buku yang masuk** (dikerjakan 25 November 2026). Dulu ulangan guru lain bermapel sama ikut masuk, dan esainya yang belum dikoreksi menahan Kirim padahal pemegang buku tidak bisa mengoreksinya. Kolom ulangan guru lain yang terlanjur masuk sebelum itu boleh dihapus, karena tidak dibuat lagi. Buku tidak bisa dikirim selama ada esai ulangan yang belum dikoreksi, karena nilainya akan terhitung nol. Buku yang sudah dikirim akhir semester tidak bertambah kolom.

### 7.12 Ulangan harian

Keputusan pemilik produk 30 Oktober 2026. Ulangan harian diadakan guru di jam pelajarannya sendiri, di kelasnya sendiri, dan guru itu sendiri yang menjaga. Karena sekitar sebulan sekali per mapel, jalurnya dibuat pendek dan tidak melewati operator. Kalau lewat operator seperti UTS, operator harus mengunci dan menjadwalkan ratusan paket tiap bulan.

1. **Membuat paket.** Guru memilih jenis Ulangan harian di layar Paket baru. Tidak ada ketentuan operator: tanpa target soal, semua soal dikerjakan siswa, dan tidak ada tenggat setoran. Soal ditulis seperti biasa, termasuk lewat bank soal dan template Excel. Tombol Kirim ke operator diganti Jadwalkan.
2. **Menjadwalkan.** Satu jadwal untuk satu kelas tujuan: tanggal, jam mulai, dan durasi. Ruangnya kelas itu dan penjaganya guru itu. Jadwal pertama mengunci paketnya dengan pemeriksaan yang sama dengan operator mengunci UTS, termasuk bobot otomatis, dan durasinya tidak bisa diubah lagi. Jadwal berikutnya untuk kelas lain atau untuk susulan. Siswa yang sudah mengumpulkan atau masih punya jadwal yang belum lewat tidak bisa dijadwalkan lagi, sedangkan siswa yang tidak datang di jadwal yang sudah ditutup bisa. Sejak 25 November 2026 kelas yang sudah punya jadwal di jam yang bertumpuk ditolak, bukan hanya yang jam mulainya persis sama, dan siswa yang sudah punya ujian lain di jam itu juga ditolak, sama dengan jadwal operator.
3. **Membatalkan.** Selama token belum dibuka, guru bisa membatalkan jadwalnya. Kalau paket tidak lagi punya jadwal, paketnya kembali draf supaya soal yang salah ketik bisa diperbaiki.
4. **Hari ulangan.** Menu Pengawasan muncul di menu guru pada hari itu. Guru membuka papan pantau, mengisi daftar hadir, dan menerbitkan token, sama seperti pengawas UTS. Wewenangnya juga sama dengan pengawas ruang (bagian 7.6).
5. **Nilai.** Koreksi esai dan rilis lewat layar Hasil seperti biasa. Sakelar Siswa boleh melihat nilai diatur gurunya sendiri di halaman Jadwal. Nilainya masuk buku nilai sendiri, bagian 7.11.

Paket yang sudah dijadwalkan tetap disegel sampai jam ulangan, termasuk bagi gurunya. Halaman Jadwal tidak membawa soal, jadi membukanya tidak tercatat sebagai percobaan membuka paket terkunci.

**Operator tidak melihat ulangan harian** di Paket ujian, Jadwal ujian, Setoran soal, maupun berandanya, dan tidak bisa memakai paketnya atau menumpang ke ruangnya. Ruangnya tetap tampil di Pengawasan pada hari itu, supaya operator bisa menolong siswa, misalnya Buka kembali. Link pengawas tidak bisa dibuat untuk ruang ulangan harian, karena link itu mencopot guru dari ruangnya.

Yang diterima dengan sadar: guru bisa membuka token lebih awal dari jamnya. Siswa tetap baru bisa mulai di jam ulangan, tetapi jadwal itu tidak bisa dibatalkan lagi. Satu paket untuk beberapa kelas di hari yang berjauhan membuat koreksi esai kelas pertama menunggu kelas terakhir selesai, sama dengan UTS. Buat paket per kelas kalau harinya berjauhan.

### 7.13 Simulasi

Keputusan pemilik produk 18 November 2026, untuk gladi bersih dan pelatihan pengawas di tahap 5. Seperti kelas kosong yang dipinjam untuk gladi: bangku, kartu peserta, dan lembar soalnya tiruan, jadi daftar siswa, paket, buku nilai, dan rapor sekolah tidak tersentuh.

1. **Operator membuatnya** dari menu Simulasi di kelompok Data induk, dengan mencentang kelas asli (paling banyak 500 siswa), durasi (5 sampai 120 menit, bawaan 15), jam mulai, dan jam selesai (paling cepat sesudah durasi habis, bawaannya sama dengan durasi, keputusan pemilik produk 30 November 2026). Siswa hanya bisa mulai sebelum jam selesai, dan yang sudah mulai tetap mendapat durasi penuh, sama dengan hari ujian. Isinya sekolah latihan tersendiri: satu operator latihan, satu Guru Latihan, satu akun latihan untuk tiap guru aktif sekolah asli, salinan kelas yang dicentang beserta siswanya dengan nama, NISN, jurusan, dan agama asli tetapi username dan kata sandi khusus latihan (akun asli tidak disentuh dan kartu asli tetap rahasia), satu paket kosong untuk mencoba menulis soal, dan satu ruang per kelas dari jam mulai sampai jam selesai yang dipilih. Sejak 30 November 2026 satu jam saja, keputusan pemilik produk supaya pengawas tidak bingung link mana yang dipakai. Dulu dua jam per kelas. Tiap ruang punya link pengawas sendiri, ditambah link pengawas bersama.
2. **Tiap kelas punya paket UTS Pengetahuan Umum sendiri**, dipegang wali kelasnya di sekolah asli, keputusan pemilik produk 28 November 2026, karena koreksi esai dan rilis nilai hanya milik guru pembuat paket. Kelas tanpa wali dipegang Guru Latihan. Guru yang bukan wali mencoba Paket baru. Tiap paket sebelas soal contoh yang sudah dikunci dan siswa mengerjakan sembilan, jadi ada dua soal pengacak. Isinya mengikuti bentuk soal yang ada sekarang: pilihan ganda, pilihan ganda kompleks, PG kategori, esai, pangkat, dan satu cerita bergambar berisi soal pecahan dan soal berpilihan gambar yang selalu ikut untuk semua siswa.
3. **Yang mencoba orang sungguhan.** Operator dan guru masuk lewat alamat masuk latihan dengan akun latihannya, pengawas membuka link pengawas, dan siswa memakai kartu simulasi yang dicetak operator per kelas. Kartunya berkop sekolah asli, berjudul Kartu peserta simulasi, dan bertanda air SIMULASI. Akun guru dicetak sebagai satu tabel berkop sekolah asli dengan kolom kelas yang lembar jawabannya dipegang. Alurnya sama persis dengan ujian sungguhan: daftar hadir, token, mengerjakan, keluar halaman, pertolongan operator di beranda Pengawasan, tutup sesi, koreksi esai, dan rilis nilai. Operator latihan tidak bisa membuat simulasi dan tidak bisa membayar langganan.
4. **Halaman Simulasi empat tab** sejak 28 November 2026: Gladi (ringkasan dan angka tiap ruang yang menyegar sendiri tiap 30 detik: belum masuk, mengerjakan, terputus, terkunci, selesai), Laporan, Akun dan link, Atur ulang. **Laporan gladi** bisa dicetak dan berisi jumlah siswa yang tidak masuk, sempat terputus, keluar halaman, dan pindah HP, angka tiap ruang beserta rata rata nilainya, lalu daftar siswa yang perlu diperhatikan beserta catatannya: tidak masuk, masuk terlambat lebih dari 5 menit, terputus, keluar halaman, pindah HP, dibuka kembali, dikumpulkan pengawas atau otomatis karena HP tidak mengirim saat waktu habis, dan soal yang tidak dijawab. Gunanya membereskan HP dan jaringan sebelum ujian sungguhan.
5. **Ulangi ujian** membuang semua paket, jadwal, dan jawaban latihan lalu membuat ulang dengan durasi dan jam mulai baru. Akunnya tetap, jadi kartu yang sudah dicetak tetap berlaku. Ulangi juga melengkapi akun guru yang belum ada dan wali kelas yang masih dipegang Guru Latihan, jadi simulasi lama ikut lengkap tanpa kartu siswa baru. Ruangnya mengikuti kelas latihan yang punya siswa. Mengganti kelas yang ikut berarti hapus lalu buat lagi.
6. **Hapus simulasi** menghapus sekolah latihan beserta semua akunnya.

Sekolah latihan tidak pernah muncul di layar masuk sekolah sungguhan, tidak dihitung sebagai pelanggan di layar superadmin, dan tidak bisa dibuka superadmin. Mengarsipkan sekolah ikut mematikan latihannya, dan menghapus sekolah ikut menghapusnya.

Simulasi mengikuti mode pengawas sekolah asli saat dibuat dan saat diulang, supaya gladi bersihnya sama dengan hari ujian sungguhan (bagian 7.14).

Ruang latihan yang salah dipegang atau tidak sengaja ditutup pengawas dipulihkan operator dari tab Gladi, dengan lencana Ditutup lebih awal dan tombol Pulihkan ruang yang sama persis dengan beranda Pengawasan (bagian 7.4, keputusan pemilik produk 30 November 2026).

### 7.14 Ujian tanpa pengawas

Keputusan pemilik produk 27 November 2026, untuk sekolah yang tidak punya cukup pengawas. Operator mematikan **mode pengawas** lewat satu sakelar Ujian dijaga pengawas di menu Pengaturan, berlaku untuk seluruh sekolah sampai dinyalakan lagi. Sakelarnya tetap bisa diganti walaupun masa berlangganan habis, karena biasanya diganti di pagi ujian. Yang ditanyakan dan dipilih: tanpa pengawas tetapi tetap memakai token, satu sakelar untuk seluruh sekolah, siswa yang keluar halaman tetap terkunci lalu dibuka operator, siswa yang mulai telat tetap mendapat waktu penuh, layar Semua siswa hari ini tetap tanpa bunyi, dan tombol Salin semua token untuk grup WA guru. Tanpa pengawas dan tanpa token sama sekali, sakelar per jadwal, dan waktu yang ikut jam ruang ditawarkan dan tidak dipilih.

Selama mode pengawas mati:

1. **Ruang UTS dan UAS terbuka sendiri 10 menit sebelum jam mulai**, jam paling awal Buka sesi, tanpa daftar hadir, jadi semua siswanya dianggap hadir. Ruang tanpa siswa dan ruang yang jam selesainya sudah lewat tidak dibuka. Penutupnya tetap sama, sendiri sejam sesudah jam selesai atau lewat tombol Tutup sesi operator.
2. **Token tetap dipakai.** Beranda Pengawasan operator punya tombol Salin semua token berisi daftar ruang beserta tokennya per sesi, untuk ditempel ke grup WA guru, lalu guru di tiap kelas membacakannya.
3. **Link pengawas per ruang dan link bersama tidak berlaku**, dan halamannya menulis ujian berjalan tanpa pengawas. Akun pengawas yang sudah ada ditolak di papan pantau, tombol pertolongan, dan notifikasi HP. Datanya tidak dihapus, jadi link yang sama berlaku lagi begitu mode pengawas dinyalakan.
4. **Siswa yang keluar halaman tetap terkunci**, dan yang menekan Izinkan lanjut adalah operator, dari papan pantau ruang atau Semua siswa hari ini. Izinkan masuk ulang, Kumpulkan sekarang, dan Buka kembali juga hanya milik operator. Layar siswa menyuruh lapor ke guru di ruangan dan tidak pernah menyebut pengawas.
5. **Daftar hadir kertas** kolom kehadirannya selalu kosong untuk diisi tangan, karena tidak ada yang melihat siapa yang datang.

Ulangan harian tidak ikut, karena dijaga gurunya sendiri (bagian 7.12). Ruang yang sudah berjalan tidak diubah saat sakelar diganti. Mematikan membuat pengawas langsung kehilangan papan pantaunya dan centang yang sudah disimpan tetap dipakai. Menyalakan membuat ruang yang belum dibuka menunggu pengawas lagi.

Yang diterima dengan sadar: ruang tanpa pengawas kehilangan bukti hadir di bagian 7.1, sama dengan Buka sesi langsung milik operator. Teman di rumah yang menerima token lewat WA bisa ikut mengerjakan dengan waktu penuh. Izinkan dari rumah praktis tidak terpakai, karena semua siswa sudah dianggap hadir dan siswa yang sakit cukup diberi token.

### 7.15 Cadangan data sekolah

Keputusan pemilik produk 10 Desember 2026, saat VPS pertama akan berakhir dan menyelamatkan data masih butuh SSH. Menu **Cadangan data** di kelompok Pengaturan operator berisi:

1. **Unduh cadangan.** Satu berkas zip berisi seluruh data sekolah itu: akun, kelas, mapel, soal beserta gambarnya, paket, jadwal, jawaban, nilai, buku nilai, rapor, logo, dan tanda tangan kepala sekolah. Dikunci kata sandi yang diketik operator dua kali. Kata sandi yang lupa berarti berkasnya tidak bisa dibuka siapa pun. Tetap bisa diunduh walaupun masa berlangganan habis.
2. **Pulihkan**, dua langkah: unggah berkas dan kata sandinya, lihat ringkasannya, lalu tekan tahan tombol Pulihkan. Boleh ke sekolah yang masih kosong, misalnya sekolah baru di server baru, **dan** menimpa sekolah yang sudah berisi.
3. **Cadangan sebelum pemulihan terakhir.** Sebelum menimpa, keadaan sekarang dicadangkan otomatis dengan kata sandi yang sama.

Yang ditanyakan dan dipilih: menimpa sekolah berisi juga boleh (hanya sekolah kosong tidak dipilih), dan gembok kata sandi operator (kunci server yang butuh menyalin .env tidak dipilih).

Pengaman menimpa sekolah berisi: berkasnya wajib dibuat server ini untuk sekolah ini, ditolak selama ada ruang ujian berjalan, dan akun operator yang memulihkan tidak ikut tertimpa. Berkas dari server atau sekolah lain hanya boleh ke sekolah kosong, supaya nilai yang diubah di dalam berkas tidak bisa dipulihkan tanpa jejak audit. Catatan audit lama tidak dihapus saat menimpa.

Cadangan ini per sekolah. Cadangan seluruh server tetap urusan pemilik aplikasi (bagian 5.5). Yang tidak ikut: langganan, link pengawas yang sedang berlaku, langganan notifikasi HP pengawas, dan sekolah latihan simulasi. Batas satu berkas 20 MB.

---

## 8. Skema database

Skema lengkap ada di `skema_database.sql`. Tujuh belas tabel.

### Empat keputusan yang menentukan bentuknya

**Pilihan jawaban disimpan sebagai baris di tabel tersendiri, bukan kolom A sampai E.** Jumlah pilihan jadi bebas, pilihan ganda kompleks tidak butuh struktur tambahan, pengacakan jadi sekadar mengurutkan baris, dan penanda jawaban benar berada di kolom yang bisa tidak diambil saat melayani siswa.

**Jawaban siswa disimpan satu baris per soal, bukan satu gumpalan data per siswa.** Gumpalan membuat analisis butir soal mustahil dan sinkronisasi per perubahan tidak mungkin. Volumenya kecil yaitu 25.000 baris per ujian 500 siswa dan di bawah satu juta baris setahun.

**Nomor sekolah ada di setiap tabel inti sejak hari pertama.** Menambahkannya nanti berarti membongkar setiap permintaan data di seluruh aplikasi.

**Sesi adalah ruang, bukan kelas.** Paket ujian menempel di baris peserta.

### Catatan kolom penting

`peserta_ujian.waktu_selesai` disimpan sebagai titik waktu mutlak, bukan dihitung dari waktu mulai ditambah durasi. Kalau dihitung ulang setiap saat, tambahan waktu dari tombol buka kembali akan hilang.

`peserta_ujian.sampai_jam_sesi` menyimpan pilihan pengawas untuk siswa yang datang terlambat sampai siswanya mulai. Benar berarti `waktu_selesai` dipotong ke jam selesai sesi.

`peserta_ujian.dari_rumah` menandai siswa yang diizinkan operator mengerjakan dari rumah. Benar berarti masuk tanpa token. Hanya diisi untuk siswa yang belum masuk di ruang yang sudah dibuka, tercentang maupun tidak, dan dikosongkan lagi kalau jadwalnya dibuka ulang untuk tanggal baru.

`peserta_ujian.jumlah_keluar` adalah berapa kali halaman ujian ditinggalkan, dihitung perangkat. Server selalu menyimpan angka yang terbesar.

`peserta_ujian.jumlah_terputus` adalah berapa kali HP siswa diam lebih dari 2 menit, batas Terputus di papan pantau, lalu berkabar lagi. Dihitung server di kiriman jawaban yang sama tanpa query tambahan, sejak 28 November 2026, untuk Laporan gladi di bagian 7.13. Berlaku semua ujian.

`peserta_ujian.seed_acak` adalah satu angka yang ditetapkan sekali saat siswa mulai. Dari angka itu urutan soal dan pilihan dihasilkan ulang dengan hasil persis sama, tanpa perlu menyimpan seluruh urutan untuk setiap siswa.

`peserta_ujian.soal_terpilih` adalah daftar soal yang diterima siswa itu, juga ditetapkan sekali saat mulai. Berbeda dengan urutan, daftar ini disimpan, karena penilaian, penerimaan jawaban, dan analisis butir harus tahu persis soal mana yang dia terima. Kosong berarti semua soal paket.

`peserta_ujian.token_sesi` membuat aturan satu sesi aktif per akun bekerja. Server menolak token yang bukan yang terbaru.

`jawaban.versi_lokal` adalah penjaga idempoten. Server hanya menerima nilai yang lebih besar dari yang tersimpan.

`jawaban.pilihan_ids` bertipe `bigint[]`. Untuk pilihan ganda isinya satu angka, untuk pilihan ganda kompleks beberapa. Butuh satu cast kecil di Laravel karena larik PostgreSQL tidak dikenali Eloquent secara bawaan.

`created_at` dan `updated_at` sengaja tetap Bahasa Inggris karena itu konvensi Laravel, bukan data domain.

### Indeks

Hanya dua belas dan itu disengaja, karena setiap indeks memperlambat penulisan sedangkan penulisan justru padat saat ujian berlangsung.

### Yang sengaja tidak ada

Tabel sesi login (Laravel punya sendiri), tabel percobaan masuk (pembatasan laju hidup di cache), tabel riwayat kelas siswa (kelas sudah terikat tahun ajaran), tabel target setoran per guru (targetnya kolom di paket_ujian), tabel nilai terpisah (nilai adalah hasil hitung di baris peserta), dan penghapusan lunak di manapun kecuali status arsip pada soal.

---

## 9. Mesin ujian tahan putus

### 9.1 Penyimpanan di perangkat

IndexedDB, bukan localStorage. localStorage hanya muat sekitar 5 MB, menulis ke dalamnya membuat layar tersendat, dan isinya hanya bisa berupa teks sehingga gambar soal tidak bisa ikut.

Yang disimpan: paket soal beserta gambarnya, jawaban siswa, antrian perubahan yang belum terkirim, waktu selesai, selisih jam, dan token sesi. Paket disimpan dalam urutan acak yang sudah ditetapkan untuk siswa itu.

**Kunci jawaban tidak pernah dikirim ke perangkat.** Siswa bisa membuka penyimpanan browser dalam sepuluh detik. Seluruh penilaian hanya terjadi di server.

**Perangkat yang dipakai bergantian** (audit 9 Oktober 2026). PC lab sering dipakai bergantian antar sesi dengan paket yang sama. Isi perangkat menyimpan pemiliknya, dan beranda maupun halaman pengerjaan membuang isi milik siswa lain sebelum menampilkan apapun. Dulu siswa sesi berikutnya ditawari kartu Ada ujian yang belum selesai lalu bisa membuka soal dan jawaban siswa sebelumnya. Teks soal juga dibuang begitu perangkat itu tidak bisa lagi melanjutkan tanpa token, yaitu saat ujiannya berhenti (dikumpulkan dari luar, waktu habis, pindah perangkat) atau saat halaman masuk dibuka sesudah waktunya lewat. Jawaban yang belum terkirim tidak pernah ikut dibuang, kecuali milik siswa lain, sama dengan aturan saat memasukkan token.

### 9.2 Perhitungan waktu

Server menetapkan `waktu_selesai` sebagai titik waktu mutlak lalu mengirimkannya bersama paket soal. Perangkat mencatat selisih antara jam server dan jam perangkat.

Hitung mundur di layar memakai jam perangkat yang sudah dikoreksi selisih itu, jadi mengubah jam HP tidak berpengaruh. Setiap sinkronisasi yang berhasil menghitung ulang selisihnya.

Server menolak jawaban yang stempel waktunya melewati `waktu_selesai`, dengan kelonggaran sekitar satu menit untuk keterlambatan jaringan. Sesudah siswa mulai, yang menentukan hanya `waktu_selesai` miliknya, bukan jam selesai sesi.

**Waktu tetap berjalan meskipun perangkat mati atau offline.** Kalau hitung mundur ikut berhenti saat offline, siswa bisa mematikan WiFi, mencari jawaban dengan santai, lalu menyalakannya lagi.

### 9.3 Sinkronisasi

Yang dikirim hanya perubahan sejak sinkronisasi terakhir yang berhasil. Setiap perubahan membawa `versi_lokal` yang selalu naik, dan server hanya menerima nomor yang lebih besar dari yang tersimpan. Dengan begitu paket yang terkirim dua kali tetap menghasilkan keadaan yang sama.

Jadwalnya setiap 5 detik sejak 18 November 2026 (dulu 20 detik) dan hanya mengirim kalau ada perubahan tertunda atau sudah 10 detik tanpa kabar. Kalau gagal, percobaan berikutnya diberi jeda 5, 10, 20, lalu 40 detik. Ini penting karena saat jaringan sekolah pulih, 500 perangkat akan mencoba mengirim pada detik yang sama.

Keputusan pemilik produk 4 Oktober 2026: setiap jeda ditambah acakan kecil, tidak pernah dikurangi, supaya perangkat yang terputus bersamaan tidak mencoba ulang bersamaan. Denyut biasa jadi 5 sampai 6 detik, jeda gagal ditambah paling banyak separuhnya. Kalau tidak ada perubahan tertunda, perangkat tetap mengirim kabar kosong tiap 10 detik, supaya papan pantau bisa membedakan siswa yang sedang berpikir dari HP yang benar benar terputus.

Keputusan pemilik produk 5 Oktober 2026: setiap kali halaman ujian ditinggalkan, misalnya pindah ke aplikasi lain, perangkat menaikkan satu angka dan mengirimnya bersama kabar berikutnya. Angka yang belum terkirim ikut membuat perangkat mengirim walaupun tidak ada jawaban yang berubah. Sejak 12 November 2026 layar soalnya ikut terkunci sampai pengawas mengizinkan, lihat bagian 11.2.

### 9.4 Aturan konflik

Perangkat yang menang, kecuali dua hal yang selalu milik server yaitu `waktu_selesai` dan status `dikumpulkan`. Jawaban terbaru pasti berada di perangkat siswa.

Begitu server mencatat status `dikumpulkan`, semua perubahan setelah itu ditolak. Tanpa aturan ini siswa bisa mengumpulkan, keluar, lalu membuka lagi dan mengubah jawaban. Ini berlaku juga untuk kiriman yang tiba bersamaan dengan Kumpulkan sekarang dari pengawas atau penutup otomatis: setiap kiriman dari HP memegang baris pesertanya sampai selesai menulis, jadi yang datang belakangan membaca keadaan terbaru (pemeriksaan 19 November 2026).

### 9.5 Pemulihan sesi

| Keadaan | Penanganan |
| --- | --- |
| Halaman dimuat ulang di perangkat sama | Data ditemukan di IndexedDB dan langsung lanjut tanpa menunggu server. Sejak 21 November 2026 HP mengirim satu kabar ke server begitu halaman terbuka, tanpa ditunggu, supaya kunci keluar halaman yang tercatat di server tetapi hilang dari HP langsung terbaca. Sejak 19 November 2026 yang dimaksud adalah tombol Muat ulang di bilah atas layar soal, yang menggambar ulang soal dan langsung mengirim jawaban tanpa meninggalkan halaman. Muat ulang lewat menu browser terhitung keluar halaman, karena HP tidak bisa membedakannya dari menutup browser lalu membuka aplikasi lain. Menarik layar ke bawah tidak memuat ulang halaman ujian |
| Akun dikeluarkan di tengah ujian, misalnya kata sandinya diganti operator | Layar meminta siswa masuk lagi. Soal dan jawaban tetap di perangkat, dan sesudah masuk lagi beranda menawarkan Lanjutkan ujian |
| Pindah perangkat karena HP rusak | Jawaban terakhir diambil dari server. Yang hilang paling banyak beberapa detik terakhir |
| Data browser terhapus | Sama seperti pindah perangkat |
| Keluar dari halaman ujian | Layar soal terkunci sampai pengawas menekan Izinkan lanjut, lalu HP masuk lagi sendiri lewat token ruang yang diingatnya, dalam beberapa detik tanpa memuat ulang. Memuat ulang halaman tetap terkunci, termasuk Chrome yang ditutup paksa lalu dibuka lagi. Keluar yang belum sempat terlapor, misalnya saat jaringan mati atau di layar Ketik token ruang, tetap mengunci sesudah HP masuk lagi dan alarm pengawas berbunyi (sejak 30 November 2026, dulu tercatat tanpa mengunci) |

Untuk dua keadaan terakhir, siswa tidak boleh masuk sendiri. Pengawas harus menekan tombol izinkan masuk ulang.

Kalau siswa memasukkan token lagi di perangkat yang sama, jawaban di perangkat yang belum sempat terkirim tidak dibuang. Untuk tiap soal dipakai yang nomor versinya lebih besar antara salinan di perangkat dan di server.

### 9.6 Saat menekan kumpulkan

Urutannya tidak boleh dibalik. Kirim seluruh jawaban ke server, tunggu konfirmasi berhasil, baru tampilkan layar selesai dan hapus data lokal.

Kalau pengiriman gagal, yang muncul bukan pesan kesalahan melainkan keterangan bahwa jawaban sudah aman tersimpan dan sedang dikirim, dengan tombol coba lagi.

**Tombol kumpulkan baru hidup di 10 menit terakhir** (keputusan pemilik produk 19 November 2026), supaya siswa yang selesai cepat tidak meninggalkan ruangan. Sebelum itu tombolnya mati dengan keterangan kapan hidup. Pengumpulan otomatis di 00:00 dan Kumpulkan sekarang milik pengawas tidak terpengaruh. Satu HP hanya mengirim satu kumpulan pada satu waktu, dan kiriman yang tidak berbalas dilepas sesudah batas tunggu supaya tidak menahan kiriman berikutnya.

**Waktu habis saat jaringan mati** (keputusan pemilik produk 16 Oktober 2026). Begitu hitung mundur sampai 00:00, soal tidak bisa diubah lagi dan layar menulis bahwa jawaban tersimpan di perangkat dan sedang dikirim, jangan tutup halaman ini. Perangkat terus mencoba mengumpulkan dengan jeda yang sama seperti sinkronisasi sampai server menerimanya. Kalau server menolak karena kelonggaran satu menit sudah lewat, jawaban yang belum terkirim tetap di perangkat dan layar menyebut jumlahnya beserta perintah memanggil pengawas. Pengawas menekan Buka kembali, siswa memasukkan token, dan jawaban itu ikut terkirim lewat aturan di bagian 9.5. Dulu perangkat hanya mencoba sekali di detik nol, dan jawaban menit terakhir tertinggal di perangkat tanpa ada yang tahu. Sampai 30 November 2026 siswa juga mendapat lagi sisa waktu sejak perangkatnya terakhir mengirim, padahal ia tetap mengerjakan selama itu, dan ini dulu disebut akibat yang diterima sadar. Sekarang waktu yang tetap dipakai tanpa sinyal tidak dikembalikan, lihat bagian 7.6.

### 9.7 Yang terlihat di layar

Siswa hanya melihat satu titik kecil di pojok. Hijau berarti tersimpan dan sudah terkirim, kuning berarti menunggu giliran kirim. **Kata gagal dan kata error tidak boleh muncul di layar siswa selama ujian.**

Pengawas melihat daftar siswa dengan empat status yaitu belum masuk, sedang mengerjakan, terputus lebih dari dua menit, dan selesai, ditambah jumlah soal terjawab.

---

## 10. Spesifikasi API

Hanya tujuh alamat. Semuanya untuk mesin ujian dan pengawas.

| Alamat | Fungsi |
| --- | --- |
| `POST /api/ujian/mulai` | Memeriksa token ruangan, jadwal, dan kepesertaan. Menerbitkan token sesi lalu mengirim paket soal. Alamat yang sama menangani masuk ulang tanpa menghitung ulang waktu selesai |
| `POST /api/ujian/sinkron` | Menerima perubahan sejak sinkronisasi terakhir yang berhasil |
| `POST /api/ujian/kumpulkan` | Menerima sisa perubahan, menutup pengerjaan, menghitung skor pilihan ganda. Wajib idempoten |
| `GET /api/pengawas/sesi/{id}/pantau` | Papan pantau ruangan. Satu query agregat, dipanggil tiap 30 detik |
| `POST /api/pengawas/peserta/{id}/izinkan-masuk-ulang` | Mengosongkan token sesi dan menandai hadir sehingga perangkat yang dipegang siswa boleh mulai. Dipakai juga sebagai Tandai hadir untuk siswa yang terlambat, beserta pilihan pengawas antara waktu sampai jam sesi atau penuh |
| `POST /api/pengawas/peserta/{id}/buka-kembali` | Menerima alasan. Menitnya dihitung server dari sisa waktu saat HP terakhir mengirim, lalu dipotong waktu yang tetap dipakai tanpa sinyal saat siswa masuk lagi |
| `POST /api/pengawas/peserta/{id}/kumpulkan` | Mengumpulkan atas nama siswa dan menilai jawaban yang sudah tersimpan di server. Wajib idempoten |

Gambar soal tidak butuh alamat API. Gambar disajikan sebagai berkas biasa dengan nama acak yang tidak bisa ditebak.

### 10.1 Cara perangkat membuktikan dirinya

Identitas siswa dipegang sesi Laravel, tetapi identitas saja tidak cukup karena aturan satu perangkat aktif butuh sesuatu yang bisa dimatikan sepihak oleh server.

Saat menekan mulai, server menerbitkan `token_sesi` dan perangkat mengirimkannya di header pada setiap permintaan berikutnya. Kalau siswa masuk dari perangkat lain, token baru diterbitkan dan token lama langsung tidak berlaku.

### 10.2 Bentuk paket soal

```json
{
  "peserta_id": 812,
  "waktu_server": "2026-12-08T02:00:00Z",
  "waktu_selesai": "2026-12-08T03:30:00Z",
  "soal": [
    {
      "id": 4471,
      "jenis": "pg",
      "teks": "Jenis huruf yang memiliki kait di ujung batangnya disebut",
      "gambar": null,
      "bobot": 1,
      "pilihan": [
        { "id": 20113, "teks": "Script" },
        { "id": 20110, "teks": "Serif" },
        { "id": 20111, "teks": "Sans serif" }
      ]
    }
  ],
  "jawaban": [
    { "soal_id": 4471, "pilihan_ids": [20110], "teks": null, "ragu": false, "versi_lokal": 7 }
  ]
}
```

`jawaban` berisi jawaban siswa itu sendiri yang sudah tersimpan di server, kosong saat mulai pertama kali. Isinya dipakai perangkat baru untuk melanjutkan, termasuk nomor versinya. Kalau perangkat baru mulai lagi dari versi satu, server akan mengabaikan setiap jawaban yang diganti di sana karena dianggap kalah baru. Skor tiap jawaban tidak pernah ikut karena membocorkan benar atau salahnya.

Tiga hal yang mengikat bentuk ini. Tidak ada penanda jawaban benar di manapun, termasuk tidak ada urutan yang bisa dipakai menebak. Urutan soal dan pilihan sudah diacak di server sehingga perangkat tidak perlu tahu aturan pengacakan. Nomor id pilihan tetap nomor aslinya supaya jawaban yang dikirim balik bisa diperiksa keabsahannya, dan karena itu pilihan disimpan ke database dalam urutan acak. Kalau nomornya berurutan sesuai tulisan guru, mengurutkan nomor itu mengembalikan urutan asli, dan kunci ketahuan kalau guru terbiasa menaruh jawaban benar di A (keputusan audit 9 Oktober 2026).

Responsnya dikompres gzip.

### 10.3 Bentuk sinkronisasi

Permintaan:

```json
{
  "perubahan": [
    { "soal_id": 4471, "pilihan_ids": [20113], "ragu": false, "versi_lokal": 7 },
    { "soal_id": 4490, "teks": "Vektor tersusun dari jalur...", "ragu": true, "versi_lokal": 3 }
  ],
  "keluar": 2
}
```

`keluar` adalah jumlah halaman ditinggalkan sejak siswa mulai. Ikut juga di permintaan kumpulkan, dan balasan mulai mengirim balik angka tersimpan sebagai `jumlah_keluar` supaya perangkat baru melanjutkan hitungannya.

Balasan:

```json
{
  "waktu_server": "2026-12-08T02:14:20Z",
  "waktu_selesai": "2026-12-08T03:45:00Z",
  "status": "mengerjakan",
  "diterima": [4471, 4490]
}
```

Waktu server dipakai perangkat untuk menghitung ulang selisih jam. Waktu selesai selalu ikut dikirim supaya perpanjangan waktu dari pengawas terbawa sendiri tanpa alamat tersendiri. Daftar diterima dipakai perangkat untuk mengosongkan antriannya.

### 10.4 Kode penolakan

`token_salah` · `sesi_belum_dibuka` · `di_luar_jadwal` · `bukan_peserta` · `belum_hadir` · `sesi_pindah` · `sudah_dikumpulkan` · `waktu_habis`

Perangkat yang memetakan kode ke kalimat, bukan server, karena kalimat untuk siswa harus menenangkan sedangkan kode harus tepat. Untuk `sesi_pindah`, `waktu_habis`, dan `sudah_dikumpulkan` perangkat berhenti dengan layar khusus. Untuk lima sisanya jawaban tetap aman di perangkat dan siswa diarahkan memanggil pengawas.

### 10.5 Pemeriksaan wajib

Satu middleware memuat baris peserta berdasarkan siswa yang sedang masuk lalu memeriksa kepemilikan, token sesi, status, dan waktu. Semua alamat ujian melewatinya tanpa kecuali, dan tidak ada pemeriksaan yang ditulis ulang di dalam controller.

Pembatasan laju untuk `sinkron` adalah dua puluh permintaan per menit per peserta sejak 18 November 2026, karena HP yang terkunci bertanya tiap 4 detik.

---

## 11. Rancangan tampilan

### 11.1 Prinsip

Satu layar satu tugas utama. Halaman utama tiap peran menjawab satu pertanyaan saja yaitu apa yang harus saya kerjakan sekarang. Bukan menampilkan kartu statistik.

Bahasa Indonesia penuh tanpa istilah teknis. Bukan sinkronisasi tapi tersimpan. Bukan submit tapi kumpulkan. Bukan login tapi masuk.

Ukuran huruf minimal 16 piksel, karena di bawah itu browser HP memperbesar sendiri saat mengetik dan tata letak langsung kacau.

### 11.2 Layar pengerjaan siswa

Satu soal per layar, bukan gulir panjang berisi semua soal. Di layar enam inci, daftar panjang membuat siswa kehilangan posisi dan tidak sadar ada soal terlewat.

Bagian atas menempel dan berisi empat hal saja yaitu nomor soal keberapa dari berapa, sisa waktu, titik kecil status tersimpan, dan tombol Muat ulang berupa ikon (sejak 19 November 2026, keputusan pemilik produk). Bagian bawah menempel berisi tombol sebelumnya, tandai ragu, dan berikutnya.

Teks soal, cerita, dan pilihan yang berisi kata panjang tanpa spasi, misalnya alamat atau rumus, dipatahkan supaya tidak keluar dari layar HP.

Pilihan jawaban dibuat sebagai tombol selebar layar dengan tinggi minimal 44 piksel, bukan lingkaran kecil di samping teks. Seluruh baris bisa ditekan.

Gambar soal harus bisa diketuk untuk diperbesar. Ini wajib untuk jurusan DKV. Gambar yang diperbesar tampil seukuran aslinya, paling sedikit selebar layar, dan bisa digeser.

Papan nomor soal dibuka lewat satu tombol dan muncul sebagai lembar yang naik dari bawah, dengan tiga warna yaitu terisi, kosong, dan ditandai ragu.

Nama dan kelas siswa tercetak miring dan sangat tipis berulang menutupi seluruh layar pengerjaan, di atas semua isi termasuk papan nomor dan gambar yang diperbesar, keputusan pemilik produk 10 Oktober 2026. Gunanya supaya foto atau tangkapan layar soal yang tersebar menunjuk siapa pemotretnya. Tanda air ini tidak bisa disentuh, jadi semua tombol dan pilihan jawaban tetap ditekan seperti biasa, dan bukan bagian dari bilah atas yang tetap berisi empat hal. Kelas yang tertulis adalah kelas siswa di tahun ajaran aktif. Layar lain milik siswa tidak memakainya, karena di sana tidak ada soal.

Soal dikerjakan di layar penuh, keputusan pemilik produk 12 November 2026. Layar soal mulai dengan kartu bertombol Mulai mengerjakan, karena browser hanya mau masuk layar penuh lewat ketukan. Kalau siswa keluar dari layar penuh, kejadian itu terhitung keluar halaman.

**Sejak 3 Desember 2026 layar penuh untuk sementara tidak dipakai di perangkat manapun,** keputusan pemilik produk, dengan syarat pengaman lain tidak dilonggarkan. Kartu Mulai mengerjakan tetap tampil dan langsung membuka soal. Pindah aplikasi, pindah tab, dan kunci layar tetap mengunci di semua HP, dan di semua perangkat selain iPhone jendela melayang, layar dibelah dua, layar notifikasi, Alt+Tab, dan mengetuk bilah alamat browser juga tetap mengunci. Yang hilang hanya pemicu lepas layar penuh, karena tidak ada layar penuh yang bisa dilepas. Tanpa layar penuh bilah alamat terlihat, dan mengetuknya tanpa sengaja ikut mengunci, diterima dengan sadar karena di sana siswa bisa mencari di Google tanpa meninggalkan halaman.

Sejak 22 November 2026 kartu itu tampil di semua HP dan menyebut nama dan kelas akun yang sedang masuk. Safari di iPhone tidak bisa membuat halaman web layar penuh, jadi sejak 2 Desember 2026 iPhone mengerjakan tanpa layar penuh sama sekali. Soal di iPhone terkunci saat siswa pindah aplikasi, pindah tab, atau mengunci layar. Layar notifikasi dan pusat kontrol tidak mengunci di iPhone, supaya Safari yang salah melapor tidak mengunci siswa yang hanya membaca (keputusan pemilik produk 2 Desember 2026). Ikon di layar utama dan aplikasi Safe Exam Browser ditawarkan dan tidak dipilih karena menambah langkah siswa.

Selama belum ada satu pun jawaban dan belum pernah keluar halaman, kartu itu juga punya tombol Bukan akun saya, keluar, untuk siswa yang masuk memakai kartu temannya. Syarat kedua sejak 30 November 2026: dulu siswa bisa membaca semua soal tanpa menjawab, keluar layar penuh, minta dibuka pengawas, lalu keluar akun tanpa terkunci dan mencari jawabannya. Keluar lewat tombol ini tidak terhitung keluar halaman. Waktu akun itu tetap berjalan sejak token diketik, dan pemiliknya masuk di HP-nya sendiri lewat Izinkan masuk ulang dari pengawas. Mengulang ujiannya dengan waktu penuh tidak dipilih, karena soal sudah terunduh ke HP yang mengetik token.

Keluar halaman, yaitu pindah aplikasi, pindah tab, lepas layar penuh, atau halaman ujian yang tidak lagi dipegang padahal masih terlihat, mengunci layar soal sampai pengawas menekan Izinkan lanjut, keputusan pemilik produk 12 November 2026. Layar terkunci hanya berisi sisa waktu dan kalimat menyuruh memanggil pengawas, tanpa tombol, dan soal muncul lagi sendiri paling lama sekitar 10 detik sesudah diizinkan, lalu kartu Kembali ke layar penuh. Waktu tetap berjalan selama terkunci. Ini keputusan sadar walaupun layar yang mati sendiri dan telepon masuk ikut mengunci, jadi layar HP ditahan tetap menyala selama halaman ujian terbuka, hanya di alamat https dan browser yang mendukung. Sejak 30 November 2026 (permintaan pemilik produk) permintaannya diulang kalau HP sempat menolak atau melepasnya, misalnya mode hemat baterai, dan HP yang tetap tidak bisa menahan layar menulis di kartu Mulai mengerjakan supaya siswa mematikan hemat baterai atau mengatur waktu layar mati paling lama. Sejak 2 Desember 2026 HP yang tidak punya atau menolak penahan layar, termasuk alamat http dan Chrome lama, memutar video kecil tanpa suara yang tidak terlihat sebagai cadangan, supaya layarnya tetap tidak mati sendiri. Sejak 4 Desember 2026 videonya klip pendek tanpa bunyi yang terdengar dengan cara NoSleep.js, yang mulai diputar begitu siswa mengetuk Mulai mengerjakan, karena layar HP siswa masih padam sendiri dengan cadangan pertama. Halaman web hanya bisa meminta HP menahan layar, tidak bisa memaksa, dan tombol daya yang ditekan siswa tetap mengunci. Pemilik produk sempat meminta layar mati tidak mengunci, lalu sesudah dijelaskan bahwa HP tidak bisa membedakan layar mati dari pindah ke WA, memilih tetap mengunci dan menjaga layarnya menyala. Menekan tombol daya tetap mengunci. Kembali dalam 10 detik tidak dikunci dan tidak pernah dikunci ditawarkan dan tidak dipilih. Siswa dari rumah juga terkunci, dan yang membukanya operator. Di sekolah yang mematikan mode pengawas, layar terkunci menyuruh lapor ke guru di ruangan dan yang membukanya operator, dan kalimat layar siswa lainnya juga tidak menyebut pengawas (bagian 7.14). Layar penuh hanya tirai, bukan kunci: siswa tetap bisa keluar lewat tombol kembali, iPhone tidak mendukungnya sehingga layarnya tetap seperti biasa, dan browser yang menolak layar penuh tidak menampilkan kartunya lagi supaya siswa tidak terjebak.

Sejak 30 November 2026, atas temuan pemilik produk bahwa siswa membuka Google di jendela kecil yang melayang di atas soal, halaman ujian yang tidak lagi dipegang padahal masih terlihat ikut terhitung keluar halaman. Contohnya jendela melayang, layar dibelah dua, Chrome yang dijadikan jendela kecil, layar notifikasi, Gemini, Circle to Search, serta tombol Windows dan Alt+Tab di PC lab. Halaman web tidak bisa melarang HP membuka jendela itu, hanya tahu, lalu soalnya hilang dan pengawas dikabari. Pada hari yang sama teks soal dibuat tidak bisa dipilih, disalin, ditekan lama, diseret, dicetak, atau diterjemahkan Chrome, karena menekan lama teks di Chrome Android langsung membuka panel pencarian Google tanpa pindah aplikasi. Kotak esai tidak menerima tempelan. Kartu Mulai mengerjakan memberi tahu bahwa membuka aplikasi lain, jendela melayang, atau layar notifikasi mengunci soal. Pengawas yang menekan Izinkan lanjut diminta memeriksa layar HP siswanya dulu, karena sebagian HP membuka jendela melayang tanpa memberi tahu halaman ujian.

### 11.3 Empat kesalahan yang harus dihindari

1. Tombol kumpulkan dekat tombol berikutnya. Taruh di papan nomor soal dan di akhir soal terakhir saja, selalu lewat konfirmasi yang menyebut berapa soal belum terjawab. Keduanya baru hidup di 10 menit terakhir, bagian 9.6
2. Hitung mundur berkedip merah di menit terakhir. Cukup berubah warna sekali ke kuning di lima menit terakhir tanpa animasi, karena merah tidak pernah muncul di layar siswa
3. Konfirmasi setiap pindah soal. Siswa pindah soal ratusan kali
4. Mematikan tombol kembali browser secara agresif. Sejak 8 Desember 2026 tombol kembali dan geser tepi layar tidak memindah soal, hanya menutup papan nomor, gambar yang diperbesar, atau kartu Kumpulkan yang terbuka. Di HP Android geser dari tepi layar sama dengan tombol kembali, dan dulu tombol kembali memundurkan satu soal, jadi siswa yang menggeser untuk ke soal berikutnya justru mundur sampai soal 1. Pindah soal hanya lewat Sebelumnya, Berikutnya, dan Nomor soal

### 11.4 Layar pengawas

Pengawas sampai di halaman ini lewat link dari operator, tanpa menu dan tanpa kata sandi. Satu halaman. Bagian paling atasnya kartu sesi berisi ujian, mapel, ruang, dan jam, lalu tiga langkah kerja pengawas: Daftar hadir, Ujian berjalan, Tutup sesi, dengan langkah yang sedang dikerjakan tersorot (keputusan pemilik produk 20 November 2026). Tombol Tutup sesi milik pengawas mati sampai siswa terakhir selesai dan menulis jam hidupnya, lihat bagian 7.6.1. Sebelum sesi dibuka, di bawahnya daftar hadir yang mulai kosong dan dicentang pengawas. Siswanya bernomor, bisa dicari namanya, dan bisa disaring Belum dicentang. Jumlah yang hadir dan tombol Buka sesi menempel di bawah layar. Sesudah dibuka, kartu sesi menampilkan token dalam ukuran besar yang selalu muat di layar HP, dengan tombol Perbesar yang menampilkannya selebar layar supaya bisa dibaca sambil menulis di papan, keputusan pemilik produk 9 Oktober 2026. Siswa yang belum ditandai hadir berlencana Tidak hadir dengan satu tombol Tandai hadir. Kalau durasi penuhnya melewati jam sesi, tombol itu diganti tulisan "Tandai hadir, beri waktu:" dan dua tombol menit, misalnya 60 menit dan 90 menit.

Pengawas dan operator bisa mencetak daftar hadir ruang untuk ditandatangani siswa dan pengawas, keputusan pemilik produk 30 September 2026. Isinya kop sekolah, lalu mata pelajaran, hari dan tanggal, pukul, dan ruang di atas tabel, keputusan pemilik produk 9 Oktober 2026. Nomor sesi tidak dicetak lagi sejak 29 November 2026, pukulnya saja. Tabel peserta berkolom Nomor, NISN, Nama, Kelas, Tanda tangan zig-zag, dan Keterangan. Di bawahnya keterangan berisi jumlah peserta yang seharusnya hadir, yang tidak hadir, dan yang hadir, lalu tanda tangan pengawas. Ruang sampai 40 siswa muat selembar A4. Ruang gabungan dicetak **satu lembar per mapel**, masing masing dengan nomor, jumlah, dan tanda tangan pengawasnya sendiri, karena daftar hadir sekolah diarsipkan per mapel yang diujikan (keputusan pemilik produk 18 November 2026). Sejak 27 November 2026 kolom kedua berisi NISN, bukan username (keputusan pemilik produk), karena username separuh kunci masuk siswa dan kertas ini beredar di ruang untuk ditandatangani. Sejak 28 November 2026 baris Kelas di bawah Ruang menyebut kelas yang duduk di ruang itu untuk lembar tersebut, misalnya X FARMASI A, XI FARMASI A (keputusan pemilik produk), karena nama ruang bisa Lab 1 atau ruang campur jenjang. Dicetak sebelum sesi dibuka, kolom kehadirannya kosong untuk diisi tangan. Dicetak sesudahnya, siswa yang tidak dicentang sudah tertulis Tidak hadir dan jumlah hadirnya terisi dari aplikasi.

**Nomor daftar hadir adalah baris buku absen seisi kelas** (keputusan pemilik produk 30 November 2026), sama dengan absen di Bagi kelas pada Jadwalkan ujian dan urutan menu Siswa: nomor absen dulu, lalu abjad nama tanpa membedakan huruf besar kalau nomor absennya kosong. Siswa yang ujian mapel lain meninggalkan celah, misalnya Budi baris 7 yang beragama Kristen tertulis nomor 7 di lembar Agama Kristen dan lembar Agama Islam melompat dari 6 ke 8, dan ruang kedua kelas yang dibagi di absen 15 mulai dari nomor 16. Dulu tiap lembar bernomor ulang dari 1, jadi kelas yang dibagi di absen 15 tertulis sampai 14. Nomor di HP pengawas sama. Ruang gabungan dua kelas berisi dua deret nomor yang dibedakan kolom Kelas.

**Daftar hadir dicetak operator sebelum ujian** (keputusan pemilik produk 22 November 2026), supaya kertasnya sudah beredar di ruang untuk ditandatangani siswa selagi pengawas mencentang di HP. Dulu lembarnya dicetak sesudah pengawas mencentang, jadi tanda tangan siswa belum ada dan pengawas harus mengedarkannya lagi. Ada dua cara cetak sekaligus: semua ruang satu hari, lewat tombol Cetak daftar hadir di judul tiap hari pada daftar Jadwal ujian, dan satu ruang untuk setiap hari ujiannya, lewat tombol Semua hari di ruang ini di rinci jadwal. Yang kedua mulai dari tanggal jadwal yang dibuka, supaya lembar ujian bulan lalu di ruang yang sama tidak ikut tercetak. Ruang ulangan harian tidak ikut. Daftar di HP pengawas tetap mulai kosong, dan nomor urutnya sama dengan nomor di kertas, yaitu baris buku absen sejak 30 November 2026. Kalau siswa ruang berubah sesudah dicetak, operator mencetak ulang karena nomornya bergeser. Dua pilihan lain sudah ditawarkan dan tidak dipilih: menghapus centang pengawas, karena teman di rumah yang menerima foto token bisa ikut masuk, dan daftar yang sudah tercentang semua.

Di bawahnya daftar siswa dengan yang bermasalah otomatis naik ke atas. Di ruang campur, misalnya Agama Islam dan Agama Kristen bersama, daftar siswa sesudah dibuka dipilah per mapel dengan judul beserta angka keadaan mapel itu (keputusan pemilik produk 2 Desember 2026). Empat angka keadaan di atas daftar sekaligus menjadi penyaringnya, dan kotak cari menyaring lewat nama atau username. Tiap baris berisi nomor urut yang sama dengan daftar hadir, nama, status berwarna, dan jumlah jawaban tersimpan dibanding jumlah soal miliknya, dan siswa yang terputus juga menyebut berapa menit perangkatnya tidak berkabar. Hanya tindakan yang mendesak yang tampil langsung di barisnya, yaitu izinkan masuk ulang untuk siswa terputus dan tandai hadir untuk siswa yang tidak hadir. Izinkan masuk ulang, kumpulkan sekarang, dan buka kembali ada di lembar Bantu yang terbuka saat baris diketuk, masing masing dengan satu baris akibatnya, keputusan pemilik produk 9 Oktober 2026. Tombol yang pasti ditolak, misalnya buka kembali untuk siswa yang sudah mengumpulkan, tidak ditampilkan ke pengawas.

Siswa yang diizinkan mengerjakan dari rumah berlencana Dari rumah. Baris yang halaman ujiannya pernah ditinggalkan menyebut "keluar halaman 3 kali", untuk semua siswa, tanpa hukuman otomatis. Papan pantau satu ruang punya alarm keluar halaman, **selalu nyala tanpa sakelar** sejak 13 November 2026 (keputusan pemilik produk, menggantikan sakelar Bunyi 12 November yang diingat per perangkat). Kalau hitungan seorang siswa naik, terdengar alarm keras selama 10 detik yang berhenti saat Sudah dilihat ditekan, kartunya bercincin merah, dan pita merah menyebut namanya sampai pengawas menekan Sudah dilihat. HP siswa mengabarkannya saat itu juga, dan papan pantau bertanya ringkas ke server tiap 5 detik, jadi pengawas tahu dalam beberapa detik. Browser menolak suara sebelum halaman disentuh, tetapi tidak ada tombol, sakelar, maupun kotak izin apa pun: alarm siap sendiri sejak ketukan pertama di halaman pengawas mana pun, termasuk tombol Masuk sebagai pengawas di link, jadi sudah siap begitu papan pantau terbuka. Kalau papan pantau dimuat ulang dan layarnya belum diketuk lagi, sirene baru siap di ketukan pertama. Supaya alarm tetap sampai saat pengawas membuka aplikasi lain, **papan pantau ditutupi kotak besar Nyalakan alarm** sampai HP itu mengizinkan notifikasi, keputusan pemilik produk 18 November 2026. Kotaknya tidak bisa ditutup. Kalau Chrome sudah memblokir, kotak berganti langkah membuka izin di pengaturan Chrome dan tombol kecil Lanjut tanpa alarm, supaya pengawas tidak tertahan. Kotak itu hanya untuk pengawas ruang. Operator yang membuka papan pantau dari kantor tidak ditutupi kotaknya dan tidak dikabari lewat notifikasi, keputusan pemilik produk 21 November 2026, karena dulu laptopnya ikut dikabari tiap siswa keluar halaman di semua ruang yang pernah dibukanya. Di latar yang terdengar bunyi notifikasi bawaan HP dan getar, bukan sirene. Kotaknya hanya muncul lewat https dan kalau kunci notifikasi server sudah diisi. Layar HP pengawas ditahan menyala selama papan pantau terbuka, juga hanya lewat https. Lewat http di jaringan sekolah, alarm hanya terdengar selama layar HP pengawas menyala dengan papan pantau terbuka. Siswa yang terkunci berlencana Terkunci dengan cincin merah, juga sesudah halaman dimuat ulang, dan langsung punya tombol Izinkan lanjut. Untuk siswa dari rumah tombol itu hanya untuk operator. Di baris siswa yang tidak dicentang pengawas, operator mendapat satu tombol lagi, Izinkan dari rumah. Beranda pengawasan operator dan papan Semua siswa hari ini menampilkan pita kuning berisi jumlah siswa tidak hadir yang belum diputuskan, lihat bagian 7.4. Papan Semua siswa hari ini tetap menyaring keadaan lewat tombol berangka.

Selama mode pengawas mati (bagian 7.14), beranda Pengawasan operator menulis jam terbukanya sendiri di ruang yang belum dibuka, menggantikan Buka sesi dan Daftar hadir, dan punya tombol Salin semua token. Papan pantau ruang tidak punya daftar hadir dan langkah pertamanya Terbuka sendiri. Link pengawas tidak tampil di halaman Jadwal ujian, rinci jadwal, beranda Pengawasan, maupun Simulasi.

Operator punya satu halaman tambahan untuk mencari siswa lewat nama atau NISN di semua ruang, dengan baris dan tombol yang sama. Siswa yang datang ke meja panitia tidak perlu ditanya duduk di ruang mana. Halaman ini dan seluruh tombolnya tidak ikut terkunci ketika masa berlangganan sekolah habis.

Beranda pengawasan operator hanya berisi ruang yang ujian hari ini, semua ruang. Sejak 2 Desember 2026 bentuknya tabel kelas kali jam per jenjang, sama dengan tabel di Jadwal ujian, menggantikan deret kartu ruang (keputusan pemilik produk). Tombol X, XI, XII memilih jenjang, dan jenjang yang ada siswa perlu ditolong bertitik merah. Tiap kotak menyebut mapel, ruang kalau bukan ruang kelasnya sendiri, pengawas atau tanda Belum ada pengawas, token, dan siswa yang terkunci, terputus, atau belum masuk. Mengetuk kotak membuka lembar kecil berisi rincian ruang beserta tombolnya: Buka sesi, Daftar hadir atau Papan pantau, Salin token, dan Pulihkan ruang atau Lepas pengawas. Pita merah di atas tabel menyebut berapa ruang perlu ditolong dan menyaring tabel ke ruang itu saja. Dari sana operator membuka papan gabungan berisi semua siswa hari ini dari semua ruang, dengan baris dan tombol yang sama, penyaring per ruang, dan kotak cari. Keduanya menyegar sendiri tiap 30 detik. Pengawas tetap hanya melihat ruangnya sendiri. Siswa di ruang yang belum dibuka disebut belum masuk, bukan tidak hadir, karena daftar hadirnya belum diisi. Ruang yang belum dibuka punya tombol Buka sesi untuk membuka langsung tanpa daftar hadir, dan tombol Daftar hadir ke papan pantau. Ruang yang sedang berjalan menyebut tokennya. Ruang yang sudah ditutup bisa dibuka lagi dari papan pantaunya, lihat bagian 7.4.

**Pesan operator ke pengawas** (keputusan pemilik produk 3 Desember 2026). Dari beranda pengawasan operator mengirim pesan ke pengawas satu ruang lewat lembar kecil ruangnya, atau ke semua ruang yang sedang dijaga lewat tombol Kirim pesan di atas. Semua ruang berarti ruang hari ini yang sudah dibuka, atau belum dibuka tetapi mulai dalam 30 menit, tanpa ruang ulangan harian, karena pesan pagi sudah basi bagi pengawas jam berikutnya. Pesannya paling banyak 200 huruf, diketik bebas atau dipilih dari lima pesan cepat yang masih bisa diubah. Di papan pantau pesan muncul sebagai kartu wajib berbunyi pendek yang tidak bisa ditutup selain lewat Mengerti, dan lewat notifikasi HP kalau pengawas sedang membuka aplikasi lain. Pengawas tidak membalas. Beranda operator menulis pesan hari ini beserta ruang yang sudah dan belum membaca. Operator yang membuka papan pantau dari kantor tidak menerima pesannya. Membalas dari pengawas, pesan tanpa tanda dibaca, dan pita yang tidak menghalangi sudah ditawarkan dan tidak dipilih. Selama mode pengawas mati tidak ada tombol Kirim pesan.

**Pindah ruang siswa yang sedang mengerjakan** (keputusan pemilik produk 3 Desember 2026). Siswa yang tercatat di jadwal yang salah, misalnya ruang yang namanya mirip ruang gabungan, tidak muncul di papan pengawas ruang tempat ia duduk. Operator memindahnya lewat Pindah ruang di lembar Bantu, ke ruang lain di tahun ajaran yang sama yang sedang berjalan. Ruang yang berisi teman sekelasnya ditawarkan paling atas, beserta jam, token, dan pengawasnya. Siswa tetap mengerjakan tanpa token baru, dengan jawaban, waktu, dan paket yang sama, lalu muncul di papan pantau dan daftar hadir ruang barunya. Hanya untuk siswa yang sedang mengerjakan, bukan ruang ulangan harian. Siswa yang belum masuk dipindah lewat rinci jadwal sebelum ruangnya dibuka.

### 11.5 Layar guru

Halaman utamanya daftar pekerjaan, bukan statistik. Contohnya "soal UTS Matematika X belum dikumpulkan, batas 5 Oktober" dan "esai UAS DKV XII menunggu koreksi, 112 jawaban". Paket ujian dan hasil dicapai lewat menu. Di sampingnya kalender bulanan yang menandai batas pengumpulan soal dan jadwal ujian paket guru itu, keputusan pemilik produk 3 Oktober 2026 menggantikan dua pintu yang dulu mengulang menu.

**Kartu Ada yang baru** (keputusan pemilik produk 19 November 2026, berlaku juga untuk operator). Setiap kali versi baru aplikasi dipasang, guru dan operator melihat kartu berisi apa yang baru, hanya yang menyangkut perannya, dibaca satu hal per halaman dengan tombol Lewati dan Berikutnya. Kalau belum ada catatan baru, isinya satu kalimat umum bahwa aplikasi sudah diperbaiki. Muncul saat masuk, dan juga di layar yang sedang terbuka lewat pemeriksaan tiap menit tanpa perlu pindah halaman. Di sana kartunya wajib: tidak bisa ditutup, dan satu satunya tombol Muat ulang sekarang. Sekali ditutup tidak muncul lagi di perangkat itu sampai ada pembaruan berikutnya. Isinya ditulis bersama kode tiap pembaruan, bukan di layar. Siswa dan pengawas tidak pernah melihatnya.

Sejak 19 November 2026 guru yang belum punya paket untuk jenis ujian yang target soalnya sudah ditetapkan operator mendapat pekerjaan "Buat paket UAS" beserta target dan batasnya. Pekerjaan itu hilang begitu guru membuat satu paket jenis itu, apapun mapelnya, karena aplikasi tidak mencatat mapel yang diajar tiap guru.

Sejak 19 November 2026 halaman utama guru juga punya dua hal lain, keputusan pemilik produk. Di atas daftar pekerjaan ada kartu paket milik guru yang belum selesai, paling banyak enam, masing masing dengan batang soal terhadap target dan statusnya, dan mengetuknya membuka paket itu. Daftar pekerjaan bertambah satu, yaitu nilai yang siap dirilis (semua esai sudah dikoreksi dan ujiannya selesai). Tagihan kirim buku nilai dan rapor wali kelas sempat ditambahkan di hari yang sama, lalu dibatalkan pemilik produk. Daftar Paket ujian mendapat tombol saring status berangka, kotak cari kalau paketnya lebih dari sepuluh, dan batang soal per paket. Lembar jawaban siswa punya tombol siswa sebelumnya dan berikutnya.

**Beranda guru mengikuti gambar contoh pemilik produk 8 Desember 2026.** Dari atas: empat kartu angka (paket, soal, siswa diuji, esai belum dikoreksi), kartu Perlu dikerjakan berisi pekerjaan paling atas beserta tugas lain sebagai baris kecil di bawahnya, kartu Ujian saya dengan enam langkah (Draf, Disetujui, Diujikan, Dikoreksi, Siap dirilis, Dirilis) dan tiga kotak angka, lalu Rekap per kelas paket yang sama urut rata-rata terendah. Di kanan Pintasan cepat, kalender dengan Ujian berikutnya, dan Aktivitas terbaru yang disusun dari data paket dan jadwal, tanpa catatan baru. Semua tombol Rilis nilai membuka satu kartu yang sama berisi jumlah siswa dan kelas yang menerima nilai, rata-rata, dan peringatan bahwa nilai tidak bisa disembunyikan lagi.

Sejak 28 Oktober 2026 menu guru punya pintu keempat, Nilai, berisi buku nilai guru itu dan, bagi wali kelas, rapor kelasnya (bagian 7.11).

Ulangan harian tidak punya menu sendiri (bagian 7.12). Paketnya ada di Paket ujian, dan yang sudah dijadwalkan dibuka lewat tombol Jadwal di barisnya. Pada hari ulangan guru mendapat pintu Pengawasan.

Di HP dan tablet menu guru berupa nav bawah dengan pintu yang sama, keputusan pemilik produk 11 Oktober 2026. Akun saya berupa bulatan huruf awal nama guru di pojok kiri bilah atas, bukan pintu keempat, dan Keluar ada di dalamnya. Di sampingnya nama sekolah dan judul halaman, dengan garis warna sekolah di paling atas. Di laptop menunya tetap bilah samping.

Layar koreksi esai dirancang untuk kecepatan. Soal menempel di atas, jawaban siswa muncul satu per satu dengan satu kotak skor dan tombol berikutnya, dan nama siswa tersembunyi. Pintunya tombol Koreksi esai di daftar Hasil dan tombol Mulai koreksi di halaman utama, yang langsung membuka soal esai pertama yang masih menunggu. Keduanya baru muncul sesudah semua ruang ujiannya ditutup, lihat bagian 7.7. Sesudah semua jawaban satu soal dinilai, guru tetap bisa melihatnya lagi dan mengganti skor yang salah ketuk.

Lembar jawaban satu siswa dibuka dari rekap nilai lewat tombol Lihat jawaban, lihat bagian 7.7.

**Pop up paket dikembalikan** (keputusan pemilik produk 22 November 2026). Begitu operator mengembalikan paket, dengan atau tanpa catatan, guru melihat kartu "Paket dikembalikan operator" di halaman mana saja berisi nama paket, catatan operator kalau ada, dan tombol Perbaiki paket serta Nanti. Kartunya muncul sekali per pengembalian di perangkat itu. Paket yang dikembalikan lagi sesudah dikirim ulang memunculkannya lagi. Pengembalian tanpa catatan juga muncul di daftar pekerjaan dan halaman paket.

### 11.6 Layar operator

Berandanya menjawab dua hal sekaligus. Persiapan sekolah yang belum selesai, dan pekerjaan yang sedang menunggu yaitu paket yang perlu diperiksa, tenggat pengumpulan soal, dan sesi yang sudah terjadwal. Selama persiapan belum beres, persiapan yang mendapat tombol utama.

Menunya panjang karena operator memegang pekerjaan dua peran, jadi wajib dipilah menjadi ujian dan data induk.

Ulangan harian tidak tampil di layar operator mana pun kecuali Pengawasan, bagian 7.12.

Menu Hasil ujian duduk di antara Hari ujian dan Rapor sejak 3 Desember 2026, isinya di bagian 7.8.

Halaman periksa paket menampilkan daftar soal ringkas: teks soal, kunci, bobot, dan tanda cerita atau gambar. Mengetuk satu soal membuka kartu berisi soal utuh beserta gambar soal, cerita dan gambarnya, dan semua pilihan dengan kuncinya, keputusan pemilik produk 17 November 2026. Isinya tetap kosong selama paket disegel.

Tabel di layar staf tidak boleh terpotong di kanan, karena batang gulir disembunyikan di seluruh aplikasi dan kolom yang terpotong tidak memberi tanda apa pun. Tulisan panjang seperti nama mapel dan nama guru boleh terlipat, dan semua halaman bertabel memenuhi lebar layar dengan ukuran yang sama, hanya dikurangi jarak tepi halaman (keputusan pemilik produk 17 November 2026).

Pengaturan duduk di paling bawah kelompok data induk, karena biasanya hanya dibuka sekali di awal tahun atau saat sekolah mulai berlangganan. Kalau menunya terpotong di layar laptop, butir inilah yang tertutup, bukan butir yang dipakai tiap minggu.

Isinya tahun ajaran dan tampilan sekolah dalam satu halaman yang tergulir, keputusan pemilik produk 4 Oktober 2026 menggantikan dua butir menu terpisah. Kelas tidak punya butir sendiri sejak hari yang sama, karena kelas ikut dibuat saat berkas siswa diimpor dan sisanya hanya pekerjaan memperbaiki, yang pintunya ada di layar siswa.

---

## 12. Keamanan

Satu kalimat mengikat seluruh rancangan keamanan: **semua keputusan yang menentukan nilai terjadi di server, dan perangkat siswa hanya menampilkan soal serta mencatat pilihan.**

| Ancaman | Penangkal |
| --- | --- |
| Soal bocor sebelum ujian, hampir selalu oleh orang dalam | Paket terkunci tidak bisa dibaca siapapun termasuk pembuatnya sampai waktu mulai, termasuk lewat rekap nilai, analisis butir, dan koreksi esai di layar Hasil guru. Segel baru terbuka begitu ruangnya benar benar dibuka, jadi jadwal bertanggal lampau tidak membukanya. Kuncinya juga tidak bisa diubah dari layar itu sebelum ujian. Setiap percobaan melihat tercatat beserta asal permintaannya, supaya tautan jebakan dari situs lain bisa dibedakan |
| Siswa melihat kunci di penyimpanan browser | Kunci tidak pernah dikirim ke perangkat. Urutan pilihan wajib teracak agar tidak membocorkan pola, dan nomor pilihan yang ikut terkirim juga tidak berurutan sesuai tulisan guru |
| Satu akun dikerjakan dua orang | Token ruangan dari pengawas, satu sesi aktif per akun, percobaan masuk kedua langsung muncul di layar pengawas |
| Kata sandi superadmin bocor, lalu dipakai memperpanjang semua sekolah gratis atau masuk sebagai operator | Superadmin wajib memakai kode 6 angka dari Google Authenticator setiap masuk, sejak 13 Oktober 2026. Kalau HP-nya hilang, ia masuk dengan salah satu dari delapan kode cadangan sekali pakai yang dibuat saat kodenya dinyalakan. Kalau kode cadangannya juga hilang, kodenya hanya bisa dimatikan dari server. Kode berlaku per sesi masuk, bukan per akun, jadi sesi yang hanya memakai kata sandi tidak ikut naik begitu kode dinyalakan di perangkat lain. Kata sandi operator yang dibuat superadmin 16 huruf acak |
| Siswa sesi berikutnya di PC lab yang sama membaca soal dan jawaban siswa sebelumnya | Isi perangkat hanya dibuka untuk pemiliknya, dan teks soal beserta gambarnya dibuang begitu perangkat itu tidak bisa lagi melanjutkan tanpa token. Lihat bagian 9.1 |
| Orang berikutnya di PC lab menekan tombol Kembali sesudah guru atau operator keluar | Riwayat halaman di browser dienkripsi lewat HTTPS dan kuncinya dibuang saat keluar. Draf soal beserta kuncinya dan antrean nilai dibuang saat halaman masuk dibuka. Gambar soal hanya disimpan service worker untuk layar ujian siswa |
| Siswa memotret atau menangkap layar soal lalu menyebarkannya | Nama dan kelas siswa tercetak tipis menutupi seluruh layar pengerjaan, jadi foto yang tersebar menunjuk pemotretnya. Lihat bagian 11.2 |
| Siswa membuka aplikasi lain di HP, termasuk di jendela melayang atau layar dibelah dua | Soal dikerjakan di layar penuh (sejak 3 Desember 2026 untuk sementara tanpa layar penuh, pengaman lain di baris ini tetap), dan keluar dari layar penuh, pindah aplikasi, maupun halaman ujian yang tidak lagi dipegang padahal masih terlihat (sejak 30 November 2026) dicatat sebagai jumlah keluar halaman lalu ditampilkan di papan pantau dan rekap nilai. Papan pantau selalu berbunyi dan menandai siswanya, dan HP pengawas dikabari lewat notifikasi yang hanya berisi nama siswa dan ruangnya. Pengawas wajib menyalakannya lewat kotak besar di papan pantau. Alamat notifikasi hanya diterima dari layanan push yang dikenal, supaya server tidak bisa disuruh mengirim ke jaringan dalam. Sejak 12 November 2026 layar soalnya terkunci sampai pengawas menekan Izinkan lanjut, dan sejak 18 November 2026 tombol kembali tidak bisa membawa siswa keluar dari layar terkunci. Ini keputusan sadar pemilik produk walaupun telepon masuk dan layar yang mati sendiri ikut mengunci, dan layar HP ditahan menyala untuk mengurangi kunci yang tidak perlu, di https lewat penahan layar dan sejak 2 Desember 2026 di http dan Chrome lama lewat video kecil tanpa suara, sejak 4 Desember 2026 klip cara NoSleep.js |
| Siswa menyalin soal ke Google atau AI, atau menerjemahkannya | Sejak 30 November 2026 teks soal tidak bisa dipilih, disalin, ditekan lama, diseret, dicetak, atau diterjemahkan Chrome, dan kotak esai tidak menerima tempelan. Membuka Google di aplikasi lain tetap mengunci soal |
| Jalan curang di HP yang tidak terlihat oleh halaman web: notifikasi WA yang muncul sekilas, berbagi layar yang dinyalakan sebelum ujian, aplikasi yang menumpang di layar tanpa merebut pegangan, sebagian jendela melayang yang dibuka dari bilah samping, tempel dari papan klip Gboard, dan peramban atau ekstensi yang memalsukan halaman tetap aktif | Tidak ada penangkal dari halaman web, diterima dengan sadar. Gemini dan Circle to Search sempat memotret satu soal sebelum terkunci. Penangkalnya hanya aplikasi pengunci layar khusus, yang tidak dibuat (bagian 13). Yang tersisa pengawas yang berkeliling, tanda air, dan pemeriksaan layar HP sebelum Izinkan lanjut |
| Siswa yang mengerjakan dari rumah dibantu orang lain, membuka buku, atau memakai HP kedua | Tidak ada penangkal, diterima dengan sadar oleh pemilik produk. Izinnya hanya dari operator sesudah pengawas menghapus centangnya, dan nilainya bertanda Dari rumah |
| Teman yang sudah keluar ruangan mengirim jawaban ke siswa yang masih mengerjakan dari rumah dengan waktu penuh | Tidak ada penangkal, diterima dengan sadar. Pilihan memotong waktunya sampai ruang selesai sudah ditawarkan dan tidak dipilih |
| Di sekolah yang mematikan mode pengawas, token dikirim lewat WA ke siswa yang tidak datang | Tidak ada penangkal selain token, diterima dengan sadar oleh pemilik produk (bagian 7.14). Siswa yang keluar halaman tetap terkunci sampai operator mengizinkan, dan akun pengawas ditolak di semua pintu supaya tidak ada orang lain yang bisa membukanya |
| Memalsukan jawaban lewat alat pengembang | Server menolak jawaban untuk soal yang tidak ada di paket siswa itu |
| Mengakses data siswa lain lewat alamat API | Kepemilikan diperiksa di setiap permintaan tanpa pengecualian. Menyembunyikan nomor id bukan penangkal |
| Akun guru dibobol | Pembatasan hak per mapel. Satu akun guru bobol tidak berarti seluruh soal sekolah bobol |
| Percobaan kata sandi berulang | Jeda yang makin panjang, bukan pembekuan akun. Satu akun hanya diperiksa satu percobaan sekaligus, jadi permintaan serentak tidak melewati jeda. Perangkat yang pernah berhasil masuk ke akun itu punya jeda sendiri, supaya teman satu wifi sekolah tidak bisa menahan HP pemilik akun |
| Banjir gagal masuk dengan username asal memenuhi proses server semua sekolah | Lebih dari 100 gagal masuk per menit dari satu IP ditolak sebelum kata sandi diperiksa. Perangkat yang dikenal akunnya tidak ikut dihitung. Siswa yang membanjiri dari wifi sekolah membuat perangkat yang belum dikenal di sekolah itu menunggu sampai semenit, dan itu diterima dengan sadar |
| Unggahan berkas berbahaya | Jenis berkas diperiksa dari isinya, nama diganti sistem, gambar diproses ulang, disimpan di tempat yang tidak bisa dijalankan |
| Kode berbahaya di teks soal atau jawaban esai | Semua teks ditampilkan sebagai teks murni. Layar paling berisiko adalah layar koreksi guru |
| Kehilangan data | Cadangan harian ditambah cadangan sebelum tiap hari ujian, terenkripsi, disimpan di penyedia berbeda, diuji pulih sekali setahun |
| Token ruang ditebak dari rumah | Pintu token dibatasi sepuluh percobaan per menit per akun, bukan per IP, karena satu sekolah keluar lewat satu IP |
| Akun yang dimatikan masih memegang sesi | Setiap permintaan memeriksa akun dan sekolahnya masih aktif. Yang tidak aktif langsung dikeluarkan |
| Kata sandi bocor sudah diganti, tetapi orang yang sempat masuk masih memegang sesi atau cookie ingat saya | Setiap permintaan mencocokkan sidik kata sandi di sesinya. Begitu kata sandi diganti siapapun, guru sendiri maupun operator, perangkat lain langsung dikeluarkan. Perangkat yang mengganti tetap masuk |
| Operator sekolah lain menebak nomor di alamat | Kepemilikan diperiksa di setiap controller, dan satu tes menembak setiap alamat berparameter dengan data sekolah tetangga |
| Layar staf dibingkai situs lain untuk menjebak klik | Tajuk yang melarang pembingkaian, dan alamat halaman tidak dikirim ke situs lain lewat Referer |
| Isian berbentuk rumus di berkas Excel unduhan | Teks yang diawali tanda sama dengan ditulis sebagai teks, bukan rumus |
| Server dipasang dengan setelan pengembangan | Skrip pemasangan menolak jalan kalau APP_ENV bukan production atau APP_DEBUG menyala. Data awal berkata sandi contoh menolak jalan di server |

Cadangan yang belum pernah diuji pemulihannya secara praktis sama dengan tidak punya cadangan. Kunci aplikasi dan kata sandi cadangan disimpan di luar server, karena tanpa keduanya cadangan tidak bisa dibuka.

### Jejak audit

Empat hal saja yang dicatat permanen. Mencatat semuanya membuat catatan tidak terbaca saat benar benar dibutuhkan.

1. Siapa mengakses isi paket soal terkunci
2. Siapa membuka kembali ujian siswa
3. Siapa mengubah nilai yang sudah dirilis
4. Siapa masuk dari perangkat berbeda saat ujian berlangsung

---

## 13. Yang sengaja tidak dibangun

**Pengenalan wajah dan perekaman kamera siswa.** Mahal, membebani perangkat, menyangkut data biometrik anak di bawah umur yang butuh persetujuan orang tua, dan tetap bisa diakali cukup dengan HP kedua di pangkuan.

**Aplikasi pengunci layar khusus.** Harus dipasang di setiap HP siswa, tidak bekerja seragam di semua merek Android, dan tidak menyelesaikan masalah HP kedua.

**Enkripsi rumit di sisi perangkat.** Perangkat dikuasai siswa, jadi apapun yang dikunci di sana kuncinya juga ada di sana.

**Mode hybrid cloud dan server lokal.** Berarti membangun dua sistem lalu menyinkronkan keduanya dua arah.

**Soal menjodohkan dan isian singkat.** Ditunda.

**Template Word.** Ditunda sampai sistem inti berjalan. Pembacaan Word rapuh karena penomoran otomatis membuat nomor soal tidak ada di dalam teks, dan guru memakai tabel, kotak teks, gambar mengambang, serta campuran huruf.

**Peringkat siswa antar kelas.** Secara teknis mudah tetapi dampaknya di sekolah biasanya negatif.

**Reliabilitas KR-20 dan Cronbach alpha.**

---

## 14. Tahapan pengerjaan

| Tahap | Isi | Perkiraan |
| --- | --- | --- |
| 0 | Kerangka Laravel, seluruh migrasi sekaligus, autentikasi empat peran, impor siswa dari Excel, kelas dan mapel dan pengampu | 2 minggu |
| 1 | Menulis soal PG dan esai di dalam paket, unggah template dengan pratinjau, unggah gambar | 2 minggu |
| 2 | Perakitan paket, alur persetujuan operator, penjadwalan sesi ruang, penempatan peserta, papan pantau setoran | 1 minggu |
| 3 | Mesin ujian: layar siswa, IndexedDB, sinkronisasi, waktu, papan pantau pengawas, buka kembali | 3 minggu |
| 4 | Koreksi otomatis, koreksi esai, rilis nilai, rekap dan ekspor, analisis butir soal | 1 minggu |
| 5 | Uji coba satu kelas lalu serentak seratus siswa, pelatihan pengawas. Simulasi (bagian 7.13) untuk gladi bersihnya | 1 minggu |
| 6 | Buku nilai guru, rapor wali kelas, papan rapor operator (bagian 7.11). Ekspor e-Rapor tetap menunggu template | 2 minggu |
| 7 | Ulangan harian yang dipegang guru sendiri, nilainya masuk buku nilai (bagian 7.12) | 1 minggu |

Migrasi ditulis sekaligus di tahap nol, tidak sepotong sepotong menyusul, karena mengubah skema setelah ada data jauh lebih mahal.

Tahap satu punya nilai tersendiri. Begitu selesai, guru sudah bisa menulis soal sungguhan sementara sisanya dibangun. Itu memotong jalur kritis paling berbahaya yaitu menunggu guru mengumpulkan soal di minggu terakhir.

### Kriteria selesai tiap tahap

**Tahap 0 selesai kalau:** operator bisa membuat tahun ajaran, mengimpor satu berkas Excel berisi 30 siswa, mencetak kartu ujian, dan keempat peran bisa masuk ke halaman kosongnya masing masing. Seluruh tabel di `skema_database.sql` sudah ada di database lewat migrasi.

**Tahap 1 selesai kalau:** seorang guru bisa mengunggah template berisi 50 soal sungguhan beserta gambarnya, memperbaiki dua kesalahan di layar pratinjau, menyimpan, lalu menemukan soal itu lewat penyaring bab.

**Tahap 2 selesai kalau:** guru merakit paket 40 soal secara otomatis berdasarkan aturan bab, operator menyetujui dan mengunci, lalu menjadwalkan satu sesi ruang berisi 30 siswa dari dua kelas berbeda.

**Tahap 3 selesai kalau:** 30 siswa bisa mengerjakan ujian sampai selesai, jaringan dimatikan di tengah selama lima menit tanpa ada jawaban yang hilang, satu HP dimatikan lalu dinyalakan dan melanjutkan dari jawaban terakhir dengan sisa waktu yang benar, dan pengawas berhasil membuka kembali ujian satu siswa.

**Tahap 4 selesai kalau:** nilai pilihan ganda keluar otomatis, guru mengoreksi seluruh esai satu soal dalam satu layar, nilai dirilis, dan berkas ekspor berhasil diimpor ke e-Rapor tanpa penyuntingan manual.

**Tahap 5 selesai kalau:** uji coba serentak seratus siswa berjalan tanpa siswa yang kehilangan jawaban, dan pengawas bisa menjalankan sesinya hanya berbekal satu lembar panduan.

### Empat aturan selama pengerjaan

1. Jangan pindah ke tahap berikutnya sebelum tahap sekarang jalan dari ujung ke ujung
2. Pakai data nyata sejak tahap satu. Data karangan menyembunyikan hampir semua masalah
3. Jangan menambah fitur di luar dokumen ini sampai tahap lima selesai. Catat idenya, kerjakan nanti
4. Tanggal uji coba adalah tanggal mati di kalender. Kalau pengerjaan molor, yang dipotong adalah fitur bukan uji coba

Di tahap tiga, uji di HP murah bukan di HP sendiri. Android kelas bawah dengan RAM 2 GB dan Chrome versi lama adalah patokan yang sebenarnya.

### Risiko terbesar

Risiko terbesar bukan teknis melainkan guru tidak mengumpulkan soal tepat waktu. Tetapkan tenggat pengumpulan dua minggu sebelum ujian, bukan satu minggu.

Risiko kedua adalah pengerjaan sendirian sambil mengajar. Sepuluh minggu di atas hanya berlaku kalau tidak ada minggu yang hilang karena kegiatan sekolah. Sediakan cadangan dua minggu.

---

## 15. Lampiran: bentuk template Excel

Empat berkas terpisah, satu lembar per berkas, petunjuk enam baris di bagian atas lembar yang sama.

**Bentuknya menurun seperti menulis soal di Word,** keputusan pemilik produk 12 Oktober 2026. Lembar hanya punya tiga kolom: `NO`, `BAGIAN`, dan `ISI` yang lebar dengan teks terlipat. Satu soal satu blok baris ke bawah dengan urutan seperti soal di Word. Template sudah berisi satu blok contoh berwarna abu abu lalu 100 blok kosong bernomor 1 sampai 100, jadi guru tinggal mengetik di kolom ISI.

Kolom NO dan BAGIAN dikunci tanpa kata sandi, jadi guru hanya bisa mengetik di kolom ISI. Format sel, tinggi baris, dan lebar kolom tetap boleh diubah. Blok contoh ikut terkunci. Akibatnya guru tidak bisa menambah baris, jadi lebih dari 100 soal memakai berkas kedua yang diunggah ke paket yang sama.

Baris berlatar biru muda boleh dikosongkan. Kolom ISI berformat teks, supaya Excel tidak mengubah `1/2` jadi tanggal atau `50%` jadi 0,5. Petunjuknya juga mengingatkan guru mengklik dua kali sel sebelum menempel teks dari Word, karena tempel biasa memecah paragraf ke baris di bawahnya.

Jenis soal dibaca dari berkasnya, bukan dipilih guru saat mengunggah. Kolom MATERI dan LEVEL dibuang, karena sejak 21 September tidak dibaca layar manapun. Berkas lama berbentuk mendatar, satu baris satu soal dengan kolom bernama, tetap terbaca. Kolomnya dikenali lewat nama, dan isi MATERI serta LEVEL diabaikan.

**Template pilihan ganda**

Blok: `CERITA` · `SOAL` · `GAMBAR` · `A` · `B` · `C` · `D` · `E` · `KUNCI`

KUNCI memakai daftar pilihan A sampai E. Gambar soal ditempel langsung di baris GAMBAR, dan sejak 19 November 2026 gambar pilihan ditempel di baris pilihannya, A sampai E. Pilihan yang hanya bergambar terhitung terisi dan boleh jadi kunci. Dua gambar di satu pilihan ditandai salah. Gambar dipasangkan ke soal lewat sel pojok kiri atasnya, jadi boleh dikecilkan atau menutupi baris lain asal pojok kiri atasnya tetap di blok soal itu. Dua gambar di satu soal ditandai salah. GAMBAR yang hanya berisi nama berkas gambar ditandai salah, dan guru diminta menempel gambarnya. CERITA ditulis lengkap di soal pertamanya, dan soal berikutnya dari cerita yang sama cukup diisi `SAMA`. Cerita yang ditulis lengkap dan sama, tanpa menghitung selisih spasi, juga jadi satu kelompok. `SAMA` tanpa cerita di soal sebelumnya ditandai salah di layar periksa.

**Template pilihan ganda kompleks**

Blok sama, tetapi KUNCI diisi beberapa huruf dipisah koma, spasi, atau titik koma, contoh `A,C,E`. Satu huruf yang salah atau menunjuk pilihan kosong membuat seluruh kunci soal itu ditolak di layar periksa, bukan dipotong diam diam.

**Template PG kategori**

Blok: `CERITA` · `SOAL` · `GAMBAR` · `KUNCI`

SOAL berisi satu pernyataan. KUNCI memakai daftar pilihan Benar dan Salah, dan B atau S juga diterima. Huruf B di sini berarti Benar, bukan pilihan B, karena jenisnya dibaca dari nama lembar Soal PG Kategori. Kunci lain ditolak di layar periksa. Tidak ada baris A sampai E, karena pilihannya selalu Benar dan Salah.

**Template esai**

Blok: `CERITA` · `SOAL` · `GAMBAR`

Tidak ada bagian kunci jawaban, pembahasan, maupun skor maksimal, karena esai dinilai guru pembuat soal setelah ujian dan tiap esai bernilai 10 (bagian 7.3). SKOR MAKSIMAL dibuang 12 Oktober 2026, jadi esai dikenali dari nama lembarnya. Berkas lama yang masih memuat SKOR MAKSIMAL tetap terbaca sebagai esai dan angkanya diabaikan.

**Rumus di template** ditulis dengan tanda yang sama dengan yang disisipkan papan Rumus (bagian 7.2), di sel SOAL, CERITA, atau pilihan. Tanda itu terbaca apa adanya dan ikut terbawa saat soal diunduh lagi.

| Tulis di sel | Tampil di HP siswa |
| --- | --- |
| `[[x+1/x−2]]` | pecahan bertumpuk |
| `x^2`, `x^(a+b)` | pangkat |
| `x_1`, `U_(n+1)` | indeks |
| `^(2)log 8` | ²log 8 |
| `∫_(0)^(2) x dx` | integral dengan batas |
| `∑_(i=1)^(n) i` | sigma dengan batas |
| `lim_(x→0) f(x)` | limit |
| `√(x+1)`, `∛(8)` | akar bergaris atas |

**Soal paket bisa diunduh dalam bentuk template** (keputusan pemilik produk 17 November 2026). Tombol Unduh Excel ada di halaman paket guru dan Periksa paket operator. Satu berkas per jenis soal, karena satu template hanya satu jenis, jadi paket berisi PG dan esai menghasilkan dua berkas yang dipilih dari kartu kecil. Gambar soal dan gambar cerita ikut ditempel, cerita ditulis lengkap di soal pertamanya lalu `SAMA`, dan berkasnya bisa diunggah balik lewat Unggah Excel tanpa diubah. Gembok pilihan, soal yang tidak diacak, dan bobot tidak ikut karena template tidak punya tempatnya. Paket yang disegel tidak bisa diunduh siapapun, dan percobaannya tercatat seperti membuka paket terkunci.

**Template siswa, guru, dan mata pelajaran berbentuk polos** sejak 12 November 2026, keputusan pemilik produk. Lembar data hanya berisi judul kolom di baris 1, dan isi mulai baris 2, tanpa petunjuk dan tanpa baris contoh. Cara mengisinya ditulis ringkas, tiga sampai lima baris, di lembar kedua bernama Cara mengisi. Kolom NO dibuang. Kolom dikenali lewat judulnya, dan berkas lama yang berjudul di baris 7 dengan baris contoh di baris 8 tetap terbaca. Berkas yang tidak punya judul kolom wajibnya ditolak dengan kalimat bukan template. Template soal guru tidak ikut.

**Template siswa**

Satu berkas untuk seluruh sekolah.

`NISN` · `NAMA` · `KELAS` · `JURUSAN` · `ROMBEL` · `AGAMA`

Sejak 13 November 2026 JURUSAN dan AGAMA ditulis per siswa, karena satu kelas boleh berisi beberapa jurusan. AGAMA berupa daftar pilihan enam agama, dan ejaan lain yang lazim seperti Budha dirapikan sendiri. JURUSAN yang kosong mengikuti jurusan kelasnya, atau satu satunya jurusan yang ditulis untuk kelas itu di berkas. Siswa yang sudah terdaftar tetap dilewati, tetapi jurusan dan agamanya yang masih kosong diisi dari berkas, jadi sekolah cukup mengunggah ulang berkas lengkapnya.

Sejak 3 Oktober 2026 hanya lima kolom, dan sejak 12 November 2026 empat karena NO dibuang, supaya TU atau operator Dapodik bisa mengisinya tanpa penjelasan. Kolom KELAS menawarkan daftar kelas tahun ajaran aktif sekolah itu, jadi templatenya dibuat ulang setiap diunduh. Daftarnya hanya saran. Kelas yang belum ada ikut dibuat saat impor, dan jenjangnya dibaca dari awal nama kelas, misalnya X TKJ 1, XI DKV 2, atau 7A. Kelas baru yang namanya tidak diawali jenjang ditolak di barisnya. Jurusan kelas baru hanya diisi kalau seluruh barisnya satu jurusan, dan untuk kelas lama hanya mengisi jurusan yang masih kosong. Kolom NISN berformat teks supaya nol di depan tidak hilang. NISN yang sudah terdaftar dilewati dan ditandai di layar periksa, sehingga berkas yang sama boleh diunggah ulang. Username dan kata sandi dibuat sistem.

**KELAS boleh berisi jenjang saja** (keputusan pemilik produk 16 November 2026). Jenjang itu digabung dengan JURUSAN siswanya, jadi X dengan DKV masuk kelas X DKV, atau satu satunya kelas jurusan itu seperti X DKV 1. Kalau belum ada, kelasnya dibuat. Kalau jurusan itu punya beberapa kelas, misalnya X FARMASI A dan X FARMASI B, barisnya ditolak dan operator mengisi ROMBEL atau menulis kelas lengkapnya, karena kelas tercetak di kartu ujian dan daftar hadir dan dipakai menjadwalkan ruang. Membagi siswa rata menurut nama ditawarkan dan tidak dipilih. Jenjang tanpa JURUSAN tetap jadi kelas bernama jenjang itu.

**Kolom ROMBEL untuk kelas paralel** (keputusan pemilik produk 16 November 2026). Isinya huruf atau nomor kelas paralel, misalnya A atau 2, dan boleh kosong. X, FARMASI, dan A menjadi kelas X FARMASI A, dicocokkan persis dan dibuat kalau belum ada. Siswa yang terlanjur masuk satu kelas dipecah lewat halaman Siswa: centang beberapa siswa lalu Pindah ke kelas, yang hanya mengganti kelas di tahun ajaran aktif. Tiap kelas paralel punya wali kelasnya sendiri.

**Hapus semua untuk unggah ulang** (keputusan pemilik produk 16 November 2026). Halaman impor siswa, guru, dan mata pelajaran masing masing punya tombol Hapus semua, lewat konfirmasi, supaya data yang terlanjur diimpor bisa diulang. Yang sudah dipakai selalu dilewati dan disebut jumlahnya: siswa yang sudah ikut ujian atau punya nilai buku dan rapor, guru yang sudah membuat paket atau soal, memegang buku nilai, atau mengawas, dan mapel yang sudah dipakai paket, soal, atau buku nilai. Hapus siswa hanya menyasar kelas tahun ajaran aktif dan siswa tanpa kelas, dan kelas yang jadi kosong ikut dihapus kecuali sudah dipakai paket, buku nilai, atau rapor.

**Template guru**

Satu berkas untuk seluruh sekolah.

`NAMA` · `WALI KELAS`

WALI KELAS ditambah 16 November 2026 atas keputusan pemilik produk. Isinya nama kelas tahun ajaran aktif yang diwalikan guru itu, dengan daftar pilihan kelas, dan boleh kosong. Kelas yang belum ada dan kelas yang ditulis untuk dua guru di unggahan yang sama jadi kesalahan di barisnya. Guru yang sudah terdaftar tetap tidak dibuat ulang, tetapi wali kelasnya diisi, dan wali lama kelas itu ditimpa isi berkas dengan tanda di layar periksa.

Keputusan pemilik produk 3 Oktober 2026. Mapel dan kelas tidak ditanyakan, karena guru memilihnya sendiri saat membuat paket. Kolom NIP dibuang di hari yang sama, karena guru sekolah swasta kebanyakan tidak punya NIP dan kolomnya hampir selalu kosong.

Akibatnya satu satunya tanda pengenal guru tinggal namanya. Nama yang sudah terdaftar dilewati, begitu juga nama yang diulang di dalam satu berkas, jadi berkas yang sama tetap boleh diunggah ulang. Harganya dua guru yang namanya sama persis dianggap satu orang, dan layar periksa menandai baris yang dilewati supaya operator melihatnya sebelum menyimpan. Username dan kata sandi dibuat sistem dan terbaca di tabel akun guru.

**Template mata pelajaran**

`NAMA` · `KODE` · `JURUSAN` · `AGAMA` · `JENJANG`

JENJANG ditambah 15 Desember 2026, misalnya `X` atau `X, XI`, dan kosong berarti semua jenjang. Jenjang yang tidak dikenal ditolak di barisnya.

Keputusan pemilik produk 12 November 2026. Polos seperti template siswa dan guru. JURUSAN berupa daftar pilihan dari jurusan di data siswa dan kelas, AGAMA berupa daftar enam agama, dan keduanya kosong berarti mapel umum. Satu mapel paling banyak satu dari keduanya. Kolom AGAMA ditambah 28 November 2026, karena mapel agama yang masuk lewat Excel dulu selalu jadi Umum dan tidak menyaring siswanya. Kolom dikenali lewat judulnya, jadi letaknya boleh tertukar. Kode yang sudah terdaftar atau diulang di unggahan yang sama dilewati, sama dengan NISN dan nama guru, jadi berkas yang sama aman diunggah ulang. Formulir Tambah mata pelajaran tetap ada.

**Yang tidak ada di dalam berkas soal**

Nama guru, mata pelajaran, dan kelas tidak ditulis di template. Itu data satu berkas bukan data per soal, jadi ditanyakan aplikasi lewat pilihan dropdown saat mengunggah. Guru tidak perlu mengetiknya sama sekali.

---

## 16. Yang masih terbuka

- [ ] Berkas template impor nilai e-Rapor dari sekolah, untuk menyamakan bentuk ekspor
- [ ] Satu guru menyiapkan 50 soal sungguhan lengkap dengan gambar sebagai data uji
- [ ] Pendaftaran VPS dan domain. Jenis VPS sudah diputuskan di bagian 5.2, tinggal memilih penyedia yang memenuhi tiga syaratnya
- [ ] Uji beban 2.500 perangkat di server sebelum sekolah pertama masuk, lihat PANDUAN.md bagian Uji beban
- [x] ~~Batas maksimal tambahan waktu pada tombol buka kembali, usulan 30 menit~~. Diputuskan 9 Oktober 2026 tanpa pilihan menit, lihat bagian 7.6
- [ ] Buka kembali sesudah ruang ditutup. Siswanya tidak bisa masuk karena token ruang sudah dihapus, dan tertahan mengerjakan sampai operator menekan kumpulkan sekarang
