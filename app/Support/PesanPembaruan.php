<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Support\Carbon;

// Pesan Ada yang baru untuk guru dan operator, dari config/pembaruan.php.
// Dipakai prop bersama dan alamat GET /pembaruan yang diperiksa layar tiap
// lima menit, supaya keduanya selalu sepakat.
//
// Siswa tidak pernah menerimanya, sama dengan pengumuman. Pengawas dari link
// dan superadmin juga tidak, karena catatannya ditulis untuk layar guru dan
// operator.
class PesanPembaruan
{
    // Akun guru baru tidak perlu disambut kabar dari bulan lalu.
    private const UMUR_HARI = 30;

    public static function untuk(?Pengguna $pengguna): ?array
    {
        $peran = match ($pengguna?->peran) {
            Peran::Guru => 'guru',
            Peran::Operator => 'operator',
            default => null,
        };

        if ($peran === null) {
            return null;
        }

        foreach ((array) config('pembaruan', []) as $butir) {
            $poin = array_values(array_filter((array) ($butir[$peran] ?? [])));

            if ($poin === []) {
                continue;
            }

            $tanggal = Carbon::parse($butir['id']);

            if ($tanggal->lt(today()->subDays(self::UMUR_HARI))) {
                return null;
            }

            return ['id' => (string) $butir['id'], 'tanggal' => $tanggal->translatedFormat('j F Y'), 'poin' => $poin];
        }

        return null;
    }
}
