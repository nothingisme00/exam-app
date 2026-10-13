<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\PaketLangganan;
use App\Support\JejakSuperadminPencatat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

    public function store(Request $request): RedirectResponse
    {
        $paket = PaketLangganan::create($this->periksa($request));

        JejakSuperadminPencatat::catat($request, 'paket_dibuat', "Paket {$paket->nama} dibuat.");

        return back()->with('berhasil', 'Paket sudah dibuat.');
    }

    public function update(Request $request, PaketLangganan $paket): RedirectResponse
    {
        $paket->update($this->periksa($request, $paket));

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

    private function periksa(Request $request, ?PaketLangganan $paket = null): array
    {
        return $request->validate([
            'nama' => [
                'required', 'string', 'max:60',
                Rule::unique('paket_langganan', 'nama')->ignore($paket?->id),
            ],
            'harga' => ['required', 'integer', 'min:0'],
            'lama_bulan' => ['required', 'integer', 'min:1', 'max:60'],
            'batas_siswa' => ['nullable', 'integer', 'min:1'],
            'batas_guru' => ['nullable', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string'],
            'aktif' => ['nullable', 'boolean'],
        ], [], [
            'nama' => 'nama paket',
            'lama_bulan' => 'lama berlangganan',
            'batas_siswa' => 'batas siswa',
            'batas_guru' => 'batas guru',
        ]);
    }
}
