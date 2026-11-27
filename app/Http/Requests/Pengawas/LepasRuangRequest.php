<?php

namespace App\Http\Requests\Pengawas;

use App\Http\Controllers\Pengawas\JagaController;
use App\Http\Requests\Isian;
use App\Models\Pengguna;
use App\Support\LinkPengawas;

// Pengawas melepas ruang yang salah dipilih, selama ruangnya belum dibuka.
class LepasRuangRequest extends Isian
{
    public string $alamat;

    public Pengguna $saya;

    public function authorize(): bool
    {
        $kunci = $this->route('kunci');
        $this->alamat = LinkPengawas::bersama($kunci);
        $sekolah = JagaController::sekolah($kunci);
        $saya = $sekolah === null ? null : JagaController::akunPerangkat($this, $sekolah);

        if ($saya === null) {
            $this->hentikan(redirect($this->alamat));
        }

        $this->saya = $saya;

        return true;
    }

    public function rules(): array
    {
        return ['sesi_id' => ['required', 'integer']];
    }
}
