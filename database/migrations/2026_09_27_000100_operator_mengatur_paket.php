<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Keputusan pemilik produk 27 September 2026. Operator yang membuat paket dan
// menentukan berapa soal ditulis guru serta berapa yang dikerjakan siswa.
// Kelebihannya jadi soal pengacak, jadi tiap siswa mendapat kumpulan soal
// yang berbeda tetapi sama banyaknya.
//
// Bobot soal non-esai dihitung otomatis saat paket dikunci, yaitu sisa dari
// 100 sesudah skor esai dibagi rata. Hasilnya tidak selalu bulat, misalnya
// 80 / 25 = 3,2, jadi kolom bobot pindah ke numeric.
//
// Soal yang diterima tiap siswa disimpan, bukan dihitung ulang dari seed.
// Penilaian, koreksi esai, dan analisis butir harus tahu persis soal mana
// yang dia terima. Peserta lama bernilai NULL, artinya semua soal paket.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE paket_ujian
                ADD COLUMN jumlah_soal_ditulis   smallint CHECK (jumlah_soal_ditulis > 0),
                ADD COLUMN jumlah_soal_dikerjakan smallint CHECK (jumlah_soal_dikerjakan > 0);

            ALTER TABLE paket_soal DROP CONSTRAINT paket_soal_bobot_check;
            ALTER TABLE paket_soal ALTER COLUMN bobot TYPE numeric(6,2);
            ALTER TABLE paket_soal ADD CONSTRAINT paket_soal_bobot_check CHECK (bobot > 0 AND bobot <= 100);

            ALTER TABLE peserta_ujian ADD COLUMN soal_terpilih jsonb;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE peserta_ujian DROP COLUMN IF EXISTS soal_terpilih;

            ALTER TABLE paket_soal DROP CONSTRAINT paket_soal_bobot_check;
            ALTER TABLE paket_soal ALTER COLUMN bobot TYPE smallint USING GREATEST(1, ROUND(bobot));
            ALTER TABLE paket_soal ADD CONSTRAINT paket_soal_bobot_check CHECK (bobot BETWEEN 1 AND 100);

            ALTER TABLE paket_ujian
                DROP COLUMN IF EXISTS jumlah_soal_ditulis,
                DROP COLUMN IF EXISTS jumlah_soal_dikerjakan;
        SQL);
    }
};
