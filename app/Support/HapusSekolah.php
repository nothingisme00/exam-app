<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;

// Satu pintu menghapus sekolah yang sudah berhenti berlangganan, keputusan
// pemilik produk 4 Oktober 2026. Manual oleh superadmin, tanpa tenggang
// otomatis, dan tidak bisa dibatalkan.
//
// Hanya sekolah yang sudah diarsipkan. Mengarsipkan tetap tidak menghapus
// apapun dan tetap bisa dibatalkan, jadi menghapus selalu dua langkah: arsipkan
// dulu, lalu hapus. Operator sekolah itu sudah bisa mengunduh seluruh datanya
// sendiri lewat /operator/unduh-data, tetapi berkas Excel itu tidak memuat isi
// jawaban, jadi bukan pengganti data yang terhapus.
//
// Urutannya yang penting. Rantai CASCADE dari sekolah akan ditolak database
// begitu sekolah itu pernah menggelar satu ujian saja, karena delapan kunci
// asing memakai RESTRICT. Jadi yang paling dalam dihapus dulu, satu per satu,
// dalam satu transaksi.
class HapusSekolah
{
    public static function alasanTolak(Sekolah $sekolah): ?string
    {
        if ($sekolah->diarsipkan_pada === null) {
            return 'Arsipkan sekolahnya dulu. Menghapus tidak bisa dibatalkan.';
        }

        return null;
    }

    public static function hapus(Sekolah $sekolah): void
    {
        DB::transaction(function () use ($sekolah) {
            // Sekolah latihannya dulu. CASCADE dari sekolah ini akan ditolak
            // RESTRICT kalau latihannya pernah dipakai ujian.
            if ($latihan = $sekolah->latihan()->first()) {
                self::hapus($latihan);
            }

            self::hapusUjian($sekolah);

            // 5. Sisanya lewat rantai CASCADE dari sekolah: tahun ajaran,
            //    kelas, anggota kelas, periode setoran, pengguna, mapel, log
            //    audit, dan langganan.
            //
            //    jejak_superadmin tidak ikut, karena FK-nya SET NULL dan nama
            //    sekolahnya sudah disalin ke barisnya sendiri.
            $sekolah->delete();
        });
    }

    // Empat langkah pertama, yang membuang semua ujian sekolah itu tetapi
    // membiarkan akun, kelas, dan mapelnya. Dipakai juga Ulangi di simulasi.
    // Dipanggil di dalam transaksi pemanggilnya.
    public static function hapusUjian(Sekolah $sekolah): void
    {
        $tahun = TahunAjaran::where('sekolah_id', $sekolah->id)->select('id');

        // 1. Peserta ujian. Melepas peserta_ujian.siswa_id yang memblokir
        //    kaskade penghapusan pengguna, dan peserta_ujian.paket_id yang
        //    memblokir paket. Jawaban dan salinan beku buka kembali ikut
        //    lewat CASCADE.
        SesiUjian::whereIn('tahun_ajaran_id', $tahun)->each(
            fn (SesiUjian $sesi) => $sesi->peserta()->delete()
        );

        // 2. Sesi ujian. Melepas sesi_ujian.tahun_ajaran_id yang memblokir
        //    tahun ajaran.
        SesiUjian::whereIn('tahun_ajaran_id', $tahun)->delete();

        // 3. Paket ujian. Melepas paket_soal.soal_id yang memblokir soal,
        //    beserta tahun_ajaran_id dan mapel_id miliknya sendiri. Pivot
        //    soal, kelas tujuan, dan cerita ikut lewat CASCADE.
        PaketUjian::where('sekolah_id', $sekolah->id)->delete();

        // 4. Soal. Baru bisa sesudah jawaban dan pivotnya hilang. Pilihan
        //    jawaban ikut lewat CASCADE. Melepas soal.mapel_id.
        Soal::where('sekolah_id', $sekolah->id)->delete();
    }
}
