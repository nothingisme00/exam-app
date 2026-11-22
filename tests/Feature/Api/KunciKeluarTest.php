<?php

namespace Tests\Feature\Api;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\MembuatSesiUjian;
use Tests\TestCase;

// Siswa yang keluar halaman ujian terkunci sampai pengawas menekan Izinkan
// lanjut, keputusan pemilik produk 12 November 2026. Membukanya lewat alamat
// izinkan masuk ulang yang sudah ada, jadi alamat API tetap tujuh.
class KunciKeluarTest extends TestCase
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

    public function test_keluar_halaman_mengunci_siswa(): void
    {
        $this->kirimKeluar(1)->assertOk();

        $this->assertTrue($this->peserta->fresh()->terkunci);
    }

    // Siswa yang masuk dengan akun temannya keluar di layar Mulai mengerjakan,
    // keputusan pemilik produk 22 November 2026. Keluar akun tidak terhitung
    // keluar halaman, dan waktu akun itu tetap berjalan. Pemiliknya masuk lagi
    // lewat Izinkan masuk ulang dari pengawas.
    public function test_keluar_akun_sesudah_token_tidak_mengunci_dan_waktu_tetap_berjalan(): void
    {
        $sebelum = $this->peserta->fresh();

        $this->actingAs($this->siswa)->post('/keluar')->assertRedirect();
        $this->assertGuest();

        $sesudah = $this->peserta->fresh();
        $this->assertSame('mengerjakan', $sesudah->status);
        $this->assertSame($sebelum->token_sesi, $sesudah->token_sesi);
        $this->assertEquals($sebelum->waktu_selesai, $sesudah->waktu_selesai);
        $this->assertSame(0, (int) $sesudah->jumlah_keluar);
        $this->assertFalse($sesudah->terkunci);
    }

    public function test_kiriman_tanpa_keluar_baru_tidak_mengunci(): void
    {
        $this->kirimKeluar(0)->assertOk()->assertJsonPath('terkunci', false);

        $this->assertFalse($this->peserta->fresh()->terkunci);
    }

    // Muat ulang lewat browser mengirim kabar keluar yang pasti sampai,
    // padahal tulisan kunci di HP bisa hilang selagi halamannya dibongkar.
    // Balasan membawa keadaan kunci supaya HP menyusul.
    public function test_balasan_membawa_keadaan_terkunci(): void
    {
        $this->kirimKeluar(1)->assertOk()->assertJsonPath('terkunci', true);
        $this->kirimKeluar(1)->assertOk()->assertJsonPath('terkunci', true);
    }

    // Sebelum pengawas mengizinkan, HP tidak bisa membuka dirinya sendiri
    // lewat token ruang.
    public function test_belum_diizinkan_masuk_lagi_ditolak(): void
    {
        $this->kirimKeluar(1);

        $this->actingAs($this->siswa)
            ->postJson('/api/ujian/mulai', ['token' => '482913'])
            ->assertJsonPath('kode', 'sesi_pindah');
    }

    public function test_izinkan_lanjut_membuka_kunci_dan_hp_bisa_masuk_lagi(): void
    {
        $this->kirimKeluar(1);

        $this->izinkan($this->guru)->assertOk();
        $this->assertFalse($this->peserta->fresh()->terkunci);

        $this->mulaiUjian();
    }

    public function test_papan_pantau_menyebut_siswa_yang_terkunci(): void
    {
        $this->kirimKeluar(1);

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.terkunci', true);
    }

    // Siswa dari rumah tidak terlihat pengawas ruang, jadi yang membukanya
    // operator, sama dengan yang memberi izinnya.
    public function test_siswa_dari_rumah_yang_terkunci_hanya_dibuka_operator(): void
    {
        $this->peserta->forceFill(['dari_rumah' => true])->save();
        $this->kirimKeluar(1);

        $this->izinkan($this->guru)->assertForbidden();
        $this->assertTrue($this->peserta->fresh()->terkunci);

        $this->izinkan($this->buatAkun(Peran::Operator, 'operator'))->assertOk();
        $this->assertFalse($this->peserta->fresh()->terkunci);
    }

    // HP siswa dari rumah yang terkunci lalu diam dua menit tertulis Terputus.
    // Dulu Buka kembali milik pengawas lolos dan mengosongkan kuncinya, padahal
    // yang membuka siswa dari rumah hanya operator.
    public function test_pengawas_tidak_bisa_membuka_kembali_siswa_dari_rumah_yang_terkunci(): void
    {
        $this->peserta->forceFill(['dari_rumah' => true])->save();
        $this->kirimKeluar(1);
        $this->peserta->forceFill(['terakhir_sinkron' => now()->subMinutes(5)])->save();

        $this->actingAs($this->guru)
            ->getJson('/api/pengawas/sesi/'.$this->sesi->id.'/pantau')
            ->assertJsonPath('peserta.0.pengawas_boleh_buka_kembali', false);

        $this->bukaKembali($this->guru)->assertForbidden();
        $this->assertTrue($this->peserta->fresh()->terkunci);

        $this->bukaKembali($this->buatAkun(Peran::Operator, 'operator'))->assertOk();
        $this->assertFalse($this->peserta->fresh()->terkunci);
    }

    // Keluar halaman saat jaringan mati baru dilaporkan sesudah HP masuk lagi.
    // Dulu laporan itu mengunci siswa di server padahal HP-nya sudah terbuka,
    // dan Izinkan lanjut sesudahnya membuat HP itu macet tanpa kabar.
    public function test_hitungan_keluar_yang_dibawa_saat_masuk_tidak_mengunci_lagi(): void
    {
        $this->izinkan($this->guru)->assertOk();

        $masuk = $this->actingAs($this->siswa)->postJson('/api/ujian/mulai', [
            'token' => '482913', 'keluar' => 2, 'peserta_id' => $this->peserta->id,
        ])->assertOk()->assertJsonPath('jumlah_keluar', 2);

        $this->tokenSesi = $masuk->json('token_sesi');
        $this->kirimKeluar(2)->assertOk();

        $this->assertSame(2, $this->peserta->fresh()->jumlah_keluar);
        $this->assertFalse($this->peserta->fresh()->terkunci);
    }

    // Hitungan dari ujian lain yang masih tersimpan di HP tidak boleh menempel.
    public function test_hitungan_keluar_milik_ujian_lain_diabaikan_saat_masuk(): void
    {
        $this->izinkan($this->guru)->assertOk();

        $this->actingAs($this->siswa)->postJson('/api/ujian/mulai', [
            'token' => '482913', 'keluar' => 5, 'peserta_id' => $this->peserta->id + 1,
        ])->assertOk()->assertJsonPath('jumlah_keluar', 0);
    }

    // Siswa tidak bisa masuk ke ruang yang ditutup, jadi izin di sana hanya
    // mencabut token HP yang masih mengerjakan, atau menandai hadir siswa yang
    // lalu bisa masuk begitu ruangnya dibuka lagi.
    public function test_izin_di_ruang_yang_sudah_ditutup_ditolak(): void
    {
        $this->sesi->forceFill(['status' => 'ditutup', 'token' => null])->save();

        $this->izinkan($this->buatAkun(Peran::Operator, 'operator'))->assertStatus(422);
        $this->assertNotNull($this->peserta->fresh()->token_sesi);
    }

    private function kirimKeluar(int $keluar): TestResponse
    {
        return $this->actingAs($this->siswa)->postJson(
            '/api/ujian/sinkron',
            ['perubahan' => [], 'keluar' => $keluar],
            ['X-Token-Sesi' => $this->tokenSesi],
        );
    }

    private function izinkan(Pengguna $oleh): TestResponse
    {
        return $this->actingAs($oleh)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/izinkan-masuk-ulang');
    }

    private function bukaKembali(Pengguna $oleh): TestResponse
    {
        return $this->actingAs($oleh)
            ->postJson('/api/pengawas/peserta/'.$this->peserta->id.'/buka-kembali', ['alasan' => 'perangkat_rusak']);
    }
}
