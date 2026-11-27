<?php

namespace App\Http\Requests\Operator;

use App\Enums\Peran;
use App\Http\Requests\Isian;
use App\Models\TahunAjaran;
use Illuminate\Validation\Rule;

// Beberapa siswa pindah kelas sekaligus, keputusan pemilik produk 16 November
// 2026. Kelas tujuannya wajib kelas tahun ajaran aktif.
class PindahKelasRequest extends Isian
{
    public TahunAjaran $tahun;

    public function authorize(): bool
    {
        $tahun = TahunAjaran::aktif($this->user()->sekolah_id);

        abort_if($tahun === null, 409, 'Belum ada tahun ajaran yang dipakai.');

        $this->tahun = $tahun;

        return true;
    }

    public function rules(): array
    {
        return [
            'kelas_id' => ['required', Rule::exists('kelas', 'id')->where('tahun_ajaran_id', $this->tahun->id)],
            'siswa_id' => ['required', 'array', 'min:1', 'max:200'],
            'siswa_id.*' => [
                Rule::exists('pengguna', 'id')
                    ->where('sekolah_id', $this->user()->sekolah_id)
                    ->where('peran', Peran::Siswa->value),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'kelas_id.required' => 'Pilih kelas tujuannya.',
            'kelas_id.exists' => 'Kelas itu bukan kelas tahun ajaran ini.',
            'siswa_id.required' => 'Centang dulu siswa yang mau dipindah.',
        ];
    }

    public function attributes(): array
    {
        return ['kelas_id' => 'kelas', 'siswa_id' => 'siswa', 'siswa_id.*' => 'siswa'];
    }
}
