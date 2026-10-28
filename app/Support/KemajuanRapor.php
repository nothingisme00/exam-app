<?php

namespace App\Support;

use App\Models\BukuNilai;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Keadaan buku nilai tiap kelas, dipakai layar rapor wali kelas dan papan
// rapor operator supaya keduanya tidak berbeda pendapat (PRD 7.11).
final class KemajuanRapor
{
    // Per kelas: buku beserta keadaannya, dan mapel yang belum dipegang guru.
    // Belum dipegang dibaca dari data yang sudah ada, yaitu mapel yang punya
    // paket ujian untuk kelas itu di tahun ajarannya tetapi belum punya buku.
    // Dua query untuk berapapun kelasnya.
    public static function untuk(Collection $kelas): array
    {
        $ids = $kelas->pluck('id');

        $buku = BukuNilai::whereIn('kelas_id', $ids)
            ->with(['mapel:id,kode,nama,jurusan', 'guru:id,nama'])
            ->get();

        $paket = DB::table('paket_kelas as pk')
            ->join('paket_ujian as p', 'p.id', '=', 'pk.paket_id')
            ->join('kelas as k', 'k.id', '=', 'pk.kelas_id')
            ->join('mapel as m', 'm.id', '=', 'p.mapel_id')
            ->whereIn('pk.kelas_id', $ids)
            ->whereColumn('p.tahun_ajaran_id', 'k.tahun_ajaran_id')
            ->distinct()
            ->get(['pk.kelas_id', 'p.mapel_id', 'm.nama']);

        return $kelas->mapWithKeys(function ($satu) use ($buku, $paket) {
            $milik = $buku->where('kelas_id', $satu->id);

            return [$satu->id => [
                'buku' => $milik->sortBy(fn (BukuNilai $b) => $b->mapel->kode)
                    ->map(fn (BukuNilai $b) => [
                        'id' => $b->id,
                        'mapel' => $b->mapel->nama,
                        'kode' => $b->mapel->kode,
                        'jurusan' => $b->mapel->jurusan,
                        'guru' => $b->guru?->nama,
                        'tengah' => $b->dikirim_tengah_pada !== null,
                        'akhir' => $b->dikirim_akhir_pada !== null,
                    ])->values()->all(),
                'belum_dipegang' => $paket->where('kelas_id', $satu->id)
                    ->whereNotIn('mapel_id', $milik->pluck('mapel_id'))
                    ->pluck('nama')->unique()->sort()->values()->all(),
            ]];
        })->all();
    }

    // Rapor yang beredar tidak boleh bolong. Buku yang dilepas operator ikut
    // menahan sampai diambil guru dan dikirim lagi.
    public static function alasanBelumBisaCetak(array $kemajuan, string $jenis): ?string
    {
        if ($kemajuan['belum_dipegang']) {
            return 'Mapel '.implode(', ', $kemajuan['belum_dipegang']).' belum dipegang guru.';
        }

        if (! $kemajuan['buku']) {
            return 'Belum ada buku nilai di kelas ini.';
        }

        $belum = collect($kemajuan['buku'])->where($jenis, false)->count();

        return $belum ? $belum.' mapel belum dikirim.' : null;
    }
}
