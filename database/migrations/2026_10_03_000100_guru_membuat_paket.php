<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Keputusan pemilik produk 3 Oktober 2026. Operator cukup mengisi siswa dan
// guru dari Excel, lalu guru sendiri yang membuat paket dan memilih kelas
// tujuannya. Siapa mengajar apa tidak diisi lagi, jadi tabel pengampu
// dihapus dan hak guru pindah ke pembuat paket.
//
// Username sekarang dibuat sistem, jadi NISN siswa dan NIP guru pindah ke
// nomor_induk. Akun lama tetap memakai identitasnya sebagai username, supaya
// kartu yang sudah tercetak tetap berlaku.
//
// Durasi boleh kosong karena guru membuat paket sebelum operator mengatur
// aturannya. Mengunci tetap menolak paket yang durasinya kosong.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE pengguna
                ADD COLUMN nomor_induk    varchar(50),
                ADD COLUMN remember_token varchar(100);

            -- Identitas guru lama bisa NIP atau nama pengguna seperti budi.
            -- Hanya yang berupa angka yang dianggap NIP.
            UPDATE pengguna SET nomor_induk = identitas
            WHERE peran = 'siswa' OR (peran = 'guru' AND identitas ~ '^[0-9]+$');

            CREATE UNIQUE INDEX pengguna_nomor_induk
                ON pengguna (sekolah_id, nomor_induk) WHERE nomor_induk IS NOT NULL;

            CREATE TABLE paket_kelas (
                paket_id bigint NOT NULL REFERENCES paket_ujian (id) ON DELETE CASCADE,
                kelas_id bigint NOT NULL REFERENCES kelas (id) ON DELETE CASCADE,
                PRIMARY KEY (paket_id, kelas_id)
            );

            CREATE INDEX paket_kelas_kelas ON paket_kelas (kelas_id);

            -- Paket lama diberi kelas tujuan dari pengampu sebelum tabelnya
            -- dihapus, supaya peringatan kelas di penempatan peserta tetap jalan.
            INSERT INTO paket_kelas (paket_id, kelas_id)
            SELECT DISTINCT p.id, pg.kelas_id
            FROM paket_ujian p
            JOIN pengampu pg ON pg.guru_id = p.dibuat_oleh AND pg.mapel_id = p.mapel_id
            JOIN kelas k ON k.id = pg.kelas_id AND k.tahun_ajaran_id = p.tahun_ajaran_id
            WHERE p.tingkat IS NULL OR k.tingkat = p.tingkat;

            DROP TABLE pengampu;

            ALTER TABLE paket_ujian ALTER COLUMN durasi_menit DROP NOT NULL;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            UPDATE paket_ujian SET durasi_menit = 90 WHERE durasi_menit IS NULL;
            ALTER TABLE paket_ujian ALTER COLUMN durasi_menit SET NOT NULL;

            CREATE TABLE pengampu (
                id       bigserial PRIMARY KEY,
                guru_id  bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
                mapel_id bigint NOT NULL REFERENCES mapel (id) ON DELETE CASCADE,
                kelas_id bigint NOT NULL REFERENCES kelas (id) ON DELETE CASCADE,
                UNIQUE (guru_id, mapel_id, kelas_id)
            );
            CREATE INDEX pengampu_guru ON pengampu (guru_id);

            INSERT INTO pengampu (guru_id, mapel_id, kelas_id)
            SELECT DISTINCT p.dibuat_oleh, p.mapel_id, pk.kelas_id
            FROM paket_kelas pk JOIN paket_ujian p ON p.id = pk.paket_id
            WHERE p.dibuat_oleh IS NOT NULL;

            DROP TABLE paket_kelas;

            DROP INDEX pengguna_nomor_induk;
            ALTER TABLE pengguna DROP COLUMN nomor_induk, DROP COLUMN remember_token;
        SQL);
    }
};
