<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaketUjian extends Model
{
    // Hanya UTS dan UAS, keputusan pemilik produk 27 September 2026. Daftar
    // ini milik operator dan setoran soal, jadi ulangan harian tidak ikut.
    public const JENIS_UJIAN = ['UTS', 'UAS'];

    // Ulangan harian dipegang guru dari awal sampai akhir sejak 30 Oktober
    // 2026: guru menjadwalkan sendiri dan menjaga kelasnya sendiri. Operator
    // tidak memeriksa, mengunci, maupun menjadwalkannya.
    public const ULANGAN = 'UH';

    protected $table = 'paket_ujian';

    protected $fillable = [
        'sekolah_id', 'tahun_ajaran_id', 'mapel_id', 'nama', 'jenis_ujian',
        'durasi_menit', 'acak_soal', 'acak_pilihan', 'tampilkan_nilai', 'status',
        'dibuat_oleh', 'disetujui_oleh', 'catatan_panitia', 'dikunci_pada',
        'jumlah_soal_ditulis', 'jumlah_soal_dikerjakan', 'tingkat',
        'jawaban_dibuang_pada', 'diajukan_pada', 'jenis_soal_boleh', 'dikembalikan_pada',
    ];

    // Ditulis seperti di sekolah, "Kelas X", bukan angka 10. Satu tempat
    // supaya semua layar menyebutnya sama.
    public static function namaTingkat(?int $tingkat): ?string
    {
        $romawi = [7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII', 13 => 'XIII'];

        return $tingkat ? 'Kelas '.$romawi[$tingkat] : null;
    }

    public function adalahUlangan(): bool
    {
        return $this->jenis_ujian === self::ULANGAN;
    }

    // Dikembalikan operator dan belum dikirim lagi, dengan atau tanpa catatan.
    // Dulu dibaca dari catatan_panitia, jadi pengembalian tanpa catatan tidak
    // bertanda sama sekali.
    public function dikembalikan(): bool
    {
        return $this->status === 'draf' && $this->dikembalikan_pada !== null;
    }

    // Untuk layar operator, yang tidak mengurus ulangan harian.
    public function scopeBukanUlangan(Builder $query): void
    {
        $query->where('jenis_ujian', '!=', self::ULANGAN);
    }

    protected function casts(): array
    {
        return [
            'tingkat' => 'integer',
            'durasi_menit' => 'integer',
            'jumlah_soal_ditulis' => 'integer',
            'jumlah_soal_dikerjakan' => 'integer',
            'acak_soal' => 'boolean',
            'acak_pilihan' => 'boolean',
            'tampilkan_nilai' => 'boolean',
            'dikunci_pada' => 'datetime',
            'jawaban_dibuang_pada' => 'datetime',
            'dikembalikan_pada' => 'datetime',
            'jenis_soal_boleh' => 'array',
            'diajukan_pada' => 'datetime',
        ];
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    // Kelas tujuan yang dipilih guru, semuanya satu jenjang.
    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'paket_kelas', 'paket_id', 'kelas_id')
            ->orderBy('kelas.nama');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'disetujui_oleh');
    }

    // Bobot di tabel sambungan disalin saat soal dimasukkan, lalu untuk soal
    // non-esai ditimpa BobotOtomatis saat paket dikunci. Bisa pecahan, misalnya
    // 3,2, jadi dibaca sebagai float.
    public function soal(): BelongsToMany
    {
        return $this->belongsToMany(Soal::class, 'paket_soal', 'paket_id', 'soal_id')
            ->withPivot('urutan', 'bobot', 'tetap')
            ->withCasts(['urutan' => 'integer', 'bobot' => 'float', 'tetap' => 'boolean']);
    }

    public function stimulus(): HasMany
    {
        return $this->hasMany(Stimulus::class, 'paket_id');
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(PesertaUjian::class, 'paket_id');
    }
}
