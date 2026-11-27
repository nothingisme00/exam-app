<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\SimulasiController;
use App\Http\Requests\Isian;
use App\Models\Sekolah;

// Siswa disalin dari kelas asli yang dicentang operator, keputusan pemilik
// produk 22 November 2026. Kelasnya diperiksa controller, karena hanya kelas
// sekolah ini di tahun ajaran aktif yang terbaca.
class BuatSimulasiRequest extends Isian
{
    public Sekolah $induk;

    public function authorize(): bool
    {
        $this->induk = SimulasiController::induk($this);

        if ($this->induk->latihan()->exists()) {
            $this->hentikan(back()->with('pesan', 'Simulasi sudah ada. Pakai Ulangi ujian untuk memulai lagi.'));
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'kelas_ids' => ['required', 'array'],
            'kelas_ids.*' => ['integer', 'distinct'],
            ...UlangiSimulasiRequest::aturanUjian(),
        ];
    }

    public function messages(): array
    {
        return [...UlangiSimulasiRequest::pesanUjian(), 'kelas_ids.required' => 'Pilih paling sedikit satu kelas.'];
    }
}
