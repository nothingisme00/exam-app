<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Jenjang tempat satu mapel diajarkan, keputusan pemilik produk 15 Desember
// 2026, misalnya [10] untuk Sejarah yang hanya ada di Kelas X. Guru tidak
// melihat mapel yang bukan untuk jenjang yang dipilihnya. Kosong berarti semua
// jenjang, jadi mapel lama tidak berubah apa apa.
return new class extends Migration
{
    public function up(): void
    {
        // Kolom yang sama sempat dibuat lalu dibatalkan 22 November 2026, jadi
        // ada kemungkinan server sudah memilikinya.
        if (! Schema::hasColumn('mapel', 'tingkat')) {
            Schema::table('mapel', fn (Blueprint $table) => $table->jsonb('tingkat')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('mapel', fn (Blueprint $table) => $table->dropColumn('tingkat'));
    }
};
