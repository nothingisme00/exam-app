<?php

namespace Tests\Feature\Superadmin;

use App\Enums\Peran;
use App\Models\PaketLangganan;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Support\PemakaianSekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemakaianTest extends TestCase
{
    use RefreshDatabase;

    public function test_sekolah_yang_melewati_batas_paketnya_ditandai(): void
    {
        $paket = PaketLangganan::create([
            'nama' => 'Kecil',
            'harga' => 1000000,
            'lama_bulan' => 12,
            'batas_siswa' => 2,
        ]);

        $sekolah = Sekolah::create(['nama' => 'SMK Uji', 'aktif' => true, 'paket_id' => $paket->id]);

        foreach (['0051234567', '0051234568', '0051234569'] as $nisn) {
            Pengguna::create([
                'sekolah_id' => $sekolah->id,
                'peran' => Peran::Siswa,
                'nama' => 'Siswa '.$nisn,
                'identitas' => $nisn,
                'kata_sandi' => 'rahasia123',
            ]);
        }

        $pakai = PemakaianSekolah::untuk($sekolah->fresh());

        $this->assertSame(3, $pakai['siswa']);
        $this->assertSame(2, $pakai['batas_siswa']);
        $this->assertTrue($pakai['lewat_batas']);
    }
}
