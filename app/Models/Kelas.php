<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Table('kelas')]
#[Fillable([
    'sekolah_id', 'tahun_ajaran_id', 'nama', 'tingkat', 'jurusan', 'wali_kelas_id',
])]
class Kelas extends Model
{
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

    public function siswa(): BelongsToMany
    {
        return $this->belongsToMany(Pengguna::class, 'anggota_kelas', 'kelas_id', 'siswa_id')
            ->withPivot('nomor_absen');
    }
}
