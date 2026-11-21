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
    // tingkat kosong berarti semua jenjang, lihat SetoranSoal::belumAdaPaket.
    protected $fillable = ['sekolah_id', 'kode', 'nama', 'jurusan', 'agama', 'tingkat'];

    protected function casts(): array
    {
        return ['tingkat' => 'array'];
    }

    public function diujikanDi(int $tingkat): bool
    {
        return $this->tingkat === null || in_array($tingkat, $this->tingkat, true);
    }

    // "Kelas X, XI", untuk daftar mapel dan layar impor.
    public static function tulisTingkat(?array $tingkat): ?string
    {
        if (! $tingkat) {
            return null;
        }

        return 'Kelas '.implode(', ', array_map(fn (int $satu) => substr(PaketUjian::namaTingkat($satu), 6), $tingkat));
    }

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
