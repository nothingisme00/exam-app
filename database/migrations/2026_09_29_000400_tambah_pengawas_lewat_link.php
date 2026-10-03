<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Pengawas lewat link, keputusan pemilik produk 29 September 2026. Pengawas
// bisa guru atau orang luar seperti pengawas silang dari sekolah lain. Operator
// membuat satu link per ruang, pengawas membukanya lalu mengetik namanya, dan
// saat itu dibuatkan satu akun peran pengawas supaya namanya tercatat di
// setiap tindakan tanpa mengubah tabel jejak manapun.
//
// kunci_pengawas adalah rahasia di dalam link. perangkat_pengawas adalah
// sidik SHA-256 dari kuki HP pertama yang membukanya, supaya link yang bocor
// tidak bisa dipakai di HP lain.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TYPE peran_pengguna ADD VALUE IF NOT EXISTS 'pengawas';

            ALTER TABLE sesi_ujian
                ADD COLUMN kunci_pengawas char(32),
                ADD COLUMN perangkat_pengawas char(64);
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE sesi_ujian
                DROP COLUMN IF EXISTS kunci_pengawas,
                DROP COLUMN IF EXISTS perangkat_pengawas;

            DELETE FROM pengguna WHERE peran = 'pengawas';

            ALTER TYPE peran_pengguna RENAME TO peran_pengguna_baru;

            CREATE TYPE peran_pengguna AS ENUM ('superadmin', 'operator', 'guru', 'siswa');

            ALTER TABLE pengguna
                ALTER COLUMN peran TYPE peran_pengguna USING peran::text::peran_pengguna;

            DROP TYPE peran_pengguna_baru;
        SQL);
    }
};
