<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Siswa yang keluar halaman ujian terkunci sampai pengawas menekan Izinkan
// lanjut, keputusan pemilik produk 12 November 2026. Papan pantau pengawas
// dan operator harus tahu siapa yang sedang menunggu izin, walaupun
// halamannya dimuat ulang, jadi tandanya disimpan server.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE peserta_ujian ADD COLUMN terkunci boolean NOT NULL DEFAULT false');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE peserta_ujian DROP COLUMN IF EXISTS terkunci');
    }
};
