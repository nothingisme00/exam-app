<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Mapel umum dan mapel jurusan, keputusan pemilik produk 13 Oktober 2026.
// Kosong berarti mapel umum. Isinya dipilih operator dari kelas.jurusan, jadi
// panjangnya sama, dan mapel jurusan hanya untuk kelas yang jurusannya persis
// sama. Satu mapel satu jurusan, karena PKK DKV dan PKK TKJ isinya berbeda.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('ALTER TABLE mapel ADD COLUMN jurusan varchar(50);');
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE mapel DROP COLUMN IF EXISTS jurusan;');
    }
};
