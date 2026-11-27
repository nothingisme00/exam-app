<?php

namespace App\Http\Requests\Guru;

// Bobot dan rentang kalimat capaian satu buku. Jumlah bobot 100 diperiksa
// controller sesudah isiannya lolos.
class AturBukuRequest extends IsianBukuNilai
{
    public function rules(): array
    {
        return [
            'bobot_harian' => ['required', 'integer', 'between:0,100'],
            'bobot_uts' => ['required', 'integer', 'between:0,100'],
            'bobot_uas' => ['required', 'integer', 'between:0,100'],
            'batas_atas' => ['required', 'integer', 'between:1,100'],
            'batas_bawah' => ['required', 'integer', 'between:0,99', 'lt:batas_atas'],
            'kalimat_atas' => ['nullable', 'string', 'max:500'],
            'kalimat_tengah' => ['nullable', 'string', 'max:500'],
            'kalimat_bawah' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'bobot_harian' => 'bobot harian', 'bobot_uts' => 'bobot UTS', 'bobot_uas' => 'bobot UAS',
            'batas_atas' => 'batas atas', 'batas_bawah' => 'batas bawah',
            'kalimat_atas' => 'kalimat', 'kalimat_tengah' => 'kalimat', 'kalimat_bawah' => 'kalimat',
        ];
    }
}
