<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Satu baris satu periode berlangganan. Nama paket dan harganya disalin saat
// dibuat, supaya riwayat lama tetap terbaca meski paketnya nanti dihapus atau
// harganya naik.
#[Table('langganan')]
#[Fillable([
    'sekolah_id', 'paket_id', 'nama_paket', 'mulai', 'sampai', 'harga',
    'dibayar_pada', 'cara_bayar', 'catatan', 'dicatat_oleh', 'referensi_bayar',
])]
class Langganan extends Model
{
    protected function casts(): array
    {
        return [
            'mulai' => 'date',
            'sampai' => 'date',
            'harga' => 'integer',
            'dibayar_pada' => 'date',
        ];
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketLangganan::class, 'paket_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dicatat_oleh');
    }
}
