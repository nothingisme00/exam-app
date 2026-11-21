<?php

namespace App\Console\Commands;

use App\Support\Telegram;
use Illuminate\Console\Command;

// Dijalankan sekali sesudah TELEGRAM_* diisi di .env server. Telegram hanya
// mengirim ke alamat https, jadi APP_URL wajib alamat sungguhan.
class PasangTelegram extends Command
{
    protected $signature = 'ujian:pasang-telegram';

    protected $description = 'Mendaftarkan alamat penerima perintah ke bot Telegram';

    public function handle(): int
    {
        if (! Telegram::aktif() || blank(config('services.telegram.rahasia'))) {
            $this->error('Isi TELEGRAM_TOKEN, TELEGRAM_CHAT_ID, dan TELEGRAM_RAHASIA di .env dulu.');

            return self::FAILURE;
        }

        $alamat = rtrim((string) config('app.url'), '/').'/telegram/kabar';
        if (! str_starts_with($alamat, 'https://')) {
            $this->error('APP_URL wajib diawali https://, sekarang '.$alamat);

            return self::FAILURE;
        }

        $hasil = Telegram::pasangWebhook($alamat);
        if (! ($hasil['ok'] ?? false)) {
            $this->error('Telegram menolak: '.($hasil['description'] ?? 'tanpa keterangan'));

            return self::FAILURE;
        }

        $this->info('Bot terpasang ke '.$alamat.'. Kirim "status" ke bot untuk mencoba.');

        return self::SUCCESS;
    }
}
