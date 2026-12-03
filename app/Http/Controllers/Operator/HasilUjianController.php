<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\PaketUjian;
use App\Models\TahunAjaran;
use App\Support\HasilUjian;
use App\Support\HasilUjianExcel;
use App\Support\TampilanSekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Menu Hasil ujian, keputusan pemilik produk 3 Desember 2026. Operator
// mengumpulkan nilai seluruh sekolah tanpa meminta guru satu per satu, dan
// melihat mapel mana yang belum lengkap beserta gurunya.
//
// Keduanya GET, jadi tetap jalan saat langganan habis dan layar operator
// hanya bisa dibaca. Sekolahnya selalu dari akun operator.
class HasilUjianController extends Controller
{
    public function index(Request $request): Response
    {
        $sekolah = $request->user()->sekolah;
        $tahun = TahunAjaran::aktif($sekolah->id);
        $jenisAda = $tahun ? HasilUjian::jenisAda($tahun) : [];
        $jenis = self::jenis($request, $jenisAda);
        $sebutan = TampilanSekolah::sebutan($sekolah);
        $hasil = $jenis ? HasilUjian::untuk($tahun, $jenis) : null;

        return Inertia::render('Operator/HasilUjian', [
            'adaTahunAjaran' => $tahun !== null,
            // Urut UTS lalu UAS untuk tombolnya, walaupun bawaannya yang terbaru.
            'jenis' => collect(PaketUjian::JENIS_UJIAN)
                ->intersect($jenisAda)
                ->map(fn (string $satu) => ['nilai' => $satu, 'nama' => $sebutan[$satu]])
                ->values(),
            'dipilih' => $jenis,
            'paket' => $hasil['paket'] ?? [],
            'jenjang' => $hasil['jenjang'] ?? [],
        ]);
    }

    public function unduh(Request $request): StreamedResponse|RedirectResponse
    {
        $sekolah = $request->user()->sekolah;
        $tahun = TahunAjaran::aktif($sekolah->id);
        $jenis = $tahun ? self::jenis($request, HasilUjian::jenisAda($tahun)) : null;

        if ($jenis === null) {
            return redirect('/operator/hasil')->with('pesan', 'Belum ada ujian yang disetujui di tahun ajaran ini.');
        }

        // Sekolah besar berisi puluhan paket dan ribuan baris.
        set_time_limit(0);

        $hasil = HasilUjian::untuk($tahun, $jenis, denganLeger: true);

        // Jenjang yang tidak ada di daftar dianggap semua jenjang, sama dengan
        // tab jenjang daftar hadir. Ringkasan disaring lewat jenjang paket,
        // leger lewat jenjang kelas.
        $tingkat = (int) $request->query('jenjang');
        $jenjang = null;

        if ($hasil['jenjang']->pluck('tingkat')->containsStrict($tingkat)) {
            $hasil = [
                'paket' => $hasil['paket']->where('tingkat', $tingkat)->values(),
                'jenjang' => $hasil['jenjang']->where('tingkat', $tingkat)->values(),
                'kelas' => $hasil['kelas']->where('tingkat', $tingkat)->values(),
            ];
            $jenjang = PaketUjian::namaTingkat($tingkat);
        }

        $sebutan = TampilanSekolah::sebutan($sekolah)[$jenis];
        $lembar = HasilUjianExcel::buat($sekolah, $tahun, $sebutan, $hasil);

        return response()->streamDownload(
            fn () => (new Xlsx($lembar))->save('php://output'),
            HasilUjianExcel::namaBerkas($sekolah, $tahun, $sebutan, $jenjang),
            ['content-type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    // Jenis dari alamat kalau ada paketnya, selain itu jenis paket terbaru.
    private static function jenis(Request $request, array $jenisAda): ?string
    {
        $diminta = $request->query('jenis');

        return in_array($diminta, $jenisAda, true) ? $diminta : ($jenisAda[0] ?? null);
    }
}
