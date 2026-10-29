<?php

namespace App\Http\Controllers\Operator;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Support\BatasAkun;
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
                'email' => $staf->email,
                'peran' => $staf->peran->value,
                'sebutan' => $staf->peran->label(),
                'aktif' => $staf->aktif,
            ],
            'sendiri' => $staf->is($request->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $guru = $request->input('peran') === Peran::Guru->value;

        $isian = $request->validate([
            ...$this->aturan($request),
            'identitas' => [Rule::requiredIf(! $guru), ...$this->aturanIdentitas($request)],
            'peran' => ['required', Rule::in([Peran::Guru->value, Peran::Operator->value])],
            'kata_sandi' => [Rule::requiredIf(! $guru), 'nullable', ...BatasAkun::kataSandi()],
        ], $this->pesan(), $this->sebutan());

        $sekolahId = $request->user()->sekolah_id;

        if ($guru) {
            $kataSandi = KataSandiKartu::guru();
            $isian['identitas'] = KataSandiKartu::usernameBaru($sekolahId);
            $isian['kata_sandi'] = $kataSandi;
            $isian['kata_sandi_kartu'] = $kataSandi;
        }

        Pengguna::create([...$isian, 'sekolah_id' => $sekolahId, 'aktif' => true]);

        // Guru lewat pesan seperti kata sandi baru, supaya username buatan
        // sistem terbaca sebelum kartunya ditutup. Pemilik produk pernah
        // mencoba masuk memakai nama gurunya.
        if ($guru) {
            return redirect('/operator/staf')->with('pesan',
                "Akun {$isian['nama']} sudah dibuat. Username {$isian['identitas']}, kata sandi {$kataSandi}.");
        }

        return redirect('/operator/staf')->with('berhasil',
            "Akun {$isian['nama']} sudah dibuat. Beri tahu kata sandinya langsung ke orangnya.");
    }

    public function update(Request $request, Pengguna $staf): RedirectResponse
    {
        $this->pastikanStaf($request, $staf);

        $isian = $request->validate([
            ...$this->aturan($request, $staf),
            // Username guru dibuat sistem, jadi operator tidak bisa
            // menggantinya dengan namanya.
            'identitas' => [Rule::excludeIf($staf->peran === Peran::Guru), 'required', ...$this->aturanIdentitas($request, $staf)],
            // Operator tidak boleh mematikan akunnya sendiri, keputusan pemilik
            // produk 13 Oktober 2026. Begitu tersimpan ia langsung dikeluarkan
            // AkunMasihAktif dan hanya superadmin yang bisa menyalakannya lagi.
            'aktif' => [Rule::excludeIf($staf->is($request->user())), 'required', 'boolean'],
        ], $this->pesan(), $this->sebutan());

        $staf->update($isian);

        return back()->with('berhasil', 'Akun sudah diperbarui.');
    }

    // Kata sandi baru guru dibuat sistem, muncul di kartu popup supaya
    // operator bisa langsung memberi tahu gurunya, dan tetap terbaca di tabel
    // akun guru. Lewat pesan, bukan berhasil yang hilang sendiri sebelum
    // sempat dibaca. Kata sandi operator diketik lalu disampaikan langsung.
    public function kataSandi(Request $request, Pengguna $staf): RedirectResponse
    {
        $this->pastikanStaf($request, $staf);

        if ($staf->peran === Peran::Guru) {
            $kataSandi = KataSandiKartu::guru();
            $staf->update(['kata_sandi' => $kataSandi, 'kata_sandi_kartu' => $kataSandi]);

            return back()->with('pesan', "Kata sandi baru {$staf->nama}: {$kataSandi}");
        }

        $isian = $request->validate(
            ['kata_sandi' => ['required', ...BatasAkun::kataSandi()]],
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
                ->get(['nama', 'identitas', 'kata_sandi_kartu']),
        ]);
    }

    private function aturan(Request $request, ?Pengguna $kecuali = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
        ];
    }

    private function aturanIdentitas(Request $request, ?Pengguna $kecuali = null): array
    {
        return [
            'nullable', ...BatasAkun::username(),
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
            'nama.required' => 'Tulis nama lengkapnya.',
            'kata_sandi.required' => 'Tulis kata sandi awalnya.',
            ...BatasAkun::pesan('identitas', 'kata_sandi'),
        ];
    }

    private function sebutan(): array
    {
        return [
            'nama' => 'nama',
            'identitas' => 'username',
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
