<?php

namespace Tests;

use App\Support\Pengaturan;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // Skema memakai tipe ENUM PostgreSQL. Tanpa baris ini, menyegarkan database
    // uji hanya membuang tabelnya dan tipe ENUM lama tertinggal.
    protected $dropTypes = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Pengaturan diingat statis sepanjang proses, sedangkan database tes
        // digulung balik tiap tes. Tanpa ini nama aplikasi yang disimpan satu
        // tes terbawa ke tes berikutnya.
        Pengaturan::lupakan();
    }

    // AuthenticateSession menyimpan sidik kata sandi akun yang masuk di sesi,
    // dan sesi tes dipakai bersama sepanjang satu tes. Di aplikasi sungguhan
    // berganti akun selalu lewat masuk atau keluar yang memperbarui sidik itu,
    // sedangkan actingAs tidak, jadi akun kedua dalam satu tes dikira memakai
    // kata sandi lama lalu dikeluarkan. Sidik yang tertinggal di sesi tamu,
    // misalnya akun yang sudah dihapus, dibuang App\Http\Middleware\AuthenticateSession.
    public function be(Authenticatable $user, $guard = null)
    {
        $this->app['session.store']->forget('password_hash_web');

        return parent::be($user, $guard);
    }
}
