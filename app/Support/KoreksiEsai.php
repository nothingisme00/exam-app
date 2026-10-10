<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\SesiUjian;

// Esai baru dinilai sesudah ujiannya selesai, keputusan pemilik produk
// 11 Oktober 2026. Selama ujian berjalan siswa masih bisa mengubah
// jawabannya, dan skor yang sudah diberi guru tetap menempel di teks yang
// sudah berubah, karena kiriman jawaban tidak pernah menyentuh skor.
//
// Selesai berarti semua ruang yang memakai paket ini sudah ditutup, termasuk
// ruang susulan, dan tidak ada lagi siswa yang mengerjakan.
class KoreksiEsai
{
    public static function alasanBelumBisa(PaketUjian $paket): ?string
    {
        // Ruang terjadwal yang jamnya sudah lewat tanpa pernah dibuka tidak
        // ditunggu. Siswa di sana sudah tidak bisa masuk, dan tanpa ini satu
        // ruang yang lupa dihapus mengunci penilaian selamanya.
        $ruang = SesiUjian::whereHas('peserta', fn ($isi) => $isi->where('paket_id', $paket->id))
            ->where(fn ($isi) => $isi->where('status', 'berjalan')
                ->orWhere(fn ($isi) => $isi->where('status', 'terjadwal')->where('jadwal_selesai', '>', now())))
            ->orderBy('jadwal_mulai')
            ->get(['ruangan', 'jadwal_mulai']);

        if ($ruang->isNotEmpty()) {
            return 'Esai bisa dinilai sesudah semua ruang ujian ini ditutup. Belum ditutup: '
                .$ruang->map(fn (SesiUjian $satu) => $satu->ruangan.' ('.$satu->jadwal_mulai->translatedFormat('j F').')')->join(', ')
                .'.';
        }

        // Siswa yang dibuka kembali boleh lanjut walaupun ruangnya sudah
        // ditutup, dan penutup tiap jam mengumpulkannya begitu waktunya lewat.
        if ($paket->peserta()->where('status', 'mengerjakan')->exists()) {
            return 'Esai bisa dinilai sesudah semua siswa selesai mengerjakan.';
        }

        return null;
    }
}
