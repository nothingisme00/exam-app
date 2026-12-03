<?php

namespace App\Http\Requests\Pengawas;

use App\Enums\Peran;
use App\Http\Controllers\Pengawas\SesiController;
use App\Http\Requests\Isian;
use App\Support\WewenangPengawas;

// Pesan ke pengawas satu ruang atau semua ruang yang sedang dijaga, operator
// sekolah itu saja. Keputusan pemilik produk 3 Desember 2026.
class KirimPesanRequest extends Isian
{
    public function authorize(): bool
    {
        $orang = $this->user();
        $sesi = $this->route('sesi');

        abort_unless($sesi === null
            ? $orang->peran === Peran::Operator
            : WewenangPengawas::bolehBukaLagi($orang, $sesi), 403);

        $this->hentikan(match (true) {
            ! $orang->sekolah->pakaiPengawas() => back()->with('pesan', SesiController::PESAN_TANPA_PENGAWAS),
            $sesi?->status === 'ditutup' => back()->with('pesan', 'Ruang ini sudah ditutup. Pulihkan ruangnya dulu kalau pesannya masih perlu.'),
            default => null,
        });

        return true;
    }

    public function rules(): array
    {
        return [
            'isi' => ['required', 'string', 'max:200'],
        ];
    }
}
