<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use Illuminate\Support\Carbon;

// Pengawas bukan jenis akun melainkan penugasan pada satu sesi. Wewenang buka
// kembali sengaja dipisah, karena pengawas adalah orang yang paling dekat
// dengan siswa dan paling mudah ditekan untuk berbaik hati.
//
// PRD bagian 7.6 semula menyusun tiga tingkat yaitu pengawas, lalu panitia,
// lalu admin untuk sesi yang sudah ditutup resmi. Setelah admin dan panitia
// dilebur menjadi operator, tingkatnya tinggal dua. Yang hilang adalah
// keharusan naik ke orang yang lebih tinggi untuk sesi yang sudah ditutup.
// Yang tetap dijaga adalah batas terpenting, yaitu pengawas tidak pernah
// boleh menyentuh jawaban yang sudah dikumpulkan.
//
// Superadmin tidak muncul di sini dengan sengaja. Dia pemilik sistem, bukan
// warga sekolah, dan tidak boleh punya jalan apapun untuk mengubah nilai.
class WewenangPengawas
{
    public const ALASAN = [
        'perangkat_rusak',
        'listrik_padam',
        'jaringan_bermasalah',
        'salah_tekan_kumpulkan',
        'lainnya',
    ];

    // Usulan PRD bagian 16 yang belum diputuskan pemilik produk. Ditaruh di
    // sini sebagai satu angka supaya gampang diubah kalau nanti diputuskan.
    public const BATAS_TAMBAHAN_MENIT = 30;

    public const BATAS_BUKA_KEMBALI = 2;

    // Pengawas lewat link sudah bisa masuk sedikit lebih awal untuk mengisi
    // daftar hadir sebelum siswa datang.
    public const JEDA_SEBELUM_MULAI_MENIT = 30;

    public static function bolehMemantau(Pengguna $orang, SesiUjian $sesi): bool
    {
        if ($orang->sekolah_id === null
            || $sesi->tahunAjaran->sekolah_id !== $orang->sekolah_id) {
            return false;
        }

        if ($orang->peran === Peran::Operator) {
            return true;
        }

        // Link pengawas bisa bocor, jadi akun dari link hanya berlaku di jam
        // tugasnya. Link yang bocor kemarin tidak berguna hari ini.
        if ($orang->peran === Peran::Pengawas && ! self::dalamJamTugas($sesi)) {
            return false;
        }

        return $sesi->pengawas_id === $orang->id;
    }

    public static function dalamJamTugas(SesiUjian $sesi): bool
    {
        return $sesi->status !== 'ditutup'
            && now()->between(
                $sesi->jadwal_mulai->copy()->subMinutes(self::JEDA_SEBELUM_MULAI_MENIT),
                self::akhirTugas($sesi),
            );
    }

    // Biasanya jam selesai sesi. Kalau masih ada siswa yang waktunya melewati
    // jam itu, misalnya yang terlambat dan diberi waktu penuh atau yang dibuka
    // kembali, pengawasnya tetap memegang ruang sampai siswa terakhir selesai.
    // Query hanya jalan sesudah jam sesi lewat.
    public static function akhirTugas(SesiUjian $sesi): Carbon
    {
        if (now()->lte($sesi->jadwal_selesai)) {
            return $sesi->jadwal_selesai;
        }

        $terakhir = $sesi->peserta()->where('status', 'mengerjakan')->max('waktu_selesai');

        return $terakhir === null
            ? $sesi->jadwal_selesai
            : $sesi->jadwal_selesai->copy()->max(Carbon::parse($terakhir));
    }

    public static function bolehBukaKembali(Pengguna $orang, PesertaUjian $peserta): bool
    {
        if (! self::bolehMemantau($orang, $peserta->sesi)) {
            return false;
        }

        if ($orang->peran === Peran::Operator) {
            return true;
        }

        return self::pengawasBolehBukaKembali($peserta)
            && $peserta->sesi->pengawas_id === $orang->id;
    }

    // Sisanya pengawas ruangan. Lebih dari dua kali, sesi yang sudah ditutup
    // resmi, dan jawaban yang sudah dikumpulkan bukan urusannya. Dipakai juga
    // papan pantau supaya tombol yang pasti ditolak tidak digambar.
    public static function pengawasBolehBukaKembali(PesertaUjian $peserta): bool
    {
        return $peserta->jumlah_buka_kembali < self::BATAS_BUKA_KEMBALI
            && $peserta->sesi->status !== 'ditutup'
            && $peserta->status !== 'dikumpulkan';
    }

    // Mengerjakan dari rumah berarti tanpa pengawas sama sekali. Pengawas ruang
    // tidak tahu siswa yang tidak datang itu sakit atau membolos, yang tahu
    // sekolah lewat surat orang tua, jadi hanya operator.
    public static function bolehIzinkanDariRumah(Pengguna $orang, SesiUjian $sesi): bool
    {
        return $orang->peran === Peran::Operator && self::bolehMemantau($orang, $sesi);
    }

    // Mengumpulkan atas nama siswa yang sudah selesai tapi terlempar dari
    // halaman ujian. Berbeda dengan buka kembali, tombol ini tidak pernah
    // menguntungkan siswa, dan salah tekan masih bisa dibatalkan operator
    // lewat buka kembali. Jadi pengawas ruangnya boleh, selama sesinya belum
    // ditutup.
    public static function bolehMengumpulkan(Pengguna $orang, PesertaUjian $peserta): bool
    {
        if (! self::bolehMemantau($orang, $peserta->sesi)) {
            return false;
        }

        return $orang->peran === Peran::Operator || $peserta->sesi->status !== 'ditutup';
    }
}
