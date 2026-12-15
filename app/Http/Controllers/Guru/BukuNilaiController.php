<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\AmbilBukuRequest;
use App\Http\Requests\Guru\AturBukuRequest;
use App\Http\Requests\Guru\CapaianRequest;
use App\Http\Requests\Guru\IsiNilaiRequest;
use App\Http\Requests\Guru\KirimBukuRequest;
use App\Http\Requests\Guru\KolomNilaiRequest;
use App\Models\BukuNilai;
use App\Models\Kelas;
use App\Models\KolomNilai;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\TahunAjaran;
use App\Support\NilaiRapor;
use App\Support\SasaranMapel;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Buku nilai guru, PRD bagian 7.11. Satu buku untuk satu mapel di satu kelas,
// diambil sendiri oleh guru yang mengajarnya. Hanya pemegangnya yang menulis.
// Wali kelas boleh membaca buku kelasnya.
class BukuNilaiController extends Controller
{
    public function index(Request $request): Response
    {
        $guru = $request->user();
        $tahun = TahunAjaran::aktif($guru->sekolah_id);

        if (! $tahun) {
            return Inertia::render('Guru/Nilai', ['adaTahunAjaran' => false, 'buku' => [], 'wali' => [], 'mapel' => [], 'kelas' => [], 'dipegang' => []]);
        }

        $bukuTahunIni = BukuNilai::query()
            ->whereHas('kelas', fn ($kelas) => $kelas->where('tahun_ajaran_id', $tahun->id))
            ->with(['mapel:id,nama', 'kelas:id,nama,tingkat', 'guru:id,nama'])
            ->get();

        return Inertia::render('Guru/Nilai', [
            'adaTahunAjaran' => true,
            'buku' => $bukuTahunIni->where('guru_id', $guru->id)
                ->sortBy([['kelas.tingkat', 'asc'], ['kelas.nama', 'asc'], ['mapel.nama', 'asc']])
                ->map(fn (BukuNilai $buku) => [
                    'id' => $buku->id,
                    'mapel' => $buku->mapel->nama,
                    'kelas' => $buku->kelas->nama,
                    'tengah' => $buku->dikirim_tengah_pada !== null,
                    'akhir' => $buku->dikirim_akhir_pada !== null,
                ])->values(),
            'wali' => Kelas::where('tahun_ajaran_id', $tahun->id)->where('wali_kelas_id', $guru->id)
                ->orderBy('tingkat')->orderBy('nama')->get(['id', 'nama'])
                ->map(fn (Kelas $kelas) => [
                    'id' => $kelas->id,
                    'nama' => $kelas->nama,
                    'jumlah' => $bukuTahunIni->where('kelas_id', $kelas->id)->count(),
                    'terkirim' => $bukuTahunIni->where('kelas_id', $kelas->id)->whereNotNull('dikirim_akhir_pada')->count(),
                ]),
            'mapel' => Mapel::where('sekolah_id', $guru->sekolah_id)->orderBy('nama')->get(['id', 'nama', 'jurusan', 'agama', 'tingkat']),
            // Ringkasan jurusan dan agama siswa tiap kelas, supaya pilihan
            // kelas mapel jurusan dan agama hanya kelas yang punya siswanya.
            'kelas' => $this->kelasDenganRingkasan($tahun->id),
            // Supaya kelas yang bukunya sudah dipegang guru lain memudar
            // sebelum guru menekan Ambil. Penjaga terakhirnya indeks unik.
            'dipegang' => $bukuTahunIni->whereNotNull('guru_id')->where('guru_id', '!=', $guru->id)
                ->map(fn (BukuNilai $buku) => [
                    'mapel_id' => $buku->mapel_id,
                    'kelas_id' => $buku->kelas_id,
                    'guru' => $buku->guru->nama,
                ])->values(),
        ]);
    }

    // Mengambil buku dari rak. Buku yang dilepas operator (guru_id kosong)
    // diambil alih, buku yang belum ada dibuat. Kalau guru lain lebih dulu,
    // indeks unik menolak dan guru diberi tahu siapa pemegangnya.
    public function ambil(AmbilBukuRequest $request): RedirectResponse
    {
        $guru = $request->user();
        $isian = $request->validated();

        $mapel = Mapel::find($isian['mapel_id']);
        $kelas = Kelas::find($isian['kelas_id']);

        if (! $mapel->diJenjang($kelas->tingkat)) {
            throw ValidationException::withMessages(['kelas_id' => $mapel->nama.' hanya untuk '.$mapel->sebutJenjang().'.']);
        }

        // Mapel jurusan dan agama hanya untuk kelas yang punya siswanya, sejak
        // 13 November 2026 dibaca dari siswa, bukan dari kelas.
        if (($mapel->jurusan !== null || $mapel->agama !== null)
            && SasaranMapel::jumlahCocok(SasaranMapel::ringkasKelas([$kelas->id])[$kelas->id], $mapel) === 0) {
            throw ValidationException::withMessages(['kelas_id' => $kelas->nama.' tidak punya siswa '.($mapel->jurusan ?? $mapel->agama).'.']);
        }

        $sama = fn () => BukuNilai::where('kelas_id', $kelas->id)->where('mapel_id', $mapel->id);

        if (! $sama()->whereNull('guru_id')->update(['guru_id' => $guru->id])) {
            try {
                DB::transaction(function () use ($guru, $kelas, $mapel) {
                    $buku = BukuNilai::create([
                        'sekolah_id' => $guru->sekolah_id,
                        'kelas_id' => $kelas->id,
                        'mapel_id' => $mapel->id,
                        'guru_id' => $guru->id,
                    ]);
                    $buku->kolom()->create(['nama' => 'Harian 1', 'urutan' => 1]);
                });
            } catch (UniqueConstraintViolationException) {
                // Sudah ada, pemegangnya diperiksa di bawah.
            }
        }

        $buku = $sama()->with('guru:id,nama')->first();

        if ($buku->guru_id !== $guru->id) {
            return back()->with('pesan', "Buku nilai {$mapel->nama} {$kelas->nama} sudah dipegang {$buku->guru->nama}.");
        }

        return redirect('/guru/nilai/'.$buku->id);
    }

    public function lihat(Request $request, BukuNilai $buku): Response
    {
        $this->pastikanMilikSekolah($request, $buku);

        $pemegang = $buku->guru_id === $request->user()->id;

        abort_unless($pemegang || $buku->kelas->wali_kelas_id === $request->user()->id, 404);

        // Sebelum kolom dimuat, supaya kolom ulangan yang baru ikut tampil.
        NilaiRapor::siapkanKolomUlangan($buku);
        $buku->load(['mapel:id,nama', 'guru:id,nama', 'kolom']);

        // Pembuat paket tiap kolom ulangan, untuk tombol Hapus kolom. Satu
        // query, dan hanya kalau ada kolom ulangan.
        $paketKolom = $buku->kolom->pluck('paket_id')->filter();
        $pembuat = $paketKolom->isEmpty() ? collect() : PaketUjian::whereIn('id', $paketKolom)->pluck('dibuat_oleh', 'id');

        return Inertia::render('Guru/BukuNilai', [
            'buku' => [
                'id' => $buku->id,
                'mapel' => $buku->mapel->nama,
                'kelas' => $buku->kelas->nama,
                'kelas_id' => $buku->kelas_id,
                'guru' => $buku->guru?->nama,
                'tengah' => $buku->dikirim_tengah_pada !== null,
                'akhir' => $buku->dikirim_akhir_pada !== null,
                ...NilaiRapor::aturan($buku),
            ],
            'kolom' => $buku->kolom->map(fn (KolomNilai $kolom) => [
                'id' => $kolom->id,
                'nama' => $kolom->nama,
                'ulangan' => $kolom->paket_id !== null,
                'bisa_dihapus' => $kolom->paket_id === null || $pembuat->get($kolom->paket_id) !== $buku->guru_id,
            ]),
            'baris' => NilaiRapor::baris($buku),
            'pemegang' => $pemegang,
            'bolehUbah' => $pemegang && ! $buku->terkunci(),
            'belumBisaKirim' => [
                'tengah' => NilaiRapor::alasanBelumKirim($buku, 'tengah'),
                'akhir' => NilaiRapor::alasanBelumKirim($buku, 'akhir'),
            ],
        ]);
    }

    public function aturan(AturBukuRequest $request, BukuNilai $buku): RedirectResponse
    {
        $isian = $request->validated();

        if ($isian['bobot_harian'] + $isian['bobot_uts'] + $isian['bobot_uas'] !== 100) {
            throw ValidationException::withMessages(['bobot_harian' => 'Jumlah bobot harus 100.']);
        }

        $buku->update($isian);

        return back()->with('berhasil', 'Tersimpan.');
    }

    public function tambahKolom(KolomNilaiRequest $request, BukuNilai $buku): RedirectResponse
    {
        $isian = $request->validated();

        $buku->kolom()->create([
            'nama' => $isian['nama'],
            'urutan' => ($buku->kolom()->max('urutan') ?? 0) + 1,
        ]);

        return back();
    }

    public function ubahKolom(KolomNilaiRequest $request, BukuNilai $buku, KolomNilai $kolom): RedirectResponse
    {
        $kolom->update($request->validated());

        return back();
    }

    public function hapusKolom(Request $request, BukuNilai $buku, KolomNilai $kolom): RedirectResponse
    {
        $this->pastikanKolom($request, $buku, $kolom);

        if ($tolak = $this->tolakKalauTerkunci($buku)) {
            return $tolak;
        }

        // Kolom ulangan pemegang buku dibuat lagi begitu buku dibuka, jadi
        // menghapusnya hanya membuang angka pengganti guru. Kolom ulangan guru
        // lain yang terlanjur masuk sebelum 25 November 2026 tidak dibuat lagi,
        // jadi boleh dihapus.
        if ($kolom->paket_id !== null && (int) PaketUjian::whereKey($kolom->paket_id)->value('dibuat_oleh') === $buku->guru_id) {
            return back()->with('pesan', 'Kolom ulangan harian tidak bisa dihapus. Ganti angkanya kalau perlu.');
        }

        $kolom->delete();

        return back()->with('berhasil', 'Kolom '.$kolom->nama.' sudah dihapus.');
    }

    // Kiriman beruntun dari layar: tiap perubahan berisi siswa, kolom (nomor
    // kolom harian, atau uts dan uas untuk angka pengganti), dan nilainya.
    // Nilai kosong menghapus isian itu.
    //
    // Perubahan untuk siswa yang bukan anggota kelas atau kolom yang sudah
    // dihapus dilewati, bukan ditolak, sama dengan PenerimaJawaban. Antrean di
    // HP bisa basi, misalnya kolomnya dihapus dari laptop, dan kiriman yang
    // ditolak akan dikirim ulang selamanya.
    public function isi(IsiNilaiRequest $request, BukuNilai $buku): RedirectResponse
    {
        $isian = $request->validated();

        $siswa = NilaiRapor::siswa($buku)->pluck('pengguna.id')->all();
        $kolom = $buku->kolom()->pluck('id')->map(fn ($id) => (string) $id)->all();

        DB::transaction(function () use ($isian, $buku, $siswa, $kolom) {
            foreach ($isian['perubahan'] as $satu) {
                $satu['siswa_id'] = (int) $satu['siswa_id'];

                if (! in_array($satu['siswa_id'], $siswa, true)) {
                    continue;
                }

                if (in_array($satu['kolom'], ['uts', 'uas'], true)) {
                    DB::table('nilai_buku')->upsert(
                        ['buku_nilai_id' => $buku->id, 'siswa_id' => $satu['siswa_id'], $satu['kolom'].'_ganti' => $satu['nilai']],
                        ['buku_nilai_id', 'siswa_id'],
                        [$satu['kolom'].'_ganti'],
                    );

                    continue;
                }

                if (! in_array($satu['kolom'], $kolom, true)) {
                    continue;
                }

                $baris = DB::table('nilai_harian')->where('kolom_id', $satu['kolom'])->where('siswa_id', $satu['siswa_id']);

                $satu['nilai'] === null
                    ? $baris->delete()
                    : DB::table('nilai_harian')->upsert(
                        ['kolom_id' => (int) $satu['kolom'], 'siswa_id' => $satu['siswa_id'], 'nilai' => $satu['nilai']],
                        ['kolom_id', 'siswa_id'],
                        ['nilai'],
                    );
            }
        });

        return back();
    }

    // Kalimat capaian pengganti untuk satu siswa. Kosong berarti kembali ke
    // kalimat dari rentang nilai.
    public function capaian(CapaianRequest $request, BukuNilai $buku): RedirectResponse
    {
        $isian = $request->validated();

        abort_unless(NilaiRapor::siswa($buku)->whereKey($isian['siswa_id'])->exists(), 422);

        DB::table('nilai_buku')->upsert(
            ['buku_nilai_id' => $buku->id, 'siswa_id' => $isian['siswa_id'], 'deskripsi' => $isian['deskripsi'] ?: null],
            ['buku_nilai_id', 'siswa_id'],
            ['deskripsi'],
        );

        return back()->with('berhasil', 'Tersimpan.');
    }

    public function kirim(KirimBukuRequest $request, BukuNilai $buku): RedirectResponse
    {
        $jenis = $request->validated()['jenis'];

        // Ulangan yang dikumpulkan sesudah buku terakhir dibuka ikut terkirim.
        NilaiRapor::siapkanKolomUlangan($buku);

        if ($alasan = NilaiRapor::alasanBelumKirim($buku, $jenis)) {
            return back()->with('pesan', $alasan);
        }

        NilaiRapor::kirim($buku, $jenis);

        return back()->with('berhasil', 'Terkirim ke wali kelas.');
    }

    // Ketiga penjaga ini dipakai juga authorize() Form Request buku nilai.
    public static function pastikanPemegang(Request $request, BukuNilai $buku): void
    {
        self::pastikanMilikSekolah($request, $buku);

        abort_unless($buku->guru_id === $request->user()->id, 404);
    }

    public static function pastikanKolom(Request $request, BukuNilai $buku, KolomNilai $kolom): void
    {
        self::pastikanPemegang($request, $buku);

        abort_unless($kolom->buku_nilai_id === $buku->id, 404);
    }

    public static function tolakKalauTerkunci(BukuNilai $buku): ?RedirectResponse
    {
        return $buku->terkunci()
            ? back()->with('pesan', 'Buku nilai ini sudah dikirim. Minta wali kelas mengembalikannya dulu.')
            : null;
    }

    private function kelasDenganRingkasan(int $tahunId): array
    {
        $kelas = Kelas::where('tahun_ajaran_id', $tahunId)->orderBy('tingkat')->orderBy('nama')->get(['id', 'nama', 'tingkat']);
        $ringkas = SasaranMapel::ringkasKelas($kelas->pluck('id'));

        return $kelas->map(fn (Kelas $satu) => ['id' => $satu->id, 'nama' => $satu->nama, 'tingkat' => $satu->tingkat, 'ringkas' => $ringkas[$satu->id]])->all();
    }
}
