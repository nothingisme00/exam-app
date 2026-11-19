<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Support\PesanPembaruan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Kartu Ada yang baru untuk guru dan operator, keputusan pemilik produk 19
// November 2026. Isinya dari config/pembaruan.php, tidak ditulis siapapun
// di layar.
class PesanPembaruanTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['pembaruan' => [
            ['id' => today()->toDateString(), 'guru' => ['Pilihan jawaban bisa diberi gambar.'], 'operator' => []],
            ['id' => today()->subDays(3)->toDateString(), 'guru' => ['Lama untuk guru.'], 'operator' => ['Periksa paket lebih lengkap.']],
        ]]);
    }

    public function test_tiap_peran_hanya_mendapat_kalimat_untuknya(): void
    {
        $guru = PesanPembaruan::untuk($this->buatAkun(Peran::Guru, 'budi'));
        $this->assertSame(today()->toDateString(), $guru['catatan']['id']);
        $this->assertSame(['Pilihan jawaban bisa diberi gambar.'], $guru['catatan']['poin']);

        // Pembaruan terbaru tanpa kalimat operator dilewati.
        $operator = PesanPembaruan::untuk($this->buatAkun(Peran::Operator, 'opr'));
        $this->assertSame(today()->subDays(3)->toDateString(), $operator['catatan']['id']);
        $this->assertSame(['Periksa paket lebih lengkap.'], $operator['catatan']['poin']);
    }

    public function test_siswa_pengawas_dan_superadmin_tidak_dikabari(): void
    {
        foreach ([Peran::Siswa, Peran::Pengawas, Peran::Superadmin] as $nomor => $peran) {
            $this->assertNull(PesanPembaruan::untuk($this->buatAkun($peran, 'akun'.$nomor)), $peran->value);
        }

        $this->assertNull(PesanPembaruan::untuk(null));
    }

    // Akun guru baru tidak perlu disambut kabar dari bulan lalu.
    public function test_pembaruan_yang_lebih_tua_dari_tiga_puluh_hari_diabaikan(): void
    {
        config(['pembaruan' => [['id' => today()->subDays(31)->toDateString(), 'guru' => ['Lama sekali.']]]]);

        $this->assertNull(PesanPembaruan::untuk($this->buatAkun(Peran::Guru, 'budi'))['catatan']);
    }

    // Kartu muncul tiap versi baru terpasang, walaupun tanpa catatan baru,
    // karena pemilik produk memilih otomatis. Versinya sidik hasil bangun.
    public function test_versi_dari_sidik_hasil_bangun(): void
    {
        $this->assertFileExists(public_path('build/manifest.json'), 'Jalankan npm run build dulu.');

        config(['pembaruan' => []]);
        $pembaruan = PesanPembaruan::untuk($this->buatAkun(Peran::Guru, 'budi'));

        $this->assertSame(md5_file(public_path('build/manifest.json')), $pembaruan['versi']);
        $this->assertNull($pembaruan['catatan']);
    }

    public function test_alamat_pemeriksaan_hanya_untuk_guru_dan_operator(): void
    {
        $this->getJson('/pembaruan')->assertUnauthorized();
        // Peran lain dialihkan ke berandanya sendiri oleh middleware peran.
        $this->actingAs($this->buatAkun(Peran::Siswa, 'siti'))->getJson('/pembaruan')->assertRedirect();

        $this->actingAs($this->buatAkun(Peran::Guru, 'budi'))->getJson('/pembaruan')
            ->assertOk()
            ->assertJsonPath('pembaruan.catatan.poin', ['Pilihan jawaban bisa diberi gambar.'])
            ->assertJsonPath('pembaruan.versi', PesanPembaruan::versi());
    }

    public function test_prop_ikut_di_halaman_guru(): void
    {
        $this->actingAs($this->buatAkun(Peran::Guru, 'budi'))->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('pembaruan.catatan.id', today()->toDateString())
        );
    }

    // Isi berkas sungguhan wajib terbaca tanpa galat.
    public function test_catatan_sungguhan_terbaca(): void
    {
        $catatan = require base_path('config/pembaruan.php');

        foreach ($catatan as $butir) {
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}(-\d+)?$/', $butir['id']);
            $this->assertNotSame([], [...($butir['guru'] ?? []), ...($butir['operator'] ?? [])]);
        }
    }
}
