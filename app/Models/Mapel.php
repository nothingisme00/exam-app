<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('mapel')]
// Mapel umum kalau jurusan dan agama sama sama kosong. Paling banyak satu
// yang terisi, dan siswa yang ikut dicocokkan lewat SasaranMapel.
#[Fillable(['sekolah_id', 'kode', 'nama', 'jurusan', 'agama'])]
class Mapel extends Model
{
    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class);
    }

    public function paketUjian(): HasMany
    {
        return $this->hasMany(PaketUjian::class);
    }
}
