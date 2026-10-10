<?php

namespace App\Support;

use App\Models\SesiUjian;
use Illuminate\Support\Facades\DB;

// Satu pintu membuka ruang ujian, dipakai tombol Buka sesi milik pengawas dan
// operator, Buka lagi, dan Buka kembali di ruang yang sudah ditutup.
class BukaRuang
{
    // Mengembalikan false kalau ruangnya sudah dibuka lebih dulu. Sesinya
    // dibaca ulang dengan kunci baris, karena operator dari kantor dan pengawas
    // di ruang bisa menekan hampir bersamaan, dan dulu yang kedua menerbitkan
    // token kedua sehingga token di papan tulis tidak berlaku.
    //
    // Daftar hadir hanya diisi saat ruangnya masih terjadwal. Ruang yang dibuka
    // lagi memakai daftar lama, supaya siswa yang tidak datang tetap tidak bisa
    // masuk lewat token baru. Siswa yang sudah mulai tidak disentuh.
    public static function buka(SesiUjian $sesi, array $tidakHadir = []): bool
    {
        return DB::transaction(function () use ($sesi, $tidakHadir) {
            $terkini = SesiUjian::whereKey($sesi->id)->lockForUpdate()->firstOrFail();

            if ($terkini->token !== null) {
                return false;
            }

            if ($terkini->status === 'terjadwal') {
                $belumMasuk = fn () => $terkini->peserta()->where('status', 'belum_masuk');

                $belumMasuk()->whereNotIn('id', $tidakHadir)->update(['hadir' => true]);
                $belumMasuk()->whereIn('id', $tidakHadir)->update(['hadir' => false]);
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
