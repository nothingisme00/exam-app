<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Susulan serentak, keputusan pemilik produk 7 Desember 2026: siswa yang
// bolong beberapa ujian mengerjakannya satu per satu di jadwal susulan yang
// sama, dengan satu token, lalu langsung lanjut tanpa menunggu. Jadi satu
// siswa boleh punya beberapa baris di satu jadwal, satu per paket. Urutannya
// urutan id, lihat App\Support\UjianBeruntun. Turunnya gagal kalau sudah ada
// baris ganda, dan itu benar.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('
            ALTER TABLE peserta_ujian DROP CONSTRAINT peserta_ujian_sesi_id_siswa_id_key;
            ALTER TABLE peserta_ujian ADD CONSTRAINT peserta_ujian_sesi_siswa_paket UNIQUE (sesi_id, siswa_id, paket_id);
        ');
    }

    public function down(): void
    {
        DB::unprepared('
            ALTER TABLE peserta_ujian DROP CONSTRAINT peserta_ujian_sesi_siswa_paket;
            ALTER TABLE peserta_ujian ADD CONSTRAINT peserta_ujian_sesi_id_siswa_id_key UNIQUE (sesi_id, siswa_id);
        ');
    }
};
