<?php

namespace App\Http\Requests;

use App\Support\BatasAkun;

// Guru dan operator mengganti kata sandinya sendiri. Kata sandi lama tidak
// dibatasi panjangnya, karena yang diperiksa hanya cocok atau tidak.
class GantiKataSandiRequest extends Isian
{
    public function rules(): array
    {
        return [
            'kata_sandi_lama' => ['required', 'current_password'],
            'kata_sandi' => ['required', ...BatasAkun::kataSandi()],
        ];
    }

    public function messages(): array
    {
        return [
            'kata_sandi_lama.required' => 'Tulis kata sandi yang sekarang dipakai.',
            'kata_sandi_lama.current_password' => 'Kata sandi lamanya belum cocok.',
            'kata_sandi.required' => 'Tulis kata sandi baru.',
            ...BatasAkun::pesan(null, 'kata_sandi'),
        ];
    }
}
