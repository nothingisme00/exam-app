<?php

namespace Tests\Feature\Api;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Support\AnalisisButir;
use App\Support\KunciLayar;
use App\Support\RekapNilaiExcel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Kunci layar ujian, keputusan pemilik produk 10 Oktober 2026. Kuncinya hidup
// di perangkat, jadi yang dijaga di sini hitungannya: tersimpan tanpa pernah
// turun, Buka kunci dari pengawas sampai lewat balasan sinkron, sakelar
// sekolah benar benar mematikannya, dan kode buka tidak pernah dikirim ke
// perangkat dalam bentuk aslinya.
class KunciLayarTest extends TestCase
{
    use MembuatSesiUjian;
    use RefreshDatabase;

    private string $tokenSesi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSesi();
        $this->tokenSesi = $this->mulaiUjian()['token_sesi'];
    }

    public function test_laporan_perangkat_tersimpan_terbesar_dan_dibatasi(): void
    {
        $this->lapor(['keluar' => 3, 'detik_keluar' => 120, 'tutup_ke' => 2, 'buka_kode' => 1])->assertOk();
        $this->lapor(['keluar' => 1, 'detik_keluar' => 5, 'tutup_ke' => 1, 'buka_kode' => 0])->assertOk();

        $this->peserta->refresh();
        $this->assertSame(3, $this->peserta->jumlah_keluar);
        $this->assertSame(120, $this->peserta->detik_keluar);
        $this->assertSame(2, $this->peserta->tutup_ke);
        $this->assertSame(1, $this->peserta->buka_kode);

        // Angka buatan tidak meluap dari kolom smallint.
        $this->lapor(['keluar' => 99999, 'detik_keluar' => 9999999, 'tutup_ke' => -4])->assertOk();

        $this->peserta->refresh();
        $this->assertSame(KunciLayar::BATAS_HITUNGAN, $this->peserta->jumlah_keluar);
        $this->assertSame(KunciLayar::BATAS_DETIK, $this->peserta->detik_keluar);
        $this->assertSame(2, $this->peserta->tutup_ke);
    }

    public function test_kunci_yang_dibuka_tidak_pernah_melebihi_kunci_yang_ada(): void
    {
        $this->lapor(['tutup_ke' => 1, 'dibuka_ke' => 7])->assertOk();

        $this->assertSame(1, $this->peserta->fresh()->dibuka_ke);
    }

    public function test_mengumpulkan_ikut_menyimpan_laporan(): void
    {
        $this->lapor(['keluar' => 2, 'detik_keluar' => 30, 'tutup_ke' => 1], 'kumpulkan')->assertOk();

        $this->peserta->refresh();
        $this->assertSame('dikumpulkan', $this->peserta->status);
        $this->assertSame(30, $this->peserta->detik_keluar);
        $this->assertSame(1, $this->peserta->tutup_ke);
    }

    public function test_balasan_sinkron_membawa_tutup_aktif_dan_kunci_yang_sudah_dibuka(): void
    {
        $this->lapor(['tutup_ke' => 1])
            ->assertOk()
            ->assertJson(['tutup_aktif' => true, 'dibuka_ke' => 0]);
    }

    // Tidak ada pengawas yang bisa membuka kuncinya. Keluarnya tetap dihitung.
    public function test_siswa_dari_rumah_tidak_pernah_dikunci(): void
    {
        $this->peserta->forceFill(['dari_rumah' => true])->save();

        $this->lapor(['keluar' => 1, 'tutup_ke' => 1])->assertOk()->assertJson(['tutup_aktif' => false]);

        $this->assertFalse($this->barisPantau()['terkunci']);
        $this->assertSame(1, $this->barisPantau()['jumlah_keluar']);
    }

    // Sakelar dimatikan operator di tengah ujian, misalnya ada merek HP yang
    // terkunci terus. HP membukanya sendiri di kiriman berikutnya.
    public function test_sakelar_sekolah_yang_mati_mematikan_kunci(): void
    {
        $this->lapor(['tutup_ke' => 1])->assertOk();
        $this->assertTrue($this->barisPantau()['terkunci']);

        $this->guru->sekolah->update(['kunci_layar' => false]);

        $this->lapor([])->assertOk()->assertJson(['tutup_aktif' => false]);
        $this->assertFalse($this->barisPantau()['terkunci']);
    }

    public function test_pengawas_membuka_kunci_tanpa_menyentuh_token_dan_hadir(): void
    {
        $this->lapor(['tutup_ke' => 2, 'dibuka_ke' => 1])->assertOk();

        $this->bukaKunci($this->guru)->assertOk()->assertJson(['dibuka_ke' => 2]);

        $this->peserta->refresh();
        $this->assertSame(2, $this->peserta->dibuka_ke);
        $this->assertSame($this->tokenSesi, $this->peserta->token_sesi);
        $this->assertTrue($this->peserta->hadir);

        // Sampai ke HP lewat balasan sinkron berikutnya.
        $this->lapor(['tutup_ke' => 2, 'dibuka_ke' => 1])->assertOk()->assertJson(['dibuka_ke' => 2]);
        $this->assertFalse($this->barisPantau()['terkunci']);
    }

    public function test_pengawas_ruang_lain_tidak_bisa_membuka_kunci(): void
    {
        $this->lapor(['tutup_ke' => 1])->assertOk();

        $lain = $this->buatAkun(Peran::Guru, 'guru-lain');

        $this->bukaKunci($lain)->assertForbidden();
        $this->assertSame(0, $this->peserta->fresh()->dibuka_ke);
    }

    public function test_membuka_kunci_siswa_yang_tidak_mengerjakan_ditolak(): void
    {
        $this->peserta->forceFill(['status' => 'dikumpulkan'])->save();

        $this->bukaKunci($this->guru)->assertStatus(422);
    }

    public function test_papan_pantau_menaikkan_siswa_terkunci_paling_atas(): void
    {
        // Andi terputus dan namanya lebih dulu menurut abjad, tetapi Siti
        // yang terkunci tetap paling atas.
        $andi = Pengguna::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'peran' => Peran::Siswa,
            'nama' => 'Andi Pratama',
            'identitas' => '0051234568',
            'kata_sandi' => 'rahasia123',
        ]);

        PesertaUjian::create([
            'sesi_id' => $this->sesi->id,
            'siswa_id' => $andi->id,
            'paket_id' => $this->paket->id,
            'status' => 'mengerjakan',
            'hadir' => true,
            'mulai_pada' => now()->subMinutes(30),
            'waktu_selesai' => now()->addHour(),
            'terakhir_sinkron' => now()->subMinutes(10),
        ]);

        $this->lapor(['keluar' => 1, 'detik_keluar' => 250, 'tutup_ke' => 1])->assertOk();

        $peserta = $this->pantau()->json('peserta');

        $this->assertSame('Siti Rahma', $peserta[0]['nama']);
        $this->assertTrue($peserta[0]['terkunci']);
        $this->assertSame(250, $peserta[0]['detik_keluar']);
        $this->assertSame('terputus', $peserta[1]['keadaan']);
    }

    public function test_mulai_hanya_mengirim_sidik_kode_buka(): void
    {
        $kode = KunciLayar::kode($this->sesi);
        $paket = $this->mulaiUjianLagi();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $kode);
        $this->assertSame(KunciLayar::sidik($this->peserta, $kode), $paket['kode_buka_sidik']);
        $this->assertStringNotContainsString($kode, json_encode($paket));
        $this->assertTrue($paket['tutup_aktif']);
    }

    // Vektor yang sama diuji tests/js/kunci.test.js, supaya sidik dari server
    // dan dari perangkat tidak pernah berbeda pendapat.
    public function test_sidik_sama_dengan_perangkat(): void
    {
        $peserta = new PesertaUjian;
        $peserta->id = 7;

        $this->assertSame(
            '055b23271ebba8ad148c347823bce475d9c4917a756c5bd738d97466dd12f83c',
            KunciLayar::sidik($peserta, '482913'),
        );
    }

    public function test_papan_pantau_membawa_kode_buka_hanya_saat_sakelar_menyala(): void
    {
        $alamat = '/pengawas/sesi/'.$this->sesi->id;

        $this->actingAs($this->guru)->get($alamat)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('kodeBuka', KunciLayar::kode($this->sesi))
        );

        $this->guru->sekolah->update(['kunci_layar' => false]);

        $this->actingAs($this->guru)->get($alamat)->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('kodeBuka', null)
        );
    }

    // Dipakai di tengah ujian, jadi tidak boleh ikut terkunci saat tanggal
    // langganan terlewat.
    public function test_sakelar_hanya_operator_dan_tetap_jalan_saat_langganan_habis(): void
    {
        $this->actingAs($this->guru)->put('/pengawas/kunci-layar', ['kunci_layar' => false])->assertForbidden();

        $operator = $this->buatAkun(Peran::Operator, 'operator');
        $operator->sekolah->update(['berlangganan_sampai' => now()->subMonth()]);

        $this->actingAs($operator)->put('/pengawas/kunci-layar', ['kunci_layar' => false])->assertRedirect();

        $this->assertFalse($operator->sekolah->fresh()->kunci_layar);

        $this->actingAs($operator->fresh())->get('/operator/pengaturan')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('kunciLayar', false)
        );
    }

    public function test_rekap_membawa_lama_keluar_dan_buka_dengan_kode(): void
    {
        $this->lapor(['keluar' => 3, 'detik_keluar' => 250, 'tutup_ke' => 1, 'dibuka_ke' => 1, 'buka_kode' => 1])->assertOk();

        $rekap = AnalisisButir::rekap($this->paket);
        $catatan = RekapNilaiExcel::buat($this->paket, $rekap)->getActiveSheet()->getCell('F5')->getValue();

        $this->assertStringContainsString('Keluar halaman 3 kali, 4 menit', $catatan);
        $this->assertStringContainsString('Dibuka dengan kode 1 kali', $catatan);
    }

    private function lapor(array $laporan, string $alamat = 'sinkron'): TestResponse
    {
        return $this->actingAs($this->siswa)->postJson(
            '/api/ujian/'.$alamat,
            ['perubahan' => [], ...$laporan],
            ['X-Token-Sesi' => $this->tokenSesi],
        );
    }

    private function bukaKunci(Pengguna $oleh): TestResponse
    {
        return $this->actingAs($oleh)->postJson(
            '/api/pengawas/peserta/'.$this->peserta->id.'/izinkan-masuk-ulang',
            ['buka_kunci' => true],
        );
    }

    private function pantau(): TestResponse
    {
        return $this->actingAs($this->guru)->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau');
    }

    private function barisPantau(): array
    {
        return collect($this->pantau()->json('peserta'))->firstWhere('id', $this->peserta->id);
    }

    // Masuk lagi di perangkat yang sama sesudah pengawas mengizinkan.
    private function mulaiUjianLagi(): array
    {
        $this->izinkanMasukUlang();

        return $this->mulaiUjian();
    }
}
