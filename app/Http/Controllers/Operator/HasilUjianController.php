<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use App\Support\HasilUjian;
use App\Support\HasilUjianExcel;
use App\Support\TampilanSekolah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        // Nama mapel ikut di judul lembar dan nama berkas kalau diunduh per mapel.
        $sebutan = trim(TampilanSekolah::sebutan($sekolah)[$jenis].' '.$leger['mapel']);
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

        ['hasil' => $hasil, 'jenjang' => $jenjang, 'semua' => $semua, 'mapel' => $mapel] = self::leger($request, $tahun, $jenis);
        $sebutan = trim(TampilanSekolah::sebutan($sekolah)[$jenis].' '.$mapel);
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
            'mapel' => $mapel,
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

    // Nilai seluruh sekolah, disaring mapel kalau ?mapel= punya paket di
    // jenis ujian ini, lalu jenjang kalau ?jenjang= ada di daftarnya. Yang
    // tidak ada dianggap semua, sama dengan tab jenjang daftar hadir.
    // Ringkasan disaring lewat jenjang paket, tabel kelas lewat jenjang
    // kelas. Dipakai unduh Excel dan halaman cetak. Mengembalikan hasil, nama
    // jenjang dan mapelnya, dan semua jenjang untuk tab halaman cetak.
    private static function leger(Request $request, TahunAjaran $tahun, string $jenis): array
    {
        $mapel = Mapel::where('sekolah_id', $tahun->sekolah_id)->find((int) $request->query('mapel'));
        $hasil = HasilUjian::untuk($tahun, $jenis, denganLeger: true, mapel: $mapel?->id);

        if ($mapel && $hasil['paket']->isEmpty()) {
            $mapel = null;
            $hasil = HasilUjian::untuk($tahun, $jenis, denganLeger: true);
        }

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

        return ['hasil' => $hasil, 'jenjang' => $jenjang, 'semua' => $semua, 'mapel' => $mapel?->nama];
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
