<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Isian;
use Illuminate\Validation\Rule;

class TahunAjaranRequest extends Isian
{
    public function authorize(): bool
    {
        if ($tahun = $this->route('tahunAjaran')) {
            Controller::pastikanMilikSekolah($this, $tahun);
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => [
                'required', 'string', 'max:20',
                Rule::unique('tahun_ajaran')
                    ->where('sekolah_id', $this->user()->sekolah_id)
                    ->where('semester', $this->input('semester'))
                    ->ignore($this->route('tahunAjaran')),
            ],
            'semester' => ['required', 'integer', Rule::in([1, 2])],
            // Tanggal di tanda tangan rapor wali kelas, PRD bagian 7.11.
            'tanggal_rapor_tengah' => ['nullable', 'date'],
            'tanggal_rapor_akhir' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.unique' => 'Tahun ajaran dengan semester itu sudah ada.',
            'nama.required' => 'Tulis tahun ajarannya, contohnya 2026/2027.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'tahun ajaran',
            'semester' => 'semester',
            'tanggal_rapor_tengah' => 'tanggal rapor tengah semester',
            'tanggal_rapor_akhir' => 'tanggal rapor akhir semester',
        ];
    }
}
