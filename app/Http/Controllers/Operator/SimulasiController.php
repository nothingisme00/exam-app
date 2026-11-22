<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Sekolah;
use App\Support\HapusSekolah;
use App\Support\SimulasiSekolah;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Menu Simulasi. Sekolah latihan selalu dibaca dari sekolah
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
        $induk = $this->induk($request);
        $latihan = $induk->latihan()->first();

        return Inertia::render('Operator/Simulasi', [
            'latihan' => $latihan ? SimulasiSekolah::ringkasan($latihan) : null,
            'pilihanKelas' => $latihan ? [] : $this->kelasAsli($induk)
                ->whereHas('siswa')
                ->withCount('siswa')
                ->orderBy('nama')
                ->get()
                ->map(fn (Kelas $kelas) => [
                    'id' => $kelas->id,
                    'nama' => $kelas->nama,
                    'jumlah_siswa' => $kelas->siswa_count,
                ]),
            'paling' => SimulasiSekolah::SISWA_PALING_BANYAK,
        ]);
    }

    // Siswa disalin dari kelas asli yang dicentang operator, keputusan
    // pemilik produk 22 November 2026. Kelasnya hanya dari sekolah operator
    // sendiri di tahun ajaran aktif.
    public function store(Request $request): RedirectResponse
    {
        $induk = $this->induk($request);

        if ($induk->latihan()->exists()) {
            return back()->with('pesan', 'Simulasi sudah ada. Pakai Ulangi ujian untuk memulai lagi.');
        }

        $isian = $request->validate([
            'kelas_ids' => ['required', 'array'],
            'kelas_ids.*' => ['integer', 'distinct'],
            ...$this->aturanUjian(),
        ], [
            ...$this->pesan(),
            'kelas_ids.required' => 'Pilih paling sedikit satu kelas.',
        ]);

        $kelas = $this->kelasAsli($induk)->whereKey($isian['kelas_ids'])->withCount('siswa')->get();

        // Kelas sekolah lain dan kelas tahun lalu tidak ikut terbaca, jadi
        // jumlahnya kurang dari kiriman.
        foreach ($isian['kelas_ids'] as $urut => $id) {
            if (! $kelas->contains('id', $id)) {
                throw ValidationException::withMessages(["kelas_ids.{$urut}" => 'Kelas ini tidak ada di tahun ajaran aktif.']);
            }
        }

        if ($kelas->sum('siswa_count') === 0) {
            throw ValidationException::withMessages(['kelas_ids' => 'Kelas yang dipilih belum punya siswa.']);
        }

        if ($kelas->sum('siswa_count') > SimulasiSekolah::SISWA_PALING_BANYAK) {
            throw ValidationException::withMessages([
                'kelas_ids' => 'Paling banyak '.SimulasiSekolah::SISWA_PALING_BANYAK.' siswa. Kurangi kelasnya.',
            ]);
        }

        // Akun latihan dibuat satu per satu lewat bcrypt, sama dengan impor siswa.
        set_time_limit(0);

        SimulasiSekolah::siapkan(
            $induk,
            $kelas->sortBy('nama')->values(),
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

    // Satu kelas sekali cetak, atau semua kelas lewat ?kelas=semua, sama
    // dengan kartu sungguhan. Bawaannya kelas pertama.
    public function kartu(Request $request): View
    {
        $latihan = $this->latihan($request);

        if ($request->query('kelas') === 'semua') {
            return KartuController::tampilkan($request, KartuController::kelasBersiswa($latihan), $latihan);
        }

        $kelas = Kelas::where('sekolah_id', $latihan->id)
            ->when($request->query('kelas'), fn ($isi, $id) => $isi->whereKey($id))
            ->orderBy('nama')
            ->firstOrFail();

        return KartuController::tampilkan($request, collect([$kelas]), $latihan);
    }

    private function induk(Request $request): Sekolah
    {
        $sekolah = $request->user()->sekolah;

        abort_if($sekolah->latihan_untuk_id !== null, 404);

        return $sekolah;
    }

    private function kelasAsli(Sekolah $induk): Builder
    {
        return Kelas::where('sekolah_id', $induk->id)->whereRelation('tahunAjaran', 'aktif', true);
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
