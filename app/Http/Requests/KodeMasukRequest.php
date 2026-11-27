<?php

namespace App\Http\Requests;

// Satu isian untuk dua macam kode superadmin: 6 angka dari HP atau kode
// cadangan.
class KodeMasukRequest extends Isian
{
    public function rules(): array
    {
        return ['kode' => ['required', 'string', 'max:20']];
    }

    public function attributes(): array
    {
        return ['kode' => 'kode'];
    }
}
