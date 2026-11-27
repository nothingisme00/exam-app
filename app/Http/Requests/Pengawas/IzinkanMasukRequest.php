<?php

namespace App\Http\Requests\Pengawas;

use App\Http\Requests\Isian;
use App\Support\WewenangPengawas;

// Izinkan masuk ulang, Tandai hadir, Izinkan lanjut, dan Izinkan dari rumah
// lewat satu alamat API. Wewenang diperiksa sebelum isian.
class IzinkanMasukRequest extends Isian
{
    public function authorize(): bool
    {
        abort_unless(WewenangPengawas::bolehMemantau($this->user(), $this->route('peserta')->sesi), 403);

        return true;
    }

    public function rules(): array
    {
        return [
            'sampai_jam_sesi' => ['sometimes', 'boolean'],
            'dari_rumah' => ['sometimes', 'boolean'],
        ];
    }
}
