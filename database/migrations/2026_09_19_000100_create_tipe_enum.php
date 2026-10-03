<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Tujuh tipe ENUM PostgreSQL yang dipakai tabel tabel setelah ini.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TYPE peran_pengguna  AS ENUM ('admin', 'panitia', 'guru', 'siswa');
            CREATE TYPE jenis_soal      AS ENUM ('pg', 'pgk', 'esai');
            CREATE TYPE level_kognitif  AS ENUM ('pengetahuan', 'aplikasi', 'penalaran');
            CREATE TYPE status_soal     AS ENUM ('aktif', 'arsip');
            CREATE TYPE status_paket    AS ENUM ('draf', 'diajukan', 'terkunci', 'selesai');
            CREATE TYPE status_sesi     AS ENUM ('terjadwal', 'berjalan', 'ditutup');
            CREATE TYPE status_peserta  AS ENUM ('belum_masuk', 'mengerjakan', 'dikumpulkan');
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TYPE IF EXISTS status_peserta;
            DROP TYPE IF EXISTS status_sesi;
            DROP TYPE IF EXISTS status_paket;
            DROP TYPE IF EXISTS status_soal;
            DROP TYPE IF EXISTS level_kognitif;
            DROP TYPE IF EXISTS jenis_soal;
            DROP TYPE IF EXISTS peran_pengguna;
        SQL);
    }
};
