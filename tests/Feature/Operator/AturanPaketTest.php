<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Soal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Sejak 3 Oktober 2026 guru yang membuat paket, dan operator mengatur
// durasi serta jumlah soalnya lalu mengunci. Bobot soal non-esai dihitung
// sendiri saat paket dikunci.
class AturanPaketTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private Pengguna $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
    }

    public function test_operator_tidak_lagi_membuat_paket(): void
    {
        $this->actingAs($this->operator)->post('/operator/paket', $this->aturan())->assertMethodNotAllowed();

        $this->assertSame(0, PaketUjian::count());
    }

    public function test_paket_buatan_guru_langsung_menampilkan_isian_aturan(): void
    {
        $paket = $this->buatPaketDraf(['durasi_menit' => null]);
        $paket->kelas()->attach($this->kelas->id);

        $this->actingAs($this->operator)->get('/operator/paket/'.$paket->id)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->component('Operator/PeriksaPaket')
                ->where('paket.durasi_menit', null)
                ->where('paket.kelas', 'XII DKV 1')
                ->where('paket.guru', 'Pengguna Uji')
        );
    }

    public function test_target_soal_ditulis_boleh_kosong(): void
    {
        $paket = $this->buatPaketDraf(['durasi_menit' => null]);

        $this->actingAs($this->operator)
            ->put('/operator/paket/'.$paket->id, $this->aturan(['jumlah_soal_ditulis' => '', 'jumlah_soal_dikerjakan' => 20]))
            ->assertSessionHas('berhasil');

        $paket->refresh();

        $this->assertNull($paket->jumlah_soal_ditulis);
        $this->assertSame(20, $paket->jumlah_soal_dikerjakan);
        $this->assertSame(90, $paket->durasi_menit);
    }

    public function test_soal_dikerjakan_tidak_boleh_melebihi_target(): void
    {
        $paket = $this->buatPaketDraf();

        $this->actingAs($this->operator)
            ->put('/operator/paket/'.$paket->id, $this->aturan(['jumlah_soal_dikerjakan' => 31]))
            ->assertSessionHasErrors('jumlah_soal_dikerjakan');
    }

    public function test_paket_tanpa_durasi_tidak_bisa_dikunci(): void
    {
        $paket = $this->paketDiajukan(jumlahPg: 5, skorEsai: 20, dikerjakan: 6);
        $paket->update(['durasi_menit' => null]);

        $this->actingAs($this->operator)->post('/operator/paket/'.$paket->id.'/kunci')
            ->assertSessionHas('pesan', 'Atur durasi ujiannya dulu lewat Ubah aturan.');

        $this->assertSame('diajukan', $paket->fresh()->status);
    }

    public function test_aturan_bisa_diubah_sebelum_dikunci_saja(): void
    {
        $paket = $this->buatPaketDraf(['status' => 'diajukan']);

        $this->actingAs($this->operator)
            ->put('/operator/paket/'.$paket->id, $this->aturan(['jumlah_soal_dikerjakan' => 20]))
            ->assertSessionHas('berhasil');

        $this->assertSame(20, $paket->fresh()->jumlah_soal_dikerjakan);

        $paket->update(['status' => 'terkunci']);

        $this->actingAs($this->operator)
            ->put('/operator/paket/'.$paket->id, $this->aturan(['jumlah_soal_dikerjakan' => 10]))
            ->assertSessionHas('pesan');

        $this->assertSame(20, $paket->fresh()->jumlah_soal_dikerjakan);
    }

    // Contoh dari pemilik produk: 1 esai skor 20, guru menulis 30 PG, siswa
    // mengerjakan 26 soal yaitu 25 PG dan esainya. Sisa 80 dibagi 25.
    public function test_mengunci_menghitung_bobot_dari_sisa_skor_esai(): void
    {
        $paket = $this->paketDiajukan(jumlahPg: 30, skorEsai: 20, dikerjakan: 26);

        $this->actingAs($this->operator)->post('/operator/paket/'.$paket->id.'/kunci')
            ->assertSessionHas('berhasil');

        $bobot = $paket->soal()->get()->groupBy('jenis')->map(fn ($isi) => $isi->pluck('pivot.bobot')->unique()->values()->all());

        $this->assertEquals([3.2], $bobot['pg']);
        $this->assertEquals([20], $bobot['esai']);
        $this->assertSame('terkunci', $paket->fresh()->status);
    }

    public function test_tidak_bisa_dikunci_kalau_soalnya_kurang(): void
    {
        $paket = $this->paketDiajukan(jumlahPg: 3, skorEsai: 20, dikerjakan: 10);

        $this->actingAs($this->operator)->post('/operator/paket/'.$paket->id.'/kunci')
            ->assertSessionHas('pesan');

        $this->assertSame('diajukan', $paket->fresh()->status);
    }

    public function test_tidak_bisa_dikunci_kalau_skor_esai_menghabiskan_seratus(): void
    {
        $paket = $this->paketDiajukan(jumlahPg: 5, skorEsai: 100, dikerjakan: 6);

        $this->actingAs($this->operator)->post('/operator/paket/'.$paket->id.'/kunci')
            ->assertSessionHas('pesan');

        $this->assertSame('diajukan', $paket->fresh()->status);
    }

    private function paketDiajukan(int $jumlahPg, int $skorEsai, int $dikerjakan): PaketUjian
    {
        $paket = $this->buatPaketDraf([
            'status' => 'diajukan',
            'jumlah_soal_ditulis' => $jumlahPg + 1,
            'jumlah_soal_dikerjakan' => $dikerjakan,
        ]);

        foreach ($this->isiBankSoal($jumlahPg, 'Aljabar') as $nomor => $soal) {
            $paket->soal()->attach($soal->id, ['urutan' => $nomor + 1, 'bobot' => 1]);
        }

        $esai = Soal::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'mapel_id' => $this->mapel->id,
            'jenis' => 'esai',
            'teks' => 'Jelaskan cara mencari luas segitiga.',
            'bobot' => min(100, $skorEsai),
            'status' => 'aktif',
            'pembuat_id' => $this->guru->id,
        ]);

        $paket->soal()->attach($esai->id, ['urutan' => $jumlahPg + 1, 'bobot' => $skorEsai]);

        return $paket;
    }

    private function aturan(array $ganti = []): array
    {
        return [
            'nama' => 'UAS Matematika',
            'jenis_ujian' => 'UAS',
            'durasi_menit' => 90,
            'jumlah_soal_ditulis' => 30,
            'jumlah_soal_dikerjakan' => 25,
            'acak_soal' => true,
            'tampilkan_nilai' => false,
            ...$ganti,
        ];
    }
}
