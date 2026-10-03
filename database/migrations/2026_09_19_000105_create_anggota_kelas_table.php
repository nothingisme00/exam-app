<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Keanggotaan kelas terikat tahun ajaran lewat kelas, jadi kenaikan kelas
// tidak butuh tabel riwayat tersendiri.

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE anggota_kelas (
                kelas_id    bigint NOT NULL REFERENCES kelas (id) ON DELETE CASCADE,
                siswa_id    bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
                nomor_absen smallint,
                PRIMARY KEY (kelas_id, siswa_id)
            );

            CREATE INDEX anggota_kelas_siswa ON anggota_kelas (siswa_id);
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS anggota_kelas');
    }
};
