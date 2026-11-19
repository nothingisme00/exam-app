<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Gambar di pilihan jawaban, misalnya soal "pilih grafik yang benar".
// Keputusan pemilik produk 19 November 2026. Pilihan boleh teks saja, gambar
// saja, atau keduanya, jadi teks tetap NOT NULL dan berisi '' untuk pilihan
// bergambar saja. Bentuk namanya sama dengan soal.gambar, di folder soal/
// yang sama, jadi service worker dan penyapu gambar tidak perlu jalur baru.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE pilihan_soal ADD COLUMN gambar varchar(255)');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE pilihan_soal DROP COLUMN IF EXISTS gambar');
    }
};
