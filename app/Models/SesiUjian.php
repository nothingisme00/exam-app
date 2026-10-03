<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Satu ruang pada satu waktu, bukan satu kelas.
class SesiUjian extends Model
{
    protected $table = 'sesi_ujian';

    protected $fillable = [
        'tahun_ajaran_id', 'nama', 'ruangan', 'pengawas_id', 'jadwal_mulai',
        'jadwal_selesai', 'token', 'token_dibuka_pada', 'status',
    ];

    protected function casts(): array
    {
        return [
            'jadwal_mulai' => 'datetime',
            'jadwal_selesai' => 'datetime',
            'token_dibuka_pada' => 'datetime',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function pengawas(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengawas_id');
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(PesertaUjian::class, 'sesi_id');
    }
}
