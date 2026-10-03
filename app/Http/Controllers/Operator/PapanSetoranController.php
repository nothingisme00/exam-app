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
        $periode = $tahun ? PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)->first() : null;
        $tagihan = $tahun ? SetoranSoal::tagihan($tahun) : [];

        return Inertia::render('Operator/PapanSetoran', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'periode' => $periode ? [
                'id' => $periode->id,
                'jenis_ujian' => $periode->jenis_ujian,
                'tenggat' => $periode->tenggat->format('Y-m-d'),
                'tenggat_terbaca' => $periode->tenggat->translatedFormat('j F Y'),
                'sisa_hari' => (int) now()->startOfDay()->diffInDays($periode->tenggat, false),
            ] : null,
            'jenisUjian' => PaketUjian::JENIS_UJIAN,
            'tagihan' => $tagihan,
            'ringkasan' => [
                'sudah' => count(array_filter($tagihan, fn ($satu) => $satu['status'] === 'sudah')),
                'semua' => count($tagihan),
            ],
        ]);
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
