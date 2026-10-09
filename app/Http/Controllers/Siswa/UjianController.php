<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\TahunAjaran;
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
            ->map(function (PesertaUjian $satu) {
                // PRD 7.3: operator yang menentukan apakah siswa boleh melihat
                // nilai sesudah dirilis. Kalau tidak boleh, angkanya tidak
                // dikirim sama sekali, bukan sekadar disembunyikan layar.
                $terlihat = $satu->dirilis && $satu->paket->tampilkan_nilai;

                return [
                    'id' => $satu->id,
                    'nama' => $satu->sesi->nama,
                    'ruangan' => $satu->sesi->ruangan,
                    'mapel' => $satu->paket->mapel->nama,
                    'mulai' => $satu->sesi->jadwal_mulai->translatedFormat('j F Y, H:i'),
                    'selesai' => $satu->sesi->jadwal_selesai->translatedFormat('H:i'),
                    'durasi_menit' => $satu->paket->durasi_menit,
                    'status' => $satu->status,
                    // Tanpa kotak token, karena papan tulisnya tidak terlihat.
                    'dari_rumah' => $satu->dari_rumah,
                    'nilai_terlihat' => $terlihat,
                    // Supaya layar tidak menjanjikan nilai yang tidak akan muncul.
                    'nilai_menyusul' => $satu->paket->tampilkan_nilai,
                    'nilai' => $terlihat && $satu->nilai !== null ? (float) $satu->nilai : null,
                    // Jumlah benar dari total, tanpa peringkat kelas.
                    'jumlah_benar' => $terlihat ? $this->jumlahBenar($satu) : null,
                    'jumlah_soal' => $terlihat ? $satu->soalDikerjakan()->count() : null,
                    // Siswa yang sudah mengerjakan di perangkat lain tidak boleh
                    // masuk sendiri. Pengawas dulu yang menekan tombol izinkan.
                    'bisa_mulai' => $satu->sesi->status === 'berjalan'
                        && $satu->status !== 'dikumpulkan'
                        && $satu->token_sesi === null,
                    'perlu_izin' => $satu->sesi->status === 'berjalan'
                        && $satu->status === 'mengerjakan'
                        && $satu->token_sesi !== null,
                ];
            })
            ->values();

        return Inertia::render('Siswa/Beranda', [
            'ujian' => $ujian,
            // Data ujian di perangkat milik siswa lain dibuang, misalnya di PC
            // lab yang dipakai bergantian.
            'siswaId' => $request->user()->id,
            'nilaiLalu' => $this->nilaiLalu($request->user()),
            // Tampil di kotak token, tepat sebelum siswa mulai mengerjakan.
            'tataTertib' => TampilanSekolah::isi($request->user()->sekolah)['tata_tertib'],
        ]);
    }

    // Nilai dari ujian sebelum kemarin, kebalikan persis dari batas daftar
    // ujian di atas. Dulu nilai yang dirilis beberapa hari sesudah ujian tidak
    // pernah terlihat siswa, karena daftar di atas hanya sampai kemarin.
    //
    // Dibatasi tahun ajaran aktif supaya tidak tumbuh selamanya. Hanya nilainya,
    // tanpa jumlah benar, karena jawaban mentah dibuang sebulan sesudah ujian
    // dan menghitungnya butuh satu query per ujian saat ratusan siswa membuka
    // beranda bersamaan di pagi hari ujian.
    private function nilaiLalu(Pengguna $siswa): array
    {
        $tahun = TahunAjaran::aktif($siswa->sekolah_id);

        if ($tahun === null) {
            return [];
        }

        return PesertaUjian::where('siswa_id', $siswa->id)
            ->where('dirilis', true)
            ->whereNotNull('nilai')
            ->whereHas('paket', fn ($isi) => $isi->where('tampilkan_nilai', true))
            ->whereHas('sesi', fn ($isi) => $isi
                ->where('tahun_ajaran_id', $tahun->id)
                ->whereDate('jadwal_mulai', '<', now()->subDay()))
            ->with(['sesi', 'paket.mapel:id,nama'])
            ->get()
            ->sortByDesc(fn (PesertaUjian $satu) => $satu->sesi->jadwal_mulai)
            ->map(fn (PesertaUjian $satu) => [
                'id' => $satu->id,
                'nama' => $satu->sesi->nama,
                'mapel' => $satu->paket->mapel->nama,
                'tanggal' => $satu->sesi->jadwal_mulai->translatedFormat('j F Y'),
                'nilai' => (float) $satu->nilai,
            ])
            ->values()
            ->all();
    }

    private function jumlahBenar(PesertaUjian $peserta): int
    {
        $bobot = $peserta->paket->soal()->pluck('paket_soal.bobot', 'soal.id');

        return $peserta->jawaban()->get()
            ->filter(fn ($satu) => $satu->skor !== null
                && (float) $satu->skor === (float) ($bobot[$satu->soal_id] ?? -1))
            ->count();
    }

    // Kerangka layar pengerjaan. Sengaja tidak membawa data ujian apapun dari
    // server, supaya halaman ini tetap bisa dibuka saat jaringan mati dan
    // seluruh isinya dibaca dari IndexedDB di perangkat. Yang dibawa hanya
    // nomor siswa yang masuk, untuk memastikan isi perangkat itu miliknya.
    public function ujian(Request $request): Response
    {
        return Inertia::render('Siswa/Ujian', [
            'siswaId' => $request->user()->id,
        ]);
    }

    public function selesai(Request $request): Response
    {
        return Inertia::render('Siswa/Selesai', [
            'pesanSelesai' => TampilanSekolah::isi($request->user()->sekolah)['pesan_selesai'],
        ]);
    }
}
