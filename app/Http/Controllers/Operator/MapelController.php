<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\MapelRequest;
use App\Models\BukuNilai;
use App\Models\Mapel;
use App\Models\TahunAjaran;
use App\Support\SasaranMapel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        ]);
    }

    public function store(MapelRequest $request): RedirectResponse
    {
        $isian = $request->validated();

        Mapel::create([...$isian, 'sekolah_id' => $request->user()->sekolah_id]);

        return back()->with('berhasil', "Mata pelajaran {$isian['nama']} sudah ditambahkan.");
    }

    public function update(MapelRequest $request, Mapel $mapel): RedirectResponse
    {
        $mapel->update($request->validated());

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
}
