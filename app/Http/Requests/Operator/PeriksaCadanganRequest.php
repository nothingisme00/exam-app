<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\SimulasiController;
use App\Http\Requests\Isian;
use App\Models\Sekolah;

// Batas 20 MB sama dengan setelan nginx dan PHP, lihat CadanganSekolah.
class PeriksaCadanganRequest extends Isian
{
    public Sekolah $sekolah;

    public function authorize(): bool
    {
        $this->sekolah = SimulasiController::induk($this);

        return true;
    }

    public function rules(): array
    {
        return [
            'berkas' => ['required', 'file', 'mimes:zip', 'max:20480'],
            'kata_sandi' => ['required', 'string', 'max:64'],
        ];
    }
}
