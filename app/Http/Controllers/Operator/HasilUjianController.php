<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\PaketUjian;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use App\Support\AnalisisButir;
use App\Support\HasilUjian;
use App\Support\HasilUjianExcel;
use App\Support\KoreksiEsai;
use App\Support\LaporanNilai;
use App\Support\RekapNilaiExcel;
use App\Support\SegelPaket;
use App\Support\TampilanSekolah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

// Menu Hasil ujian, keputusan pemilik produk 3 Desember 2026. Operator
// mengumpulkan nilai seluruh sekolah tanpa meminta guru satu per satu, dan
// melihat mapel mana yang belum lengkap beserta gurunya.
//
// Semuanya GET, jadi tetap jalan saat langganan habis dan layar operator
// hanya bisa dibaca. Sekolahnya selalu dari akun operator.
class HasilUjianController extends Controller
{
    public function index(Request $request): Response
    {
        $sekolah = $request->user()->sekolah;
        $tahun = TahunAjaran::aktif($sekolah->id);
        $jenisAda = $tahun ? HasilUjian::jenisAda($tahun) : [];
        $jenis = self::jenis($request, $jenisAda);
        $sebutan = TampilanSekolah::sebutan($sekolah);
        $hasil = $jenis ? HasilUjian::untuk($tahun, $jenis) : null;

        return Inertia::render('Operator/HasilUjian', [
            'adaTahunAjaran' => $tahun !== null,
            // Urut UTS lalu UAS untuk tombolnya, walaupun bawaannya yang terbaru.
            'jenis' => collect(PaketUjian::JENIS_UJIAN)
                ->intersect($jenisAda)
                ->map(fn (string $satu) => ['nilai' => $satu, 'nama' => $sebutan[$satu]])
                ->values(),
            'dipilih' => $jenis,
            'paket' => $hasil['paket'] ?? [],
            'jenjang' => $hasil['jenjang'] ?? [],
        ]);
    }

    public function unduh(Request $request): StreamedResponse|RedirectResponse
    {
        $sekolah = $request->user()->sekolah;
        $tahun = TahunAjaran::aktif($sekolah->id);
        $jenis = $tahun ? self::jenis($request, HasilUjian::jenisAda($tahun)) : null;

        if ($jenis === null) {
            return self::kosong();
        }

        // Sekolah besar berisi puluhan paket dan ribuan baris.
        set_time_limit(0);

        $leger = self::leger($request, $tahun, $jenis);
        $sebutan = TampilanSekolah::sebutan($sekolah)[$jenis];
        $lembar = HasilUjianExcel::buat($sekolah, $tahun, $sebutan, $leger['hasil']);

        return response()->streamDownload(
            fn () => (new Xlsx($lembar))->save('php://output'),
            HasilUjianExcel::namaBerkas($sekolah, $tahun, $sebutan, $leger['jenjang']),
            ['content-type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    // Laporan resmi berkop surat untuk dicetak atau disimpan sebagai PDF,
    // permintaan pemilik produk 3 Desember 2026. Satu kelas satu lembar,
    // tiap lembar berkop dengan dua logo seperti absen pengawas.
    public function cetak(Request $request): View|RedirectResponse
    {
        $sekolah = $request->user()->sekolah;
        $tahun = TahunAjaran::aktif($sekolah->id);
        $jenis = $tahun ? self::jenis($request, HasilUjian::jenisAda($tahun)) : null;

        if ($jenis === null) {
            return self::kosong();
        }

        set_time_limit(0);

        ['hasil' => $hasil, 'jenjang' => $jenjang, 'semua' => $semua] = self::leger($request, $tahun, $jenis);
        $sebutan = TampilanSekolah::sebutan($sekolah)[$jenis];
        $tampilan = TampilanSekolah::isi($sekolah);
        // Sekolah latihan sengaja tanpa logo, jadi kopnya nama dan logo
        // sekolah asli, sama dengan kartu ujian simulasi.
        $induk = $sekolah->adalahLatihan() ? Sekolah::findOrFail($sekolah->latihan_untuk_id) : $sekolah;
        $kop = TampilanSekolah::isi($induk);
        $judul = 'Hasil ujian '.($sekolah->adalahLatihan() ? 'simulasi ' : '').$sebutan.($jenjang ? ' '.$jenjang : '')
            .' Semester '.($tahun->semester === 1 ? 'Ganjil' : 'Genap').' '.str_replace('/', '-', $tahun->nama);

        return view('hasil-ujian', [
            'judul' => $judul,
            'sekolah' => $induk->nama,
            'alamat' => trim((string) $induk->alamat),
            'logo' => TampilanSekolah::alamatBerkas($kop['logo']),
            'logoKedua' => TampilanSekolah::alamatBerkas($kop['logo_kedua']),
            'ujian' => TampilanSekolah::namaLengkap($sekolah)[$jenis],
            'semester' => $tahun->semester === 1 ? 'Ganjil' : 'Genap',
            'tahunPelajaran' => $tahun->nama,
            'kelas' => $hasil['kelas']->map(fn (array $blok) => [...$blok, 'rata' => self::rata($blok)]),
            'arti' => HasilUjianExcel::SEL,
            // Tab jenjang di bilah atas yang tidak tercetak, pola cetak daftar hadir.
            'tab' => $semua->count() > 1
                ? [
                    ['nama' => 'Semua', 'alamat' => $request->fullUrlWithoutQuery('jenjang'), 'aktif' => $jenjang === null],
                    ...$semua->map(fn (array $satu) => [
                        'nama' => $satu['nama'],
                        'alamat' => $request->fullUrlWithQuery(['jenjang' => $satu['tingkat']]),
                        'aktif' => $jenjang === $satu['nama'],
                    ]),
                ]
                : [],
            'tempatTanggal' => trim(($tampilan['kota'] ? $tampilan['kota'].', ' : '').now()->translatedFormat('j F Y')),
        ]);
    }

    // Tombol Cetak dan Unduh di tiap baris mapel, sama persis dengan milik
    // guru, keputusan pemilik produk 7 Desember 2026. Operator boleh mencetak
    // sebelum nilainya lengkap, dan sebabnya ditulis di bilah atas yang tidak
    // tercetak.
    public function cetakPaket(Request $request, PaketUjian $paket): View|RedirectResponse
    {
        if ($tolak = self::belumDiujikan($request, $paket)) {
            return $tolak;
        }

        return view('laporan-nilai', LaporanNilai::halaman([self::laporan($request->user()->sekolah, $paket)]));
    }

    // Cetak semua mapel satu jenjang sekaligus, permintaan pemilik produk
    // 9 Desember 2026. Lembar tiap mapel sama persis dengan Cetak di barisnya,
    // termasuk yang belum lengkap. Yang belum diujikan dilewati.
    public function cetakMapel(Request $request): View|RedirectResponse
    {
        $pilihan = self::paketJenjang($request);

        if ($pilihan instanceof RedirectResponse) {
            return $pilihan;
        }

        ['sekolah' => $sekolah, 'paket' => $paket, 'judul' => $judul] = $pilihan;

        return view('laporan-nilai', LaporanNilai::halaman(
            $paket->map(fn (PaketUjian $satu) => self::laporan($sekolah, $satu))->all(),
            $judul,
        ));
    }

    // Zip berisi satu PDF per mapel, supaya tiap berkas bisa dikirim ke guru
    // mapelnya sendiri, keputusan pemilik produk 9 Desember 2026. Isinya sama
    // dengan Cetak semua mapel, hanya dipecah per mapel.
    public function unduhMapel(Request $request): BinaryFileResponse|RedirectResponse
    {
        $pilihan = self::paketJenjang($request);

        if ($pilihan instanceof RedirectResponse) {
            return $pilihan;
        }

        ['sekolah' => $sekolah, 'paket' => $paket, 'judul' => $judul] = $pilihan;
        $berkas = tempnam(sys_get_temp_dir(), 'nilai');
        $zip = new ZipArchive;
        $zip->open($berkas, ZipArchive::OVERWRITE);
        $dipakai = [];
        // Tanda yang ditolak nama berkas Windows dibuang.
        $bersih = fn (string $teks) => trim(preg_replace('/[\\\\\/:*?"<>|]+/', ' ', $teks));
        // Folder Umum, tiap jurusan, dan Agama, sama dengan tombol kategori di
        // Daftar mata pelajaran, keputusan pemilik produk 9 Desember 2026.
        // Hanya kalau kategorinya lebih dari satu, seperti tombol itu.
        $kategori = fn (PaketUjian $satu) => $satu->mapel->agama ? 'Agama' : ($satu->mapel->jurusan ?: 'Umum');
        $pakaiFolder = $paket->map($kategori)->unique()->count() > 1;

        foreach ($paket as $satu) {
            $nama = ($pakaiFolder ? $bersih($kategori($satu)).'/' : '').$bersih('Daftar nilai '.$satu->nama);
            $dipakai[$nama] = ($dipakai[$nama] ?? 0) + 1;
            $zip->addFromString($nama.($dipakai[$nama] > 1 ? ' ('.$dipakai[$nama].')' : '').'.pdf', LaporanNilai::pdf($sekolah, self::laporan($sekolah, $satu)));
        }

        $zip->close();

        return response()->download($berkas, $judul.'.zip', ['content-type' => 'application/zip'])->deleteFileAfterSend();
    }

    // Paket satu jenjang untuk Cetak semua mapel dan Unduh zip, tanpa yang
    // belum diujikan. Syarat dan urutannya sama dengan HasilUjian::untuk.
    private static function paketJenjang(Request $request): array|RedirectResponse
    {
        $sekolah = $request->user()->sekolah;
        $tahun = TahunAjaran::aktif($sekolah->id);
        $jenis = $tahun ? self::jenis($request, HasilUjian::jenisAda($tahun)) : null;
        $tingkat = (int) $request->query('jenjang');
        $nama = in_array($tingkat, range(7, 13), true) ? PaketUjian::namaTingkat($tingkat) : null;

        if ($jenis === null || $nama === null) {
            return self::kosong();
        }

        $paket = PaketUjian::where('sekolah_id', $sekolah->id)
            ->where('tahun_ajaran_id', $tahun->id)
            ->where('jenis_ujian', $jenis)
            ->whereIn('status', ['terkunci', 'selesai'])
            ->where('tingkat', $tingkat)
            ->with(['mapel:id,nama,jurusan,agama', 'pembuat:id,nama', 'tahunAjaran'])
            ->get();
        $tersegel = SegelPaket::tersegelBanyak($paket);
        $paket = $paket->reject(fn (PaketUjian $satu) => $tersegel->get($satu->id, false))
            ->sort(fn (PaketUjian $a, PaketUjian $b) => strnatcasecmp($a->mapel->nama, $b->mapel->nama) ?: strnatcasecmp($a->nama, $b->nama))
            ->values();

        if ($paket->isEmpty()) {
            return redirect('/operator/hasil?jenis='.$jenis)->with('pesan', 'Belum ada mapel '.$nama.' yang sudah diujikan.');
        }

        set_time_limit(0);

        $sebutan = TampilanSekolah::sebutan($sekolah)[$jenis];

        return [
            'sekolah' => $sekolah,
            'paket' => $paket,
            'judul' => 'Daftar nilai '.($sekolah->adalahLatihan() ? 'simulasi ' : '').$sebutan.' '.$nama
                .' Semester '.($tahun->semester === 1 ? 'Ganjil' : 'Genap').' '.str_replace('/', '-', $tahun->nama),
        ];
    }

    // Isi lembar satu paket beserta sebab nilainya belum lengkap, yang hanya
    // tampil di bilah atas yang tidak tercetak.
    private static function laporan(Sekolah $sekolah, PaketUjian $paket): array
    {
        $data = LaporanNilai::data($sekolah, $paket);
        $tertahan = $data['kelas']->flatten(1)->where('status', 'dikumpulkan')->whereNull('nilai')->count();

        return [
            ...$data,
            'catatan' => match (true) {
                KoreksiEsai::alasanBelumBisa($paket) !== null => 'Ujian belum selesai, nilai di lembar ini belum lengkap.',
                $tertahan > 0 => $tertahan.' siswa nilainya menunggu koreksi esai.',
                default => null,
            },
        ];
    }

    public function unduhPaket(Request $request, PaketUjian $paket): StreamedResponse|RedirectResponse
    {
        if ($tolak = self::belumDiujikan($request, $paket)) {
            return $tolak;
        }

        $lembar = RekapNilaiExcel::buat($paket, AnalisisButir::rekap($paket));

        return response()->streamDownload(
            fn () => (new Xlsx($lembar))->save('php://output'),
            RekapNilaiExcel::namaBerkas($paket),
            ['content-type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    // Yang dibaca hanya nilai, bukan isi soal, jadi paket tersegel cukup
    // ditolak tanpa catatan audit. Ulangan harian 404 seperti layar paket.
    private static function belumDiujikan(Request $request, PaketUjian $paket): ?RedirectResponse
    {
        PaketUjianController::pastikanBoleh($request, $paket);

        if (in_array($paket->status, ['terkunci', 'selesai'], true) && ! SegelPaket::tersegel($paket)) {
            return null;
        }

        return redirect('/operator/hasil')->with('pesan', 'Paket ini belum diujikan.');
    }

    // Nilai seluruh sekolah, disaring jenjang kalau ?jenjang= ada di
    // daftarnya. Yang tidak ada dianggap semua, sama dengan tab jenjang daftar
    // hadir. Ringkasan disaring lewat jenjang paket, tabel kelas lewat jenjang
    // kelas. Dipakai unduh Excel dan halaman cetak. Mengembalikan hasil, nama
    // jenjangnya, dan semua jenjang untuk tab halaman cetak.
    private static function leger(Request $request, TahunAjaran $tahun, string $jenis): array
    {
        $hasil = HasilUjian::untuk($tahun, $jenis, denganLeger: true);
        $semua = $hasil['jenjang'];
        $tingkat = (int) $request->query('jenjang');
        $jenjang = null;

        if ($semua->pluck('tingkat')->containsStrict($tingkat)) {
            $hasil = [
                'paket' => $hasil['paket']->where('tingkat', $tingkat)->values(),
                'jenjang' => $semua->where('tingkat', $tingkat)->values(),
                'kelas' => $hasil['kelas']->where('tingkat', $tingkat)->values(),
            ];
            $jenjang = PaketUjian::namaTingkat($tingkat);
        }

        return ['hasil' => $hasil, 'jenjang' => $jenjang, 'semua' => $semua];
    }

    // Rata rata tiap mapel dari sel bernilai angka saja, sama dengan rumus
    // AVERAGE di Excel yang melewati sel bertulisan.
    private static function rata(array $blok): array
    {
        return collect($blok['kolom'])->mapWithKeys(function (array $kolom) use ($blok) {
            $nilai = collect($blok['siswa'])->map(fn (array $siswa) => $siswa['sel'][$kolom['kunci']])
                ->where('teks', null)
                ->pluck('nilai')
                ->filter(fn ($angka) => $angka !== null);

            return [$kolom['kunci'] => $nilai->isEmpty() ? null : $nilai->avg()];
        })->all();
    }

    private static function kosong(): RedirectResponse
    {
        return redirect('/operator/hasil')->with('pesan', 'Belum ada ujian yang disetujui di tahun ajaran ini.');
    }

    // Jenis dari alamat kalau ada paketnya, selain itu jenis paket terbaru.
    private static function jenis(Request $request, array $jenisAda): ?string
    {
        $diminta = $request->query('jenis');

        return in_array($diminta, $jenisAda, true) ? $diminta : ($jenisAda[0] ?? null);
    }
}
