<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Soal yang sudah pernah diujikan tidak ditimpa saat diedit. Yang terjadi adalah
// baris baru yang menunjuk ke soal asalnya lewat induk_id dengan versi naik satu.

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE soal (
                id          bigserial PRIMARY KEY,
                sekolah_id  bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
                mapel_id    bigint NOT NULL REFERENCES mapel (id) ON DELETE RESTRICT,
                induk_id    bigint REFERENCES soal (id) ON DELETE SET NULL,
                versi       smallint NOT NULL DEFAULT 1,
                jenis       jenis_soal NOT NULL,
                teks        text NOT NULL,
                gambar      varchar(255),
                bab         varchar(100),
                level       level_kognitif,
                tingkat     smallint CHECK (tingkat BETWEEN 7 AND 13),
                bobot       smallint NOT NULL DEFAULT 1 CHECK (bobot BETWEEN 1 AND 100),
                status      status_soal NOT NULL DEFAULT 'aktif',
                pembuat_id  bigint REFERENCES pengguna (id) ON DELETE SET NULL,
                sidik_teks  char(64),
                created_at  timestamptz NOT NULL DEFAULT now(),
                updated_at  timestamptz NOT NULL DEFAULT now()
            );

            CREATE INDEX soal_rakit ON soal (mapel_id, bab, level) WHERE status = 'aktif';
            CREATE INDEX soal_sidik ON soal (sekolah_id, sidik_teks);
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS soal');
    }
};
