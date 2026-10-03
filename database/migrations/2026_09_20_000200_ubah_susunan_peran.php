<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Keputusan pemilik produk 20 September 2026. Susunan peran berubah dari
// empat peran satu sekolah menjadi empat peran lintas sekolah.
//
// admin dan panitia dilebur menjadi operator. Di SMK sekecil ini keduanya
// hampir selalu orang yang sama, dan memaksa satu orang berpindah dua akun
// di pagi hari ujian justru menambah kesalahan.
//
// superadmin adalah pemilik sistem, bukan warga sekolah manapun, jadi
// sekolah_id miliknya kosong. Karena kolom itu boleh kosong sekarang,
// keunikan identitas superadmin butuh indeks tersendiri. PostgreSQL
// menganggap dua NULL berbeda, sehingga UNIQUE (sekolah_id, identitas)
// tidak lagi menjaganya.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TYPE peran_pengguna RENAME TO peran_pengguna_lama;

            CREATE TYPE peran_pengguna AS ENUM ('superadmin', 'operator', 'guru', 'siswa');

            ALTER TABLE pengguna
                ALTER COLUMN peran TYPE peran_pengguna
                USING (
                    CASE WHEN peran::text IN ('admin', 'panitia')
                        THEN 'operator'
                        ELSE peran::text
                    END
                )::peran_pengguna;

            DROP TYPE peran_pengguna_lama;

            ALTER TABLE pengguna ALTER COLUMN sekolah_id DROP NOT NULL;

            CREATE UNIQUE INDEX superadmin_identitas
                ON pengguna (identitas) WHERE sekolah_id IS NULL;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS superadmin_identitas;

            DELETE FROM pengguna WHERE sekolah_id IS NULL;

            ALTER TABLE pengguna ALTER COLUMN sekolah_id SET NOT NULL;

            ALTER TYPE peran_pengguna RENAME TO peran_pengguna_baru;

            CREATE TYPE peran_pengguna AS ENUM ('admin', 'panitia', 'guru', 'siswa');

            ALTER TABLE pengguna
                ALTER COLUMN peran TYPE peran_pengguna
                USING (
                    CASE WHEN peran::text = 'operator'
                        THEN 'admin'
                        ELSE peran::text
                    END
                )::peran_pengguna;

            DROP TYPE peran_pengguna_baru;
        SQL);
    }
};
