<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Pesan operator ke pengawas, keputusan pemilik produk 3 Desember 2026. Satu
// baris per ruang tujuan, jadi tanda dibaca per ruang. Kiriman ke semua ruang
// berbagi satu kelompok supaya beranda operator menulisnya sebagai satu pesan.
// Ikut terhapus bersama ruangnya.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE pesan_pengawas (
                id              bigserial PRIMARY KEY,
                sesi_id         bigint NOT NULL REFERENCES sesi_ujian(id) ON DELETE CASCADE,
                pengirim_id     bigint REFERENCES pengguna(id) ON DELETE SET NULL,
                kelompok        uuid NOT NULL,
                isi             varchar(200) NOT NULL,
                dibaca_pada     timestamptz,
                dibaca_oleh_id  bigint REFERENCES pengguna(id) ON DELETE SET NULL,
                created_at      timestamptz
            );

            CREATE INDEX pesan_pengawas_sesi ON pesan_pengawas (sesi_id);
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS pesan_pengawas');
    }
};
