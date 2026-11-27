<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Satu HP pengawas yang minta dikabari saat siswa di satu ruang keluar
// halaman. Lihat App\Support\NotifikasiPengawas.
#[Table('notifikasi_pengawas')]
#[Fillable(['pengguna_id', 'sesi_id', 'endpoint', 'kunci_p256dh', 'kunci_auth'])]
class LanggananNotifikasi extends Model
{
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}
