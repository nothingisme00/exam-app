<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Bobot disalin ke sini saat soal dimasukkan ke paket. Mengubah bobot di bank
// soal setelahnya tidak boleh mengubah nilai ujian yang sudah berjalan.

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE paket_soal (
                paket_id bigint NOT NULL REFERENCES paket_ujian (id) ON DELETE CASCADE,
                soal_id  bigint NOT NULL REFERENCES soal (id) ON DELETE RESTRICT,
                urutan   smallint NOT NULL,
                bobot    smallint NOT NULL CHECK (bobot BETWEEN 1 AND 100),
                PRIMARY KEY (paket_id, soal_id)
            );
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS paket_soal');
    }
};
