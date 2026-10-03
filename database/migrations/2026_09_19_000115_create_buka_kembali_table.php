<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Kolom jawaban_beku menyimpan salinan jawaban pada detik sebelum ujian dibuka
// kembali. Salinan itu yang membuat sengketa bisa diselesaikan.

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE buka_kembali (
                id                 bigserial PRIMARY KEY,
                peserta_id         bigint NOT NULL REFERENCES peserta_ujian (id) ON DELETE CASCADE,
                oleh_id            bigint REFERENCES pengguna (id) ON DELETE SET NULL,
                alasan             varchar(30) NOT NULL,
                catatan            text,
                tambahan_menit     smallint NOT NULL CHECK (tambahan_menit BETWEEN 1 AND 120),
                jawaban_beku       jsonb NOT NULL,
                waktu_selesai_lama timestamptz,
                created_at         timestamptz NOT NULL DEFAULT now()
            );

            CREATE INDEX buka_kembali_peserta ON buka_kembali (peserta_id);
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS buka_kembali');
    }
};
