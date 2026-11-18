<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

// Server menjalankan php artisan optimize, yang menyimpan daftar alamat dalam
// cache. Dengan cache itu routes/web.php tidak dijalankan lagi, jadi
// Route::bind yang ditulis di sana tidak pernah terpasang dan semua alamat
// sekolah seperti /gim membalas 500. Ketahuan 18 November 2026, padahal
// sudah begitu sejak commit pertama, karena laptop tidak pernah memakai cache.
//
// Sengaja tanpa RefreshDatabase, karena aplikasinya dimuat ulang di tengah tes
// supaya alamat dibaca dari cache. Tidak ada baris yang ditulis.
class AlamatTersimpanTest extends TestCase
{
    public function test_alamat_sekolah_tetap_benar_sesudah_daftar_alamat_dicache(): void
    {
        Artisan::call('route:cache');

        try {
            $this->refreshApplication();

            $this->assertTrue($this->app->routesAreCached());

            // Kode yang tidak ada wajib 404, bukan 500 karena dicari lewat id.
            $this->get('/kode-tidak-ada')->assertNotFound();

            // Superadmin tidak bisa membuka sekolah latihan. Dicek lewat
            // pengikatnya langsung supaya tidak perlu akun superadmin.
            $this->assertNotNull($this->app['router']->getBindingCallback('sekolah'));
            $this->assertNotNull($this->app['router']->getBindingCallback('sekolahMasuk'));
        } finally {
            Artisan::call('route:clear');
        }
    }
}
