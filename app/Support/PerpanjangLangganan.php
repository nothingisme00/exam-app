<?php

namespace App\Support;

use App\Models\Langganan;
use App\Models\PaketLangganan;
use App\Models\Pengguna;
use App\Models\Sekolah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Satu pintu untuk tanggal berlaku langganan. Sejak 13 Oktober 2026 tanggal
// itu hanya berubah lewat riwayat di sini: masa awal sekolah baru, periode
// yang dibayar, dan pembatalan periode. Isian tanggal yang ditulis langsung
// sudah dibuang, karena formulir yang dibuka sebelum kabar Tripay tiba
// menimpa perpanjangannya.
//
// Periode baru menyambung dari akhir periode yang masih berjalan, bukan
// menimpanya. Sekolah yang membayar lebih awal tidak boleh kehilangan sisa
// hari yang sudah dibayarnya.
//
// Kolom sekolah.berlangganan_sampai tetap dipakai sebagai tanggal berlaku
// yang sesungguhnya, karena middleware langganan membacanya di setiap
// permintaan dan tidak boleh menghitung ulang riwayat tiap kali.
class PerpanjangLangganan
{
    public static function tambah(
        Sekolah $sekolah,
        ?PaketLangganan $paket,
        ?Pengguna $pencatat,
        array $isian = [],
    ): Langganan {
        $namaPaket = $paket?->nama ?? ($isian['nama_paket'] ?? 'Lainnya');
        $lamaBulan = $paket?->lama_bulan ?? (int) ($isian['lama_bulan'] ?? 12);
        $harga = $paket?->harga ?? (int) ($isian['harga'] ?? 0);

        return DB::transaction(function () use ($sekolah, $paket, $pencatat, $isian, $namaPaket, $lamaBulan, $harga) {
            // Dibaca ulang dan dikunci. Dua pembayaran yang tiba bersamaan,
            // misalnya kabar gateway dan catatan tangan superadmin, dulu sama
            // sama menyambung dari tanggal lama dan satu periode hilang.
            $terkunci = Sekolah::lockForUpdate()->findOrFail($sekolah->id);
            $mulai = self::mulaiBerikutnya($terkunci);

            $langganan = Langganan::create([
                'sekolah_id' => $sekolah->id,
                'paket_id' => $paket?->id,
                'nama_paket' => $namaPaket,
                'mulai' => $mulai->toDateString(),
                'sampai' => self::akhir($mulai, $lamaBulan)->toDateString(),
                'harga' => $harga,
                'dibayar_pada' => $isian['dibayar_pada'] ?? null,
                'cara_bayar' => $isian['cara_bayar'] ?? null,
                'catatan' => $isian['catatan'] ?? null,
                // Kosong kalau dicatat sendiri oleh kabar payment gateway.
                'dicatat_oleh' => $pencatat?->id,
                'referensi_bayar' => $isian['referensi_bayar'] ?? null,
            ]);

            $terkunci->update([
                'berlangganan_sampai' => $langganan->sampai->toDateString(),
                'paket_id' => $paket?->id ?? $terkunci->paket_id,
            ]);
            $sekolah->setRawAttributes($terkunci->getAttributes(), true);

            return $langganan;
        });
    }

    // Masa awal sekolah baru, sampai tanggal yang ditulis superadmin saat
    // mendaftarkannya. Gratis, jadi tidak masuk pemasukan.
    public static function awal(Sekolah $sekolah, string $sampai, Pengguna $pencatat): Langganan
    {
        $langganan = Langganan::create([
            'sekolah_id' => $sekolah->id,
            'nama_paket' => 'Masa awal',
            'mulai' => now()->toDateString(),
            'sampai' => $sampai,
            'harga' => 0,
            'dicatat_oleh' => $pencatat->id,
        ]);

        $sekolah->update(['berlangganan_sampai' => $sampai]);

        return $langganan;
    }

    // Tanggal berlaku kalau sekolah itu membayar sekarang. Dipakai pilihan
    // paket di layar superadmin, dengan hitungan yang sama persis dengan tambah.
    public static function sampaiBerikutnya(Sekolah $sekolah, int $lamaBulan): Carbon
    {
        return self::akhir(self::mulaiBerikutnya($sekolah), $lamaBulan);
    }

    // Hanya periode terakhir yang dicatat tangan. Periode di tengah riwayat
    // membuat periode sesudahnya menyambung dari tanggal yang tidak ada, dan
    // periode dari gateway sudah dibayar sungguhan.
    public static function alasanTolakBatal(Langganan $langganan): ?string
    {
        if ($langganan->referensi_bayar !== null) {
            return 'Pembayaran lewat Tripay tidak bisa dibatalkan.';
        }

        $terakhir = Langganan::where('sekolah_id', $langganan->sekolah_id)
            ->orderByDesc('sampai')->orderByDesc('id')->value('id');

        return $terakhir === $langganan->id ? null : 'Hanya periode terakhir yang bisa dibatalkan.';
    }

    // Tanggal berlaku mundur ke periode sebelumnya. Kalau tidak ada lagi,
    // berakhir sehari sebelum periode itu mulai, bukan jadi tanpa batas.
    public static function batalkan(Langganan $langganan): void
    {
        DB::transaction(function () use ($langganan) {
            $sekolah = Sekolah::lockForUpdate()->findOrFail($langganan->sekolah_id);
            $langganan->delete();

            $sekolah->update([
                'berlangganan_sampai' => Langganan::where('sekolah_id', $sekolah->id)->max('sampai')
                    ?? $langganan->mulai->copy()->subDay()->toDateString(),
            ]);
        });
    }

    // Kartu Langganan di Pengaturan dan pita pengingat di beranda operator.
    // Paket yang tidak ditawarkan lagi tetap bisa dibayar sekolah lamanya.
    public static function ringkasan(Sekolah $sekolah): array
    {
        $paket = $sekolah->paket;

        return [
            'berlaku_sampai' => $sekolah->berlangganan_sampai?->translatedFormat('j F Y'),
            'sisa_hari' => $sekolah->berlangganan_sampai
                ? (int) now()->startOfDay()->diffInDays($sekolah->berlangganan_sampai, false)
                : null,
            'ambang_hari' => Pengaturan::angka('ambang_peringatan_hari'),
            'paket' => $paket ? [
                'nama' => $paket->nama,
                'harga' => $paket->harga,
                'lama_bulan' => $paket->lama_bulan,
            ] : null,
            'bisa_bayar' => $paket !== null && $paket->harga > 0 && PembayaranGateway::siap(),
            'metode' => PembayaranGateway::METODE,
            'kontak' => Pengaturan::ambil('kontak_bantuan'),
        ];
    }

    private static function akhir(Carbon $mulai, int $lamaBulan): Carbon
    {
        return $mulai->copy()->addMonths($lamaBulan)->subDay();
    }

    // Kalau langganannya masih berjalan, periode baru mulai sehari sesudah
    // periode lama berakhir. Kalau sudah lewat, mulai hari ini, karena hari
    // hari yang terlewat tidak perlu ikut dibayar.
    private static function mulaiBerikutnya(Sekolah $sekolah): Carbon
    {
        $akhir = $sekolah->berlangganan_sampai;

        return $akhir !== null && $akhir->copy()->endOfDay()->isFuture()
            ? $akhir->copy()->startOfDay()->addDay()
            : now()->startOfDay();
    }
}
