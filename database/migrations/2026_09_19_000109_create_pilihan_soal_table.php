<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Satu baris per pilihan jawaban, bukan kolom A sampai E. Kolom benar tidak
// pernah ikut dalam query yang melayani perangkat siswa.

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE pilihan_soal (
                id      bigserial PRIMARY KEY,
                soal_id bigint NOT NULL REFERENCES soal (id) ON DELETE CASCADE,
                urutan  smallint NOT NULL,
                teks    text NOT NULL,
                benar   boolean NOT NULL DEFAULT false,
                UNIQUE (soal_id, urutan)
            );

            CREATE INDEX pilihan_soal_induk ON pilihan_soal (soal_id);
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS pilihan_soal');
    }
};
