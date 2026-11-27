<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\KelasController;
use App\Http\Requests\Isian;
use App\Models\TahunAjaran;

// Tabel Atur wali kelas, keputusan pemilik produk 16 November 2026. Kunci
// larik adalah nomor kelas, jadi kelasnya diperiksa terpisah di controller.
class WaliKelasRequest extends Isian
{
    public TahunAjaran $tahun;

    public function authorize(): bool
    {
        $this->tahun = KelasController::tahunAktif($this);

        return true;
    }

    public function rules(): array
    {
        return ['wali' => ['required', 'array'], 'wali.*' => KelasRequest::aturanWali($this->user()->sekolah_id)];
    }
}
