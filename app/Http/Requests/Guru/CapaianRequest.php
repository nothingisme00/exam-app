<?php

namespace App\Http\Requests\Guru;

// Kalimat capaian pengganti untuk satu siswa. Kosong berarti kembali ke
// kalimat dari rentang nilai.
class CapaianRequest extends IsianBukuNilai
{
    public function rules(): array
    {
        return [
            'siswa_id' => ['required', 'integer'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['deskripsi' => 'kalimat'];
    }
}
