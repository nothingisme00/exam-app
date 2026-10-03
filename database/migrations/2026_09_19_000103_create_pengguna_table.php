<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Satu tabel untuk keempat peran. Kolom identitas berisi NISN untuk siswa,
// NIP atau nama pengguna untuk staf.

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE pengguna (
                id                  bigserial PRIMARY KEY,
                sekolah_id          bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
                peran               peran_pengguna NOT NULL,
                nama                varchar(150) NOT NULL,
                identitas           varchar(50) NOT NULL,
                kata_sandi          varchar(255) NOT NULL,
                kata_sandi_kartu    varchar(500),
                email               varchar(150),
                aktif               boolean NOT NULL DEFAULT true,
                terakhir_masuk_pada timestamptz,
                created_at          timestamptz NOT NULL DEFAULT now(),
                updated_at          timestamptz NOT NULL DEFAULT now(),
                UNIQUE (sekolah_id, identitas)
            );

            CREATE INDEX pengguna_peran ON pengguna (sekolah_id, peran) WHERE aktif;
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS pengguna');
    }
};
