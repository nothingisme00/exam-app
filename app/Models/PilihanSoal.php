<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PilihanSoal extends Model
{
    protected $table = 'pilihan_soal';

    public $timestamps = false;

    protected $fillable = ['soal_id', 'urutan', 'teks', 'gambar', 'benar', 'tetap'];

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
