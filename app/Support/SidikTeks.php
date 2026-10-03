<?php

namespace App\Support;

// Sidik jari teks soal untuk menemukan soal kembar. Perbedaan huruf besar
// kecil, spasi ganda, dan tanda baca diabaikan, karena soal yang sama sering
// diketik ulang dengan rapi berbeda.
class SidikTeks
{
    public static function dari(string $teks): string
    {
        $bersih = mb_strtolower(trim($teks));
        $bersih = preg_replace('/[^\p{L}\p{N}\s]+/u', '', $bersih);
        $bersih = preg_replace('/\s+/u', ' ', $bersih);

        return hash('sha256', trim($bersih));
    }
}
