<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// HP pengawas yang minta dikabari lewat notifikasi saat siswa di ruangnya
// keluar halaman, supaya alarmnya tetap sampai walaupun pengawas sedang
// membuka aplikasi lain. Keputusan pemilik produk 13 November 2026.
//
// Per ruang, bukan per akun, supaya operator hanya dikabari ruang yang papan
// pantaunya pernah ia buka. Ikut terhapus bersama ruang dan akunnya.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE notifikasi_pengawas (
                id            bigserial PRIMARY KEY,
                pengguna_id   bigint NOT NULL REFERENCES pengguna(id) ON DELETE CASCADE,
                sesi_id       bigint NOT NULL REFERENCES sesi_ujian(id) ON DELETE CASCADE,
                endpoint      text NOT NULL,
                kunci_p256dh  text NOT NULL,
                kunci_auth    text NOT NULL,
                created_at    timestamptz,
                updated_at    timestamptz,
                UNIQUE (sesi_id, endpoint)
            )
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS notifikasi_pengawas');
    }
};
