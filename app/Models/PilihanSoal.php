<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('pilihan_soal', timestamps: false)]
#[Fillable(['soal_id', 'urutan', 'teks', 'gambar', 'benar', 'tetap'])]
class PilihanSoal extends Model
{
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'benar' => 'boolean',
            'tetap' => 'boolean',
        ];
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class);
    }
}
