<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Link pengawas pendek enam huruf, keputusan pemilik produk 18 November 2026.
// char(32) mengisi kunci enam huruf dengan 26 spasi saat dibaca, dan link yang
// disusun darinya rusak. Kunci lama 32 huruf tetap utuh.
//
// Indeks unik bersyarat supaya dua ruang tidak pernah berbagi kunci, dan
// pencarian kunci saat link dibuka tidak membaca seluruh tabel.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE sesi_ujian ALTER COLUMN kunci_pengawas TYPE varchar(32);
            ALTER TABLE sekolah ALTER COLUMN kunci_pengawas TYPE varchar(32);
            CREATE UNIQUE INDEX sesi_kunci_pengawas ON sesi_ujian (kunci_pengawas)
                WHERE kunci_pengawas IS NOT NULL;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS sesi_kunci_pengawas;
            ALTER TABLE sesi_ujian ALTER COLUMN kunci_pengawas TYPE char(32);
            ALTER TABLE sekolah ALTER COLUMN kunci_pengawas TYPE char(32);
            SQL);
    }
};
