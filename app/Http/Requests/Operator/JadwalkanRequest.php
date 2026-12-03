<?php

namespace App\Http\Requests\Operator;

use App\Enums\Peran;
use App\Http\Controllers\Operator\SesiUjianController;
use App\Http\Requests\Isian;
use App\Models\PaketUjian;
use App\Models\TahunAjaran;
use Illuminate\Validation\Rule;

// Jadwalkan ujian: satu paket terkunci, lalu satu butir per ruang pada satu
// jam. Siswa ganda, ruang bentrok, dan jam bertumpuk diperiksa controller
// sesudah isiannya lolos.
class JadwalkanRequest extends Isian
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
            'paket_id' => [
                'required',
                Rule::exists('paket_ujian', 'id')
                    ->where('sekolah_id', $sekolahId)
                    ->where('status', 'terkunci')
                    ->whereNot('jenis_ujian', PaketUjian::ULANGAN),
            ],
            // Satu butir satu ruang pada satu jam. Tiap kelas punya ruangnya
            // sendiri sejak 21 November 2026, dan siswanya boleh dibagi ke
            // beberapa sesi sejak 16 November 2026, keduanya keputusan
            // pemilik produk.
            'sesi' => ['required', 'array', 'min:1', 'max:'.SesiUjianController::JADWAL_PALING_BANYAK],
            'sesi.*.ruangan' => ['required', 'string', 'max:50'],
            'sesi.*.jadwal_mulai' => ['required', 'date'],
            'sesi.*.siswa_id' => ['required', 'array', 'min:1'],
            'sesi.*.siswa_id.*' => [
                Rule::exists('pengguna', 'id')->where('sekolah_id', $sekolahId)->where('peran', Peran::Siswa->value),
            ],
            // Dari formulir susulan, yang kembali ke halamannya sendiri.
            'susulan' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'paket_id.required' => 'Pilih dulu paket ujiannya.',
            'paket_id.exists' => 'Paket itu belum dikunci panitia, jadi belum bisa dipakai.',
            'sesi.*.ruangan.required' => 'Tulis nama ruangannya.',
            'sesi.*.jadwal_mulai.required' => 'Isi tanggal dan jam mulainya.',
            'sesi.*.siswa_id.required' => 'Belum ada siswa di sesi ini.',
        ];
    }

    public function attributes(): array
    {
        return [
            'paket_id' => 'paket ujian',
            'sesi.*.ruangan' => 'ruangan',
            'sesi.*.jadwal_mulai' => 'jadwal mulai',
            'sesi.*.siswa_id' => 'siswa',
        ];
    }
}
