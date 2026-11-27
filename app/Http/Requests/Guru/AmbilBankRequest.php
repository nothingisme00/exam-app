<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\MemilikiPaket;
use App\Http\Requests\Isian;

// Ambil dari bank. Soalnya dibaca ulang lewat BankSoal di
// SoalDalamPaket::salin, karena id yang dikirim layar tidak dipercaya.
class AmbilBankRequest extends Isian
{
    use MemilikiPaket;

    public function authorize(): bool
    {
        $this->hentikan($this->tolakKalauBukanDraf($this, $this->route('paket')));

        return true;
    }

    public function rules(): array
    {
        return ['soal' => ['required', 'array', 'min:1'], 'soal.*' => ['integer']];
    }

    public function messages(): array
    {
        return ['soal.required' => 'Pilih dulu soal yang mau diambil.'];
    }
}
