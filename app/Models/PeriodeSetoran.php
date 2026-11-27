<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Ketentuan satu jenis ujian dalam satu tahun ajaran. Tenggat setorannya
// berlaku untuk seluruh guru, dan ketiga angkanya jadi nilai bawaan tiap paket
// yang dibuat guru. Angka yang kosong berarti belum ditetapkan.
#[Table('periode_setoran')]
#[Fillable([
    'tahun_ajaran_id', 'jenis_ujian', 'tenggat',
    'jumlah_soal_ditulis', 'jumlah_soal_dikerjakan', 'durasi_menit', 'durasi_per_tingkat', 'jenis_soal_boleh',
])]
class PeriodeSetoran extends Model
{
    protected function casts(): array
    {
        return [
            'tenggat' => 'date',
            'jumlah_soal_ditulis' => 'integer',
            'jumlah_soal_dikerjakan' => 'integer',
            'durasi_menit' => 'integer',
            'durasi_per_tingkat' => 'array',
            'jenis_soal_boleh' => 'array',
        ];
    }

    // Satu pembaca durasi untuk paket satu jenjang. Jenjang yang tidak
    // tertulis, dan paket lama tanpa jenjang, memakai durasi umum. Kembarannya
    // durasiUntuk di resources/js/setoran.js.
    public function durasiUntuk(?int $tingkat): ?int
    {
        return $this->durasi_per_tingkat[(string) $tingkat] ?? $this->durasi_menit;
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }
}
