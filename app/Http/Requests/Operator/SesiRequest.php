<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\SesiUjianController;
use App\Http\Requests\Isian;
use App\Models\TahunAjaran;

// Jadwal susulan dan formulir jadwal di rinci jadwal. Ruang yang bentrok
// diperiksa controller sesudah isiannya lolos, karena butuh jam yang sudah
// terbaca.
class SesiRequest extends Isian
{
    public TahunAjaran $tahun;

    public function authorize(): bool
    {
        $sesi = $this->route('sesi');

        if ($sesi === null) {
            $this->tahun = SesiUjianController::tahunAktif($this);

            return true;
        }

        SesiUjianController::pastikanBoleh($this, $sesi);

        if ($alasan = SesiUjianController::alasanJadwalTerkunci($sesi)) {
            $this->hentikan(back()->with('pesan', $alasan));
        }

        $this->tahun = $sesi->tahunAjaran;

        return true;
    }

    public function rules(): array
    {
        return [
            'ruangan' => ['required', 'string', 'max:50'],
            'jadwal_mulai' => ['required', 'date'],
            'jadwal_selesai' => ['required', 'date', 'after:jadwal_mulai'],
        ];
    }

    public function messages(): array
    {
        return [
            'ruangan.required' => 'Tulis nama ruangannya.',
            'jadwal_selesai.after' => 'Jam selesai harus lebih lambat daripada jam mulai.',
        ];
    }

    public function attributes(): array
    {
        return [
            'ruangan' => 'ruangan',
            'jadwal_mulai' => 'jadwal mulai',
            'jadwal_selesai' => 'jadwal selesai',
        ];
    }
}
