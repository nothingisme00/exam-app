<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Satu mapel di satu kelas pada satu semester, dipegang satu guru (PRD 7.11).
// nilai_harian, nilai_buku, dan nilai_rapor berkunci gabungan, jadi ditulis
// lewat query biasa di App\Support\NilaiRapor, bukan model.
#[Table('buku_nilai')]
#[Fillable([
    'sekolah_id', 'kelas_id', 'mapel_id', 'guru_id',
    'bobot_harian', 'bobot_uts', 'bobot_uas', 'batas_atas', 'batas_bawah',
    'kalimat_atas', 'kalimat_tengah', 'kalimat_bawah',
    'dikirim_tengah_pada', 'dikirim_akhir_pada',
])]
class BukuNilai extends Model
{
    // Sama dengan DEFAULT di skema. Model yang baru dibuat tidak membaca ulang
    // nilai bawaan database, jadi tanpa ini bobotnya kosong sampai dimuat lagi
    // dan NilaiRapor menghitung nilai akhir kosong.
    protected $attributes = [
        'bobot_harian' => 40,
        'bobot_uts' => 30,
        'bobot_uas' => 30,
        'batas_atas' => 85,
        'batas_bawah' => 70,
    ];

    protected function casts(): array
    {
        return [
            'bobot_harian' => 'integer',
            'bobot_uts' => 'integer',
            'bobot_uas' => 'integer',
            'batas_atas' => 'integer',
            'batas_bawah' => 'integer',
            'dikirim_tengah_pada' => 'datetime',
            'dikirim_akhir_pada' => 'datetime',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'guru_id');
    }

    public function kolom(): HasMany
    {
        return $this->hasMany(KolomNilai::class)->orderBy('urutan')->orderBy('id');
    }

    public function terkunci(): bool
    {
        return $this->dikirim_akhir_pada !== null;
    }

    public function dikirimPada(string $jenis): ?CarbonInterface
    {
        return $jenis === 'tengah' ? $this->dikirim_tengah_pada : $this->dikirim_akhir_pada;
    }
}
