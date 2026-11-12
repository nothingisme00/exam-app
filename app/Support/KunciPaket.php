<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;

// Satu pintu mengunci paket. Operator mengunci paket UTS dan UAS, guru
// mengunci ulangan hariannya sendiri saat menjadwalkannya. Aturannya sama,
// supaya bobot tiap siswa tetap berjumlah 100 di kedua jalur.
class KunciPaket
{
    public static function alasanIsi(PaketUjian $paket): ?string
    {
        if ($paket->soal()->count() === 0) {
            return 'Paket ini masih kosong.';
        }

        return BobotOtomatis::periksa($paket);
    }

    public static function kunci(PaketUjian $paket, Pengguna $oleh): void
    {
        DB::transaction(function () use ($paket, $oleh) {
            BobotOtomatis::terapkan($paket);

            $paket->update([
                'status' => 'terkunci',
                'disetujui_oleh' => $oleh->id,
                'dikunci_pada' => now(),
            ]);
        });
    }
}
