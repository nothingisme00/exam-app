<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE mapel (
                id          bigserial PRIMARY KEY,
                sekolah_id  bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
                kode        varchar(20) NOT NULL,
                nama        varchar(100) NOT NULL,
                created_at  timestamptz NOT NULL DEFAULT now(),
                updated_at  timestamptz NOT NULL DEFAULT now(),
                UNIQUE (sekolah_id, kode)
            );
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS mapel');
    }
};
