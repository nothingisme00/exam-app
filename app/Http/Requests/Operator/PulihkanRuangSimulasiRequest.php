<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\SimulasiController;
use App\Http\Requests\Isian;

// Pulihkan ruang di tab Gladi. Ruang latihan milik sekolah latihan, bukan
// sekolah operator asli, jadi WewenangPengawas menolaknya. Yang dijaga di sini:
// ruangnya wajib ruang simulasi sekolah operator itu sendiri.
class PulihkanRuangSimulasiRequest extends Isian
{
    public function authorize(): bool
    {
        $latihan = SimulasiController::latihan($this);

        abort_unless($this->route('sesi')->tahunAjaran->sekolah_id === $latihan->id, 404);

        return true;
    }

    public function rules(): array
    {
        return [
            'kosongkan_pengawas' => ['sometimes', 'boolean'],
        ];
    }
}
