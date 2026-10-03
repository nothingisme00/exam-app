<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Indeks parsial di bawah menjamin hanya ada satu tahun ajaran aktif per sekolah.

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE tahun_ajaran (
                id          bigserial PRIMARY KEY,
                sekolah_id  bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
                nama        varchar(20) NOT NULL,
                semester    smallint NOT NULL CHECK (semester IN (1, 2)),
                aktif       boolean NOT NULL DEFAULT false,
                created_at  timestamptz NOT NULL DEFAULT now(),
                updated_at  timestamptz NOT NULL DEFAULT now(),
                UNIQUE (sekolah_id, nama, semester)
            );

            CREATE UNIQUE INDEX satu_tahun_ajaran_aktif
                ON tahun_ajaran (sekolah_id) WHERE aktif;
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS tahun_ajaran');
    }
};
