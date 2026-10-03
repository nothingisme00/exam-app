<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Soal yang ditahan guru tetap di nomornya walaupun acak soal menyala, dan
// jadi pembatas bagi soal lain. Keputusan pemilik produk 30 September 2026.
// Letaknya di paket_soal karena nomor milik soal di dalam paket, bukan milik
// soalnya sendiri.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE paket_soal ADD COLUMN tetap boolean NOT NULL DEFAULT false');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE paket_soal DROP COLUMN IF EXISTS tetap');
    }
};
