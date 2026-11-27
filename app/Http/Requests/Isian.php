<?php

namespace App\Http\Requests;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// Induk semua pemeriksaan isian sejak 27 November 2026, keputusan pemilik
// produk untuk mengikuti gaya Laravel terbaru.
//
// Laravel menjalankan authorize() sebelum rules(). Penjaga sekolah dan
// wewenang yang dulu jalan di baris pertama controller pindah ke sana dalam
// urutan yang sama, jadi orang dari sekolah lain tetap ditolak 403 atau 404
// sebelum isiannya dibaca. IsolasiSekolahTest menjaganya. Penjaga yang
// abort(404) dipanggil apa adanya, jangan diganti return false yang jadi 403.
abstract class Isian extends FormRequest
{
    // Supaya trait penjaga milik controller, misalnya Guru\MemilikiPaket,
    // bisa dipakai apa adanya di sini.
    protected function pastikanMilikSekolah(Request $request, Model $data): void
    {
        Controller::pastikanMilikSekolah($request, $data);
    }

    // Penjaga yang membalas pesan kuning, misalnya paket yang sudah dikunci.
    // Dilempar supaya tetap jalan sebelum aturan isian, seperti dulu.
    protected function hentikan(?RedirectResponse $balasan): void
    {
        if ($balasan !== null) {
            throw new HttpResponseException($balasan);
        }
    }
}
