<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\BukuNilai;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\TahunAjaran;
use App\Support\SasaranMapel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MapelController extends Controller
{
    public function index(Request $request): Response
    {
        $sekolahId = $request->user()->sekolah_id;
        $tahun = TahunAjaran::aktif($sekolahId);

        $daftar = Mapel::where('sekolah_id', $sekolahId)
            ->withCount(['soal', 'paketUjian' => fn ($kueri) => $kueri->where('tahun_ajaran_id', $tahun?->id)])
            ->orderBy('nama')
            ->get()
            ->map(fn (Mapel $mapel) => [
                'id' => $mapel->id,
                'kode' => $mapel->kode,
                'nama' => $mapel->nama,
                'jurusan' => $mapel->jurusan,
                'agama' => $mapel->agama,
                'tingkat' => $mapel->tingkat,
                'jenjang' => Mapel::tulisTingkat($mapel->tingkat),
                'jumlah_soal' => $mapel->soal_count,
                'jumlah_paket' => $mapel->paket_ujian_count,
            ]);

        return Inertia::render('Operator/Mapel', [
            'daftar' => $daftar,
            // Jurusan mapel dipilih dari jurusan yang sudah tertulis, supaya
            // mapel DKV pasti cocok dengan siswa DKV dan tidak tertulis dkv atau
            // Desain Komunikasi Visual.
            'pilihanJurusan' => SasaranMapel::jurusanSekolah($sekolahId),
            'pilihanAgama' => SasaranMapel::AGAMA,
            'pilihanJenjang' => collect(self::jenjangKelas($tahun))
                ->map(fn (int $tingkat) => ['tingkat' => $tingkat, 'nama' => PaketUjian::namaTingkat($tingkat)])
                ->all(),
        ]);
    }

    // Tombol Tidak diujikan di baris Belum ada paket pada Setoran soal,
    // keputusan pemilik produk 22 November 2026. Mapel lama berjenjang kosong
    // (semua jenjang), jadi tombol ini cara cepat membuang jenjang yang salah
    // tanpa membuka formulir mapel satu per satu.
    public function tidakDiujikan(Request $request, Mapel $mapel): RedirectResponse
    {
        $this->pastikanMilikSekolah($request, $mapel);

        $tingkat = (int) $request->validate(['tingkat' => ['required', 'integer', 'between:7,13']])['tingkat'];
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        abort_if($tahun === null, 409, 'Belum ada tahun ajaran yang dipakai.');

        $sisa = array_values(array_diff($mapel->tingkat ?? self::jenjangKelas($tahun), [$tingkat]));
        $nama = PaketUjian::namaTingkat($tingkat);

        // Larik kosong akan terbaca semua jenjang, kebalikan dari maksudnya.
        if ($sisa === []) {
            return back()->with('pesan', "{$mapel->nama} hanya untuk {$nama}. Hapus mata pelajarannya kalau tidak dipakai.");
        }

        $mapel->update(['tingkat' => $sisa]);

        return back()->with('berhasil', "{$mapel->nama} tidak lagi dihitung di {$nama}.");
    }

    private static function jenjangKelas(?TahunAjaran $tahun): array
    {
        return $tahun
            ? Kelas::where('tahun_ajaran_id', $tahun->id)->distinct()->orderBy('tingkat')->pluck('tingkat')->all()
            : [];
    }

    public function store(Request $request): RedirectResponse
    {
        $isian = $this->periksa($request);

        Mapel::create([...$isian, 'sekolah_id' => $request->user()->sekolah_id]);

        return back()->with('berhasil', "Mata pelajaran {$isian['nama']} sudah ditambahkan.");
    }

    public function update(Request $request, Mapel $mapel): RedirectResponse
    {
        $this->pastikanMilikSekolah($request, $mapel);

        $mapel->update($this->periksa($request, $mapel));

        return back()->with('berhasil', 'Mata pelajaran sudah diperbarui.');
    }

    public function destroy(Request $request, Mapel $mapel): RedirectResponse
    {
        $this->pastikanMilikSekolah($request, $mapel);

        if ($mapel->soal()->exists()) {
            return back()->with('pesan', 'Mata pelajaran ini sudah punya soal, jadi tidak bisa dihapus.');
        }

        // Paket kosong pun menahan mapelnya lewat kunci asing RESTRICT.
        if ($mapel->paketUjian()->exists()) {
            return back()->with('pesan', 'Mata pelajaran ini sudah dipakai paket ujian, jadi tidak bisa dihapus.');
        }

        // Buku nilai juga menahan mapelnya, dan isinya nilai rapor siswa.
        if (BukuNilai::where('mapel_id', $mapel->id)->exists()) {
            return back()->with('pesan', 'Mata pelajaran ini sudah punya buku nilai, jadi tidak bisa dihapus.');
        }

        $mapel->delete();

        return back()->with('berhasil', 'Mata pelajaran sudah dihapus.');
    }

    private function periksa(Request $request, ?Mapel $kecuali = null): array
    {
        $isian = $request->validate([
            'kode' => [
                'required', 'string', 'max:20',
                Rule::unique('mapel')
                    ->where('sekolah_id', $request->user()->sekolah_id)
                    ->ignore($kecuali),
            ],
            'nama' => ['required', 'string', 'max:100'],
            // Keduanya kosong berarti mapel umum. Paling banyak satu sasaran.
            'jurusan' => [
                'nullable', 'string',
                Rule::in(SasaranMapel::jurusanSekolah($request->user()->sekolah_id)->all()),
            ],
            'agama' => ['nullable', 'string', Rule::in(SasaranMapel::AGAMA), 'prohibits:jurusan'],
            // Kosong berarti semua jenjang.
            'tingkat' => ['nullable', 'array'],
            'tingkat.*' => ['integer', 'between:7,13'],
        ], [
            'kode.unique' => 'Kode itu sudah dipakai mata pelajaran lain. Pakai kode yang berbeda.',
            'kode.required' => 'Tulis kode singkatnya, contohnya MTK.',
            'nama.required' => 'Tulis nama mata pelajarannya.',
            'jurusan.in' => 'Pilih jurusan dari daftar.',
            'agama.in' => 'Pilih agama dari daftar.',
            'agama.prohibits' => 'Pilih jurusan atau agama, salah satu saja.',
        ], [
            'kode' => 'kode',
            'nama' => 'nama mata pelajaran',
        ]);

        $tingkat = array_values(array_unique(array_map('intval', $isian['tingkat'] ?? [])));
        sort($tingkat);

        return [...$isian, 'tingkat' => $tingkat ?: null];
    }
}
