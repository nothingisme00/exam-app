<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Keputusan pemilik produk 5 Oktober 2026. Operator menetapkan ketentuan
// sekali per jenis ujian di awal tahun, lalu tiap paket yang dibuat guru lahir
// sudah membawa angkanya. Sebelum ini paket lahir kosong, jadi guru menulis
// soal tanpa tahu berapa yang diminta dan paketnya belum ikut ditagih di papan
// setoran yang hanya membaca paket bertarget.
//
// Tempatnya periode_setoran, karena tabel itu sudah satu baris per jenis ujian
// per tahun ajaran dan sudah menyimpan tenggat setoran. Jadi semua ketentuan
// satu jenis ujian duduk di satu baris, dan ketentuan tahun lalu tidak ikut
// terbawa ke tahun berikutnya.
//
// jumlah_soal_min cuma berganti nama. Kolom itu sudah ada tetapi berhenti
// diisi sejak 27 September 2026 ketika target pindah ke tiap paket. Namanya
// disamakan dengan kolom di paket_ujian supaya pewarisannya terbaca sekali
// lihat, dan nolnya jadi NULL karena kosong sekarang berarti belum ditetapkan,
// bukan nol soal.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE periode_setoran RENAME COLUMN jumlah_soal_min TO jumlah_soal_ditulis;

            ALTER TABLE periode_setoran
                ALTER COLUMN jumlah_soal_ditulis DROP NOT NULL,
                ALTER COLUMN jumlah_soal_ditulis DROP DEFAULT;

            UPDATE periode_setoran SET jumlah_soal_ditulis = NULL WHERE jumlah_soal_ditulis = 0;

            ALTER TABLE periode_setoran
                ADD CONSTRAINT periode_setoran_jumlah_soal_ditulis_check CHECK (jumlah_soal_ditulis > 0),
                ADD COLUMN jumlah_soal_dikerjakan smallint CHECK (jumlah_soal_dikerjakan > 0),
                ADD COLUMN durasi_menit smallint CHECK (durasi_menit BETWEEN 5 AND 480);
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE periode_setoran
                DROP COLUMN IF EXISTS durasi_menit,
                DROP COLUMN IF EXISTS jumlah_soal_dikerjakan,
                DROP CONSTRAINT IF EXISTS periode_setoran_jumlah_soal_ditulis_check;

            UPDATE periode_setoran SET jumlah_soal_ditulis = 0 WHERE jumlah_soal_ditulis IS NULL;

            ALTER TABLE periode_setoran
                ALTER COLUMN jumlah_soal_ditulis SET DEFAULT 0,
                ALTER COLUMN jumlah_soal_ditulis SET NOT NULL;

            ALTER TABLE periode_setoran RENAME COLUMN jumlah_soal_ditulis TO jumlah_soal_min;
        SQL);
    }
};
