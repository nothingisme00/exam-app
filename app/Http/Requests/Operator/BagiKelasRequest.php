<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\SesiUjianController;
use App\Http\Requests\Isian;
use Illuminate\Validation\Rule;

// Bagi kelas di rinci jadwal, untuk kelas yang sudah terlanjur dijadwalkan di
// satu ruang. Keputusan pemilik produk 1 Desember 2026.
class BagiKelasRequest extends Isian
{
    public function authorize(): bool
    {
        $sesi = $this->route('sesi');

        SesiUjianController::pastikanBoleh($this, $sesi);

        $this->hentikan($sesi->status === 'terjadwal' ? null
            : back()->with('pesan', 'Jadwal ini sudah dibuka, jadi kelasnya tidak bisa dibagi dari sini.'));

        return true;
    }

    public function rules(): array
    {
        return [
            'kelas_id' => [
                'required',
                Rule::exists('kelas', 'id')
                    ->where('sekolah_id', $this->user()->sekolah_id)
                    ->where('tahun_ajaran_id', $this->route('sesi')->tahun_ajaran_id),
            ],
            'batas' => ['required', 'integer', 'min:1'],
            'tujuan' => ['required', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'kelas_id.required' => 'Pilih dulu kelasnya.',
            'batas.required' => 'Tulis absen terakhir yang tetap di ruang ini.',
            'tujuan.required' => 'Tulis nama ruang tujuannya.',
        ];
    }

    public function attributes(): array
    {
        return ['kelas_id' => 'kelas', 'batas' => 'absen', 'tujuan' => 'ruang tujuan'];
    }
}
