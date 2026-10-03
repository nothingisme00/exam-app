<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Pengawas dan operator bisa mengumpulkan ujian atas nama siswa, keputusan
// pemilik produk 29 September 2026. Kalau siswa kemudian protes ujiannya
// selesai sendiri, kolom ini yang membedakan dikumpulkan orang dari
// dikumpulkan perangkatnya atau karena waktunya habis.
//
// Sengaja bukan log_audit. PRD bagian 12 mengunci log itu pada empat kejadian.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE peserta_ujian
                ADD COLUMN dikumpulkan_oleh_id bigint REFERENCES pengguna (id) ON DELETE SET NULL;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE peserta_ujian DROP COLUMN IF EXISTS dikumpulkan_oleh_id;');
    }
};
