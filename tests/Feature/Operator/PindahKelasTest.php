<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Keputusan pemilik produk 16 November 2026: siswa yang terlanjur masuk satu
// kelas X FARMASI bisa dipecah ke X FARMASI A dan B sekaligus, tidak satu per
// satu lewat Ubah siswa.
class PindahKelasTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    private Pengguna $operator;

    private TahunAjaran $tahun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
        $this->tahun = TahunAjaran::create([
            'sekolah_id' => $this->operator->sekolah_id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true,
        ]);
    }

    public function test_beberapa_siswa_pindah_kelas_sekaligus_dan_kelas_lama_tahun_lalu_tetap(): void
    {
        $asal = $this->kelas('X FARMASI');
        $tujuan = $this->kelas('X FARMASI B');
        [$angel, $asyifa, $devira] = $this->siswa($asal, ['Angel', 'Asyifa', 'Devira']);

        $lalu = TahunAjaran::create(['sekolah_id' => $this->operator->sekolah_id, 'nama' => '2025/2026', 'semester' => 2, 'aktif' => false]);
        $kelasLalu = Kelas::create(['sekolah_id' => $this->operator->sekolah_id, 'tahun_ajaran_id' => $lalu->id, 'nama' => 'IX A', 'tingkat' => 9]);
        $kelasLalu->siswa()->attach($angel->id);

        $this->actingAs($this->operator)->post('/operator/siswa/pindah', [
            'siswa_id' => [$angel->id, $asyifa->id],
            'kelas_id' => $tujuan->id,
        ])->assertSessionHas('berhasil', '2 siswa dipindah ke X FARMASI B.');

        $this->assertSame(['Devira'], $asal->siswa()->pluck('nama')->all());
        $this->assertEqualsCanonicalizing(['Angel', 'Asyifa'], $tujuan->siswa()->pluck('nama')->all());
        $this->assertSame(['Angel'], $kelasLalu->siswa()->pluck('nama')->all());
    }

    public function test_kelas_tahun_lalu_dan_milik_sekolah_lain_ditolak(): void
    {
        $asal = $this->kelas('X FARMASI');
        [$angel] = $this->siswa($asal, ['Angel']);

        $lalu = TahunAjaran::create(['sekolah_id' => $this->operator->sekolah_id, 'nama' => '2025/2026', 'semester' => 2, 'aktif' => false]);
        $kelasLalu = Kelas::create(['sekolah_id' => $this->operator->sekolah_id, 'tahun_ajaran_id' => $lalu->id, 'nama' => 'IX A', 'tingkat' => 9]);

        $lain = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tahunLain = TahunAjaran::create(['sekolah_id' => $lain->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        $kelasLain = Kelas::create(['sekolah_id' => $lain->id, 'tahun_ajaran_id' => $tahunLain->id, 'nama' => 'X RPL', 'tingkat' => 10]);

        foreach ([$kelasLalu, $kelasLain] as $tujuan) {
            $this->actingAs($this->operator)->post('/operator/siswa/pindah', [
                'siswa_id' => [$angel->id], 'kelas_id' => $tujuan->id,
            ])->assertSessionHasErrors('kelas_id');
        }

        $this->assertSame(['Angel'], $asal->siswa()->pluck('nama')->all());
    }

    public function test_siswa_sekolah_lain_ditolak(): void
    {
        $tujuan = $this->kelas('X FARMASI B');

        $lain = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $orangLain = Pengguna::create([
            'sekolah_id' => $lain->id, 'peran' => Peran::Siswa, 'nama' => 'Siswa Tetangga',
            'identitas' => 'tetangga1', 'kata_sandi' => 'rahasia123',
        ]);

        $this->actingAs($this->operator)->post('/operator/siswa/pindah', [
            'siswa_id' => [$orangLain->id], 'kelas_id' => $tujuan->id,
        ])->assertSessionHasErrors('siswa_id.0');

        $this->assertSame(0, $tujuan->siswa()->count());
    }

    private function kelas(string $nama): Kelas
    {
        return Kelas::create([
            'sekolah_id' => $this->operator->sekolah_id, 'tahun_ajaran_id' => $this->tahun->id, 'nama' => $nama, 'tingkat' => 10,
        ]);
    }

    private function siswa(Kelas $kelas, array $nama): array
    {
        return array_map(function ($satu) use ($kelas) {
            $akun = Pengguna::create([
                'sekolah_id' => $this->operator->sekolah_id, 'peran' => Peran::Siswa, 'nama' => $satu,
                'identitas' => strtolower($satu).'01', 'kata_sandi' => 'rahasia123',
            ]);
            $kelas->siswa()->attach($akun->id, ['nomor_absen' => 1]);

            return $akun;
        }, $nama);
    }
}
