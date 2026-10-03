<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Support\EksporSekolah;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Operator membawa data sekolahnya sendiri, biasanya sebelum berhenti
// berlangganan. Dulu tombol ini milik superadmin, dan dipindah karena PRD
// bagian 3 melarang superadmin menyentuh soal dan nilai.
//
// Berupa GET, jadi tetap jalan saat langganan habis dan layar operator
// hanya bisa dibaca.
class UnduhDataController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $sekolah = $request->user()->sekolah;
        $lembar = EksporSekolah::buat($sekolah);

        return response()->streamDownload(
            fn () => (new Xlsx($lembar))->save('php://output'),
            EksporSekolah::namaBerkas($sekolah),
            ['content-type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }
}
