<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Isian;
use App\Support\SasaranMapel;
use Illuminate\Validation\Rule;

class MapelRequest extends Isian
{
    public function authorize(): bool
    {
        if ($mapel = $this->route('mapel')) {
            Controller::pastikanMilikSekolah($this, $mapel);
        }

        return true;
    }

    public function rules(): array
    {
        $sekolahId = $this->user()->sekolah_id;

        return [
            'kode' => [
                'required', 'string', 'max:20',
                Rule::unique('mapel')->where('sekolah_id', $sekolahId)->ignore($this->route('mapel')),
            ],
            'nama' => ['required', 'string', 'max:100'],
            // Keduanya kosong berarti mapel umum. Paling banyak satu sasaran.
            'jurusan' => ['nullable', 'string', Rule::in(SasaranMapel::jurusanSekolah($sekolahId)->all())],
            'agama' => ['nullable', 'string', Rule::in(SasaranMapel::AGAMA), 'prohibits:jurusan'],
            ...JenjangMapelRequest::aturan(),
        ];
    }

    public function messages(): array
    {
        return [
            'kode.unique' => 'Kode itu sudah dipakai mata pelajaran lain. Pakai kode yang berbeda.',
            'kode.required' => 'Tulis kode singkatnya, contohnya MTK.',
            'nama.required' => 'Tulis nama mata pelajarannya.',
            'jurusan.in' => 'Pilih jurusan dari daftar.',
            'agama.in' => 'Pilih agama dari daftar.',
            'agama.prohibits' => 'Pilih jurusan atau agama, salah satu saja.',
            ...JenjangMapelRequest::PESAN,
        ];
    }

    public function attributes(): array
    {
        return ['kode' => 'kode', 'nama' => 'nama mata pelajaran'];
    }
}
