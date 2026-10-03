<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Tabel paling sering disentuh selama ujian berlangsung. Kolom waktu_selesai
// adalah titik waktu mutlak milik server, bukan hasil hitungan ulang.

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE peserta_ujian (
                id                  bigserial PRIMARY KEY,
                sesi_id             bigint NOT NULL REFERENCES sesi_ujian (id) ON DELETE CASCADE,
                siswa_id            bigint NOT NULL REFERENCES pengguna (id) ON DELETE RESTRICT,
                paket_id            bigint NOT NULL REFERENCES paket_ujian (id) ON DELETE RESTRICT,
                status              status_peserta NOT NULL DEFAULT 'belum_masuk',
                seed_acak           integer,
                token_sesi          char(32),
                mulai_pada          timestamptz,
                waktu_selesai       timestamptz,
                dikumpulkan_pada    timestamptz,
                terakhir_sinkron    timestamptz,
                skor                numeric(7, 2),
                nilai               numeric(5, 2),
                dirilis             boolean NOT NULL DEFAULT false,
                jumlah_buka_kembali smallint NOT NULL DEFAULT 0,
                created_at          timestamptz NOT NULL DEFAULT now(),
                updated_at          timestamptz NOT NULL DEFAULT now(),
                UNIQUE (sesi_id, siswa_id)
            );

            CREATE INDEX peserta_pantau ON peserta_ujian (sesi_id, status);
            CREATE INDEX peserta_paket ON peserta_ujian (paket_id);
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS peserta_ujian');
    }
};
