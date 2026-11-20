<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Support\Carbon;

// Pesan Ada yang baru untuk guru dan operator. Dipakai prop bersama dan
// alamat GET /pembaruan yang diperiksa layar tiap menit, supaya keduanya
// selalu sepakat.
//
// Kartunya muncul tiap versi baru terpasang, bukan tiap catatan baru ditulis,
// karena pemilik produk memilih otomatis. Versi dibaca dari sidik manifest
// hasil npm run build, sama dengan versi aset Inertia, jadi setiap pemasangan
// yang mengubah tampilan dihitung tanpa perlu menulis apa pun. Catatannya dari
// config/pembaruan.php, dan layar yang memutuskan apakah catatan itu sudah
// pernah dibaca di perangkat itu.
//
// Siswa tidak pernah menerimanya, sama dengan pengumuman. Pengawas dari link
// dan superadmin juga tidak.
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

        $catatan = self::catatan($peran);
        $versi = self::versi() ?? $catatan['id'] ?? null;

        if ($versi === null) {
            return null;
        }

        // Tanggal pasang untuk kartu kalimat umum, yang muncul saat catatan
        // terbaru sudah dibaca tetapi versi hasil bangunnya baru.
        $manifest = public_path('build/manifest.json');
        $dipasang = file_exists($manifest)
            ? now()->setTimestamp(filemtime($manifest))->translatedFormat('j F Y')
            : $catatan['tanggal'] ?? null;

        return ['versi' => $versi, 'dipasang' => $dipasang, 'catatan' => $catatan];
    }

    // Tanpa hasil bangun, misalnya selama Vite dev, versi ikut catatan terbaru.
    public static function versi(): ?string
    {
        $manifest = public_path('build/manifest.json');

        return file_exists($manifest) ? md5_file($manifest) : null;
    }

    private static function catatan(string $peran): ?array
    {
        foreach ((array) config('pembaruan', []) as $butir) {
            // Satu halaman kartu per hal baru, bentuknya ikon, judul, dan isi
            // berupa poin. Ikon nama di Komponen/Ikon.vue, bawaannya lonceng.
            // Isi berupa satu kalimat dari catatan lama jadi satu poin.
            $halaman = [];

            foreach ((array) ($butir[$peran] ?? []) as $satu) {
                if (! empty($satu['judul'])) {
                    $halaman[] = [
                        'ikon' => $satu['ikon'] ?? 'lonceng',
                        'judul' => $satu['judul'],
                        'isi' => array_values(array_filter(array_map('trim', (array) ($satu['isi'] ?? [])), 'strlen')),
                    ];
                }
            }

            if ($halaman === []) {
                continue;
            }

            // id boleh diberi akhiran -2 untuk pembaruan kedua di hari yang sama.
            $tanggal = Carbon::parse(substr($butir['id'], 0, 10));

            if ($tanggal->lt(today()->subDays(self::UMUR_HARI))) {
                return null;
            }

            return [
                'id' => (string) $butir['id'],
                'versi' => (string) ($butir['versi'] ?? ''),
                'tanggal' => $tanggal->translatedFormat('j F Y'),
                'halaman' => $halaman,
            ];
        }

        return null;
    }
}
