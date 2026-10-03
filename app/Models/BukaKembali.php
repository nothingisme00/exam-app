<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BukaKembali extends Model
{
    protected $table = 'buka_kembali';

    const UPDATED_AT = null;

    protected $fillable = [
        'peserta_id', 'oleh_id', 'alasan', 'catatan', 'tambahan_menit',
        'jawaban_beku', 'waktu_selesai_lama',
    ];

    protected function casts(): array
    {
        return [
            'tambahan_menit' => 'integer',
            'jawaban_beku' => 'array',
            'waktu_selesai_lama' => 'datetime',
        ];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(PesertaUjian::class, 'peserta_id');
    }

    public function oleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'oleh_id');
    }
}
