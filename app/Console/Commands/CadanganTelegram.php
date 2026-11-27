<?php

namespace App\Console\Commands;

use App\Support\KeadaanServer;
use App\Support\Telegram;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use RuntimeException;

// Cadangan malam ke chat Telegram pemilik aplikasi, keputusan pemilik produk
// 21 November 2026, karena paket VPS Domainesia tidak punya snapshot dan rclone
// terlalu ribet disiapkan. Pengganti deploy/cadangan.sh di server itu.
//
// Database dikirim utuh tiap malam bersama tanda tangan kepala sekolah. Gambar
// hanya yang baru sejak kiriman berhasil terakhir: nama gambar adalah sidik
// isinya, jadi gambar lama tidak pernah berubah. Memulihkan gambar berarti
// membuka semua kiriman gambar dari yang pertama.
//
// Semuanya dikunci openssl dengan CADANGAN_SANDI sebelum keluar server, dan
// berkas di atas batas Telegram dipotong. Cara membukanya di PANDUAN.md bagian
// Cadangan ke Telegram. Penanda berhasil hanya ditulis kalau semua terkirim,
// jadi malam yang gagal dikabari pemantau.
#[Signature('ujian:cadangan-telegram')]
#[Description('Mengirim cadangan database dan gambar baru ke Telegram, terenkripsi')]
class CadanganTelegram extends Command
{
    public function handle(): int
    {
        if (! Telegram::aktif() || blank(config('services.telegram.cadangan_sandi'))) {
            $this->error('Isi TELEGRAM_TOKEN, TELEGRAM_CHAT_ID, dan CADANGAN_SANDI di .env dulu.');

            return self::FAILURE;
        }

        $mulai = now()->timestamp;
        $tanggal = now()->format('Y-m-d');
        $sementara = storage_path('app/cadangan-sementara');
        File::deleteDirectory($sementara);
        File::ensureDirectoryExists($sementara);

        try {
            $this->kirim($this->arsipDatabase($sementara), "Cadangan {$tanggal} database");

            $gambar = $this->gambarBaru();
            if ($gambar) {
                $this->kirim($this->arsipGambar($sementara, $gambar), "Cadangan {$tanggal} gambar (".count($gambar).' berkas)');
            }
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } finally {
            File::deleteDirectory($sementara);
        }

        file_put_contents(self::berkasCatatan(), json_encode(['gambar_sampai' => $mulai]));
        file_put_contents(KeadaanServer::berkasCadangan(), (string) $mulai);
        $this->info('Cadangan terkirim.');

        return self::SUCCESS;
    }

    public static function berkasCatatan(): string
    {
        return storage_path('app/cadangan-telegram.json');
    }

    private function arsipDatabase(string $sementara): string
    {
        $db = config('database.connections.'.config('database.default'));

        $this->jalankan(['pg_dump', '-Fc', '-f', "{$sementara}/ujian.dump",
            '-h', $db['host'], '-p', (string) $db['port'], '-U', $db['username'], $db['database']],
            ['PGPASSWORD' => (string) $db['password']]);

        $tar = ['tar', '-cf', "{$sementara}/database.tar", '-C', $sementara, 'ujian.dump'];
        if (is_dir(storage_path('app/private/ttd'))) {
            array_push($tar, '-C', storage_path('app'), 'private/ttd');
        }
        $this->jalankan($tar);

        return "{$sementara}/database.tar";
    }

    private function gambarBaru(): array
    {
        $sejak = json_decode((string) @file_get_contents(self::berkasCatatan()), true)['gambar_sampai'] ?? 0;
        $cakram = Storage::disk('public');

        return array_values(array_filter($cakram->allFiles(),
            fn (string $berkas) => ! str_starts_with(basename($berkas), '.') && $cakram->lastModified($berkas) >= $sejak));
    }

    private function arsipGambar(string $sementara, array $gambar): string
    {
        file_put_contents("{$sementara}/daftar.txt", implode("\n", $gambar));
        $this->jalankan(['tar', '-cf', "{$sementara}/gambar.tar", '-C', Storage::disk('public')->path(''), '-T', "{$sementara}/daftar.txt"]);

        return "{$sementara}/gambar.tar";
    }

    // Dikunci lalu dipotong. Bagiannya disambung dengan cat sebelum dibuka.
    private function kirim(string $arsip, string $keterangan): void
    {
        $terkunci = $arsip.'.enc';
        $this->jalankan(['openssl', 'enc', '-aes-256-cbc', '-pbkdf2', '-iter', '200000', '-salt',
            '-in', $arsip, '-out', $terkunci, '-pass', 'env:CADANGAN_SANDI'],
            ['CADANGAN_SANDI' => (string) config('services.telegram.cadangan_sandi')]);

        $bagian = $this->potong($terkunci);
        foreach ($bagian as $ke => $jalur) {
            $judul = $keterangan.(count($bagian) > 1 ? ' bagian '.($ke + 1).' dari '.count($bagian) : '');
            if (! Telegram::kirimBerkas($jalur, $judul)) {
                throw new RuntimeException("Gagal mengirim {$judul}.");
            }
            Sleep::for(1)->second();
        }
    }

    private function potong(string $jalur): array
    {
        $ukuran = (int) config('services.telegram.cadangan_bagian_byte');
        if (filesize($jalur) <= $ukuran) {
            return [$jalur];
        }

        $sumber = fopen($jalur, 'r');
        $bagian = [];
        while (! feof($sumber)) {
            $tujuan = sprintf('%s.%03d', $jalur, count($bagian) + 1);
            $keluar = fopen($tujuan, 'w');
            $tersalin = stream_copy_to_stream($sumber, $keluar, $ukuran);
            fclose($keluar);
            if (! $tersalin) {
                unlink($tujuan);
                break;
            }
            $bagian[] = $tujuan;
        }
        fclose($sumber);

        return $bagian;
    }

    private function jalankan(array $perintah, array $env = []): void
    {
        $hasil = Process::timeout(600)->env($env)->run($perintah);
        if ($hasil->failed()) {
            throw new RuntimeException($perintah[0].' gagal: '.trim($hasil->errorOutput()));
        }
    }
}
