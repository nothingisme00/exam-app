<?php

namespace App\Support;

use App\Models\Soal;
use Illuminate\Database\Eloquent\Builder;

// Soal hidup di dalam paketnya sejak bank soal dihapus 21 September 2026. Soal
// yang tidak lagi dipakai paket manapun tidak terlihat layar apapun, bahkan
// tidak di bank soal yang membaca lewat paket, jadi ia sampah yang tidak bisa
// dibereskan siapapun lagi. Lebih buruk, barisnya masih mencatat nama
// gambarnya, jadi BersihkanGambarSoal menyangka gambarnya masih dipakai lalu
// menyimpannya selamanya juga.
//
// Yang sudah pernah dijawab dibiarkan, karena jawaban.soal_id dan
// paket_soal.soal_id memakai RESTRICT dan menghapusnya ditolak database.
class SoalYatim
{
    // Soal tertentu saja, dipakai sesudah soal dikeluarkan dari paket atau
    // paketnya dihapus. Pilihan jawaban dan jawaban ikut lewat CASCADE.
    public static function bersihkan(array $idSoal): int
    {
        if ($idSoal === []) {
            return 0;
        }

        return self::yatim()->whereIn('id', $idSoal)->delete();
    }

    // Seluruh sekolah sekaligus, untuk yatim yang lahir sebelum bersihkan di
    // atas ada. Begitu pivotnya lepas, soal itu tidak lagi ditemukan lewat
    // paket manapun, jadi hanya penyapuan menyeluruh yang menemukannya.
    public static function bersihkanSemua(): int
    {
        return self::yatim()->delete();
    }

    public static function jumlah(): int
    {
        return self::yatim()->count();
    }

    private static function yatim(): Builder
    {
        return Soal::whereDoesntHave('paketUjian')->whereDoesntHave('jawaban');
    }
}
