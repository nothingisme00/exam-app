<?php

namespace Tests;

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
    }

    // AuthenticateSession menyimpan sidik kata sandi akun yang masuk di sesi,
    // dan sesi tes dipakai bersama sepanjang satu tes. Di aplikasi sungguhan
    // berganti akun selalu lewat masuk atau keluar yang memperbarui sidik itu,
    // sedangkan actingAs tidak, jadi akun kedua dalam satu tes dikira memakai
    // kata sandi lama lalu dikeluarkan.
    public function be(Authenticatable $user, $guard = null)
    {
        $this->app['session.store']->forget('password_hash_web');

        return parent::be($user, $guard);
    }
}
