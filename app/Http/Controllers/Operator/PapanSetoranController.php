<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\PeriodeSetoran;
use App\Models\TahunAjaran;
use App\Support\SetoranSoal;
use App\Support\TampilanSekolah;
use App\Support\TerapkanKetentuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

// Papan pantau pengumpulan soal. Daftar tagihannya dihitung dari target paket.
// Paket tanpa target tidak ditagih.
//
// Ketentuan satu jenis ujian ditulis di halaman ini dan berlaku untuk seluruh
// guru, yaitu tenggat setoran beserta target soal, soal dikerjakan siswa, dan
// durasi. Ketiga angka itu jadi nilai bawaan tiap paket yang dibuat guru,
// keputusan pemilik produk 5 Oktober 2026. Sejak 17 November 2026 operator
// ditanya saat menyimpan apakah angka barunya juga diterapkan ke paket yang
// sudah ada, lewat TerapkanKetentuan.
class PapanSetoranController extends Controller
{
    public function index(Request $request): Response
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);
        // Mapel yang belum ada paketnya ikut jadi baris Belum ada paket,
        // supaya persen setoran ikut menghitung guru yang belum membuat paket.
        $tagihan = $tahun ? [...SetoranSoal::tagihan($tahun), ...SetoranSoal::belumAdaPaket($tahun)] : [];

        // Semua ketentuan, bukan yang pertama saja. Tabelnya menyimpan satu
        // baris per jenis ujian, dan sekolah yang mengisi UTS dan UAS dulu
        // hanya melihat salah satunya.
        $periode = $tahun
            ? PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)
                ->orderBy('jenis_ujian')
                ->get()
                ->map(fn (PeriodeSetoran $satu) => [
                    'jenis_ujian' => $satu->jenis_ujian,
                    'tenggat' => $satu->tenggat->format('Y-m-d'),
                    'tenggat_terbaca' => $satu->tenggat->translatedFormat('j F Y'),
                    'sisa_hari' => (int) now()->startOfDay()->diffInDays($satu->tenggat, false),
                    'jumlah_soal_ditulis' => $satu->jumlah_soal_ditulis,
                    'jumlah_soal_dikerjakan' => $satu->jumlah_soal_dikerjakan,
                    'durasi_menit' => $satu->durasi_menit,
                    'durasi_per_tingkat' => $satu->durasi_per_tingkat,
                ])
                ->all()
            : [];

        return Inertia::render('Operator/PapanSetoran', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'periode' => $periode,
            'jenisUjian' => PaketUjian::JENIS_UJIAN,
            // Jenjang yang punya kelas tahun ini, untuk isian Beda per jenjang.
            'jenjang' => $tahun
                ? Kelas::where('tahun_ajaran_id', $tahun->id)->distinct()->orderBy('tingkat')->pluck('tingkat')
                    ->map(fn (int $tingkat) => ['tingkat' => $tingkat, 'nama' => PaketUjian::namaTingkat($tingkat)])
                    ->all()
                : [],
            // Untuk kartu "Terapkan juga ke 12 paket UAS yang sudah ada?".
            'paketLama' => $tahun ? TerapkanKetentuan::jumlahPerJenis($tahun->id) : [],
            // Angka di atas tabel dihitung di layar lewat ringkas di
            // resources/js/setoran.js, supaya ikut pilihan jenis ujian.
            'tagihan' => $tagihan,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        abort_if($tahun === null, 409, 'Belum ada tahun ajaran yang dipakai.');

        // Ketiga angkanya boleh kosong, artinya belum ditetapkan dan paket
        // lahir tanpa aturan seperti dulu. Aturan lte yang sama ada di
        // Operator\PaketUjianController::aturan, karena kedua layar menulis
        // kolom yang sama dan tidak boleh berbeda pendapat.
        $dikerjakan = ['nullable', 'integer', 'between:1,300'];

        if (filled($request->input('jumlah_soal_ditulis'))) {
            $dikerjakan[] = 'lte:jumlah_soal_ditulis';
        }

        $isian = $request->validate([
            'jenis_ujian' => ['required', Rule::in(PaketUjian::JENIS_UJIAN)],
            'tenggat' => ['required', 'date'],
            'jumlah_soal_ditulis' => ['nullable', 'integer', 'between:1,300'],
            'jumlah_soal_dikerjakan' => $dikerjakan,
            'durasi_menit' => ['nullable', 'integer', 'between:5,480'],
            // Kuncinya jenjang 7 sampai 13, sama dengan pilihan tingkat kelas.
            'durasi_per_tingkat' => ['nullable', 'array:7,8,9,10,11,12,13'],
            'durasi_per_tingkat.*' => ['nullable', 'integer', 'between:5,480'],
            'terapkan' => ['nullable', 'boolean'],
        ], [
            'tenggat.required' => 'Tetapkan tanggal batas pengumpulan soal.',
            'durasi_menit.between' => 'Durasi antara 5 sampai 480 menit.',
            'durasi_per_tingkat.*.between' => 'Durasi antara 5 sampai 480 menit.',
            'jumlah_soal_dikerjakan.lte' => 'Tidak boleh lebih dari target soal ditulis guru.',
        ], [
            'jenis_ujian' => 'jenis ujian',
            'tenggat' => 'tenggat',
            'jumlah_soal_ditulis' => 'target soal ditulis guru',
            'jumlah_soal_dikerjakan' => 'soal dikerjakan siswa',
            'durasi_menit' => 'durasi',
        ]);

        // Ditulis satu per satu, bukan dari seluruh isian, supaya isian yang
        // dikosongkan benar benar mencabut ketentuannya.
        $ketentuan = PeriodeSetoran::updateOrCreate(
            ['tahun_ajaran_id' => $tahun->id, 'jenis_ujian' => $isian['jenis_ujian']],
            [
                'tenggat' => $isian['tenggat'],
                'jumlah_soal_ditulis' => $isian['jumlah_soal_ditulis'] ?? null,
                'jumlah_soal_dikerjakan' => $isian['jumlah_soal_dikerjakan'] ?? null,
                'durasi_menit' => $isian['durasi_menit'] ?? null,
                // Jenjang yang dikosongkan ikut durasi umum, jadi dibuang.
                'durasi_per_tingkat' => array_map('intval', array_filter($isian['durasi_per_tingkat'] ?? [], 'filled')) ?: null,
            ],
        );

        if (! ($isian['terapkan'] ?? false)) {
            return back()->with('berhasil', 'Ketentuan tersimpan. Paket baru akan memakainya.');
        }

        $sebutan = TampilanSekolah::sebutan($request->user()->sekolah)[$isian['jenis_ujian']];
        $hasil = TerapkanKetentuan::terapkan($ketentuan, $sebutan);
        $kalimat = 'Ketentuan tersimpan. '.$hasil['diubah'].' paket ikut berubah.';

        // Kuning, supaya operator tahu ada guru yang harus menulis lagi.
        return $hasil['dikembalikan'] > 0
            ? back()->with('pesan', $kalimat.' '.$hasil['dikembalikan'].' paket dikembalikan ke guru karena soalnya belum cukup.')
            : back()->with('berhasil', $kalimat);
    }

    // Paket yang sudah mewarisi angkanya tidak ikut berubah, sama dengan
    // simpan. Yang hilang hanya tenggatnya di beranda dan kalender.
    public function hapus(Request $request, string $jenis): RedirectResponse
    {
        abort_unless(in_array($jenis, PaketUjian::JENIS_UJIAN, true), 404);

        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        abort_if($tahun === null, 409, 'Belum ada tahun ajaran yang dipakai.');

        PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)->where('jenis_ujian', $jenis)->delete();

        return back()->with('berhasil', 'Ketentuan dihapus. Guru belum bisa membuat paket baru untuk ujian ini.');
    }
}
