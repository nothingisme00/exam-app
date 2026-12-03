<?php

namespace App\Http\Controllers\Pengawas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengawas\PindahRuangRequest;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Support\PindahRuang;
use App\Support\WewenangPengawas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Tombol Pindah ruang di lembar Bantu, 3 Desember 2026. Di kelompok /pengawas,
// bukan /api, supaya alamat API ujian tetap tujuh dan tetap jalan saat
// langganan habis.
class PindahRuangController extends Controller
{
    public function pilihan(Request $request, PesertaUjian $peserta): JsonResponse
    {
        abort_unless(WewenangPengawas::bolehBukaLagi($request->user(), $peserta->sesi), 403);

        return response()->json(['ruang' => PindahRuang::pilihan($peserta)]);
    }

    public function pindah(PindahRuangRequest $request, PesertaUjian $peserta): JsonResponse
    {
        $tujuan = SesiUjian::find($request->integer('sesi_id'));

        abort_unless($tujuan && WewenangPengawas::bolehBukaLagi($request->user(), $tujuan), 404);

        $alasan = PindahRuang::pindah($peserta, $tujuan);

        if ($alasan !== null) {
            return response()->json(['message' => $alasan], 422);
        }

        return response()->json(['ruangan' => $tujuan->ruangan]);
    }
}
