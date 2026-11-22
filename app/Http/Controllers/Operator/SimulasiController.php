<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Sekolah;
use App\Support\HapusSekolah;
use App\Support\SimulasiSekolah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

// Bagian Simulasi di Pengaturan. Sekolah latihan selalu dibaca dari sekolah
// operator yang masuk, tidak pernah dari kiriman, jadi tidak ada jalan ke
// latihan sekolah lain.
//
// Operator latihan ditolak di semua aksi, kalau tidak ia membuat latihan di
// dalam latihan.
class SimulasiController extends Controller
{
    // Menu sendiri di Data induk sejak 22 November 2026, dulu bagian
    // Pengaturan.
    public function index(Request $request): Response
    {
        $latihan = $this->induk($request)->latihan()->first();

        return Inertia::render('Operator/Simulasi', [
            'latihan' => $latihan ? SimulasiSekolah::ringkasan($latihan) : null,
            'paling' => SimulasiSekolah::SISWA_PALING_BANYAK,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $induk = $this->induk($request);

        if ($induk->latihan()->exists()) {
            return back()->with('pesan', 'Simulasi sudah ada. Pakai Ulangi ujian untuk memulai lagi.');
        }

        $isian = $request->validate([
            'jumlah_siswa' => [
                'required', 'integer', 'between:'.($request->boolean('dua_ruang') ? 2 : 1).','.SimulasiSekolah::SISWA_PALING_BANYAK,
            ],
            'dua_ruang' => ['boolean'],
            ...$this->aturanUjian(),
        ], [
            ...$this->pesan(),
            'jumlah_siswa.between' => $request->boolean('dua_ruang')
                ? 'Dua ruang butuh 2 sampai '.SimulasiSekolah::SISWA_PALING_BANYAK.' siswa.'
                : 'Jumlah siswa 1 sampai '.SimulasiSekolah::SISWA_PALING_BANYAK.'.',
        ], ['jumlah_siswa' => 'jumlah siswa']);

        SimulasiSekolah::siapkan(
            $induk,
            (int) $isian['jumlah_siswa'],
            $request->boolean('dua_ruang'),
            (int) $isian['durasi_menit'],
            Carbon::parse($isian['jadwal_mulai']),
        );

        return back()->with('berhasil', 'Simulasi siap.');
    }

    public function ulangi(Request $request): RedirectResponse
    {
        $latihan = $this->latihan($request);
        $isian = $request->validate($this->aturanUjian(), $this->pesan());

        SimulasiSekolah::ulangi($latihan, (int) $isian['durasi_menit'], Carbon::parse($isian['jadwal_mulai']));

        return back()->with('berhasil', 'Ujian latihan dimulai dari awal.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        HapusSekolah::hapus($this->latihan($request));

        return back()->with('berhasil', 'Simulasi sudah dihapus.');
    }

    // Satu kelas sekali cetak, sama dengan kartu sungguhan. Bawaannya kelas
    // pertama.
    public function kartu(Request $request): View
    {
        $latihan = $this->latihan($request);

        $kelas = Kelas::where('sekolah_id', $latihan->id)
            ->when($request->query('kelas'), fn ($isi, $id) => $isi->whereKey($id))
            ->orderBy('nama')
            ->firstOrFail();

        return KartuController::tampilkan($request, $kelas, $latihan);
    }

    private function induk(Request $request): Sekolah
    {
        $sekolah = $request->user()->sekolah;

        abort_if($sekolah->latihan_untuk_id !== null, 404);

        return $sekolah;
    }

    private function latihan(Request $request): Sekolah
    {
        return $this->induk($request)->latihan()->first() ?? abort(404);
    }

    private function aturanUjian(): array
    {
        return [
            'durasi_menit' => ['required', 'integer', 'between:'.SimulasiSekolah::DURASI_PALING_SEDIKIT.','.SimulasiSekolah::DURASI_PALING_LAMA],
            'jadwal_mulai' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    private function pesan(): array
    {
        return [
            'jadwal_mulai.after_or_equal' => 'Jam mulai paling cepat hari ini.',
            'durasi_menit.required' => 'Tulis durasinya.',
            'durasi_menit.integer' => 'Durasi '.SimulasiSekolah::DURASI_PALING_SEDIKIT.' sampai '.SimulasiSekolah::DURASI_PALING_LAMA.' menit.',
            'durasi_menit.between' => 'Durasi '.SimulasiSekolah::DURASI_PALING_SEDIKIT.' sampai '.SimulasiSekolah::DURASI_PALING_LAMA.' menit.',
        ];
    }
}
