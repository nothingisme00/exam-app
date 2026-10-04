<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Jawaban mentah siswa dibuang sebulan sesudah ujian terakhir paket itu
// selesai, keputusan pemilik produk 4 Oktober 2026. Ia tabel terberat yang
// tumbuh tiap ujian, sekitar 1,3 GB setahun untuk lima sekolah, sedangkan
// sesudah tahun ajaran berjalan tidak ada lagi yang membacanya.
//
// Nilai dan skor tidak ikut terbuang karena tersimpan di peserta_ujian, jadi
// rapor dan rekap tetap utuh.
//
// Kolom ini perlu supaya layar Hasil bisa membedakan "tidak ada siswa yang
// menjawab" dari "jawabannya sudah dibuang". Tanpa penanda itu, analisis butir
// soal ujian lama tampil sebagai tabel kosong dan terbaca seperti aplikasi
// rusak. Satu kolom per paket, bukan per peserta, karena pembuangan selalu
// sepaket.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE paket_ujian ADD COLUMN jawaban_dibuang_pada timestamptz;');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE paket_ujian DROP COLUMN IF EXISTS jawaban_dibuang_pada;');
    }
};
