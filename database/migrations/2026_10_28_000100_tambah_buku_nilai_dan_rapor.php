<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Buku nilai guru dan rapor wali kelas, keputusan pemilik produk 28 Oktober
// 2026, PRD bagian 7.11. Alasan tiap tabel ada di skema_database.sql bagian 11.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE tahun_ajaran
                ADD COLUMN tanggal_rapor_tengah date,
                ADD COLUMN tanggal_rapor_akhir date;

            CREATE TABLE buku_nilai (
                id                  bigserial PRIMARY KEY,
                sekolah_id          bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
                kelas_id            bigint NOT NULL REFERENCES kelas (id) ON DELETE CASCADE,
                mapel_id            bigint NOT NULL REFERENCES mapel (id),
                guru_id             bigint REFERENCES pengguna (id) ON DELETE SET NULL,
                bobot_harian        smallint NOT NULL DEFAULT 40 CHECK (bobot_harian BETWEEN 0 AND 100),
                bobot_uts           smallint NOT NULL DEFAULT 30 CHECK (bobot_uts BETWEEN 0 AND 100),
                bobot_uas           smallint NOT NULL DEFAULT 30 CHECK (bobot_uas BETWEEN 0 AND 100),
                batas_atas          smallint NOT NULL DEFAULT 85,
                batas_bawah         smallint NOT NULL DEFAULT 70,
                kalimat_atas        text,
                kalimat_tengah      text,
                kalimat_bawah       text,
                dikirim_tengah_pada timestamptz,
                dikirim_akhir_pada  timestamptz,
                created_at          timestamptz NOT NULL DEFAULT now(),
                updated_at          timestamptz NOT NULL DEFAULT now(),
                UNIQUE (kelas_id, mapel_id),
                CHECK (bobot_harian + bobot_uts + bobot_uas = 100),
                CHECK (batas_bawah >= 0 AND batas_bawah < batas_atas AND batas_atas <= 100)
            );

            CREATE INDEX buku_nilai_guru ON buku_nilai (guru_id);

            CREATE TABLE kolom_nilai (
                id            bigserial PRIMARY KEY,
                buku_nilai_id bigint NOT NULL REFERENCES buku_nilai (id) ON DELETE CASCADE,
                nama          varchar(30) NOT NULL,
                urutan        smallint NOT NULL,
                created_at    timestamptz NOT NULL DEFAULT now(),
                updated_at    timestamptz NOT NULL DEFAULT now()
            );

            CREATE INDEX kolom_nilai_buku ON kolom_nilai (buku_nilai_id, urutan);

            CREATE TABLE nilai_harian (
                kolom_id  bigint NOT NULL REFERENCES kolom_nilai (id) ON DELETE CASCADE,
                siswa_id  bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
                nilai     smallint NOT NULL CHECK (nilai BETWEEN 0 AND 100),
                PRIMARY KEY (kolom_id, siswa_id)
            );

            CREATE TABLE nilai_buku (
                buku_nilai_id bigint NOT NULL REFERENCES buku_nilai (id) ON DELETE CASCADE,
                siswa_id      bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
                uts_ganti     smallint CHECK (uts_ganti BETWEEN 0 AND 100),
                uas_ganti     smallint CHECK (uas_ganti BETWEEN 0 AND 100),
                deskripsi     text,
                PRIMARY KEY (buku_nilai_id, siswa_id)
            );

            CREATE TABLE nilai_rapor (
                buku_nilai_id bigint NOT NULL REFERENCES buku_nilai (id) ON DELETE CASCADE,
                siswa_id      bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
                jenis         varchar(10) NOT NULL CHECK (jenis IN ('tengah', 'akhir')),
                nilai         smallint,
                deskripsi     text,
                PRIMARY KEY (buku_nilai_id, jenis, siswa_id)
            );

            CREATE TABLE rapor_siswa (
                kelas_id   bigint NOT NULL REFERENCES kelas (id) ON DELETE CASCADE,
                siswa_id   bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
                jenis      varchar(10) NOT NULL CHECK (jenis IN ('tengah', 'akhir')),
                sakit      smallint NOT NULL DEFAULT 0 CHECK (sakit BETWEEN 0 AND 200),
                izin       smallint NOT NULL DEFAULT 0 CHECK (izin BETWEEN 0 AND 200),
                alpa       smallint NOT NULL DEFAULT 0 CHECK (alpa BETWEEN 0 AND 200),
                catatan    text,
                kenaikan   varchar(12) CHECK (kenaikan IN ('naik', 'tidak_naik', 'lulus', 'tidak_lulus')),
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                PRIMARY KEY (kelas_id, jenis, siswa_id)
            );

            CREATE TABLE ekskul_siswa (
                id         bigserial PRIMARY KEY,
                kelas_id   bigint NOT NULL REFERENCES kelas (id) ON DELETE CASCADE,
                siswa_id   bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
                nama       varchar(50) NOT NULL,
                predikat   varchar(12) NOT NULL CHECK (predikat IN ('Sangat baik', 'Baik', 'Cukup')),
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now()
            );

            CREATE INDEX ekskul_siswa_kelas ON ekskul_siswa (kelas_id, siswa_id);
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TABLE IF EXISTS ekskul_siswa, rapor_siswa, nilai_rapor, nilai_buku,
                nilai_harian, kolom_nilai, buku_nilai;
            ALTER TABLE tahun_ajaran
                DROP COLUMN IF EXISTS tanggal_rapor_tengah,
                DROP COLUMN IF EXISTS tanggal_rapor_akhir;
            SQL);
    }
};
