<?php

namespace App\Http\Requests\Operator;

use App\Enums\Peran;
use App\Http\Controllers\Operator\SesiUjianController;
use App\Http\Requests\Isian;
use App\Models\PaketUjian;
use App\Models\TahunAjaran;
use Illuminate\Validation\Rule;

// Jadwal susulan: satu ruang berisi satu atau beberapa ujian lintas jenjang
// dan mapel (6 Desember 2026), dalam satu atau beberapa giliran berurutan
// untuk siswa yang bolong beberapa ujian (7 Desember 2026), keputusan pemilik
// produk. Siswa ganda, giliran bertumpuk, ruang bentrok, dan siswa yang sudah
// ikut diperiksa controller. paket_id sengaja tanpa distinct, karena satu
// ujian boleh muncul di dua giliran untuk siswa yang berbeda.
class SusulanRequest extends Isian
{
    public TahunAjaran $tahun;

    public function authorize(): bool
    {
        $this->tahun = SesiUjianController::tahunAktif($this);

        return true;
    }

    public function rules(): array
    {
        $sekolahId = $this->user()->sekolah_id;

        return [
            'ruangan' => ['required', 'string', 'max:50'],
            'giliran' => ['required', 'array', 'min:1', 'max:'.SesiUjianController::SUSULAN_PALING_BANYAK],
            'giliran.*.jadwal_mulai' => ['required', 'date'],
            'giliran.*.ujian' => ['required', 'array', 'min:1', 'max:'.SesiUjianController::SUSULAN_PALING_BANYAK],
            'giliran.*.ujian.*.paket_id' => [
                'required',
                Rule::exists('paket_ujian', 'id')
                    ->where('sekolah_id', $sekolahId)
                    ->where('status', 'terkunci')
                    ->whereNot('jenis_ujian', PaketUjian::ULANGAN),
            ],
            'giliran.*.ujian.*.siswa_id' => ['required', 'array', 'min:1'],
            'giliran.*.ujian.*.siswa_id.*' => [
                Rule::exists('pengguna', 'id')->where('sekolah_id', $sekolahId)->where('peran', Peran::Siswa->value),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'ruangan.required' => 'Tulis nama ruangannya.',
            'giliran.required' => 'Pilih dulu ujiannya.',
            'giliran.*.jadwal_mulai.required' => 'Isi tanggal dan jam mulainya.',
            'giliran.*.ujian.required' => 'Pilih dulu ujiannya.',
            'giliran.*.ujian.*.paket_id.exists' => 'Paket itu belum dikunci panitia, jadi belum bisa dipakai.',
            'giliran.*.ujian.*.siswa_id.required' => 'Ada ujian yang belum dicentang siswanya.',
        ];
    }

    public function attributes(): array
    {
        return [
            'giliran.*.jadwal_mulai' => 'jadwal mulai',
            'giliran.*.ujian.*.paket_id' => 'paket ujian',
            'giliran.*.ujian.*.siswa_id' => 'siswa',
        ];
    }
}
