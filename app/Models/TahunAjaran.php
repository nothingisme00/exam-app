<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahunAjaran extends Model
{
    protected $table = 'tahun_ajaran';

    protected $fillable = ['sekolah_id', 'nama', 'semester', 'aktif'];

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    // Satu sekolah hanya boleh punya satu tahun ajaran aktif, dijaga indeks
    // unik parsial di database. Hampir semua layar admin bertumpu pada yang ini.
    public static function aktif(int $sekolahId): ?self
    {
        return self::where('sekolah_id', $sekolahId)->where('aktif', true)->first();
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }

    public function paketUjian(): HasMany
    {
        return $this->hasMany(PaketUjian::class);
    }

    public function sesiUjian(): HasMany
    {
        return $this->hasMany(SesiUjian::class);
    }

    public function periodeSetoran(): HasMany
    {
        return $this->hasMany(PeriodeSetoran::class);
    }
}
