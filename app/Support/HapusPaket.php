<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Soal;
use Illuminate\Support\Facades\DB;

// Satu pintu menghapus paket ujian, dipakai guru dan operator. Keputusan
// pemilik produk 27 September 2026: guru boleh menghapus paket draf,
// operator juga paket yang sudah diajukan. Yang terkunci atau sudah dipakai
// siswa tidak bisa dihapus siapapun, karena nilainya bergantung pada isinya.
class HapusPaket
{
    // Kalimat yang menjelaskan kenapa paket tidak bisa dihapus, atau null.
    public static function alasanTolak(PaketUjian $paket, array $statusBoleh): ?string
    {
        if ($paket->peserta()->exists()) {
            return 'Paket ini sudah dipakai peserta ujian, jadi tidak bisa dihapus.';
        }

        if (! in_array($paket->status, $statusBoleh, true)) {
            return match ($paket->status) {
                'diajukan' => 'Paket ini sedang diperiksa operator. Minta operator mengembalikan atau menghapusnya.',
                default => 'Paket yang sudah dikunci tidak bisa dihapus.',
            };
        }

        return null;
    }

    // Soal hidup di dalam paketnya sejak bank soal dihapus, jadi ikut
    // terhapus. Soal yang masih dipakai paket lain atau sudah pernah dijawab
    // dibiarkan, supaya tidak ada nilai yang kehilangan soalnya.
    // Teks induk soal cerita terhapus sendiri lewat ON DELETE CASCADE.
    public static function hapus(PaketUjian $paket): void
    {
        DB::transaction(function () use ($paket) {
            $idSoal = $paket->soal()->pluck('soal.id')->all();

            $paket->soal()->detach();

            Soal::whereIn('id', $idSoal)
                ->whereDoesntHave('paketUjian')
                ->whereDoesntHave('jawaban')
                ->delete();

            $paket->delete();
        });
    }
}
