<?php

namespace App\Http\Requests\Superadmin;

use App\Http\Requests\Isian;

// Perpanjangan yang dicatat tangan superadmin untuk sekolah yang transfer
// biasa. Tanggalnya dihitung PerpanjangLangganan.
class CatatLanggananRequest extends Isian
{
    public function rules(): array
    {
        return [
            'paket_id' => ['nullable', 'integer', 'exists:paket_langganan,id'],
            'nama_paket' => ['nullable', 'string', 'max:60'],
            'lama_bulan' => ['nullable', 'integer', 'min:1', 'max:60'],
            'harga' => ['nullable', 'integer', 'min:0'],
            'dibayar_pada' => ['nullable', 'date'],
            'cara_bayar' => ['nullable', 'string', 'max:40'],
            'catatan' => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'paket_id' => 'paket',
            'lama_bulan' => 'lama berlangganan',
            'dibayar_pada' => 'tanggal pembayaran',
            'cara_bayar' => 'cara pembayaran',
        ];
    }
}
