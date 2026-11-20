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
// di layar. Sejak 20 November 2026 tiap catatan bernomor versi dan isinya
// berupa poin.
class PesanPembaruanTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    private const GAMBAR = ['ikon' => 'gambar', 'judul' => 'Gambar di pilihan', 'isi' => ['Pilihan bisa bergambar', 'Ketuk gambar untuk mengganti']];

    private static function halaman(string $judul): array
    {
        return ['judul' => $judul, 'isi' => [$judul]];
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['pembaruan' => [
            ['id' => today()->toDateString(), 'versi' => '1.1', 'guru' => [self::GAMBAR, ['judul' => '', 'isi' => ['Tanpa judul dibuang']]], 'operator' => []],
            ['id' => today()->subDays(3)->toDateString(), 'versi' => '1.0', 'guru' => [self::halaman('Lama untuk guru')], 'operator' => [self::halaman('Periksa paket lengkap')]],
        ]]);
    }

    public function test_tiap_peran_hanya_mendapat_poin_untuknya(): void
    {
        $guru = PesanPembaruan::untuk($this->buatAkun(Peran::Guru, 'budi'));
        $this->assertSame(today()->toDateString(), $guru['catatan']['id']);
        $this->assertSame('1.1', $guru['catatan']['versi']);
        $this->assertSame([self::GAMBAR], $guru['catatan']['halaman'], 'Halaman tanpa judul dibuang.');

        // Pembaruan terbaru tanpa poin operator dilewati.
        $operator = PesanPembaruan::untuk($this->buatAkun(Peran::Operator, 'opr'));
        $this->assertSame('1.0', $operator['catatan']['versi']);
        // Ikon yang tidak ditulis jadi lonceng.
        $this->assertSame([['ikon' => 'lonceng', 'judul' => 'Periksa paket lengkap', 'isi' => ['Periksa paket lengkap']]], $operator['catatan']['halaman']);
    }

    // Catatan lama berupa satu kalimat tetap terbaca sebagai satu poin, dan
    // poin kosong dibuang.
    public function test_isi_berupa_kalimat_jadi_satu_poin(): void
    {
        config(['pembaruan' => [['id' => today()->toDateString(), 'versi' => '1.0', 'guru' => [
            ['judul' => 'Lama', 'isi' => 'Satu kalimat.'],
            ['judul' => 'Baru', 'isi' => ['Poin', '', '  ']],
        ]]]]);

        $halaman = PesanPembaruan::untuk($this->buatAkun(Peran::Guru, 'budi'))['catatan']['halaman'];

        $this->assertSame(['Satu kalimat.'], $halaman[0]['isi']);
        $this->assertSame(['Poin'], $halaman[1]['isi']);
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
        config(['pembaruan' => [['id' => today()->subDays(31)->toDateString(), 'versi' => '1.0', 'guru' => [self::halaman('Lama sekali')]]]]);

        $this->assertNull(PesanPembaruan::untuk($this->buatAkun(Peran::Guru, 'budi'))['catatan']);
    }

    // Kartu muncul tiap versi baru terpasang, walaupun tanpa catatan baru,
    // karena pemilik produk memilih otomatis. Versinya sidik hasil bangun,
    // dan tanggal pasangnya tanggal hasil bangun itu.
    public function test_versi_dan_tanggal_pasang_dari_hasil_bangun(): void
    {
        $manifest = public_path('build/manifest.json');
        $this->assertFileExists($manifest, 'Jalankan npm run build dulu.');

        config(['pembaruan' => []]);
        $pembaruan = PesanPembaruan::untuk($this->buatAkun(Peran::Guru, 'budi'));

        $this->assertSame(md5_file($manifest), $pembaruan['versi']);
        $this->assertSame(now()->setTimestamp(filemtime($manifest))->translatedFormat('j F Y'), $pembaruan['dipasang']);
        $this->assertNull($pembaruan['catatan']);
    }

    public function test_alamat_pemeriksaan_hanya_untuk_guru_dan_operator(): void
    {
        $this->getJson('/pembaruan')->assertUnauthorized();
        // Peran lain dialihkan ke berandanya sendiri oleh middleware peran.
        $this->actingAs($this->buatAkun(Peran::Siswa, 'siti'))->getJson('/pembaruan')->assertRedirect();

        $this->actingAs($this->buatAkun(Peran::Guru, 'budi'))->getJson('/pembaruan')
            ->assertOk()
            ->assertJsonPath('pembaruan.catatan.halaman', [self::GAMBAR])
            ->assertJsonPath('pembaruan.catatan.versi', '1.1')
            ->assertJsonPath('pembaruan.versi', PesanPembaruan::versi());
    }

    public function test_prop_ikut_di_halaman_guru(): void
    {
        $this->actingAs($this->buatAkun(Peran::Guru, 'budi'))->get('/guru')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman->where('pembaruan.catatan.id', today()->toDateString())
        );
    }

    // Isi berkas sungguhan wajib terbaca, bernomor versi yang naik, dan
    // ringkas, supaya catatan berikutnya tetap ditulis sependek ini.
    public function test_catatan_sungguhan_terbaca_dan_ringkas(): void
    {
        $catatan = require base_path('config/pembaruan.php');
        $sebelumnya = null;

        foreach ($catatan as $butir) {
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}(-\d+)?$/', $butir['id']);
            $this->assertMatchesRegularExpression('/^\d+\.\d+$/', $butir['versi'] ?? '', $butir['id']);

            if ($sebelumnya !== null) {
                $this->assertTrue(version_compare($butir['versi'], $sebelumnya, '<'), 'Versi '.$butir['versi'].' wajib lebih rendah dari '.$sebelumnya.'.');
            }

            $sebelumnya = $butir['versi'];
            $halaman = [...($butir['guru'] ?? []), ...($butir['operator'] ?? [])];
            $this->assertNotSame([], $halaman);

            foreach ($halaman as $satu) {
                $this->assertNotEmpty($satu['judul'] ?? null, $butir['id']);
                $this->assertLessThanOrEqual(40, mb_strlen($satu['judul']), $satu['judul']);
                $this->assertIsArray($satu['isi'] ?? null, $satu['judul']);
                $this->assertGreaterThanOrEqual(1, count($satu['isi']), $satu['judul']);
                $this->assertLessThanOrEqual(3, count($satu['isi']), $satu['judul']);

                foreach ($satu['isi'] as $poin) {
                    $this->assertLessThanOrEqual(60, mb_strlen($poin), $poin);
                    $this->assertStringEndsNotWith('.', $poin, $poin);
                }
            }
        }
    }
}
