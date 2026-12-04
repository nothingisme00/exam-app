<?php

namespace App\Support;

use App\Models\Kelas;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use Illuminate\Support\Collection;

// Kelas yang duduk di tiap ruang, beserta nomor bagian kalau kelasnya dibagi
// ke beberapa ruang. Satu pintu untuk absen pengawas dan link pengawas
// bersama, supaya pengawas membaca X LAYKES A (2) di HP sama dengan di kertas.
// Link pengawas ikut 4 Desember 2026, karena bagian kedua X LAYKES A duduk di
// ruang bernama X LAYKES B dan pengawasnya tidak tahu harus memilih yang mana.
class KelasRuang
{
    // [sesi_id => [['nama', 'bagian', 'tingkat', 'siswa', 'dari', 'sampai'], ...]]
    // urut nama kelas. Peserta boleh dikirim pemanggil yang sudah memuatnya,
    // dikelompokkan per sesi_id dengan siswa.kelas dan paket.
    public static function untuk(Collection $sesi, ?Collection $peserta = null): array
    {
        $peserta ??= self::peserta($sesi);

        // Tiap siswa berkelas: ruang, jam mulai, dan kelasnya di tahun ajaran
        // sesi itu. Siswa tanpa kelas tidak ikut.
        $duduk = $sesi
            ->filter(fn (SesiUjian $satu) => $peserta->has($satu->id))
            ->flatMap(fn (SesiUjian $satu) => $peserta[$satu->id]->map(function (PesertaUjian $siswa) use ($satu) {
                $kelas = $siswa->siswa->kelas->firstWhere('tahun_ajaran_id', $satu->tahun_ajaran_id);

                return $kelas ? [
                    'sesi' => $satu->id,
                    'ruang' => $satu->ruangan,
                    'mulai' => $satu->jadwal_mulai->format('H:i'),
                    'paket' => $siswa->paket_id,
                    'kelas' => $kelas,
                    'siswa' => $siswa->siswa_id,
                ] : null;
            }))
            ->filter()
            ->values();

        $absen = AbsenKelas::nomor($duduk->map(fn (array $satu) => $satu['kelas']->id));
        $nomor = fn (array $satu) => $absen[$satu['kelas']->id][$satu['siswa']] ?? null;

        // Kelas yang dibagi lewat Bagi kelas ditandai (1), (2), keputusan
        // pemilik produk 1 Desember 2026. Dibagi berarti siswa satu kelas
        // mengerjakan ujian yang sama (paket yang sama) di lebih dari satu ruang
        // pada jam yang sama. Siswa yang pindah ruang karena mapel lain,
        // misalnya Agama Kristen, tidak membuat kelasnya bertanda. Dulu itu
        // ikut, dan ruang XI LAYKES A tertulis XI LAYKES A (2) karena siswa
        // Kristen dengan absen kecil duduk di ruang lain.
        //
        // Nomor bagian per kelas per jam. Bagian yang duduk di ruang bernama
        // sama dengan kelasnya selalu (1), sisanya menurut absen terkecil
        // siswanya di ruang itu.
        $bagian = $duduk
            ->groupBy(fn (array $satu) => $satu['kelas']->id.'|'.$satu['mulai'].'|'.$satu['paket'])
            ->filter(fn (Collection $isi) => $isi->pluck('ruang')->unique()->count() > 1)
            ->flatten(1)
            ->groupBy(fn (array $satu) => $satu['kelas']->id.'|'.$satu['mulai'])
            ->map(fn (Collection $isi) => $isi
                ->groupBy('ruang')
                ->map(fn (Collection $diRuang, int|string $nama) => [
                    strcasecmp(trim((string) $nama), trim($diRuang->first()['kelas']->nama)) !== 0,
                    $diRuang->min(fn (array $satu) => $nomor($satu) ?? PHP_INT_MAX),
                ])
                ->sort()
                ->keys()
                ->flip()
                ->map(fn (int $letak) => $letak + 1)
                ->all())
            ->all();

        // Kelas hanya ditulis di ruang tempat operator menaruhnya, keputusan
        // pemilik produk 1 Desember 2026. Ujian utama kelas di satu jam adalah
        // paket yang dikerjakan paling sedikit seperempat siswanya di jam itu,
        // misalnya Agama Islam. Siswa Kristen yang ujian di ruang lain tidak
        // membuat kelasnya tertulis di sana. Ruang yang isinya hanya siswa
        // seperti itu tetap menulis kelas mereka, supaya kolomnya tidak kosong.
        $utama = $duduk
            ->groupBy(fn (array $satu) => $satu['kelas']->id.'|'.$satu['mulai'])
            ->map(fn (Collection $isi) => $isi->countBy('paket')->filter(fn (int $jumlah) => $jumlah * 4 >= $isi->count())->keys()->all());

        return $sesi->mapWithKeys(function (SesiUjian $satu) use ($duduk, $bagian, $utama, $nomor) {
            $mulai = $satu->jadwal_mulai->format('H:i');
            $diRuang = $duduk->where('sesi', $satu->id);
            $ditempatkan = $diRuang->filter(fn (array $siswa) => in_array($siswa['paket'], $utama[$siswa['kelas']->id.'|'.$mulai]));

            return [$satu->id => ($ditempatkan->isEmpty() ? $diRuang : $ditempatkan)
                ->groupBy(fn (array $siswa) => $siswa['kelas']->id)
                ->map(function (Collection $siswa) use ($bagian, $mulai, $satu, $nomor) {
                    /** @var Kelas $kelas */
                    $kelas = $siswa->first()['kelas'];
                    $absen = $siswa->map($nomor)->filter();

                    return [
                        'nama' => $kelas->nama,
                        'bagian' => $bagian[$kelas->id.'|'.$mulai][$satu->ruangan] ?? null,
                        'tingkat' => $kelas->tingkat,
                        'siswa' => $siswa->count(),
                        'dari' => $absen->min(),
                        'sampai' => $absen->max(),
                    ];
                })
                ->sort(fn (array $a, array $b) => UrutKelas::banding($a['nama'], $b['nama']))
                ->values()
                ->all()];
        })->all();
    }

    private static function peserta(Collection $sesi): Collection
    {
        return PesertaUjian::whereIn('sesi_id', $sesi->pluck('id'))
            ->with([
                'siswa:id',
                'siswa.kelas' => fn ($kelas) => $kelas->whereIn('tahun_ajaran_id', $sesi->pluck('tahun_ajaran_id')->unique()),
            ])
            ->get(['id', 'sesi_id', 'siswa_id', 'paket_id'])
            ->groupBy('sesi_id');
    }
}
