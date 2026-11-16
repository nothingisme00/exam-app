# Video tutorial guru

Video panduan guru, 1920x1080, sekitar 5,5 menit, dibuat dengan Remotion dari
tangkapan layar aplikasi sungguhan di `public/layar`. Hasil render ada di
`out/tutorial-guru.mp4`.

## Isi

- `src/naskah.ts`: delapan bab, masing masing daftar langkah berisi caption,
  gerak kamera, kursor, klik, ketikan, dan sorotan. Mengubah caption cukup di
  sini, tidak perlu mengambil tangkapan ulang.
- `src/langkah.ts`: menghitung detik tiap kejadian dari daftar langkah. Kecepatan
  seluruh video diatur lewat angka di bagian atasnya (lama gerak kamera, lama
  gerak kursor, lama langkah paling sedikit, huruf per detik).
- `src/kotak.ts`: letak tombol di tangkapan layar, dalam piksel layar 1366x768.
- `src/Bingkai.tsx`: latar biru, jendela browser, dan bilah caption.
- `src/KartuBab.tsx` dan `src/Sampul.tsx`: kartu bab, pembuka, penutup.

## Musik dan efek suara

Musik latar, bunyi klik, dan desir pindah bab dibuat sendiri oleh
`alat/buat-suara.mjs`, tanpa sampel rekaman, jadi bebas hak cipta. Tempo,
akor, dan panjangnya diatur di bagian atas skrip itu. Untuk membuat ulang:

```powershell
node alat/buat-suara.mjs
npx remotion ffmpeg -y -i public/suara/musik.wav -b:a 192k public/suara/musik.mp3
Remove-Item public/suara/musik.wav
```

Untuk memakai lagu lain, timpa `public/suara/musik.mp3`. Panjang lagunya harus
paling sedikit sepanjang video, dan volumenya diatur di `src/TutorialGuru.tsx`.

## Render

Nama folder induk berisi `!!` (Kerjaa!!), dan pembangun Remotion salah membaca
tanda itu. Jalankan dari huruf drive sementara:

```powershell
subst V: "D:\Dokumen\Abang Punya\Kerjaa!!\05 - Kerja GIM\Exam App Project\video-tutorial"
cd V:\
$env:PATH = "D:\nvm\nodejs;$env:PATH"
npx remotion studio                       # pratinjau di browser
npx remotion render TutorialGuru out/tutorial-guru.mp4 --codec=h264 --crf=20 --audio-bitrate=192k
subst V: /D
```

## Video alur guru (motion graphic)

Empat video bergaya motion graphic di `src/alur/`, terpisah dari video
tangkapan layar di atas. Layar aplikasinya digambar ulang, bukan difoto.

| Komposisi | Isi |
| --- | --- |
| `Alur1Soal` | Buat paket, tulis soal, Kirim |
| `Alur2Ujian` | Daftar hadir, token, papan pantau, Tutup sesi |
| `Alur3Nilai` | Koreksi esai, rekap, buku nilai, rapor |
| `AlurGuru` | Ketiganya bersambung dengan pembuka dan penutup |

- `src/alur/naskah.ts`: semua judul, kalimat, dan lama tiap adegan. Mengubah
  tulisan cukup di sini.
- `src/alur/Soal.tsx`, `Ujian.tsx`, `Nilai.tsx`: gambar bergerak tiap adegan,
  ditulis sebagai garis waktu dalam detik.
- `src/alur/Ui.tsx`: tiruan tombol, kartu, lencana, dan HP dengan warna aplikasi.
- `src/alur/Panggung.tsx`: kerangka adegan, teks di kiri dan gambar di kanan.
- Tiap adegan juga terdaftar sendiri di folder `Adegan-alur` Remotion Studio,
  misalnya `Alur-tulisSoal`, supaya bisa dilihat tanpa memutar seluruh video.

```bash
npx remotion render AlurGuru out/AlurGuru.mp4 --codec=h264 --crf=20 --audio-bitrate=192k
```

## Tiga video utama (tangkapan layar, latar putih)

Dua video untuk guru dan satu untuk pengawas, disambung dari rancangan yang
sama dengan sembilan video di atas, berlatar putih dengan huruf Google Sans.

| Komposisi | Untuk | Isi |
| --- | --- | --- |
| `Guru1Soal` | Guru | Masuk sampai Kirim ke operator, termasuk Excel dan bank soal |
| `Guru2Nilai` | Guru | Koreksi esai, rekap, cetak, dan rilis nilai |
| `Pengawas` | Pengawas | Mengawas ujian dari HP |

- Daftar bab tiap video ada di `VIDEO_UTAMA`, paling bawah `src/naskah.ts`.
- `src/VideoUtama.tsx` merangkainya dan mengulang musik untuk video yang lebih
  panjang dari lagunya.
- `src/Tema.tsx` berisi warna latar biru (bawaan) dan latar putih. Komponen
  bersama membaca warnanya dari `useTema()`, jadi video lama tetap biru.
- Google Sans ada di `public/huruf/`, diunduh dari Google Fonts.

```bash
npx remotion render Guru1Soal out/Guru1Soal.mp4 --codec=h264 --crf=22 --audio-bitrate=192k
```

## Mengambil ulang tangkapan layar

Tangkapan di `public/layar` diambil dari aplikasi yang sedang jalan, lewat
skrip di `alat/`. Ambil ulang setiap kali tampilan atau alur aplikasi berubah,
supaya video tidak menunjukkan layar lama.

1. Jalankan aplikasi dengan database kosong, lalu isi data contoh video:
   `alat/ulang.sh` (mengosongkan database `ujian` lalu menjalankan
   `alat/data-video.php`). Di laptop Windows cukup `php artisan migrate:fresh`
   lalu `php video-tutorial/alat/data-video.php`. Bagian `soal` memakai data
   guru yang baru pertama kali masuk, jadi isi datanya dengan argumen `kosong`
   (`alat/ulang.sh kosong`). Bagian `bank`, `nilai`, dan `pengawas` memakai
   data penuh tanpa argumen.
2. `node alat/tangkap.mjs soal`, lalu sesudah data penuh `node alat/tangkap.mjs bank nilai pengawas`, membuka aplikasi lewat
   Playwright, menyimpan tangkapan dengan nama yang sama, dan mencatat letak
   tiap tombol di `alat/kotak.json`. Satu bagian bisa diambil sendiri. Isi
   bagiannya di `alat/bagian-*.mjs`.
3. `node alat/tulis-kotak.mjs` menyusun `src/kotak.ts` dari ukuran itu.
4. Kalau alurnya berubah, sesuaikan langkah di `src/naskah.ts`.

`alat/isi-paket.php`, `alat/nilai-esai.php`, dan `alat/keadaan-pengawas.php`
dipanggil skrip tangkapan untuk menyiapkan keadaan yang sulit dicapai lewat
layar, misalnya paket berisi 20 soal atau siswa yang terputus.

## Video lengkap membuat soal

Komposisi `GuruSoalLengkap`, sekitar 17 menit, di folder Video-utama. Tutorial
khusus pembuatan soal untuk guru, dari akun yang diberikan operator sampai
paket terkirim, dalam 19 bab bernomor:

1. Akun dari operator dan lupa kata sandi
2. Masuk ke aplikasi
3. Akun saya
4. Beranda
5. Membuat paket soal
6. Mengenal halaman paket
7. Menulis pilihan ganda
8. Gambar dan rumus
9. PG kompleks dan esai
10. Mengubah soal
11. Template Excel
12. sampai 15. Mengisi template: pilihan ganda, PG kompleks, esai, dan
    soal dengan cerita
16. Unggah dan periksa
17. Kalau ada yang salah
18. Mengambil dari bank soal
19. Mengirim ke operator, dan kalau dikembalikan

Naskahnya di `src/naskahSoalLengkap.ts`. Temponya sengaja tidak terburu-buru:
`susun` di `src/langkah.ts` menerima faktor `lambat`, dan video ini memakai
`LAMBAT` 1,4, yang memperpanjang semua jeda dan memperlambat ketikan. Video
lain tetap memakai tempo biasa. Empat adegan Excel tiruan ada di
`src/Excel.tsx` sebagai `LEMBAR` (`pgLengkap`, `pgk`, `esai`, `cerita`),
sedangkan `pg` dipakai video ringkas `Guru1Soal`.

Tangkapannya berawalan `L` dan diambil dalam satu cerita yang runtut di atas
data kosong:

```bash
sh video-tutorial/alat/ulang.sh kosong
```

```bash
PHP_DOCKER=ujian-php84 NODE_PATH=$(npm root -g) node video-tutorial/alat/tangkap.mjs soal-lengkap
```

```bash
node alat/tulis-kotak.mjs
```

Bagian `soal-lengkap` (`alat/bagian-soal-lengkap.mjs`) urutannya begini:

1. Masuk sebagai operator, memotret lembar akun guru, lalu membuat kata sandi
   baru untuk Budi. Kata sandinya dikembalikan lewat
   `alat/soal-lengkap.php sandi-budi`.
2. Masuk sebagai Budi dan membuat paket.
3. Menulis lima soal: PG, PG bergambar, PG berumus, PG kompleks, dan esai.
4. Mengunggah tiga berkas sekaligus, lalu satu berkas yang salah dan
   memperbaikinya.
5. Mengirim paket, lalu paketnya dikembalikan operator dengan catatan.

Berkas Excel contohnya di `tangkap/`, disusun dari template asli lewat:

```bash
php video-tutorial/alat/buat-berkas-contoh.php
```

## Video promosi

Komposisi `Promosi`, 2 menit 30 detik, untuk sekolah calon pelanggan. Nama
produk di video ini **Asesmen Digital Sekolah** dengan slogan "Dari soal,
ujian, sampai rapor" (`NAMA_APLIKASI` dan `SLOGAN` di naskah). Nama bawaan
aplikasinya belum diganti, jadi tangkapan layar masuk di dalamnya masih
bertuliskan Ujian Sekolah.

Naskahnya di `src/promo/naskah.ts`, dan semua waktunya ditulis dalam ketukan
musik. Musiknya 100 BPM: satu ketukan 18 bingkai, satu birama 72 bingkai (2,4
detik). Ada 62 birama adegan ditambah setengah birama ekor musik, tepat 4500
bingkai. Kalau jumlah birama sebuah adegan diubah, `AWAL_ADEGAN` di
`alat/buat-musik-promo.mjs` wajib ikut, supaya isian drum dan jeda napasnya
tetap jatuh di pergantian adegan.

Adegan berganti tepat di awal birama lewat lima transisi bergantian di
`src/promo/Transisi.tsx` (`diagonal`, `iris`, `tirai`, `kisi`, `pintu`),
dipilih lewat kunci `transisi` tiap adegan. Semuanya bentuk tanpa tulisan,
dan adegan lama memudar lebih dulu supaya transisi tidak memotong layar yang
masih penuh.

Musiknya dibuat sendiri dari nol, bebas hak cipta:

```bash
node alat/buat-musik-promo.mjs
```

```bash
ffmpeg -y -i public/suara/promo.wav -b:a 192k public/suara/promo.mp3
```

Tangkapan layar siswa (`s0` sampai `s4`) diambil di atas data penuh dengan
bagian `siswa`, yang membuka Ruang 2 lewat `alat/buka-ruang.php`:

```bash
PHP_DOCKER=ujian-php84 NODE_PATH=$(npm root -g) node video-tutorial/alat/tangkap.mjs siswa
```

Nomor kontak di penutup diisi lewat prop `kontak`, kosong berarti tidak
ditulis:

```bash
npx remotion render Promosi out/Promosi.mp4 --props='{"kontak":"WA 08xx xxxx xxxx"}'
```

**Tanpa teks getar.** Tulisan hanya memudar dan bergeser sekali lalu diam di
piksel bulat. Tidak ada pantulan (`MEMANTUL`), goyang, ketik huruf, maupun zoom
atau geser pelan di atas tangkapan, karena tulisan kecil di tangkapan tampak
bergetar saat posisinya berubah sedikit demi sedikit. Yang boleh berdenyut
mengikuti ketukan hanya bentuk tanpa tulisan. Sudah diperiksa dengan
membandingkan dua bingkai berurutan: tulisan dan layar perangkat sama persis.

Gerak interaktifnya di `src/promo/Gerak.tsx`, ditulis sebagai `aksi` per
adegan di naskah: kursor atau jari yang menekan tombol tepat di ketukan,
layar yang didorong seperti pindah halaman, sorotan, kaca pembesar, ikon yang
tergambar, titik sinyal, dan riak alarm. Letak tombol diambil dari
`src/kotak.ts`, jadi kalau tangkapan diambil ulang, kursornya ikut pindah.
Bagian `siswa` di `alat/tangkap.mjs` mengukur `siswaBerikutnya`,
`siswaJawab2`, `siswaStatus`, dan `siswaNama`, dan menjawab soal dengan benar
dari teks "a × b".

Kotak penanda punya satu gaya (sudut 12, garis 3, jarak 6):

- **Sorotan** meredupkan layar perangkat kecuali bagian yang dimaksud.
- **Kaca pembesar** meredupkan layar, lalu kartu berlabel terbuka tepat di
  atas bagian aslinya. Letaknya dihitung sendiri dari kotaknya dan dijepit ke
  tepi video, jadi tidak ada angka letak di naskah dan tidak ada garis
  penghubung. Potongannya diberi ruang 10 piksel CSS dan bantalan putih 14
  piksel. Kartunya diam sejak awal, yang melebar hanya `clip-path`-nya.
- Kaca pembesar selalu ditutup (`sampai`) sebelum layar asalnya berganti, dan
  tiap interaksi diberi minimal sekitar 5 ketukan supaya sempat terbaca.
