<?php

namespace App\Http\Controllers;

use App\Support\KeadaanServer;
use App\Support\Telegram;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;

// Perintah dari Telegram pemilik aplikasi, keputusan pemilik produk 21
// November 2026. Hanya daftar perintah tetap di bawah, tidak pernah perintah
// bebas, supaya HP yang hilang atau pesan palsu tidak sama dengan memegang
// shell server. Jangan menambah perintah yang menerima isian bebas.
//
// Pengamannya rahasia di tajuk yang dikirim Telegram, lalu nomor chat. Yang
// gagal dibalas 200 kosong, supaya Telegram berhenti mengulang dan orang asing
// tidak tahu botnya hidup.
class TelegramController extends Controller
{
    private const BANTUAN = "Perintah:\nstatus\nbersihkan cache\nsapu gambar\nmuat ulang php";

    public function kabar(Request $request, KeadaanServer $keadaan): Response
    {
        abort_if(strlen($request->getContent()) > 16384, 413);

        $rahasia = (string) config('services.telegram.rahasia');
        $pesan = $request->json('message', []);

        if ($rahasia === ''
            || ! hash_equals($rahasia, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))
            || (string) data_get($pesan, 'chat.id') !== (string) config('services.telegram.chat_id')) {
            return response('', 200);
        }

        $teks = mb_strtolower(trim(ltrim((string) data_get($pesan, 'text'), '/')));

        Telegram::kirim($this->jawab($teks, $keadaan));

        return response('', 200);
    }

    private function jawab(string $teks, KeadaanServer $keadaan): string
    {
        return match ($teks) {
            'status' => KeadaanServer::laporan($keadaan->baca()),
            'bersihkan cache' => $this->artisan('ujian:bersihkan-cache'),
            'sapu gambar' => $this->artisan('ujian:bersihkan-gambar', ['--lihat-saja' => true])
                ."\n\n".$this->mintaYa('sapu gambar', 'menghapusnya'),
            'muat ulang php' => $this->tolakSaatUjian($keadaan) ?? $this->mintaYa('muat ulang php', 'memuat ulang PHP'),
            'ya' => $this->setujui($keadaan),
            default => self::BANTUAN,
        };
    }

    private function mintaYa(string $perintah, string $tindakan): string
    {
        KeadaanServer::ubahCatatan(function (array &$catatan) use ($perintah) {
            $catatan['menunggu'] = ['perintah' => $perintah, 'sampai' => now()->addMinutes(KeadaanServer::MENUNGGU_YA_MENIT)->timestamp];
        });

        return 'Balas YA dalam '.KeadaanServer::MENUNGGU_YA_MENIT." menit untuk {$tindakan}.";
    }

    private function setujui(KeadaanServer $keadaan): string
    {
        $menunggu = KeadaanServer::ubahCatatan(function (array &$catatan) {
            $menunggu = $catatan['menunggu'] ?? null;
            unset($catatan['menunggu']);

            return $menunggu;
        });

        if (! $menunggu || $menunggu['sampai'] < now()->timestamp) {
            return 'Tidak ada perintah yang menunggu persetujuan.';
        }

        if ($menunggu['perintah'] === 'sapu gambar') {
            return $this->artisan('ujian:bersihkan-gambar');
        }

        // PHP tidak dimuat ulang dari sini, karena permintaan ini sendiri
        // berjalan di dalam PHP-FPM. Pemantau di cron yang menjalankannya.
        if ($tolak = $this->tolakSaatUjian($keadaan)) {
            return $tolak;
        }

        KeadaanServer::ubahCatatan(function (array &$catatan) {
            $catatan['muat_ulang'] = true;
        });

        return 'Dicatat. PHP dimuat ulang dalam 5 menit, kabarnya menyusul.';
    }

    private function tolakSaatUjian(KeadaanServer $keadaan): ?string
    {
        $ruang = $keadaan->ruangBerjalan();

        return match (true) {
            $ruang === null => 'Database tidak terbaca, jadi belum bisa dipastikan tidak ada ujian. PHP tidak dimuat ulang.',
            $ruang > 0 => "Ditolak, ada {$ruang} ruang ujian berjalan. Memuat ulang PHP bisa memutus siswa.",
            default => null,
        };
    }

    private function artisan(string $perintah, array $isian = []): string
    {
        Artisan::call($perintah, $isian);

        return trim(Artisan::output()) ?: 'Selesai.';
    }
}
