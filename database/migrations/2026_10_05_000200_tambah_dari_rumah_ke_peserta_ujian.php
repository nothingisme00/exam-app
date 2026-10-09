<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Siswa yang sakit atau berhalangan mengerjakan dari rumah, keputusan pemilik
// produk 5 Oktober 2026. Diizinkan operator, tanpa token dan tanpa centang
// pengawas. Siswanya tetap di ruang semula, jadi cukup satu tanda di barisnya.
//
// jumlah_keluar adalah janji PRD bagian 12 yang belum dibuat: berapa kali
// halaman ujian ditinggalkan, dihitung perangkat. Berlaku untuk semua siswa,
// dan paling berguna untuk yang dari rumah karena tidak ada yang mengawasi.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('
            ALTER TABLE peserta_ujian
                ADD COLUMN dari_rumah boolean NOT NULL DEFAULT false,
                ADD COLUMN jumlah_keluar smallint NOT NULL DEFAULT 0;
        ');
    }

    public function down(): void
    {
        DB::unprepared('
            ALTER TABLE peserta_ujian
                DROP COLUMN IF EXISTS dari_rumah,
                DROP COLUMN IF EXISTS jumlah_keluar;
        ');
    }
};
