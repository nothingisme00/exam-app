<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Jawaban;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Support\CatatanAudit;
use App\Support\KeadaanPeserta;
use App\Support\KumpulkanPeserta;
use App\Support\WewenangPengawas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PengawasController extends Controller
{
    public function pantau(Request $request, SesiUjian $sesi): JsonResponse
    {
        abort_unless(WewenangPengawas::bolehMemantau($request->user(), $sesi), 403);

        $peserta = KeadaanPeserta::daftar($sesi->peserta());

        return response()->json([
            'waktu_server' => now()->toIso8601String(),
            'sesi' => [
                'nama' => $sesi->nama,
                'ruangan' => $sesi->ruangan,
                'status' => $sesi->status,
                'token' => $sesi->token,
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
    public function izinkanMasukUlang(Request $request, PesertaUjian $peserta): JsonResponse
    {
        abort_unless(WewenangPengawas::bolehMemantau($request->user(), $peserta->sesi), 403);

        $isian = $request->validate([
            'sampai_jam_sesi' => ['sometimes', 'boolean'],
            'dari_rumah' => ['sometimes', 'boolean'],
        ]);

        if ($isian['dari_rumah'] ?? false) {
            return $this->izinkanDariRumah($request, $peserta);
        }

        $peserta->forceFill([
            'token_sesi' => null,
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

        if (! KeadaanPeserta::tidakHadir($peserta)) {
            return response()->json([
                'message' => 'Hanya siswa yang tidak dicentang hadir oleh pengawas yang bisa diizinkan dari rumah.',
            ], 422);
        }

        if ($peserta->sesi->status === 'ditutup') {
            return response()->json(['message' => 'Ujian di ruang ini sudah ditutup.'], 422);
        }

        $peserta->forceFill(['dari_rumah' => true, 'hadir' => true, 'sampai_jam_sesi' => false])->save();

        return response()->json(['status' => $peserta->status]);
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

    public function bukaKembali(Request $request, PesertaUjian $peserta): JsonResponse
    {
        abort_unless(WewenangPengawas::bolehBukaKembali($request->user(), $peserta), 403);

        $isian = $request->validate([
            'alasan' => ['required', Rule::in(WewenangPengawas::ALASAN)],
            'catatan' => ['required_if:alasan,lainnya', 'nullable', 'string', 'max:500'],
            'tambahan_menit' => ['required', 'integer', 'between:1,'.WewenangPengawas::BATAS_TAMBAHAN_MENIT],
        ], [
            'catatan.required_if' => 'Alasan lainnya wajib disertai catatan.',
            'tambahan_menit.required' => 'Isi tambahan waktunya dalam menit.',
            'tambahan_menit.between' => 'Tambahan waktu paling banyak '.WewenangPengawas::BATAS_TAMBAHAN_MENIT.' menit.',
        ]);

        DB::transaction(function () use ($request, $peserta, $isian) {
            $lama = $peserta->waktu_selesai;

            $peserta->bukaKembali()->create([
                'oleh_id' => $request->user()->id,
                'alasan' => $isian['alasan'],
                'catatan' => $isian['catatan'] ?? null,
                'tambahan_menit' => $isian['tambahan_menit'],
                // Salinan beku inilah yang membuat sengketa bisa diselesaikan.
                'jawaban_beku' => $this->bekukan($peserta),
                'waktu_selesai_lama' => $lama,
            ]);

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
                'waktu_selesai' => ($lama ?? now())->copy()->addMinutes($isian['tambahan_menit']),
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
                    'tambahan_menit' => $isian['tambahan_menit'],
                    'waktu_selesai_lama' => $lama?->toIso8601String(),
                ],
            );
        });

        return response()->json([
            'status' => $peserta->status,
            'waktu_selesai' => $peserta->waktu_selesai->toIso8601String(),
            'jumlah_buka_kembali' => $peserta->jumlah_buka_kembali,
        ]);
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
            ])
            ->all();
    }
}
