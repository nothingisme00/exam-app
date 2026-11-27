<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\ImporSiswaController;
use App\Http\Requests\Isian;

// Isinya diperiksa lagi lewat ImporSiswa::periksa, karena kiriman dari layar
// tidak dipercaya. Di sini hanya bentuk dan jumlahnya.
class SimpanImporSiswaRequest extends Isian
{
    public function authorize(): bool
    {
        $this->hentikan(ImporSiswaController::tolakTanpaTahunAjaran($this));

        return true;
    }

    public function rules(): array
    {
        // Batasnya karena menyimpan memakai set_time_limit(0).
        return ['siswa' => ['required', 'array', 'min:1', 'max:3000'], 'siswa.*' => ['array']];
    }

    public function messages(): array
    {
        return [
            'siswa.required' => 'Tidak ada siswa yang bisa disimpan.',
            'siswa.max' => 'Paling banyak 3000 siswa sekali simpan. Bagi berkasnya lalu unggah lagi.',
        ];
    }
}
