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

    // Untuk cadangan. Bot hanya boleh mengirim berkas sampai 50 MB, jadi
    // pemanggil yang memotongnya. Tidak menelan galat diam diam: hasil false
    // membuat cadangan malam itu tercatat gagal.
    public static function kirimBerkas(string $jalur, string $keterangan): bool
    {
        $tangan = fopen($jalur, 'r');

        try {
            $balasan = Http::timeout(300)
                ->attach('document', $tangan, basename($jalur))
                ->post(self::alamat('sendDocument'), [
                    'chat_id' => config('services.telegram.chat_id'),
                    'caption' => $keterangan,
                ]);

            return $balasan->successful() && $balasan->json('ok') === true;
        } catch (Throwable $e) {
            Log::warning('Berkas cadangan tidak terkirim ke Telegram.', ['galat' => Str::limit($e->getMessage(), 200)]);

            return false;
        } finally {
            if (is_resource($tangan)) {
                fclose($tangan);
            }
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
