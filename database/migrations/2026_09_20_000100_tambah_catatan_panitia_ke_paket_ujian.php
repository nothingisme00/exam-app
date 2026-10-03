<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Panitia yang mengembalikan paket perlu menuliskan apa yang harus diperbaiki.
// Tanpa kolom ini guru hanya melihat paketnya kembali jadi draf tanpa tahu
// sebabnya, lalu mengajukan ulang tanpa memperbaiki apapun.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE paket_ujian ADD COLUMN catatan_panitia text');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE paket_ujian DROP COLUMN IF EXISTS catatan_panitia');
    }
};
