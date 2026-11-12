<?php

namespace Tests\Feature;

use Tests\TestCase;

// Halaman bawaan Laravel di /up memuat skrip dari CDN pihak ketiga tanpa versi
// tetap. Pemantau hanya butuh tanda server hidup.
class HalamanUpTest extends TestCase
{
    public function test_up_membalas_teks_tanpa_skrip_luar_dan_tanpa_sesi(): void
    {
        $balasan = $this->get('/up');

        $balasan->assertOk();
        $this->assertSame('OK', $balasan->getContent());
        $this->assertStringStartsWith('text/plain', $balasan->headers->get('Content-Type'));
        $this->assertEmpty($balasan->headers->getCookies());
    }
}
