<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Tanggal guru pertama kali mengirim paket ke operator, untuk tanda Terlambat
// di layar operator. Keputusan pemilik produk 20 November 2026: guru tetap
// boleh mengirim sesudah tenggat, hanya ditandai. Hanya kiriman pertama yang
// dicatat, supaya paket yang dikembalikan lalu dikirim ulang tidak berubah
// jadi terlambat. Paket lama tetap kosong dan tidak pernah terbaca terlambat.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE paket_ujian ADD COLUMN diajukan_pada timestamptz');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE paket_ujian DROP COLUMN IF EXISTS diajukan_pada');
    }
};
