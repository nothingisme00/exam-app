<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('log_audit')]
#[Fillable([
    'sekolah_id', 'aktor_id', 'aksi', 'obyek_tipe', 'obyek_id', 'rincian', 'ip',
])]
class LogAudit extends Model
{
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['rincian' => 'array'];
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }
}
