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

    public const BATAS_BUKA_KEMBALI = 2;

    // Pengawas lewat link sudah bisa masuk sedikit lebih awal untuk mengisi
    // daftar hadir sebelum siswa datang.
    public const JEDA_SEBELUM_MULAI_MENIT = 30;

    public const TUGAS_SESUDAH_DIBUKA_LAGI_MENIT = 60;

    public static function bolehMemantau(Pengguna $orang, SesiUjian $sesi): bool
    {
        if ($orang->sekolah_id === null
            || $sesi->tahunAjaran->sekolah_id !== $orang->sekolah_id) {
            return false;
        }

        if ($orang->peran === Peran::Operator) {
            return true;
        }

        // Sekolah yang mematikan mode pengawas tidak punya pengawas untuk UTS
        // dan UAS, keputusan pemilik produk 27 November 2026. Akun pengawas
        // dari link ditolak di semua pintu, termasuk notifikasi, dan yang
        // membuka siswa terkunci tinggal operator. Ulangan harian tetap dijaga
        // gurunya. Sekolahnya sudah termuat AkunMasihAktif, jadi papan pantau
        // sekolah yang memakai pengawas tidak bertambah query.
        if (! $orang->sekolah->pakaiPengawas() && ! $sesi->adalahUlangan()) {
            return false;
        }

        // Link pengawas bisa bocor, jadi akun dari link hanya berlaku di jam
        // tugasnya. Link yang bocor kemarin tidak berguna hari ini.
        if ($orang->peran === Peran::Pengawas && ! self::dalamJamTugas($sesi, pemegang: true)) {
            return false;
        }

        return $sesi->pengawas_id === $orang->id;
    }

    // Pengawas yang sudah memegang ruang tetap memegangnya sesudah siswa
    // terakhir selesai sampai ruangnya tertutup sendiri, supaya sempat menekan
    // Tutup sesi, yang baru bisa ditekan sesudah jam itu. Keputusan pemilik
    // produk 1 Desember 2026. Link yang belum dibuka siapa pun tetap berhenti
    // di akhir tugas.
    public static function dalamJamTugas(SesiUjian $sesi, bool $pemegang = false): bool
    {
        return $sesi->status !== 'ditutup'
            && now()->between(
                $sesi->jadwal_mulai->copy()->subMinutes(self::JEDA_SEBELUM_MULAI_MENIT),
                $pemegang ? self::akhirPegang($sesi) : self::akhirTugas($sesi),
            );
    }

    // Jam ruang itu ditutup sendiri oleh ujian:tutup-sesi-lewat.
    public static function akhirPegang(SesiUjian $sesi): Carbon
    {
        return self::akhirTugas($sesi)->copy()->addMinutes(TutupSesi::JEDA_MENIT);
    }

    // Biasanya jam selesai sesi. Kalau masih ada siswa yang waktunya melewati
    // jam itu, misalnya yang terlambat dan diberi waktu penuh atau yang dibuka
    // kembali, pengawasnya tetap memegang ruang sampai siswa terakhir selesai.
    // Query hanya jalan sesudah jam sesi lewat, kecuali lengkap, yang dipakai
    // jam Tutup sesi di papan pantau supaya siswa terlambat sudah terhitung
    // sebelum jam sesi lewat.
    //
    // Ruang yang dibuka sesudah jamnya selesai, yaitu dibuka lagi operator,
    // dipegang pengawasnya sejam sejak dibuka. Tanpa itu link pengawas baru
    // untuk ruang itu langsung ditolak sebagai sudah selesai.
    public static function akhirTugas(SesiUjian $sesi, bool $lengkap = false): Carbon
    {
        $akhir = $sesi->token_dibuka_pada?->gt($sesi->jadwal_selesai)
            ? $sesi->token_dibuka_pada->copy()->addMinutes(self::TUGAS_SESUDAH_DIBUKA_LAGI_MENIT)
            : $sesi->jadwal_selesai;

        if (! $lengkap && now()->lte($akhir)) {
            return $akhir;
        }

        $terakhir = $sesi->peserta()->where('status', 'mengerjakan')->max('waktu_selesai');

        return $terakhir === null ? $akhir : $akhir->copy()->max(Carbon::parse($terakhir));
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
    //
    // Siswa dari rumah yang terkunci juga bukan urusannya, karena yang
    // membukanya hanya operator, sama dengan Izinkan lanjut. Dulu Buka kembali
    // di sini membuka kuncinya begitu HP siswa itu diam dua menit. Audit 21
    // November 2026.
    public static function pengawasBolehBukaKembali(PesertaUjian $peserta): bool
    {
        return $peserta->jumlah_buka_kembali < self::BATAS_BUKA_KEMBALI
            && $peserta->sesi->status !== 'ditutup'
            && $peserta->status !== 'dikumpulkan'
            && ! ($peserta->dari_rumah && $peserta->terkunci);
    }

    // Membuka lagi ruang yang sudah ditutup, misalnya untuk siswa yang HP-nya
    // mati dan baru datang sesudahnya. Sama dengan buka kembali sesudah ruang
    // ditutup, ini hak operator saja.
    public static function bolehBukaLagi(Pengguna $orang, SesiUjian $sesi): bool
    {
        return $orang->peran === Peran::Operator && self::bolehMemantau($orang, $sesi);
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
