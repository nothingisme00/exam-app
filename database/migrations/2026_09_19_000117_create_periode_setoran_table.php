<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Satu tenggat untuk seluruh guru per jenis ujian. Daftar yang ditagih dihitung
// dari tabel pengampu, jadi panitia tidak perlu memasukkan target satu per satu.

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE periode_setoran (
                id              bigserial PRIMARY KEY,
                tahun_ajaran_id bigint NOT NULL REFERENCES tahun_ajaran (id) ON DELETE CASCADE,
                jenis_ujian     varchar(20) NOT NULL,
                tenggat         date NOT NULL,
                jumlah_soal_min smallint NOT NULL DEFAULT 0,
                created_at      timestamptz NOT NULL DEFAULT now(),
                updated_at      timestamptz NOT NULL DEFAULT now(),
                UNIQUE (tahun_ajaran_id, jenis_ujian)
            );
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS periode_setoran');
    }
};
