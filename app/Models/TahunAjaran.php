<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('tahun_ajaran')]
#[Fillable(['sekolah_id', 'nama', 'semester', 'aktif', 'tanggal_rapor_tengah', 'tanggal_rapor_akhir'])]
class TahunAjaran extends Model
{
    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'aktif' => 'boolean',
            'tanggal_rapor_tengah' => 'date',
            'tanggal_rapor_akhir' => 'date',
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
}
