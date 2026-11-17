<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Durasi ujian boleh berbeda per jenjang, keputusan pemilik produk 17 November
// 2026, misalnya UAS Kelas X 45 menit dan Kelas XI 30 menit. Isinya
// {"11": 30}. Jenjang yang tidak tertulis memakai durasi_menit, jadi kolom
// kosong berarti sama persis dengan sebelum perubahan ini. Paket yang sudah
// ada tidak disentuh.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periode_setoran', function (Blueprint $table) {
            $table->jsonb('durasi_per_tingkat')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('periode_setoran', function (Blueprint $table) {
            $table->dropColumn('durasi_per_tingkat');
        });
    }
};
