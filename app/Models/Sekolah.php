<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table('sekolah')]
#[Fillable([
    'nama', 'npsn', 'alamat', 'aktif', 'paket_id',
    'berlangganan_sampai', 'catatan_langganan', 'diarsipkan_pada',
    'kode', 'tampilan', 'latihan_untuk_id',
])]
class Sekolah extends Model
{
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'berlangganan_sampai' => 'date',
            'diarsipkan_pada' => 'datetime',
            'tampilan' => 'array',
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

    // Bukan global scope, karena akun di sekolah latihan tetap butuh
    // $pengguna->sekolah. Dipakai tempat yang menghitung atau mendaftar sekolah.
    #[Scope]
    protected function sungguhan(Builder $query): void
    {
        $query->whereNull('latihan_untuk_id');
    }

    // Sekolah latihan milik sekolah ini, untuk gladi bersih.
    public function latihan(): HasOne
    {
        return $this->hasOne(Sekolah::class, 'latihan_untuk_id');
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
}
