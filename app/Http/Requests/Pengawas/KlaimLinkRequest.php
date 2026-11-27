<?php

namespace App\Http\Requests\Pengawas;

use App\Http\Requests\Isian;

// Pengawas mengetik namanya di link per ruang. Jam tugas dan perangkat
// diperiksa controller di dalam transaksi yang mengunci barisnya.
class KlaimLinkRequest extends Isian
{
    public function rules(): array
    {
        return ['nama' => ['required', 'string', 'max:100']];
    }

    public function messages(): array
    {
        return ['nama.required' => 'Tulis nama Anda dulu.'];
    }
}
