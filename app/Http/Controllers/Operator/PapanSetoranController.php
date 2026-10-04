<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\PaketUjian;
use App\Models\PeriodeSetoran;
use App\Models\TahunAjaran;
use App\Support\SetoranSoal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

// Papan pantau pengumpulan soal. Daftar tagihannya dihitung dari target
// paket yang diisi operator. Paket tanpa target tidak ditagih.
// Tenggatnya satu untuk seluruh guru per jenis ujian.
class PapanSetoranController extends Controller
{
    public function index(Request $request): Response
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);
        $tagihan = $tahun ? SetoranSoal::tagihan($tahun) : [];

        // Semua tenggat, bukan yang pertama saja. Tabelnya menyimpan satu baris
        // per jenis ujian, dan sekolah yang mengisi UTS dan UAS dulu hanya
        // melihat salah satunya.
        $periode = $tahun
            ? PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)
                ->orderBy('jenis_ujian')
                ->get()
                ->map(fn (PeriodeSetoran $satu) => [
                    'jenis_ujian' => $satu->jenis_ujian,
                    'tenggat' => $satu->tenggat->format('Y-m-d'),
                    'tenggat_terbaca' => $satu->tenggat->translatedFormat('j F Y'),
                    'sisa_hari' => (int) now()->startOfDay()->diffInDays($satu->tenggat, false),
                ])
                ->all()
            : [];

        return Inertia::render('Operator/PapanSetoran', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'periode' => $periode,
            'jenisUjian' => PaketUjian::JENIS_UJIAN,
            'tagihan' => $tagihan,
            'ringkasan' => self::ringkasan($tagihan),
        ]);
    }

    // Angka yang duduk di atas tabel. Semuanya bisa ditindaklanjuti dari
    // barisnya sendiri, jadi tiap angka ikut menyaring tabel saat diklik.
    private static function ringkasan(array $tagihan): array
    {
        $belum = array_filter($tagihan, fn ($satu) => $satu['status'] !== 'sudah');

        $perJenis = [];

        foreach ($tagihan as $satu) {
            $jenis = $satu['jenis_ujian'];
            $perJenis[$jenis] ??= ['jenis_ujian' => $jenis, 'sudah' => 0, 'semua' => 0];
            $perJenis[$jenis]['semua']++;
            $perJenis[$jenis]['sudah'] += $satu['status'] === 'sudah' ? 1 : 0;
        }

        ksort($perJenis);

        return [
            'sudah' => count($tagihan) - count($belum),
            'semua' => count($tagihan),
            'guru_belum' => count(array_unique(array_column($belum, 'guru_id'))),
            'soal_terkumpul' => array_sum(array_map(
                fn ($satu) => min($satu['jumlah_soal'], $satu['minimal']),
                $tagihan,
            )),
            'soal_target' => array_sum(array_column($tagihan, 'minimal')),
            'per_jenis' => array_values($perJenis),
        ];
    }

    public function simpan(Request $request): RedirectResponse
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        abort_if($tahun === null, 409, 'Belum ada tahun ajaran yang dipakai.');

        $isian = $request->validate([
            'jenis_ujian' => ['required', Rule::in(PaketUjian::JENIS_UJIAN)],
            'tenggat' => ['required', 'date'],
        ], [
            'tenggat.required' => 'Tetapkan tanggal batas pengumpulan soal.',
        ], [
            'jenis_ujian' => 'jenis ujian',
            'tenggat' => 'tenggat',
        ]);

        // Target soal sekarang ditulis per paket oleh operator, jadi kolom
        // jumlah_soal_min tidak lagi diisi dari sini.
        PeriodeSetoran::updateOrCreate(
            ['tahun_ajaran_id' => $tahun->id, 'jenis_ujian' => $isian['jenis_ujian']],
            ['tenggat' => $isian['tenggat']],
        );

        return back()->with('berhasil', 'Tenggat pengumpulan soal sudah ditetapkan.');
    }
}
