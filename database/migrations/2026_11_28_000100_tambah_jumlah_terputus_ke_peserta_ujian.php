<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Berapa kali HP siswa diam lebih lama dari batas Terputus di papan pantau
// lalu berkabar lagi, untuk Laporan gladi di Simulasi. Keputusan pemilik
// produk 28 November 2026, berlaku semua ujian. Dulu server hanya tahu kabar
// terakhir, jadi HP yang terputus lalu pulih tidak meninggalkan jejak. Kolom
// berdefault tidak menulis ulang tabelnya, jadi aman di tabel peserta yang
// sedang dipakai, tetapi tetap jalankan di luar jam ujian.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE peserta_ujian ADD COLUMN jumlah_terputus smallint NOT NULL DEFAULT 0');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE peserta_ujian DROP COLUMN IF EXISTS jumlah_terputus');
    }
};
