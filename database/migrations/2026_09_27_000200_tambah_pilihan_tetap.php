<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Pilihan jawaban selalu diacak, tetapi pilihan seperti "Semua jawaban benar"
// harus tetap di tempatnya supaya masuk akal. Guru menandainya satu per satu,
// keputusan pemilik produk 27 September 2026. Pilihan lain tetap diacak.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE pilihan_soal ADD COLUMN tetap boolean NOT NULL DEFAULT false');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE pilihan_soal DROP COLUMN IF EXISTS tetap');
    }
};
