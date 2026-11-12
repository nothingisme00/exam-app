<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DataAwalTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_awal_menyiapkan_satu_akun_untuk_tiap_peran(): void
    {
        $this->seed();

        // Akun pengawas hanya lahir dari link pengawas satu ruang dan tidak
        // punya kata sandi yang bisa diketik, jadi data awal tidak membuatnya.
        foreach (array_filter(Peran::cases(), fn (Peran $peran) => $peran !== Peran::Pengawas) as $peran) {
            $this->assertTrue(
                Pengguna::where('peran', $peran)->exists(),
                "Tidak ada akun dengan peran {$peran->value}.",
            );
        }
    }

    // Data awal berisi akun superadmin berkata sandi rahasia123 yang tertulis
    // di PANDUAN.md. Di server sungguhan itu sama dengan pintu yang terbuka.
    public function test_data_awal_menolak_jalan_di_server_sungguhan(): void
    {
        $this->app['env'] = 'production';

        // Di server orang mengetik --force untuk melewati pertanyaan Laravel.
        $this->assertThrows(
            fn () => $this->artisan('db:seed', ['--force' => true])->run(),
            RuntimeException::class,
        );
        $this->assertSame(0, Pengguna::count());
    }

    public function test_akun_siswa_menyimpan_kata_sandi_kartunya(): void
    {
        $this->seed();

        $siswa = Pengguna::where('peran', Peran::Siswa)->firstOrFail();

        $this->assertNotNull(
            $siswa->kata_sandi_kartu,
            'Tanpa ini kartu ujian siswa tidak bisa dicetak ulang.',
        );
    }
}
