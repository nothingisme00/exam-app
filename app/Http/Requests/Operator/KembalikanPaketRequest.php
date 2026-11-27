<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\PaketUjianController;
use App\Http\Requests\Isian;

// Dikembalikan ke guru untuk diperbaiki. Paket yang sudah dipakai peserta
// tidak boleh kembali dibuka, berapapun alasannya.
class KembalikanPaketRequest extends Isian
{
    public function authorize(): bool
    {
        $paket = $this->route('paket');

        PaketUjianController::pastikanBoleh($this, $paket);

        if (! in_array($paket->status, ['diajukan', 'terkunci'], true)) {
            $this->hentikan(back()->with('pesan', 'Paket ini memang masih bisa diubah gurunya.'));
        }

        if ($paket->peserta()->exists()) {
            $this->hentikan(back()->with('pesan', 'Paket ini sudah dipakai peserta ujian, jadi tidak bisa dibuka lagi.'));
        }

        return true;
    }

    public function rules(): array
    {
        return ['catatan_panitia' => ['nullable', 'string', 'max:2000']];
    }

    public function attributes(): array
    {
        return ['catatan_panitia' => 'catatan'];
    }
}
