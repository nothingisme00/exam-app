<?php

namespace App\Http\Controllers;

use App\Support\PesanPembaruan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Diperiksa layar guru dan operator tiap lima menit lewat fetch biasa, bukan
// kunjungan Inertia. Muat ulang Inertia sesudah versi baru terpasang melihat
// versi aset berbeda lalu memuat ulang halaman sendiri, padahal guru bisa
// sedang mengetik. Yang diminta pemilik produk adalah pesan yang menyuruh
// memuat ulang.
class PembaruanController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json(['pembaruan' => PesanPembaruan::untuk($request->user())]);
    }
}
