<?php

namespace App\Http\Requests;

use App\Support\BatasAkun;

// Layar masuk semua peran. Jeda masuk dan batas per IP diperiksa controller.
class MasukRequest extends Isian
{
    public function rules(): array
    {
        return [
            'identitas' => ['required', ...BatasAkun::username()],
            'kata_sandi' => ['required', ...BatasAkun::kataSandi()],
            'sekolah_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return BatasAkun::pesan('identitas', 'kata_sandi');
    }

    public function attributes(): array
    {
        return ['identitas' => 'username', 'kata_sandi' => 'kata sandi'];
    }
}
