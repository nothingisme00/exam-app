<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Sesi adalah satu ruang pada satu waktu, bukan satu kelas. Satu ruang boleh
// berisi siswa dari beberapa kelas, dan setiap peserta membawa paketnya sendiri.

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE sesi_ujian (
                id                bigserial PRIMARY KEY,
                tahun_ajaran_id   bigint NOT NULL REFERENCES tahun_ajaran (id) ON DELETE RESTRICT,
                nama              varchar(100) NOT NULL,
                ruangan           varchar(50) NOT NULL,
                pengawas_id       bigint REFERENCES pengguna (id) ON DELETE SET NULL,
                jadwal_mulai      timestamptz NOT NULL,
                jadwal_selesai    timestamptz NOT NULL,
                token             char(6),
                token_dibuka_pada timestamptz,
                status            status_sesi NOT NULL DEFAULT 'terjadwal',
                created_at        timestamptz NOT NULL DEFAULT now(),
                updated_at        timestamptz NOT NULL DEFAULT now(),
                UNIQUE (tahun_ajaran_id, ruangan, jadwal_mulai),
                CHECK (jadwal_selesai > jadwal_mulai)
            );

            CREATE INDEX sesi_jadwal ON sesi_ujian (jadwal_mulai);
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS sesi_ujian');
    }
};
