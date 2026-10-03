<?php

namespace App\Console\Commands;

use App\Models\Soal;
use App\Models\Stimulus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

// Guru yang mengunggah gambar di layar pratinjau impor lalu menutup halaman
// tanpa menyimpan meninggalkan berkas tanpa pemilik. Satu musim ujian bisa
// menumpuk ratusan, dan tidak ada yang akan menghapusnya sendiri.
//
// Diberi tenggang sehari supaya pratinjau yang masih dibuka guru tidak ikut
// terbuang di tengah pekerjaannya.
class BersihkanGambarSoal extends Command
{
    protected $signature = 'ujian:bersihkan-gambar {--lihat-saja : Tampilkan saja tanpa menghapus}';

    protected $description = 'Menghapus gambar soal yang tidak dipakai soal manapun';

    private const FOLDER = 'soal';

    private const TENGGANG_JAM = 24;

    public function handle(): int
    {
        $cakram = Storage::disk('public');
        // Gambar cerita ikut disimpan di folder yang sama lewat GambarSoal.
        $dipakai = Soal::whereNotNull('gambar')->pluck('gambar')
            ->merge(Stimulus::whereNotNull('gambar')->pluck('gambar'))
            ->flip();
        $batas = now()->subHours(self::TENGGANG_JAM)->timestamp;

        $yatim = collect($cakram->files(self::FOLDER))
            ->reject(fn (string $berkas) => $dipakai->has($berkas))
            ->filter(fn (string $berkas) => $cakram->lastModified($berkas) < $batas)
            ->values();

        if ($yatim->isEmpty()) {
            $this->info('Tidak ada gambar tanpa pemilik.');

            return self::SUCCESS;
        }

        if ($this->option('lihat-saja')) {
            $this->info($yatim->count().' gambar tanpa pemilik ditemukan, tidak ada yang dihapus.');
            $yatim->each(fn (string $berkas) => $this->line('  '.$berkas));

            return self::SUCCESS;
        }

        $cakram->delete($yatim->all());

        $this->info($yatim->count().' gambar tanpa pemilik sudah dihapus.');

        return self::SUCCESS;
    }
}
