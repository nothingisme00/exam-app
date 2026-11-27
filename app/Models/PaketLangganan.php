<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Harga dan lama berlangganan ditulis sekali lalu dipakai berulang. Batas
// siswa dan guru kosong berarti tanpa batas.
#[Table('paket_langganan')]
#[Fillable([
    'nama', 'harga', 'lama_bulan', 'batas_siswa', 'batas_guru', 'keterangan', 'aktif',
])]
class PaketLangganan extends Model
{
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'lama_bulan' => 'integer',
            'batas_siswa' => 'integer',
            'batas_guru' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function langganan(): HasMany
    {
        return $this->hasMany(Langganan::class, 'paket_id');
    }

    public function sekolah(): HasMany
    {
        return $this->hasMany(Sekolah::class, 'paket_id');
    }
}
