<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\BukuNilaiController;
use App\Http\Requests\Isian;
use App\Support\NilaiRapor;
use Illuminate\Validation\Rule;

// Kirim buku ke wali kelas. Kirim tengah semester tidak mengunci buku, jadi
// buku yang sudah dikirim tengah tetap boleh dikirim lagi.
class KirimBukuRequest extends Isian
{
    public function authorize(): bool
    {
        BukuNilaiController::pastikanPemegang($this, $this->route('buku'));

        return true;
    }

    public function rules(): array
    {
        return ['jenis' => ['required', Rule::in(NilaiRapor::JENIS)]];
    }
}
