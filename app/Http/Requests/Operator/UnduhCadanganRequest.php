<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\SimulasiController;
use App\Http\Requests\Isian;
use App\Models\Sekolah;

// Kata sandi pengunci berkas cadangan, diketik dua kali karena berkasnya
// tidak bisa dibuka siapa pun kalau kata sandinya lupa.
class UnduhCadanganRequest extends Isian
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
            'kata_sandi' => ['required', 'string', 'min:8', 'max:64', 'confirmed'],
        ];
    }
}
