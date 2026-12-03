<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Ruang susulan dari rumah, keputusan pemilik produk 3 Desember 2026. Ruang
// ini tidak punya kursi, pengawas, maupun token yang dibagikan: terbuka sendiri
// di jamnya, dan link pengawas, daftar hadir, absen pengawas, serta Salin
// semua token melewatinya. Tandanya di jadwal, bukan ditebak dari semua
// siswanya yang diizinkan dari rumah, karena ruang sekolah biasa yang semua
// siswanya diizinkan dari rumah tetap ruang sekolah. Kolom berdefault tidak
// menulis ulang tabelnya.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE sesi_ujian ADD COLUMN dari_rumah boolean NOT NULL DEFAULT false');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE sesi_ujian DROP COLUMN IF EXISTS dari_rumah');
    }
};
