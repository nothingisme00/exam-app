<?php

namespace App\Http\Requests\Pengawas;

use App\Http\Requests\Isian;
use App\Support\WewenangPengawas;

// Tombol Pulihkan ruang, operator sekolah itu saja, sama dengan Buka lagi.
class PulihkanRuangRequest extends Isian
{
    public function authorize(): bool
    {
        abort_unless(WewenangPengawas::bolehBukaLagi($this->user(), $this->route('sesi')), 403);

        return true;
    }

    public function rules(): array
    {
        return [
            'kosongkan_pengawas' => ['sometimes', 'boolean'],
        ];
    }
}
