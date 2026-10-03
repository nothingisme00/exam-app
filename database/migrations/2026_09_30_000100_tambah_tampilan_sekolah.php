<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Tampilan per sekolah, keputusan pemilik produk 30 September 2026. Aplikasi
// dijual ke sekolah lain, dan tiap sekolah ingin melihat logo, warna, dan
// pesannya sendiri.
//
// kode adalah alamat masuk sekolah itu, misalnya namadomain.id/gim. Kolom
// tersendiri karena dicari setiap layar masuk dibuka dan wajib unik.
//
// tampilan berbentuk jsonb, bukan tabel baru. Tempat baru cukup ditambah di
// TampilanSekolah::BAWAAN tanpa migrasi lagi, dan tidak ada query tambahan
// karena baris sekolah sudah dimuat di setiap permintaan staf.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE sekolah
                ADD COLUMN kode varchar(30) UNIQUE,
                ADD COLUMN tampilan jsonb NOT NULL DEFAULT '{}';
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE sekolah DROP COLUMN IF EXISTS kode, DROP COLUMN IF EXISTS tampilan;');
    }
};
