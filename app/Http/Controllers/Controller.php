<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

abstract class Controller
{
    // Semua data terikat satu sekolah. Tanpa penjagaan ini, admin sekolah lain
    // bisa menyunting data tetangganya hanya dengan menebak nomor di alamat.
    protected function pastikanMilikSekolah(Request $request, Model $data): void
    {
        abort_unless($data->sekolah_id === $request->user()->sekolah_id, 404);
    }
}
