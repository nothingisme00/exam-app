<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Keputusan pemilik produk 16 November 2026: sesudah impor guru, wali kelas
// semua kelas diatur di satu tabel, bukan dibuka satu kelas sekali lewat
// layar Siswa.
class WaliKelasTest extends TestCase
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

    public function test_layar_membawa_kelas_aktif_dan_guru_aktif(): void
    {
        $rina = $this->guru('Rina Wulandari', 'rina');
        $this->guru('Pak Pensiun', 'pensiun', aktif: false);
        $this->kelas('XI DKV', 11, $rina);
        $this->kelas('X DKV', 10);

        $lalu = TahunAjaran::create(['sekolah_id' => $this->operator->sekolah_id, 'nama' => '2025/2026', 'semester' => 2, 'aktif' => false]);
        Kelas::create(['sekolah_id' => $this->operator->sekolah_id, 'tahun_ajaran_id' => $lalu->id, 'nama' => 'X LAMA', 'tingkat' => 10]);

        $this->actingAs($this->operator)->get('/operator/staf/wali-kelas')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/WaliKelas')
                ->has('kelas', 2)
                ->where('kelas.0.nama', 'X DKV')
                ->where('kelas.0.wali_kelas_id', null)
                ->where('kelas.1.wali_kelas_id', $rina->id)
                ->has('guru', 1)
                ->where('guru.0.nama', 'Rina Wulandari')
        );
    }

    public function test_simpan_mengisi_dan_mengosongkan_wali_kelas(): void
    {
        $rina = $this->guru('Rina Wulandari', 'rina');
        $budi = $this->guru('Budi Santoso', 'budi');
        $dkv = $this->kelas('X DKV', 10, $rina);
        $tkj = $this->kelas('X TKJ', 10);

        $this->actingAs($this->operator)->put('/operator/staf/wali-kelas', [
            'wali' => [$dkv->id => null, $tkj->id => $budi->id],
        ])->assertSessionHas('berhasil');

        $this->assertNull($dkv->fresh()->wali_kelas_id);
        $this->assertSame($budi->id, $tkj->fresh()->wali_kelas_id);
    }

    public function test_kelas_tahun_lalu_dan_guru_nonaktif_ditolak(): void
    {
        $pensiun = $this->guru('Pak Pensiun', 'pensiun', aktif: false);
        $dkv = $this->kelas('X DKV', 10);

        $lalu = TahunAjaran::create(['sekolah_id' => $this->operator->sekolah_id, 'nama' => '2025/2026', 'semester' => 2, 'aktif' => false]);
        $lama = Kelas::create(['sekolah_id' => $this->operator->sekolah_id, 'tahun_ajaran_id' => $lalu->id, 'nama' => 'X LAMA', 'tingkat' => 10]);
        $rina = $this->guru('Rina Wulandari', 'rina');

        $this->actingAs($this->operator)->put('/operator/staf/wali-kelas', [
            'wali' => [$dkv->id => $pensiun->id],
        ])->assertSessionHasErrors();

        $this->actingAs($this->operator)->put('/operator/staf/wali-kelas', [
            'wali' => [$lama->id => $rina->id],
        ])->assertSessionHasErrors();

        $this->assertNull($dkv->fresh()->wali_kelas_id);
        $this->assertNull($lama->fresh()->wali_kelas_id);
    }

    // Alamat ini tidak berparameter model, jadi tidak ikut jaring
    // IsolasiSekolahTest. Penjaganya di sini.
    public function test_kelas_dan_guru_sekolah_lain_ditolak(): void
    {
        $dkv = $this->kelas('X DKV', 10);
        $rina = $this->guru('Rina Wulandari', 'rina');

        $lain = Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true]);
        $tahunLain = TahunAjaran::create(['sekolah_id' => $lain->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);
        $kelasLain = Kelas::create(['sekolah_id' => $lain->id, 'tahun_ajaran_id' => $tahunLain->id, 'nama' => 'X RPL', 'tingkat' => 10]);
        $guruLain = Pengguna::create([
            'sekolah_id' => $lain->id, 'peran' => Peran::Guru, 'nama' => 'Guru Tetangga',
            'identitas' => 'tetangga', 'kata_sandi' => 'rahasia123', 'aktif' => true,
        ]);

        $this->actingAs($this->operator)->put('/operator/staf/wali-kelas', ['wali' => [$kelasLain->id => $rina->id]])
            ->assertSessionHasErrors();
        $this->actingAs($this->operator)->put('/operator/staf/wali-kelas', ['wali' => [$dkv->id => $guruLain->id]])
            ->assertSessionHasErrors();

        $this->assertNull($kelasLain->fresh()->wali_kelas_id);
        $this->assertNull($dkv->fresh()->wali_kelas_id);
    }

    private function guru(string $nama, string $identitas, bool $aktif = true): Pengguna
    {
        return Pengguna::create([
            'sekolah_id' => $this->operator->sekolah_id,
            'peran' => Peran::Guru,
            'nama' => $nama,
            'identitas' => $identitas,
            'kata_sandi' => 'rahasia123',
            'aktif' => $aktif,
        ]);
    }

    private function kelas(string $nama, int $tingkat, ?Pengguna $wali = null): Kelas
    {
        return Kelas::create([
            'sekolah_id' => $this->operator->sekolah_id,
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $nama,
            'tingkat' => $tingkat,
            'wali_kelas_id' => $wali?->id,
        ]);
    }
}
