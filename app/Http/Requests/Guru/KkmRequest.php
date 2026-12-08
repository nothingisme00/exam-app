<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\MemilikiPaket;
use App\Http\Requests\Isian;

// KKM paket, diisi guru pembuatnya kapan saja, 8 Desember 2026.
class KkmRequest extends Isian
{
    use MemilikiPaket;

    public function authorize(): bool
    {
        $this->pastikanBolehAtasPaket($this, $this->route('paket'));

        return true;
    }

    public function rules(): array
    {
        return ['kkm' => ['nullable', 'integer', 'min:0', 'max:100']];
    }
}
