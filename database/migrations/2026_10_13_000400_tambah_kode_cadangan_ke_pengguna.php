<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Kode cadangan sekali pakai untuk superadmin yang HP-nya hilang, keputusan
// pemilik produk 13 Oktober 2026. Yang disimpan hanya sidik HMAC tiap kode,
// berupa larik jsonb, supaya satu kode bisa dicoret dalam satu pernyataan.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE pengguna ADD COLUMN dua_langkah_cadangan jsonb;');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE pengguna DROP COLUMN IF EXISTS dua_langkah_cadangan;');
    }
};
