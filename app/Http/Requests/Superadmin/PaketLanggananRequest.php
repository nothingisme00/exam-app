<?php

namespace App\Http\Requests\Superadmin;

use App\Http\Requests\Isian;
use Illuminate\Validation\Rule;

class PaketLanggananRequest extends Isian
{
    public function rules(): array
    {
        return [
            'nama' => [
                'required', 'string', 'max:60',
                Rule::unique('paket_langganan', 'nama')->ignore($this->route('paket')?->id),
            ],
            'harga' => ['required', 'integer', 'min:0'],
            'lama_bulan' => ['required', 'integer', 'min:1', 'max:60'],
            'batas_siswa' => ['nullable', 'integer', 'min:1'],
            'batas_guru' => ['nullable', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama paket',
            'lama_bulan' => 'lama berlangganan',
            'batas_siswa' => 'batas siswa',
            'batas_guru' => 'batas guru',
        ];
    }
}
