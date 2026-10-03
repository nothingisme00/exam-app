<?php

namespace Tests\Feature\Guru;

use App\Models\PaketUjian;
use App\Models\Soal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Pilihan ganda kompleks punya lebih dari satu jawaban benar. Penilaian
// proporsionalnya ada di PenilaiOtomatis, dan di sini yang dijaga adalah
// bentuk soalnya waktu ditulis guru.
class PilihanGandaKompleksTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private PaketUjian $paket;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->paket = $this->buatPaketDraf();
    }

    public function test_soal_pgk_tersimpan_dengan_lebih_dari_satu_kunci(): void
    {
        $this->tulis($this->isianPgk())->assertSessionHas('berhasil');

        $soal = $this->paket->soal()->with('pilihan')->firstOrFail();

        $this->assertSame('pgk', $soal->jenis);
        $this->assertCount(4, $soal->pilihan);
        $this->assertSame(
            ['2', '5'],
            $soal->pilihan->where('benar', true)->sortBy('urutan')->pluck('teks')->values()->all(),
        );
    }

    public function test_pgk_tanpa_kunci_ditolak(): void
    {
        $this->tulis($this->isianPgk(['kunci' => []]))->assertSessionHasErrors('kunci');

        $this->assertSame(0, Soal::count());
    }

    public function test_kunci_pgk_tidak_boleh_menunjuk_pilihan_kosong(): void
    {
        $this->tulis($this->isianPgk(['kunci' => [0, 4]]))->assertSessionHasErrors('kunci');

        $this->assertSame(0, Soal::count());
    }

    public function test_pilihan_ganda_biasa_tetap_hanya_satu_kunci(): void
    {
        $this->tulis($this->isianPilihanGanda(['kunci' => [0, 1]]))->assertSessionHasErrors('kunci');

        $this->assertSame(0, Soal::count());
    }

    private function tulis(array $isian): TestResponse
    {
        return $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/soal', $isian);
    }
}
