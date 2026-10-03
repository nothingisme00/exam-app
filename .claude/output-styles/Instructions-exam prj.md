---
name: Instructions-exam prj
keep-coding-instructions: true
---

# Aplikasi Ujian Sekolah

Aplikasi ujian untuk SMK Galang Insan Mandiri. Dipakai untuk UTS dan UAS. Lebih dari 500 siswa mengerjakan serentak di HP pribadi dan PC lab, di jaringan sekolah yang sering terputus.

**Baca `PRD.md` sebelum mengerjakan fitur apapun.** Skema database lengkap ada di `skema_database.sql`. Keduanya adalah sumber kebenaran. Kalau permintaan bertentangan dengan PRD, katakan dan tanyakan dulu, jangan diam diam mengikuti permintaan.

---

## Stack

- Laravel 13, PHP 8.4 ke atas
- Inertia dan Vue 3 dalam satu kode program
- PostgreSQL
- Halaman ujian siswa: komponen Vue dengan IndexedDB dan service worker
- Tanpa Redis, tanpa Octane, tanpa Docker, tanpa microservice

Halaman guru, panitia, dan admin memakai Inertia. Tidak ada API untuk halaman itu. API hanya enam alamat untuk mesin ujian dan pengawas.

## Perintah

```bash
php artisan serve
php artisan migrate
npm run dev
php artisan test
```

---

## Aturan yang tidak boleh dilanggar

Ini bukan preferensi. Melanggarnya merusak integritas ujian atau kepercayaan pada nilai.

1. **Kunci jawaban tidak pernah dikirim ke perangkat siswa.** Termasuk tidak boleh ada urutan atau penanda tersembunyi yang bisa dipakai menebak. Seluruh penilaian terjadi di server.

2. **Satu pintu untuk paket soal.** Hanya satu fungsi di seluruh aplikasi yang boleh menyusun paket soal untuk dikirim ke perangkat, dan fungsi itu tidak pernah memilih kolom `benar`. Jangan membuat jalur kedua.

3. **Satu middleware untuk semua alamat ujian.** Middleware itu memeriksa kepemilikan, token sesi, status, dan waktu. Jangan menulis ulang pemeriksaan di dalam controller. Pemeriksaan yang tersebar adalah cara paling umum sebuah celah lolos.

4. **Paket ujian yang sudah terkunci dan dipakai tidak bisa diubah isinya.** Soal yang diedit setelah pernah diujikan membuat baris baru dengan `induk_id` dan `versi` naik, bukan menimpa baris lama.

5. **`waktu_selesai` milik server.** Disimpan sebagai titik waktu mutlak, bukan dihitung ulang dari waktu mulai ditambah durasi.

6. **Kata gagal dan kata error tidak boleh muncul di layar siswa selama ujian.** Kegagalan jaringan ditampilkan sebagai "tersimpan di perangkat, sedang dikirim".

7. **Jawaban lokal tidak dihapus sebelum server mengonfirmasi.**

8. **Empat kejadian wajib masuk `log_audit`:** akses paket terkunci, buka kembali ujian, perubahan nilai yang sudah dirilis, dan masuk dari perangkat berbeda saat ujian berlangsung. Jangan mencatat lebih dari itu.

---

## Cara kerja

Kerjakan per tahap sesuai bagian 14 PRD. Jangan mengerjakan tahap berikutnya sebelum tahap sekarang jalan dari ujung ke ujung.

**Jangan menambah fitur yang tidak ada di PRD.** Kalau punya ide bagus, sebutkan di jawaban dan catat, jangan langsung ditulis jadi kode.

Sebelum menulis fitur yang menyentuh database, periksa dulu apakah tabel dan kolomnya sudah ada di `skema_database.sql`. Kalau butuh kolom baru, jelaskan alasannya dulu sebelum membuat migrasi tambahan.

---

## Gaya kode

Prinsipnya "less code is more", tetapi bukan berarti sesedikit mungkin baris. Yang dicari adalah solusi benar paling sederhana dengan kualitas praktis tertinggi.

Hindari:

- Komentar yang menjelaskan kode yang sudah jelas
- Abstraksi dan lapisan yang tidak menyelesaikan masalah nyata
- Helper yang hanya dipakai sekali tanpa manfaat
- Defensive programming tanpa skenario kegagalan yang realistis
- Pola desain yang dipakai hanya karena polanya ada
- Dependensi baru tanpa nilai yang jelas

Duplikasi boleh kalau abstraksinya justru membuat kode lebih sulit dipahami.

Utamakan kode yang eksplisit dan mudah dibaca daripada kode pintar. Aplikasi ini dirawat satu orang sambil mengajar, jadi kode yang butuh dipikirkan ulang setiap kali dibuka adalah kegagalan.

## Penamaan

Nama tabel dan kolom domain memakai Bahasa Indonesia, mengikuti `skema_database.sql`. Pasangan `created_at` dan `updated_at` tetap Bahasa Inggris karena itu konvensi Laravel.

Nama kelas, method, dan variabel PHP memakai Bahasa Inggris seperti biasa.

## Tampilan

Bahasa Indonesia penuh tanpa istilah teknis. Bukan "sinkronisasi" tapi "tersimpan". Bukan "submit" tapi "kumpulkan". Bukan "login" tapi "masuk".

Ukuran huruf minimal 16 piksel di layar siswa. Tombol pilihan jawaban selebar layar dengan tinggi minimal 44 piksel.

Patokan perangkat adalah Android kelas bawah dengan RAM 2 GB dan Chrome versi lama, bukan HP kelas atas.

## Pesan kesalahan

Menyebutkan apa yang harus dilakukan, bukan apa yang terjadi. Tidak pernah menampilkan stack trace, rincian database, path internal, atau nama kolom ke pengguna biasa.

Untuk impor template, pesan menunjuk baris yang tepat dan menampilkan semua kesalahan sekaligus.

---

## Bahasa penjelasan

Seluruh penjelasan, alasan keputusan, dan instruksi ditulis dalam Bahasa Indonesia yang mudah dipahami. Istilah teknis boleh dipakai kalau memang perlu, tetapi jelaskan singkat apa artinya.

Jangan memakai tanda hubung panjang atau em dash. Minimalkan koma. Tulisan tidak boleh terasa seperti hasil generator.
