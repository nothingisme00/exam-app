<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Sekolah latihan untuk gladi bersih guru, pengawas, dan siswa, dibuat operator
// dari halaman Pengaturan. Keputusan pemilik produk 18 November 2026.
//
// Kolom ini yang membedakannya dari sekolah sungguhan. Tanpa penanda, sekolah
// latihan ikut terhitung sekolah aktif, dan layar masuk sekolah tunggal tiba
// tiba menanyakan sekolah. Satu sekolah paling banyak satu latihan.
//
// CASCADE hanya cadangan. HapusSekolah menghapus latihannya lebih dulu, karena
// rantai CASCADE ditolak RESTRICT begitu latihannya pernah dipakai ujian.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE sekolah
                ADD COLUMN latihan_untuk_id bigint UNIQUE REFERENCES sekolah(id) ON DELETE CASCADE
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE sekolah DROP COLUMN IF EXISTS latihan_untuk_id');
    }
};
