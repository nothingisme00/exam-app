<?php

namespace App\Http\Controllers;

use App\Support\TandaTangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Gambar tanda tangan kepala sekolah untuk kartu ujian (operator) dan rapor
// (wali kelas). Sekolahnya dibaca dari akun yang masuk, jadi tidak ada jalan
// menunjuk tanda tangan sekolah lain.
class TandaTanganController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $jalur = TandaTangan::jalur($request->user()->sekolah) ?? abort(404);

        return Storage::disk('local')->response($jalur, null, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
