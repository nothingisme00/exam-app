<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Pop up paket dikembalikan operator, keputusan pemilik produk 22 November
// 2026. Dulu tandanya catatan_panitia, jadi pengembalian tanpa catatan tidak
// bertanda sama sekali.
class PaketDikembalikanTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private Pengguna $operator;

    private PaketUjian $paket;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
        $this->paket = $this->buatPaketDraf(['status' => 'diajukan', 'nama' => 'UAS Matematika Kelas XII']);
    }

    public function test_dikembalikan_tanpa_catatan_tetap_bertanda_dan_muncul_sebagai_pop_up(): void
    {
        $this->actingAs($this->operator)->post('/operator/paket/'.$this->paket->id.'/kembalikan')->assertSessionHas('berhasil');

        $paket = $this->paket->fresh();
        $this->assertNotNull($paket->dikembalikan_pada);
        $this->assertTrue($paket->dikembalikan());

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            function (AssertableInertia $halaman) use ($paket) {
                $halaman->has('paketDikembalikan', 1)
                    ->where('paketDikembalikan.0.nama', 'UAS Matematika Kelas XII')
                    ->where('paketDikembalikan.0.catatan', null)
                    ->where('paketDikembalikan.0.kunci', $paket->id.':'.$paket->dikembalikan_pada->timestamp);

                $kartu = collect($halaman->toArray()['props']['pekerjaan'])->firstWhere('jenis', 'dikembalikan');
                $this->assertNotNull($kartu, 'Kartu beranda juga muncul tanpa catatan.');
            }
        );
    }

    public function test_pop_up_membawa_catatan_dan_hanya_untuk_guru_pembuatnya(): void
    {
        $this->actingAs($this->operator)->post('/operator/paket/'.$this->paket->id.'/kembalikan', [
            'catatan_panitia' => 'Kunci nomor 3 keliru.',
        ]);

        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('paketDikembalikan.0.catatan', 'Kunci nomor 3 keliru.')
        );

        $guruLain = $this->buatAkun(Peran::Guru, 'rina');

        $this->actingAs($guruLain)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('paketDikembalikan', 0)
        );

        $this->actingAs($this->operator)->get('/operator')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('paketDikembalikan', 0)
        );
    }

    public function test_dikirim_lagi_menghapus_tanda(): void
    {
        $this->actingAs($this->operator)->post('/operator/paket/'.$this->paket->id.'/kembalikan');
        $this->paket->soal()->attach($this->isiBankSoal(1, 'Aljabar')[0]->id, ['urutan' => 1, 'bobot' => 1]);

        $this->actingAs($this->guru)->post('/guru/paket/'.$this->paket->id.'/ajukan')->assertSessionHas('berhasil');

        $this->assertNull($this->paket->fresh()->dikembalikan_pada);
        $this->actingAs($this->guru)->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->has('paketDikembalikan', 0)
        );
    }
}
