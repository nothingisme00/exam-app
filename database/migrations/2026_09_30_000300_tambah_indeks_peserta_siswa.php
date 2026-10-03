<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Setiap kiriman jawaban mencari kepesertaan lewat siswa_id di
// PesertaUjianAktif, dan UNIQUE (sesi_id, siswa_id) tidak bisa dipakai untuk
// itu karena diawali sesi_id. Tanpa indeks ini tabelnya dibaca utuh sekitar
// 125 kali per detik saat lima sekolah ujian bersamaan, dan tabelnya tumbuh
// terus di setiap ujian.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE INDEX IF NOT EXISTS peserta_siswa ON peserta_ujian (siswa_id)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS peserta_siswa');
    }
};
