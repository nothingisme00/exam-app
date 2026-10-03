<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

// Pengaturan seluruh aplikasi, disimpan sebagai pasangan kunci dan nilai.
// Bentuk ini dipilih supaya menambah satu pengaturan baru cukup menambah satu
// baris di BAWAAN, tanpa migrasi lagi.
//
// Nilainya selalu teks di database. Pembacanya yang mengubah ke angka atau
// benar salah, supaya tidak ada tebak tebakan tipe di tempat lain.
class Pengaturan
{
    public const BAWAAN = [
        'nama_aplikasi' => 'Ujian Sekolah',
        'kontak_bantuan' => '',
        'lama_langganan_bawaan_bulan' => '12',
        'ambang_peringatan_hari' => '30',
        'pengumuman' => '',
        'mode_perawatan' => '0',
        'pesan_perawatan' => 'Aplikasi sedang dirawat sebentar. Silakan coba lagi nanti.',
    ];

    private static ?array $tersimpan = null;

    public static function semua(): array
    {
        if (self::$tersimpan === null) {
            self::$tersimpan = [
                ...self::BAWAAN,
                ...DB::table('pengaturan')->pluck('nilai', 'kunci')->all(),
            ];
        }

        return self::$tersimpan;
    }

    public static function ambil(string $kunci): string
    {
        return (string) (self::semua()[$kunci] ?? '');
    }

    public static function angka(string $kunci): int
    {
        return (int) self::ambil($kunci);
    }

    public static function nyala(string $kunci): bool
    {
        return self::ambil($kunci) === '1';
    }

    public static function simpan(array $isian): void
    {
        foreach ($isian as $kunci => $nilai) {
            if (! array_key_exists($kunci, self::BAWAAN)) {
                continue;
            }

            DB::table('pengaturan')->updateOrInsert(
                ['kunci' => $kunci],
                ['nilai' => (string) $nilai, 'updated_at' => now()],
            );
        }

        self::lupakan();
    }

    // Dipanggil tes dan dipanggil sesudah menyimpan. Tanpa ini nilai lama
    // ikut terbawa di permintaan yang sama.
    public static function lupakan(): void
    {
        self::$tersimpan = null;
    }
}
