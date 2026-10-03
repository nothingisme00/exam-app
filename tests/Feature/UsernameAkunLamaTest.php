<?php

namespace Tests\Feature;

use App\Enums\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

// Sejak 3 Oktober 2026 tidak ada yang masuk dengan NISN atau NIP. Akun lama
// yang identitasnya masih nomor induknya dibuatkan username lewat migrasi.
class UsernameAkunLamaTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    public function test_siswa_dan_guru_lama_mendapat_username_dan_kata_sandinya_tetap(): void
    {
        $siswa = $this->buatAkun(Peran::Siswa, '0051234567');
        $siswa->update(['nomor_induk' => '0051234567']);
        $guru = $this->buatAkun(Peran::Guru, '198701012010011001');
        $guru->update(['nomor_induk' => '198701012010011001']);
        $budi = $this->buatAkun(Peran::Guru, 'budi');
        $operator = $this->buatAkun(Peran::Operator, 'operator');

        (require database_path('migrations/2026_10_03_000200_username_untuk_akun_lama.php'))->up();

        foreach ([$siswa, $guru] as $akun) {
            $baru = $akun->fresh();

            $this->assertMatchesRegularExpression('/^[a-z]{4}[2-9]{5}$/', $baru->identitas);
            $this->assertSame($akun->nomor_induk, $baru->nomor_induk);
            $this->assertTrue(Hash::check('rahasia123', $baru->kata_sandi));
        }

        $this->assertSame('budi', $budi->fresh()->identitas);
        $this->assertSame('operator', $operator->fresh()->identitas);
    }
}
