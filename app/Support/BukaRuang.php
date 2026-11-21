<?php

namespace App\Support;

use App\Models\SesiUjian;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Satu pintu membuka ruang ujian, dipakai tombol Buka sesi milik pengawas dan
// operator, Buka lagi, dan Buka kembali di ruang yang sudah ditutup.
class BukaRuang
{
    // Buka sesi paling cepat 10 menit sebelum jam mulai, untuk pengawas maupun
    // operator, keputusan pemilik produk 21 November 2026. Dulu token bisa
    // terbit setengah jam lebih awal. Pengawas dari link tetap bisa membuka
    // papan pantau dan mencentang daftar hadir sejak 30 menit sebelumnya.
    // Hanya untuk ruang yang belum pernah dibuka. Buka lagi dan Buka kembali
    // terjadi sesudah jam mulai.
    public const MENIT_SEBELUM_MULAI = 10;

    public static function bisaDibukaMulai(SesiUjian $sesi): Carbon
    {
        return $sesi->jadwal_mulai->copy()->subMinutes(self::MENIT_SEBELUM_MULAI);
    }

    public static function belumWaktunya(SesiUjian $sesi): bool
    {
        return $sesi->status === 'terjadwal' && now()->lt(self::bisaDibukaMulai($sesi));
    }

    // Mengembalikan false kalau ruangnya sudah dibuka lebih dulu. Sesinya
    // dibaca ulang dengan kunci baris, karena operator dari kantor dan pengawas
    // di ruang bisa menekan hampir bersamaan, dan dulu yang kedua menerbitkan
    // token kedua sehingga token di papan tulis tidak berlaku.
    //
    // Daftar hadir hanya diisi saat ruangnya masih terjadwal. Yang hadir hanya
    // yang ada di $hadir, yaitu yang dicentang pengawas. Null berarti semua
    // hadir, untuk operator yang membuka langsung dari beranda. Ruang yang
    // dibuka lagi memakai daftar lama, supaya siswa yang tidak datang tetap
    // tidak bisa masuk lewat token baru. Siswa yang sudah mulai tidak disentuh.
    public static function buka(SesiUjian $sesi, ?array $hadir = null): bool
    {
        return DB::transaction(function () use ($sesi, $hadir) {
            $terkini = SesiUjian::whereKey($sesi->id)->lockForUpdate()->firstOrFail();

            if ($terkini->token !== null) {
                return false;
            }

            if ($terkini->status === 'terjadwal') {
                $belumMasuk = fn () => $terkini->peserta()->where('status', 'belum_masuk');

                if ($hadir === null) {
                    $belumMasuk()->update(['hadir' => true]);
                } else {
                    $belumMasuk()->whereIn('id', $hadir)->update(['hadir' => true]);
                    $belumMasuk()->whereNotIn('id', $hadir)->update(['hadir' => false]);
                }
            }

            $terkini->forceFill([
                'status' => 'berjalan',
                'token' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
                'token_dibuka_pada' => now(),
            ])->save();

            $sesi->setRawAttributes($terkini->getAttributes(), true);

            return true;
        });
    }
}
