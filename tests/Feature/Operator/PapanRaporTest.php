<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\BukuNilai;
use App\Models\Pengguna;
use App\Support\NilaiRapor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Papan rapor operator, PRD bagian 7.11.
class PapanRaporTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();

        $this->operator = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Operator,
            'nama' => 'Operator',
            'identitas' => 'admin',
            'kata_sandi' => 'rahasia123',
        ]);
    }

    private function buku(): BukuNilai
    {
        return BukuNilai::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'kelas_id' => $this->kelas->id,
            'mapel_id' => $this->mapel->id,
            'guru_id' => $this->guru->id,
            'kalimat_atas' => 'A', 'kalimat_tengah' => 'B', 'kalimat_bawah' => 'C',
        ]);
    }

    public function test_papan_menampilkan_kemajuan_tiap_kelas(): void
    {
        NilaiRapor::kirim($this->buku(), 'tengah');

        $this->actingAs($this->operator)->get('/operator/rapor')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/PapanRapor')
                ->has('kelas', 1)
                ->where('kelas.0.nama', 'XII DKV 1')
                ->where('kelas.0.jenjang', 'Kelas XII')
                ->where('kelas.0.buku.0.mapel', 'Matematika')
                ->where('kelas.0.buku.0.tengah', true)
                ->where('kelas.0.buku.0.akhir', false));
    }

    // Buku yang salah diambil dilepas, nilainya tetap, dan guru lain bisa
    // mengambilnya.
    public function test_lepaskan_mengosongkan_pemegang(): void
    {
        $buku = $this->buku();
        $buku->kolom()->create(['nama' => 'Harian 1', 'urutan' => 1]);

        $this->actingAs($this->operator)->post('/operator/rapor/lepaskan/'.$buku->id)->assertSessionHas('berhasil');

        $this->assertNull($buku->fresh()->guru_id);
        $this->assertSame(1, $buku->kolom()->count());
    }
}
