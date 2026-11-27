<?php

namespace App\Console\Commands;

use App\Support\BukaRuang;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

// Ruang ujian sekolah yang mematikan mode pengawas terbuka sendiri 10 menit
// sebelum mulai, keputusan pemilik produk 27 November 2026. Aturannya di
// App\Support\BukaRuang, karena layar operator ikut membukanya kalau
// penjadwal mati.
#[Signature('ujian:buka-ruang-sendiri')]
#[Description('Membuka ruang ujian sekolah yang tidak memakai pengawas')]
class BukaRuangSendiri extends Command
{
    public function handle(): int
    {
        $this->info(BukaRuang::bukaSendiri().' ruang dibuka sendiri.');

        return self::SUCCESS;
    }
}
