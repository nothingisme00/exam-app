<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Kode dari HP untuk superadmin, keputusan pemilik produk 13 Oktober 2026.
// Rahasianya disimpan terkunci dengan APP_KEY lewat cast encrypted, jadi
// salinan database yang bocor saja tidak cukup untuk membuat kodenya.
// Langkah terakhir menolak kode yang sama dipakai dua kali.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE pengguna ADD COLUMN dua_langkah_rahasia text, ADD COLUMN dua_langkah_terakhir bigint;');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE pengguna DROP COLUMN IF EXISTS dua_langkah_rahasia, DROP COLUMN IF EXISTS dua_langkah_terakhir;');
    }
};
