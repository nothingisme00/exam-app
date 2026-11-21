<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mapel extends Model
{
    protected $table = 'mapel';

    // Mapel umum kalau jurusan dan agama sama sama kosong. Paling banyak satu
    // yang terisi, dan siswa yang ikut dicocokkan lewat SasaranMapel.
    protected $fillable = ['sekolah_id', 'kode', 'nama', 'jurusan', 'agama'];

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
