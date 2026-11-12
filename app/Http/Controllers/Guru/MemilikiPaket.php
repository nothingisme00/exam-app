<?php

namespace App\Http\Controllers\Guru;

use App\Models\PaketUjian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// Seluruh hak guru atas paket ujian bermuara ke pembuat paket, sejak tabel
// pengampu dihapus 3 Oktober 2026. Guru lain yang mapelnya sama tidak bisa
// membuka paket itu. Dikumpulkan di satu tempat supaya tidak ada layar yang
// lupa memeriksanya.
trait MemilikiPaket
{
    protected function pastikanBolehAtasPaket(Request $request, PaketUjian $paket): void
    {
        $this->pastikanMilikSekolah($request, $paket);

        abort_unless($paket->dibuat_oleh === $request->user()->id, 404);
    }

    protected function pastikanUlangan(Request $request, PaketUjian $paket): void
    {
        $this->pastikanBolehAtasPaket($request, $paket);

        abort_unless($paket->adalahUlangan(), 404);
    }

    // Paket yang sudah diajukan atau dikunci tidak boleh kedatangan soal baru,
    // baik lewat layar perakitan maupun lewat impor template.
    protected function tolakKalauBukanDraf(Request $request, PaketUjian $paket): ?RedirectResponse
    {
        $this->pastikanBolehAtasPaket($request, $paket);

        if ($paket->status === 'draf') {
            return null;
        }

        return back()->with('pesan', match (true) {
            $paket->adalahUlangan() => 'Ulangan ini sudah dijadwalkan. Batalkan jadwalnya dulu kalau soalnya perlu diperbaiki.',
            $paket->status === 'diajukan' => 'Paket ini sedang menunggu operator, jadi belum bisa diubah. Minta operator mengembalikannya dulu.',
            default => 'Paket ini sudah dikunci operator. Isinya tidak bisa diubah lagi.',
        });
    }
}
