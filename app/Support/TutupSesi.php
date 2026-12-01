<?php

namespace App\Support;

use App\Enums\Peran;
use App\Http\Middleware\PesertaUjianAktif;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Satu pintu menutup sesi ujian, dipakai tombol Tutup sesi milik pengawas dan
// operator, dan penutup otomatis ujian:tutup-sesi-lewat. Dua jalan yang
// menulis sendiri siapa yang ikut dikumpulkan pasti berbeda pendapat suatu
// hari.
class TutupSesi
{
    // Jeda sesudah akhir tugas sebelum sesi ditutup sendiri, supaya pengawas
    // masih sempat menekan Buka kembali. Sesudah sesi ditutup, wewenang itu
    // tinggal milik operator.
    public const JEDA_MENIT = 60;

    // Mengembalikan siswa yang ikut dikumpulkan karena waktunya habis.
    public static function tutup(SesiUjian $sesi): Collection
    {
        $sesi->forceFill(['status' => 'ditutup', 'token' => null])->save();

        return self::kumpulkanYangLewat($sesi->peserta());
    }

    // Siswa yang masih punya sisa waktu saat ruangnya ditutup dibiarkan lanjut.
    // Kalau ia tidak pernah kembali, misalnya HP-nya mati, penutup tiap jam
    // tidak melihatnya lagi karena ruangnya sudah ditutup, dan dulu ia tertahan
    // tanpa nilai selamanya. Audit 9 Oktober 2026.
    public static function kumpulkanTertahanDiRuangTertutup(): Collection
    {
        return self::kumpulkanYangLewat(
            PesertaUjian::whereHas('sesi', fn ($sesi) => $sesi->where('status', 'ditutup'))
        );
    }

    // Akhir tugas, bukan jam selesai sesi, karena siswa yang dibuka kembali
    // boleh mengerjakan melewati jam sesi, dan ruang yang dibuka lagi operator
    // sesudah jamnya selesai dihitung dari saat dibuka lagi.
    public static function sudahLewat(SesiUjian $sesi): bool
    {
        return now()->gt(WewenangPengawas::akhirPegang($sesi));
    }

    // Pengawas dan guru baru bisa menutup sesudah siswa terakhir selesai,
    // keputusan pemilik produk 1 Desember 2026, karena ruang yang tertutup di
    // tengah ujian membuat siswanya tidak bisa masuk lagi. Operator kapan saja,
    // jadi null. Dipakai tombol di papan pantau dan penjaganya di server.
    public static function tutupMulai(Pengguna $orang, SesiUjian $sesi): ?Carbon
    {
        return $orang->peran === Peran::Operator ? null : WewenangPengawas::akhirTugas($sesi, lengkap: true);
    }

    // Ruang yang masih berjalan padahal akhir tugasnya sudah lewat, yaitu
    // jeda sejam sebelum ditutup sendiri. Daftar menulisnya Waktu habis, bukan
    // Sedang berjalan, keputusan pemilik produk 13 November 2026. Statusnya
    // sendiri tetap berjalan supaya pengawas masih bisa Buka kembali.
    public static function waktuHabis(SesiUjian $sesi): bool
    {
        return $sesi->status === 'berjalan' && now()->gt(WewenangPengawas::akhirTugas($sesi));
    }

    // Siswa yang HP-nya mati saat waktunya habis tidak bisa mengumpulkan
    // sendiri lagi, jadi tanpa ini dia tertahan tanpa nilai selamanya.
    // Pengumpulnya sengaja kosong, karena ini persis yang akan dilakukan
    // perangkatnya sendiri begitu waktunya habis.
    private static function kumpulkanYangLewat(Builder|Relation $peserta): Collection
    {
        return $peserta
            ->where('status', 'mengerjakan')
            ->where('waktu_selesai', '<', now()->subSeconds(PesertaUjianAktif::KELONGGARAN_DETIK))
            ->with('paket')
            ->get()
            ->each(fn (PesertaUjian $satu) => KumpulkanPeserta::tutup($satu));
    }
}
