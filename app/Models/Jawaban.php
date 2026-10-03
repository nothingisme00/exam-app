<?php

namespace App\Models;

use App\Casts\BigintArray;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Jawaban extends Model
{
    protected $table = 'jawaban';

    // Tabel ini hanya punya satu kolom waktu.
    const CREATED_AT = null;

    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'peserta_id', 'soal_id', 'pilihan_ids', 'teks', 'ragu', 'skor', 'versi_lokal',
    ];

    protected function casts(): array
    {
        return [
            'pilihan_ids' => BigintArray::class,
            'ragu' => 'boolean',
            'skor' => 'decimal:2',
            'versi_lokal' => 'integer',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(PesertaUjian::class, 'peserta_id');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class);
    }
}
