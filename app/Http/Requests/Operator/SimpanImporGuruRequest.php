<?php

namespace App\Http\Requests\Operator;

use App\Http\Requests\Isian;

// Isinya diperiksa lagi lewat ImporGuru::periksa, karena kiriman dari layar
// tidak dipercaya. Di sini hanya bentuk dan jumlahnya.
class SimpanImporGuruRequest extends Isian
{
    public function rules(): array
    {
        return ['guru' => ['required', 'array', 'min:1', 'max:500'], 'guru.*' => ['array']];
    }

    public function messages(): array
    {
        return [
            'guru.required' => 'Tidak ada guru yang bisa disimpan.',
            'guru.max' => 'Paling banyak 500 guru sekali simpan. Bagi berkasnya lalu unggah lagi.',
        ];
    }
}
