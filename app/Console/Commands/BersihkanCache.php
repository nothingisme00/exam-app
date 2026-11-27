<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// Penyimpan cache database hanya menghapus baris yang kedaluwarsa kalau
// kuncinya dibaca lagi. Catatan gagal masuk berisi username yang diketik
// orang, termasuk username asal yang tidak pernah diketik lagi, jadi tanpa
// penyapu ini tabelnya tumbuh terus. Laravel tidak punya perintah penyapu
// untuk penyimpan database. Audit keamanan November 2026.
#[Signature('ujian:bersihkan-cache')]
#[Description('Menghapus baris cache yang sudah kedaluwarsa')]
class BersihkanCache extends Command
{
    public function handle(): int
    {
        $jumlah = DB::table(config('cache.stores.database.table', 'cache'))
            ->where('expiration', '<=', now()->getTimestamp())
            ->delete();

        $this->info($jumlah.' baris cache kedaluwarsa dihapus.');

        return self::SUCCESS;
    }
}
