<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\StafController;
use App\Http\Requests\Isian;

// Tambah dan ubah akun guru. Kiriman lama yang masih membawa peran, username,
// atau kata sandi tidak terbaca, jadi akunnya tetap guru buatan sistem.
class GuruRequest extends Isian
{
    public function authorize(): bool
    {
        if ($staf = $this->route('staf')) {
            StafController::pastikanGuru($this, $staf);
        }

        return true;
    }

    public function rules(): array
    {
        $aturan = [
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
        ];

        if ($this->route('staf')) {
            $aturan['aktif'] = ['required', 'boolean'];
        }

        return $aturan;
    }

    public function messages(): array
    {
        return ['nama.required' => 'Tulis nama lengkapnya.'];
    }

    public function attributes(): array
    {
        return ['nama' => 'nama', 'email' => 'email'];
    }
}
