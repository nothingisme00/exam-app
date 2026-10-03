<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Daftar hadir dari pengawas, keputusan pemilik produk 29 September 2026.
// Token ditulis di papan tulis dan bisa dipotret lalu dikirim ke teman di
// rumah, jadi token saja bukan bukti hadir. Siswa yang belum ditandai hadir
// ditolak walaupun tahu tokennya.
//
// Baris lama yang sudah mulai atau sesinya sudah punya token dianggap hadir,
// supaya sesi yang sedang berjalan saat pemasangan tidak ikut terkunci.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE peserta_ujian ADD COLUMN hadir boolean NOT NULL DEFAULT false;

            UPDATE peserta_ujian SET hadir = true
            WHERE status <> 'belum_masuk'
               OR sesi_id IN (SELECT id FROM sesi_ujian WHERE token IS NOT NULL);
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE peserta_ujian DROP COLUMN IF EXISTS hadir;');
    }
};
