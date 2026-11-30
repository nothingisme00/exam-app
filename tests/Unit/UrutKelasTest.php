<?php

namespace Tests\Unit;

use App\Support\UrutKelas;
use PHPUnit\Framework\TestCase;

// Kelas dan ruang urut jenjang dulu, keputusan pemilik produk 30 November
// 2026. Database server membaca "XI LAYKES A" sebagai "XILAYKESA" dan
// menaruhnya sesudah "XII TLM".
class UrutKelasTest extends TestCase
{
    public function test_jenjang_dulu_lalu_nama_dengan_angka_dibaca_angka(): void
    {
        $nama = ['XII TLM', 'XI LAYKES A', 'X DKV', 'Lab 1', 'X TLM 10', 'X TLM 9', '10 A', '9 A', 'XII DKV'];

        usort($nama, UrutKelas::banding(...));

        $this->assertSame(
            ['9 A', '10 A', 'X DKV', 'X TLM 9', 'X TLM 10', 'XI LAYKES A', 'XII DKV', 'XII TLM', 'Lab 1'],
            $nama,
        );
    }
}
