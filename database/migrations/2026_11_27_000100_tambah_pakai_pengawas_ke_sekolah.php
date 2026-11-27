<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Mode pengawas satu sakelar per sekolah, diatur operator, keputusan pemilik
// produk 27 November 2026. Mati berarti ruang UTS dan UAS terbuka sendiri 10
// menit sebelum mulai tanpa daftar hadir, dan link pengawas tidak berlaku.
// Kolom sendiri, bukan kunci di tampilan, karena ini aturan jalannya ujian
// yang dibaca penjadwal lewat query. Bawaannya menyala, jadi sekolah yang
// sudah ada tidak berubah.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE sekolah ADD COLUMN pakai_pengawas boolean NOT NULL DEFAULT true');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE sekolah DROP COLUMN IF EXISTS pakai_pengawas');
    }
};
