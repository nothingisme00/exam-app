<?php

namespace App\Http\Requests\Superadmin;

use App\Http\Requests\Isian;
use App\Support\BatasAkun;
use Illuminate\Validation\Rule;

// Akun operator tambahan untuk satu sekolah. Akun operator hanya lewat
// superadmin, PRD bagian 3.
class OperatorBaruRequest extends Isian
{
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'identitas' => [
                'required', ...BatasAkun::username(),
                Rule::unique('pengguna', 'identitas')->where('sekolah_id', $this->route('sekolah')->id),
            ],
            'kata_sandi' => ['required', ...BatasAkun::kataSandi()],
        ];
    }

    public function messages(): array
    {
        return BatasAkun::pesan('identitas', 'kata_sandi');
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama operator',
            'identitas' => 'nama pengguna',
            'kata_sandi' => 'kata sandi',
        ];
    }
}
