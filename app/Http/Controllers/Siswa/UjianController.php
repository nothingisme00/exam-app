<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\TahunAjaran;
use App\Support\BukaRuang;
use App\Support\TampilanSekolah;
use App\Support\UjianBeruntun;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UjianController extends Controller
{
    public function beranda(Request $request): Response
    {
        // Sekolah yang mematikan mode pengawas, 27 November 2026. Kalimatnya
        // tidak menyebut pengawas, kecuali ulangan harian yang dijaga gurunya.
        $pakaiPengawas = $request->user()->sekolah->pakaiPengawas();

        $semua = PesertaUjian::where('siswa_id', $request->user()->id)
            ->with(['sesi', 'paket.mapel:id,nama'])
            ->whereHas('sesi', fn ($isi) => $isi->whereDate('jadwal_mulai', '>=', now()->subDay()))
            ->orderBy('id')
            ->get();

        // Beberapa ujian di satu jadwal susulan dikerjakan berurutan, lihat
        // UjianBeruntun. Dibaca dari daftar yang sudah dimuat, tanpa query.
        $sejadwal = $semua->groupBy('sesi_id');
        $urutan = fn (PesertaUjian $satu) => UjianBeruntun::baca(
            $sejadwal[$satu->sesi_id]->filter(fn (PesertaUjian $lain) => $lain->id < $satu->id)
        );
        $judulSebelumnya = fn (PesertaUjian $satu) => $sejadwal[$satu->sesi_id]
            ->filter(fn (PesertaUjian $lain) => $lain->id < $satu->id && $lain->status !== 'dikumpulkan')
            ->first()?->paket->mapel->nama;

        $ujian = $semua
            // Ujian yang belum sempat dimulai dan tidak bisa dimulai lagi,
            // karena ruangnya ditutup atau jam selesainya lewat, tidak
            // ditampilkan, keputusan pemilik produk 19 November 2026. Dulu
            // ujian kemarin jadi kartu besar menunggu pengawas dan mendorong
            // ujian hari ini ke bawah. Ujian susulannya muncul sendiri begitu
            // dijadwalkan.
            ->reject(fn (PesertaUjian $satu) => $satu->status === 'belum_masuk'
                && ($satu->sesi->status === 'ditutup' || now()->gt($satu->sesi->jadwal_selesai)))
            ->sortBy(fn (PesertaUjian $satu) => $satu->sesi->jadwal_mulai)
            ->map(function (PesertaUjian $satu) use ($pakaiPengawas, $urutan, $judulSebelumnya) {
                // PRD 7.3: operator yang menentukan apakah siswa boleh melihat
                // nilai sesudah dirilis. Kalau tidak boleh, angkanya tidak
                // dikirim sama sekali, bukan sekadar disembunyikan layar.
                $terlihat = $satu->dirilis && $satu->paket->tampilkan_nilai;
                $beruntun = $urutan($satu);

                return [
                    'id' => $satu->id,
                    'nama' => $satu->sesi->nama,
                    'ruangan' => $satu->sesi->ruangan,
                    'mapel' => $satu->paket->mapel->nama,
                    'jenis_ujian' => $satu->paket->jenis_ujian,
                    // Potongan kiri kartu tiket: jam besar, tanggal pendek.
                    'jam' => $satu->sesi->jadwal_mulai->format('H:i'),
                    'tanggal' => $satu->sesi->jadwal_mulai->translatedFormat('j M'),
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
                        && $satu->token_sesi === null
                        && ! $beruntun['antre'],
                    // Ujian kedua di jadwal susulan yang sama: menunggu ujian
                    // sebelumnya, lalu dimulai tanpa token.
                    'antre' => $beruntun['antre'] ? $judulSebelumnya($satu) : null,
                    'lanjutan' => $beruntun['lanjutan'],
                    'perlu_izin' => $satu->sesi->status === 'berjalan'
                        && $satu->status === 'mengerjakan'
                        && $satu->token_sesi !== null,
                    'pakai_pengawas' => $pakaiPengawas || $satu->paket->jenis_ujian === PaketUjian::ULANGAN,
                    // Tanpa pengawas, kartu menunggu menyebut jam ruangnya
                    // terbuka sendiri, lihat BukaRuang::bukaSendiri.
                    'buka_pada' => BukaRuang::bisaDibukaMulai($satu->sesi)->format('H:i'),
                ];
            })
            ->values();

        return Inertia::render('Siswa/Beranda', [
            'ujian' => $ujian,
            // Data ujian di perangkat milik siswa lain dibuang, misalnya di PC
            // lab yang dipakai bergantian.
            'siswaId' => $request->user()->id,
            // Pita sapaan. Hari ditulis server, karena data bahasa Indonesia
            // di Chrome lama belum tentu ada.
            'kelas' => $this->kelasSekarang($request->user()),
            'hariIni' => now()->translatedFormat('l, j F Y'),
            'nilaiLalu' => $this->nilaiLalu($request->user()),
            // Tampil di kotak token, tepat sebelum siswa mulai mengerjakan.
            'tataTertib' => TampilanSekolah::isi($request->user()->sekolah)['tata_tertib'],
            // Untuk kalimat jawaban tertinggal, yang tidak menempel di satu ujian.
            'pakaiPengawas' => $pakaiPengawas,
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
    // nomor siswa yang masuk, untuk memastikan isi perangkat itu miliknya,
    // serta nama dan kelasnya untuk tanda air, supaya foto soal yang tersebar
    // menunjuk siapa pemotretnya.
    public function ujian(Request $request): Response
    {
        $siswa = $request->user();

        return Inertia::render('Siswa/Ujian', [
            'siswaId' => $siswa->id,
            'nama' => $siswa->nama,
            'kelas' => $this->kelasSekarang($siswa),
            'pakaiPengawas' => $this->pakaiPengawas($siswa),
        ]);
    }

    // Layar terkunci menyebut siapa yang membuka kuncinya. Sekolah tanpa
    // pengawas tetap punya ulangan harian yang dijaga gurunya, jadi dibaca dari
    // kepesertaan yang paling akhir dimulai, yaitu ujian yang baru saja diberi
    // token. Tanpa query selama mode pengawas menyala.
    private function pakaiPengawas(Pengguna $siswa): bool
    {
        if ($siswa->sekolah->pakaiPengawas()) {
            return true;
        }

        return PesertaUjian::where('peserta_ujian.siswa_id', $siswa->id)
            ->whereNotNull('peserta_ujian.mulai_pada')
            ->join('paket_ujian', 'paket_ujian.id', '=', 'peserta_ujian.paket_id')
            ->orderByDesc('peserta_ujian.mulai_pada')
            ->value('paket_ujian.jenis_ujian') === PaketUjian::ULANGAN;
    }

    // Siswa yang naik kelas punya kelas di beberapa tahun ajaran.
    private function kelasSekarang(Pengguna $siswa): ?string
    {
        return $siswa->kelas()->whereRelation('tahunAjaran', 'aktif', true)->value('kelas.nama');
    }

    public function selesai(Request $request): Response
    {
        return Inertia::render('Siswa/Selesai', [
            'pesanSelesai' => TampilanSekolah::isi($request->user()->sekolah)['pesan_selesai'],
            // Ujian berikutnya di jadwal susulan yang sama, yang sekarang
            // bisa langsung dimulai tanpa token. Lihat UjianBeruntun.
            'berikutnya' => $this->berikutnya($request->user()),
        ]);
    }

    private function berikutnya(Pengguna $siswa): ?array
    {
        $calon = PesertaUjian::where('siswa_id', $siswa->id)
            ->where('status', 'belum_masuk')
            ->whereHas('sesi', fn ($sesi) => $sesi->where('status', 'berjalan')->where('jadwal_selesai', '>=', now()))
            ->whereExists(fn ($sebelumnya) => $sebelumnya->from('peserta_ujian as lain')
                ->whereColumn('lain.sesi_id', 'peserta_ujian.sesi_id')
                ->whereColumn('lain.siswa_id', 'peserta_ujian.siswa_id')
                ->whereColumn('lain.id', '<', 'peserta_ujian.id'))
            ->with('paket.mapel:id,nama')
            ->orderBy('id')
            ->get()
            ->first(fn (PesertaUjian $satu) => UjianBeruntun::untuk($satu)['lanjutan']);

        return $calon ? ['mapel' => $calon->paket->mapel->nama] : null;
    }
}
