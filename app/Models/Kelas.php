<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = [
        'sekolah_id', 'tahun_ajaran_id', 'nama', 'tingkat', 'jurusan', 'wali_kelas_id',
    ];

    protected function casts(): array
    {
        return ['tingkat' => 'integer'];
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'wali_kelas_id');
    }

    public function bukuNilai(): HasMany
    {
        return $this->hasMany(BukuNilai::class);
    }

    public function siswa(): BelongsToMany
    {
        return $this->belongsToMany(Pengguna::class, 'anggota_kelas', 'kelas_id', 'siswa_id')
            ->withPivot('nomor_absen');
    }
}
