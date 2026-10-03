<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Soal;
use App\Models\Stimulus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Keputusan pemilik produk 27 September 2026: guru boleh menghapus paket
// draf, operator juga paket yang sudah diajukan. Paket terkunci atau yang
// sudah dipakai siswa tidak bisa dihapus siapapun.
class HapusPaketTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();

        // Sekalian menyiapkan satu paket yang sudah dipakai peserta.
        $this->siapkanSesi();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
    }

    public function test_guru_menghapus_paket_draf_beserta_soal_dan_ceritanya(): void
    {
        $paket = $this->paketBerisi(['status' => 'draf']);
        $idSoal = $paket->soal()->pluck('soal.id')->all();

        $this->actingAs($this->guru)->delete('/guru/paket/'.$paket->id)
            ->assertRedirect('/guru/paket');

        $this->assertNull(PaketUjian::find($paket->id));
        $this->assertSame(0, Soal::whereIn('id', $idSoal)->count());
        $this->assertSame(0, Stimulus::count());
    }

    public function test_guru_tidak_bisa_menghapus_paket_yang_sudah_diajukan(): void
    {
        $paket = $this->paketBerisi(['status' => 'diajukan']);

        $this->actingAs($this->guru)->delete('/guru/paket/'.$paket->id)->assertSessionHas('pesan');

        $this->assertNotNull(PaketUjian::find($paket->id));
    }

    public function test_guru_yang_tidak_mengampu_mapel_itu_tidak_bisa_menghapus(): void
    {
        $paket = $this->paketBerisi(['status' => 'draf']);
        $lain = $this->buatAkun(Peran::Guru, 'sari');

        $this->actingAs($lain)->delete('/guru/paket/'.$paket->id)->assertNotFound();

        $this->assertNotNull(PaketUjian::find($paket->id));
    }

    public function test_operator_menghapus_paket_yang_sudah_diajukan(): void
    {
        $paket = $this->paketBerisi(['status' => 'diajukan']);

        $this->actingAs($this->operator)->delete('/operator/paket/'.$paket->id)
            ->assertRedirect('/operator/paket');

        $this->assertNull(PaketUjian::find($paket->id));
    }

    public function test_paket_terkunci_tidak_bisa_dihapus_siapapun(): void
    {
        $paket = $this->paketBerisi(['status' => 'terkunci', 'dikunci_pada' => now()]);

        $this->actingAs($this->operator)->delete('/operator/paket/'.$paket->id)->assertSessionHas('pesan');
        $this->actingAs($this->guru)->delete('/guru/paket/'.$paket->id)->assertSessionHas('pesan');

        $this->assertNotNull(PaketUjian::find($paket->id));
    }

    // Paket yang sudah punya peserta tidak bisa dihapus walaupun statusnya
    // dikembalikan ke draf, karena nilainya bergantung pada isinya.
    public function test_paket_yang_sudah_dipakai_peserta_tidak_bisa_dihapus(): void
    {
        $this->paket->update(['status' => 'draf']);

        $this->actingAs($this->operator)->delete('/operator/paket/'.$this->paket->id)->assertSessionHas('pesan');

        $this->assertNotNull(PaketUjian::find($this->paket->id));
    }

    private function paketBerisi(array $ganti): PaketUjian
    {
        $paket = $this->buatPaketDraf($ganti);

        foreach ($this->isiBankSoal(2, 'Aljabar') as $nomor => $soal) {
            $paket->soal()->attach($soal->id, ['urutan' => $nomor + 1, 'bobot' => 1]);
        }

        $cerita = $paket->stimulus()->create(['teks' => 'Bacaan.']);
        $paket->soal()->first()->update(['stimulus_id' => $cerita->id]);

        return $paket;
    }
}
