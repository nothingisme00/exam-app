<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Langganan;
use App\Models\PaketLangganan;
use App\Models\Sekolah;
use App\Support\JejakSuperadminPencatat;
use App\Support\Pengaturan;
use App\Support\PerpanjangLangganan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

// Riwayat dan perpanjangan langganan satu sekolah.
class LanggananController extends Controller
{
    // Yang jatuh tempo lebih dulu berada di atas, karena itu satu satunya
    // alasan layar ini dibuka di hari biasa.
    public function index(): Response
    {
        $ambang = Pengaturan::angka('ambang_peringatan_hari');

        $sekolah = Sekolah::whereNull('diarsipkan_pada')
            ->orderByRaw('berlangganan_sampai NULLS FIRST')
            ->get()
            ->map(fn (Sekolah $satu) => [
                'id' => $satu->id,
                'nama' => $satu->nama,
                'berlaku_sampai' => $satu->berlangganan_sampai?->translatedFormat('j F Y'),
                'sisa_hari' => $satu->berlangganan_sampai
                    ? (int) now()->startOfDay()->diffInDays($satu->berlangganan_sampai, false)
                    : null,
            ])
            ->filter(fn (array $satu) => $satu['sisa_hari'] === null || $satu['sisa_hari'] <= $ambang)
            ->values();

        return Inertia::render('Superadmin/Langganan', [
            'jatuhTempo' => $sekolah,
            'pemasukan' => $this->pemasukan(),
        ]);
    }

    public function store(Request $request, Sekolah $sekolah): RedirectResponse
    {
        $isian = $request->validate([
            'paket_id' => ['nullable', 'integer', 'exists:paket_langganan,id'],
            'nama_paket' => ['nullable', 'string', 'max:60'],
            'lama_bulan' => ['nullable', 'integer', 'min:1', 'max:60'],
            'harga' => ['nullable', 'integer', 'min:0'],
            'dibayar_pada' => ['nullable', 'date'],
            'cara_bayar' => ['nullable', 'string', 'max:40'],
            'catatan' => ['nullable', 'string'],
        ], [], [
            'paket_id' => 'paket',
            'lama_bulan' => 'lama berlangganan',
            'dibayar_pada' => 'tanggal pembayaran',
            'cara_bayar' => 'cara pembayaran',
        ]);

        $paket = $isian['paket_id'] ? PaketLangganan::find($isian['paket_id']) : null;

        $langganan = PerpanjangLangganan::tambah($sekolah, $paket, $request->user(), $isian);

        JejakSuperadminPencatat::catat(
            $request,
            'langganan_ditambah',
            "Langganan {$langganan->nama_paket} sampai {$langganan->sampai->translatedFormat('j F Y')}.",
            $sekolah,
        );

        return back()->with('berhasil', 'Langganan sudah diperpanjang sampai '
            .$langganan->sampai->translatedFormat('j F Y').'.');
    }

    // Periode yang salah ketik harus bisa dibatalkan, kalau tidak satu salah
    // klik akan menempel selamanya di riwayat pembayaran.
    public function destroy(Request $request, Sekolah $sekolah, Langganan $langganan): RedirectResponse
    {
        abort_unless($langganan->sekolah_id === $sekolah->id, 404);

        $langganan->delete();

        $sekolah->update([
            'berlangganan_sampai' => $sekolah->langganan()->max('sampai'),
        ]);

        JejakSuperadminPencatat::catat(
            $request,
            'langganan_dibatalkan',
            "Periode {$langganan->nama_paket} dibatalkan.",
            $sekolah,
        );

        return back()->with('berhasil', 'Periode itu sudah dibatalkan.');
    }

    // Dihitung dari tanggal pembayaran, bukan tanggal periode, karena yang
    // dicari adalah uang yang benar benar masuk bulan itu.
    private function pemasukan(): array
    {
        return Langganan::query()
            ->whereNotNull('dibayar_pada')
            ->where('dibayar_pada', '>=', now()->subMonths(11)->startOfMonth())
            ->get(['dibayar_pada', 'harga'])
            ->groupBy(fn (Langganan $satu) => $satu->dibayar_pada->format('Y-m'))
            ->map(fn ($kumpulan, $bulan) => [
                'bulan' => $bulan,
                'terbaca' => $kumpulan->first()->dibayar_pada->translatedFormat('F Y'),
                'jumlah' => (int) $kumpulan->sum('harga'),
                'banyak' => $kumpulan->count(),
            ])
            ->sortKeys()
            ->values()
            ->all();
    }
}
