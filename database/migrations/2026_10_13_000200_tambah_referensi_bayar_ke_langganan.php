<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Langganan dibayar lewat payment gateway, keputusan pemilik produk 13 Oktober
// 2026. Gateway bisa mengirim kabar lunas yang sama berkali kali, jadi nomor
// transaksinya disimpan unik supaya satu pembayaran hanya memperpanjang sekali.
// Kosong untuk periode yang dicatat tangan oleh superadmin.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE langganan ADD COLUMN referensi_bayar varchar(60) UNIQUE;');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE langganan DROP COLUMN IF EXISTS referensi_bayar;');
    }
};
