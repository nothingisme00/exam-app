<?php

namespace App\Http\Requests\Guru;

// Tambah kolom harian dan ganti nama kolom.
class KolomNilaiRequest extends IsianBukuNilai
{
    public function rules(): array
    {
        return ['nama' => ['required', 'string', 'max:30']];
    }

    public function attributes(): array
    {
        return ['nama' => 'nama kolom'];
    }
}
