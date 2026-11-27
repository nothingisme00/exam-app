<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\RaporController;
use App\Http\Requests\Isian;
use App\Models\EkskulSiswa;
use App\Support\NilaiRapor;
use Illuminate\Validation\Rule;

// Isian wali kelas untuk satu siswa: ketidakhadiran, catatan, kenaikan, dan
// ekskul. Kenaikan yang tidak cocok dengan jenjang diperiksa controller.
class RaporSiswaRequest extends Isian
{
    public function authorize(): bool
    {
        $kelas = $this->route('kelas');

        RaporController::pastikanWali($this, $kelas);
        abort_unless($kelas->siswa()->whereKey($this->route('siswa')->id)->exists(), 404);

        return true;
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in(NilaiRapor::JENIS)],
            'sakit' => ['required', 'integer', 'between:0,200'],
            'izin' => ['required', 'integer', 'between:0,200'],
            'alpa' => ['required', 'integer', 'between:0,200'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'kenaikan' => ['nullable', Rule::in(RaporController::KENAIKAN)],
            'ekskul' => ['present', 'array', 'max:10'],
            'ekskul.*.nama' => ['required', 'string', 'max:50'],
            'ekskul.*.predikat' => ['required', Rule::in(EkskulSiswa::PREDIKAT)],
        ];
    }

    public function attributes(): array
    {
        return [
            'alpa' => 'tanpa keterangan',
            'ekskul.*.nama' => 'nama ekskul',
            'ekskul.*.predikat' => 'predikat',
        ];
    }
}
