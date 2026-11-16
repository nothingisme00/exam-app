<?php

namespace App\Http\Controllers\Operator;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\TahunAjaran;
use App\Support\KataSandiKartu;
use App\Support\SasaranMapel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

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

    public function store(Request $request): RedirectResponse
    {
        $isian = $this->periksa($request);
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

    public function update(Request $request, Pengguna $siswa): RedirectResponse
    {
        $this->pastikanSiswa($request, $siswa);

        $isian = $this->periksa($request, $siswa);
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

        return back()->with('berhasil', 'Data siswa sudah diperbarui.');
    }

    // Beberapa siswa pindah kelas sekaligus, keputusan pemilik produk 16
    // November 2026, misalnya memecah X FARMASI yang terlanjur satu kelas ke
    // X FARMASI A dan B. Aturannya sama dengan update: hanya kelas di tahun
    // ajaran yang sama yang diganti.
    public function pindah(Request $request): RedirectResponse
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);
        abort_if($tahun === null, 409, 'Belum ada tahun ajaran yang dipakai.');

        $isian = $request->validate([
            'kelas_id' => ['required', Rule::exists('kelas', 'id')->where('tahun_ajaran_id', $tahun->id)],
            'siswa_id' => ['required', 'array', 'min:1', 'max:200'],
            'siswa_id.*' => [
                Rule::exists('pengguna', 'id')
                    ->where('sekolah_id', $request->user()->sekolah_id)
                    ->where('peran', Peran::Siswa->value),
            ],
        ], [
            'kelas_id.required' => 'Pilih kelas tujuannya.',
            'kelas_id.exists' => 'Kelas itu bukan kelas tahun ajaran ini.',
            'siswa_id.required' => 'Centang dulu siswa yang mau dipindah.',
        ], ['kelas_id' => 'kelas', 'siswa_id' => 'siswa', 'siswa_id.*' => 'siswa']);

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

    private function siswa(int $kelasId): array
    {
        return Kelas::find($kelasId)->siswa()
            ->orderByRaw('anggota_kelas.nomor_absen nulls last')
            ->orderBy('nama')
            ->get(['pengguna.id', 'nama', 'identitas', 'nomor_induk', 'jurusan', 'agama', 'aktif'])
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

    private function periksa(Request $request, ?Pengguna $kecuali = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'nomor_induk' => [
                'required', 'string', 'max:50',
                Rule::unique('pengguna', 'nomor_induk')
                    ->where('sekolah_id', $request->user()->sekolah_id)
                    ->ignore($kecuali),
            ],
            'kelas_id' => ['required', 'integer'],
            'nomor_absen' => ['nullable', 'integer', 'between:1,99'],
            // Jurusan bebas ditulis, karena jurusan baru lahir dari siswanya.
            // Kosong berarti ikut jurusan kelas.
            'jurusan' => ['nullable', 'string', 'max:50'],
            'agama' => ['nullable', 'string', Rule::in(SasaranMapel::AGAMA)],
        ], [
            'nomor_induk.unique' => 'NISN itu sudah terpakai. Periksa lagi, mungkin siswanya sudah pernah dimasukkan.',
            'nomor_induk.required' => 'Tulis NISN siswa.',
            'nama.required' => 'Tulis nama lengkap siswa.',
            'kelas_id.required' => 'Pilih kelasnya.',
        ], [
            'nama' => 'nama',
            'nomor_induk' => 'NISN',
            'kelas_id' => 'kelas',
            'nomor_absen' => 'nomor absen',
        ]);
    }

    private function kelas(Request $request, int $kelasId): Kelas
    {
        $kelas = Kelas::findOrFail($kelasId);

        $this->pastikanMilikSekolah($request, $kelas);

        return $kelas;
    }

    private function pastikanSiswa(Request $request, Pengguna $siswa): void
    {
        $this->pastikanMilikSekolah($request, $siswa);

        abort_unless($siswa->peran === Peran::Siswa, 404);
    }
}
