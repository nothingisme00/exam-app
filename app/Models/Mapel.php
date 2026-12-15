<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('mapel')]
// Mapel umum kalau jurusan dan agama sama sama kosong. Paling banyak satu
// yang terisi, dan siswa yang ikut dicocokkan lewat SasaranMapel. tingkat
// berisi jenjang tempat mapel itu diajarkan, kosong berarti semua jenjang.
#[Fillable(['sekolah_id', 'kode', 'nama', 'jurusan', 'agama', 'tingkat'])]
class Mapel extends Model
{
    // Formulir, tombol di daftar, dan impor Excel semuanya dirapikan di sini:
    // angka, urut, tanpa kembar.
    protected function tingkat(): Attribute
    {
        return Attribute::make(
            get: fn (?string $isi) => $isi === null ? null : json_decode($isi, true),
            set: fn (?array $isi) => $isi ? collect($isi)->map(fn ($satu) => (int) $satu)->unique()->sort()->values()->toJson() : null,
        );
    }

    public function diJenjang(int $tingkat): bool
    {
        return $this->tingkat === null || in_array($tingkat, $this->tingkat, true);
    }

    // "Kelas X, XI", null untuk semua jenjang.
    public function sebutJenjang(): ?string
    {
        return $this->tingkat === null ? null
            : 'Kelas '.collect($this->tingkat)->map(fn (int $satu) => substr(PaketUjian::namaTingkat($satu), 6))->implode(', ');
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
