<?php

namespace App\Http\Requests\Operator;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Operator\KelasController;
use App\Http\Requests\Isian;
use App\Models\TahunAjaran;
use Illuminate\Validation\Rule;

// Tambah dan ubah kelas dari layar Siswa. Wali kelas dipilih lagi dari layar
// sejak 28 Oktober 2026, karena rapor wali kelas membacanya.
class KelasRequest extends Isian
{
    public TahunAjaran $tahun;

    public function authorize(): bool
    {
        if ($kelas = $this->route('kelas')) {
            Controller::pastikanMilikSekolah($this, $kelas);
        }

        $this->tahun = KelasController::tahunAktif($this);

        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => [
                'required', 'string', 'max:50',
                Rule::unique('kelas')->where('tahun_ajaran_id', $this->tahun->id)->ignore($this->route('kelas')),
            ],
            'tingkat' => ['required', 'integer', 'between:7,13'],
            'jurusan' => ['nullable', 'string', 'max:50'],
            'wali_kelas_id' => self::aturanWali($this->user()->sekolah_id),
        ];
    }

    public function messages(): array
    {
        return [
            'nama.unique' => 'Kelas dengan nama itu sudah ada di tahun ajaran ini.',
            'nama.required' => 'Tulis nama kelasnya, contohnya XII DKV 1.',
            'tingkat.required' => 'Pilih tingkatnya.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama kelas',
            'tingkat' => 'tingkat',
            'jurusan' => 'jurusan',
            'wali_kelas_id' => 'wali kelas',
        ];
    }

    // Hanya guru aktif sekolah ini. Dipakai formulir kelas dan tabel wali kelas.
    public static function aturanWali(int $sekolahId): array
    {
        return [
            'nullable', 'integer',
            Rule::exists('pengguna', 'id')
                ->where('sekolah_id', $sekolahId)
                ->where('peran', Peran::Guru->value)
                ->where('aktif', true),
        ];
    }
}
