<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Satu HP pengawas yang minta dikabari saat siswa di satu ruang keluar
// halaman. Lihat App\Support\NotifikasiPengawas.
class LanggananNotifikasi extends Model
{
    protected $table = 'notifikasi_pengawas';

    protected $fillable = ['pengguna_id', 'sesi_id', 'endpoint', 'kunci_p256dh', 'kunci_auth'];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}
