<?php

namespace App\Console\Commands;

use App\Support\NotifikasiPengawas;
use Illuminate\Console\Command;

// Sepasang kunci yang membuktikan notifikasi HP pengawas datang dari server
// ini. Dibuat sekali per pemasangan. Mengganti kunci membuat semua HP
// pengawas berhenti menerima notifikasi sampai papan pantaunya dibuka lagi.
class BuatKunciNotifikasi extends Command
{
    protected $signature = 'ujian:buat-kunci-notifikasi';

    protected $description = 'Membuat kunci notifikasi HP pengawas untuk ditempel ke .env';

    public function handle(): int
    {
        $kunci = NotifikasiPengawas::buatKunci();

        $this->line('Tempel dua baris ini ke .env, lalu jalankan php artisan config:cache.');
        $this->newLine();
        $this->line('NOTIFIKASI_KUNCI_PUBLIK='.$kunci['publik']);
        $this->line('NOTIFIKASI_KUNCI_RAHASIA='.$kunci['rahasia']);

        return self::SUCCESS;
    }
}
