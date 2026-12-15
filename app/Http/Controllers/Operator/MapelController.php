<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\JenjangMapelRequest;
use App\Http\Requests\Operator\MapelRequest;
use App\Models\BukuNilai;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\TahunAjaran;
use App\Support\JadwalSiswa;
use App\Support\SasaranMapel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MapelController extends Controller
{
    public function index(Request $request): Response
    {
        $sekolahId = $request->user()->sekolah_id;
        $tahun = TahunAjaran::aktif($sekolahId);

        // Siswa yang sudah dijadwalkan dan belum masuk, per mapel, untuk kartu
        // tanya sebelum kategori diganti.
        $terjadwal = PesertaUjian::join('paket_ujian as p', 'p.id', '=', 'peserta_ujian.paket_id')
            ->join('sesi_ujian as s', 's.id', '=', 'peserta_ujian.sesi_id')
            ->where('p.sekolah_id', $sekolahId)
            ->where('s.status', 'terjadwal')
            ->where('peserta_ujian.status', 'belum_masuk')
            ->groupBy('p.mapel_id')
            ->select('p.mapel_id', DB::raw('count(distinct peserta_ujian.siswa_id) as jumlah'))
            ->toBase()
            ->pluck('jumlah', 'mapel_id');

        $daftar = Mapel::where('sekolah_id', $sekolahId)
            ->withCount(['soal', 'paketUjian' => fn ($kueri) => $kueri->where('tahun_ajaran_id', $tahun?->id)])
            // Nama yang sama, misalnya Dasar Program Keahlian di tiap jurusan,
            // tidak bertukar baris sesudah tombol jenjangnya diketuk.
            ->orderBy('nama')->orderBy('id')
            ->get()
            ->map(fn (Mapel $mapel) => [
                'id' => $mapel->id,
                'kode' => $mapel->kode,
                'nama' => $mapel->nama,
                'jurusan' => $mapel->jurusan,
                'agama' => $mapel->agama,
                'tingkat' => $mapel->tingkat,
                'jumlah_soal' => $mapel->soal_count,
                'jumlah_paket' => $mapel->paket_ujian_count,
                'jumlah_terjadwal' => (int) ($terjadwal[$mapel->id] ?? 0),
            ]);

        // Jenjang yang punya kelas tahun ini ditambah yang sudah tertulis di
        // mapel. Sekolah baru mengisi mapel sebelum siswa, jadi tanpa kelas
        // pun pilihannya tetap ada.
        $jenjang = Kelas::where('tahun_ajaran_id', $tahun?->id)->distinct()->pluck('tingkat')
            ->merge($daftar->pluck('tingkat')->flatten()->filter())
            ->unique()->sort()->values()
            ->whenEmpty(fn () => collect([10, 11, 12]));

        return Inertia::render('Operator/Mapel', [
            'daftar' => $daftar,
            // Jurusan mapel dipilih dari jurusan yang sudah tertulis, supaya
            // mapel DKV pasti cocok dengan siswa DKV dan tidak tertulis dkv atau
            // Desain Komunikasi Visual.
            'pilihanJurusan' => SasaranMapel::jurusanSekolah($sekolahId),
            'pilihanAgama' => SasaranMapel::AGAMA,
            'pilihanJenjang' => $jenjang->map(fn (int $satu) => ['tingkat' => $satu, 'nama' => PaketUjian::namaTingkat($satu)]),
        ]);
    }

    // Tombol X, XI, XII di daftar, keputusan pemilik produk 15 Desember 2026.
    // Paket dan buku nilai yang sudah ada tidak disentuh, jadi operator cukup
    // diberi tahu kalau ada paket di jenjang yang baru saja dilepas.
    public function jenjang(JenjangMapelRequest $request, Mapel $mapel): RedirectResponse
    {
        $mapel->update(['tingkat' => $request->validated('tingkat')]);

        $sisa = $mapel->tingkat === null ? 0 : $mapel->paketUjian()
            ->where('tahun_ajaran_id', TahunAjaran::aktif($mapel->sekolah_id)?->id)
            ->whereNotIn('tingkat', $mapel->tingkat)
            ->count();

        return back()->with('berhasil', $mapel->nama.' untuk '.($mapel->sebutJenjang() ?? 'semua jenjang').'.'
            .($sisa ? " {$sisa} paket di jenjang lain tetap dipakai." : ''));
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

        // Siswa yang sudah dijadwalkan ikut kategori yang baru, 29 November
        // 2026. Layar menanyakannya dulu, karena bisa memindah ratusan siswa.
        $jadwal = JadwalSiswa::ikutiSasaran($mapel->wasChanged(['jurusan', 'agama'])
            ? Pengguna::whereIn('id', PesertaUjian::where('status', 'belum_masuk')
                ->whereIn('paket_id', $mapel->paketUjian()->select('id'))
                ->select('siswa_id'))->get()
            : collect());

        return back()->with(JadwalSiswa::kabar($jadwal, 'Mata pelajaran sudah diperbarui.'));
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
