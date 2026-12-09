<?php

namespace App\Http\Controllers\Operator;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\GuruRequest;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use App\Support\KataSandiKartu;
use App\Support\TampilanSekolah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

// Akun guru. Siswa diurus SiswaController, akun operator diurus superadmin
// sesuai PRD bagian 3. Sampai 12 November 2026 halaman ini juga berisi akun
// operator, dan operator bisa mematikan atau mereset operator lain.
//
// Sejak 3 Oktober 2026 username dan kata sandi guru dibuat sistem seperti
// siswa, dan kata sandinya ikut disimpan di kata_sandi_kartu supaya tabel
// akun guru bisa dibuka kapan saja. Keputusan sadar pemilik produk walaupun
// siapapun yang memegang tabel itu bisa membaca soal guru.
class StafController extends Controller
{
    // Tabel guru sejak 12 November 2026. Guru apa dibaca dari buku nilai,
    // paket, dan wali kelas di tahun ajaran aktif, bukan dari daftar siapa
    // mengajar apa yang sengaja tidak ada sejak 3 Oktober 2026. Kata sandi
    // tidak ikut di sini, hanya lewat prop sandi saat ikon mata diketuk.
    public function index(Request $request): Response
    {
        $sekolahId = $request->user()->sekolah_id;
        $tahun = TahunAjaran::aktif($sekolahId);

        $mapel = $tahun === null ? collect() : DB::table('buku_nilai')
            ->join('kelas', 'kelas.id', '=', 'buku_nilai.kelas_id')
            ->join('mapel', 'mapel.id', '=', 'buku_nilai.mapel_id')
            ->where('kelas.tahun_ajaran_id', $tahun->id)
            ->whereNotNull('buku_nilai.guru_id')
            ->select('buku_nilai.guru_id as guru', 'mapel.nama')
            ->union(DB::table('paket_ujian')
                ->join('mapel', 'mapel.id', '=', 'paket_ujian.mapel_id')
                ->where('paket_ujian.tahun_ajaran_id', $tahun->id)
                ->select('paket_ujian.dibuat_oleh as guru', 'mapel.nama'))
            ->get()
            ->groupBy('guru');

        $wali = $tahun === null ? collect() : Kelas::where('tahun_ajaran_id', $tahun->id)
            ->whereNotNull('wali_kelas_id')
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get(['nama', 'wali_kelas_id'])
            ->groupBy('wali_kelas_id');

        $daftar = Pengguna::where('sekolah_id', $sekolahId)
            ->where('peran', Peran::Guru)
            ->withCount('paketDibuat')
            ->orderBy('nama')
            ->get()
            ->map(fn (Pengguna $guru) => [
                'id' => $guru->id,
                'nama' => $guru->nama,
                'identitas' => $guru->identitas,
                'aktif' => $guru->aktif,
                'jumlah_paket' => $guru->paket_dibuat_count,
                'mapel' => $mapel->get($guru->id, collect())->pluck('nama')->unique()->sort()->values(),
                'wali' => $wali->get($guru->id, collect())->pluck('nama')->values(),
                'sandi_tersimpan' => $guru->kata_sandi_kartu !== null,
            ]);

        return Inertia::render('Operator/Staf', [
            'daftar' => $daftar,
            'sandi' => Inertia::optional(function () use ($request, $sekolahId) {
                $guru = Pengguna::where('sekolah_id', $sekolahId)
                    ->where('peran', Peran::Guru)
                    ->find($request->integer('lihat'));

                return $guru ? ['id' => $guru->id, 'kata_sandi' => $guru->kata_sandi_kartu] : null;
            }),
        ]);
    }

    public function show(Request $request, Pengguna $staf): Response
    {
        $this->pastikanGuru($request, $staf);

        return Inertia::render('Operator/StafRinci', [
            'staf' => [
                'id' => $staf->id,
                'nama' => $staf->nama,
                'identitas' => $staf->identitas,
                'email' => $staf->email,
                'aktif' => $staf->aktif,
            ],
        ]);
    }

    // Kiriman lama yang masih membawa peran, username, atau kata sandi
    // diabaikan isinya, jadi akunnya tetap guru buatan sistem.
    public function store(GuruRequest $request): RedirectResponse
    {
        $isian = $request->validated();

        $sekolahId = $request->user()->sekolah_id;
        $kataSandi = KataSandiKartu::guru();
        $username = KataSandiKartu::usernameBaru($sekolahId);

        Pengguna::create([
            ...$isian,
            'sekolah_id' => $sekolahId,
            'peran' => Peran::Guru,
            'identitas' => $username,
            'kata_sandi' => $kataSandi,
            'kata_sandi_kartu' => $kataSandi,
            'aktif' => true,
        ]);

        // Lewat pesan seperti kata sandi baru, supaya username buatan sistem
        // terbaca sebelum kartunya ditutup. Pemilik produk pernah mencoba
        // masuk memakai nama gurunya.
        return redirect('/operator/staf')->with('pesan',
            "Akun {$isian['nama']} sudah dibuat. Username {$username}, kata sandi {$kataSandi}.");
    }

    // Username guru dibuat sistem, jadi operator tidak bisa menggantinya.
    public function update(GuruRequest $request, Pengguna $staf): RedirectResponse
    {
        $staf->update($request->validated());

        return back()->with('berhasil', 'Akun sudah diperbarui.');
    }

    // Kata sandi baru dibuat sistem, muncul di kartu popup supaya operator
    // bisa langsung memberi tahu gurunya, dan tetap terbaca di tabel akun
    // guru. Lewat pesan, bukan berhasil yang hilang sendiri sebelum sempat
    // dibaca.
    public function kataSandi(Request $request, Pengguna $staf): RedirectResponse
    {
        $this->pastikanGuru($request, $staf);

        $kataSandi = KataSandiKartu::guru();
        $staf->update(['kata_sandi' => $kataSandi, 'kata_sandi_kartu' => $kataSandi]);

        return back()->with('pesan', "Kata sandi baru {$staf->nama}: {$kataSandi}");
    }

    // Halaman cetak berdiri sendiri seperti kartu ujian. PDF lewat jendela
    // cetak browser, Simpan sebagai PDF, supaya tidak butuh pustaka tambahan.
    public function tabelAkun(Request $request): View
    {
        return self::tampilkanAkun($request->user()->sekolah);
    }

    // Dipakai juga akun guru simulasi, keputusan pemilik produk 28 November
    // 2026. Untuk sekolah latihan kopnya nama dan logo sekolah asli seperti
    // kartu simulasi, dan ada kolom kelas yang lembar jawabannya dipegang
    // guru itu, supaya tiap guru tahu kelas mana yang ia koreksi.
    public static function tampilkanAkun(Sekolah $sekolah): View
    {
        $simulasi = $sekolah->adalahLatihan();
        $kop = $simulasi ? Sekolah::findOrFail($sekolah->latihan_untuk_id) : $sekolah;
        $logo = TampilanSekolah::logoKop($sekolah);
        $tahun = TahunAjaran::aktif($sekolah->id);

        return view('akun-guru', [
            'simulasi' => $simulasi,
            'sekolah' => $kop->nama,
            'logo' => $logo['logo'],
            'logoKedua' => $logo['logoKedua'],
            'aplikasi' => TampilanSekolah::merek($sekolah)['aplikasi'],
            'tahunAjaran' => $tahun?->nama,
            'alamatMasuk' => preg_replace('#^https?://#', '', TampilanSekolah::alamatMasuk($sekolah)),
            'guru' => Pengguna::where('sekolah_id', $sekolah->id)
                ->where('peran', Peran::Guru)
                ->where('aktif', true)
                ->orderBy('nama')
                ->get(['id', 'nama', 'identitas', 'kata_sandi_kartu']),
            'kelasPegangan' => $simulasi && $tahun
                ? Kelas::where('tahun_ajaran_id', $tahun->id)->orderBy('tingkat')->orderBy('nama')->get(['nama', 'wali_kelas_id'])
                    ->groupBy('wali_kelas_id')
                    ->map(fn ($kelas) => $kelas->pluck('nama')->implode(', '))
                : collect(),
        ]);
    }

    public static function pastikanGuru(Request $request, Pengguna $staf): void
    {
        self::pastikanMilikSekolah($request, $staf);

        abort_unless($staf->peran === Peran::Guru, 404);
    }
}
