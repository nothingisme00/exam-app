<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Satu pesan operator untuk pengawas satu ruang. Lihat
// App\Http\Controllers\Pengawas\PesanController.
#[Table('pesan_pengawas')]
#[Fillable(['sesi_id', 'pengirim_id', 'kelompok', 'isi', 'dibaca_pada', 'dibaca_oleh_id'])]
class PesanPengawas extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['dibaca_pada' => 'datetime'];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiUjian::class, 'sesi_id');
    }

    public function pembaca(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibaca_oleh_id');
    }
}
