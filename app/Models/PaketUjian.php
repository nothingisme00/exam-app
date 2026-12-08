<?php

namespace App\Models;

use App\Support\SasaranMapel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('paket_ujian')]
#[Fillable([
    'sekolah_id', 'tahun_ajaran_id', 'mapel_id', 'nama', 'jenis_ujian',
    'durasi_menit', 'acak_soal', 'acak_pilihan', 'tampilkan_nilai', 'status',
    'dibuat_oleh', 'disetujui_oleh', 'catatan_panitia', 'dikunci_pada',
    'jumlah_soal_ditulis', 'jumlah_soal_dikerjakan', 'tingkat',
    'jawaban_dibuang_pada', 'diajukan_pada', 'jenis_soal_boleh', 'dikembalikan_pada', 'kkm',
])]
class PaketUjian extends Model
{
    // Hanya UTS dan UAS, keputusan pemilik produk 27 September 2026. Daftar
    // ini milik operator dan setoran soal, jadi ulangan harian tidak ikut.
    public const JENIS_UJIAN = ['UTS', 'UAS'];

    // Ulangan harian dipegang guru dari awal sampai akhir sejak 30 Oktober
    // 2026: guru menjadwalkan sendiri dan menjaga kelasnya sendiri. Operator
    // tidak memeriksa, mengunci, maupun menjadwalkannya.
    public const ULANGAN = 'UH';

    // Ditulis seperti di sekolah, "Kelas X", bukan angka 10. Satu tempat
    // supaya semua layar menyebutnya sama.
    public static function namaTingkat(?int $tingkat): ?string
    {
        $romawi = [7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII', 13 => 'XIII'];

        return $tingkat ? 'Kelas '.$romawi[$tingkat] : null;
    }

    // Nama paket yang terisi sendiri, keputusan pemilik produk 28 November
    // 2026. Semua kelas jenjang yang bisa dituju mapel itu ditulis "Kelas X"
    // ditambah jurusan atau agama mapelnya, sebagian kelas ditulis nama
    // kelasnya, supaya paket DPK tiap jurusan tidak lagi tertulis sama. Kembar
    // dengan namaPaket di resources/js/mapel.js. Dipakai Salin ke jenjang lain
    // dan migrasi yang mengganti nama paket lama.
    public static function namaUsulan(string $sebutan, Mapel $mapel, int $tahunAjaranId, int $tingkat, array $kelasIds): string
    {
        // Urut nama, sama dengan pilihan kelas di layar.
        $kelas = Kelas::where('tahun_ajaran_id', $tahunAjaranId)->where('tingkat', $tingkat)
            ->orderBy('nama')->get(['id', 'nama']);
        $ringkas = SasaranMapel::ringkasKelas($kelas->pluck('id'));
        $sasaran = $mapel->jurusan ?? $mapel->agama;

        $bisa = $kelas->filter(fn (Kelas $satu) => $sasaran === null || SasaranMapel::jumlahCocok($ringkas[$satu->id], $mapel) > 0);
        $dipilih = $bisa->whereIn('id', $kelasIds)->pluck('nama');

        if ($dipilih->isEmpty() || $dipilih->count() === $bisa->count()) {
            $tujuan = self::namaTingkat($tingkat);

            if ($sasaran !== null && ! str_contains(mb_strtolower($mapel->nama), mb_strtolower($sasaran))) {
                $tujuan .= ' '.$sasaran;
            }
        } else {
            $tujuan = $dipilih->count() > 3
                ? $dipilih->take(2)->implode(' + ').' + '.($dipilih->count() - 2).' kelas lain'
                : $dipilih->implode(' + ');
        }

        // Kolom nama varchar(150).
        return mb_substr($sebutan.' - '.$mapel->nama.' - '.$tujuan, 0, 150);
    }

    public function adalahUlangan(): bool
    {
        return $this->jenis_ujian === self::ULANGAN;
    }

    // Dikembalikan operator dan belum dikirim lagi, dengan atau tanpa catatan.
    // Dulu dibaca dari catatan_panitia, jadi pengembalian tanpa catatan tidak
    // bertanda sama sekali.
    // Nama pendek untuk beranda guru, misalnya "UAS MTK Kelas X", dari
    // potongan terakhir nama usulan. Nama yang diketik guru sendiri dipakai
    // utuh, karena tidak bisa dipotong dengan aman. Mapel wajib sudah dimuat.
    public function namaSingkat(array $sebutan): string
    {
        $tujuan = $this->tujuan();

        return $tujuan === null
            ? $this->nama
            : ($sebutan[$this->jenis_ujian] ?? $this->jenis_ujian).' '.$this->mapel->kode.' '.$tujuan;
    }

    // Judul kartu paket beranda guru dan Rekap nilai: nama mapel saja, dan
    // tujuannya pindah ke tulisan kecil di atasnya lewat labelJudul, keputusan
    // pemilik produk 6 Desember 2026. Dulu "Matematika, Kelas X".
    public function judulMapel(): string
    {
        return $this->tujuan() === null ? $this->nama : $this->mapel->nama;
    }

    // "Ujian Akhir Semester · Kelas X", tulisan kecil di atas judulMapel.
    public function labelJudul(string $ujian): string
    {
        $tujuan = $this->tujuan();

        return $tujuan === null ? $ujian : $ujian.' · '.$tujuan;
    }

    // Potongan terakhir nama usulan "UAS - Matematika - Kelas X", atau null
    // kalau namanya bukan bentuk itu.
    private function tujuan(): ?string
    {
        $potong = explode(' - ', $this->nama);

        return count($potong) >= 3 ? end($potong) : null;
    }

    public function dikembalikan(): bool
    {
        return $this->status === 'draf' && $this->dikembalikan_pada !== null;
    }

    // Untuk layar operator, yang tidak mengurus ulangan harian.
    #[Scope]
    protected function bukanUlangan(Builder $query): void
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
            'kkm' => 'integer',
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
            ->orderBy('kelas.tingkat')
            ->orderBy('kelas.nama');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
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
