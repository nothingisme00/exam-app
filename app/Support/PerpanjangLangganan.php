<?php

namespace App\Support;

use App\Models\Langganan;
use App\Models\PaketLangganan;
use App\Models\Pengguna;
use App\Models\Sekolah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Satu pintu untuk menambah periode berlangganan.
//
// Aturannya satu kalimat. Periode baru menyambung dari akhir periode yang
// masih berjalan, bukan menimpanya. Sekolah yang membayar lebih awal tidak
// boleh kehilangan sisa hari yang sudah dibayarnya.
//
// Kolom sekolah.berlangganan_sampai tetap dipakai sebagai tanggal berlaku
// yang sesungguhnya, karena middleware langganan membacanya di setiap
// permintaan dan tidak boleh menghitung ulang riwayat tiap kali.
class PerpanjangLangganan
{
    public static function tambah(
        Sekolah $sekolah,
        ?PaketLangganan $paket,
        Pengguna $pencatat,
        array $isian = [],
    ): Langganan {
        $namaPaket = $paket?->nama ?? ($isian['nama_paket'] ?? 'Lainnya');
        $lamaBulan = $paket?->lama_bulan ?? (int) ($isian['lama_bulan'] ?? 12);
        $harga = $paket?->harga ?? (int) ($isian['harga'] ?? 0);

        $mulai = self::mulaiBerikutnya($sekolah);
        $sampai = $mulai->copy()->addMonths($lamaBulan)->subDay();

        return DB::transaction(function () use ($sekolah, $paket, $pencatat, $isian, $namaPaket, $harga, $mulai, $sampai) {
            $langganan = Langganan::create([
                'sekolah_id' => $sekolah->id,
                'paket_id' => $paket?->id,
                'nama_paket' => $namaPaket,
                'mulai' => $mulai->toDateString(),
                'sampai' => $sampai->toDateString(),
                'harga' => $harga,
                'dibayar_pada' => $isian['dibayar_pada'] ?? null,
                'cara_bayar' => $isian['cara_bayar'] ?? null,
                'catatan' => $isian['catatan'] ?? null,
                'dicatat_oleh' => $pencatat->id,
            ]);

            $sekolah->update([
                'berlangganan_sampai' => $sampai->toDateString(),
                'paket_id' => $paket?->id ?? $sekolah->paket_id,
            ]);

            return $langganan;
        });
    }

    // Kalau langganannya masih berjalan, periode baru mulai sehari sesudah
    // periode lama berakhir. Kalau sudah lewat, mulai hari ini, karena hari
    // hari yang terlewat tidak perlu ikut dibayar.
    private static function mulaiBerikutnya(Sekolah $sekolah): Carbon
    {
        $akhir = $sekolah->berlangganan_sampai;

        return $akhir !== null && $akhir->endOfDay()->isFuture()
            ? $akhir->copy()->startOfDay()->addDay()
            : now()->startOfDay();
    }
}
