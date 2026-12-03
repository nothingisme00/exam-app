<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Satu ruang pada satu waktu, bukan satu kelas.
#[Table('sesi_ujian')]
#[Fillable([
    'tahun_ajaran_id', 'nama', 'ruangan', 'pengawas_id', 'jadwal_mulai',
    'jadwal_selesai', 'token', 'token_dibuka_pada', 'status',
])]
class SesiUjian extends Model
{
    // Sama dengan DEFAULT di skema, karena model yang baru dibuat tidak membaca
    // ulang nilai bawaan database.
    protected $attributes = [
        'dari_rumah' => false,
    ];

    protected function casts(): array
    {
        return [
            'jadwal_mulai' => 'datetime',
            'jadwal_selesai' => 'datetime',
            'token_dibuka_pada' => 'datetime',
            'dari_rumah' => 'boolean',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function pengawas(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengawas_id');
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(PesertaUjian::class, 'sesi_id');
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(PesanPengawas::class, 'sesi_id');
    }

    // Nilai siswa tercatat di ruang itu begitu ada yang mulai, jadi jadwalnya
    // tidak boleh diubah atau dihapus dan ruangnya tidak bisa diulang dari
    // Belum dibuka.
    public function sudahDikerjakan(): bool
    {
        return $this->peserta()->where('status', '!=', 'belum_masuk')->exists();
    }

    // Ruang ulangan harian dikenali lewat paket siswanya, tanpa kolom sendiri.
    // Aman karena guru selalu membuat ruang baru untuk ulangannya, dan
    // operator tidak bisa menumpang ke ruang itu maupun memakai paketnya.
    public function adalahUlangan(): bool
    {
        return $this->peserta()->whereRelation('paket', 'jenis_ujian', PaketUjian::ULANGAN)->exists();
    }

    #[Scope]
    protected function bukanUlangan(Builder $query): void
    {
        $query->whereDoesntHave('peserta.paket', fn (Builder $paket) => $paket->where('jenis_ujian', PaketUjian::ULANGAN));
    }

    // Nama jadwal tidak ditanyakan sejak 13 Oktober 2026, karena isinya sudah
    // ada di ruang dan jam. Satu tempat untuk operator dan guru.
    public static function susunNama(?string $sebutan, string $ruangan, CarbonInterface $mulai): string
    {
        return collect([$sebutan, $ruangan, $mulai->format('H:i')])->filter()->join(' · ');
    }
}
