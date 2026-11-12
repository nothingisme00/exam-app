<?php

namespace Tests\Unit;

use App\Support\NilaiRapor;
use PHPUnit\Framework\TestCase;

// Contohnya sama persis dengan tests/js/nilai.test.js, karena layar buku
// nilai menghitung dengan rumus kembar saat guru mengetik.
class NilaiRaporTest extends TestCase
{
    private const BOBOT = ['harian' => 40, 'uts' => 30, 'uas' => 30];

    private const ATURAN = [
        'bobot' => self::BOBOT,
        'batas_atas' => 85,
        'batas_bawah' => 70,
        'kalimat_atas' => 'Sangat baik.',
        'kalimat_tengah' => 'Baik.',
        'kalimat_bawah' => 'Perlu bimbingan.',
    ];

    // Keputusan pemilik produk: kolom kosong dihitung nol.
    public function test_harian_dibagi_jumlah_kolom(): void
    {
        $this->assertSame(50.0, NilaiRapor::harian([80, 70, 90, 60], 6));
        $this->assertNull(NilaiRapor::harian([], 0));
    }

    public function test_nilai_akhir(): void
    {
        $this->assertSame(81, NilaiRapor::akhir(self::BOBOT, ['harian' => 75, 'uts' => 80, 'uas' => 90], 'akhir'));
        $this->assertSame(77, NilaiRapor::akhir(self::BOBOT, ['harian' => 75, 'uts' => 80, 'uas' => null], 'akhir'));
        $this->assertSame(77, NilaiRapor::akhir(self::BOBOT, ['harian' => 75, 'uts' => 80, 'uas' => 90], 'tengah'));
        $this->assertNull(NilaiRapor::akhir(self::BOBOT, ['harian' => null, 'uts' => null, 'uas' => null], 'akhir'));
        $this->assertSame(69, NilaiRapor::akhir(self::BOBOT, ['harian' => 50, 'uts' => 81, 'uas' => 82], 'akhir'));
    }

    public function test_kalimat_capaian(): void
    {
        $this->assertSame('Sangat baik.', NilaiRapor::kalimat(self::ATURAN, 85, null));
        $this->assertSame('Baik.', NilaiRapor::kalimat(self::ATURAN, 70, null));
        $this->assertSame('Perlu bimbingan.', NilaiRapor::kalimat(self::ATURAN, 69, null));
        $this->assertSame('Rajin sekali.', NilaiRapor::kalimat(self::ATURAN, 90, 'Rajin sekali.'));
        $this->assertNull(NilaiRapor::kalimat(self::ATURAN, null, null));
    }

    public function test_angka_pengganti_uts_menang(): void
    {
        $baris = [
            'harian' => [1 => 80, 2 => 70],
            'uts' => ['aplikasi' => 40.0, 'ganti' => 75],
            'uas' => ['aplikasi' => 90.0, 'ganti' => null],
            'deskripsi' => null,
        ];

        $this->assertSame(['nilai' => 80, 'deskripsi' => 'Baik.'], NilaiRapor::hitung(self::ATURAN, $baris, 2, 'akhir'));
    }

    // Kolom ulangan harian memakai angka pengganti guru, kalau kosong angka
    // dari ulangannya, kalau kosong juga nol. Harian (80 + 60 + 90 + 0) / 4.
    public function test_kolom_ulangan_harian(): void
    {
        $baris = [
            'harian' => [1 => 80, 3 => 90],
            'ulangan' => [
                2 => ['aplikasi' => 60.0, 'menunggu' => false],
                3 => ['aplikasi' => 40.0, 'menunggu' => false],
            ],
            'uts' => ['aplikasi' => 80.0, 'ganti' => null],
            'uas' => ['aplikasi' => 90.0, 'ganti' => null],
            'deskripsi' => null,
        ];

        $this->assertEquals([1 => 80, 3 => 90, 2 => 60], NilaiRapor::nilaiHarian($baris));
        $this->assertSame(['nilai' => 74, 'deskripsi' => 'Baik.'], NilaiRapor::hitung(self::ATURAN, $baris, 4, 'akhir'));
    }
}
