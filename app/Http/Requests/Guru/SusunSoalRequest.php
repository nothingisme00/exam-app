<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\MemilikiPaket;
use App\Http\Requests\Isian;

// Urutan soal dan tanda tidak diacak, tersimpan sendiri begitu digeser.
// Kiriman layar dirapikan lagi lewat UrutanSoal::rapikan di controller.
class SusunSoalRequest extends Isian
{
    use MemilikiPaket;

    public function authorize(): bool
    {
        $this->hentikan($this->tolakKalauBukanDraf($this, $this->route('paket')));

        return true;
    }

    public function rules(): array
    {
        return [
            'soal' => ['required', 'array', 'min:1'],
            'soal.*.id' => ['required', 'integer'],
            'soal.*.tetap' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['soal' => 'daftar soal'];
    }
}
