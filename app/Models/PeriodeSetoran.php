<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Ketentuan satu jenis ujian dalam satu tahun ajaran. Tenggat setorannya
// berlaku untuk seluruh guru, dan ketiga angkanya jadi nilai bawaan tiap paket
// yang dibuat guru. Angka yang kosong berarti belum ditetapkan.
class PeriodeSetoran extends Model
{
    protected $table = 'periode_setoran';

    protected $fillable = [
        'tahun_ajaran_id', 'jenis_ujian', 'tenggat',
        'jumlah_soal_ditulis', 'jumlah_soal_dikerjakan', 'durasi_menit',
    ];

    protected function casts(): array
    {
        return [
            'tenggat' => 'date',
            'jumlah_soal_ditulis' => 'integer',
            'jumlah_soal_dikerjakan' => 'integer',
            'durasi_menit' => 'integer',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }
}
