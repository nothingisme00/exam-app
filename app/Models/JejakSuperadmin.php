<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Tabel tersendiri, bukan log_audit. PRD bagian 12 mengunci log_audit pada
// empat kejadian ujian dan tidak boleh bertambah.
#[Table('jejak_superadmin')]
#[Fillable([
    'pengguna_id', 'nama_pelaku', 'aksi', 'sekolah_id', 'nama_sekolah', 'keterangan',
])]
class JejakSuperadmin extends Model
{
    public const UPDATED_AT = null;

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }
}
