<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Tabel tersendiri, bukan log_audit. PRD bagian 12 mengunci log_audit pada
// empat kejadian ujian dan tidak boleh bertambah.
class JejakSuperadmin extends Model
{
    protected $table = 'jejak_superadmin';

    public const UPDATED_AT = null;

    protected $fillable = [
        'pengguna_id', 'nama_pelaku', 'aksi', 'sekolah_id', 'nama_sekolah', 'keterangan',
    ];

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }
}
