<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\MemilikiPaket;
use App\Http\Requests\Isian;

// Sakelar Siswa boleh melihat nilai untuk ulangan harian, diatur gurunya.
class TampilkanNilaiRequest extends Isian
{
    use MemilikiPaket;

    public function authorize(): bool
    {
        $this->pastikanUlangan($this, $this->route('paket'));

        return true;
    }

    public function rules(): array
    {
        return ['tampilkan_nilai' => ['required', 'boolean']];
    }
}
