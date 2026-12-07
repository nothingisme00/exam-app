<?php

namespace App\Support;

use App\Models\Pengguna;
use App\Models\PesertaUjian;
use Illuminate\Support\Facades\DB;

// SATU PINTU menutup pengerjaan. Dipakai perangkat siswa saat menekan
// Kumpulkan, pengawas atau operator yang mengumpulkan atas nama siswa, dan
// Tutup sesi untuk siswa yang waktunya habis. Kalau penutupan ditulis di
// tiap tempat, cepat atau lambat ada jalan yang lupa menilai.
class KumpulkanPeserta
{
    public static function tutup(PesertaUjian $peserta, ?Pengguna $oleh = null): void
    {
        if ($peserta->status === 'dikumpulkan') {
            return;
        }

        // Satu transaksi. Kalau penilaian terputus, status dikumpulkan ikut
        // batal, karena penjaga di atas tidak akan pernah menilai ulang.
        // Sekaligus puluhan commit per siswa jadi satu saat waktu habis.
        DB::transaction(function () use ($peserta, $oleh) {
            // Dibaca ulang dengan kunci. Pengawas, penutup otomatis, dan HP
            // siswa bisa menutup pada detik yang sama, dan model milik
            // pemanggil bisa dibaca sebelum yang lain menyimpan. Tanpa ini
            // nilainya dihitung dua kali dan jam kumpul serta pengumpulnya
            // tertimpa yang datang belakangan.
            if (PesertaUjian::whereKey($peserta->id)->lockForUpdate()->value('status') === 'dikumpulkan') {
                $peserta->refresh();

                return;
            }

            $peserta->forceFill([
                'status' => 'dikumpulkan',
                'dikumpulkan_pada' => now(),
                'dikumpulkan_oleh_id' => $oleh?->id,
            ])->save();

            PenilaiOtomatis::hitung($peserta);

            // Ujian berikutnya siswa ini di jadwal susulan yang sama langsung
            // tercatat hadir, supaya papan pantau tidak menyebutnya Tidak
            // hadir dan ia bisa langsung mulai. Lihat UjianBeruntun.
            UjianBeruntun::berikutnya($peserta)?->forceFill([
                'hadir' => true,
                'dari_rumah' => $peserta->dari_rumah,
            ])->save();
        });
    }
}
