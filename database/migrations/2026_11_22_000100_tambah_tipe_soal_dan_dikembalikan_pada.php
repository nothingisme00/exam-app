<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Dua permintaan pemilik produk 22 November 2026.
//
// jenis_soal_boleh: tipe soal yang boleh ditulis guru untuk satu jenis ujian,
// dicentang operator. Larik nilai enum jenis_soal. Kosong berarti semua boleh,
// supaya ketentuan dan paket lama tidak berubah arti. Disalin ke paket saat
// paket lahir, jadi mengubah ketentuan hanya berlaku untuk paket baru.
//
// dikembalikan_pada: kapan operator terakhir mengembalikan paket ke guru.
// Dulu tandanya catatan_panitia yang terisi, jadi paket yang dikembalikan
// tanpa catatan tidak bertanda sama sekali. Nilainya juga kunci pop up di
// perangkat guru, jadi pengembalian kedua untuk paket yang sama muncul lagi.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE periode_setoran ADD COLUMN jenis_soal_boleh jsonb;
            ALTER TABLE paket_ujian ADD COLUMN jenis_soal_boleh jsonb;
            ALTER TABLE paket_ujian ADD COLUMN dikembalikan_pada timestamptz;
            UPDATE paket_ujian SET dikembalikan_pada = updated_at
                WHERE status = 'draf' AND catatan_panitia IS NOT NULL;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE paket_ujian DROP COLUMN IF EXISTS dikembalikan_pada;
            ALTER TABLE paket_ujian DROP COLUMN IF EXISTS jenis_soal_boleh;
            ALTER TABLE periode_setoran DROP COLUMN IF EXISTS jenis_soal_boleh;
        SQL);
    }
};
