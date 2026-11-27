<?php

namespace App\Http\Requests\Superadmin;

use App\Http\Requests\Isian;

// Paket yang dibayar sekolah lewat tombol Bayar operator.
class PaketSekolahRequest extends Isian
{
    public function rules(): array
    {
        return ['paket_id' => ['nullable', 'integer', 'exists:paket_langganan,id']];
    }

    public function attributes(): array
    {
        return ['paket_id' => 'paket'];
    }
}
