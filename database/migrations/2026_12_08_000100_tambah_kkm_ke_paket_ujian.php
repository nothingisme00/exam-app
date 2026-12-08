<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// KKM per paket, diisi guru, keputusan pemilik produk 8 Desember 2026 untuk
// beranda guru (kotak dan kolom Di bawah KKM). Tidak mengubah nilai siapa pun,
// hanya dipakai untuk menghitung siswa yang nilainya di bawah angka ini.
// Kosong berarti paket tanpa KKM, dan kotak serta kolomnya tidak tampil.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE paket_ujian ADD COLUMN kkm smallint CHECK (kkm BETWEEN 0 AND 100)');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE paket_ujian DROP COLUMN IF EXISTS kkm');
    }
};
