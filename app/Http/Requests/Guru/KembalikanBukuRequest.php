<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\RaporController;
use App\Http\Requests\Isian;
use App\Support\NilaiRapor;
use Illuminate\Validation\Rule;

// Wali kelas mengembalikan buku nilai ke gurunya.
class KembalikanBukuRequest extends Isian
{
    public function authorize(): bool
    {
        $kelas = $this->route('kelas');

        RaporController::pastikanWali($this, $kelas);
        abort_unless($this->route('buku')->kelas_id === $kelas->id, 404);

        return true;
    }

    public function rules(): array
    {
        return ['jenis' => ['required', Rule::in(NilaiRapor::JENIS)]];
    }
}
