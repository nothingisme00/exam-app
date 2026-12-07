<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pengawas\PesanController;
use App\Http\Controllers\Pengawas\SesiController;
use App\Http\Middleware\PesertaUjianAktif;
use App\Http\Requests\Pengawas\BukaKembaliRequest;
use App\Http\Requests\Pengawas\IzinkanMasukRequest;
use App\Models\Jawaban;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Support\BukaRuang;
use App\Support\CatatanAudit;
use App\Support\KeadaanPeserta;
use App\Support\KumpulkanPeserta;
use App\Support\UjianBeruntun;
use App\Support\WewenangPengawas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengawasController extends Controller
{
    public function pantau(Request $request, SesiUjian $sesi): JsonResponse
    {
        abort_unless(WewenangPengawas::bolehMemantau($request->user(), $sesi), 403);

        // Sekolah tanpa pengawas: papan operator ikut membuka ruang yang
        // waktunya tiba kalau penjadwal mati, dan penandanya langsung berubah.
        // Status dibaca dulu, jadi papan yang ruangnya sudah dibuka atau milik
        // sekolah yang memakai pengawas tidak bertambah query.
        if ($sesi->status === 'terjadwal' && ! $request->user()->sekolah->pakaiPengawas()
            && BukaRuang::bukaSendiri(sesiId: $sesi->id)) {
            $sesi->refresh();
        }

        // Pesan operator yang belum dibaca ikut di kedua tanya, supaya kartunya
        // muncul dalam satu putaran tanpa alamat baru. 3 Desember 2026.
        $pesan = PesanController::belumDibaca($request->user(), $sesi);

        if ($request->boolean('ringkas')) {
            return response()->json(['penanda' => KeadaanPeserta::penanda($sesi), 'pesan' => $pesan]);
        }

        $peserta = KeadaanPeserta::daftar($sesi->peserta(), denganAbsen: true);

        return response()->json([
            'penanda' => KeadaanPeserta::penanda($sesi),
            'pesan' => $pesan,
            'waktu_server' => now()->toIso8601String(),
            'sesi' => [
                'nama' => $sesi->nama,
                'ruangan' => $sesi->ruangan,
                'status' => $sesi->status,
                'token' => $sesi->token,
                'tutup_mulai' => SesiController::jamTutup($request->user(), $sesi),
            ],
            'ringkasan' => collect(KeadaanPeserta::URUTAN)->keys()
                ->mapWithKeys(fn (string $nama) => [
                    $nama => $peserta->where('keadaan', $nama)->count(),
                ])->all(),
            'peserta' => $peserta,
        ]);
    }

    // Pengawas menjamin siswa ini boleh masuk sekarang dari perangkat yang
    // dia pegang. Dipakai untuk HP yang rusak, dan juga sebagai Tandai hadir
    // untuk siswa yang terlambat atau ditambahkan sesudah sesi dibuka.
    //
    // Saat menandai hadir siswa terlambat, pengawas memilih waktu sampai jam
    // selesai sesi atau waktu penuh. Pilihan itu hanya berlaku untuk siswa
    // yang belum mulai. Waktu siswa yang sudah mengerjakan tidak pernah
    // diubah dari sini.
    public function izinkanMasukUlang(IzinkanMasukRequest $request, PesertaUjian $peserta): JsonResponse
    {
        $isian = $request->validated();

        if ($isian['dari_rumah'] ?? false) {
            return $this->izinkanDariRumah($request, $peserta);
        }

        // Siswa tidak bisa masuk ke ruang yang ditutup. Izin di sana hanya
        // mencabut token HP yang masih mengerjakan sampai HP itu tidak bisa
        // mengirim lagi, atau menandai hadir siswa yang lalu ikut masuk begitu
        // operator membuka lagi ruangnya. Tombolnya memang tidak digambar.
        if ($peserta->sesi->status === 'ditutup') {
            return response()->json(['message' => 'Ruang ini sudah ditutup. Minta operator membukanya lagi.'], 422);
        }

        if ($tolak = $this->sesudahJamRuang($peserta)) {
            return $tolak;
        }

        // Siswa dari rumah yang terkunci karena keluar halaman tidak terlihat
        // pengawas ruang, jadi yang membukanya operator, sama dengan yang
        // memberi izinnya.
        if ($peserta->dari_rumah && $peserta->terkunci) {
            abort_unless(WewenangPengawas::bolehIzinkanDariRumah($request->user(), $peserta->sesi), 403);
        }

        // Juga tombol Izinkan lanjut untuk siswa yang terkunci. HP-nya
        // menerima token_salah lalu masuk lagi sendiri lewat token ruang.
        $peserta->forceFill([
            'token_sesi' => null,
            'terkunci' => false,
            'hadir' => true,
            ...($peserta->status === 'belum_masuk'
                ? ['sampai_jam_sesi' => (bool) ($isian['sampai_jam_sesi'] ?? false)]
                : []),
        ])->save();

        return response()->json(['status' => $peserta->status]);
    }

    // Siswa yang sakit atau berhalangan, keputusan pemilik produk 5 Oktober
    // 2026. Menumpang alamat ini karena artinya sama, yaitu menjamin siswa ini
    // boleh masuk sekarang, jadi alamat API tetap tujuh. Siswanya tetap di
    // ruang ini dengan paket yang sama, dan waktunya selalu penuh.
    //
    // Yang pertama tahu kursinya kosong adalah pengawas, jadi hanya siswa yang
    // tidak dicentang di daftar hadir yang bisa diizinkan.
    private function izinkanDariRumah(Request $request, PesertaUjian $peserta): JsonResponse
    {
        abort_unless(WewenangPengawas::bolehIzinkanDariRumah($request->user(), $peserta->sesi), 403);

        // Siswa yang terlanjur dicentang hadir tetap boleh, selama belum masuk,
        // karena centang tidak bisa dihapus sesudah ruang dibuka. Keputusan
        // pemilik produk 3 Desember 2026.
        if ($peserta->sesi->status === 'terjadwal' || $peserta->status !== 'belum_masuk') {
            return response()->json([
                'message' => 'Hanya siswa yang belum masuk di ruang yang sudah dibuka yang bisa diizinkan dari rumah.',
            ], 422);
        }

        if ($peserta->sesi->status === 'ditutup') {
            return response()->json(['message' => 'Ujian di ruang ini sudah ditutup.'], 422);
        }

        if ($tolak = $this->sesudahJamRuang($peserta)) {
            return $tolak;
        }

        $peserta->forceFill(['dari_rumah' => true, 'hadir' => true, 'sampai_jam_sesi' => false])->save();

        return response()->json(['status' => $peserta->status]);
    }

    // Siswa yang belum mulai ditahan jam ruang, jadi hadir sesudah jam itu
    // tidak berguna dan membuat daftar hadir menulis Hadir padahal siswanya
    // tidak mengerjakan. Untuk dia jadwal susulan, PRD 7.4, keputusan pemilik
    // produk 21 November 2026.
    private function sesudahJamRuang(PesertaUjian $peserta): ?JsonResponse
    {
        if ($peserta->status !== 'belum_masuk' || PesertaUjianAktif::masihBisaMulai($peserta->sesi)) {
            return null;
        }

        return response()->json(['message' => 'Jam ujian ruang ini sudah selesai. Siswa ini ikut jadwal susulan.'], 422);
    }

    // Siswa yang sudah selesai menjawab tapi terlempar dari halaman ujian
    // cukup bilang ke pengawas, tidak perlu masuk lagi hanya untuk menekan
    // Kumpulkan. Jawaban yang belum sempat terkirim dari perangkatnya tidak
    // ikut, dan layar pengawas menyebut jumlah yang sudah tersimpan sebelum
    // tombolnya ditekan.
    public function kumpulkan(Request $request, PesertaUjian $peserta): JsonResponse
    {
        abort_unless(WewenangPengawas::bolehMengumpulkan($request->user(), $peserta), 403);

        if ($peserta->status === 'belum_masuk') {
            return response()->json(['message' => 'Siswa ini belum mulai mengerjakan.'], 422);
        }

        KumpulkanPeserta::tutup($peserta, $request->user());

        return response()->json(['status' => $peserta->status]);
    }

    public function bukaKembali(BukaKembaliRequest $request, PesertaUjian $peserta): JsonResponse
    {
        $isian = $request->validated();

        // Operator boleh membuang jawaban lebih awal. Sesudahnya siswa yang
        // dibuka kembali mengulang tanpa jawaban di server, dan nilainya
        // dihitung ulang dari kosong. Audit 12 Oktober 2026.
        if ($peserta->paket->jawaban_dibuang_pada !== null) {
            return response()->json(['message' => 'Jawaban ujian ini sudah dibuang, jadi tidak bisa dibuka kembali.'], 422);
        }

        // Dibaca ulang dengan kunci baris lalu diperiksa lagi di dalamnya. Dua
        // ketukan yang bertabrakan di wifi lambat dulu sama sama lolos, membuat
        // dua catatan, dan jumlah buka kembali hanya naik satu, jadi batas dua
        // kali bisa terlewati. Audit 21 November 2026.
        return DB::transaction(function () use ($request, $peserta, $isian) {
            $peserta = PesertaUjian::whereKey($peserta->id)->lockForUpdate()->firstOrFail();

            abort_unless(WewenangPengawas::bolehBukaKembali($request->user(), $peserta), 403);

            $menit = KeadaanPeserta::menitBukaKembali($peserta);

            if ($menit === null) {
                return response()->json(['message' => 'Siswa ini masih mengerjakan.'], 422);
            }

            // HP hanya memegang satu ujian, jadi ujian lain siswa ini di jadwal
            // susulan yang sama dikumpulkan dulu. Lihat UjianBeruntun.
            if (UjianBeruntun::adaYangDikerjakan($peserta)) {
                return response()->json(['message' => 'Siswa ini sedang mengerjakan ujian lain di ruang ini. Tunggu sampai dikumpulkan.'], 422);
            }

            // Ruang yang sudah ditutup ikut dibuka lagi, keputusan pemilik
            // produk 9 Oktober 2026. Tanpa itu siswanya tidak bisa masuk, dan
            // tertahan tanpa nilai kalau operator lupa menekan Buka lagi. Hanya
            // operator yang sampai ke sini untuk ruang yang ditutup, lewat
            // WewenangPengawas.
            $bukaRuang = $peserta->sesi->status === 'ditutup';
            $lama = $peserta->waktu_selesai;

            $peserta->bukaKembali()->create([
                'oleh_id' => $request->user()->id,
                'alasan' => $isian['alasan'],
                'catatan' => $isian['catatan'] ?? null,
                'tambahan_menit' => $menit,
                // Salinan beku inilah yang membuat sengketa bisa diselesaikan.
                'jawaban_beku' => $this->bekukan($peserta),
                'waktu_selesai_lama' => $lama,
            ]);

            // Jawaban esainya bisa berubah, jadi skor dari guru dikosongkan
            // dan dinilai ulang sesudah ruangnya ditutup lagi. Skor lamanya
            // tetap ada di salinan beku di atas.
            $peserta->jawaban()
                ->whereIn('soal_id', $peserta->paket->soal()->where('jenis', 'esai')->select('soal.id'))
                ->update(['skor' => null]);

            // Nilai yang sudah dirilis tidak ditimpa begitu saja. Nilai lama
            // disimpan di jejak audit beserta tanggalnya, lalu penanda dirilis
            // dimatikan supaya siswa tidak melihat nilai yang sudah basi.
            if ($peserta->dirilis) {
                CatatanAudit::catat(
                    $request,
                    'ubah_nilai',
                    'peserta_ujian',
                    $peserta->id,
                    $peserta->paket->sekolah_id,
                    [
                        'sebab' => 'revisi_setelah_buka_kembali',
                        'nilai_lama' => $peserta->nilai,
                        'skor_lama' => $peserta->skor,
                    ],
                );
            }

            $peserta->forceFill([
                'status' => 'mengerjakan',
                'dikumpulkan_pada' => null,
                'dikumpulkan_oleh_id' => null,
                'dirilis' => false,
                'nilai' => null,
                // Token baru wajib supaya perangkat lama yang mungkin masih
                // terbuka di tempat lain tidak ikut hidup kembali.
                'token_sesi' => null,
                'terkunci' => false,
                'waktu_selesai' => now()->addMinutes($menit),
                // Sisa waktu dihitung dari kabar terakhir, jadi kabarnya
                // dipindah ke saat dibuka. Tanpa itu membuka sekali lagi
                // sebelum siswanya sempat masuk menghitung ulang dari jam
                // HP-nya mati, dan menitnya bertambah tiap tombol ditekan.
                'terakhir_sinkron' => now(),
                'jumlah_buka_kembali' => $peserta->jumlah_buka_kembali + 1,
            ])->save();

            CatatanAudit::catat(
                $request,
                'buka_kembali',
                'peserta_ujian',
                $peserta->id,
                $peserta->paket->sekolah_id,
                [
                    'alasan' => $isian['alasan'],
                    'tambahan_menit' => $menit,
                    'waktu_selesai_lama' => $lama?->toIso8601String(),
                ],
            );

            if ($bukaRuang) {
                BukaRuang::buka($peserta->sesi);
            }

            return response()->json([
                'status' => $peserta->status,
                'waktu_selesai' => $peserta->waktu_selesai->toIso8601String(),
                'jumlah_buka_kembali' => $peserta->jumlah_buka_kembali,
                // Disebutkan operator ke siswanya, karena layar Cari peserta
                // tidak menampilkan token ruang.
                'token' => $bukaRuang ? $peserta->sesi->refresh()->token : null,
            ]);
        });
    }

    private function bekukan(PesertaUjian $peserta): array
    {
        return $peserta->jawaban()->get()
            ->map(fn (Jawaban $satu) => [
                'soal_id' => $satu->soal_id,
                'pilihan_ids' => $satu->pilihan_ids,
                'teks' => $satu->teks,
                'ragu' => $satu->ragu,
                'versi_lokal' => $satu->versi_lokal,
                'skor' => $satu->skor === null ? null : (float) $satu->skor,
            ])
            ->all();
    }
}
