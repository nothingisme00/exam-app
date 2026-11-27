<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Satu kolom nilai harian di buku nilai, misalnya Harian 1 atau Tugas 1.
// Kolom yang punya paket_id dibuat sendiri dari ulangan harian, lihat
// NilaiRapor::siapkanKolomUlangan.
#[Table('kolom_nilai')]
#[Fillable(['buku_nilai_id', 'nama', 'urutan'])]
class KolomNilai extends Model
{
    protected function casts(): array
    {
        return ['paket_id' => 'integer'];
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(BukuNilai::class, 'buku_nilai_id');
    }
}
