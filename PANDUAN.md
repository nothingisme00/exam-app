# Panduan menjalankan dan memasang

Cara menyalakan aplikasi di laptop, beta lewat internet, memasang di server,
dan memulihkan cadangan. Dipindah dari `README.md` pada 12 November 2026
supaya halaman depan repo tetap ringkas.

Sumber kebenaran ada di tiga berkas. `PRD.md` untuk keputusan produk,
`skema_database.sql` untuk bentuk database, dan `DESIGN.md` untuk tampilan.
Kalau kode dan ketiga berkas itu berbeda, yang salah adalah kodenya.

## Yang dibutuhkan di komputer ini

PHP 8.4 dan PostgreSQL tidak dipasang lewat installer biasa, jadi keduanya tidak
ikut ke PATH dan tidak ada di daftar layanan Windows.

| Bagian | Letaknya |
| --- | --- |
| PHP 8.4.25 | `C:\php84\php.exe` |
| Node 24 lewat nvm, tidak ada di PATH | `D:\nvm\nodejs` |
| PostgreSQL 18 | `%USERPROFILE%\pgsql18\pgsql\bin` |
| Data PostgreSQL | `%USERPROFILE%\pgsql18\data` |
| Catatan server | `%USERPROFILE%\pgsql18\server.log` |

PHP bawaan XAMPP di `C:\xampp2` masih 8.2 dan tidak disentuh. Laravel 13 butuh
8.3 ke atas, jadi jangan memakai `php` yang ada di PATH.

## Menjalankan sehari hari

Klik dua kali `jalankan.bat` di folder ini. Berkas itu menyalakan database,
Laravel, tampilan, dan penjadwal, lalu membuka browser sendiri. Tiga jendela
hitam yang muncul jangan ditutup selama aplikasi dipakai. Penjadwal menutup
ruang ujian yang sudah lewat waktunya tiap menit. Tanpa jendela itu ruang yang
lupa ditutup tetap tertulis berjalan.

Kalau sudah selesai, klik dua kali `matikan.bat`.

Sisa bagian ini menjelaskan apa yang sebenarnya dikerjakan kedua berkas itu,
untuk dipakai kalau ada yang tidak beres.

Tiga langkah, dua jendela terminal. Semua dijalankan dari folder proyek.

**Satu, nyalakan PostgreSQL.** Cukup sekali setiap kali komputer dihidupkan.
Servernya memakai porta 5433, bukan 5432.

```powershell
& "$env:USERPROFILE\pgsql18\pgsql\bin\pg_ctl.exe" -D "$env:USERPROFILE\pgsql18\data" -l "$env:USERPROFILE\pgsql18\server.log" -o "-p 5433" start
```

Memastikan sudah hidup:

```powershell
& "$env:USERPROFILE\pgsql18\pgsql\bin\pg_ctl.exe" -D "$env:USERPROFILE\pgsql18\data" status
```

**Dua, jalankan Laravel** di jendela terminal pertama. Biarkan terbuka.

```powershell
C:\php84\php.exe artisan serve
```

**Tiga, jalankan Vite** di jendela terminal kedua. Biarkan terbuka juga.

```powershell
npm run dev
```

Lalu buka `http://127.0.0.1:8000`. Masuk dengan salah satu akun di bawah.

Menutupnya cukup tekan Ctrl+C di kedua terminal. PostgreSQL boleh dibiarkan
hidup, atau dimatikan dengan:

```powershell
& "$env:USERPROFILE\pgsql18\pgsql\bin\pg_ctl.exe" -D "$env:USERPROFILE\pgsql18\data" stop
```

## Menyiapkan dari nol

Hanya perlu kalau proyeknya baru disalin ke komputer lain.

```powershell
composer install
npm install
copy .env.example .env
C:\php84\php.exe artisan key:generate
& "$env:USERPROFILE\pgsql18\pgsql\bin\createdb.exe" -p 5433 -U postgres ujian
& "$env:USERPROFILE\pgsql18\pgsql\bin\createdb.exe" -p 5433 -U postgres ujian_test
C:\php84\php.exe artisan migrate --seed
New-Item -ItemType Junction -Path public\storage -Target "$PWD\storage\app\public"
```

Baris terakhir membuat gambar soal bisa dibuka. Tanpa itu gambarnya tersimpan
tetapi tampil rusak di layar guru dan HP siswa. Jangan memakai
`artisan storage:link`, di Windows ia mengaku berhasil padahal gagal.

Template soal Excel boleh berisi gambar yang ditempel guru, sampai 10 MB.
Batas bawaan PHP hanya 2 MB, jadi di laptop ini ubah dua baris di
`C:\php84\php.ini`, lalu jalankan ulang `artisan serve`:

```ini
upload_max_filesize = 10M
post_max_size = 20M
```

Tanpa itu template di atas 2 MB ditolak dengan pesan berkasnya terlalu besar.
Gambar dari halaman tulis soal tetap dikecilkan di browser lewat
`resources/js/gambar.js`.

## Perintah yang sering dipakai

```powershell
C:\php84\php.exe artisan migrate
C:\php84\php.exe artisan migrate:fresh --seed --drop-types
C:\php84\php.exe artisan test
C:\php84\php.exe vendor\bin\pint
npm test
npm run build
```

`php artisan ujian:bersihkan-gambar` menghapus gambar soal yang tidak dipakai
soal manapun dan sudah lebih dari sehari. Tambahkan `--lihat-saja` untuk
memeriksa dulu tanpa menghapus.

`php artisan ujian:hapus-soal-kembar` menghapus soal yang terduplikasi di paket
yang masih ditulis guru, misalnya karena tombol simpan ditekan dua kali saat
sinyal lemah. Jalankan sekali di server sesudah pembaruan 19 November 2026,
mulai dengan `--lihat-saja` untuk melihat daftarnya dulu.

`php artisan ujian:buka-ruang-sendiri` membuka ruang ujian sekolah yang mematikan
mode pengawas di Pengaturan, 10 menit sebelum jam mulai. Penjadwal menjalankannya
tiap menit, jadi biasanya tidak perlu diketik. Kalau penjadwal mati, membuka
beranda Pengawasan sebagai operator juga membuka ruangnya.

`npm test` menjalankan tes mesin ujian di sisi perangkat, yaitu antrian
jawaban, sinkronisasi saat jaringan mati, dan hitung mundur. Bagian itu
seluruhnya berjalan di HP siswa jadi tidak bisa dijaga `artisan test`.

`--drop-types` wajib ikut setiap kali menyegarkan database, karena skema memakai
tipe ENUM PostgreSQL dan menyegarkan tanpa itu hanya membuang tabelnya saja.

## Kalau layarnya kosong putih

Tiga penyebab yang sudah pernah terjadi, urut dari yang paling sering.

**Vite belum jalan.** Jendela terminal kedua tertutup atau `npm run dev` belum
dijalankan. Nyalakan lagi.

**Berkas `public/hot` tertinggal.** Kalau `npm run dev` pernah mati mendadak,
berkas itu masih menunjuk alamat Vite yang sudah tidak ada, jadi halamannya
memuat berkas yang tidak pernah datang. Hapus `public/hot`, lalu jalankan
`npm run dev` lagi atau `npm run build` kalau mau memakai berkas hasil bangun.

**Blade lama masih tersimpan.** Sesudah menaikkan versi paket lewat Composer,
jalankan `C:\php84\php.exe artisan view:clear`. Inertia versi 3 menulis data
halaman dengan cara berbeda dari versi 2, dan Blade yang sudah dikompilasi
masih memakai cara lama sampai dibersihkan.

## Zona waktu

Aplikasi memakai `Asia/Jakarta` lewat `APP_TIMEZONE` di `.env`, dan sambungan
PostgreSQL dipaksa memakai zona yang sama di `config/database.php`.

Keduanya wajib sama. Laravel menulis titik waktu tanpa menyebutkan zonanya dan
PostgreSQL membacanya memakai zona sambungan, jadi kalau berbeda setiap
`waktu_selesai` ujian bergeser berjam jam tanpa ada yang menyadarinya sampai
hari H. `tests/Feature/WaktuServerTest.php` menjaga hal ini.

## Database

Dua database di server yang sama. `ujian` untuk bekerja, `ujian_test` dipakai
`artisan test` dan isinya dihapus setiap kali tes berjalan.

## Akun untuk mencoba

Dibuat oleh `artisan db:seed` beserta satu tahun ajaran aktif, tiga mata
pelajaran, dan satu kelas. Bukan data sungguhan.
Di server dengan `APP_ENV=production` perintah itu menolak jalan, dan
superadmin pertama dibuat lewat `php artisan ujian:buat-superadmin`.

| Peran | Yang diketik saat masuk | Kata sandi |
| --- | --- | --- |
| Pemilik sistem | `superadmin` | `rahasia123`, lalu kode dari Google Authenticator |
| Operator sekolah | `operator` | `rahasia123` |
| Guru | `budi` | `rahasia123` |
| Siswa | `kmnt23456` | `rahasia123` |

Database yang dibuat sebelum 3 Oktober 2026 memberi siswa itu username acak
lewat migrasi `username_untuk_akun_lama`, karena dulu ia masuk dengan NISN.
Kata sandinya tetap. Username yang berlaku ada di kartu ujiannya, menu Siswa di
layar operator.

## Beta lewat internet tanpa domain

Laptop ini jadi server, dan Cloudflare Tunnel gratis memberi alamat HTTPS
sementara seperti `https://kata-acak.trycloudflare.com`. Tanpa akun dan tanpa
domain. HTTPS wajib, karena tanpa itu browser tidak menyalakan service worker
dan memuat ulang ujian saat jaringan mati tidak ikut teruji.

Datanya di database terpisah `ujian_beta` dan setelannya di `.env.production`
(tidak masuk git), jadi data dev tidak tersentuh. Mode debug dan devtools
Inertia mati di sana.

**Sekali saja.** `cloudflared` dan database `ujian_beta` sudah dipasang 13
Oktober 2026. Yang tersisa membuat superadmin:

```powershell
$env:APP_ENV='production'; C:\php84\php.exe artisan ujian:buat-superadmin
```

Lalu masuk sebagai superadmin dan buat sekolah beserta operatornya.

**Menyalakan.** Klik dua kali `beta.bat`. Di jendela Tunnel cari alamat
berakhiran `.trycloudflare.com`, itu yang dibagikan. Mematikan tetap lewat
`matikan.bat`.

Batasannya:

1. `artisan serve` di Windows melayani satu permintaan sekaligus. Cukup untuk
   satu kelas sekitar 40 siswa. Selama impor siswa berjalan, yang lain
   menunggu. Uji 500 serentak tetap butuh VPS.
2. Laptop wajib menyala, tidak tidur, dan tersambung internet.
3. Alamatnya berganti tiap `beta.bat` dijalankan ulang, jadi link pengawas dan
   alamat masuk dibagikan ulang.
4. Jangan menyalakan `jalankan.bat` bersamaan. `npm run dev` membuat
   `public/hot` lagi dan HP orang lain mendapat layar putih.
5. Kunci notifikasi HP pengawas sudah diisi di `.env.production` 13 November
   2026, jadi notifikasi keluar halaman bisa dicoba di HP lewat alamat beta.
   `NOTIFIKASI_OPENSSL_CONF` di sana wajib tetap ada, karena PHP di Windows
   tidak bisa mengenkripsi notifikasi tanpa letak `openssl.cnf`.

## Menyewa VPS Domainesia untuk pemakaian sebulan

Keputusan 16 November 2026: satu sekolah di bawah 500 siswa, data siswa
sungguhan, sebulan saja. Dipakai **Cloud VPS Lite 4GB Domainesia**, lokasi
**Jakarta**: 3 core, 4 GB RAM, 60 GB NVMe, IP khusus, snapshot otomatis gratis.
Rp243.000 dengan promo 10%, sekitar Rp269.700 dengan PPN (Rp299.700 kalau
promo tidak terpasang). Tidak bertagihan
per jam, jadi ini pengecualian dari PRD bagian 5.2. Harga dibaca dari layar
keranjang tanggal itu dan bisa berubah.

Langkah di dalam server sama dengan bagian Memasang di server di bawah. Yang
dijelaskan di sini hanya cara memesan dan menyiapkan alamatnya. Tulisan
bertanda (cek di layar) belum saya lihat langsung, jadi nama menunya bisa
sedikit berbeda.

**Siapkan dulu:** akun Domainesia, cara bayar (transfer, QRIS, atau kartu),
laptop Windows dengan PowerShell, dan pengelola kata sandi untuk menyimpan
kata sandi server.

### A. Beli domain

1. Masuk ke domainesia.com, menu Domain, cari nama yang diinginkan, misalnya
   `ujiansekolahku`. Pilih ekstensi yang paling murah, `.com` atau `.my.id`
   juga cukup. Beli, bayar.
2. Alamat yang dipakai nanti diawali `ujian.`, misalnya
   `ujian.ujiansekolahku.com`. Catat persis tulisannya.

Domain dibeli di Domainesia juga supaya DNS-nya satu panel dengan VPS.

### B. Pesan VPS

Buka domainesia.com/vps, pilih **Cloud VPS Lite 4GB**, lalu isi formulirnya
dari atas ke bawah:

| Kotak | Isi |
| --- | --- |
| Lokasi Server | Jakarta, ID |
| Siklus | 1 Bulan |
| Aplikasi dan OS | Tab **Sistem Operasi**, pilih **Ubuntu 24.04**. Jangan pilih aplikasi atau panel seperti cPanel |
| Snapshot Otomatis | Biarkan menyala, gratis |
| Hostname | Alamat tadi, misalnya `ujian.ujiansekolahku.com` |
| Password | Kata sandi untuk masuk sebagai root. 8 sampai 20 huruf, ada huruf kapital, angka, dan simbol selain `$`, `/`, `\`. Simpan di pengelola kata sandi |

Masuk atau daftar, periksa Ringkasan di sisi kanan, lalu bayar. Total sekitar
Rp269.700 kalau promo terpasang, Rp299.700 kalau belum.

Sesudah dibayar, VPS jadi dalam beberapa menit. Buka daftar layanan Cloud VPS
di akun Domainesia (cek di layar), catat **alamat IP**-nya, misalnya
`103.xx.xx.xx`.

Perpanjangannya Rp270.000 per bulan. Kalau hanya butuh sebulan, jangan bayar
tagihan bulan kedua dan matikan perpanjangan otomatis kalau ada (cek di
layar).

### C. Arahkan domain ke VPS

1. Di akun Domainesia buka domainnya, menu Kelola DNS (cek di layar).
2. Tambah rekaman: Tipe **A**, Nama **ujian**, Tujuan **alamat IP VPS**.
3. Hapus rekaman A atau AAAA lain dengan nama `ujian` kalau ada.
4. Tunggu 5 sampai 30 menit, lalu periksa dari PowerShell di laptop:

   ```powershell
   nslookup ujian.ujiansekolahku.com
   ```

   Alamat yang muncul harus sama dengan IP VPS. Kalau belum, tunggu lalu
   ulangi. Jangan lanjut ke langkah D selama belum sama, karena skrip gagal di
   langkah HTTPS.

### D. Siapkan kunci masuk dari laptop

Skrip mematikan masuk lewat kata sandi, jadi tanpa kunci ini Anda terkunci di
luar. Semua perintah di PowerShell, sekali saja:

```powershell
ssh-keygen -t ed25519
```

Tekan Enter tiga kali. Lalu salin kuncinya ke server. Diminta kata sandi,
isi dengan Password dari langkah B:

```powershell
type $env:USERPROFILE\.ssh\id_ed25519.pub | ssh root@ALAMAT_IP "mkdir -p ~/.ssh && cat >> ~/.ssh/authorized_keys"
```

Ganti `ALAMAT_IP` dengan IP VPS. Kalau muncul pertanyaan yes atau no tentang
sidik jari, ketik `yes`. Uji:

```powershell
ssh root@ALAMAT_IP
```

Kalau langsung masuk tanpa kata sandi, ketik `exit`. Kalau masih minta kata
sandi, ulangi perintah salin tadi. Jangan lanjut sebelum langsung masuk.

### E. Pasang aplikasi

Ikuti bagian **Memasang di server, Pertama kali** di bawah tanpa perubahan.
Ganti `ujian.namadomain.id` di sana dengan alamat Anda, misalnya
`ujian.ujiansekolahku.com`.

### F. Uji beban sebelum data siswa masuk

Jalankan uji beban di bagian Uji beban dengan `PERANGKAT=500` terhadap server
yang masih kosong. Tiga core cukup untuk satu sekolah, yaitu sekitar 25
permintaan per detik. Kalau gagal, Domainesia punya paket lebih besar yang
bisa dinaikkan dari panel (cek di layar), jangan memasukkan data siswa dulu.

### G. Selesai sebulan

1. Sesudah nilai dirilis, buat dump database dan arsip gambar lalu unduh ke
   laptop. `cadangan.sh` tidak dipakai karena butuh rclone ke penyimpanan
   penyedia lain. Perintahnya ada di `deploy/PANDUAN-VPS.txt` langkah 9.
2. Minta operator menekan Unduh seluruh data sekolah di Pengaturan.
3. Simpan `.env`, terutama `APP_KEY`, di pengelola kata sandi.
4. Jangan bayar tagihan bulan kedua. Server berhenti sendiri, dan data
   sesudahnya tidak bisa dibaca lagi.

Yang tidak berlaku di Domainesia: langkah H-2 memperbesar VPS di bagian Pekan
ujian. Kalau kelak ada tiga sekolah atau lebih yang ujian di jam yang sama,
pindah ke penyedia bertagihan per jam sesuai PRD 5.2.

## Memasang di server

Keputusan 30 September 2026, alasannya ada di PRD bagian 5.2 dan 5.3.

| Hal | Pilihan |
| --- | --- |
| Tempat | VPS cloud penyedia lokal dengan pusat data di Jakarta, misalnya IDCloudHost atau Biznet Gio |
| Syarat saat mendaftar | Tagihan per jam, bisa diperbesar dan diperkecil sendiri, pusat data di Indonesia |
| Tahun pertama, di bawah 500 siswa serentak | 2 vCPU, 4 GB, 40 GB SSD sepanjang tahun |
| Kalau sekolah bertambah, bulan biasa | 2 vCPU, 4 GB |
| Kalau sekolah bertambah, pekan ujian | Diperbesar ke 8 vCPU, 16 GB, lalu diperkecil lagi |
| Sistem | Ubuntu 24.04 LTS |
| Cadangan | Penyimpanan objek di penyedia lain, terenkripsi |

Pemakaian sebulan di Domainesia Cloud VPS Lite 4GB adalah pengecualian dari
jitabel ini, lihat bagian Menyewa VPS Domainesia di atas.
ji
Semua skripnya ada di folder `deploy/`. Belum pernah dijalankan di server
sungguhan, jadi pemasangan pertama perlu diawasi baris demi baris.

### Pertama kali

Siapkan dulu tiga hal: proyek ini sudah jadi repositori git pribadi di
GitHub, domain sudah diarahkan ke alamat IP VPS, dan kunci SSH laptop sudah
bisa dipakai masuk sebagai root (`ssh-copy-id root@ALAMAT_IP`).

1. Dari laptop, salin folder `deploy` lalu jalankan penyiapan server:

   ```bash
   scp -r deploy root@ALAMAT_IP:/root/
   ssh root@ALAMAT_IP
   bash /root/deploy/siapkan-server.sh ujian.namadomain.id surel@namadomain.id
   ```

   Sesudah ini root tidak bisa masuk lagi. Masuk sebagai `pengelola`.

2. Tempel kunci yang dicetak di akhir skrip ke GitHub, Settings, Deploy keys,
   tanpa izin tulis.

3. Ambil kodenya sebagai pengguna `ujian`, yaitu pemilik kode tanpa sudo:

   ```bash
   ssh pengelola@ujian.namadomain.id
   sudo -iu ujian
   git clone git@github.com:AKUN/REPO.git /var/www/ujian
   cd /var/www/ujian
   cp deploy/env-produksi.contoh .env
   nano .env
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   bash deploy/pasang.sh
   php artisan ujian:buat-superadmin
   ```

   Di `.env` isi `APP_URL` dan `DB_PASSWORD`. Kata sandi database ada di
   `~/sandi-database.txt`.

   Masuk pertama kali sebagai superadmin langsung diminta memindai QR dengan
   Google Authenticator, lalu diberi delapan kode cadangan sekali pakai.
   Simpan kodenya di pengelola kata sandi. Kalau HP hilang, masuk dengan salah
   satu kode itu lewat tombol Pakai kode cadangan, lalu buat kode baru di
   Pengaturan. Kalau kode cadangannya juga hilang:

   ```bash
   php artisan ujian:matikan-dua-langkah USERNAME
   ```

   Sesudah itu masuk lagi dan pindai QR baru.

   Buat juga kunci notifikasi HP pengawas, lalu tempel dua baris yang
   dicetaknya ke `.env` dan jalankan `php artisan config:cache && sudo /usr/bin/systemctl reload php8.4-fpm`. Tanpa kunci
   ini alarm keluar halaman hanya berbunyi selama papan pantau terbuka.
   Jangan diganti sesudah sekolah memakainya, karena semua HP pengawas
   berhenti menerima notifikasi sampai papan pantaunya dibuka lagi.

   ```bash
   php artisan ujian:buat-kunci-notifikasi
   ```

4. Salin isi `.env` ke pengelola kata sandi. Yang paling penting adalah
   `APP_KEY`, karena kata sandi kartu siswa terenkripsi dengan kunci itu dan
   cadangan database tidak bisa dibaca tanpanya.

5. Siapkan tujuan cadangan lewat `rclone config`, masih sebagai `ujian`.
   Buat dua remote:
   - Remote pertama jenis S3 ke penyimpanan objek di penyedia lain, misalnya
     bernama `penyimpanan`.
   - Remote kedua jenis crypt bernama `cadangan`, yang menunjuk
     `penyimpanan:nama-bucket`.

   Simpan kata sandi crypt-nya di pengelola kata sandi. Lalu jalankan
   `bash deploy/cadangan.sh` sekali dan pastikan berkasnya muncul.

6. Uji pulih sekali, caranya di bawah. Cadangan yang belum pernah dicoba
   dipulihkan sama dengan tidak punya cadangan.

7. Pasang pemantau gratis seperti UptimeRobot ke `https://DOMAIN/up`, dengan
   pemberitahuan ke Telegram. Hanya pemantau dari luar yang bisa mengabari
   kalau server mati total.

8. Nyalakan laporan Telegram, caranya di bagian Laporan server ke Telegram.

9. Jalankan uji beban di bagian bawah sebelum data sungguhan masuk.

### Laporan server ke Telegram

Server mengabari Telegram Anda kalau disk atau RAM hampir habis, CPU sangat
sibuk, database mati, penjadwal berhenti, cadangan malam gagal, atau galat
aplikasi menumpuk. Satu masalah dikabari sekali, diingatkan lagi tiap enam
jam, lalu dikabari Pulih. Tiap pukul 06.00 ada ringkasan pagi.

1. Di Telegram, buka **@BotFather**, kirim `/newbot`, beri nama, lalu salin
   tokennya.
2. Buka **@userinfobot**, kirim pesan apa saja, lalu salin angka Id Anda.
3. Kirim satu pesan apa saja ke bot baru Anda, supaya bot boleh membalas.
4. Di server, isi tiga baris di `.env`:

   ```bash
   TELEGRAM_TOKEN=token-dari-botfather
   TELEGRAM_CHAT_ID=angka-id-anda
   TELEGRAM_RAHASIA=hasil-openssl-rand-hex-24
   ```

   Rahasianya dibuat dengan `openssl rand -hex 24`.
5. Sebagai pengguna ujian: `php artisan config:cache && sudo /usr/bin/systemctl reload php8.4-fpm && php artisan ujian:pasang-telegram`.
   Memuat ulang PHP wajib. PHP di server tidak membaca ulang setelan yang
   berubah (`opcache.validate_timestamps = 0`), jadi tanpa itu bot diam karena
   rahasianya tidak cocok. Berlaku untuk setiap perubahan `.env`.
6. Kirim `status` ke bot. Balasannya berisi disk, RAM, database, dan
   seterusnya.
7. Server tanpa rclone, misalnya Domainesia sebulan, menambah
   `PANTAU_CADANGAN=false` di `.env` lalu menjalankan perintah langkah 5. Tanpa itu
   pemantau melapor cadangan gagal terus. Pastikan snapshot penyedia menyala.

**Kabar server mati total lewat Healthchecks.io.** Bot di atas tidak bisa
mengabari kalau servernya sendiri mati, dan kabar Telegram di UptimeRobot
berbayar. Healthchecks gratis dan bekerja terbalik: server melapor hidup tiap
5 menit, dan kalau laporannya berhenti, Healthchecks mengabari Telegram.

1. Di healthchecks.io buat pemeriksaan bernama `Server ujian`, Period 5
   menit, Grace 10 menit. Salin alamat pingnya, jangan disebar.
2. Integrations, Telegram, ikuti petunjuknya, lalu centang Telegram di
   pemeriksaan tadi.
3. `sudo nano /etc/cron.d/ujian`, lalu di ujung baris `ujian:pantau-server`
   (baris yang sama) tambahkan
   ` && curl -fsS -m 10 --retry 3 https://hc-ping.com/ALAMAT-ANDA > /dev/null`
4. Dalam 5 menit pemeriksaannya hijau.

UptimeRobot ke `/up` tetap dipakai lewat surel atau aplikasinya di HP, untuk
keadaan server hidup tapi website tidak bisa dibuka.

### Cadangan ke Telegram

Untuk server tanpa rclone, misalnya Domainesia yang tidak punya snapshot. Tiap
pukul 01.15 server mengirim ke chat bot Anda: database utuh beserta tanda
tangan kepala sekolah, lalu gambar yang baru sejak kiriman sebelumnya. Malam
pertama mengirim semua gambar. Semuanya dikunci kata sandi sebelum keluar
server, dan berkas di atas 45 MB dipotong jadi beberapa bagian.

**Menyalakan**, sebagai pengguna ujian:

1. Buat kata sandi: `openssl rand -hex 24`. **Simpan di pengelola kata sandi
   bersama `APP_KEY`.** Tanpa kata sandi ini cadangannya tidak bisa dibuka
   siapa pun, termasuk Anda.
2. Di `.env` tambahkan `CADANGAN_SANDI=kata-sandi-tadi`, dan ubah
   `PANTAU_CADANGAN=true`.
3. `php artisan config:cache && sudo /usr/bin/systemctl reload php8.4-fpm`
4. Kirim yang pertama sekarang: `php artisan ujian:cadangan-telegram`. Berkasnya
   muncul di chat bot.

**Jangan menghapus chat bot,** karena gambar hanya dikirim sekali.

**Membuka cadangan.** Unduh dari Telegram berkas database terbaru beserta
semua berkas gambar dari yang paling lama, salin ke server, lalu:

```bash
# Bagian yang terpotong disambung dulu, urut nomornya
cat database.tar.enc.001 database.tar.enc.002 > database.tar.enc
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -in database.tar.enc -out database.tar
tar -xf database.tar          # isinya ujian.dump dan private/ttd

# Uji pulih ke database terpisah, sama dengan bagian Memulihkan cadangan
sudo -u postgres createdb -O ujian ujian_pulih
pg_restore --no-owner -d ujian_pulih ujian.dump

# Gambar: buka semua kiriman gambar, dari yang paling lama
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -in gambar.tar.enc -out gambar.tar
tar -xf gambar.tar -C /var/www/ujian/storage/app/public
```

`openssl` menanyakan kata sandi cadangan. Berkas yang tidak terpotong tidak
perlu disambung.

**Server yang dipasang sebelum 21 November 2026** belum punya baris pemantau
di cron. Sekali saja, sebagai pengelola:

```bash
echo '*/5 * * * * ujian cd /var/www/ujian && php artisan ujian:pantau-server >> /dev/null 2>&1' | sudo tee -a /etc/cron.d/ujian
```

Perintah yang bisa dikirim ke bot, hanya dari nomor Anda:

| Ketik | Yang terjadi |
| --- | --- |
| `status` | Laporan saat itu juga |
| `bersihkan cache` | Membuang baris cache yang kedaluwarsa |
| `sapu gambar` | Menyebut gambar tanpa pemilik, lalu menghapusnya kalau dibalas `YA` |
| `muat ulang php` | Memuat ulang PHP dalam 5 menit kalau dibalas `YA`. Ditolak selama ada ruang ujian berjalan |

`YA` hanya berlaku 2 menit. Perintah lain dibalas daftar ini. Tidak ada
perintah bebas, jadi HP yang hilang tidak sama dengan memegang server.

### Memasang kode baru

```bash
ssh pengelola@ujian.namadomain.id
sudo -iu ujian
cd /var/www/ujian && bash deploy/pasang.sh
```

Skrip itu menolak jalan dalam tiga keadaan. Pertama kalau `.env` bukan
produksi, karena `APP_ENV=local` membuka devtools Inertia yang merekam isi
setiap halaman untuk siapapun. Kedua kalau `APP_DEBUG` menyala. Ketiga kalau
ada ruang ujian yang sedang berjalan. Untuk perbaikan darurat di tengah ujian
tambahkan `--paksa`, dan pahami bahwa HP siswa yang sedang ujian bisa
kehilangan berkas tampilannya.

**Server yang dipasang sebelum 12 Oktober 2026** masih memakai batas unggah
2 MB, karena `pasang.sh` tidak menyentuh pengaturan PHP dan Nginx. Sekali saja,
sebagai pengelola:

```bash
sudo tee -a /etc/php/8.4/fpm/conf.d/99-ujian.ini <<'INI'
upload_max_filesize = 10M
post_max_size = 20M
INI
sudo sed -i 's/client_max_body_size 10m;/client_max_body_size 20m;/' /etc/nginx/sites-available/ujian
sudo nginx -t && sudo systemctl reload nginx && sudo systemctl restart php8.4-fpm
```

**Server yang dipasang sebelum 9 Desember 2026** masih memutus permintaan
sesudah 60 detik, padahal Unduh zip PDF per mapel satu jenjang di Hasil ujian
bisa lebih lama. Sekali saja, sebagai pengelola:

```bash
sudo sed -i 's/fastcgi_hide_header X-Powered-By;/fastcgi_hide_header X-Powered-By;\n        fastcgi_read_timeout 180s;/' /etc/nginx/sites-available/ujian
sudo nginx -t && sudo systemctl reload nginx
```

### Pekan ujian

**H-2.** Perbesar VPS ke 8 vCPU 16 GB dari panel penyedia. Biasanya server
dinyalakan ulang beberapa menit, jadi jangan dilakukan pagi hari ujian.
Sesudah hidup, periksa `https://DOMAIN/up`, jalankan uji beban singkat
dengan `PERANGKAT=500`, lalu jalankan cadangan manual dan periksa
`tail ~/cadangan.log`.

**Selama pekan ujian** jangan memasang kode baru.

**Sesudah ujian terakhir** dan nilai dirilis, jalankan cadangan manual lalu
perkecil lagi ke 2 vCPU 4 GB.

Setelan PHP-FPM sengaja tidak perlu diubah saat VPS diperbesar atau
diperkecil. Alasannya ada di komentar `deploy/siapkan-server.sh`.

### Memulihkan cadangan

Uji pulih ke database terpisah, supaya database sungguhan tidak tersentuh:

Tujuannya berisi dua awalan. `dump/TANGGAL/` untuk dump database, satu per
malam dan disimpan dua pekan. `berkas/` untuk gambar soal dan logo, satu
salinan yang terus ditambahi, bukan satu salinan per malam.

```bash
sudo -u postgres createdb -O ujian ujian_pulih
sudo -iu ujian
rclone lsd cadangan:ujian/dump
rclone copy cadangan:ujian/dump/TANGGAL ~/pulih
pg_restore --no-owner -d ujian_pulih ~/pulih/ujian-TANGGAL.dump
psql -d ujian_pulih -c "SELECT count(*) FROM pengguna"
rclone ls cadangan:ujian/berkas | head
```

Kalau jumlah akunnya masuk akal, hapus lagi dengan
`sudo -u postgres dropdb ujian_pulih` dan `rm -rf ~/pulih`.

Memulihkan berkas unggahannya sendiri, kalau suatu saat perlu:

```bash
rclone copy cadangan:ujian/berkas /var/www/ujian/storage/app/public
```

Nama berkas gambar adalah sidik isinya, jadi memulihkan di atas berkas yang
sudah ada aman dan tidak menggandakan apapun.

### Uji beban

Dijalankan dari laptop terhadap server yang belum berisi data sungguhan,
supaya angka di PRD bagian 5.3 diukur, bukan ditebak.

Di server, sebagai `ujian`:

```bash
php artisan db:seed --class=UjiBebanSeeder --force
```

Seeder itu menolak jalan kalau sudah ada sekolah. Ia membuat lima sekolah
berisi 500 siswa masing masing, satu paket 40 soal, dan ruang ruang yang
sedang berjalan. Daftar akunnya ditulis ke
`storage/app/private/uji-beban.json`. Salin berkas itu ke laptop:

```bash
scp pengelola@ujian.namadomain.id:/var/www/ujian/storage/app/private/uji-beban.json tests/beban/
```

Di laptop, pasang k6 sekali lewat `winget install k6`, lalu:

```powershell
$env:ALAMAT = "https://ujian.namadomain.id"; k6 run tests/beban/ujian.js
```

Lulus kalau `http_req_duration` p95 di bawah 500 milidetik, tidak ada balasan
5xx, dan CPU server di bawah 70 persen menurut `htop` selama uji berjalan.
Setiap perangkat maya memakai memori laptop. Kalau laptopnya tidak kuat,
turunkan lewat `$env:PERANGKAT = 1000`.

Setiap perangkat maya mengirim jawaban tiap 5 detik, irama terberat HP sejak
18 November 2026. HP yang diam berkabar tiap 10 detik, jadi untuk meniru ujian
biasa jalankan dengan `$env:JEDA = 10`.

Jangan mengganti `SESSION_DRIVER` dan `CACHE_STORE` menjadi `file`, walaupun
database yang jadi leher botol. Dengan sesi berkas, menyalakan kode dari HP
superadmin tidak lagi mengeluarkan perangkat lain, dan dengan cache berkas
hitungan pembatas masuk tidak atomik. `deploy/pasang.sh` menolak memasang
dengan setelan itu. Catat angkanya dan alamat yang paling lambat, lalu ukur
jumlah query alamat itu sebelum mengubah apapun.

Sesudah selesai, kosongkan database sebelum data sungguhan masuk:

```bash
php artisan migrate:fresh --drop-types --force
php artisan ujian:buat-superadmin
```
