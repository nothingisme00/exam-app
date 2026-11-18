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

// Bagian Simulasi di Pengaturan. Sekolah latihan selalu dibaca dari sekolah
// operator yang masuk, tidak pernah dari kiriman, jadi tidak ada jalan ke
// latihan sekolah lain.
class SimulasiController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $induk = $request->user()->sekolah;

        if ($induk->latihan()->exists()) {
            return back()->with('pesan', 'Simulasi sudah ada. Pakai Ulangi ujian untuk memulai lagi.');
        }

        $isian = $request->validate([
            'jumlah_siswa' => ['required', 'integer', 'between:1,'.SimulasiSekolah::SISWA_PALING_BANYAK],
            ...$this->aturanMulai(),
        ], $this->pesan(), ['jumlah_siswa' => 'jumlah siswa']);

        SimulasiSekolah::siapkan($induk, (int) $isian['jumlah_siswa'], Carbon::parse($isian['jadwal_mulai']));

        return back()->with('berhasil', 'Simulasi siap.');
    }

    public function ulangi(Request $request): RedirectResponse
    {
        $isian = $request->validate($this->aturanMulai(), $this->pesan());

        SimulasiSekolah::ulangi($this->latihan($request), Carbon::parse($isian['jadwal_mulai']));

        return back()->with('berhasil', 'Ujian latihan dimulai dari awal.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        HapusSekolah::hapus($this->latihan($request));

        return back()->with('berhasil', 'Simulasi sudah dihapus.');
    }

    public function kartu(Request $request): View
    {
        $latihan = $this->latihan($request);

        return KartuController::tampilkan($request, Kelas::where('sekolah_id', $latihan->id)->firstOrFail(), $latihan);
    }

    private function latihan(Request $request): Sekolah
    {
        return $request->user()->sekolah->latihan()->first() ?? abort(404);
    }

    private function aturanMulai(): array
    {
        return ['jadwal_mulai' => ['required', 'date', 'after_or_equal:today']];
    }

    private function pesan(): array
    {
        return ['jadwal_mulai.after_or_equal' => 'Jam mulai paling cepat hari ini.'];
    }
}
