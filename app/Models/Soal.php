<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Soal extends Model
{
    protected $table = 'soal';

    protected $fillable = [
        'sekolah_id', 'mapel_id', 'induk_id', 'versi', 'jenis', 'teks', 'gambar',
        'bab', 'level', 'tingkat', 'bobot', 'status', 'pembuat_id', 'sidik_teks', 'stimulus_id',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'tingkat' => 'integer',
            'bobot' => 'integer',
        ];
    }

    // Soal yang sudah masuk paket terkunci atau sudah pernah dijawab tidak
    // boleh ditimpa. Menyuntingnya membuat baris versi baru, supaya nilai
    // ujian yang sudah berjalan tidak berubah artinya di belakang hari.
    public function pernahDiujikan(): bool
    {
        return $this->jawaban()->exists()
            || $this->paketUjian()->whereIn('status', ['terkunci', 'selesai'])->exists();
    }

    public function stimulus(): BelongsTo
    {
        return $this->belongsTo(Stimulus::class);
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pembuat_id');
    }

    // Versi pertama dari soal ini. Kosong berarti baris ini sendiri versi pertama.
    public function induk(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'induk_id');
    }

    public function turunan(): HasMany
    {
        return $this->hasMany(Soal::class, 'induk_id');
    }

    public function pilihan(): HasMany
    {
        return $this->hasMany(PilihanSoal::class);
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(Jawaban::class);
    }

    public function paketUjian(): BelongsToMany
    {
        return $this->belongsToMany(PaketUjian::class, 'paket_soal', 'soal_id', 'paket_id')
            ->withPivot('urutan', 'bobot');
    }
}
