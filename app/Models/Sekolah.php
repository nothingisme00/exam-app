<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sekolah extends Model
{
    protected $table = 'sekolah';

    protected $fillable = [
        'nama', 'npsn', 'alamat', 'aktif', 'paket_id',
        'berlangganan_sampai', 'catatan_langganan', 'diarsipkan_pada',
        'kode', 'tampilan', 'kunci_layar',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'berlangganan_sampai' => 'date',
            'diarsipkan_pada' => 'datetime',
            'tampilan' => 'array',
            'kunci_layar' => 'boolean',
        ];
    }

    // Tanggalnya hari terakhir yang masih berlaku, bukan hari pertama yang
    // sudah lewat.
    //
    // Kosong berarti belum ada batas yang ditetapkan, dan itu dianggap
    // berlaku. Sengaja begitu, karena memperlakukan kosong sebagai habis
    // akan mengunci setiap sekolah yang tanggalnya belum sempat diisi,
    // termasuk sekolah yang sudah memakai aplikasi ini sejak awal.
    public function langgananBerlaku(): bool
    {
        return $this->berlangganan_sampai === null
            || $this->berlangganan_sampai->endOfDay()->isFuture();
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketLangganan::class, 'paket_id');
    }

    public function langganan(): HasMany
    {
        return $this->hasMany(Langganan::class);
    }

    public function tahunAjaran(): HasMany
    {
        return $this->hasMany(TahunAjaran::class);
    }

    public function pengguna(): HasMany
    {
        return $this->hasMany(Pengguna::class);
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }

    public function mapel(): HasMany
    {
        return $this->hasMany(Mapel::class);
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class);
    }

    public function paketUjian(): HasMany
    {
        return $this->hasMany(PaketUjian::class);
    }

    public function logAudit(): HasMany
    {
        return $this->hasMany(LogAudit::class);
    }
}
