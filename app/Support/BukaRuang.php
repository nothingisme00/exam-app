<?php

namespace App\Support;

use App\Models\SesiUjian;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Satu pintu membuka ruang ujian, dipakai tombol Buka sesi milik pengawas dan
// operator, Buka lagi, Buka kembali di ruang yang sudah ditutup, dan ruang
// yang terbuka sendiri di sekolah tanpa pengawas.
class BukaRuang
{
    // Buka sesi paling cepat 10 menit sebelum jam mulai, untuk pengawas maupun
    // operator, keputusan pemilik produk 21 November 2026. Dulu token bisa
    // terbit setengah jam lebih awal. Pengawas dari link tetap bisa membuka
    // papan pantau dan mencentang daftar hadir sejak 30 menit sebelumnya.
    // Hanya untuk ruang yang belum pernah dibuka. Buka lagi dan Buka kembali
    // terjadi sesudah jam mulai.
    public const MENIT_SEBELUM_MULAI = 10;

    public static function bisaDibukaMulai(SesiUjian $sesi): Carbon
    {
        return $sesi->jadwal_mulai->copy()->subMinutes(self::MENIT_SEBELUM_MULAI);
    }

    public static function belumWaktunya(SesiUjian $sesi): bool
    {
        return $sesi->status === 'terjadwal' && now()->lt(self::bisaDibukaMulai($sesi));
    }

    // Mengembalikan false kalau ruangnya sudah dibuka lebih dulu. Sesinya
    // dibaca ulang dengan kunci baris, karena operator dari kantor dan pengawas
    // di ruang bisa menekan hampir bersamaan, dan dulu yang kedua menerbitkan
    // token kedua sehingga token di papan tulis tidak berlaku.
    //
    // Daftar hadir hanya diisi saat ruangnya masih terjadwal. Yang hadir hanya
    // yang ada di $hadir, yaitu yang dicentang pengawas. Null berarti semua
    // hadir, untuk operator yang membuka langsung dari beranda. Ruang yang
    // dibuka lagi memakai daftar lama, supaya siswa yang tidak datang tetap
    // tidak bisa masuk lewat token baru. Siswa yang sudah mulai tidak disentuh.
    public static function buka(SesiUjian $sesi, ?array $hadir = null): bool
    {
        return DB::transaction(function () use ($sesi, $hadir) {
            $terkini = SesiUjian::whereKey($sesi->id)->lockForUpdate()->firstOrFail();

            if ($terkini->token !== null) {
                return false;
            }

            if ($terkini->status === 'terjadwal') {
                $belumMasuk = fn () => $terkini->peserta()->where('status', 'belum_masuk');

                if ($hadir === null) {
                    $belumMasuk()->update(['hadir' => true]);
                } else {
                    $belumMasuk()->whereIn('id', $hadir)->update(['hadir' => true]);
                    $belumMasuk()->whereNotIn('id', $hadir)->update(['hadir' => false]);
                }
            }

            $terkini->forceFill([
                'status' => 'berjalan',
                'token' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
                'token_dibuka_pada' => now(),
            ])->save();

            $sesi->setRawAttributes($terkini->getAttributes(), true);

            return true;
        });
    }

    // Sekolah yang mematikan mode pengawas, keputusan pemilik produk 27
    // November 2026: ruang UTS dan UAS terbuka sendiri pada jam paling awal
    // Buka sesi, tanpa daftar hadir, jadi semua siswanya hadir. Ulangan harian
    // tidak ikut, karena dijaga gurunya sendiri. Ruang yang jam selesainya
    // sudah lewat tidak dibuka, karena siswa yang belum mulai sudah tidak bisa
    // mulai. Langganan habis sengaja tidak menahan, sama dengan mesin ujian.
    //
    // Dipakai penjadwal tiap menit dan layar operator yang menampilkan token,
    // supaya ruang tetap terbuka walaupun penjadwal mati. Mengembalikan jumlah
    // ruang yang dibuka. Dua pemanggil yang bersamaan tidak menerbitkan dua
    // token, karena buka mengunci barisnya.
    public static function bukaSendiri(?int $sekolahId = null, ?int $sesiId = null): int
    {
        return SesiUjian::where('status', 'terjadwal')
            ->whereNull('token')
            ->where('jadwal_mulai', '<=', now()->addMinutes(self::MENIT_SEBELUM_MULAI))
            ->where('jadwal_selesai', '>=', now())
            ->when($sesiId !== null, fn ($isi) => $isi->whereKey($sesiId))
            ->whereHas('tahunAjaran', fn ($tahun) => $tahun
                ->when($sekolahId !== null, fn ($isi) => $isi->where('sekolah_id', $sekolahId))
                ->whereHas('sekolah', fn ($sekolah) => $sekolah->where('pakai_pengawas', false)->where('aktif', true)))
            ->whereHas('peserta')
            ->bukanUlangan()
            ->get()
            ->filter(fn (SesiUjian $sesi) => self::buka($sesi))
            ->count();
    }
}
