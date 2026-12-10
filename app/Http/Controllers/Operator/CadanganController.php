<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\PeriksaCadanganRequest;
use App\Http\Requests\Operator\UnduhCadanganRequest;
use App\Support\CadanganSekolah;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Menu Cadangan data, keputusan pemilik produk 10 Desember 2026. Sekolahnya
// selalu dari akun operator yang masuk, tidak pernah dari kiriman. Operator
// latihan simulasi 404 lewat SimulasiController::induk.
class CadanganController extends Controller
{
    private const KUNCI_SANDI = 'sandi_cadangan';

    public function index(Request $request): Response
    {
        $sekolah = SimulasiController::induk($request);
        $sebelum = CadanganSekolah::jalurSebelumPulih($sekolah);
        $periksa = CadanganSekolah::hasilPeriksa($sekolah);

        // Tanggal ditulis server, karena data bahasa Indonesia di Chrome lama
        // belum tentu ada.
        if ($periksa !== null && $periksa['dibuat_pada']) {
            $periksa['dibuat_pada'] = Carbon::parse($periksa['dibuat_pada'])->timezone(config('app.timezone'))->translatedFormat('j F Y, H:i');
        }

        return Inertia::render('Operator/Cadangan', [
            'periksa' => $periksa,
            'kosong' => CadanganSekolah::kosong($sekolah),
            'sebelumPulih' => File::exists($sebelum)
                ? Carbon::createFromTimestamp(File::lastModified($sebelum))->translatedFormat('j F Y, H:i')
                : null,
        ]);
    }

    // Di luar middleware langganan, karena sekolah yang langganannya habis
    // justru paling butuh datanya.
    public function unduh(UnduhCadanganRequest $request): BinaryFileResponse
    {
        set_time_limit(0);

        $sekolah = $request->sekolah;
        $nama = 'Cadangan '.$sekolah->nama.' '.now()->format('Y-m-d').'.zip';

        return response()
            ->download(CadanganSekolah::buat($sekolah, $request->validated('kata_sandi')), $nama, ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }

    // Kata sandinya disimpan terkunci di sesi sampai Pulihkan ditekan,
    // karena dipakai membuka berkas lagi dan mengunci cadangan sebelum
    // menimpa.
    public function periksa(PeriksaCadanganRequest $request): RedirectResponse
    {
        set_time_limit(0);

        $sandi = $request->validated('kata_sandi');
        $salah = CadanganSekolah::periksa($request->file('berkas'), $sandi, $request->sekolah);

        if ($salah !== null) {
            throw ValidationException::withMessages(['berkas' => $salah]);
        }

        $request->session()->put(self::KUNCI_SANDI, Crypt::encryptString($sandi));

        return back();
    }

    public function pulihkan(Request $request): RedirectResponse
    {
        set_time_limit(0);

        $sekolah = SimulasiController::induk($request);

        try {
            $sandi = Crypt::decryptString((string) $request->session()->get(self::KUNCI_SANDI));
        } catch (DecryptException) {
            $sandi = null;
        }

        $salah = CadanganSekolah::pulihkan($sekolah, $request->user(), $sandi);

        if ($salah !== null) {
            return back()->with('pesan', $salah);
        }

        $request->session()->forget(self::KUNCI_SANDI);

        return back()->with('berhasil', 'Data sekolah sudah dipulihkan.');
    }

    public function batal(Request $request): RedirectResponse
    {
        CadanganSekolah::batal(SimulasiController::induk($request));
        $request->session()->forget(self::KUNCI_SANDI);

        return back();
    }

    public function unduhSebelumPulih(Request $request): BinaryFileResponse
    {
        $sekolah = SimulasiController::induk($request);
        $jalur = CadanganSekolah::jalurSebelumPulih($sekolah);

        abort_unless(File::exists($jalur), 404);

        return response()->download($jalur, 'Cadangan sebelum pemulihan '.$sekolah->nama.'.zip', ['Content-Type' => 'application/zip']);
    }
}
