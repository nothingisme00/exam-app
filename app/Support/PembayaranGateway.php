<?php

namespace App\Support;

use App\Models\Sekolah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

// Satu satunya tempat yang mengenal payment gateway, keputusan pemilik produk
// 13 Oktober 2026: langganan per semester dibayar sekolah lewat VA atau QRIS
// dan diperpanjang sendiri begitu lunas. Gatewaynya Tripay, karena pemilik
// produk mendaftar perorangan. Kalau kelak ganti gateway, yang diganti hanya
// kelas ini.
//
// Biaya admin dibebankan ke sekolah lewat setelan kanal di dasbor Tripay,
// jadi jumlah yang dikirim dari sini selalu harga paketnya saja.
class PembayaranGateway
{
    // ponytail: daftar tetap. Kodenya wajib dicocokkan dengan kanal yang
    // menyala di dasbor merchant sesudah mendaftar. Ambil dari
    // /merchant/payment-channel kalau kanalnya sering berganti.
    public const METODE = [
        'QRIS' => 'QRIS',
        'BRIVA' => 'BRI Virtual Account',
        'BNIVA' => 'BNI Virtual Account',
        'MANDIRIVA' => 'Mandiri Virtual Account',
        'BCAVA' => 'BCA Virtual Account',
    ];

    public static function siap(): bool
    {
        return filled(config('services.tripay.api_key'))
            && filled(config('services.tripay.private_key'))
            && filled(config('services.tripay.kode_merchant'));
    }

    // Mengembalikan alamat halaman bayar milik Tripay, yang sudah berisi nomor
    // VA atau QRIS dan cara bayarnya. Nomor sekolah dan paket ikut di
    // merchant_ref, jadi tidak perlu tabel tagihan untuk mengenali kabarnya.
    public static function buatTagihan(Sekolah $sekolah, string $metode, string $surel): ?string
    {
        $paket = $sekolah->paket;
        $referensi = "L-{$sekolah->id}-{$paket->id}-".Str::lower(Str::random(8));
        $tripay = config('services.tripay');

        $balasan = Http::withToken($tripay['api_key'])
            ->timeout(20)
            ->post($tripay['alamat'].'/transaction/create', [
                'method' => $metode,
                'merchant_ref' => $referensi,
                'amount' => $paket->harga,
                'customer_name' => $sekolah->nama,
                'customer_email' => $surel,
                'order_items' => [[
                    'sku' => 'PAKET-'.$paket->id,
                    'name' => "Langganan {$paket->nama}",
                    'price' => $paket->harga,
                    'quantity' => 1,
                ]],
                'return_url' => url('/operator/pengaturan#langganan'),
                // Dikirim per tagihan, bukan diisi sekali di dasbor, karena
                // alamat beta lewat Cloudflare Tunnel berganti tiap dinyalakan.
                'callback_url' => url('/bayar/kabar'),
                'expired_time' => now()->addDay()->timestamp,
                'signature' => hash_hmac('sha256', $tripay['kode_merchant'].$referensi.$paket->harga, $tripay['private_key']),
            ]);

        return $balasan->json('success') ? $balasan->json('data.checkout_url') : null;
    }

    // Tripay menandatangani isi mentah kabarnya dengan private key. Tanpa
    // pemeriksaan ini siapapun bisa memperpanjang langganan dengan mengirim
    // kabar palsu ke alamat itu.
    public static function kabarSah(Request $request): bool
    {
        $kunci = config('services.tripay.private_key');

        return filled($kunci)
            && $request->header('X-Callback-Event') === 'payment_status'
            && hash_equals(
                hash_hmac('sha256', $request->getContent(), $kunci),
                (string) $request->header('X-Callback-Signature'),
            );
    }
}
