<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

// Satu-satunya kelas yang mengenal Telegram. Kalau kelak pindah ke WhatsApp,
// yang diganti hanya kelas ini dan pengaman di TelegramController.
// Setelan kosong berarti mati.
class Telegram
{
    public static function aktif(): bool
    {
        return filled(config('services.telegram.token')) && filled(config('services.telegram.chat_id'));
    }

    // Galatnya ditelan, supaya Telegram yang sedang bermasalah tidak ikut
    // menghentikan pemantau.
    public static function kirim(string $teks): void
    {
        if (! self::aktif()) {
            return;
        }

        try {
            Http::timeout(10)->post(self::alamat('sendMessage'), [
                'chat_id' => config('services.telegram.chat_id'),
                'text' => Str::limit($teks, 3500),
            ])->throw();
        } catch (Throwable $e) {
            Log::warning('Pesan Telegram tidak terkirim.', ['galat' => Str::limit($e->getMessage(), 200)]);
        }
    }

    public static function pasangWebhook(string $alamat): array
    {
        return Http::timeout(10)->post(self::alamat('setWebhook'), [
            'url' => $alamat,
            'secret_token' => config('services.telegram.rahasia'),
            'allowed_updates' => ['message'],
            'drop_pending_updates' => true,
        ])->json() ?? [];
    }

    private static function alamat(string $cara): string
    {
        return 'https://api.telegram.org/bot'.config('services.telegram.token').'/'.$cara;
    }
}
