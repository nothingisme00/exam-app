<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\PesertaUjian;
use App\Support\TampilanSekolah;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UjianController extends Controller
{
    public function beranda(Request $request): Response
    {
        $ujian = PesertaUjian::where('siswa_id', $request->user()->id)
            ->with(['sesi', 'paket.mapel:id,nama'])
            ->whereHas('sesi', fn ($isi) => $isi->whereDate('jadwal_mulai', '>=', now()->subDay()))
            ->get()
            ->sortBy(fn (PesertaUjian $satu) => $satu->sesi->jadwal_mulai)
            ->map(fn (PesertaUjian $satu) => [
                'id' => $satu->id,
                'nama' => $satu->sesi->nama,
                'ruangan' => $satu->sesi->ruangan,
                'mapel' => $satu->paket->mapel->nama,
                'mulai' => $satu->sesi->jadwal_mulai->translatedFormat('j F Y, H:i'),
                'selesai' => $satu->sesi->jadwal_selesai->translatedFormat('H:i'),
                'durasi_menit' => $satu->paket->durasi_menit,
                'status' => $satu->status,
                'dirilis' => $satu->dirilis,
                'nilai' => $satu->dirilis && $satu->nilai !== null ? (float) $satu->nilai : null,
                // Jumlah benar dari total, tanpa peringkat kelas.
                'jumlah_benar' => $satu->dirilis ? $this->jumlahBenar($satu) : null,
                'jumlah_soal' => $satu->dirilis ? $satu->soalDikerjakan()->count() : null,
                // Siswa yang sudah mengerjakan di perangkat lain tidak boleh
                // masuk sendiri. Pengawas dulu yang menekan tombol izinkan.
                'bisa_mulai' => $satu->sesi->status === 'berjalan'
                    && $satu->status !== 'dikumpulkan'
                    && $satu->token_sesi === null,
                'perlu_izin' => $satu->sesi->status === 'berjalan'
                    && $satu->status === 'mengerjakan'
                    && $satu->token_sesi !== null,
            ])
            ->values();

        return Inertia::render('Siswa/Beranda', [
            'ujian' => $ujian,
            // Tampil di kotak token, tepat sebelum siswa mulai mengerjakan.
            'tataTertib' => TampilanSekolah::isi($request->user()->sekolah)['tata_tertib'],
        ]);
    }

    private function jumlahBenar(PesertaUjian $peserta): int
    {
        $bobot = $peserta->paket->soal()->pluck('paket_soal.bobot', 'soal.id');

        return $peserta->jawaban()->get()
            ->filter(fn ($satu) => $satu->skor !== null
                && (float) $satu->skor === (float) ($bobot[$satu->soal_id] ?? -1))
            ->count();
    }

    // Kerangka layar pengerjaan. Sengaja tidak membawa data apapun dari
    // server, supaya halaman ini tetap bisa dibuka saat jaringan mati dan
    // seluruh isinya dibaca dari IndexedDB di perangkat.
    public function ujian(): Response
    {
        return Inertia::render('Siswa/Ujian');
    }

    public function selesai(Request $request): Response
    {
        return Inertia::render('Siswa/Selesai', [
            'pesanSelesai' => TampilanSekolah::isi($request->user()->sekolah)['pesan_selesai'],
        ]);
    }
}
