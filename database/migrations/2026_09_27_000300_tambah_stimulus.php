<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Soal cerita berkelompok, keputusan pemilik produk 27 September 2026. Satu
// teks induk, misalnya bacaan atau tabel data, dipakai beberapa soal.
//
// Teks induk milik satu paket, sama seperti soalnya sejak bank soal dihapus.
// Soal dalam satu cerita selalu ikut utuh dan tidak diundi, supaya jumlah
// soal tiap siswa tetap sama, dan selalu tampil berurutan.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE stimulus (
                id         bigserial PRIMARY KEY,
                paket_id   bigint NOT NULL REFERENCES paket_ujian (id) ON DELETE CASCADE,
                teks       text NOT NULL,
                gambar     varchar(255),
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now()
            );

            CREATE INDEX stimulus_paket ON stimulus (paket_id);

            ALTER TABLE soal ADD COLUMN stimulus_id bigint REFERENCES stimulus (id) ON DELETE SET NULL;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE soal DROP COLUMN IF EXISTS stimulus_id;
            DROP TABLE IF EXISTS stimulus;
        SQL);
    }
};
