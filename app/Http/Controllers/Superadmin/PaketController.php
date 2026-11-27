<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\PaketLanggananRequest;
use App\Models\PaketLangganan;
use App\Support\JejakSuperadminPencatat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

// Paket berlangganan. Harga dan lamanya ditulis sekali lalu dipakai berulang,
// supaya perpanjangan tidak diketik ulang dan tidak berbeda beda antar
// sekolah tanpa alasan.
class PaketController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Superadmin/Paket', [
            'daftar' => PaketLangganan::withCount(['sekolah', 'langganan'])
                ->orderBy('harga')
                ->get()
                ->map(fn (PaketLangganan $satu) => [
                    // Sama dengan syarat di destroy. Yang sudah dipakai hanya
                    // bisa berhenti ditawarkan, jadi tombolnya ikut berganti.
                    'bisa_dihapus' => $satu->sekolah_count === 0 && $satu->langganan_count === 0,
                    'id' => $satu->id,
                    'nama' => $satu->nama,
                    'harga' => $satu->harga,
                    'lama_bulan' => $satu->lama_bulan,
                    'batas_siswa' => $satu->batas_siswa,
                    'batas_guru' => $satu->batas_guru,
                    'keterangan' => $satu->keterangan,
                    'aktif' => $satu->aktif,
                    'jumlah_sekolah' => $satu->sekolah_count,
                ]),
        ]);
    }

    public function store(PaketLanggananRequest $request): RedirectResponse
    {
        $paket = PaketLangganan::create($request->validated());

        JejakSuperadminPencatat::catat($request, 'paket_dibuat', "Paket {$paket->nama} dibuat.");

        return back()->with('berhasil', 'Paket sudah dibuat.');
    }

    public function update(PaketLanggananRequest $request, PaketLangganan $paket): RedirectResponse
    {
        $paket->update($request->validated());

        JejakSuperadminPencatat::catat($request, 'paket_diubah', "Paket {$paket->nama} diubah.");

        return back()->with('berhasil', 'Paket sudah diperbarui.');
    }

    // Paket yang sudah pernah dipakai tidak dihapus melainkan dimatikan,
    // karena riwayat langganan masih menunjuk ke sini.
    public function destroy(Request $request, PaketLangganan $paket): RedirectResponse
    {
        if ($paket->langganan()->exists() || $paket->sekolah()->exists()) {
            $paket->update(['aktif' => false]);

            JejakSuperadminPencatat::catat($request, 'paket_dimatikan', "Paket {$paket->nama} dimatikan.");

            return back()->with('berhasil', 'Paket berhenti ditawarkan.');
        }

        $nama = $paket->nama;
        $paket->delete();

        JejakSuperadminPencatat::catat($request, 'paket_dihapus', "Paket {$nama} dihapus.");

        return back()->with('berhasil', 'Paket sudah dihapus.');
    }
}
