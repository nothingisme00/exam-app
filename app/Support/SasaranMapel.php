<?php

namespace App\Support;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Pengguna;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Siapa yang ikut satu mapel, keputusan pemilik produk 13 November 2026. Satu
// kelas boleh berisi beberapa jurusan (X TLM/DKV/SPA), jadi jurusan dan agama
// dicatat di tiap siswa. Mapel umum untuk seluruh kelas, mapel jurusan dan
// mapel agama hanya untuk siswa yang isinya sama persis. Paket, jadwal, buku
// nilai, dan rapor membaca aturan ini dari sini saja.
class SasaranMapel
{
    public const AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu'];

    // Ejaan yang lazim ditulis operator di Excel, dirapikan ke ejaan daftar.
    private const EJAAN = ['budha' => 'Buddha', 'konghucu' => 'Khonghucu', 'kong hu cu' => 'Khonghucu', 'protestan' => 'Kristen'];

    public static function agama(?string $tulisan): ?string
    {
        $kecil = mb_strtolower(trim((string) $tulisan));

        foreach (self::AGAMA as $satu) {
            if (mb_strtolower($satu) === $kecil) {
                return $satu;
            }
        }

        return self::EJAAN[$kecil] ?? null;
    }

    // Untuk tulisan yang tidak dikenal agama(), dipakai impor siswa dan mapel.
    public static function pesanAgama(string $tulisan): string
    {
        return 'agama '.$tulisan.' tidak ada di daftar, tulis '
            .implode(', ', array_slice(self::AGAMA, 0, -1)).', atau '.array_slice(self::AGAMA, -1)[0];
    }

    // Kueri siswa apa saja, misalnya $kelas->siswa(), yang kolom pengguna-nya
    // bisa disaring.
    public static function saring($kueri, Mapel $mapel)
    {
        return $kueri
            ->when($mapel->jurusan !== null, fn ($q) => $q->where('pengguna.jurusan', $mapel->jurusan))
            ->when($mapel->agama !== null, fn ($q) => $q->where('pengguna.agama', $mapel->agama));
    }

    // Untuk siswa yang sudah dimuat, misalnya baris rapor.
    public static function berlaku(Mapel $mapel, Pengguna $siswa): bool
    {
        return ($mapel->jurusan === null || $mapel->jurusan === $siswa->jurusan)
            && ($mapel->agama === null || $mapel->agama === $siswa->agama);
    }

    // Satu query untuk semua kelas: jumlah siswa, lalu berapa siswa tiap
    // jurusan dan tiap agama. Layar memakainya untuk menyebut "12 siswa DKV"
    // dan menyembunyikan kelas yang tidak punya siswa yang cocok.
    public static function ringkasKelas(iterable $kelasIds): array
    {
        $ids = collect($kelasIds)->all();
        $hasil = [];

        foreach ($ids as $id) {
            $hasil[$id] = ['jumlah' => 0, 'jurusan' => [], 'agama' => []];
        }

        if ($ids === []) {
            return $hasil;
        }

        $baris = DB::table('anggota_kelas as ak')
            ->join('pengguna as p', 'p.id', '=', 'ak.siswa_id')
            ->whereIn('ak.kelas_id', $ids)
            ->groupBy('ak.kelas_id', 'p.jurusan', 'p.agama')
            ->orderBy('p.jurusan')
            ->orderBy('p.agama')
            ->get(['ak.kelas_id', 'p.jurusan', 'p.agama', DB::raw('count(*) as jumlah')]);

        foreach ($baris as $satu) {
            $kelas = &$hasil[$satu->kelas_id];
            $kelas['jumlah'] += $satu->jumlah;

            foreach (['jurusan', 'agama'] as $kolom) {
                if ($satu->$kolom !== null) {
                    $kelas[$kolom][$satu->$kolom] = ($kelas[$kolom][$satu->$kolom] ?? 0) + $satu->jumlah;
                }
            }

            unset($kelas);
        }

        foreach ($hasil as &$kelas) {
            ksort($kelas['jurusan']);
            ksort($kelas['agama']);
        }

        return $hasil;
    }

    // Berapa siswa satu kelas yang ikut mapel itu, dari hasil ringkasKelas.
    public static function jumlahCocok(array $ringkas, Mapel $mapel): int
    {
        if ($mapel->jurusan !== null) {
            return $ringkas['jurusan'][$mapel->jurusan] ?? 0;
        }

        if ($mapel->agama !== null) {
            return $ringkas['agama'][$mapel->agama] ?? 0;
        }

        return $ringkas['jumlah'];
    }

    // Jumlah siswa sasaran tiap paket, [paket_id => jumlah], satu query untuk
    // semua paket. Paketnya wajib sudah memuat kelas dan mapel beserta
    // jurusan dan agamanya. Dipakai Setoran soal dan beranda operator untuk
    // menghitung kertas yang dihemat.
    public static function jumlahSiswaPaket(Collection $paket): array
    {
        $ringkas = self::ringkasKelas($paket->flatMap(fn ($satu) => $satu->kelas->pluck('id'))->unique()->values());

        return $paket->mapWithKeys(fn ($satu) => [
            $satu->id => $satu->kelas->sum(fn (Kelas $kelas) => self::jumlahCocok($ringkas[$kelas->id], $satu->mapel)),
        ])->all();
    }

    // Pilihan jurusan di formulir mapel dan template: jurusan siswa ditambah
    // jurusan kelas, karena siswa lama mungkin belum punya jurusan sendiri.
    public static function jurusanSekolah(int $sekolahId): Collection
    {
        return Pengguna::where('sekolah_id', $sekolahId)->whereNotNull('jurusan')->distinct()->pluck('jurusan')
            ->merge(Kelas::where('sekolah_id', $sekolahId)->whereNotNull('jurusan')->distinct()->pluck('jurusan'))
            ->unique()
            ->sort(fn ($a, $b) => strcmp($a, $b))
            ->values();
    }
}
