<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE paket_ujian (
                id              bigserial PRIMARY KEY,
                sekolah_id      bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
                tahun_ajaran_id bigint NOT NULL REFERENCES tahun_ajaran (id) ON DELETE RESTRICT,
                mapel_id        bigint NOT NULL REFERENCES mapel (id) ON DELETE RESTRICT,
                nama            varchar(150) NOT NULL,
                jenis_ujian     varchar(20) NOT NULL,
                durasi_menit    smallint NOT NULL CHECK (durasi_menit BETWEEN 5 AND 480),
                acak_soal       boolean NOT NULL DEFAULT true,
                acak_pilihan    boolean NOT NULL DEFAULT true,
                tampilkan_nilai boolean NOT NULL DEFAULT false,
                status          status_paket NOT NULL DEFAULT 'draf',
                dibuat_oleh     bigint REFERENCES pengguna (id) ON DELETE SET NULL,
                disetujui_oleh  bigint REFERENCES pengguna (id) ON DELETE SET NULL,
                dikunci_pada    timestamptz,
                created_at      timestamptz NOT NULL DEFAULT now(),
                updated_at      timestamptz NOT NULL DEFAULT now()
            );

            CREATE INDEX paket_daftar ON paket_ujian (tahun_ajaran_id, status);
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS paket_ujian');
    }
};
