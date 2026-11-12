# Aplikasi Ujian Sekolah

Aplikasi ujian berbasis web untuk sekolah. Dipakai untuk UTS, UAS, dan ulangan
harian, dikerjakan ratusan siswa serentak di HP pribadi dan PC lab, di jaringan
sekolah yang sering terputus.

Kode ini tertutup dan tidak untuk dipakai umum.

## Isinya

- **Ujian tetap jalan saat jaringan putus.** Jawaban tersimpan di perangkat
  siswa lalu terkirim sendiri begitu jaringan pulih.
- **Soal ditulis guru** di aplikasi atau lewat template Excel, termasuk soal
  cerita, gambar, dan rumus.
- **Jadwal, token ruang, dan papan pantau pengawas** untuk hari ujian.
- **Penilaian di server.** Pilihan ganda dinilai otomatis, esai dikoreksi guru,
  lengkap dengan analisis butir soal.
- **Buku nilai dan rapor** untuk guru dan wali kelas.
- **Banyak sekolah dalam satu pemasangan,** masing masing dengan tampilan dan
  langganannya sendiri.

## Dibangun dengan

Laravel 13, PHP 8.4, Inertia dan Vue 3, PostgreSQL. Halaman ujian siswa memakai
IndexedDB dan service worker.

## Dokumen

| Berkas | Isinya |
| --- | --- |
| `PRD.md` | Keputusan produk dan tahapan pengerjaan |
| `skema_database.sql` | Bentuk database |
| `DESIGN.md` | Sistem tampilan |
| `PANDUAN.md` | Menjalankan, memasang di server, dan cadangan |
