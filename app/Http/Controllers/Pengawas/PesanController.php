<?php

namespace App\Http\Controllers\Pengawas;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengawas\BacaPesanRequest;
use App\Http\Requests\Pengawas\KirimPesanRequest;
use App\Models\Pengguna;
use App\Models\PesanPengawas;
use App\Models\SesiUjian;
use App\Support\NotifikasiPengawas;
use App\Support\UrutKelas;
use App\Support\WewenangPengawas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

// Pesan operator ke pengawas, keputusan pemilik produk 3 Desember 2026. Satu
// arah dengan tanda dibaca: pengawas menekan Mengerti, operator melihat ruang
// mana yang sudah membaca. Pesan sampai lewat tanya papan pantau yang sudah
// berjalan tiap 5 detik, jadi alamat API tetap tujuh, dan lewat notifikasi HP
// kalau pengawas sedang membuka aplikasi lain.
class PesanController extends Controller
{
    // Semua ruang berarti ruang yang sedang dijaga sekarang: sudah dibuka,
    // atau belum dibuka tetapi pengawasnya sudah bisa memegangnya. Ruang siang
    // tidak ikut, karena pengawasnya berganti dan pesan pagi sudah basi.
    // Ruang ulangan harian dijaga gurunya sendiri.
    public static function ruangDijaga(int $sekolahId): Builder
    {
        return SesiUjian::query()
            ->whereHas('tahunAjaran', fn ($isi) => $isi->where('sekolah_id', $sekolahId))
            ->whereBetween('jadwal_mulai', [today(), today()->addDay()])
            ->bukanUlangan()
            ->where(fn ($isi) => $isi->where('status', 'berjalan')->orWhere(fn ($terjadwal) => $terjadwal
                ->where('status', 'terjadwal')
                ->where('jadwal_mulai', '<=', now()->addMinutes(WewenangPengawas::JEDA_SEBELUM_MULAI_MENIT))
                ->where('jadwal_selesai', '>', now())));
    }

    public function kirimRuang(KirimPesanRequest $request, SesiUjian $sesi): RedirectResponse
    {
        $this->kirim($request, collect([$sesi]));

        return back()->with('berhasil', 'Pesan terkirim ke '.$sesi->ruangan.'.');
    }

    public function kirimSemua(KirimPesanRequest $request): RedirectResponse
    {
        $sesi = self::ruangDijaga($request->user()->sekolah_id)->get();

        if ($sesi->isEmpty()) {
            return back()->with('pesan', 'Belum ada ruang yang sedang dijaga. Kirim ke satu ruang lewat tabel.');
        }

        $this->kirim($request, $sesi);

        return back()->with('berhasil', 'Pesan terkirim ke '.$sesi->count().' ruang.');
    }

    // Mengerti menandai pesan sampai yang terakhir tampil di kartu, supaya
    // pesan yang tiba selagi kartunya terbuka tidak ikut tertandai.
    public function baca(BacaPesanRequest $request, SesiUjian $sesi): Response
    {
        $sesi->pesan()
            ->whereNull('dibaca_pada')
            ->where('id', '<=', $request->validated('sampai'))
            ->update(['dibaca_pada' => now(), 'dibaca_oleh_id' => $request->user()->id]);

        return response()->noContent();
    }

    // Ikut di tiap tanya papan pantau, ringkas maupun lengkap. Operator yang
    // membuka papan pantau dari kantor bukan penerima, jadi tanpa query.
    public static function belumDibaca(Pengguna $orang, SesiUjian $sesi): array
    {
        if ($orang->peran === Peran::Operator) {
            return [];
        }

        return $sesi->pesan()->whereNull('dibaca_pada')->orderBy('id')->get(['id', 'isi', 'created_at'])
            ->map(fn (PesanPengawas $satu) => [
                'id' => $satu->id,
                'isi' => $satu->isi,
                'jam' => $satu->created_at->format('H:i'),
            ])
            ->all();
    }

    // Pesan hari ini di beranda Pengawasan operator, terbaru di atas. Kiriman
    // ke semua ruang jadi satu butir berisi jumlah ruang yang sudah membaca.
    public static function riwayat(int $sekolahId): array
    {
        return PesanPengawas::query()
            ->whereIn('sesi_id', SesiUjian::query()->select('id')
                ->whereHas('tahunAjaran', fn ($isi) => $isi->where('sekolah_id', $sekolahId))
                ->whereBetween('jadwal_mulai', [today(), today()->addDay()]))
            ->with(['sesi:id,ruangan', 'pembaca:id,nama'])
            ->orderByDesc('id')
            ->get()
            ->groupBy('kelompok')
            ->map(function (Collection $baris) {
                $pertama = $baris->first();
                $satuRuang = $baris->count() === 1;

                return [
                    'kelompok' => $pertama->kelompok,
                    'isi' => $pertama->isi,
                    'jam' => $pertama->created_at->format('H:i'),
                    'tujuan' => $satuRuang ? $pertama->sesi->ruangan : $baris->count().' ruang',
                    'jumlah' => $baris->count(),
                    'dibaca' => $baris->whereNotNull('dibaca_pada')->count(),
                    'belum' => $baris->whereNull('dibaca_pada')
                        ->map(fn (PesanPengawas $satu) => $satu->sesi->ruangan)
                        ->unique()
                        ->sort(UrutKelas::banding(...))
                        ->values()
                        ->all(),
                    'dibaca_oleh' => $satuRuang ? $pertama->pembaca?->nama : null,
                    'dibaca_jam' => $satuRuang ? $pertama->dibaca_pada?->format('H:i') : null,
                ];
            })
            ->values()
            ->all();
    }

    private function kirim(KirimPesanRequest $request, Collection $sesi): void
    {
        $isi = $request->validated('isi');
        $kelompok = (string) Str::uuid();
        $sekarang = now();

        PesanPengawas::insert($sesi->map(fn (SesiUjian $satu) => [
            'sesi_id' => $satu->id,
            'pengirim_id' => $request->user()->id,
            'kelompok' => $kelompok,
            'isi' => $isi,
            'created_at' => $sekarang,
        ])->all());

        defer(fn () => $sesi->each(fn (SesiUjian $satu) => NotifikasiPengawas::kirimPesan($satu, $isi)));
    }
}
