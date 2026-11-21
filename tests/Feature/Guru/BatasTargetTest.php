<?php

namespace Tests\Feature\Guru;

use App\Models\PaketUjian;
use App\Models\Soal;
use App\Models\Stimulus;
use App\Support\SoalDalamPaket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Soal berhenti di target operator, keputusan pemilik produk 21 November
// 2026. Paket yang sudah lebih karena targetnya diturunkan tetap boleh
// dikirim, hanya tidak bisa bertambah.
class BatasTargetTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private PaketUjian $paket;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->paket = $this->buatPaketDraf(['jumlah_soal_ditulis' => 2]);
    }

    public function test_soal_sesudah_target_ditolak(): void
    {
        $this->tulis(['teks' => 'Soal satu']);
        $this->tulis(['teks' => 'Soal dua']);

        $this->tulis(['teks' => 'Soal tiga'])->assertSessionHasErrors(['teks' => 'Target 2 soal sudah tercapai.']);

        $this->assertSame(2, $this->paket->soal()->count());
        $this->assertSame(2, Soal::count(), 'Baris soal yang ditolak tidak tertinggal.');
    }

    // Balasan soal terakhir hilang di jaringan lemah lalu guru menekan lagi.
    // Soalnya memang sudah tersimpan, jadi bukan pesan target.
    public function test_kiriman_ulang_soal_terakhir_tetap_dibalas_tersimpan(): void
    {
        $this->tulis(['teks' => 'Soal satu']);
        $this->tulis(['teks' => 'Soal dua']);

        $this->tulis(['teks' => 'Soal dua'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('berhasil', 'Soal ini sudah tersimpan di nomor 2.');
    }

    public function test_paket_tanpa_target_tidak_dibatasi(): void
    {
        $this->paket->update(['jumlah_soal_ditulis' => null]);

        foreach (['Satu', 'Dua', 'Tiga'] as $teks) {
            $this->tulis(['teks' => $teks])->assertSessionHasNoErrors();
        }

        $this->assertSame(3, $this->paket->soal()->count());
    }

    public function test_bank_yang_melebihi_sisa_ditolak_utuh(): void
    {
        $this->soalLangsung(['teks' => 'Sudah ada']);
        $asal = $this->buatPaketDraf(['nama' => 'UAS Matematika Kelas X', 'tingkat' => 10]);
        $id = collect(['A', 'B'])->map(fn ($teks) => SoalDalamPaket::tulis($asal, $this->guru, $this->isianPilihanGanda(['teks' => $teks]))->id)->all();

        $this->ambil($id)->assertSessionHasErrors(['soal' => 'Paket tinggal 1 soal lagi, kurangi 1.']);
        $this->assertSame(1, $this->paket->soal()->count());

        $this->ambil([$id[0]])->assertSessionHas('berhasil', '1 soal diambil dari bank.');
        $this->assertSame(2, $this->paket->soal()->count());
    }

    public function test_impor_yang_melebihi_sisa_ditolak_utuh(): void
    {
        $isi = collect(['A', 'B', 'C'])->map(fn ($teks) => [
            'jenis' => 'pg', 'teks' => $teks, 'pilihan' => ['Ya', 'Tidak'], 'kunci' => 0, 'cerita' => 'Ani pergi ke pasar.',
        ])->all();

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/impor', ['soal' => $isi])
            ->assertRedirect('/guru/paket/'.$this->paket->id)
            ->assertSessionHas('pesan', 'Paket tinggal 2 soal lagi, kurangi 1. Tidak ada soal yang masuk.');

        $this->assertSame(0, $this->paket->soal()->count());
        $this->assertSame(0, Stimulus::count(), 'Cerita ikut batal.');
    }

    public function test_salin_soal_dan_urungkan_ditolak_saat_penuh(): void
    {
        $satu = $this->soalLangsung(['teks' => 'Soal satu']);
        $this->soalLangsung(['teks' => 'Soal dua']);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/soal/'.$satu->id.'/salin')
            ->assertSessionHas('pesan', 'Target 2 soal sudah tercapai.');
        $this->assertSame(2, $this->paket->soal()->count());

        // Soal dikeluarkan, tempatnya diisi soal baru, baru Urungkan ditekan.
        $this->actingAs($this->guru)->delete('/guru/paket/'.$this->paket->id.'/soal/'.$satu->id);
        $this->tulis(['teks' => 'Soal pengganti']);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/kembalikan-soal')
            ->assertSessionHas('pesan', 'Target 2 soal sudah tercapai.');
        $this->assertSame(2, $this->paket->soal()->count());
    }

    public function test_paket_yang_sudah_lebih_bisa_dikirim_tetapi_tidak_bertambah(): void
    {
        foreach (['Satu', 'Dua', 'Tiga'] as $teks) {
            $this->soalLangsung(['teks' => $teks]);
        }

        $this->tulis(['teks' => 'Empat'])->assertSessionHasErrors(['teks' => 'Target 2 soal sudah tercapai.']);

        $this->actingAs($this->guru)
            ->post('/guru/paket/'.$this->paket->id.'/ajukan')
            ->assertSessionHas('berhasil', 'Paket diajukan.');

        $this->assertSame('diajukan', $this->paket->refresh()->status);
    }

    private function soalLangsung(array $ganti = []): Soal
    {
        return SoalDalamPaket::tulis($this->paket, $this->guru, $this->isianPilihanGanda($ganti));
    }

    private function tulis(array $ganti = []): TestResponse
    {
        return $this->actingAs($this->guru)
            ->from('/guru/paket/'.$this->paket->id)
            ->post('/guru/paket/'.$this->paket->id.'/soal', [
                'jenis' => 'pg',
                'teks' => 'Berapakah hasil dari 7 dikali 8?',
                'pilihan' => ['54', '56'],
                'kunci' => 1,
                ...$ganti,
            ]);
    }

    private function ambil(array $idSoal): TestResponse
    {
        return $this->actingAs($this->guru)
            ->from('/guru/paket/'.$this->paket->id.'/bank')
            ->post('/guru/paket/'.$this->paket->id.'/bank', ['soal' => $idSoal]);
    }
}
