<?php

namespace App\Http\Requests\Operator;

use App\Http\Requests\Isian;
use App\Support\GambarSoal;

// Logo sekolah dan logo kedua, dikirim sendiri begitu dipilih.
class LogoRequest extends Isian
{
    public function rules(): array
    {
        return ['logo' => ['required', ...GambarSoal::ATURAN]];
    }

    public function messages(): array
    {
        return ['logo.dimensions' => GambarSoal::PESAN_SISI];
    }
}
