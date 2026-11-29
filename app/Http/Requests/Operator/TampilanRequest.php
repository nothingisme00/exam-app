<?php

namespace App\Http\Requests\Operator;

use App\Http\Requests\Isian;
use App\Support\TampilanSekolah;
use Illuminate\Validation\Rule;

class TampilanRequest extends Isian
{
    // Aturan 6: kata gagal dan error tidak boleh muncul di layar siswa. Satu
    // siswa yang membacanya membuat satu ruangan ikut panik, siapapun yang
    // menulisnya. Kegagalan dan digagalkan ikut tertolak dengan sengaja.
    private const TANPA_KATA_PANIK = 'not_regex:/gagal|error/i';

    public function rules(): array
    {
        return [
            'warna' => ['required', Rule::in(array_keys(TampilanSekolah::WARNA))],
            'nama_aplikasi' => ['nullable', 'string', 'max:40'],
            'sebutan_uts' => ['nullable', 'string', 'max:30'],
            'sebutan_uas' => ['nullable', 'string', 'max:30'],
            'nama_lengkap_uts' => ['nullable', 'string', 'max:40'],
            'nama_lengkap_uas' => ['nullable', 'string', 'max:40'],
            'sebutan_nomor_kepala' => ['nullable', Rule::in(TampilanSekolah::SEBUTAN_NOMOR_KEPALA)],
            'pesan_masuk' => ['nullable', 'string', 'max:300', self::TANPA_KATA_PANIK],
            'tata_tertib' => ['nullable', 'string', 'max:400', self::TANPA_KATA_PANIK],
            'pesan_selesai' => ['nullable', 'string', 'max:300', self::TANPA_KATA_PANIK],
            'pesan_guru' => ['nullable', 'string', 'max:500'],
            'kepala_sekolah' => ['nullable', 'string', 'max:150'],
            'nip_kepala_sekolah' => ['nullable', 'string', 'max:30'],
            'kota' => ['nullable', 'string', 'max:50'],
            'alamat' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['not_regex' => 'Ganti kata gagal atau error. Kata itu membuat siswa panik saat ujian.'];
    }
}
