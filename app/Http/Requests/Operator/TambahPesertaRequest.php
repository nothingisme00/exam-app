<?php

namespace App\Http\Requests\Operator;

use App\Enums\Peran;
use App\Http\Controllers\Operator\SesiUjianController;
use App\Http\Requests\Isian;
use App\Models\PaketUjian;
use Illuminate\Validation\Rule;

// Penempatan massal di rinci jadwal. Satu ruang boleh berisi beberapa
// kelompok dengan paket berbeda beda.
class TambahPesertaRequest extends Isian
{
    public function authorize(): bool
    {
        SesiUjianController::pastikanBoleh($this, $this->route('sesi'));

        return true;
    }

    public function rules(): array
    {
        $sekolahId = $this->user()->sekolah_id;

        return [
            'paket_id' => [
                'required',
                Rule::exists('paket_ujian', 'id')
                    ->where('sekolah_id', $sekolahId)
                    ->where('status', 'terkunci')
                    ->whereNot('jenis_ujian', PaketUjian::ULANGAN),
            ],
            'siswa_id' => ['required', 'array', 'min:1'],
            'siswa_id.*' => [
                Rule::exists('pengguna', 'id')->where('sekolah_id', $sekolahId)->where('peran', Peran::Siswa->value),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'paket_id.required' => 'Pilih dulu paket ujiannya.',
            'paket_id.exists' => 'Paket itu belum dikunci panitia, jadi belum bisa dipakai.',
            'siswa_id.required' => 'Centang dulu siswa yang mau ditempatkan.',
        ];
    }

    public function attributes(): array
    {
        return ['paket_id' => 'paket ujian', 'siswa_id' => 'siswa'];
    }
}
