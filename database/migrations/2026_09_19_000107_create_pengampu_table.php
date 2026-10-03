<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Penentu hak akses guru. Semua pemeriksaan izin di aplikasi bermuara ke sini.

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE pengampu (
                id       bigserial PRIMARY KEY,
                guru_id  bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
                mapel_id bigint NOT NULL REFERENCES mapel (id) ON DELETE CASCADE,
                kelas_id bigint NOT NULL REFERENCES kelas (id) ON DELETE CASCADE,
                UNIQUE (guru_id, mapel_id, kelas_id)
            );

            CREATE INDEX pengampu_guru ON pengampu (guru_id);
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS pengampu');
    }
};
