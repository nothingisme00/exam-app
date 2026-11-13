<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Jurusan dan agama menempel di siswa, keputusan pemilik produk 13 November
// 2026, karena satu kelas seperti X TLM/DKV/SPA berisi tiga jurusan. Mapel
// jurusan dan mapel agama hanya untuk siswa yang cocok. kelas.jurusan tetap
// ada sebagai isi awal jurusan siswa baru, tetapi tidak lagi dipakai mencocokkan.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE pengguna ADD COLUMN jurusan varchar(50);
            ALTER TABLE pengguna ADD COLUMN agama varchar(20);
            ALTER TABLE mapel ADD COLUMN agama varchar(20);

            -- Siswa lama mewarisi jurusan kelas terakhirnya, supaya mapel jurusan
            -- di sekolah berkelas satu jurusan tetap menjaring siswa yang sama.
            UPDATE pengguna p SET jurusan = k.jurusan
            FROM (
                SELECT DISTINCT ON (ak.siswa_id) ak.siswa_id, kl.jurusan
                FROM anggota_kelas ak JOIN kelas kl ON kl.id = ak.kelas_id
                ORDER BY ak.siswa_id, kl.tahun_ajaran_id DESC, kl.id DESC
            ) k
            WHERE k.siswa_id = p.id AND k.jurusan IS NOT NULL;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE pengguna DROP COLUMN IF EXISTS jurusan;
            ALTER TABLE pengguna DROP COLUMN IF EXISTS agama;
            ALTER TABLE mapel DROP COLUMN IF EXISTS agama;
        SQL);
    }
};
