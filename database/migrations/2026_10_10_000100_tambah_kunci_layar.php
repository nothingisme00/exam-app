<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Kunci layar ujian, keputusan pemilik produk 10 Oktober 2026. Siswa yang
// meninggalkan halaman ujian terkunci sampai pengawas membukanya.
//
// Keempat angka di peserta_ujian dihitung perangkat dan hanya pernah naik.
// tutup_ke berapa kali perangkat terkunci, dibuka_ke sampai kunci keberapa
// yang sudah dibuka, buka_kode berapa kali dibuka dengan kode pengawas saat
// jaringan putus. Terkunci berarti tutup_ke lebih besar dari dibuka_ke.
//
// sekolah.kunci_layar sakelar operator. Bawaannya menyala.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('
            ALTER TABLE peserta_ujian
                ADD COLUMN detik_keluar integer NOT NULL DEFAULT 0,
                ADD COLUMN tutup_ke smallint NOT NULL DEFAULT 0,
                ADD COLUMN dibuka_ke smallint NOT NULL DEFAULT 0,
                ADD COLUMN buka_kode smallint NOT NULL DEFAULT 0;

            ALTER TABLE sekolah
                ADD COLUMN kunci_layar boolean NOT NULL DEFAULT true;
        ');
    }

    public function down(): void
    {
        DB::unprepared('
            ALTER TABLE peserta_ujian
                DROP COLUMN IF EXISTS detik_keluar,
                DROP COLUMN IF EXISTS tutup_ke,
                DROP COLUMN IF EXISTS dibuka_ke,
                DROP COLUMN IF EXISTS buka_kode;

            ALTER TABLE sekolah
                DROP COLUMN IF EXISTS kunci_layar;
        ');
    }
};
