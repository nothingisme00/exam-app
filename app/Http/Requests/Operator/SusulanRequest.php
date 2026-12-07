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
// yang diisi operator (7 Desember 2026), keputusan pemilik produk. Operator
// boleh memecahnya jadi satu ruang per jenjang, jadi kirimannya daftar ruang
// dengan jam yang sama. Urutan ujian di tiap ruang adalah urutan pengerjaan
// tiap siswa. paket_id tanpa distinct, karena aturan itu di wildcard
// bersarang membandingkan semua ruang. Nama ruang kembar, siswa di dua ruang,
// jam selesai yang terlalu cepat, ruang bentrok, dan siswa yang sudah ikut
// diperiksa controller.
class SusulanRequest extends Isian
{
    public const RUANG_PALING_BANYAK = 10;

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
            'jadwal_mulai' => ['required', 'date'],
            'jadwal_selesai' => ['required', 'date', 'after:jadwal_mulai'],
            'ruang' => ['required', 'array', 'min:1', 'max:'.self::RUANG_PALING_BANYAK],
            'ruang.*.ruangan' => ['required', 'string', 'max:50'],
            'ruang.*.ujian' => ['required', 'array', 'min:1', 'max:'.SesiUjianController::JADWAL_PALING_BANYAK],
            'ruang.*.ujian.*.paket_id' => [
                'required',
                Rule::exists('paket_ujian', 'id')
                    ->where('sekolah_id', $sekolahId)
                    ->where('status', 'terkunci')
                    ->whereNot('jenis_ujian', PaketUjian::ULANGAN),
            ],
            'ruang.*.ujian.*.siswa_id' => ['required', 'array', 'min:1'],
            'ruang.*.ujian.*.siswa_id.*' => [
                Rule::exists('pengguna', 'id')->where('sekolah_id', $sekolahId)->where('peran', Peran::Siswa->value),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'jadwal_mulai.required' => 'Isi tanggal dan jam mulainya.',
            'jadwal_selesai.required' => 'Isi jam selesainya.',
            'jadwal_selesai.after' => 'Jam selesai harus sesudah jam mulai.',
            'ruang.required' => 'Pilih dulu siswanya.',
            'ruang.*.ruangan.required' => 'Tulis nama ruangannya.',
            'ruang.*.ujian.required' => 'Pilih dulu siswanya.',
            'ruang.*.ujian.*.paket_id.exists' => 'Paket itu belum dikunci panitia, jadi belum bisa dipakai.',
            'ruang.*.ujian.*.siswa_id.required' => 'Ada ujian yang belum dicentang siswanya.',
        ];
    }

    public function attributes(): array
    {
        return [
            'jadwal_mulai' => 'jadwal mulai',
            'jadwal_selesai' => 'jadwal selesai',
            'ruang.*.ruangan' => 'ruangan',
            'ruang.*.ujian.*.paket_id' => 'paket ujian',
            'ruang.*.ujian.*.siswa_id' => 'siswa',
        ];
    }
}
