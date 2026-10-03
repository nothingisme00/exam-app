<?php

namespace App\Support;

use App\Models\Jawaban;
use App\Models\PesertaUjian;
use App\Models\PilihanSoal;

// Menerima perubahan dari perangkat. Perangkat yang menang, karena jawaban
// terbaru pasti ada di sana, tetapi hanya untuk soal yang memang ada di paket
// siswa itu dan hanya kalau nomor versinya lebih baru.
class PenerimaJawaban
{
    public static function terapkan(PesertaUjian $peserta, array $perubahan): array
    {
        $idSoal = $peserta->soalDikerjakan()->pluck('soal.id')->all();
        $diterima = [];

        // Perangkat menyimpan jawaban per soal, jadi kiriman sah tidak pernah
        // mengulang satu soal. Kiriman buatan yang mengulangnya ratusan kali
        // dipangkas jadi satu per soal, yaitu yang versinya paling tinggi.
        $perubahan = collect($perubahan)
            ->sortBy(fn ($satu) => (int) ($satu['versi_lokal'] ?? 0))
            ->keyBy(fn ($satu) => (int) ($satu['soal_id'] ?? 0));

        foreach ($perubahan as $satu) {
            $soalId = (int) ($satu['soal_id'] ?? 0);

            if (! in_array($soalId, $idSoal, true)) {
                continue;
            }

            self::tulis($peserta, $soalId, $satu);

            // Ikut disebut diterima walaupun diabaikan karena kalah baru,
            // supaya perangkat mengosongkan antriannya dan tidak mengirim
            // ulang selamanya.
            $diterima[] = $soalId;
        }

        return array_values(array_unique($diterima));
    }

    private static function tulis(PesertaUjian $peserta, int $soalId, array $satu): void
    {
        $versi = (int) ($satu['versi_lokal'] ?? 0);

        $jawaban = Jawaban::firstOrNew(['peserta_id' => $peserta->id, 'soal_id' => $soalId]);

        if ($jawaban->exists && $jawaban->versi_lokal > $versi) {
            return;
        }

        $jawaban->fill([
            'pilihan_ids' => self::pilihanSah($soalId, $satu['pilihan_ids'] ?? []),
            'teks' => isset($satu['teks']) ? (string) $satu['teks'] : null,
            'ragu' => (bool) ($satu['ragu'] ?? false),
            'versi_lokal' => $versi,
        ])->save();
    }

    // Penangkal pemalsuan lewat alat pengembang. Nomor pilihan yang bukan
    // milik soal itu dibuang tanpa ribut.
    private static function pilihanSah(int $soalId, mixed $dikirim): array
    {
        if (! is_array($dikirim) || $dikirim === []) {
            return [];
        }

        return PilihanSoal::where('soal_id', $soalId)
            ->whereIn('id', array_map('intval', $dikirim))
            ->pluck('id')
            ->all();
    }
}
