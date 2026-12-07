<?php

namespace App\Support;

use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use Illuminate\Support\Facades\DB;

// Memindah siswa yang sedang mengerjakan ke ruang lain yang sedang berjalan,
// operator saja, keputusan pemilik produk 3 Desember 2026. Fuad tercatat di
// jadwal yang namanya mirip ruang gabungan XII TLM + XII DKV, jadi tidak
// muncul di papan pengawas ruang itu.
//
// Cukup mengganti sesi_id. Sesudah mulai, PesertaUjianAktif hanya mencocokkan
// token_sesi, tidak pernah token ruang, dan jawaban, nilai, serta waktu
// menempel di kepesertaan. Jadi HP siswa tetap mengirim tanpa token baru.
class PindahRuang
{
    // Ruang yang bisa dituju, teman sekelas paling atas, lalu yang berisi
    // ujian yang sama. Token ikut supaya operator bisa mencocokkannya dengan
    // papan pengawas.
    public static function pilihan(PesertaUjian $peserta): array
    {
        $asal = $peserta->sesi;

        $ruang = UrutKelas::ruang(self::calon($asal)->with('pengawas:id,nama')->get());

        if ($ruang->isEmpty()) {
            return [];
        }

        $kelasId = $peserta->siswa->kelas()->where('kelas.tahun_ajaran_id', $asal->tahun_ajaran_id)->value('kelas.id');

        $isi = PesertaUjian::whereIn('peserta_ujian.sesi_id', $ruang->pluck('id'))
            ->join('paket_ujian as p', 'p.id', '=', 'peserta_ujian.paket_id')
            ->join('mapel as m', 'm.id', '=', 'p.mapel_id')
            ->leftJoin('anggota_kelas as ak', function ($join) use ($kelasId) {
                $join->on('ak.siswa_id', '=', 'peserta_ujian.siswa_id')->where('ak.kelas_id', $kelasId ?? 0);
            })
            ->get(['peserta_ujian.sesi_id', 'peserta_ujian.paket_id', 'm.nama as mapel', 'ak.kelas_id'])
            ->groupBy('sesi_id');

        return $ruang
            ->map(function (SesiUjian $sesi) use ($isi, $peserta) {
                $siswa = $isi->get($sesi->id, collect());

                return [
                    'id' => $sesi->id,
                    'ruangan' => $sesi->ruangan,
                    'jam' => $sesi->jadwal_mulai->format('H:i').' - '.$sesi->jadwal_selesai->format('H:i'),
                    'token' => $sesi->token,
                    'mapel' => $siswa->pluck('mapel')->unique()->sort()->values()->all(),
                    'siswa' => $siswa->count(),
                    'pengawas' => $sesi->pengawas?->nama,
                    'kelas_sama' => $siswa->whereNotNull('kelas_id')->isNotEmpty(),
                    'ujian_sama' => $siswa->contains('paket_id', $peserta->paket_id),
                ];
            })
            ->sortBy([fn ($a, $b) => $b['kelas_sama'] <=> $a['kelas_sama'], fn ($a, $b) => $b['ujian_sama'] <=> $a['ujian_sama']])
            ->values()
            ->all();
    }

    // Kalimat penolakan, atau null kalau boleh dipindah.
    public static function alasan(PesertaUjian $peserta, SesiUjian $tujuan): ?string
    {
        if ($peserta->status !== 'mengerjakan') {
            return 'Hanya siswa yang sedang mengerjakan yang bisa dipindah ruang.';
        }

        if ($peserta->paket->adalahUlangan()) {
            return 'Siswa ulangan harian tidak bisa dipindah ruang.';
        }

        if (! self::calon($peserta->sesi)->whereKey($tujuan->id)->exists()) {
            return 'Ruang '.$tujuan->ruangan.' tidak sedang berjalan.';
        }

        if ($tujuan->peserta()->where('siswa_id', $peserta->siswa_id)->exists()) {
            return $peserta->siswa->nama.' sudah tercatat di ruang '.$tujuan->ruangan.'.';
        }

        return JadwalSiswa::sibuk([$peserta->siswa_id], $tujuan->jadwal_mulai, $tujuan->jadwal_selesai, kecualiSesi: $peserta->sesi_id);
    }

    // Kedua ruang dikunci lebih dulu urut nomor, baru baris siswanya, sama
    // dengan TutupSesi::tutup yang mengunci ruang lalu siswa.
    public static function pindah(PesertaUjian $peserta, SesiUjian $tujuan): ?string
    {
        return DB::transaction(function () use ($peserta, $tujuan) {
            SesiUjian::whereKey([$peserta->sesi_id, $tujuan->id])->orderBy('id')->lockForUpdate()->get();

            $peserta = PesertaUjian::whereKey($peserta->id)->lockForUpdate()->firstOrFail();
            $tujuan->refresh();

            $alasan = self::alasan($peserta, $tujuan);

            if ($alasan === null) {
                // Ujian berikutnya siswa ini di jadwal susulan yang sama ikut
                // pindah, supaya tetap berurutan di satu ruang. Lihat
                // UjianBeruntun.
                PesertaUjian::where('sesi_id', $peserta->sesi_id)
                    ->where('siswa_id', $peserta->siswa_id)
                    ->where('id', '>', $peserta->id)
                    ->where('status', 'belum_masuk')
                    ->update(['sesi_id' => $tujuan->id]);

                $peserta->forceFill(['sesi_id' => $tujuan->id])->save();
            }

            return $alasan;
        });
    }

    // Ruang lain di tahun ajaran yang sama yang sedang berjalan dan sudah
    // lewat jam mulainya, karena PesertaUjianAktif menolak siswa di ruang
    // yang jam mulainya belum tiba. Ruang ulangan harian milik gurunya.
    private static function calon(SesiUjian $asal)
    {
        return SesiUjian::where('tahun_ajaran_id', $asal->tahun_ajaran_id)
            ->whereKeyNot($asal->id)
            ->where('status', 'berjalan')
            ->where('jadwal_mulai', '<=', now())
            ->bukanUlangan();
    }
}
