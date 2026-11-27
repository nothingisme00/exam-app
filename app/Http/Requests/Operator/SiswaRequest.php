<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\SiswaController;
use App\Http\Requests\Isian;
use App\Support\SasaranMapel;
use Illuminate\Validation\Rule;

// Tambah dan ubah satu siswa. Kelasnya diperiksa milik sekolah ini oleh
// controller, sesudah isiannya lolos.
class SiswaRequest extends Isian
{
    public function authorize(): bool
    {
        if ($siswa = $this->route('siswa')) {
            SiswaController::pastikanSiswa($this, $siswa);
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'nomor_induk' => [
                'required', 'string', 'max:50',
                Rule::unique('pengguna', 'nomor_induk')
                    ->where('sekolah_id', $this->user()->sekolah_id)
                    ->ignore($this->route('siswa')),
            ],
            'kelas_id' => ['required', 'integer'],
            'nomor_absen' => ['nullable', 'integer', 'between:1,99'],
            // Jurusan bebas ditulis, karena jurusan baru lahir dari siswanya.
            // Kosong berarti ikut jurusan kelas.
            'jurusan' => ['nullable', 'string', 'max:50'],
            'agama' => ['nullable', 'string', Rule::in(SasaranMapel::AGAMA)],
        ];
    }

    public function messages(): array
    {
        return [
            'nomor_induk.unique' => 'NISN itu sudah terpakai. Periksa lagi, mungkin siswanya sudah pernah dimasukkan.',
            'nomor_induk.required' => 'Tulis NISN siswa.',
            'nama.required' => 'Tulis nama lengkap siswa.',
            'kelas_id.required' => 'Pilih kelasnya.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama',
            'nomor_induk' => 'NISN',
            'kelas_id' => 'kelas',
            'nomor_absen' => 'nomor absen',
        ];
    }
}
