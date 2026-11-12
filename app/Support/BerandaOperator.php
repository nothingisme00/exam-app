<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;

// Beranda operator berupa papan paket, keputusan pemilik produk 27 September
// 2026. Isinya hanya urusan soal: apa yang menunggu tindakan, lalu semua
// paket beserta kemajuan soalnya. Data induk cukup muncul sebagai satu pita
// kalau belum lengkap, karena tanpa mapel dan kelas guru tidak bisa membuat
// paket.
//
// Tiap angka di sini harus bisa ditindaklanjuti dari barisnya sendiri. Tidak
// ada kartu statistik yang hanya enak dilihat.
class BerandaOperator
{
    private const URUTAN_PAKET = ['kurang' => 0, 'diajukan' => 1, 'draf' => 2, 'terkunci' => 3, 'selesai' => 4];

    public static function untuk(int $sekolahId): array
    {
        $tahun = TahunAjaran::aktif($sekolahId);
        $periode = $tahun ? PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)->first() : null;
        $sisaHari = $periode ? (int) now()->startOfDay()->diffInDays($periode->tenggat, false) : null;

        $paket = $tahun ? self::paket($tahun) : collect();
        $bertarget = $paket->whereNotNull('target');

        return [
            'kurangDataInduk' => self::kurangDataInduk($sekolahId, $tahun),
            'periode' => $periode ? [
                'jenis_ujian' => $periode->jenis_ujian,
                'tenggat' => $periode->tenggat->translatedFormat('j M'),
                'sisa_hari' => $sisaHari,
            ] : null,
            'ringkasan' => [
                'terkumpul' => $bertarget->sum(fn (array $satu) => min($satu['jumlah_soal'], $satu['target'])),
                'target' => $bertarget->sum('target'),
                'jumlah_paket' => $paket->count(),
            ],
            'perluTindakan' => self::perluTindakan($paket, $sisaHari),
            'paket' => $paket
                // Pembanding sortBy menerima dua baris sekaligus. Yang hanya
                // membaca satu baris mengacak urutannya, lihat KeadaanPeserta.
                ->sortBy([
                    fn (array $a, array $b) => self::URUTAN_PAKET[self::golongan($a)] <=> self::URUTAN_PAKET[self::golongan($b)],
                    fn (array $a, array $b) => strcmp($a['nama'], $b['nama']),
                ])
                ->values()
                ->all(),
        ];
    }

    // Kalimat untuk pita peringatan, atau null kalau data induk lengkap.
    public static function kurangDataInduk(int $sekolahId, ?TahunAjaran $tahun): ?string
    {
        $kelas = $tahun ? Kelas::where('tahun_ajaran_id', $tahun->id)->pluck('id') : collect();
        $kurang = [];

        if ($tahun === null) {
            $kurang[] = 'tahun ajaran';
        }

        if (Mapel::where('sekolah_id', $sekolahId)->count() === 0) {
            $kurang[] = 'mata pelajaran';
        }

        if ($kelas->isEmpty()) {
            $kurang[] = 'kelas';
        }

        if (Pengguna::where('sekolah_id', $sekolahId)->where('peran', Peran::Guru)
            ->where('aktif', true)->count() === 0) {
            $kurang[] = 'akun guru';
        }

        if ($kelas->isEmpty() || Pengguna::where('peran', Peran::Siswa)
            ->whereHas('kelas', fn ($isi) => $isi->whereIn('kelas.id', $kelas))->count() === 0) {
            $kurang[] = 'data siswa';
        }

        return $kurang === [] ? null : 'Belum ada '.self::rangkai($kurang).'.';
    }

    private static function paket(TahunAjaran $tahun): Collection
    {
        return PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->bukanUlangan()
            ->with(['mapel:id,nama', 'pembuat:id,nama'])
            ->withCount(['soal', 'peserta'])
            ->get()
            ->map(fn (PaketUjian $paket) => [
                'id' => $paket->id,
                'nama' => $paket->nama,
                'mapel' => $paket->mapel->nama,
                'guru' => $paket->pembuat?->nama,
                'jenis_ujian' => $paket->jenis_ujian,
                'status' => $paket->status,
                'jumlah_soal' => $paket->soal_count,
                'target' => $paket->jumlah_soal_ditulis,
                'jumlah_peserta' => $paket->peserta_count,
                'dikembalikan' => $paket->status === 'draf' && $paket->catatan_panitia !== null,
            ]);
    }

    // Diurutkan menurut kegentingan. Tenggat yang sudah lewat paling atas,
    // karena tiap hari yang lewat mempersempit waktu memeriksa.
    private static function perluTindakan(Collection $paket, ?int $sisaHari): array
    {
        $tenggatLewat = $sisaHari !== null && $sisaHari < 0;

        $lewat = $paket
            ->filter(fn (array $satu) => $tenggatLewat && $satu['status'] === 'draf'
                && $satu['target'] !== null && $satu['jumlah_soal'] < $satu['target'])
            ->map(fn (array $satu) => [
                ...$satu,
                'alasan' => $satu['jumlah_soal'].'/'.$satu['target'].' soal · lewat tenggat '.(-$sisaHari).' hari',
                'tombol' => 'Lihat',
            ]);

        $diajukan = $paket
            ->where('status', 'diajukan')
            ->map(fn (array $satu) => [...$satu, 'alasan' => 'Menunggu diperiksa', 'tombol' => 'Periksa']);

        $tanpaTarget = $paket
            ->filter(fn (array $satu) => $satu['target'] === null && in_array($satu['status'], ['draf', 'diajukan'], true))
            ->map(fn (array $satu) => [...$satu, 'alasan' => 'Belum ada target soal', 'tombol' => 'Isi target']);

        return $lewat->concat($diajukan)->concat($tanpaTarget)
            ->unique('id')
            ->values()
            ->all();
    }

    private static function golongan(array $paket): string
    {
        if ($paket['status'] === 'draf' && $paket['target'] !== null && $paket['jumlah_soal'] < $paket['target']) {
            return 'kurang';
        }

        return $paket['status'];
    }

    private static function rangkai(array $kata): string
    {
        if (count($kata) === 1) {
            return $kata[0];
        }

        $akhir = array_pop($kata);

        return implode(', ', $kata).' dan '.$akhir;
    }
}
