<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

// Larik PostgreSQL tidak dikenali Eloquent secara bawaan. PDO mengembalikannya
// sebagai teks '{20110,20113}', jadi perlu diterjemahkan dua arah.
class BigintArray implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return null;
        }

        $isi = trim((string) $value, '{}');

        return $isi === '' ? [] : array_map('intval', explode(',', $isi));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return '{'.implode(',', array_map('intval', (array) $value)).'}';
    }
}
