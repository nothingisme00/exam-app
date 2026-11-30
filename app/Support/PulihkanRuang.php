<?php

namespace App\Support;

use App\Models\SesiUjian;
use Illuminate\Support\Facades\DB;

// Tombol Pulihkan ruang milik operator, keputusan pemilik produk 30 November
// 2026. Kejadiannya: guru salah memilih ruang lewat link pengawas, membuka
// sesinya, lalu menutupnya, dan guru yang seharusnya mengawasi tidak bisa
// masuk lagi. Ruangnya masih dipegang guru yang salah dan ruang yang ditutup
// hilang dari link bersama.
//
// Tiga bentuk, menurut keadaan ruangnya:
// ulang: ditutup dan belum ada siswa yang mulai. Kembali ke Belum dibuka,
//        daftar hadirnya dicentang lagi oleh pengawas yang benar.
// buka_lagi: ditutup dan sudah ada siswa yang mulai. Dibuka lagi lewat
//        BukaRuang dengan daftar hadir lama, sama dengan Buka lagi.
// lepas: belum ditutup. Hanya pengawasnya yang dilepas, token tetap.
class PulihkanRuang
{
    public const PESAN_LEWAT = 'Jam ujian ruang ini sudah selesai. Pakai jadwal susulan.';

    // Null berarti tidak ada yang bisa dipulihkan. Ruang yang belum dikerjakan
    // dan jamnya sudah lewat tidak diulang, karena siswanya ditahan
    // PesertaUjianAktif::masihBisaMulai dan tidak bisa mulai lagi.
    public static function mode(SesiUjian $sesi, bool $sudahDikerjakan): ?string
    {
        return match (true) {
            $sesi->status !== 'ditutup' => 'lepas',
            $sudahDikerjakan => 'buka_lagi',
            now()->lte($sesi->jadwal_selesai) => 'ulang',
            default => null,
        };
    }

    // Mengembalikan kabar untuk back()->with(...). Ruang ulangan harian tidak
    // dilepas pengawasnya, karena pengawasnya gurunya sendiri, sama dengan
    // SesiController::link.
    public static function pulihkan(SesiUjian $sesi, bool $kosongkanPengawas = true): array
    {
        $ulangan = $sesi->adalahUlangan();

        return DB::transaction(function () use ($sesi, $kosongkanPengawas, $ulangan) {
            $sesi = SesiUjian::whereKey($sesi->id)->lockForUpdate()->firstOrFail();
            $mode = self::mode($sesi, $sesi->sudahDikerjakan());

            if ($mode === null) {
                return ['pesan' => self::PESAN_LEWAT];
            }

            $nama = $sesi->pengawas?->nama;
            $lepas = $kosongkanPengawas && ! $ulangan && $nama !== null;

            if ($mode === 'lepas' && ! $lepas) {
                return ['pesan' => $ulangan ? 'Ruang ulangan harian dijaga gurunya sendiri.' : 'Ruang ini belum dipegang pengawas.'];
            }

            if ($mode === 'ulang') {
                $sesi->forceFill(['status' => 'terjadwal', 'token' => null, 'token_dibuka_pada' => null]);

                // Centang guru yang salah tidak boleh terbawa. Tanda terlambat
                // dan izin dari rumah juga, sama dengan jadwal yang ditutup
                // lalu disimpan ulang operator.
                $sesi->peserta()->update(['hadir' => false, 'sampai_jam_sesi' => false, 'dari_rumah' => false]);
            }

            // Sama dengan Lepas di link bersama. Kunci link per ruang tidak
            // disentuh, jadi link yang sama bisa dipakai pengawas yang benar.
            if ($lepas) {
                $sesi->forceFill(['pengawas_id' => null, 'perangkat_pengawas' => null]);
            }

            $sesi->save();

            if ($mode === 'buka_lagi') {
                BukaRuang::buka($sesi);
            }

            $dilepas = $lepas ? ' Pengawas '.$nama.' dilepas.' : '';

            return ['berhasil' => match ($mode) {
                'ulang' => $sesi->ruangan.' kembali ke Belum dibuka.'.$dilepas.' Daftar hadir dicentang lagi.',
                'buka_lagi' => $sesi->ruangan.' dibuka lagi. Tulis token barunya di papan tulis.'.$dilepas,
                'lepas' => 'Pengawas '.$nama.' dilepas dari '.$sesi->ruangan.'.',
            }];
        });
    }
}
