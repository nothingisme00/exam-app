<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogAudit extends Model
{
    protected $table = 'log_audit';

    const UPDATED_AT = null;

    protected $fillable = [
        'sekolah_id', 'aktor_id', 'aksi', 'obyek_tipe', 'obyek_id', 'rincian', 'ip',
    ];

    protected function casts(): array
    {
        return ['rincian' => 'array'];
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function aktor(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'aktor_id');
    }
}
