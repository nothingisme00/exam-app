<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Jenjang tempat satu mapel diujikan, keputusan pemilik produk 22 November
// 2026, supaya persen Setoran soal menghitung mapel yang belum ada paketnya.
// Isinya larik angka jenjang, misalnya [10] untuk Sejarah yang hanya di Kelas
// X. Kosong berarti semua jenjang, jadi mapel lama tidak berubah apa apa.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mapel', function (Blueprint $table) {
            $table->jsonb('tingkat')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mapel', function (Blueprint $table) {
            $table->dropColumn('tingkat');
        });
    }
};
