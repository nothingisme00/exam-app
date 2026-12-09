<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\BuatSimulasiRequest;
use App\Http\Requests\Operator\PulihkanRuangSimulasiRequest;
use App\Http\Requests\Operator\UlangiSimulasiRequest;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Support\HapusSekolah;
use App\Support\PulihkanRuang;
use App\Support\SimulasiSekolah;
use App\Support\TampilanSekolah;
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

        // Tab Gladi menyegar latihan saja tiap 30 detik, jadi yang lain
        // dibungkus fungsi supaya tidak ikut dihitung. Laporan baru dibaca
        // saat tabnya dibuka. 28 November 2026.
        return Inertia::render('Operator/Simulasi', [
            'latihan' => fn () => $latihan ? SimulasiSekolah::ringkasan($latihan) : null,
            'laporan' => Inertia::optional(fn () => $latihan ? SimulasiSekolah::laporan($latihan) : null),
            'pilihanKelas' => fn () => $latihan ? [] : $this->kelasAsli($induk)
                ->whereHas('siswa')
                ->withCount('siswa')
                // Dikelompokkan per jenjang di layar, permintaan pemilik
                // produk 28 November 2026.
                ->orderBy('tingkat')
                ->orderBy('nama')
                ->get()
                ->map(fn (Kelas $kelas) => [
                    'id' => $kelas->id,
                    'nama' => $kelas->nama,
                    'tingkat' => $kelas->tingkat,
                    'jenjang' => PaketUjian::namaTingkat($kelas->tingkat),
                    'jumlah_siswa' => $kelas->siswa_count,
                ]),
            'paling' => SimulasiSekolah::SISWA_PALING_BANYAK,
        ]);
    }

    // Halaman cetak Laporan gladi, berkop sekolah asli seperti kartu
    // simulasi. Isinya sama dengan tab Laporan.
    public function laporan(Request $request): View
    {
        $induk = self::induk($request);
        $latihan = $induk->latihan()->first() ?? abort(404);
        $mulai = SesiUjian::whereRelation('tahunAjaran', 'sekolah_id', $latihan->id)->min('jadwal_mulai');

        return view('laporan-simulasi', [
            'sekolah' => $induk->nama,
            'logo' => ($kop = TampilanSekolah::logoKop($induk))['logo'],
            'logoKedua' => $kop['logoKedua'],
            'hari' => Carbon::parse($mulai ?? now())->translatedFormat('l, j F Y'),
            'laporan' => SimulasiSekolah::laporan($latihan),
        ]);
    }

    // Satu tabel untuk semua guru latihan, sama dengan tabel akun guru
    // sungguhan, ditambah kelas yang lembar jawabannya dipegang.
    public function akunGuru(Request $request): View
    {
        return StafController::tampilkanAkun(self::latihan($request));
    }

    // Siswa disalin dari kelas asli yang dicentang operator, keputusan
    // pemilik produk 22 November 2026. Kelasnya hanya dari sekolah operator
    // sendiri di tahun ajaran aktif.
    public function store(BuatSimulasiRequest $request): RedirectResponse
    {
        $induk = $request->induk;
        $isian = $request->validated();

        $kelas = $this->kelasAsli($induk)->whereKey($isian['kelas_ids'])->withCount('siswa')->orderBy('tingkat')->orderBy('nama')->get();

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

        [$mulai, $selesai] = self::jadwal($isian);

        // Akun latihan dibuat satu per satu lewat bcrypt, sama dengan impor siswa.
        set_time_limit(0);

        SimulasiSekolah::siapkan($induk, $kelas, (int) $isian['durasi_menit'], $mulai, $selesai);

        return back()->with('berhasil', 'Simulasi siap.');
    }

    public function ulangi(UlangiSimulasiRequest $request): RedirectResponse
    {
        $isian = $request->validated();
        [$mulai, $selesai] = self::jadwal($isian);

        SimulasiSekolah::ulangi($request->latihan, (int) $isian['durasi_menit'], $mulai, $selesai);

        return back()->with('berhasil', 'Ujian latihan dimulai dari awal.');
    }

    // Jam selesai simulasi dipilih operator, keputusan pemilik produk 30
    // November 2026, misalnya 07.00 sampai 08.00 dengan durasi 30 menit. Di
    // tanggal jam mulai, dan kosong berarti sama dengan durasi.
    private static function jadwal(array $isian): array
    {
        $mulai = Carbon::parse($isian['jadwal_mulai']);
        $paling = $mulai->copy()->addMinutes((int) $isian['durasi_menit']);
        $selesai = filled($isian['jam_selesai'] ?? null)
            ? $mulai->copy()->setTimeFromTimeString($isian['jam_selesai'])
            : $paling;

        if ($selesai->lt($paling)) {
            throw ValidationException::withMessages(['jam_selesai' => 'Jam selesai paling cepat '.$paling->format('H:i').'.']);
        }

        return [$mulai, $selesai];
    }

    // Satu pintu dengan beranda Pengawasan, lihat App\Support\PulihkanRuang.
    public function pulihkan(PulihkanRuangSimulasiRequest $request, SesiUjian $sesi): RedirectResponse
    {
        return back()->with(PulihkanRuang::pulihkan($sesi, $request->boolean('kosongkan_pengawas', true)));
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
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->firstOrFail();

        return KartuController::tampilkan($request, collect([$kelas]), $latihan);
    }

    public static function induk(Request $request): Sekolah
    {
        $sekolah = $request->user()->sekolah;

        abort_if($sekolah->latihan_untuk_id !== null, 404);

        return $sekolah;
    }

    private function kelasAsli(Sekolah $induk): Builder
    {
        return Kelas::where('sekolah_id', $induk->id)->whereRelation('tahunAjaran', 'aktif', true);
    }

    public static function latihan(Request $request): Sekolah
    {
        return self::induk($request)->latihan()->first() ?? abort(404);
    }
}
