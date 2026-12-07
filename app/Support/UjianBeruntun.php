<?php

namespace App\Support;

use App\Models\PesertaUjian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

// SATU PINTU urutan ujian satu siswa di satu jadwal, keputusan pemilik produk
// 7 Desember 2026. Jadwal susulan menaruh siswa yang bolong beberapa ujian di
// satu ruang dengan satu token, satu baris per ujian, dan ia mengerjakannya
// satu per satu menurut urutan id. Dipakai pintu masuk mesin ujian, beranda
// siswa, papan pantau, dan Buka kembali, supaya keempatnya sepakat.
//
// Antre: masih ada baris sebelumnya yang belum dikumpulkan, jadi belum boleh
// dimulai. Lanjutan: semua baris sebelumnya sudah dikumpulkan, jadi boleh
// dimulai tanpa token, karena siswa sudah terbukti di ruangan saat memulai
// ujian pertamanya.
class UjianBeruntun
{
    // Dari baris lain siswa itu di jadwal yang sama yang id-nya lebih kecil,
    // kalau sudah dimuat. Tanpa query.
    public static function baca(Collection $sebelumnya): array
    {
        return [
            'antre' => $sebelumnya->contains(fn (PesertaUjian $satu) => $satu->status !== 'dikumpulkan'),
            'lanjutan' => $sebelumnya->isNotEmpty()
                && $sebelumnya->every(fn (PesertaUjian $satu) => $satu->status === 'dikumpulkan'),
        ];
    }

    public static function untuk(PesertaUjian $peserta): array
    {
        return self::baca(self::sebelumnya($peserta)->get());
    }

    public static function sebelumnya(PesertaUjian $peserta): Builder
    {
        return PesertaUjian::where('sesi_id', $peserta->sesi_id)
            ->where('siswa_id', $peserta->siswa_id)
            ->where('id', '<', $peserta->id);
    }

    // Baris berikutnya yang belum dimulai, untuk diberi tanda hadir begitu
    // baris ini dikumpulkan.
    public static function berikutnya(PesertaUjian $peserta): ?PesertaUjian
    {
        return PesertaUjian::where('sesi_id', $peserta->sesi_id)
            ->where('siswa_id', $peserta->siswa_id)
            ->where('id', '>', $peserta->id)
            ->where('status', 'belum_masuk')
            ->orderBy('id')
            ->first();
    }

    // Siswa yang sedang mengerjakan ujian lain di jadwal yang sama. Buka
    // kembali menolaknya, supaya dua ujian tidak berjalan bersamaan.
    public static function adaYangDikerjakan(PesertaUjian $peserta): bool
    {
        return PesertaUjian::where('sesi_id', $peserta->sesi_id)
            ->where('siswa_id', $peserta->siswa_id)
            ->whereKeyNot($peserta->id)
            ->where('status', 'mengerjakan')
            ->exists();
    }
}
