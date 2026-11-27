<?php

namespace App\Http\Requests\Operator;

use App\Http\Requests\Isian;
use App\Support\PembayaranGateway;
use Illuminate\Validation\Rule;

class BayarLanggananRequest extends Isian
{
    // Sekolah latihan tidak pernah ditagih. Operator latihan bisa membuka
    // Pengaturan, dan tagihan untuk sekolah tiruan akan sampai ke Tripay.
    public function authorize(): bool
    {
        abort_if($this->user()->sekolah->latihan_untuk_id !== null, 404);

        return true;
    }

    public function rules(): array
    {
        return [
            'metode' => ['required', Rule::in(array_keys(PembayaranGateway::METODE))],
            'surel' => ['required', 'email', 'max:150'],
        ];
    }

    public function attributes(): array
    {
        return ['metode' => 'cara bayar', 'surel' => 'surel'];
    }
}
