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
