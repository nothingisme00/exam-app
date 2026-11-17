<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Link pengawas bersama, keputusan pemilik produk 17 November 2026. Satu link
// untuk semua pengawas sekolah itu, yang membukanya mengetik nama lalu memilih
// ruangnya sendiri. Rahasianya milik sekolah, bukan milik satu ruang, dan
// operator menggantinya kalau bocor. Link per ruang di sesi_ujian tetap ada.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE sekolah ADD COLUMN kunci_pengawas char(32) UNIQUE');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE sekolah DROP COLUMN IF EXISTS kunci_pengawas');
    }
};
