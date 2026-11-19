<?php

namespace App\Console\Commands;

use App\Models\PaketUjian;
use App\Models\Soal;
use App\Support\SoalKembar;
use App\Support\SoalYatim;
use App\Support\UrutanSoal;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Soal kembar yang terlanjur tersimpan sebelum 19 November 2026, saat
// SoalDalamPaket::tulis belum melewatinya. Pemilik produk memilih dihapus
// lewat perintah, dijalankan sekali di server sesudah dipasang.
//
// Hanya paket draf dan diajukan yang belum punya peserta, aturan yang sama
// dengan Kembalikan. Paket terkunci hanya disebut: bobotnya sudah dihitung
// dan isinya sudah diperiksa operator.
//
// Di tiap kelompok yang disimpan soal bertanda tidak diacak kalau ada,
// karena tempatnya dipilih guru, selain itu nomor paling kecil.
class HapusSoalKembar extends Command
{
    protected $signature = 'ujian:hapus-soal-kembar {--lihat-saja : Tampilkan saja tanpa menghapus}';

    protected $description = 'Menghapus soal yang terduplikasi di paket yang masih ditulis guru';

    public function handle(): int
    {
        $lihatSaja = (bool) $this->option('lihat-saja');
        $jumlah = 0;

        PaketUjian::with('pembuat')
            ->whereIn('status', ['draf', 'diajukan'])
            ->whereDoesntHave('peserta')
            ->orderBy('id')
            ->each(function (PaketUjian $paket) use ($lihatSaja, &$jumlah) {
                // Bukan except, karena koleksi Eloquent membuang lewat id soal.
                $buang = SoalKembar::kelompok($paket)->flatMap(function (Collection $kelompok) {
                    $simpan = $kelompok->first(fn (Soal $soal) => $soal->pivot->tetap) ?? $kelompok->first();

                    return $kelompok->reject(fn (Soal $soal) => $soal->is($simpan));
                });

                if ($buang->isEmpty()) {
                    return;
                }

                $jumlah += $buang->count();
                $this->line($this->keterangan($paket, $buang));

                if (! $lihatSaja) {
                    DB::transaction(fn () => $this->hapus($paket, $buang));
                }
            });

        PaketUjian::with('pembuat')->where('status', 'terkunci')->orderBy('id')->each(function (PaketUjian $paket) {
            $buang = SoalKembar::kelompok($paket)->flatMap(fn (Collection $kelompok) => $kelompok->slice(1));

            if ($buang->isNotEmpty()) {
                $this->warn($this->keterangan($paket, $buang).' (terkunci, tidak disentuh)');
            }
        });

        $this->info(match (true) {
            $jumlah === 0 => 'Tidak ada soal kembar di paket yang masih ditulis.',
            $lihatSaja => $jumlah.' soal kembar ditemukan, tidak ada yang dihapus.',
            default => $jumlah.' soal kembar sudah dihapus.',
        });

        return self::SUCCESS;
    }

    private function hapus(PaketUjian $paket, Collection $buang): void
    {
        $id = $buang->pluck('id')->all();
        $cerita = $buang->pluck('stimulus_id')->filter()->unique()->all();

        $paket->soal()->detach($id);
        SoalYatim::bersihkan($id);
        UrutanSoal::rapikan($paket);
        $paket->stimulus()->whereIn('id', $cerita)->whereDoesntHave('soal')->delete();
    }

    private function keterangan(PaketUjian $paket, Collection $buang): string
    {
        return $paket->nama.' ('.($paket->pembuat?->nama ?? 'tanpa guru').'): soal nomor '
            .$buang->pluck('pivot.urutan')->sort()->implode(', ');
    }
}
