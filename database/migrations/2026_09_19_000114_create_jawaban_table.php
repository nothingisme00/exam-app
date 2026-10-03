<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Satu baris per soal, bukan satu gumpalan data per siswa. Kolom versi_lokal
// adalah penjaga idempoten saat sinkronisasi.

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE jawaban (
                id              bigserial PRIMARY KEY,
                peserta_id      bigint NOT NULL REFERENCES peserta_ujian (id) ON DELETE CASCADE,
                soal_id         bigint NOT NULL REFERENCES soal (id) ON DELETE RESTRICT,
                pilihan_ids     bigint[],
                teks            text,
                ragu            boolean NOT NULL DEFAULT false,
                skor            numeric(6, 2),
                versi_lokal     integer NOT NULL DEFAULT 0,
                diperbarui_pada timestamptz NOT NULL DEFAULT now(),
                UNIQUE (peserta_id, soal_id)
            );

            CREATE INDEX jawaban_per_soal ON jawaban (soal_id);
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS jawaban');
    }
};
