<?php

namespace App\Support;

use App\Models\SesiUjian;
use Throwable;

// Keadaan server ujian dalam angka, untuk laporan Telegram pemilik aplikasi.
// Tidak pernah membaca nama siswa, soal, atau nilai.
//
// Catatan pemantau (masalah yang sudah dikabari, perintah yang menunggu YA)
// disimpan di berkas, bukan cache, karena cache aplikasi ini memakai
// database. Kalau database mati, justru saat itulah pemantau wajib tetap jalan.
class KeadaanServer
{
    public const DISK_PERSEN = 15;

    public const RAM_PERSEN = 10;

    public const PENJADWAL_MENIT = 5;

    public const CADANGAN_JAM = 26;

    public const GALAT_LIMA_MENIT = 20;

    public const INGATKAN_JAM = 6;

    public const MENUNGGU_YA_MENIT = 2;

    // Nama tiap kode masalah di kabar Pulih.
    public const NAMA = [
        'disk' => 'Disk', 'ram' => 'RAM', 'cpu' => 'CPU', 'database' => 'Database',
        'penjadwal' => 'Penjadwal', 'cadangan' => 'Cadangan', 'galat' => 'Galat aplikasi',
    ];

    public static function berkasCatatan(): string
    {
        return storage_path('app/pantau-server.json');
    }

    // Disentuh penjadwal tiap menit lewat routes/console.php.
    public static function berkasPenjadwal(): string
    {
        return storage_path('app/penjadwal-terakhir');
    }

    // Ditulis deploy/cadangan.sh sesudah cadangan terkirim.
    public static function berkasCadangan(): string
    {
        return storage_path('app/cadangan-terakhir');
    }

    public function baca(): array
    {
        $database = $this->ruangBerjalan();
        $penjadwal = @filemtime(self::berkasPenjadwal());
        $cadangan = @file_get_contents(self::berkasCadangan());

        return $this->mesin() + [
            'database' => $database !== null,
            'ruang_berjalan' => $database,
            'penjadwal_menit' => $penjadwal ? intdiv(now()->timestamp - $penjadwal, 60) : null,
            'cadangan_jam' => $cadangan ? intdiv(now()->timestamp - (int) $cadangan, 3600) : null,
            'galat' => $this->galat(),
        ];
    }

    // Null kalau database tidak bisa dihubungi.
    public function ruangBerjalan(): ?int
    {
        try {
            return SesiUjian::where('status', 'berjalan')->count();
        } catch (Throwable) {
            return null;
        }
    }

    // RAM dan CPU hanya terbaca di Linux. Di laptop Windows nilainya null dan
    // tidak pernah dianggap masalah.
    public function mesin(): array
    {
        $total = disk_total_space(base_path());
        $sisa = disk_free_space(base_path());

        $ram = null;
        $info = @file_get_contents('/proc/meminfo');
        if ($info && preg_match('/MemTotal:\s+(\d+)/', $info, $t) && preg_match('/MemAvailable:\s+(\d+)/', $info, $a)) {
            $ram = (int) round($a[1] / $t[1] * 100);
        }

        $cpu = @file_get_contents('/proc/cpuinfo');

        return [
            'disk_persen' => $total ? (int) round($sisa / $total * 100) : null,
            'disk_gb' => round($sisa / 1024 ** 3, 1),
            'ram_persen' => $ram,
            'beban' => function_exists('sys_getloadavg') ? (sys_getloadavg()[1] ?? null) : null,
            'inti' => $cpu ? max(1, preg_match_all('/^processor\s*:/m', $cpu)) : null,
        ];
    }

    // Galat aplikasi lima menit terakhir, dihitung dari stempel waktu di log,
    // jadi tidak perlu mengingat letak terakhir. Hanya ekor log yang dibaca.
    public function galat(): int
    {
        $berkas = storage_path('logs/laravel-'.now()->toDateString().'.log');
        if (! is_file($berkas)) {
            $berkas = storage_path('logs/laravel.log');
        }
        if (! is_file($berkas)) {
            return 0;
        }

        $tangan = fopen($berkas, 'r');
        fseek($tangan, max(0, filesize($berkas) - 1024 * 1024));
        $ekor = stream_get_contents($tangan);
        fclose($tangan);

        preg_match_all('/^\[(\d{4}-\d\d-\d\d \d\d:\d\d:\d\d)\] \w+\.(?:ERROR|CRITICAL|ALERT|EMERGENCY):/m', $ekor, $cocok);
        $batas = now()->subMinutes(5)->format('Y-m-d H:i:s');

        return count(array_filter($cocok[1], fn (string $waktu) => $waktu >= $batas));
    }

    // Kode masalah ke kalimatnya. Kosong berarti sehat.
    public static function masalah(array $a): array
    {
        $masalah = [];

        if ($a['disk_persen'] !== null && $a['disk_persen'] < self::DISK_PERSEN) {
            $masalah['disk'] = "Disk tinggal {$a['disk_persen']}% ({$a['disk_gb']} GB).";
        }
        if ($a['ram_persen'] !== null && $a['ram_persen'] < self::RAM_PERSEN) {
            $masalah['ram'] = "RAM tinggal {$a['ram_persen']}%.";
        }
        if ($a['beban'] !== null && $a['inti'] && $a['beban'] > 2 * $a['inti']) {
            $masalah['cpu'] = "CPU sangat sibuk, beban {$a['beban']} untuk {$a['inti']} inti.";
        }
        if (! $a['database']) {
            $masalah['database'] = 'Database tidak bisa dihubungi.';
        }
        if ($a['penjadwal_menit'] === null || $a['penjadwal_menit'] > self::PENJADWAL_MENIT) {
            $masalah['penjadwal'] = $a['penjadwal_menit'] === null
                ? 'Penjadwal belum pernah jalan.'
                : "Penjadwal berhenti sejak {$a['penjadwal_menit']} menit lalu. Ruang yang lewat waktunya tidak tertutup sendiri.";
        }
        if (config('services.telegram.pantau_cadangan')
            && ($a['cadangan_jam'] === null || $a['cadangan_jam'] > self::CADANGAN_JAM)) {
            $masalah['cadangan'] = $a['cadangan_jam'] === null
                ? 'Belum ada cadangan yang tercatat berhasil.'
                : "Cadangan terakhir berhasil {$a['cadangan_jam']} jam lalu.";
        }
        if ($a['galat'] > self::GALAT_LIMA_MENIT) {
            $masalah['galat'] = "{$a['galat']} galat aplikasi dalam 5 menit terakhir. Lihat storage/logs.";
        }

        return $masalah;
    }

    public static function laporan(array $a): string
    {
        $baris = [
            'Disk: '.($a['disk_persen'] ?? '?')."% kosong ({$a['disk_gb']} GB)",
            'RAM: '.($a['ram_persen'] === null ? 'tidak terbaca' : "{$a['ram_persen']}% kosong"),
            'CPU: '.($a['beban'] === null ? 'tidak terbaca' : "beban {$a['beban']} untuk {$a['inti']} inti"),
            'Database: '.($a['database'] ? 'hidup' : 'MATI'),
            'Penjadwal: '.($a['penjadwal_menit'] === null ? 'belum pernah jalan' : "{$a['penjadwal_menit']} menit lalu"),
            'Cadangan: '.match (true) {
                ! config('services.telegram.pantau_cadangan') => 'tidak diperiksa',
                $a['cadangan_jam'] === null => 'belum tercatat',
                default => "{$a['cadangan_jam']} jam lalu",
            },
            "Galat 5 menit: {$a['galat']}",
            'Ruang berjalan: '.($a['ruang_berjalan'] ?? '?'),
        ];

        $masalah = self::masalah($a);

        return implode("\n", [self::judul(), $masalah ? count($masalah).' masalah' : 'Sehat', '', ...$baris]);
    }

    public static function judul(): string
    {
        return 'Server '.(parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'ujian');
    }

    // Baca, ubah, tulis dalam satu kunci berkas. Alamat Telegram dan pemantau
    // tiap lima menit sama sama menulisnya, dan tanpa kunci perintah YA yang
    // datang di tengah putaran pemantau bisa tertimpa.
    public static function ubahCatatan(callable $ubah): mixed
    {
        $tangan = fopen(self::berkasCatatan(), 'c+');
        flock($tangan, LOCK_EX);

        $catatan = json_decode(stream_get_contents($tangan) ?: '[]', true) ?: [];
        $hasil = $ubah($catatan);

        ftruncate($tangan, 0);
        rewind($tangan);
        fwrite($tangan, json_encode($catatan));
        fflush($tangan);
        flock($tangan, LOCK_UN);
        fclose($tangan);

        return $hasil;
    }
}
