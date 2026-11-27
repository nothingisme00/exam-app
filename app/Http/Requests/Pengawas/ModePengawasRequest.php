<?php

namespace App\Http\Requests\Pengawas;

use App\Enums\Peran;
use App\Http\Requests\Isian;

// Sakelar mode pengawas di Pengaturan, operator saja. Sekolahnya selalu dari
// akun operator, tidak pernah dari kiriman.
class ModePengawasRequest extends Isian
{
    public function authorize(): bool
    {
        abort_unless($this->user()->peran === Peran::Operator, 403);

        return true;
    }

    public function rules(): array
    {
        return [
            'pakai_pengawas' => ['required', 'boolean'],
        ];
    }
}
