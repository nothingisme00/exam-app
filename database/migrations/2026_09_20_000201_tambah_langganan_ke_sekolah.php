<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Aplikasi ini dipakai lebih dari satu sekolah, jadi superadmin butuh
// tempat mencatat sampai kapan tiap sekolah berhak memakainya.
//
// Hanya dua kolom, dan sengaja tidak ada tabel tagihan atau riwayat
// pembayaran. Pembayarannya sendiri masih di luar aplikasi, dan membuat
// tabelnya sekarang berarti menebak bentuk yang belum diputuskan.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE sekolah
                ADD COLUMN berlangganan_sampai date,
                ADD COLUMN catatan_langganan   text;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE sekolah
                DROP COLUMN IF EXISTS catatan_langganan,
                DROP COLUMN IF EXISTS berlangganan_sampai;
        SQL);
    }
};
