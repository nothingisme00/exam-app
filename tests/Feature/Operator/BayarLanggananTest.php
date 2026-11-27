<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Langganan;
use App\Models\PaketLangganan;
use App\Models\Pengguna;
use App\Models\Sekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

class BayarLanggananTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    protected Pengguna $operator;

    protected Sekolah $sekolah;

    protected PaketLangganan $paket;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.tripay' => [
            'alamat' => 'https://tripay.test/api-sandbox',
            'api_key' => 'kunci-api',
            'private_key' => 'kunci-rahasia',
            'kode_merchant' => 'T0001',
        ]]);

        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
        $this->sekolah = $this->operator->sekolah;
        $this->paket = PaketLangganan::create(['nama' => 'Semester', 'harga' => 1500000, 'lama_bulan' => 6]);
        $this->sekolah->update(['paket_id' => $this->paket->id, 'berlangganan_sampai' => '2026-12-31']);
    }

    private function kirimKabar(array $isi, ?string $kunci = 'kunci-rahasia')
    {
        $json = json_encode($isi);

        return $this->call('POST', '/bayar/kabar', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CALLBACK_EVENT' => 'payment_status',
            'HTTP_X_CALLBACK_SIGNATURE' => hash_hmac('sha256', $json, $kunci),
        ], $json);
    }

    private function kabarLunas(string $referensi = 'T0001ABC'): array
    {
        return [
            'reference' => $referensi,
            'merchant_ref' => "L-{$this->sekolah->id}-{$this->paket->id}-acak1234",
            'payment_method' => 'BRI Virtual Account',
            'status' => 'PAID',
            'paid_at' => now()->timestamp,
            'amount_received' => 1500000,
        ];
    }

    public function test_bayar_membuat_tagihan_dan_membuka_halaman_bayar(): void
    {
        Http::fake(['tripay.test/*' => Http::response([
            'success' => true,
            'data' => ['checkout_url' => 'https://tripay.test/checkout/T0001ABC'],
        ])]);

        $this->actingAs($this->operator)
            ->post('/operator/langganan/bayar', ['metode' => 'BRIVA', 'surel' => 'bendahara@smk.sch.id'], ['X-Inertia' => 'true'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', 'https://tripay.test/checkout/T0001ABC');

        Http::assertSent(function ($permintaan) {
            $ref = $permintaan['merchant_ref'];

            return $permintaan['amount'] === 1500000
                && str_starts_with($ref, "L-{$this->sekolah->id}-{$this->paket->id}-")
                && $permintaan['callback_url'] === url('/bayar/kabar')
                && $permintaan['signature'] === hash_hmac('sha256', 'T0001'.$ref.'1500000', 'kunci-rahasia');
        });
    }

    public function test_sekolah_yang_langganannya_habis_tetap_bisa_membayar(): void
    {
        $this->sekolah->update(['berlangganan_sampai' => now()->subDays(3)->toDateString()]);
        Http::fake(['tripay.test/*' => Http::response([
            'success' => true,
            'data' => ['checkout_url' => 'https://tripay.test/checkout/X'],
        ])]);

        $this->actingAs($this->operator)
            ->post('/operator/langganan/bayar', ['metode' => 'QRIS', 'surel' => 'a@b.id'], ['X-Inertia' => 'true'])
            ->assertStatus(409);
    }

    public function test_gateway_menolak_kembali_dengan_pesan(): void
    {
        Http::fake(['tripay.test/*' => Http::response(['success' => false], 400)]);

        $this->actingAs($this->operator)
            ->post('/operator/langganan/bayar', ['metode' => 'QRIS', 'surel' => 'a@b.id'])
            ->assertSessionHas('pesan');
    }

    public function test_tanpa_paket_tidak_bisa_membayar(): void
    {
        Http::fake();
        $this->sekolah->update(['paket_id' => null]);

        $this->actingAs($this->operator)
            ->post('/operator/langganan/bayar', ['metode' => 'QRIS', 'surel' => 'a@b.id'])
            ->assertSessionHas('pesan');

        Http::assertNothingSent();
    }

    public function test_guru_tidak_bisa_membayar(): void
    {
        Http::fake();
        $guru = $this->buatAkun(Peran::Guru, 'guru');

        $this->actingAs($guru)
            ->post('/operator/langganan/bayar', ['metode' => 'QRIS', 'surel' => 'a@b.id'])
            ->assertSessionHas('pesan', 'Halaman itu bukan untuk peran Anda.');

        Http::assertNothingSent();
    }

    public function test_kabar_lunas_memperpanjang_menyambung(): void
    {
        $this->kirimKabar($this->kabarLunas())->assertOk()->assertJson(['success' => true]);

        $this->assertSame('2027-06-30', $this->sekolah->fresh()->berlangganan_sampai->toDateString());
        $this->assertDatabaseHas('langganan', [
            'sekolah_id' => $this->sekolah->id,
            'paket_id' => $this->paket->id,
            'mulai' => '2027-01-01',
            'referensi_bayar' => 'T0001ABC',
            'cara_bayar' => 'BRI Virtual Account',
            'dicatat_oleh' => null,
        ]);
    }

    public function test_kabar_yang_sama_dua_kali_hanya_satu_periode(): void
    {
        $this->kirimKabar($this->kabarLunas())->assertOk();
        $this->kirimKabar($this->kabarLunas())->assertOk();

        $this->assertSame(1, Langganan::count());
        $this->assertSame('2027-06-30', $this->sekolah->fresh()->berlangganan_sampai->toDateString());
    }

    public function test_dua_pembayaran_berbeda_menyambung_dua_semester(): void
    {
        $this->kirimKabar($this->kabarLunas('T0001ABC'))->assertOk();
        $this->kirimKabar($this->kabarLunas('T0001XYZ'))->assertOk();

        $this->assertSame(2, Langganan::count());
        $this->assertSame('2027-12-31', $this->sekolah->fresh()->berlangganan_sampai->toDateString());
    }

    public function test_masa_uji_coba_langganan_habis_tidak_mengunci(): void
    {
        $this->sekolah->update(['berlangganan_sampai' => now()->subDays(3)->toDateString()]);
        $isian = ['nama' => '2026/2027', 'semester' => 1];

        $this->actingAs($this->operator)->post('/operator/tahun-ajaran', $isian)
            ->assertSessionHas('pesan');
        $this->assertDatabaseMissing('tahun_ajaran', ['nama' => '2026/2027']);

        config(['app.langganan_tanpa_batas' => true]);

        $this->actingAs($this->operator)->post('/operator/tahun-ajaran', $isian)
            ->assertSessionHas('berhasil');
    }

    public function test_tanda_tangan_salah_ditolak_dan_dicatat(): void
    {
        Log::spy();

        $this->kirimKabar($this->kabarLunas(), 'kunci-palsu')->assertForbidden();

        $this->assertSame(0, Langganan::count());
        Log::shouldHaveReceived('warning')->once();
    }

    // Alamat ini terbuka tanpa akun. Kabar palsu tidak boleh membuat log
    // membengkak lewat isian yang panjang.
    public function test_kabar_palsu_tidak_menulis_isian_utuh_ke_log(): void
    {
        Log::spy();

        $this->kirimKabar([...$this->kabarLunas(), 'merchant_ref' => str_repeat('x', 5000)], 'kunci-palsu')->assertForbidden();
        $this->kirimKabar([...$this->kabarLunas(), 'merchant_ref' => ['a' => str_repeat('x', 5000)]], 'kunci-palsu')->assertForbidden();

        Log::shouldHaveReceived('warning')->twice()->withArgs(
            fn ($pesan, $isi) => $isi['merchant_ref'] === null || mb_strlen($isi['merchant_ref']) <= 64
        );
    }

    public function test_kabar_yang_terlalu_besar_ditolak_tanpa_dicatat(): void
    {
        Log::spy();

        $this->kirimKabar([...$this->kabarLunas(), 'isian' => str_repeat('x', 20000)])->assertStatus(413);

        $this->assertSame(0, Langganan::count());
        Log::shouldNotHaveReceived('warning');
    }

    public function test_kabar_dibatasi_per_menit(): void
    {
        foreach (range(1, 60) as $urut) {
            $this->kirimKabar($this->kabarLunas(), 'kunci-palsu')->assertForbidden();
        }

        $this->kirimKabar($this->kabarLunas(), 'kunci-palsu')->assertStatus(429);
    }

    // Tidak ditawarkan lagi hanya berlaku untuk sekolah baru.
    public function test_paket_yang_tidak_ditawarkan_tetap_bisa_dibayar_sekolah_lamanya(): void
    {
        $this->paket->update(['aktif' => false]);

        $this->actingAs($this->operator)->get('/operator/pengaturan')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->where('langganan.bisa_bayar', true));
    }

    public function test_kabar_belum_lunas_diabaikan(): void
    {
        $this->kirimKabar([...$this->kabarLunas(), 'status' => 'EXPIRED'])->assertOk();

        $this->assertSame(0, Langganan::count());
    }

    public function test_pengaturan_dan_beranda_membawa_ringkasan_langganan(): void
    {
        $this->sekolah->update(['berlangganan_sampai' => now()->addDays(10)->toDateString()]);

        $this->actingAs($this->operator)->get('/operator/pengaturan')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->where('langganan.sisa_hari', 10)
                ->where('langganan.paket.harga', 1500000)
                ->where('langganan.bisa_bayar', true));

        $this->actingAs($this->operator)->get('/operator')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->where('langganan.sisa_hari', 10));
    }

    public function test_tanpa_kunci_gateway_tombol_bayar_mati(): void
    {
        config(['services.tripay.api_key' => null]);

        $this->actingAs($this->operator)->get('/operator/pengaturan')
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->where('langganan.bisa_bayar', false));
    }
}
