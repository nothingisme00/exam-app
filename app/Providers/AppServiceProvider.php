<?php

namespace App\Providers;

use App\Models\Sekolah;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Pengikat alamat wajib di sini, bukan di routes/web.php. Server
        // menjalankan php artisan optimize yang menyimpan daftar alamat dalam
        // cache, dan sesudah itu routes/web.php tidak dijalankan lagi. Dulu
        // pengikat sekolahMasuk ditulis di sana, jadi di server /gim dicari
        // lewat nomor id dan membalas 500. Ketahuan 18 November 2026.

        // Alamat masuk tiap sekolah, misalnya namadomain.id/gim. Huruf besar
        // diterima karena siswa mengetiknya dari kartu.
        Route::bind('sekolahMasuk', fn (string $kode) => Sekolah::where('aktif', true)
            ->where('kode', strtolower($kode))
            ->firstOrFail());

        // {sekolah} hanya dipakai alamat superadmin. Sekolah latihan buatan
        // operator bukan pelanggan, jadi superadmin tidak bisa membuka atau
        // menambah operator ke sana.
        Route::bind('sekolah', fn (string $id) => Sekolah::sungguhan()->findOrFail($id));
    }
}
