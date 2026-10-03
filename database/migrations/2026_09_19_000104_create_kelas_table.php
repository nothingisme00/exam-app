<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE kelas (
                id              bigserial PRIMARY KEY,
                sekolah_id      bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
                tahun_ajaran_id bigint NOT NULL REFERENCES tahun_ajaran (id) ON DELETE CASCADE,
                nama            varchar(50) NOT NULL,
                tingkat         smallint NOT NULL CHECK (tingkat BETWEEN 7 AND 13),
                jurusan         varchar(50),
                wali_kelas_id   bigint REFERENCES pengguna (id) ON DELETE SET NULL,
                created_at      timestamptz NOT NULL DEFAULT now(),
                updated_at      timestamptz NOT NULL DEFAULT now(),
                UNIQUE (tahun_ajaran_id, nama)
            );
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS kelas');
    }
};
