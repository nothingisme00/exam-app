<?php

namespace Tests\Feature;

use App\Enums\Peran;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Satu sekolah keluar lewat satu IP. Jeda masuk dan batas gagal per IP tidak
// boleh membuat teman satu wifi bisa menahan perangkat pemilik akun. Audit
// keamanan November 2026.
class JedaMasukTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    private const IP_SEKOLAH = '10.0.0.1';

    protected function setUp(): void
    {
        parent::setUp();

        // Gagal masuk sengaja dibuat lambat 200 ms. Di tes yang mengirim
        // seratus percobaan itu hanya memperlambat.
        config(['auth.timebox_duration' => 0]);
        $this->withServerVariables(['REMOTE_ADDR' => self::IP_SEKOLAH]);
    }

    private function masuk(string $identitas, string $kataSandi = 'rahasia123')
    {
        return $this->from('/masuk')->post('/masuk', ['identitas' => $identitas, 'kata_sandi' => $kataSandi]);
    }

    // Kuki penanda dari masuk yang berhasil, dalam bentuk terbuka. withCookie
    // menguncinya lagi saat dikirim, seperti browser yang menyimpannya.
    private function kukiPerangkat(string $identitas): string
    {
        $balasan = $this->masuk($identitas);
        $kuki = $balasan->getCookie('perangkat_masuk');

        $this->assertNotNull($kuki, 'Masuk yang berhasil wajib memberi kuki penanda perangkat.');
        $this->post('/keluar');

        return $kuki->getValue();
    }

    public function test_teman_satu_wifi_tidak_bisa_menahan_perangkat_pemilik_akun(): void
    {
        $this->buatAkun(Peran::Siswa, 'siti');
        $kuki = $this->kukiPerangkat('siti');

        foreach (range(1, 6) as $urut) {
            $this->masuk('siti', 'tebakan'.$urut);
        }

        // Perangkat yang belum dikenal tetap kena jeda.
        $this->masuk('siti')->assertSessionHasErrors('identitas');
        $this->assertGuest();

        // HP Siti sendiri tetap bisa masuk.
        $this->withCookie('perangkat_masuk', $kuki);
        $this->masuk('siti')->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    // Kuki penanda hanya berlaku untuk akun yang pernah berhasil masuk di
    // perangkat itu, jadi kuki akun sendiri tidak membuka jalan ke akun lain.
    public function test_kuki_akun_sendiri_tidak_melewati_jeda_akun_lain(): void
    {
        $this->buatAkun(Peran::Siswa, 'siti');
        $this->buatAkun(Peran::Siswa, 'andi');
        $this->withCookie('perangkat_masuk', $this->kukiPerangkat('andi'));

        foreach (range(1, 3) as $urut) {
            $this->masuk('siti', 'tebakan'.$urut);
        }

        $this->defaultCookies = [];
        $this->masuk('siti')->assertSessionHasErrors('identitas');
        $this->assertGuest();
    }

    // Tiap gagal masuk menahan satu proses server sekitar 0,4 detik. Username
    // yang berganti tiap kali tidak pernah kena jeda, jadi satu IP bisa
    // memenuhi seluruh proses server semua sekolah.
    public function test_banjir_gagal_dari_satu_ip_ditolak_tanpa_mencocokkan_kata_sandi(): void
    {
        $this->buatAkun(Peran::Siswa, 'siti');
        $kuki = $this->kukiPerangkat('siti');

        foreach (range(1, 100) as $urut) {
            $this->masuk('asal'.$urut, 'tebakan9');
        }

        $dicocokkan = 0;
        Event::listen(Attempting::class, function () use (&$dicocokkan) {
            $dicocokkan++;
        });

        $this->masuk('asal101', 'tebakan9')->assertSessionHasErrors('identitas');
        $this->masuk('siti')->assertSessionHasErrors('identitas');
        $this->assertSame(0, $dicocokkan);
        $this->assertGuest();

        // HP yang sudah dikenal akunnya tetap bisa masuk.
        $this->withCookie('perangkat_masuk', $kuki);
        $this->masuk('siti')->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_batas_gagal_per_ip_tidak_menyentuh_ip_lain(): void
    {
        $this->buatAkun(Peran::Siswa, 'siti');

        foreach (range(1, 100) as $urut) {
            $this->masuk('asal'.$urut, 'tebakan9');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2']);
        $this->masuk('siti')->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    // Penyimpan cache database hanya menghapus baris yang kedaluwarsa kalau
    // kuncinya dibaca lagi. Username asal dari percobaan gagal tidak pernah
    // dibaca lagi, jadi tabelnya tumbuh tanpa batas.
    public function test_baris_cache_kedaluwarsa_disapu(): void
    {
        DB::table('cache')->insert([
            ['key' => 'lama', 'value' => 'i:1;', 'expiration' => now()->subMinute()->getTimestamp()],
            ['key' => 'baru', 'value' => 'i:1;', 'expiration' => now()->addHour()->getTimestamp()],
        ]);

        $this->artisan('ujian:bersihkan-cache')->assertSuccessful();

        $this->assertSame(['baru'], DB::table('cache')->pluck('key')->all());
    }
}
