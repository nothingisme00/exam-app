<?php

namespace App\Support;

use App\Models\BukaKembali;
use App\Models\Jawaban;
use App\Models\PaketUjian;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Satu pintu membuang jawaban mentah siswa, keputusan pemilik produk 4 Oktober
// 2026. Tabel jawaban tumbuh sekitar 1,3 GB setahun untuk lima sekolah, dan
// sesudah tahun ajaran berjalan tidak ada lagi yang membacanya.
//
// Yang dibaca jawaban mentah cuma empat hal, dan keempatnya terjadi di tahun
// yang sama: koreksi esai, sengketa nilai, memperbaiki kunci yang salah, dan
// analisis butir soal. Nilai dan skor tersimpan di peserta_ujian, jadi rapor
// dan rekap tetap utuh sesudah ini.
//
// Pemilik produk memilih tidak menyelamatkan angka analisis butir soal.
// Akibatnya yang diterima sadar: analisis butir jadi jendela sebulan, dan
// kolom jumlah benar di rekap nilai tidak tersedia untuk ujian yang lewat.
//
// Satu pintu karena dipakai perintah terjadwal dan tombol operator. Dua jalur
// dengan aturan sendiri adalah cara paling umum data terbuang saat belum boleh.
class BuangJawabanLama
{
    public const TENGGANG_BULAN = 1;

    // Penjaga yang berlaku di kedua jalur. Operator boleh menekan lebih awal
    // dari tenggang, tetapi tidak boleh melewati penjaga ini.
    public static function alasanTolak(PaketUjian $paket): ?string
    {
        if ($paket->jawaban_dibuang_pada !== null) {
            return 'Jawaban paket ini sudah dibuang.';
        }

        if (! in_array($paket->status, ['terkunci', 'selesai'], true)) {
            return 'Paket ini belum pernah diujikan.';
        }

        if (! $paket->peserta()->exists()) {
            return 'Paket ini belum punya peserta ujian.';
        }

        // Kalimatnya sama persis dengan HapusPaket::alasanTolakOperator, karena
        // layar periksa paket menulisnya sekali saja kalau keduanya kembar.
        if ($paket->peserta()->where('status', 'mengerjakan')->exists()) {
            return 'Masih ada siswa yang mengerjakan paket ini. Kumpulkan dulu atau tunggu sampai selesai.';
        }

        // Penjaga yang diminta pemilik produk. Guru yang lambat mengoreksi
        // tidak boleh kehilangan jawaban siswanya, karena tidak bisa
        // dibatalkan.
        if (self::adaEsaiBelumDikoreksi($paket)) {
            return 'Masih ada jawaban esai yang belum dikoreksi guru.';
        }

        return null;
    }

    // Jalur terjadwal. Penjaga di atas ditambah sudah lewat tenggangnya.
    public static function bolehDibuang(PaketUjian $paket): bool
    {
        return self::alasanTolak($paket) === null && self::sudahLewatTenggang($paket);
    }

    // Jumlah baris jawaban yang terbuang.
    public static function buang(PaketUjian $paket): int
    {
        return DB::transaction(function () use ($paket) {
            $idPeserta = $paket->peserta()->pluck('id');

            // Isinya salinan jawaban yang sama, jadi tidak ada gunanya
            // menyimpannya sesudah aslinya terbuang. Kolomnya NOT NULL, jadi
            // dikosongkan jadi larik kosong, bukan NULL.
            BukaKembali::whereIn('peserta_id', $idPeserta)->update(['jawaban_beku' => '[]']);

            $jumlah = Jawaban::whereIn('peserta_id', $idPeserta)->delete();

            // peserta_ujian.soal_terpilih sengaja tidak disentuh. PengundiSoal
            // menolak mengundi ulang, jadi mengosongkannya membuat ujian yang
            // dibuka kembali mengundi soal yang berbeda. Ukurannya cuma
            // sekitar 220 byte, tidak sebanding risikonya.
            $paket->forceFill(['jawaban_dibuang_pada' => now()])->save();

            return $jumlah;
        });
    }

    // Dihitung dari jam selesai sesi paling akhir, bukan sesi pertama, supaya
    // ujian susulan yang digelar belakangan ikut terhitung.
    private static function sudahLewatTenggang(PaketUjian $paket): bool
    {
        $selesai = $paket->peserta()
            ->join('sesi_ujian', 'sesi_ujian.id', '=', 'peserta_ujian.sesi_id')
            ->max('sesi_ujian.jadwal_selesai');

        return $selesai !== null
            && now()->gt(Carbon::parse($selesai)->addMonths(self::TENGGANG_BULAN));
    }

    private static function adaEsaiBelumDikoreksi(PaketUjian $paket): bool
    {
        $idEsai = $paket->soal()->where('jenis', 'esai')->pluck('soal.id');

        if ($idEsai->isEmpty()) {
            return false;
        }

        return Jawaban::whereIn('peserta_id', $paket->peserta()->select('peserta_ujian.id'))
            ->whereIn('soal_id', $idEsai)
            ->whereNull('skor')
            ->exists()
            || self::adaEsaiKosongBelumDinilai($paket);
    }

    // Siswa yang mengosongkan esai baru punya baris jawaban saat guru membuka
    // layar Hasil. Dulu esai kosong itu lolos, dan nilai siswa itu kosong
    // selamanya. Audit 12 Oktober 2026.
    private static function adaEsaiKosongBelumDinilai(PaketUjian $paket): bool
    {
        return $paket->peserta()
            ->where('status', 'dikumpulkan')
            ->whereExists(fn ($esai) => $esai->from('paket_soal')
                ->join('soal', 'soal.id', '=', 'paket_soal.soal_id')
                ->where('paket_soal.paket_id', $paket->id)
                ->where('soal.jenis', 'esai')
                ->whereNotExists(fn ($ada) => $ada->from('jawaban')
                    ->whereColumn('jawaban.peserta_id', 'peserta_ujian.id')
                    ->whereColumn('jawaban.soal_id', 'soal.id')))
            ->exists();
    }
}
