<?php

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

// Satu tabel untuk semua peran. Semua masuk lewat kolom identitas, yaitu
// username. Sejak 3 Oktober 2026 username siswa dan guru dibuat sistem, dan
// NISN atau NIP-nya disimpan di nomor_induk.
//
// Kolom kata_sandi hanya berisi hash, jadi tidak bisa dibaca balik. Untuk
// siswa dan guru, kata sandi apa adanya ikut disimpan di kata_sandi_kartu
// supaya kartu siswa dan tabel akun guru bisa dicetak ulang kapan saja.
// Isinya dikunci kunci aplikasi, jadi salinan database tanpa kunci itu tidak
// terbaca. Guru yang mengganti kata sandinya sendiri mengosongkan kolom ini.
#[Table('pengguna')]
#[Fillable([
    'sekolah_id', 'peran', 'nama', 'identitas', 'nomor_induk', 'kata_sandi',
    'kata_sandi_kartu', 'email', 'aktif', 'jurusan', 'agama',
])]
#[Hidden(['kata_sandi', 'kata_sandi_kartu', 'remember_token', 'dua_langkah_rahasia', 'dua_langkah_cadangan'])]
class Pengguna extends Authenticatable
{
    protected function casts(): array
    {
        return [
            'peran' => Peran::class,
            'aktif' => 'boolean',
            'kata_sandi' => 'hashed',
            'kata_sandi_kartu' => 'encrypted',
            'dua_langkah_rahasia' => 'encrypted',
            'dua_langkah_cadangan' => 'array',
            'terakhir_masuk_pada' => 'datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'kata_sandi';
    }

    public function getAuthPassword(): string
    {
        return $this->kata_sandi;
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    // Kelas yang diikuti, hanya terisi untuk peran siswa.
    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'anggota_kelas', 'siswa_id', 'kelas_id')
            ->withPivot('nomor_absen');
    }

    // Paket buatan guru ini. Seluruh hak guru atas soal bermuara ke sini.
    public function paketDibuat(): HasMany
    {
        return $this->hasMany(PaketUjian::class, 'dibuat_oleh');
    }

    public function pesertaUjian(): HasMany
    {
        return $this->hasMany(PesertaUjian::class, 'siswa_id');
    }
}
