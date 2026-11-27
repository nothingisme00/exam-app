<?php

namespace App\Http\Requests\Operator;

use App\Http\Requests\Isian;

// Isinya diperiksa lagi lewat ImporMapel::periksa, karena kiriman dari layar
// tidak dipercaya. Di sini hanya bentuk dan jumlahnya.
class SimpanImporMapelRequest extends Isian
{
    public function rules(): array
    {
        return ['mapel' => ['required', 'array', 'min:1', 'max:300'], 'mapel.*' => ['array']];
    }

    public function messages(): array
    {
        return [
            'mapel.required' => 'Tidak ada mata pelajaran yang bisa disimpan.',
            'mapel.max' => 'Paling banyak 300 mata pelajaran sekali simpan.',
        ];
    }
}
