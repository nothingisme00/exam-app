<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Tajuk yang dipasang di setiap balasan aplikasi. Tanpa ini layar staf bisa
// dibingkai situs lain untuk menjebak klik, dan link pengawas yang berupa
// kunci bisa bocor lewat Referer.
class TajukKeamananTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_tidak_boleh_dibingkai_situs_lain(): void
    {
        $this->get('/masuk')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'");
    }

    // Link pengawas berisi kunci di alamatnya. Tanpa Referrer-Policy, alamat
    // itu ikut terkirim ke situs manapun yang ditautkan dari halaman itu.
    public function test_alamat_dan_isi_berkas_tidak_bocor(): void
    {
        $this->get('/masuk')
            ->assertHeader('Referrer-Policy', 'same-origin')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    // Hanya lewat HTTPS. Kalau ikut terkirim lewat HTTP di laptop, browser
    // menolak membuka alamat pengembangan tanpa HTTPS selama setahun.
    public function test_https_dipaksa_hanya_kalau_sudah_lewat_https(): void
    {
        $this->get('https://localhost/masuk')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');

        $this->get('http://localhost/masuk')
            ->assertHeaderMissing('Strict-Transport-Security');
    }
}
