<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\PeriodeSetoran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Guru tetap boleh mengirim paket sesudah tenggat setoran, hanya ditandai
// Terlambat di layar operator dan guru. Keputusan pemilik produk 20 November
// 2026.
class KirimTerlambatTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();

        PeriodeSetoran::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'jenis_ujian' => 'UAS',
            'tenggat' => '2026-12-01',
        ]);
    }

    public function test_paket_dikirim_sesudah_tenggat_tetap_diterima_dan_terlambat(): void
    {
        $paket = $this->paketBersoal();

        $this->travelTo('2026-12-02 08:00');
        $this->kirim($paket)->assertSessionHas('berhasil');

        $this->assertSame('diajukan', $paket->fresh()->status);
        $this->assertTerlambat(true);
    }

    public function test_dikirim_pada_hari_tenggat_belum_terlambat(): void
    {
        $paket = $this->paketBersoal();

        $this->travelTo('2026-12-01 23:30');
        $this->kirim($paket);

        $this->assertTerlambat(false);
    }

    public function test_kiriman_ulang_sesudah_dikembalikan_memakai_tanggal_pertama(): void
    {
        $paket = $this->paketBersoal();

        $this->travelTo('2026-11-30 08:00');
        $this->kirim($paket);
        $paket->update(['status' => 'draf', 'catatan_panitia' => 'Perbaiki soal 1']);

        $this->travelTo('2026-12-05 08:00');
        $this->kirim($paket);

        $this->assertSame('2026-11-30', $paket->fresh()->diajukan_pada->toDateString());
        $this->assertTerlambat(false);
    }

    public function test_paket_tanpa_tenggat_tidak_pernah_terlambat(): void
    {
        $paket = $this->paketBersoal(['jenis_ujian' => 'UTS']);

        $this->travelTo('2027-01-10 08:00');
        $this->kirim($paket);

        $this->assertTerlambat(false);
    }

    public function test_tanda_terlambat_sampai_di_layar_operator_dan_guru(): void
    {
        $paket = $this->paketBersoal();
        $this->travelTo('2026-12-03 08:00');
        $this->kirim($paket);

        $operator = $this->buatAkun(Peran::Operator, 'panitia');

        $this->actingAs($operator)->get('/operator/setoran')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('tagihan.0.terlambat', true)
        );
        $this->actingAs($operator)->get('/operator/paket')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('menunggu.0.terlambat', true)
        );
        $this->actingAs($operator)->get('/operator')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paket.0.terlambat', true)
        );
        $this->actingAs($this->guru)->get('/guru/paket')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('daftar.0.terlambat', true)
        );
    }

    private function paketBersoal(array $ganti = []): PaketUjian
    {
        $paket = $this->buatPaketDraf(['jumlah_soal_ditulis' => 1, ...$ganti]);

        $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/soal', [
            'jenis' => 'pg',
            'teks' => 'Berapakah hasil dari 7 dikali 8?',
            'pilihan' => ['54', '56'],
            'kunci' => 1,
        ]);

        return $paket;
    }

    private function kirim(PaketUjian $paket)
    {
        return $this->actingAs($this->guru)->post('/guru/paket/'.$paket->id.'/ajukan');
    }

    private function assertTerlambat(bool $harapan): void
    {
        $this->actingAs($this->guru)->get('/guru/paket')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('daftar.0.terlambat', $harapan)
        );
    }
}
