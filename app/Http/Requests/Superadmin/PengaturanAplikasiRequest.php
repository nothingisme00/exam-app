<?php

namespace App\Http\Requests\Superadmin;

use App\Http\Requests\Isian;

class PengaturanAplikasiRequest extends Isian
{
    public function rules(): array
    {
        return [
            'nama_aplikasi' => ['required', 'string', 'max:60'],
            'kontak_bantuan' => ['nullable', 'string', 'max:120'],
            'lama_langganan_bawaan_bulan' => ['nullable', 'integer', 'min:1', 'max:60'],
            'ambang_peringatan_hari' => ['nullable', 'integer', 'min:1', 'max:365'],
            'pengumuman' => ['nullable', 'string', 'max:500'],
            'mode_perawatan' => ['nullable', 'boolean'],
            'pesan_perawatan' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_aplikasi' => 'nama aplikasi',
            'kontak_bantuan' => 'kontak bantuan',
            'lama_langganan_bawaan_bulan' => 'lama berlangganan bawaan',
            'ambang_peringatan_hari' => 'ambang peringatan',
            'pesan_perawatan' => 'pesan perawatan',
        ];
    }
}
