<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\PaketLangganan;
use App\Models\Sekolah;
use App\Support\PembayaranGateway;
use App\Support\PerpanjangLangganan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

// Sekolah membayar langganannya sendiri lewat payment gateway, keputusan
// pemilik produk 13 Oktober 2026. Pencatatan tangan oleh superadmin tetap ada
// untuk sekolah yang transfer biasa.
class LanggananController extends Controller
{
    // Sengaja di luar middleware langganan. Sekolah yang masanya sudah habis
    // justru yang paling perlu membayar.
    public function bayar(Request $request): Response|RedirectResponse
    {
        // Sekolah latihan tidak pernah ditagih. Operator latihan bisa membuka
        // Pengaturan, dan tagihan untuk sekolah tiruan akan sampai ke Tripay.
        abort_if($request->user()->sekolah->latihan_untuk_id !== null, 404);

        $isian = $request->validate([
            'metode' => ['required', Rule::in(array_keys(PembayaranGateway::METODE))],
            'surel' => ['required', 'email', 'max:150'],
        ], [], ['metode' => 'cara bayar', 'surel' => 'surel']);

        $sekolah = $request->user()->sekolah;

        if (! PerpanjangLangganan::ringkasan($sekolah)['bisa_bayar']) {
            return back()->with('pesan', 'Hubungi pengelola aplikasi untuk memperpanjang.');
        }

        try {
            $alamat = PembayaranGateway::buatTagihan($sekolah, $isian['metode'], $isian['surel']);
        } catch (ConnectionException) {
            $alamat = null;
        }

        return $alamat
            ? Inertia::location($alamat)
            : back()->with('pesan', 'Tagihan belum bisa dibuat. Coba lagi beberapa menit lagi.');
    }

    // Dipanggil Tripay, bukan orang, jadi tanpa akun dan tanpa CSRF. Selalu
    // dibalas berhasil kalau tanda tangannya sah, supaya Tripay tidak
    // mengulang kabar yang memang sengaja diabaikan.
    public function kabar(Request $request): JsonResponse
    {
        // Kabar Tripay hanya beberapa ratus byte. Alamat ini terbuka tanpa
        // akun, jadi kiriman besar ditolak sebelum dibaca.
        abort_if(strlen($request->getContent()) > 16384, 413);

        $kabar = $request->json();

        // Dicatat, karena private key yang salah setel membuat pembayaran
        // sungguhan ditolak di sini tanpa ada yang tahu. Rujukannya dipotong,
        // supaya kabar palsu tidak bisa membengkakkan log.
        if (! PembayaranGateway::kabarSah($request)) {
            $rujukan = $kabar->all()['merchant_ref'] ?? null;

            Log::warning('Kabar Tripay ditolak, tanda tangan tidak cocok.', [
                'ip' => $request->ip(),
                'merchant_ref' => is_string($rujukan) ? Str::limit($rujukan, 64, '') : null,
            ]);

            abort(403);
        }

        if ($kabar->get('status') === 'PAID'
            && preg_match('/^L-(\d+)-(\d+)-/', (string) $kabar->get('merchant_ref'), $cocok)
            && ($sekolah = Sekolah::find($cocok[1]))) {
            try {
                // Sekolah yang diarsipkan tetap dicatat, karena uangnya sudah masuk.
                // ponytail: harga dicatat dari paket saat kabar tiba. Kalau
                // superadmin mengubah harga selagi tagihan menunggu, riwayatnya
                // menulis harga baru. Baca amount_received kalau itu terjadi.
                PerpanjangLangganan::tambah($sekolah, PaketLangganan::find($cocok[2]), null, [
                    'dibayar_pada' => Carbon::createFromTimestamp((int) $kabar->get('paid_at', time()), config('app.timezone'))->toDateString(),
                    'cara_bayar' => Str::limit((string) $kabar->get('payment_method', 'Tripay'), 40, ''),
                    'catatan' => 'Dibayar lewat Tripay '.$kabar->get('reference'),
                    'referensi_bayar' => $kabar->get('reference'),
                ]);
            } catch (UniqueConstraintViolationException) {
                // Kabar yang sama datang lagi. Periodenya sudah tercatat.
            }
        }

        return response()->json(['success' => true]);
    }
}
