<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeriodeSetoran extends Model
{
    protected $table = 'periode_setoran';

    protected $fillable = [
        'tahun_ajaran_id', 'jenis_ujian', 'tenggat', 'jumlah_soal_min',
    ];

    protected function casts(): array
    {
        return [
            'tenggat' => 'date',
            'jumlah_soal_min' => 'integer',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }
}
