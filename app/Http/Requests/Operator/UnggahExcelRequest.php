<?php

namespace App\Http\Requests\Operator;

use App\Http\Requests\Isian;

// Langkah unggah di impor siswa, guru, dan mapel. Sampai tiga berkas
// sekaligus, sejak 12 Oktober 2026.
class UnggahExcelRequest extends Isian
{
    public function rules(): array
    {
        return [
            'berkas' => ['required', 'array', 'max:3'],
            'berkas.*' => ['file', 'mimes:xlsx,xls', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'berkas.required' => 'Pilih dulu berkas templatenya.',
            'berkas.max' => 'Paling banyak 3 berkas sekali unggah.',
            'berkas.*.file' => 'Pilih dulu berkas templatenya.',
            'berkas.*.mimes' => 'Ada berkas yang bukan Excel. Pakai berkas berakhiran xlsx.',
            'berkas.*.max' => 'Ada berkas yang lebih dari 2 MB. Hapus lembar lain di dalamnya lalu unggah lagi.',
        ];
    }
}
