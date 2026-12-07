<?php

namespace App\Http\Requests\Operator;

use App\Enums\Peran;
use App\Http\Controllers\Operator\SesiUjianController;
use App\Http\Requests\Isian;
use App\Models\PaketUjian;
use App\Models\TahunAjaran;
use Illuminate\Validation\Rule;

// Jadwal susulan: satu ruang dan satu token, berisi satu atau beberapa ujian
// lintas jenjang dan mapel (6 Desember 2026). Siswa yang bolong beberapa
// ujian mengerjakannya satu per satu di jadwal yang sama, sampai jam selesai
// yang diisi operator (7 Desember 2026), keputusan pemilik produk. Urutan
// ujian di kiriman adalah urutan pengerjaan tiap siswa. Jam selesai yang
// terlalu cepat, ruang bentrok, dan siswa yang sudah ikut diperiksa
// controller.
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
            'jadwal_mulai' => ['required', 'date'],
            'jadwal_selesai' => ['required', 'date', 'after:jadwal_mulai'],
            'ujian' => ['required', 'array', 'min:1', 'max:'.SesiUjianController::JADWAL_PALING_BANYAK],
            'ujian.*.paket_id' => [
                'required',
                'distinct',
                Rule::exists('paket_ujian', 'id')
                    ->where('sekolah_id', $sekolahId)
                    ->where('status', 'terkunci')
                    ->whereNot('jenis_ujian', PaketUjian::ULANGAN),
            ],
            'ujian.*.siswa_id' => ['required', 'array', 'min:1'],
            'ujian.*.siswa_id.*' => [
                Rule::exists('pengguna', 'id')->where('sekolah_id', $sekolahId)->where('peran', Peran::Siswa->value),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'ruangan.required' => 'Tulis nama ruangannya.',
            'jadwal_mulai.required' => 'Isi tanggal dan jam mulainya.',
            'jadwal_selesai.required' => 'Isi jam selesainya.',
            'jadwal_selesai.after' => 'Jam selesai harus sesudah jam mulai.',
            'ujian.required' => 'Pilih dulu siswanya.',
            'ujian.*.paket_id.exists' => 'Paket itu belum dikunci panitia, jadi belum bisa dipakai.',
            'ujian.*.paket_id.distinct' => 'Ujian yang sama terpilih dua kali.',
            'ujian.*.siswa_id.required' => 'Ada ujian yang belum dicentang siswanya.',
        ];
    }

    public function attributes(): array
    {
        return [
            'jadwal_mulai' => 'jadwal mulai',
            'jadwal_selesai' => 'jadwal selesai',
            'ujian.*.paket_id' => 'paket ujian',
            'ujian.*.siswa_id' => 'siswa',
        ];
    }
}
