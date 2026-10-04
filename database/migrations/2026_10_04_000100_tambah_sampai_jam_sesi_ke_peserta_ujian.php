<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Siswa yang datang terlambat, keputusan pemilik produk 4 Oktober 2026.
// Saat menandai hadir, pengawas memilih memberi waktu sampai jam selesai
// sesi atau waktu penuh. Pilihan itu disimpan di sini sampai siswanya mulai,
// karena waktu_selesai baru ditetapkan saat itu.
//
// Bawaannya false, jadi siswa yang hadir sejak awal dan baris lama tetap
// mendapat waktu penuh seperti sebelumnya.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE peserta_ujian ADD COLUMN sampai_jam_sesi boolean NOT NULL DEFAULT false;');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE peserta_ujian DROP COLUMN IF EXISTS sampai_jam_sesi;');
    }
};
