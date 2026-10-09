<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Buka kembali memberi lagi sisa waktu siswa saat HP-nya terakhir mengirim,
// keputusan pemilik produk 9 Oktober 2026. Dulu pengawas memilih paling
// banyak 30 menit, sekarang sisanya bisa sepanjang durasi ujian, misalnya
// siswa yang salah tekan Kumpulkan di awal ujian 180 menit. Batasnya ikut
// batas durasi paket.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('
            ALTER TABLE buka_kembali
                DROP CONSTRAINT buka_kembali_tambahan_menit_check,
                ADD CONSTRAINT buka_kembali_tambahan_menit_check CHECK (tambahan_menit BETWEEN 1 AND 480);
        ');
    }

    public function down(): void
    {
        DB::unprepared('
            ALTER TABLE buka_kembali
                DROP CONSTRAINT buka_kembali_tambahan_menit_check,
                ADD CONSTRAINT buka_kembali_tambahan_menit_check CHECK (tambahan_menit BETWEEN 1 AND 120);
        ');
    }
};
