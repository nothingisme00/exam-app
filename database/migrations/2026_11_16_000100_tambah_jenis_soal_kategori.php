<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// PG kategori: satu pernyataan yang dijawab Benar atau Salah, keputusan pemilik
// produk 16 November 2026. Pilihannya tetap dua baris pilihan_soal, Benar dan
// Salah, jadi yang bertambah hanya nama jenisnya.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared("ALTER TYPE jenis_soal ADD VALUE IF NOT EXISTS 'kategori'");
    }

    // Nilai enum tidak bisa dicabut tanpa membuat ulang tipenya, dan soal
    // kategori yang sudah ditulis akan menahannya.
    public function down(): void {}
};
