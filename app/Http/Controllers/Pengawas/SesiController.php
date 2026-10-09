<?php

namespace App\Http\Controllers\Pengawas;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Support\KeadaanPeserta;
use App\Support\TampilanSekolah;
use App\Support\TutupSesi;
use App\Support\WewenangPengawas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

// Pengawas bukan jenis akun melainkan penugasan, jadi halaman ini terbuka
// untuk staf manapun dan yang menyaring adalah penugasan pada sesinya.
class SesiController extends Controller
{
    // Tinggi lembar A4 yang tersisa untuk baris siswa sesudah kop, keterangan
    // ujian, kepala tabel, dan blok jumlah. Ditakar dengan mencetak ke PDF
    // lewat Chrome: ruang sampai 40 siswa muat selembar.
    private const RUANG_BARIS_MM = 200;

    // Operator melihat semua ruang yang ujian hari ini beserta angka keadaan
    // tiap ruang, supaya tidak perlu membuka papan pantau satu per satu.
    // Guru dan pengawas hanya melihat sesi yang dia awasi.
    public function index(Request $request): Response
    {
        $orang = $request->user();
        $operator = $orang->peran === Peran::Operator;

        $sesi = SesiUjian::whereHas('tahunAjaran', fn ($isi) => $isi->where('sekolah_id', $orang->sekolah_id))
            ->when(
                $operator,
                fn ($isi) => $isi->whereDate('jadwal_mulai', today()),
                fn ($isi) => $isi->where('pengawas_id', $orang->id)->whereDate('jadwal_mulai', '>=', now()->subDay()),
            )
            ->withCount('peserta')
            ->orderBy('jadwal_mulai')
            ->get();

        // Satu panggilan untuk semua ruang, lewat pintu yang sama dengan
        // papan pantau, supaya terputus di sini berarti terputus di sana.
        $semua = $operator
            ? KeadaanPeserta::daftar(PesertaUjian::whereIn('sesi_id', $sesi->pluck('id')))
            : collect();

        $ringkasan = $semua->groupBy('sesi_id')->map(fn ($baris) => $baris->countBy('keadaan')->all());

        return Inertia::render('Pengawas/Beranda', [
            'sesi' => $sesi->map(fn (SesiUjian $satu) => [
                'id' => $satu->id,
                'nama' => $satu->nama,
                'ruangan' => $satu->ruangan,
                'status' => $satu->status,
                'token' => $satu->token,
                'mulai' => $satu->jadwal_mulai->translatedFormat($operator ? 'H:i' : 'j F Y, H:i'),
                'selesai' => $satu->jadwal_selesai->translatedFormat('H:i'),
                'jumlah_peserta' => $satu->peserta_count,
                'ringkasan' => $ringkasan->get($satu->id, []),
            ]),
            'bisaCari' => $operator,
            'hariIni' => today()->translatedFormat('l, j F Y'),
            // Laporan pengawas untuk operator, yang memutuskan boleh tidaknya
            // mengerjakan dari rumah. Ruang yang ditutup tidak bisa ditolong.
            'tidakHadir' => $semua->where('tidak_hadir', true)->where('sesi_ditutup', false)->count(),
        ]);
    }

    // Semua siswa dari semua ruang hari ini dalam satu papan. Operator saja,
    // karena pengawas cukup memegang ruangnya sendiri.
    public function hariIni(Request $request): Response
    {
        $orang = $request->user();

        abort_unless($orang->peran === Peran::Operator, 403);

        $sesiHariIni = SesiUjian::whereHas('tahunAjaran', fn ($isi) => $isi->where('sekolah_id', $orang->sekolah_id))
            ->whereDate('jadwal_mulai', today());

        // Penyaringnya per sesi, bukan per nama ruangan, karena satu ruang
        // bisa dipakai dua sesi di hari yang sama.
        return Inertia::render('Pengawas/HariIni', [
            'hariIni' => today()->translatedFormat('l, j F Y'),
            'sesi' => (clone $sesiHariIni)->orderBy('jadwal_mulai')->get()
                ->map(fn (SesiUjian $satu) => [
                    'id' => $satu->id,
                    'nama' => $satu->ruangan.' · '.$satu->jadwal_mulai->format('H:i'),
                ]),
            'peserta' => KeadaanPeserta::daftar(
                PesertaUjian::whereIn('sesi_id', (clone $sesiHariIni)->select('id'))
            ),
            // Dari tombol Lihat di pita siswa tidak hadir di beranda.
            'hanyaTidakHadir' => $request->boolean('tidak-hadir'),
            'alasanBukaKembali' => WewenangPengawas::ALASAN,
        ]);
    }

    // Siswa yang datang ke meja panitia tidak perlu ditanya duduk di ruang
    // mana. Operator saja, karena pengawas cukup memegang ruangnya sendiri.
    public function cari(Request $request): Response
    {
        $orang = $request->user();

        abort_unless($orang->peran === Peran::Operator, 403);

        $cari = trim((string) $request->query('cari'));

        return Inertia::render('Pengawas/CariPeserta', [
            'cari' => $cari,
            'peserta' => mb_strlen($cari) < 2 ? [] : KeadaanPeserta::daftar(
                PesertaUjian::whereHas('sesi', fn ($sesi) => $sesi
                    ->whereDate('jadwal_mulai', '>=', now()->subDay())
                    ->whereHas('tahunAjaran', fn ($tahun) => $tahun->where('sekolah_id', $orang->sekolah_id)))
                    ->whereHas('siswa', fn ($siswa) => $siswa->where(fn ($isi) => $isi
                        ->where('nama', 'ilike', '%'.$cari.'%')
                        ->orWhere('identitas', 'like', $cari.'%')
                        ->orWhere('nomor_induk', 'like', $cari.'%')))
                    ->limit(20)
            ),
            'alasanBukaKembali' => WewenangPengawas::ALASAN,
        ]);
    }

    public function lihat(Request $request, SesiUjian $sesi): Response
    {
        $orang = $request->user();

        abort_unless(WewenangPengawas::bolehMemantau($orang, $sesi), 403);

        return Inertia::render('Pengawas/PapanPantau', [
            'sesi' => [
                'id' => $sesi->id,
                'nama' => $sesi->nama,
                'ruangan' => $sesi->ruangan,
                'status' => $sesi->status,
                'token' => $sesi->token,
                'mulai' => $sesi->jadwal_mulai->translatedFormat('j F Y, H:i'),
                // Kartu token cukup menyebut jamnya. Tanggal lengkap patah di
                // tengah frasa di kolom kiri yang sempit.
                'jam_mulai' => $sesi->jadwal_mulai->format('H:i'),
                'selesai' => $sesi->jadwal_selesai->translatedFormat('H:i'),
            ],
            // Tanpa status sesi, karena layar menyegarkan statusnya sendiri.
            'bisaBukaLagi' => WewenangPengawas::bolehBukaLagi($orang, $sesi),
            'alasanBukaKembali' => WewenangPengawas::ALASAN,
        ]);
    }

    // Pengawas membuka lewat daftar hadir di papan pantau. Operator juga boleh
    // membuka langsung dari beranda tanpa daftar hadir, dan membuka lagi ruang
    // yang sudah ditutup, keputusan pemilik produk 9 Oktober 2026.
    public function buka(Request $request, SesiUjian $sesi): RedirectResponse
    {
        $orang = $request->user();

        abort_unless(WewenangPengawas::bolehMemantau($orang, $sesi), 403);

        $bukaLagi = $sesi->status === 'ditutup';

        abort_if($bukaLagi && ! WewenangPengawas::bolehBukaLagi($orang, $sesi), 403);

        // Token ditulis di papan tulis, jadi sekali terbit tidak boleh berubah.
        // Pengawas yang masih mencentang saat operator membuka dari kantor
        // wajib tahu centangnya tidak dipakai.
        if ($sesi->token !== null) {
            return back()->with('pesan', 'Ruang ini sudah dibuka lebih dulu. Centang daftar hadir Anda tidak dipakai.');
        }

        // Daftar hadir hanya diisi saat pertama kali dibuka. Ruang yang dibuka
        // lagi memakai daftar lama, supaya siswa yang tidak datang tetap tidak
        // bisa masuk lewat token baru. Yang terlambat ditandai dari papan
        // pantau, dan siswa yang sudah mulai tidak disentuh.
        $tidakHadir = array_map('intval', (array) $request->input('tidak_hadir', []));

        DB::transaction(function () use ($sesi, $tidakHadir, $bukaLagi) {
            if (! $bukaLagi) {
                $belumMasuk = fn () => $sesi->peserta()->where('status', 'belum_masuk');

                $belumMasuk()->whereNotIn('id', $tidakHadir)->update(['hadir' => true]);
                $belumMasuk()->whereIn('id', $tidakHadir)->update(['hadir' => false]);
            }

            $sesi->forceFill([
                'status' => 'berjalan',
                'token' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
                'token_dibuka_pada' => now(),
            ])->save();
        });

        return back()->with('berhasil', $bukaLagi
            ? 'Sesi dibuka lagi. Tulis token barunya di papan tulis.'
            : 'Sesi dibuka. Tulis tokennya di papan tulis.');
    }

    // Satu aksi untuk membuat dan mengganti link pengawas. Pengawas lama
    // langsung kehilangan akses karena bukan lagi pengawas sesi ini. Sengaja
    // di kelompok /pengawas, bukan /operator, karena link sering dibuat pada
    // pagi ujian dan tidak boleh ikut terkunci saat langganan habis.
    public function link(Request $request, SesiUjian $sesi): RedirectResponse
    {
        $orang = $request->user();

        abort_unless($orang->peran === Peran::Operator && WewenangPengawas::bolehMemantau($orang, $sesi), 403);

        $mengganti = $sesi->kunci_pengawas !== null;

        $sesi->forceFill([
            'kunci_pengawas' => Str::random(32),
            'perangkat_pengawas' => null,
            'pengawas_id' => null,
        ])->save();

        return back()->with('berhasil', $mengganti
            ? 'Link baru siap disalin. Link lama sudah tidak berlaku.'
            : 'Link pengawas siap disalin.');
    }

    // Daftar hadir kertas yang ditandatangani siswa dan pengawas lalu
    // diarsipkan. Wewenangnya sama dengan papan pantau. Sebelum sesi dibuka,
    // kolom kehadiran dibiarkan kosong untuk diisi tangan.
    public function daftarHadir(Request $request, SesiUjian $sesi): View
    {
        abort_unless(WewenangPengawas::bolehMemantau($request->user(), $sesi), 403);

        $dibuka = $sesi->status !== 'terjadwal';

        $semua = $sesi->peserta()
            ->with([
                'siswa:id,nama,identitas',
                'siswa.kelas' => fn ($kelas) => $kelas->where('tahun_ajaran_id', $sesi->tahun_ajaran_id),
                'paket:id,mapel_id',
                'paket.mapel:id,nama',
            ])
            ->get();

        $peserta = $semua
            ->map(fn (PesertaUjian $satu) => [
                'identitas' => $satu->siswa->identitas,
                'nama' => $satu->siswa->nama,
                'kelas' => $satu->siswa->kelas->first()?->nama ?? '',
                'tidak_hadir' => $dibuka && ! $satu->hadir,
                'dari_rumah' => $satu->dari_rumah,
            ])
            ->sortBy([['kelas', 'asc'], ['nama', 'asc']])
            ->values();

        $hadir = $dibuka ? $peserta->where('tidak_hadir', false)->count() : null;

        return view('daftar-hadir', [
            'sekolah' => $request->user()->sekolah->nama,
            'logo' => TampilanSekolah::merek($request->user()->sekolah)['logo'],
            'sesi' => $sesi,
            // Satu ruang boleh berisi beberapa paket, jadi mapelnya bisa lebih
            // dari satu.
            'mapel' => $semua->pluck('paket.mapel.nama')->unique()->sort()->join(', '),
            'nomorSesi' => $this->nomorSesi($sesi),
            'peserta' => $peserta,
            'jumlah' => $peserta->count(),
            'hadir' => $hadir,
            'tidakHadir' => $dibuka ? $peserta->count() - $hadir : null,
            'pengawas' => $sesi->pengawas?->nama,
            // Baris dibagi rata supaya satu ruang muat selembar A4. Di bawah
            // 5 mm tanda tangan tidak muat lagi, jadi ruang yang lebih besar
            // lanjut ke lembar kedua.
            'tinggiBaris' => max(5, min(9, floor(self::RUANG_BARIS_MM / max(1, $peserta->count()) * 10) / 10)),
        ]);
    }

    // Semua ruang yang mulai pukul 07:30 jadi Sesi 1, yang mulai 10:00 jadi
    // Sesi 2. Satu tahun ajaran hanya milik satu sekolah.
    private function nomorSesi(SesiUjian $sesi): int
    {
        return SesiUjian::where('tahun_ajaran_id', $sesi->tahun_ajaran_id)
            ->whereDate('jadwal_mulai', $sesi->jadwal_mulai)
            ->where('jadwal_mulai', '<', $sesi->jadwal_mulai)
            ->distinct()
            ->count('jadwal_mulai') + 1;
    }

    public function tutup(Request $request, SesiUjian $sesi): RedirectResponse
    {
        $orang = $request->user();

        abort_unless(WewenangPengawas::bolehMemantau($orang, $sesi), 403);

        $tertahan = TutupSesi::tutup($sesi);

        // Pengawas dari link kehilangan papan pantau begitu ruangnya ditutup,
        // jadi diantar ke halaman linknya yang menulis sesi sudah selesai.
        // Kalau operator membuka lagi ruangnya, link yang sama membawanya
        // kembali.
        if ($orang->peran === Peran::Pengawas) {
            return redirect('/pengawas/masuk/'.$sesi->kunci_pengawas);
        }

        return back()->with('berhasil', $tertahan->isEmpty()
            ? 'Sesi ditutup. Token sudah tidak berlaku.'
            : 'Sesi ditutup. '.$tertahan->count().' siswa yang waktunya habis ikut dikumpulkan.');
    }
}
