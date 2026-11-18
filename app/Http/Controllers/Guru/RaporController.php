<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\BukuNilai;
use App\Models\EkskulSiswa;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Support\KemajuanRapor;
use App\Support\NilaiRapor;
use App\Support\SasaranMapel;
use App\Support\TampilanSekolah;
use App\Support\TandaTangan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Rapor wali kelas, PRD bagian 7.11. Wali kelas melihat semua buku nilai
// kelasnya, mengembalikan buku yang perlu diperbaiki, mengisi ketidakhadiran,
// catatan, ekskul, dan kenaikan tiap siswa, lalu mencetak rapor.
class RaporController extends Controller
{
    private const KENAIKAN = ['naik', 'tidak_naik', 'lulus', 'tidak_lulus'];

    public function lihat(Request $request, Kelas $kelas): Response
    {
        $this->pastikanWali($request, $kelas);

        $kemajuan = KemajuanRapor::untuk(collect([$kelas]))[$kelas->id];
        $rapor = DB::table('rapor_siswa')->where('kelas_id', $kelas->id)->get()->groupBy('siswa_id');
        $ekskul = EkskulSiswa::where('kelas_id', $kelas->id)->orderBy('id')->get()->groupBy('siswa_id');

        return Inertia::render('Guru/RaporKelas', [
            'kelas' => [
                'id' => $kelas->id,
                'nama' => $kelas->nama,
                'semester' => $kelas->tahunAjaran->semester,
                'tahun' => $kelas->tahunAjaran->nama,
            ],
            'mapel' => $kemajuan['buku'],
            'belumDipegang' => $kemajuan['belum_dipegang'],
            'siswa' => $this->siswa($kelas)->map(fn (Pengguna $siswa) => [
                'id' => $siswa->id,
                'nama' => $siswa->nama,
                'nomor_absen' => $siswa->pivot->nomor_absen,
                'rapor' => collect(NilaiRapor::JENIS)->mapWithKeys(fn ($jenis) => [
                    $jenis => ($rapor->get($siswa->id) ?? collect())->firstWhere('jenis', $jenis),
                ]),
                'ekskul' => ($ekskul->get($siswa->id) ?? collect())
                    ->map(fn (EkskulSiswa $satu) => ['nama' => $satu->nama, 'predikat' => $satu->predikat])->values(),
            ]),
            'belumBisaCetak' => collect(NilaiRapor::JENIS)
                ->mapWithKeys(fn ($jenis) => [$jenis => KemajuanRapor::alasanBelumBisaCetak($kemajuan, $jenis)]),
            'adaKenaikan' => $kelas->tahunAjaran->semester === 2,
            'kelasTerakhir' => self::kelasTerakhir($kelas),
            'naikKe' => self::kelasTerakhir($kelas) ? null : PaketUjian::namaTingkat($kelas->tingkat + 1),
            'predikat' => EkskulSiswa::PREDIKAT,
            // Saran nama ekskul supaya tidak tertulis Pramuka dan pramuka.
            'namaEkskul' => EkskulSiswa::query()
                ->join('kelas', 'kelas.id', '=', 'ekskul_siswa.kelas_id')
                ->where('kelas.sekolah_id', $kelas->sekolah_id)
                ->distinct()->orderBy('nama')->pluck('ekskul_siswa.nama'),
        ]);
    }

    public function kembalikan(Request $request, Kelas $kelas, BukuNilai $buku): RedirectResponse
    {
        $this->pastikanWali($request, $kelas);

        abort_unless($buku->kelas_id === $kelas->id, 404);

        $jenis = $request->validate(['jenis' => ['required', Rule::in(NilaiRapor::JENIS)]])['jenis'];

        if ($buku->dikirimPada($jenis) === null) {
            return back()->with('pesan', 'Buku nilai ini belum dikirim.');
        }

        NilaiRapor::kembalikan($buku, $jenis);

        return back()->with('berhasil', 'Buku nilai '.$buku->mapel->nama.' sudah dikembalikan ke '.($buku->guru?->nama ?? 'guru').'.');
    }

    public function simpanSiswa(Request $request, Kelas $kelas, Pengguna $siswa): RedirectResponse
    {
        $this->pastikanWali($request, $kelas);

        abort_unless($kelas->siswa()->whereKey($siswa->id)->exists(), 404);

        $isian = $request->validate([
            'jenis' => ['required', Rule::in(NilaiRapor::JENIS)],
            'sakit' => ['required', 'integer', 'between:0,200'],
            'izin' => ['required', 'integer', 'between:0,200'],
            'alpa' => ['required', 'integer', 'between:0,200'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'kenaikan' => ['nullable', Rule::in(self::KENAIKAN)],
            'ekskul' => ['present', 'array', 'max:10'],
            'ekskul.*.nama' => ['required', 'string', 'max:50'],
            'ekskul.*.predikat' => ['required', Rule::in(EkskulSiswa::PREDIKAT)],
        ], [], [
            'alpa' => 'tanpa keterangan',
            'ekskul.*.nama' => 'nama ekskul',
            'ekskul.*.predikat' => 'predikat',
        ]);

        // Kenaikan hanya di rapor akhir semester genap, dan pilihannya
        // mengikuti jenjang: kelas terakhir Lulus, kelas lain Naik.
        $kenaikan = $isian['jenis'] === 'akhir' && $kelas->tahunAjaran->semester === 2 ? ($isian['kenaikan'] ?? null) : null;
        $boleh = self::kelasTerakhir($kelas) ? ['lulus', 'tidak_lulus'] : ['naik', 'tidak_naik'];

        if ($kenaikan !== null && ! in_array($kenaikan, $boleh, true)) {
            throw ValidationException::withMessages(['kenaikan' => 'Pilih kenaikan dari daftar.']);
        }

        DB::transaction(function () use ($kelas, $siswa, $isian, $kenaikan) {
            DB::table('rapor_siswa')->upsert([
                'kelas_id' => $kelas->id,
                'siswa_id' => $siswa->id,
                'jenis' => $isian['jenis'],
                'sakit' => $isian['sakit'],
                'izin' => $isian['izin'],
                'alpa' => $isian['alpa'],
                'catatan' => $isian['catatan'] ?? null,
                'kenaikan' => $kenaikan,
                'created_at' => now(),
                'updated_at' => now(),
            ], ['kelas_id', 'jenis', 'siswa_id'], ['sakit', 'izin', 'alpa', 'catatan', 'kenaikan', 'updated_at']);

            EkskulSiswa::where('kelas_id', $kelas->id)->where('siswa_id', $siswa->id)->delete();

            // Hanya nama dan predikat, ditulis satu per satu. Validasi Laravel
            // sudah membuang kunci lain di tiap butir, tetapi kalau setelan itu
            // berubah, butir yang disebar utuh bisa menimpa kelas_id dan
            // siswa_id ke kelas lain.
            foreach ($isian['ekskul'] as $satu) {
                EkskulSiswa::create([
                    'kelas_id' => $kelas->id,
                    'siswa_id' => $siswa->id,
                    'nama' => $satu['nama'],
                    'predikat' => $satu['predikat'],
                ]);
            }
        });

        return back()->with('berhasil', 'Tersimpan.');
    }

    public function cetak(Request $request, Kelas $kelas): View|RedirectResponse
    {
        $this->pastikanWali($request, $kelas);

        $jenis = in_array($request->query('jenis'), NilaiRapor::JENIS, true) ? $request->query('jenis') : 'akhir';
        $kemajuan = KemajuanRapor::untuk(collect([$kelas]))[$kelas->id];

        if ($alasan = KemajuanRapor::alasanBelumBisaCetak($kemajuan, $jenis)) {
            return redirect('/guru/rapor/'.$kelas->id)->with('pesan', $alasan);
        }

        $sekolah = $request->user()->sekolah;
        $tampilan = TampilanSekolah::isi($sekolah);
        $tahun = $kelas->tahunAjaran;

        $buku = BukuNilai::where('kelas_id', $kelas->id)->with('mapel:id,kode,nama,jurusan,agama')->get()
            ->sortBy(fn (BukuNilai $satu) => $satu->mapel->kode);
        $nilai = DB::table('nilai_rapor')->whereIn('buku_nilai_id', $buku->pluck('id'))->where('jenis', $jenis)->get();
        $rapor = DB::table('rapor_siswa')->where('kelas_id', $kelas->id)->where('jenis', $jenis)->get()->keyBy('siswa_id');
        $ekskul = EkskulSiswa::where('kelas_id', $kelas->id)->orderBy('id')->get()->groupBy('siswa_id');

        $siswa = $this->siswa($kelas)
            ->when($request->query('siswa'), fn ($daftar, $id) => $daftar->where('id', (int) $id))
            ->map(fn (Pengguna $satu) => [
                'nama' => $satu->nama,
                'nisn' => $satu->nomor_induk,
                // Hanya mapel yang berlaku untuk siswa ini, jadi rapor siswa
                // Kristen memuat Agama Kristen saja, sejak 13 November 2026.
                // Mapel agama tetap kelompok Umum.
                'mapel' => $buku->filter(fn (BukuNilai $b) => SasaranMapel::berlaku($b->mapel, $satu))->map(fn (BukuNilai $b) => [
                    'nama' => $b->mapel->nama,
                    'kelompok' => $b->mapel->jurusan === null ? 'Umum' : 'Kejuruan',
                    ...(array) ($nilai->first(fn ($n) => $n->buku_nilai_id == $b->id && $n->siswa_id == $satu->id)
                        ?? ['nilai' => null, 'deskripsi' => null]),
                ])->groupBy('kelompok'),
                'ekskul' => $ekskul->get($satu->id) ?? collect(),
                'rapor' => $rapor->get($satu->id),
            ]);

        $tanggal = $jenis === 'tengah' ? $tahun->tanggal_rapor_tengah : $tahun->tanggal_rapor_akhir;

        return view('rapor', [
            'judul' => $jenis === 'tengah' ? 'LAPORAN HASIL BELAJAR TENGAH SEMESTER' : 'LAPORAN HASIL BELAJAR',
            'sekolah' => $sekolah,
            'logo' => TampilanSekolah::merek($sekolah)['logo'],
            'kepala' => $tampilan['kepala_sekolah'],
            'nipKepala' => $tampilan['nip_kepala_sekolah'],
            'sebutanNomorKepala' => $tampilan['sebutan_nomor_kepala'],
            'ttdKepala' => TandaTangan::alamat($sekolah),
            'tempatTanggal' => trim(($tampilan['kota'] ? $tampilan['kota'].', ' : '').($tanggal?->translatedFormat('j F Y') ?? '')),
            'kelas' => $kelas,
            'fase' => $kelas->tingkat <= 9 ? 'D' : ($kelas->tingkat === 10 ? 'E' : 'F'),
            'semester' => $tahun->semester === 1 ? '1 (Ganjil)' : '2 (Genap)',
            'tahunPelajaran' => $tahun->nama,
            'wali' => $request->user()->nama,
            'naikKe' => self::kelasTerakhir($kelas) ? null : PaketUjian::namaTingkat($kelas->tingkat + 1),
            'siswa' => $siswa,
        ]);
    }

    private function pastikanWali(Request $request, Kelas $kelas): void
    {
        $this->pastikanMilikSekolah($request, $kelas);

        abort_unless($kelas->wali_kelas_id === $request->user()->id, 404);
    }

    private function siswa(Kelas $kelas)
    {
        return $kelas->siswa()
            ->orderByRaw('anggota_kelas.nomor_absen nulls last')
            ->orderBy('nama')
            ->get(['pengguna.id', 'nama', 'nomor_induk', 'jurusan', 'agama']);
    }

    // Kelas terakhir menulis Lulus, bukan Naik. SMP berakhir di IX, SMA dan
    // SMK di XII, kecuali SMK empat tahun yang punya kelas XIII.
    private static function kelasTerakhir(Kelas $kelas): bool
    {
        return match ($kelas->tingkat) {
            9, 13 => true,
            12 => ! Kelas::where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->where('tingkat', 13)->exists(),
            default => false,
        };
    }
}
