<?php

namespace App\Http\Controllers\Operator;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\PindahKelasRequest;
use App\Http\Requests\Operator\SiswaRequest;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\TahunAjaran;
use App\Support\AbsenKelas;
use App\Support\DataSiswaExcel;
use App\Support\JadwalSiswa;
use App\Support\KataSandiKartu;
use App\Support\SasaranMapel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Siswa satu per satu. Impor seluruh sekolah ada di ImporSiswaController, dan
// kelasnya diurus dari layar ini juga lewat KelasController.
// Username dan kata sandinya dibuat sistem. Kata sandi ikut disimpan di
// kata_sandi_kartu supaya kartu ujian bisa dicetak ulang tanpa mengganti kata
// sandi yang sudah dipegang siswa. NISN hanya data, bukan nama masuk.
class SiswaController extends Controller
{
    public function index(Request $request): Response
    {
        $sekolahId = $request->user()->sekolah_id;
        $tahun = TahunAjaran::aktif($sekolahId);

        $daftarKelas = $tahun
            ? Kelas::where('tahun_ajaran_id', $tahun->id)->orderBy('tingkat')->orderBy('nama')->get()
            : collect();
        $ringkas = SasaranMapel::ringkasKelas($daftarKelas->pluck('id'));

        // Tingkat dan jurusan kelas ikut karena kelas diurus dari layar ini
        // juga, lewat formulir Tambah dan Ubah kelas. Jurusan siswa di
        // dalamnya dipakai centang Jurusan untuk memendekkan pilihan kelas.
        $kelas = $daftarKelas->map(fn (Kelas $satu) => [
            'id' => $satu->id,
            'nama' => $satu->nama,
            'tingkat' => $satu->tingkat,
            'jenjang' => PaketUjian::namaTingkat($satu->tingkat),
            'jurusan' => $satu->jurusan,
            'jurusan_siswa' => array_keys($ringkas[$satu->id]['jurusan']),
            'wali_kelas_id' => $satu->wali_kelas_id,
            'jumlah_siswa' => $ringkas[$satu->id]['jumlah'],
        ]);

        $terpilih = $kelas->firstWhere('id', (int) $request->query('kelas')) ?? $kelas->first();

        return Inertia::render('Operator/Siswa', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'kelas' => $kelas,
            'pilihanJurusan' => SasaranMapel::jurusanSekolah($sekolahId),
            'pilihanAgama' => SasaranMapel::AGAMA,
            'guru' => Pengguna::where('sekolah_id', $request->user()->sekolah_id)
                ->where('peran', Peran::Guru)->where('aktif', true)
                ->orderBy('nama')->get(['id', 'nama']),
            'kelasTerpilih' => $terpilih,
            'siswa' => $terpilih ? $this->siswa($terpilih['id']) : [],
        ]);
    }

    public function store(SiswaRequest $request): RedirectResponse
    {
        $isian = $request->validated();
        $kelas = $this->kelas($request, $isian['kelas_id']);

        DB::transaction(function () use ($request, $isian, $kelas) {
            $kartu = KataSandiKartu::buat();

            $siswa = Pengguna::create([
                'sekolah_id' => $request->user()->sekolah_id,
                'peran' => Peran::Siswa,
                'nama' => $isian['nama'],
                'identitas' => KataSandiKartu::usernameBaru($request->user()->sekolah_id),
                'nomor_induk' => $isian['nomor_induk'],
                'jurusan' => $isian['jurusan'] ?? $kelas->jurusan,
                'agama' => $isian['agama'] ?? null,
                'kata_sandi' => $kartu,
                'kata_sandi_kartu' => $kartu,
                'aktif' => true,
            ]);

            $kelas->siswa()->attach($siswa->id, ['nomor_absen' => $isian['nomor_absen'] ?? null]);
        });

        return back()->with('berhasil', "{$isian['nama']} sudah masuk daftar. Kata sandinya tercetak di kartu ujian.");
    }

    public function update(SiswaRequest $request, Pengguna $siswa): RedirectResponse
    {
        $isian = $request->validated();
        $kelas = $this->kelas($request, $isian['kelas_id']);

        DB::transaction(function () use ($isian, $kelas, $siswa) {
            $siswa->update([
                'nama' => $isian['nama'],
                'nomor_induk' => $isian['nomor_induk'],
                'jurusan' => $isian['jurusan'] ?? $kelas->jurusan,
                'agama' => $isian['agama'] ?? null,
            ]);

            // Hanya kelas di tahun ajaran yang sama yang diganti. Dulu sync
            // membuang kelas semester lalu juga, jadi daftar hadir dan ekspor
            // ujian lama kehilangan kelasnya. Audit 12 Oktober 2026.
            $siswa->kelas()->detach(
                $siswa->kelas()->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->pluck('kelas.id')
            );
            $siswa->kelas()->attach($kelas->id, ['nomor_absen' => $isian['nomor_absen'] ?? null]);
        });

        // Jadwal dan daftar hadir ikut agama dan jurusan yang baru, 29
        // November 2026. Jalan di tiap simpan, bukan hanya kalau agamanya
        // berubah, supaya siswa yang dulu terlewat cukup disimpan sekali lagi.
        $jadwal = JadwalSiswa::ikutiSasaran(collect([$siswa]));

        return back()->with(JadwalSiswa::kabar($jadwal, 'Data siswa sudah diperbarui.'));
    }

    // Semua siswa dalam satu berkas Excel bertabel dan berslicer, keputusan
    // pemilik produk 8 Desember 2026.
    public function unduh(Request $request): BinaryFileResponse
    {
        [$jalur, $nama] = DataSiswaExcel::buat($request->user()->sekolah);

        return response()->download($jalur, $nama, [
            'content-type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    // Beberapa siswa pindah kelas sekaligus, keputusan pemilik produk 16
    // November 2026, misalnya memecah X FARMASI yang terlanjur satu kelas ke
    // X FARMASI A dan B. Aturannya sama dengan update: hanya kelas di tahun
    // ajaran yang sama yang diganti.
    public function pindah(PindahKelasRequest $request): RedirectResponse
    {
        $tahun = $request->tahun;
        $isian = $request->validated();

        $kelas = Kelas::findOrFail($isian['kelas_id']);

        DB::transaction(function () use ($isian, $kelas, $tahun) {
            DB::table('anggota_kelas')
                ->whereIn('siswa_id', $isian['siswa_id'])
                ->whereIn('kelas_id', Kelas::where('tahun_ajaran_id', $tahun->id)->select('id'))
                ->delete();

            $kelas->siswa()->attach(array_unique($isian['siswa_id']));
        });

        return back()->with('berhasil', count(array_unique($isian['siswa_id'])).' siswa dipindah ke '.$kelas->nama.'.');
    }

    // Dipakai saat kartu hilang dan admin ingin kata sandi yang benar benar
    // baru. Kalau kartunya hanya rusak, cukup cetak ulang tanpa menyentuh ini.
    public function kataSandi(Request $request, Pengguna $siswa): RedirectResponse
    {
        $this->pastikanSiswa($request, $siswa);

        $kartu = KataSandiKartu::buat();

        $siswa->update(['kata_sandi' => $kartu, 'kata_sandi_kartu' => $kartu]);

        return back()->with('berhasil', "Kata sandi {$siswa->nama} sudah diganti. Cetak ulang kartunya.");
    }

    public function destroy(Request $request, Pengguna $siswa): RedirectResponse
    {
        $this->pastikanSiswa($request, $siswa);

        if ($siswa->pesertaUjian()->exists()) {
            return back()->with('pesan', 'Siswa ini sudah pernah ikut ujian, jadi datanya tidak bisa dihapus.');
        }

        $siswa->delete();

        return back()->with('berhasil', 'Siswa sudah dihapus.');
    }

    // Urutannya baris buku absen, sama dengan Bagi kelas di Jadwalkan ujian dan
    // nomor di daftar hadir.
    private function siswa(int $kelasId): array
    {
        return AbsenKelas::urutkan(Kelas::find($kelasId)->siswa()
            ->get(['pengguna.id', 'nama', 'identitas', 'nomor_induk', 'jurusan', 'agama', 'aktif']))
            ->map(fn (Pengguna $siswa) => [
                'id' => $siswa->id,
                'nama' => $siswa->nama,
                'identitas' => $siswa->identitas,
                'nomor_induk' => $siswa->nomor_induk,
                'jurusan' => $siswa->jurusan,
                'agama' => $siswa->agama,
                'nomor_absen' => $siswa->pivot->nomor_absen,
            ])
            ->all();
    }

    private function kelas(Request $request, int $kelasId): Kelas
    {
        $kelas = Kelas::findOrFail($kelasId);

        $this->pastikanMilikSekolah($request, $kelas);

        return $kelas;
    }

    public static function pastikanSiswa(Request $request, Pengguna $siswa): void
    {
        self::pastikanMilikSekolah($request, $siswa);

        abort_unless($siswa->peran === Peran::Siswa, 404);
    }
}
