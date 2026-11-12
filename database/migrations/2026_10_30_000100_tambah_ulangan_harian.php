<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Ulangan harian dipegang guru sendiri, keputusan pemilik produk 30 Oktober
// 2026. Jenisnya cukup UH di paket_ujian.jenis_ujian yang tanpa CHECK. Yang
// baru hanya penanda kolom buku nilai yang terisi dari satu ulangan, supaya
// nilainya masuk sendiri dan guru tetap bisa mengetik angka pengganti.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE kolom_nilai
                ADD COLUMN paket_id bigint REFERENCES paket_ujian (id) ON DELETE CASCADE,
                ADD CONSTRAINT kolom_nilai_paket UNIQUE (buku_nilai_id, paket_id);
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE kolom_nilai
                DROP CONSTRAINT IF EXISTS kolom_nilai_paket,
                DROP COLUMN IF EXISTS paket_id;
            SQL);
    }
};
