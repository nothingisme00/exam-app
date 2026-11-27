<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('peserta_ujian')]
#[Fillable([
    'sesi_id', 'siswa_id', 'paket_id', 'status', 'seed_acak', 'token_sesi',
    'mulai_pada', 'waktu_selesai', 'dikumpulkan_pada', 'dikumpulkan_oleh_id', 'terakhir_sinkron',
    'skor', 'nilai', 'dirilis', 'jumlah_buka_kembali', 'soal_terpilih', 'hadir', 'sampai_jam_sesi',
    'dari_rumah', 'jumlah_keluar', 'jumlah_terputus', 'terkunci',
])]
class PesertaUjian extends Model
{
    protected function casts(): array
    {
        return [
            'seed_acak' => 'integer',
            'mulai_pada' => 'datetime',
            'waktu_selesai' => 'datetime',
            'dikumpulkan_pada' => 'datetime',
            'terakhir_sinkron' => 'datetime',
            'skor' => 'decimal:2',
            'nilai' => 'decimal:2',
            'dirilis' => 'boolean',
            'jumlah_buka_kembali' => 'integer',
            'soal_terpilih' => 'array',
            'hadir' => 'boolean',
            'sampai_jam_sesi' => 'boolean',
            'dari_rumah' => 'boolean',
            'jumlah_keluar' => 'integer',
            'jumlah_terputus' => 'integer',
            'terkunci' => 'boolean',
        ];
    }

    // Satu satunya jalan ke soal yang benar benar diterima siswa ini. Paket
    // bisa berisi soal pengacak yang tidak dia terima, jadi penilaian,
    // penerimaan jawaban, dan paket untuk perangkat harus lewat sini.
    //
    // Kosong berarti peserta dari sebelum ada soal pengacak, yang menerima
    // semua soal paket.
    public function soalDikerjakan(): BelongsToMany
    {
        $soal = $this->paket->soal();

        return $this->soal_terpilih === null ? $soal : $soal->whereIn('soal.id', $this->soal_terpilih);
    }

    // Nomor soal yang sama dengan soalDikerjakan(), tanpa query kalau undiannya
    // sudah tersimpan, yaitu setiap siswa yang sudah mulai. PengundiSoal
    // menulisnya dari soal paket saat mulai, dan paket yang sudah dipakai tidak
    // bisa diubah isinya. Dipakai PenerimaJawaban di setiap kiriman HP.
    public function idSoalDikerjakan(): array
    {
        return $this->soal_terpilih ?? $this->soalDikerjakan()->pluck('soal.id')->all();
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiUjian::class, 'sesi_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'siswa_id');
    }

    // Kosong berarti dikumpulkan perangkat siswa sendiri atau karena waktunya
    // habis. Terisi berarti pengawas atau operator yang menekannya.
    public function dikumpulkanOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dikumpulkan_oleh_id');
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketUjian::class, 'paket_id');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(Jawaban::class, 'peserta_id');
    }

    public function bukaKembali(): HasMany
    {
        return $this->hasMany(BukaKembali::class, 'peserta_id');
    }
}
