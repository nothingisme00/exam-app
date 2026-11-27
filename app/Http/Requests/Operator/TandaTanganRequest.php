<?php

namespace App\Http\Requests\Operator;

use App\Http\Requests\Isian;
use App\Support\GambarSoal;

// Foto tanda tangan kepala sekolah. Latarnya dibuang TandaTangan::bersihkan.
class TandaTanganRequest extends Isian
{
    public function rules(): array
    {
        return ['ttd' => ['required', ...GambarSoal::ATURAN]];
    }

    public function messages(): array
    {
        return ['ttd.dimensions' => GambarSoal::PESAN_SISI];
    }
}
