<?php

namespace App\Http\Requests\Pengawas;

use App\Enums\Peran;
use App\Http\Requests\Isian;
use App\Support\WewenangPengawas;

// Tombol Mengerti di papan pantau. Pengawas ruang itu saja, karena operator
// yang membuka papan pantau dari kantor bukan penerima pesannya.
class BacaPesanRequest extends Isian
{
    public function authorize(): bool
    {
        $orang = $this->user();

        abort_unless($orang->peran !== Peran::Operator
            && WewenangPengawas::bolehMemantau($orang, $this->route('sesi')), 403);

        return true;
    }

    public function rules(): array
    {
        return [
            'sampai' => ['required', 'integer'],
        ];
    }
}
