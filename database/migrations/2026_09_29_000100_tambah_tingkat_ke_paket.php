<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Jenjang paket, keputusan pemilik produk 29 September 2026. Satu guru
// biasanya mengajar mapel yang sama di beberapa jenjang, dan tanpa kolom ini
// dua paket "UAS Matematika" untuk kelas X dan XI hanya dibedakan namanya.
// Bank soal juga memilah soal lama lewat jenjang paket asalnya.
//
// Paket lama diisi sendiri kalau guru dan mapelnya hanya diampu di satu
// tingkat pada tahun ajaran paket itu. Sisanya dibiarkan kosong, karena
// menebak jenjang yang salah lebih buruk daripada tidak mengisinya.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE paket_ujian
                ADD COLUMN tingkat smallint CHECK (tingkat BETWEEN 7 AND 13);

            UPDATE paket_ujian p SET tingkat = satu.tingkat
            FROM (
                SELECT p2.id, MIN(k.tingkat) AS tingkat
                FROM paket_ujian p2
                JOIN pengampu pg ON pg.guru_id = p2.dibuat_oleh AND pg.mapel_id = p2.mapel_id
                JOIN kelas k ON k.id = pg.kelas_id AND k.tahun_ajaran_id = p2.tahun_ajaran_id
                GROUP BY p2.id
                HAVING COUNT(DISTINCT k.tingkat) = 1
            ) satu
            WHERE p.id = satu.id;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE paket_ujian DROP COLUMN IF EXISTS tingkat;');
    }
};
