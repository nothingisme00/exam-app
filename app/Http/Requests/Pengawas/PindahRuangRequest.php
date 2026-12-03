<?php

namespace App\Http\Requests\Pengawas;

use App\Http\Requests\Isian;
use App\Support\WewenangPengawas;

// Pindah ruang siswa yang sedang mengerjakan, operator sekolah itu saja.
// Wewenang atas ruang asal diperiksa sebelum isian supaya siswa sekolah lain
// selalu 403. Ruang tujuan diperiksa controller.
class PindahRuangRequest extends Isian
{
    public function authorize(): bool
    {
        abort_unless(WewenangPengawas::bolehBukaLagi($this->user(), $this->route('peserta')->sesi), 403);

        return true;
    }

    public function rules(): array
    {
        return [
            'sesi_id' => ['required', 'integer'],
        ];
    }
}
