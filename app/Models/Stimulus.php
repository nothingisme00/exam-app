<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Teks induk soal cerita. Beberapa soal dalam satu paket memakai teks yang
// sama, dan soal soal itu selalu dikerjakan berurutan.
#[Table('stimulus')]
#[Fillable(['paket_id', 'teks', 'gambar'])]
class Stimulus extends Model
{
    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketUjian::class, 'paket_id');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class);
    }
}
