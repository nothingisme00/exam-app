<?php

namespace App\Http\Controllers\Operator;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Support\KataSandiKartu;
use App\Support\TampilanSekolah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

// Akun guru dan operator. Siswa diurus SiswaController.
//
// Sejak 3 Oktober 2026 username dan kata sandi guru dibuat sistem seperti
// siswa, dan kata sandinya ikut disimpan di kata_sandi_kartu supaya tabel
// akun guru bisa dibuka kapan saja. Keputusan sadar pemilik produk walaupun
// siapapun yang memegang tabel itu bisa membaca soal guru. Akun operator
// tetap diketik operator dan kata sandinya tidak disimpan apa adanya.
class StafController extends Controller
{
    public function index(Request $request): Response
    {
        $daftar = Pengguna::where('sekolah_id', $request->user()->sekolah_id)
            ->whereIn('peran', [Peran::Guru, Peran::Operator])
            ->withCount('paketDibuat')
            ->orderBy('nama')
            ->get()
            ->map(fn (Pengguna $staf) => [
                'id' => $staf->id,
                'nama' => $staf->nama,
                'identitas' => $staf->identitas,
                'nomor_induk' => $staf->nomor_induk,
                'peran' => $staf->peran->value,
                'sebutan' => $staf->peran->label(),
                'aktif' => $staf->aktif,
                'jumlah_paket' => $staf->paket_dibuat_count,
            ]);

        return Inertia::render('Operator/Staf', ['daftar' => $daftar]);
    }

    public function show(Request $request, Pengguna $staf): Response
    {
        $this->pastikanStaf($request, $staf);

        return Inertia::render('Operator/StafRinci', [
            'staf' => [
                'id' => $staf->id,
                'nama' => $staf->nama,
                'identitas' => $staf->identitas,
                'nomor_induk' => $staf->nomor_induk,
                'email' => $staf->email,
                'peran' => $staf->peran->value,
                'sebutan' => $staf->peran->label(),
                'aktif' => $staf->aktif,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $guru = $request->input('peran') === Peran::Guru->value;

        $isian = $request->validate([
            ...$this->aturan($request),
            'identitas' => [Rule::requiredIf(! $guru), ...$this->aturanIdentitas($request)],
            'peran' => ['required', Rule::in([Peran::Guru->value, Peran::Operator->value])],
            'kata_sandi' => [Rule::requiredIf(! $guru), 'nullable', 'string', 'min:8'],
        ], $this->pesan(), $this->sebutan());

        $sekolahId = $request->user()->sekolah_id;

        if ($guru) {
            $kataSandi = KataSandiKartu::buat();
            $isian['identitas'] = KataSandiKartu::usernameBaru($sekolahId);
            $isian['kata_sandi'] = $kataSandi;
            $isian['kata_sandi_kartu'] = $kataSandi;
        }

        Pengguna::create([...$isian, 'sekolah_id' => $sekolahId, 'aktif' => true]);

        return redirect('/operator/staf')->with('berhasil', $guru
            ? "Akun {$isian['nama']} sudah dibuat. Username dan kata sandinya ada di tabel akun guru."
            : "Akun {$isian['nama']} sudah dibuat. Beri tahu kata sandinya langsung ke orangnya.");
    }

    public function update(Request $request, Pengguna $staf): RedirectResponse
    {
        $this->pastikanStaf($request, $staf);

        $isian = $request->validate([
            ...$this->aturan($request, $staf),
            // Username guru dibuat sistem, jadi operator tidak bisa menggantinya
            // dengan NIP atau nama.
            'identitas' => [Rule::excludeIf($staf->peran === Peran::Guru), 'required', ...$this->aturanIdentitas($request, $staf)],
            'aktif' => ['required', 'boolean'],
        ], $this->pesan(), $this->sebutan());

        $staf->update($isian);

        return back()->with('berhasil', 'Akun sudah diperbarui.');
    }

    // Kata sandi baru guru dibuat sistem dan langsung terbaca di tabel akun
    // guru. Kata sandi operator diketik lalu disampaikan langsung.
    public function kataSandi(Request $request, Pengguna $staf): RedirectResponse
    {
        $this->pastikanStaf($request, $staf);

        if ($staf->peran === Peran::Guru) {
            $kataSandi = KataSandiKartu::buat();
            $staf->update(['kata_sandi' => $kataSandi, 'kata_sandi_kartu' => $kataSandi]);

            return back()->with('berhasil', "Kata sandi baru {$staf->nama} ada di tabel akun guru.");
        }

        $isian = $request->validate(
            ['kata_sandi' => ['required', 'string', 'min:8']],
            $this->pesan(),
            $this->sebutan(),
        );

        $staf->update($isian);

        return back()->with('berhasil', 'Kata sandi sudah diganti.');
    }

    // Halaman cetak berdiri sendiri seperti kartu ujian. PDF lewat jendela
    // cetak browser, Simpan sebagai PDF, supaya tidak butuh pustaka tambahan.
    public function tabelAkun(Request $request): View
    {
        $sekolah = $request->user()->sekolah;

        return view('akun-guru', [
            'sekolah' => $sekolah->nama,
            'alamatMasuk' => preg_replace('#^https?://#', '', TampilanSekolah::alamatMasuk($sekolah)),
            'guru' => Pengguna::where('sekolah_id', $sekolah->id)
                ->where('peran', Peran::Guru)
                ->where('aktif', true)
                ->orderBy('nama')
                ->get(['nama', 'nomor_induk', 'identitas', 'kata_sandi_kartu']),
        ]);
    }

    private function aturan(Request $request, ?Pengguna $kecuali = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'nomor_induk' => [
                'nullable', 'string', 'max:50',
                Rule::unique('pengguna', 'nomor_induk')
                    ->where('sekolah_id', $request->user()->sekolah_id)
                    ->ignore($kecuali),
            ],
            'email' => ['nullable', 'email', 'max:150'],
        ];
    }

    private function aturanIdentitas(Request $request, ?Pengguna $kecuali = null): array
    {
        return [
            'nullable', 'string', 'max:50',
            Rule::unique('pengguna', 'identitas')
                ->where('sekolah_id', $request->user()->sekolah_id)
                ->ignore($kecuali),
        ];
    }

    private function pesan(): array
    {
        return [
            'identitas.unique' => 'Username itu sudah dipakai. Pilih yang lain.',
            'identitas.required' => 'Tulis username untuk masuk.',
            'nomor_induk.unique' => 'NIP itu sudah dipakai akun lain.',
            'nama.required' => 'Tulis nama lengkapnya.',
            'kata_sandi.required' => 'Tulis kata sandi awalnya.',
            'kata_sandi.min' => 'Kata sandi paling pendek delapan huruf.',
        ];
    }

    private function sebutan(): array
    {
        return [
            'nama' => 'nama',
            'identitas' => 'username',
            'nomor_induk' => 'NIP',
            'email' => 'email',
            'peran' => 'peran',
            'kata_sandi' => 'kata sandi',
        ];
    }

    private function pastikanStaf(Request $request, Pengguna $staf): void
    {
        $this->pastikanMilikSekolah($request, $staf);

        abort_unless(in_array($staf->peran, [Peran::Guru, Peran::Operator], true), 404);
    }
}
