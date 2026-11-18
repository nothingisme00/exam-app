<?php

namespace App\Support;

use App\Casts\BigintArray;
use App\Models\PesertaUjian;
use App\Models\PilihanSoal;
use Illuminate\Support\Facades\DB;

// Menerima perubahan dari perangkat. Perangkat yang menang, karena jawaban
// terbaru pasti ada di sana, tetapi hanya untuk soal yang memang ada di paket
// siswa itu dan hanya kalau nomor versinya lebih baru.
//
// Alamat ini dipanggil tiap 5 sampai 10 detik oleh ribuan perangkat, dan saat waktu
// habis satu kiriman bisa membawa seluruh soal. Karena itu jumlah query tidak
// boleh ikut naik bersama jumlah soal: satu query untuk pilihan yang sah dan
// satu tulisan untuk semua jawaban.
class PenerimaJawaban
{
    // Satu jawaban esai yang diketik di HP realistisnya di bawah dua ribu
    // huruf, jadi batas ini sangat longgar. Gunanya menahan kiriman buatan
    // yang menempel berpuluh megabita, karena jawaban.teks di database tidak
    // dibatasi apapun.
    //
    // Dipotong, bukan ditolak, mengikuti aturan yang sama dengan pilihan palsu
    // di bawah. Perangkat yang ditolak akan mengulang selamanya, dan layar
    // siswa dilarang menyebut kegagalan.
    public const BATAS_TEKS = 5000;

    public static function terapkan(PesertaUjian $peserta, array $perubahan): array
    {
        // Perangkat menyimpan jawaban per soal, jadi kiriman sah tidak pernah
        // mengulang satu soal. Kiriman buatan yang mengulangnya ratusan kali
        // dipangkas jadi satu per soal, yaitu yang versinya paling tinggi.
        $perubahan = collect($perubahan)
            ->filter(fn ($satu) => is_array($satu))
            ->sortBy(fn ($satu) => (int) ($satu['versi_lokal'] ?? 0))
            ->keyBy(fn ($satu) => (int) ($satu['soal_id'] ?? 0));

        // Kiriman kosong adalah kabar dari HP yang sedang diam, sekitar
        // semenit sekali per siswa. Tidak perlu mencari soalnya.
        if ($perubahan->isEmpty()) {
            return [];
        }

        $idSoal = $peserta->soalDikerjakan()->pluck('soal.id')->all();
        $perubahan = $perubahan->filter(fn ($satu, int $soalId) => in_array($soalId, $idSoal, true));

        if ($perubahan->isEmpty()) {
            return [];
        }

        $pemilik = self::pemilikPilihan($perubahan->all());
        $sekarang = now();

        $baris = $perubahan->map(fn (array $satu, int $soalId) => [
            'peserta_id' => $peserta->id,
            'soal_id' => $soalId,
            'pilihan_ids' => BigintArray::teks(self::pilihanSah($soalId, $satu['pilihan_ids'] ?? [], $pemilik)),
            'teks' => isset($satu['teks']) ? mb_substr((string) $satu['teks'], 0, self::BATAS_TEKS) : null,
            'ragu' => (bool) ($satu['ragu'] ?? false),
            'versi_lokal' => (int) ($satu['versi_lokal'] ?? 0),
            'diperbarui_pada' => $sekarang,
        ])->values()->all();

        // Kiriman yang kalah baru diabaikan oleh database sendiri, di dalam
        // satu pernyataan. Kalau diperiksa dulu lalu ditulis, kiriman sinkron
        // yang masih di jalan bisa menimpa jawaban lebih baru yang baru saja
        // dibawa Kumpulkan dari perangkat yang sama.
        DB::table('jawaban')->upsert(
            $baris,
            ['peserta_id', 'soal_id'],
            collect(['pilihan_ids', 'teks', 'ragu', 'versi_lokal', 'diperbarui_pada'])
                ->mapWithKeys(fn (string $kolom) => [$kolom => DB::raw(
                    "case when excluded.versi_lokal >= jawaban.versi_lokal then excluded.{$kolom} else jawaban.{$kolom} end"
                )])
                ->all(),
        );

        // Ikut disebut diterima walaupun diabaikan karena kalah baru, supaya
        // perangkat mengosongkan antriannya dan tidak mengirim ulang
        // selamanya.
        return $perubahan->keys()->all();
    }

    // Apakah kiriman membawa jawaban yang versinya lebih baru dari yang
    // tersimpan, artinya jawaban itu belum pernah sampai ke server. Kiriman
    // ulang perangkat sendiri sesudah konfirmasinya hilang selalu membawa
    // versi yang sudah tersimpan.
    public static function adaYangBelumTersimpan(PesertaUjian $peserta, array $perubahan): bool
    {
        $dikirim = collect($perubahan)
            ->filter(fn ($satu) => is_array($satu))
            ->groupBy(fn ($satu) => (int) ($satu['soal_id'] ?? 0))
            ->map(fn ($kelompok) => $kelompok->max(fn ($satu) => (int) ($satu['versi_lokal'] ?? 0)));

        if ($dikirim->isEmpty()) {
            return false;
        }

        $idSoal = $peserta->soalDikerjakan()->pluck('soal.id')->all();
        $tersimpan = $peserta->jawaban()->pluck('versi_lokal', 'soal_id');

        return $dikirim->contains(fn (int $versi, int $soalId) => in_array($soalId, $idSoal, true)
            && $versi > ($tersimpan[$soalId] ?? PHP_INT_MIN));
    }

    // Nomor pilihan yang dikirim beserta soal pemiliknya, dalam satu query
    // untuk seluruh kiriman.
    private static function pemilikPilihan(array $perubahan): array
    {
        $dikirim = collect($perubahan)
            ->flatMap(fn (array $satu) => is_array($satu['pilihan_ids'] ?? null) ? $satu['pilihan_ids'] : [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($dikirim === []) {
            return [];
        }

        return PilihanSoal::whereIn('soal_id', array_keys($perubahan))
            ->whereIn('id', $dikirim)
            ->pluck('soal_id', 'id')
            ->all();
    }

    // Penangkal pemalsuan lewat alat pengembang. Nomor pilihan yang bukan
    // milik soal itu dibuang tanpa ribut.
    private static function pilihanSah(int $soalId, mixed $dikirim, array $pemilik): array
    {
        if (! is_array($dikirim)) {
            return [];
        }

        return collect($dikirim)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => ($pemilik[$id] ?? null) === $soalId)
            ->unique()
            ->values()
            ->all();
    }
}
